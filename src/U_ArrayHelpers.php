<?php declare(strict_types = 1);

final class ArrayHelpers
{
    public static function array_flat_map(callable $callback, array $array): array
    {
        $result = [];

        foreach ($array as $element) {
            $result = [...$result, ...$callback($element)];
        }

        return $result;
    }
}