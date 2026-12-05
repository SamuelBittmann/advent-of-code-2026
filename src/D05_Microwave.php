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
        $this->selectedValue = Microwave::get_next_value(initialValue: $this->selectedValue, button: $this->buttons[$button]);
    }

    private static function get_next_value(int $initialValue, callable $button): int
    {
        $newValue = $button($initialValue);

        return strlen((string) $newValue) > 4 ? $initialValue : $newValue;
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

    public function get_all_reachable_numbers(int|null $maxButtonPresses = null)
    {
        $exploredValues = [];
        $buttonPressesPerNumber = [
            0 => 0
        ];
        $unexploredFront = [0];

        while (count($unexploredFront) > 0) {
            $currentValue = array_shift($unexploredFront);

            if (array_key_exists(key: $currentValue, array: $exploredValues)) {
                continue;
            }

            $pressesSoFar = $buttonPressesPerNumber[$currentValue];
            $exploredValues[$currentValue] = true;

            if ($maxButtonPresses != null && $pressesSoFar >= $maxButtonPresses) {
                continue;
            }

            foreach ($this->buttons as $button) {
                $newValue = Microwave::get_next_value(initialValue: $currentValue, button: $button);

                if (!array_key_exists(key: $newValue, array: $exploredValues)) {
                    $buttonPressesPerNumber[$newValue] ??= $pressesSoFar + 1;
                    $unexploredFront[] = $newValue;
                }
            }
        }

        return array_keys($exploredValues);
    }
}

$inputLines = U_ScriptInput::read_input_file_lines($argc, $argv);

$buttons = explode(separator: " ", string: $inputLines[0]);

$microwave = new Microwave($buttons);

$reachableValues = $microwave->get_all_reachable_numbers(maxButtonPresses: 3);

$sumOfAllValues = array_sum($reachableValues);

$reachableValuesUnrestricted = $microwave->get_all_reachable_numbers();
$sumOfAllValuesUnrestricted = array_sum($reachableValuesUnrestricted);

echo ("Buttons: " . join(", ", $buttons) . "\n");
echo ("Reachable values with max 3 button presses: " . count($reachableValues) . "\n");
echo ("Sum of reachable values with max 3 button presses: $sumOfAllValues\n");
echo ("Reachable values (unrestricted): " . count($reachableValuesUnrestricted) . "\n");
echo ("Sum of reachable values (unrestricted): $sumOfAllValuesUnrestricted\n");