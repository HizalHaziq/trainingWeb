<?php

namespace App\Support;

class SafeCsv
{
    /**
     * @param  resource  $stream
     * @param  array<int, mixed>  $values
     */
    public static function writeRow($stream, array $values): int|false
    {
        $values = array_map(static function (mixed $value): mixed {
            if (is_string($value) && preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/', $value)) {
                return "'".$value;
            }

            return $value;
        }, $values);

        return fputcsv($stream, $values, ',', '"', '');
    }
}
