<?php declare(strict_types=1);

include('U_ScriptInput.php');

const tree = "#";

$inputLines = array_map(callback: fn($line): array => str_split($line), array: U_ScriptInput::read_input_file_lines($argc, $argv));

$gridWidth = array_reduce(array: $inputLines, callback: fn($accu, $v): int => max(count($v), $accu), initial: 0);
$gridHeight = count($inputLines);

$squares = 0;

// For each coordinate (except right most column and bottom row) check
// if there are squares of trees with this coordinate as the top left
// corner.
for ($x = 0; $x < $gridWidth - 1; $x++) {
    for ($y = 0; $y < $gridHeight - 1; $y++) {
        if ($inputLines[$y][$x] != tree) {
            continue;
        }

        // Check for each possible square width
        for ($squareWidth = 1; $squareWidth < min($gridWidth - $x, $gridHeight - $y); $squareWidth++) {
            if (
                $inputLines[$y + $squareWidth][$x] == tree
                && $inputLines[$y][$x + $squareWidth] == tree
                && $inputLines[$y + $squareWidth][$x + $squareWidth] == tree
            ) {
                $squares++;
            }
        }
    }
}

echo ("Total squares: $squares\n");