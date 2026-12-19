<?php

namespace App\Support;

class Phone
{
    public const RULE = 'regex:/^09\d{8}$/D';

    public static function normalize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }
        $value = strtr($value, array_combine(mb_str_split('٠١٢٣٤٥٦٧٨٩'), str_split('0123456789')));
        $value = preg_replace('/[\s()\-]+/u', '', $value);

        return preg_replace('/^(?:\+|00)963(?=9\d{8}$)/', '0', $value);
    }
}
