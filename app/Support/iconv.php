<?php

// iconv() polyfill for environments built without ext-iconv (mbstring is present).
if (! function_exists('iconv')) {
    function iconv(string $from, string $to, string $string): string|false
    {
        $map = [
            'utf-8' => 'UTF-8', 'utf8' => 'UTF-8',
            'iso-8859-1' => 'ISO-8859-1', 'latin1' => 'ISO-8859-1',
        ];
        $from = $map[strtolower($from)] ?? $from;
        $to = $map[strtolower($to)] ?? $to;

        return mb_convert_encoding($string, $to, $from);
    }
}
