<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Owner = 'owner';
    case Kasir = 'kasir';
    case Pengunjung = 'pengunjung';

    /**
     * Daftar nilai string seluruh role (untuk Rule::in / validasi).
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Label role berbahasa Indonesia untuk tampilan UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Owner => 'Owner',
            self::Kasir => 'Kasir',
            self::Pengunjung => 'Pengunjung',
        };
    }
}
