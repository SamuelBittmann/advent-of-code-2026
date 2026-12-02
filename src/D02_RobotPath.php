<?php declare(strict_types=1);

include('U_ScriptInput.php');

const pattern = ['r', 'o', 'y', 'g', 'b', 'v'];

final class DistanceMap
{
    private array $distanceMap = [];

    public function __construct()
    {
        // Construct distance map
        for ($toOffset = 1; $toOffset <= count(pattern); $toOffset++) {
            for ($from = 0; $from < count(pattern); $from++) {
                $this->distanceMap[pattern[$from]][pattern[($from + $toOffset) % count(pattern)]] = $toOffset;
            }
        }
    }

    public function get_distance(string $from, string $to): int
    {
        if (!array_any(pattern, fn($e): bool => $e == $from)) {
            throw new Exception('Invalid value provided to $from: "' . $from . '"');
        }

        if (!array_any(pattern, fn($e): bool => $e == $to)) {
            throw new Exception('Invalid value provided to $to: "' . $to . '"');
        }

        return $this->distanceMap[$from][$to];
    }

    public function calculate_traveled_distance(array $program): int
    {
        return array_reduce($program, fn($accu, $v): array => ["current_position" => $v, "current_distance" => $accu["current_distance"] + $this->get_distance(from: $accu["current_position"], to: $v)], initial: ["current_position" => "r", "current_distance" => 0])['current_distance'];
    }
}

function maximise_program_order(array $initial_program): array
{
    $instruction_count = [];

    foreach ($initial_program as $current) {
        $instruction_count[$current] = ($instruction_count[$current] ?? 0) + 1;
    }

    $output = [];

    // Starting at 'r' (index 0 in pattern array), add this instruction the total
    // number it occurs in the original program and then move on to the next
    // instruction according to the reversed order in the pattern array.
    for ($i = 0; $i < count(pattern); $i++) {
        $index = (count(pattern) - $i) % count(pattern);
        $output = [...$output, ...array_fill(start_index: 0, count: $instruction_count[pattern[$index]] ?? 0, value: pattern[$index])];
    }

    return $output;
}

$inputLines = U_ScriptInput::read_input_file_lines($argc, $argv);
$firstLine = $inputLines[0];
$instructions = str_split($firstLine);
$distanceMap = new DistanceMap();

$distance = $distanceMap->calculate_traveled_distance($instructions);

echo ("Total distance traveled: $distance\n");
echo ("");

$maximised_program = maximise_program_order($instructions);
$maximised_distance = $distanceMap->calculate_traveled_distance($maximised_program);

echo("Maximised program: " . join(separator: "", array: $maximised_program) . "\n");
echo("Maximised distance traveled: $maximised_distance\n");