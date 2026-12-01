<?php declare(strict_types=1);

include('U_TopList.php');

final class E01_ContainerIds
{
    public static function find_top_3_numbers_and_multiply(array $input): int
    {
        $countByNumber = [];

        foreach ($input as $current) {
            $countByNumber[$current] = ($countByNumber[$current] ?? 0) + 1;
        }

        $topList = new U_TopList(capacity: 3);
        foreach ($countByNumber as $number => $count) {
            $topList->add($number, $count);
        }

        $result = array_reduce(array: $topList->top_elements, callback: fn($accu, $v): int => $accu * $v, initial: 1);

        return $result;
    }

    public static function find_bottom_3_numbers_and_multiply(array $input): int
    {
        $countByNumber = [];

        foreach ($input as $current) {
            $countByNumber[$current] = ($countByNumber[$current] ?? 0) + 1;
        }

        $topList = new U_TopList(capacity: 3);
        foreach ($countByNumber as $number => $count) {
            $topList->add($number, $count * -1);
        }

        $result = array_reduce(array: $topList->top_elements, callback: fn($accu, $v): int => $accu * $v, initial: 1);

        return $result;
    }
}

if ($argc != 2) {
    throw new Exception("Provide the path to the input file");
}

$inputFilePath = $argv[1];

if (!file_exists($inputFilePath)) {
    throw new Exception("Could not find input file at \"" . $inputFilePath . "\"");
}

$f = fopen($inputFilePath, 'r');
$fileContent = fread($f, length: 500_000);


$fileLines = explode(separator: "\n", string: str_replace(search: "\r", replace: "", subject: $fileContent));

$numbers = array_map(callback: fn($value): int => intval($value, base: 10), array: $fileLines);

echo("Product of most common ids: " . E01_ContainerIds::find_top_3_numbers_and_multiply($numbers) . "\n");
echo("Product of least common ids: " . E01_ContainerIds::find_bottom_3_numbers_and_multiply($numbers) . "\n");
echo("");