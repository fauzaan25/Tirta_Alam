<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

abstract class Controller
{
    /**
     * Menyusun pola dan karakter escape untuk pencarian LIKE yang aman
     * terhadap wildcard pengguna (% dan _) pada MySQL maupun SQLite.
     *
     * @return array{0: string, 1: string}
     */
    protected static function polaLikeAman(string $search): array
    {
        $escaped = addcslashes($search, '%_\\');
        $escapeChar = DB::connection()->getDriverName() === 'sqlite' ? '\\' : '\\\\';

        return ['%' . $escaped . '%', $escapeChar];
    }
}
