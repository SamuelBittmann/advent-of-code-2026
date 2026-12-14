<?php declare(strict_types=1);
use function PHPUnit\Framework\throwException;

include('U_ScriptInput.php');
include('U_ArrayHelpers.php');
include('U_ProgressOutput.php');

final class Light
{

    public readonly string $label;

    /**
     * All direct neighbors of this light on the grid
     */
    public array $neighbors = [];

    /**
     * The light's coordinate on the grid (once it has been calculated)
     */
    public array $coordinate = [];

    public function __construct(string $label)
    {
        $this->label = $label;
    }
}

final class Coordinate
{
    public static function compare($left, $right): int
    {
        if ($left[0] < $right[0]) {
            return -1;
        } else if ($left[0] > $right[0]) {
            return 1;
        } else if ($left[1] < $right[1]) {
            return -1;
        } else if ($left[1] > $right[1]) {
            return 1;
        } else {
            return 0;
        }
    }
}

final class LightGridBuilder
{
    public array $lights = [];

    /**
     * Predefined coordinates of certain lights as a map from the label to the
     * coordinate.
     */
    private array $knownPositions = [];

    /**
     * The distance between each light pair (once it has been calculated) as a
     * matrix / two dimensional array with the light labels as the keys.
     */
    private array $distanceMatrix = [];

    /**
     * The grid (once it has been calculated) as a two dimensional array with the
     * x and the y coordinates as the keys and a reference to the light as the
     * value.
     */
    private array $grid = [];

    /**
     * The edge length of the grid (once calculated)
     * @var int
     */
    private int $gridEdgeLength;

    private ProgressOutput $progressOutput;

    public function __construct()
    {
        $this->progressOutput = new ProgressOutput();
    }

    public function add_connection(string $leftLightLabel, string $rightLightLabel): void
    {
        if (!array_key_exists(key: $leftLightLabel, array: $this->lights)) {
            $this->lights[$leftLightLabel] = new Light(label: $leftLightLabel);
        }

        if (!array_key_exists(key: $rightLightLabel, array: $this->lights)) {
            $this->lights[$rightLightLabel] = new Light(label: $rightLightLabel);
        }

        $leftLight = $this->lights[$leftLightLabel];
        $rightLight = $this->lights[$rightLightLabel];

        if (array_all(array: $leftLight->neighbors, callback: fn($n) => $n->label != $rightLightLabel)) {
            $leftLight->neighbors[] = $rightLight;
        }

        if (array_all(array: $rightLight->neighbors, callback: fn($n) => $n->label != $leftLightLabel)) {
            $rightLight->neighbors[] = $leftLight;
        }
    }

    public function add_known_coordinate(string $lightLabel, $x, $y)
    {
        $this->knownPositions[$lightLabel] = [$x, $y];
    }

    public function build(): LightGrid
    {
        $this->progressOutput->begin_step("Calculate edge length");
        $this->calculate_grid_edge_length();
        $this->progressOutput->end_step();

        $this->progressOutput->begin_step("Calculate distance matrix");
        $this->calculate_distance_matrix();
        $this->progressOutput->end_step();

        $this->progressOutput->begin_step("Calculate light coordinates");
        $this->calculate_coordinates();
        $this->progressOutput->end_step();

        return new LightGrid(lights: $this->lights, grid: $this->grid);
    }

    private function calculate_grid_edge_length()
    {
        $this->gridEdgeLength = (int) sqrt(count($this->lights));
    }

    /**
     * Returns all valid coordinates on the grid where the distance from the
     * reference point matches the supposed distance between reference light and
     * target light according to the distance matrix.
     * @return Generator<int[]>
     */
    private function get_coordinate_candidates(string $referenceLightLabel, array $referenceLightCoordinates, string $targetLightLabel)
    {
        [$refX, $refY] = $referenceLightCoordinates;
        $distance = $this->distanceMatrix[$referenceLightLabel][$targetLightLabel];

        for ($xOffset = 0; $xOffset <= $distance; $xOffset++) {
            $yOffset = $distance - $xOffset;

            if ($this->coordinate_is_on_grid([$refX + $xOffset, $refY + $yOffset])) {
                yield [$refX + $xOffset, $refY + $yOffset];
            }

            if ($xOffset > 0 && $this->coordinate_is_on_grid([$refX - $xOffset, $refY + $yOffset])) {
                yield [$refX - $xOffset, $refY + $yOffset];
            }

            if ($yOffset > 0 && $this->coordinate_is_on_grid([$refX + $xOffset, $refY - $yOffset])) {
                yield [$refX + $xOffset, $refY - $yOffset];
            }

            if ($xOffset > 0 && $yOffset > 0 && $this->coordinate_is_on_grid([$refX - $xOffset, $refY - $yOffset])) {
                yield [$refX - $xOffset, $refY - $yOffset];
            }
        }
    }

    private function coordinate_is_on_grid(array $coordinate): bool
    {
        return $coordinate[0] >= 0 && $coordinate[0] < $this->gridEdgeLength
            && $coordinate[1] >= 0 && $coordinate[1] < $this->gridEdgeLength;
    }

    private function calculate_distance_matrix(): void
    {
        $this->distanceMatrix = [];

        // Set the initial value for each pairing. Neighbors according to the
        // light graph get the initial distance value of 1, if from and to are
        // the same the initial value is 0, all other cases get `null` to
        // indicate that the distance has yet to be calculated.
        $this->progressOutput->render_step_progress("Set initial distance");
        foreach ($this->get_all_unique_light_label_pairings() as [$fromLabel, $toLabel]) {
            $from = $this->lights[$fromLabel];
            $initialDistance = $fromLabel == $toLabel
                ? 0
                : (array_any(array: $from->neighbors, callback: fn($n) => $n->label == $toLabel)
                    ? 1
                    : null);

            $this->distanceMatrix[$fromLabel][$toLabel] = $initialDistance;
            $this->distanceMatrix[$toLabel][$fromLabel] = $initialDistance;
        }

        // While there are more values to be calculated in the distance matrix
        // (value === `null`) check for all from and to pairings of lights if
        // there are intermediate "hops" (a light node between the two lights)
        // where the distance between "from" and the intermediate light as well
        // as between "to" and the intermediate light are known. If so, set the
        // distance between the current light pair to the smallest sum of the
        // two distances "from" <-> "intermediate" and "intermediate" <-> "to".
        $currentNumberOfMissingValues = null;

        $i = 1;
        $ts = time();
        do {
            foreach ($this->get_all_unique_light_label_pairings() as $j => [$from, $to]) {
                if ($j % 100_000 === 0) {
                    $dt = time() - $ts;
                    $this->progressOutput->render_step_progress("Infer distances\nIteration: $i\nPairing: $j ($dt s)");
                    $ts = time();
                }
                if ($this->distanceMatrix[$from][$to] !== null) {
                    continue;
                }

                foreach (array_keys($this->lights) as $intermediate) {
                    if (
                        $from != $intermediate && $to != $intermediate
                        && $this->distanceMatrix[$from][$intermediate] != null
                        && $this->distanceMatrix[$intermediate][$to] != null
                    ) {
                        $distance = $this->distanceMatrix[$from][$intermediate] + $this->distanceMatrix[$intermediate][$to];

                        if ($this->distanceMatrix[$from][$to] == null || $distance < $this->distanceMatrix[$from][$to]) {
                            $this->distanceMatrix[$from][$to] = $distance;
                            $this->distanceMatrix[$to][$from] = $distance;
                        }
                    }
                }
            }

            $previousNumberOfMissingValues = $currentNumberOfMissingValues;
            $currentNumberOfMissingValues = count(array_filter(array: ArrayHelpers::array_flat_map(callback: fn($e) => $e, array: $this->distanceMatrix), callback: fn($e) => $e === null));

            // Safety check to prevent infinite loops
            if ($previousNumberOfMissingValues !== null && $previousNumberOfMissingValues <= $currentNumberOfMissingValues) {
                throw new Exception("Could not calculate distance matrix, not all lights are connected ($currentNumberOfMissingValues distances have not been calculated)");
            }
            $i++;
        } while ($currentNumberOfMissingValues > 0);
    }

    /**
     * Summary of get_all_unique_light_label_pairings
     * @return Generator<mixed, string[], mixed, void>
     */
    private function get_all_unique_light_label_pairings(): Generator
    {
        $lightLabels = array_keys($this->lights);
        for ($iFrom = 0; $iFrom < count($lightLabels); $iFrom++) {
            for ($iTo = $iFrom + 1; $iTo < count($lightLabels); $iTo++) {
                yield [$lightLabels[$iFrom], $lightLabels[$iTo]];
            }
        }
    }

    private function calculate_coordinates(): void
    {
        $corners = array_filter(array: $this->lights, callback: fn($e) => count($e->neighbors) == 2);
        $cornerCount = count($corners);

        if ($cornerCount != 4) {
            throw new Exception("Expected to find 4 edges, but found $cornerCount");
        }

        // Copy over the current list of predefined positions
        $referencePoints = [...$this->knownPositions];

        $notYetPlacedCorners = [...array_filter(array: $corners, callback: fn($c) => !array_key_exists(key: $c->label, array: $referencePoints))];

        // With three reference points (lights for which we know the position)
        // we can place any light definitively on the grid using the distance
        // matrix. If there are less than three predefined light positions, we
        // place as many corners as necessary to achieve three reference points.
        for ($i = 0; $i < 3 - count($this->knownPositions); $i++) {
            // For each corner to add to the reference points, intersect the list
            // of corner coordinates with the list of valid coordinates as defined
            // by the expected distance to the already placed reference points
            // according to the distance matrix.
            $candidates = array_uintersect(
                [[0, 0], [0, $this->gridEdgeLength - 1], [$this->gridEdgeLength - 1, 0], [$this->gridEdgeLength - 1, $this->gridEdgeLength - 1]],
                ...array_map(fn(string $k, array $v) => [...$this->get_coordinate_candidates(referenceLightLabel: $k, referenceLightCoordinates: $v, targetLightLabel: $notYetPlacedCorners[$i]->label)], array_keys($referencePoints), array_values($referencePoints)),
                // WTF PHP? Because the parameter for the compare function is
                // placed after the "variadic" parameter (...$arrays) the comparer
                // can neither be specified by position nor name when using the
                // unpacking operator (...$someArray). However, a second argument
                // unpacking is valid, hence placing the comparer argument in an
                // array that is then unpacked (yay...)
                ...['Coordinate::compare']
            );

            $referencePoints[$notYetPlacedCorners[$i]->label] = array_first(array_filter(array: $candidates, callback: fn($c) => array_all($referencePoints, fn($p) => $c != $p)));
        }

        $this->grid = [];

        foreach ($this->lights as $light) {
            // Place each light on the grid by calculating the list of valid
            // coordinates according to relative distance to the reference points.
            // There should only be one coordinate that satisfies the distance
            // constraint to all reference points.
            $coordinateCandidates = array_map(fn(string $refLabel, array $refCoord) => [...$this->get_coordinate_candidates(referenceLightLabel: $refLabel, referenceLightCoordinates: $refCoord, targetLightLabel: $light->label)], array_keys($referencePoints), array_values($referencePoints));
            [$x, $y] = array_first(array_uintersect(...$coordinateCandidates, ...['Coordinate::compare']));
            $light->coordinate = [$x, $y];
            $this->grid[$x][$y] = $light;
        }
    }

    private function print_distance_matrix()
    {
        echo ("  " . join("", array_keys($this->distanceMatrix)) . "\n");
        echo ("  " . join("", array_map(fn($e) => "-", $this->distanceMatrix)) . "\n");
        foreach (array_keys($this->distanceMatrix) as $from) {
            echo ("$from|");

            foreach (array_keys($this->distanceMatrix) as $to) {
                echo $this->distanceMatrix[$from][$to] ?? "-";
            }
            echo "\n";
        }
    }
}

final class LightGrid
{
    private readonly array $lights;
    private readonly array $grid;
    private readonly int $gridEdgeLength;

    public function __construct(array $lights, array $grid)
    {
        $this->lights = $lights;
        $this->grid = $grid;
        $this->gridEdgeLength = count($grid);
    }

    public function get_center_light(): string
    {
        $edgeLength = (int) sqrt(count($this->lights));
        if ($edgeLength <= 0 || $edgeLength % 2 != 1) {
            throw new Exception("Grid must have a non-zero, uneven edge length for there to be a center light");
        }

        return $this->grid[(int) ($edgeLength / 2)][(int) ($edgeLength / 2)]->label;
    }

    public function __tostring(): string
    {
        $edgeLength = sqrt(count($this->lights));
        $separatorLine = join(" ", array_map(fn($i) => "|", range(start: 1, end: $edgeLength)));

        return join("\n$separatorLine\n", array_map(fn($y) => join("-", array_map(fn($x) => $this->grid[$x][$y]->label, range(0, $edgeLength - 1))), range(0, $edgeLength - 1))) . "\n";
    }
}

if (__FILE__ == get_included_files()[0]) {
    $inputLines = U_ScriptInput::read_input_file_lines($argc, $argv);
    $lineCount = count($inputLines);
    $gridBuilder = new LightGridBuilder();

    foreach ($inputLines as $line) {
        [$left, $rights] = explode(separator: '-', string: $line);

        foreach (explode(separator: ',', string: $rights) as $right) {
            $gridBuilder->add_connection($left, $right);
        }
    }

    $grid = $gridBuilder->build();

    $centerLight = $grid->get_center_light();

    echo ("Number of lights: " . count($gridBuilder->lights) . "\n");
    echo ("Center light: $centerLight\n");
}