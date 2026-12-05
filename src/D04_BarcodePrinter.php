<?php declare(strict_types=1);

include('U_ScriptInput.php');

final class ConstraintSet
{
    private $constraints = [];

    public function set_next_constraint(string|null $constraint)
    {
        $this->constraints[] = $constraint;
    }

    public function get_constraints(string $fallbackValue): array
    {
        return array_map(fn($v) => $v ?? $fallbackValue, $this->constraints);
    }

    public function try_bind_constraints(array &$characters, int $startIndex = 0, int|null $substrLength = null): bool
    {
        if (count($this->constraints) <= 0) {
            return false;
        }

        $temporaryConstraints = array_fill(start_index: 0, count: count($this->constraints), value: null);

        for ($i = 0; $i + $startIndex < count($characters) && ($substrLength == null || $i < $substrLength); $i++) {
            $constraintIndex = $i % count($this->constraints);
            $characterIndex = $startIndex + $i;

            $currentConstraint = $this->constraints[$constraintIndex] ?? $temporaryConstraints[$constraintIndex];
            $currentCharacter = $characters[$characterIndex];

            if ($currentConstraint == $currentCharacter) {
                // Constraint is satisfied, continue with next character
                continue;
            }

            if ($currentConstraint != null && $currentCharacter != null) {
                // Binding of constraints failed, we found a non-matching character
                return false;
            }

            if ($currentCharacter != null) {
                // Bind open constraint to value of current character
                $temporaryConstraints[$constraintIndex] = $characters[$characterIndex];
            }
        }

        foreach ($temporaryConstraints as $i => $value) {
            $this->constraints[$i] ??= $value;
        }

        return true;
    }
}

final class BarcodePrinterDriver
{
    public static function get_instructions(string $barcode): string
    {
        $constraintSet = new ConstraintSet();

        $barcodeCharacters = array_map(fn($c) => $c == "?" ? null : $c, str_split($barcode));

        for ($i = 0; $i < count($barcodeCharacters); $i++) {
            if ($constraintSet->try_bind_constraints(characters: $barcodeCharacters, startIndex: $i)) {
                break;
            } else {
                $constraintSet->set_next_constraint($barcodeCharacters[$i]);
            }
        }

        return join($constraintSet->get_constraints(fallbackValue: "o"));
    }
}

$inputLines = U_ScriptInput::read_input_file_lines($argc, $argv);

$p1TotalInstructionLength = array_reduce(array: $inputLines, callback: fn($accu, $v): int => $accu + strlen(BarcodePrinterDriver::get_instructions($v)), initial: 0);

$barcodeCount = count($inputLines);

echo("-- One barcode per line --\n");
echo("Barcodes: $barcodeCount\n");
echo("Sum of instructions: $p1TotalInstructionLength\n");
echo("\n");

$p2TotalInstructionLength = strlen(BarcodePrinterDriver::get_instructions(join($inputLines)));

echo("-- One barcode per file --\n");
echo("Sum of instructions: $p2TotalInstructionLength\n");
echo("\n");