<?php

namespace App\Support;

class Phone
{
    public const RULE = 'regex:/^\+[1-9][0-9]{7,14}$/D';

    public static function normalize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }
        $value = strtr($value, array_combine(mb_str_split('٠١٢٣٤٥٦٧٨٩'), str_split('0123456789')));
        $value = preg_replace('/[\s()\-]+/u', '', $value);

        return preg_replace('/^00/', '+', $value);
    }
}
