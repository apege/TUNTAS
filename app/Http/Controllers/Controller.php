<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Resolve jumlah baris per halaman untuk tabel yang mendukung pagination.
     */
    protected function resolvePerPage(Request $request, int $default = 10): int
    {
        $perPage = (int) $request->query('per_page', $default);

        return in_array($perPage, [10, 20, 50, 100], true) ? $perPage : $default;
    }

    /**
     * Sanitasi sel CSV untuk mencegah CSV / Spreadsheet Formula Injection (DDE).
     */
    protected function sanitizeCsvCell(?string $value): string
    {
        $text = (string) ($value ?? '');
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * Escape karakter wildcard LIKE (% dan _) pada kata kunci pencarian.
     */
    protected function escapeLikeWildcards(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
