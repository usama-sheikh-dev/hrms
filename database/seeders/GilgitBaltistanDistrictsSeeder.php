<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\District;
use App\Models\Province;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Seeds Gilgit Baltistan domicile districts for the connected HRMS database.
 *
 * Complements PakistanDistrictsSeeder with the 10 official GB districts
 * (ADP 2024-25). Inserts only names that are still missing for the GB province.
 *
 * Run: php artisan db:seed --class=GilgitBaltistanDistrictsSeeder
 */
class GilgitBaltistanDistrictsSeeder extends Seeder
{
    /**
     * Official Gilgit-Baltistan districts (10).
     *
     * @var list<string>
     */
    private const DISTRICTS = [
        'Gilgit',
        'Hunza',
        'Nagar',
        'Ghizer',
        'Diamer',
        'Astore',
        'Skardu',
        'Shigar',
        'Kharmang',
        'Ghanche',
    ];

    public function run(): void
    {
        if (! Schema::hasTable('tbl_ref_district') || ! Schema::hasTable('tbl_ref_province')) {
            $this->command?->warn('Province/district tables missing; skipping Gilgit Baltistan districts.');

            return;
        }

        $province = Province::query()
            ->where(function ($query): void {
                $query->where('provinceName', 'Gilgit Baltistan')
                    ->orWhere('provinceName', 'Gilgit-Baltistan')
                    ->orWhere('provinceName', 'like', '%Gilgit%Baltistan%')
                    ->orWhere('provAbbr', 'GB');
            })
            ->orderBy('provinceId')
            ->first();

        if (! $province) {
            $this->command?->warn('Gilgit Baltistan province not found in tbl_ref_province; skipping GB districts.');

            return;
        }

        $provinceId = (int) $province->provinceId;
        $existing = District::query()
            ->where('provinceId', $provinceId)
            ->pluck('districtName')
            ->map(fn ($name): string => mb_strtolower(trim((string) $name)))
            ->all();

        $existingLookup = array_fill_keys($existing, true);
        $inserted = 0;
        $skipped = 0;
        $now = now();

        foreach (self::DISTRICTS as $districtName) {
            $key = mb_strtolower($districtName);
            if (isset($existingLookup[$key])) {
                $skipped++;

                continue;
            }

            $payload = [
                'districtName' => $districtName,
                'provinceId' => $provinceId,
                'isActive' => 1,
                'createdAt' => $now,
                'updatedAt' => $now,
            ];

            if (Schema::hasColumn('tbl_ref_district', 'population')) {
                $payload['population'] = null;
            }

            District::query()->create($payload);
            $existingLookup[$key] = true;
            $inserted++;
        }

        $this->command?->info(sprintf(
            'Gilgit Baltistan (provinceId=%d): inserted %d district(s), skipped %d existing.',
            $provinceId,
            $inserted,
            $skipped
        ));
    }
}
