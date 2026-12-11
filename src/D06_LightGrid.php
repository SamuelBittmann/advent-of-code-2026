<?php declare(strict_types=1);

include('U_ScriptInput.php');

final class Light
{

    public readonly string $label;

    public array $neighbors = [];

    public int|null $distanceToEdge = null;

    public bool $explored = false;

    public function __construct(string $label)
    {
        $this->label = $label;
    }
}

final class LightGrid
{
    public array $lightGraph = [];

    public function add_connection(string $left, string $right): void
    {
        if (!array_key_exists(key: $left, array: $this->lightGraph)) {
            $this->lightGraph[$left] = new Light(label: $left);
        }

        if (!array_key_exists(key: $right, array: $this->lightGraph)) {
            $this->lightGraph[$right] = new Light(label: $right);
        }

        $leftLight = $this->lightGraph[$left];
        $rightLight = $this->lightGraph[$right];

        if (array_all(array: $leftLight->neighbors, callback: fn($n) => $n->label != $right)) {
            $leftLight->neighbors[] = $rightLight;
        }

        if (array_all(array: $rightLight->neighbors, callback: fn($n) => $n->label != $left)) {
            $rightLight->neighbors[] = $leftLight;
        }
    }

    public function calculate_distances_to_edge(): void
    {
        $front = [];

        // Identify all nodes in the light graph that are at the edge of the grid
        // (nodes with less than four neighbors)
        foreach ($this->lightGraph as $label => $light) {
            if (count($light->neighbors) < 4) {
                $light->distanceToEdge = 1;
                $front[] = $light;
            }
        }

        // Beginning at the nodes at the edge, update all neighbors with the
        // distance of the node + 1 if the neighbor does not yet have a smaller
        // distance assigned.
        while (count($front) > 0) {
            $current = array_shift(array: $front);

            foreach ($current->neighbors as $neighbor) {
                if ($neighbor->distanceToEdge == null || $neighbor->distanceToEdge > $current->distanceToEdge + 1) {
                    $neighbor->distanceToEdge = $current->distanceToEdge + 1;
                }

                if (!$neighbor->explored) {
                    $front[] = $neighbor;
                }
            }

            $current->explored = true;
        }
    }


    public function get_center_light(): string|null
    {
        if (count($this->lightGraph) < 0) {
            throw new Exception("Add lights before calling this method");
        }

        $centerLight = array_reduce(array: array_values($this->lightGraph), callback: fn(Light|null $accu, Light $v): Light|null => $accu == null || $v->distanceToEdge > $accu->distanceToEdge ? $v : $accu, initial: null);

        return $centerLight != null ? $centerLight->label : null;
    }
}

if (__FILE__ == get_included_files()[0]) {
    $inputLines = U_ScriptInput::read_input_file_lines($argc, $argv);
    $lineCount = count($inputLines);
    echo("$lineCount lines\n");
    $grid = new LightGrid();

    foreach ($inputLines as $line) {
        [$left, $rights] = explode(separator: '-', string: $line);

        foreach (explode(separator: ',', string: $rights) as $right) {
            $grid->add_connection($left, $right);
        }
    }

    $grid->calculate_distances_to_edge();

    $centerLight = $grid->get_center_light();

    echo ("Number of lights: " . count($grid->lightGraph) . "\n");
    echo ("Center light: $centerLight\n");
}