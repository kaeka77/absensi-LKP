<?php

namespace App\Support;

class MeetingHours
{
    public const COLUMNS = [
        'start_time' => 'starts_at',
        'break_start_time' => 'break_starts_at',
        'break_end_time' => 'break_ends_at',
        'end_time' => 'ends_at',
    ];

    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'start_time' => ['required', 'date_format:H:i'],
            $prefix.'break_start_time' => ['nullable', 'required_with:'.$prefix.'break_end_time', 'date_format:H:i',
                'after:'.$prefix.'start_time', 'before:'.$prefix.'end_time'],
            $prefix.'break_end_time' => ['nullable', 'required_with:'.$prefix.'break_start_time', 'date_format:H:i',
                'after:'.$prefix.'break_start_time', 'before:'.$prefix.'end_time'],
            $prefix.'end_time' => ['required', 'date_format:H:i', 'after:'.$prefix.'start_time'],
        ];
    }

    public static function fromInput(array $data, string $prefix = ''): array
    {
        $hours = [];
        foreach (self::COLUMNS as $field => $column) {
            $hours[$field] = $data[$prefix.$field] ?? null;
        }

        return $hours;
    }

    public static function onDate(string $date, array $hours): array
    {
        $times = [];
        foreach (self::COLUMNS as $field => $column) {
            $time = $hours[$field] ?? null;
            $times[$column] = $time === null ? null : Wib::parse($date.' '.$time);
        }

        return $times;
    }
}
