<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class Wib
{
    public const ZONE = 'Asia/Jakarta';

    public static function parse(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, self::ZONE)->utc();
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::today(self::ZONE);
    }

    public static function date(CarbonInterface $value, string $format = 'd M Y'): string
    {
        return $value->copy()->setTimezone(self::ZONE)->locale('id')->translatedFormat($format);
    }

    public static function time(?CarbonInterface $value, bool $seconds = false): string
    {
        return $value ? self::date($value, $seconds ? 'H.i.s' : 'H.i') : '—';
    }
}
