<?php declare(strict_types=1);

final class ProgressOutput
{
    private int $currentProgressLineCount = 0;

    public function begin_step(string $stepName) {
        print("$stepName...");
    }

    public function end_step() {
        ProgressOutput::remove_lines_from_output($this->currentProgressLineCount);
        $this->currentProgressLineCount = 0;
        print("done\n");
    }

    public function render_step_progress(string $progressText) {
        ProgressOutput::remove_lines_from_output($this->currentProgressLineCount);
        $this->currentProgressLineCount = count(array_filter(array: str_split($progressText), callback: fn($char) => $char === "\n")) + 1;
        print("\n$progressText");
    }

    private static function remove_lines_from_output(int $numberOfLines) {
        if ($numberOfLines <= 0) {
            return;
        }

        for ($i = 0; $i < $numberOfLines; $i++) {
            // Clear line
            print(chr(0x1B) . '[2K');
            
            // Move up a line
            print(chr(0x1B) . '[A');
        }
    }
}