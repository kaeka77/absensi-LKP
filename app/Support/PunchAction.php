<?php

namespace App\Support;

enum PunchAction: string
{
    case Entry = 'in';
    case Break = 'break';
    case Resume = 'resume';
    case Exit = 'out';

    public function label(): string
    {
        return match ($this) {
            self::Entry => 'Hadir',
            self::Break => 'Istirahat',
            self::Resume => 'Selesai istirahat',
            self::Exit => 'Pulang',
        };
    }

    public function scheduleLabel(): string
    {
        return match ($this) {
            self::Entry => 'Jam masuk',
            self::Break => 'Jam istirahat',
            self::Resume => 'Jam selesai istirahat',
            self::Exit => 'Jam pulang',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Entry => 'in',
            self::Break => 'clock',
            self::Resume => 'check',
            self::Exit => 'out',
        };
    }

    public function isBreak(): bool
    {
        return $this === self::Break || $this === self::Resume;
    }
}
