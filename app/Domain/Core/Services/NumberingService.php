<?php

namespace App\Domain\Core\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NumberingService
{
    /**
     * Generate a unique document reference code with format PREFIX-YYYYMMDD-XXXX.
     */
    public function generateUniqueCode(string $prefix, string $table, string $column = 'no_referensi'): string
    {
        $datePart = now()->format('Ymd');

        do {
            $code = sprintf('%s-%s-%s', strtoupper($prefix), $datePart, Str::upper(Str::random(4)));
        } while (DB::table($table)->where($column, $code)->exists());

        return $code;
    }
}
