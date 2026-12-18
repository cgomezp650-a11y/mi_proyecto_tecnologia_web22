<?php

namespace Tests\Support;

class IntlCharShim
{
    public static function isUUppercase(string $char): bool
    {
        return $char !== '' && mb_strtoupper($char) === $char && mb_strtolower($char) !== $char;
    }
}
