<?PHP declare(strict_types=1);

final class U_ScriptInput
{
    public static function read_input_file_lines(int $argc, array $argv): array
    {
        if ($argc != 2) {
            throw new Exception("Provide the path to the input file");
        }

        $inputFilePath = $argv[1];

        if (!file_exists($inputFilePath)) {
            throw new Exception("Could not find input file at \"" . $inputFilePath . "\"");
        }

        $f = fopen($inputFilePath, 'r');
        $fileContent = fread($f, length: 500_000);
        fclose($f);


        return explode(separator: "\n", string: str_replace(search: "\r", replace: "", subject: $fileContent));
    }
}