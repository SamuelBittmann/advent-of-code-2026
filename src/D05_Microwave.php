<?php declare(strict_types=1);

include('U_ScriptInput.php');

final class Microwave
{
    private array $buttons;

    public int $selectedValue = 0;

    public function __construct(array $buttonTexts)
    {
        foreach ($buttonTexts as $b) {
            $this->buttons[$b] = Microwave::get_button_fn($b);
        }
    }

    public function press(string $button)
    {
        $this->selectedValue = $this->buttons[$button]($this->selectedValue);
    }

    public function reset()
    {
        $this->selectedValue = 0;
    }

    private static function get_button_fn(string $text): callable
    {
        $trimmed = trim(str_replace(search: "[", replace: "", subject: str_replace(search: "]", replace: "", subject: $text)));

        if (str_starts_with(haystack: $trimmed, needle: "*")) {
            $m = intval(substr(string: $trimmed, offset: 1));
            return fn(int $val): int => $val * $m;
        }

        if (str_starts_with(haystack: $trimmed, needle: "/")) {
            $m = intval(substr(string: $trimmed, offset: 1));
            return fn(int $val): int => (int) ($val / $m);
        }

        if (str_contains(haystack: $trimmed, needle: "->")) {
            $vals = explode(separator: "->", string: $trimmed);

            if (count($vals) != 2) {
                throw new Exception("Invalid button $text");
            }

            return fn(int $val): int => intval(str_replace(search: trim($vals[0]), replace: trim($vals[1]), subject: (string) $val));
        }

        if ($trimmed == "oct") {
            return fn(int $val): int => intval(decoct($val));
        }

        if ($trimmed == "bksp") {
            return function (int $val): int {
                $valAsString = (string) $val;

                if (strlen($valAsString) <= 1) {
                    return 0;
                }

                return intval(substr(string: (string) $val, offset: 0, length: strlen($valAsString) - 1));
            };
        }

        return fn(int $val): int => intval($val . $trimmed);
    }
}

function get_combinations_of_length(array $elements, int $combinationLength) {
    if ($combinationLength <= 0 || count($elements) <= 0) {
        return yield [];
    }

    for ($i = 0; $i < count($elements); $i++) {
        // $subArray = [...array_slice(array: $elements, offset: 0, length: $i), ...array_slice(array: $elements, offset: $i + 1)];

        foreach (get_combinations_of_length($elements, combinationLength: $combinationLength - 1) as $followingElements) {
            $r = [$elements[$i], ...$followingElements];

            yield $r;
        }
    }
}

function get_all_combinations(array $elements, int $maxCombinationLength)
{
    for ($combinationLength = 1; $combinationLength <= $maxCombinationLength && $combinationLength <= count($elements); $combinationLength++) {
        foreach (get_combinations_of_length(elements: $elements, combinationLength: $combinationLength) as $current) {
            yield $current;
        }
    }
}

$inputLines = U_ScriptInput::read_input_file_lines($argc, $argv);

$buttons = explode(separator: " ", string: $inputLines[0]);

$microwave = new Microwave($buttons);

$buttonCombinations = [...get_all_combinations(elements: $buttons, maxCombinationLength: 3)];
$reachableValues = [];

foreach ($buttonCombinations as $combination) {
    $microwave->reset();

    foreach ($combination as $button) {
        $microwave->press($button);
    }

    $reachableValues[] = $microwave->selectedValue;
}

$deduplicatedValues = array_unique($reachableValues);

$sumOfAllValues = array_reduce(array: $deduplicatedValues, callback: fn($accu, $v): int => $accu + $v, initial: 0);

echo("Buttons: " . join(", ", $buttons) . "\n");
echo("Button combinations: " . count($buttonCombinations) . "\n");
echo("Reachable values: " . count($deduplicatedValues) . "\n");
echo("Sum of reachable values: $sumOfAllValues\n");
