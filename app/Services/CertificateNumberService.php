<?php

namespace App\Services;

use App\Models\CertificateSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CertificateNumberService
{
    /**
     * Generate the next sequential certificate number atomically.
     * Format: CERT-{YEAR}-{000001}
     */
    public static function generateNextNumber(?int $year = null, string $prefix = 'CERT'): string
    {
        $year ??= (int) date('Y');

        return DB::transaction(function () use ($year, $prefix) {
            $sequence = CertificateSequence::query()
                ->lockForUpdate()
                ->firstOrCreate(
                    ['year' => $year],
                    ['current_number' => 0]
                );

            $disk = Storage::disk('local');
            do {
                $sequence->current_number += 1;
                $number = sprintf('%s-%d-%06d', $prefix, $year, $sequence->current_number);
            } while ($disk->exists("certificates/{$number}.pdf"));
            $sequence->save();

            return $number;
        });
    }
}
