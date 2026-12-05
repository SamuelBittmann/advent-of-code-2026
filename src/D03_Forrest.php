<?php declare(strict_types=1);

include('U_ScriptInput.php');

final class Forrest
{
    private const tree = "#";

    private $grid = [];
    private $gridWidth = 0;
    private $gridHeight = 0;

    public function __construct(array $inputLines)
    {
        for ($line = 0; $line < count($inputLines); $line++) {
            $trimmedLine = trim($inputLines[$line]);

            if ($trimmedLine == "") {
                continue;
            }

            $characters = str_split($trimmedLine);

            for ($character = 0; $character < count($characters); $character++) {
                $this->grid[$character] ??= [];
                $this->grid[$character][$line] = $characters[$character] == Forrest::tree;
            }
        }

        $this->gridWidth = count($this->grid);
        $this->gridHeight = array_reduce(array: $this->grid, callback: fn($accu, $v): int => max($accu, count($v)), initial: 0);
    }

    public function __tostring(): string
    {
        $output = "";
        for ($y = 0; $y < $this->gridHeight; $y++) {
            for ($x = 0; $x < $this->gridWidth; $x++) {
                $output .= $this->grid[$x][$y] ? '#' : '.';
            }
            $output .= "\n";
        }

        return $output;
    }

    private function check_coordinate_for_tree(array $coordinate): bool
    {
        if (
            $coordinate[0] < 0
            || $coordinate[0] >= $this->gridWidth
            || $coordinate[1] < 0
            || $coordinate[1] >= $this->gridHeight
        ) {
            return false;
        }

        return $this->grid[$coordinate[0]][$coordinate[1]];
    }

    private function find_trees_in_area(int $xMin, int $xMax, int $yMin, int $yMax)
    {
        for ($x = $xMin; $x <= min($xMax, $this->gridWidth - 1); $x++) {
            for ($y = $yMin; $y <= min($yMax, $this->gridHeight - 1); $y++) {
                if ($this->check_coordinate_for_tree([$x, $y])) {
                    yield [$x, $y];
                }
            }
        }
    }

    private static function get_bottom_corners_of_square(array $coordinateTopLeft, array $coordinateTopRight)
    {
        // The difference in the x coordinate of the top right and the top left
        // corner, which is equal to the difference in the y coordinate between
        // top left and bottom left, and between top right and bottom right
        // respectively
        $offsetA = $coordinateTopRight[0] - $coordinateTopLeft[0];

        // The difference in the y coordinate of the top right and the top left
        // corner, which is equal to the difference in the x coordinate between
        // top left and bottom left, and between top right and bottom right
        // respectively
        $offsetB = $coordinateTopRight[1] - $coordinateTopLeft[1];

        return [
            [$coordinateTopRight[0] - $offsetB, $coordinateTopRight[1] + $offsetA], // Bottom right corner
            [$coordinateTopLeft[0] - $offsetB, $coordinateTopLeft[1] + $offsetA]  // Bottom left corner
        ];
    }

    public function count_squares(bool $includeRotated = false): int
    {
        $squares = 0;

        // For each tree coordinate check if there are squares of trees with
        // this coordinate as the top left corner.
        foreach ($this->find_trees_in_area(xMin: 0, xMax: $this->gridWidth - 1, yMin: 0, yMax: $this->gridHeight - 1) as [$x, $y]) {
            $topRightCornerCandidates = [
                    ...$this->find_trees_in_area(
                        xMin: $x + 1,
                        xMax: $this->gridWidth - 1,
                        yMin: $y,

                        // If rotated squares should be considered, include all
                        // trees in the area to the right and from the same hight
                        // and below in the list of candidates for the top right
                        // corner. Otherwise, only consider trees on the same
                        // row.
                        yMax: $includeRotated ? $this->gridHeight - 1 : $y
                    )
                ];

                $bottomCornersToCheck = array_map(
                    fn($tr) => Forrest::get_bottom_corners_of_square(coordinateTopLeft: [$x, $y], coordinateTopRight: $tr),
                    $topRightCornerCandidates
                );

                $foundSquares = count(
                    array_filter(
                        $bottomCornersToCheck,
                        fn($corners) =>
                            array_all(
                                $corners,
                                fn($c) => $this->check_coordinate_for_tree($c)
                            )
                    )
                );

                $squares += $foundSquares;
        }

        return $squares;
    }
}

$inputLines = U_ScriptInput::read_input_file_lines($argc, $argv);

$forrest = new Forrest($inputLines);

$uprightSquares = $forrest->count_squares();

echo ("Upright squares: $uprightSquares\n");

$allSquares = $forrest->count_squares(includeRotated: true);

echo ("All squares: $allSquares\n");