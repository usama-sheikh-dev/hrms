<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Province;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class PakistanDistrictsSeeder extends Seeder
{
    /**
     * @var array<string, list<string>>
     */
    private const GEOJSON_PROVINCE_ALIASES = [
        'AzadKashmir' => ['Azad Jammu Kashmir', 'Azad Kashmir'],
        'Balochistan' => ['Baluchistan', 'Balochistan'],
        'Gilgit-Baltistan' => ['Gilgit Baltistan', 'Gilgit-Baltistan'],
        'Islamabad' => ['ICT', 'Islamabad Capital Territory'],
        'Khyber-Pakhtunkhwa' => ['Khyber Pakhtunkhwa', 'KPK'],
        'Punjab' => ['Punjab'],
        'Sindh' => ['Sindh'],
    ];

    public function run(): void
    {
        if (! File::exists(public_path('assets/data/pakistan-districts-all-divisions.json'))) {
            $this->command?->warn('Pakistan districts GeoJSON not found; skipping district seed.');

            return;
        }

        $payload = json_decode(File::get(public_path('assets/data/pakistan-districts-all-divisions.json')), true);
        $features = $payload['features'] ?? [];

        $provinceLookup = Province::query()
            ->get(['provinceId', 'provinceName'])
            ->keyBy(fn (Province $province): string => strtolower(trim($province->provinceName)));

        // Existing keys: provinceId|lowercase(districtName) — insert only missing districts.
        $existingKeys = District::query()
            ->get(['provinceId', 'districtName'])
            ->mapWithKeys(fn (District $d): array => [
                ((int) $d->provinceId).'|'.strtolower(trim((string) $d->districtName)) => true,
            ])
            ->all();

        $rows = [];
        $seen = [];
        $skipped = 0;

        foreach ($features as $feature) {
            $properties = $feature['properties'] ?? [];
            $geoProvince = trim((string) ($properties['NAME_1'] ?? ''));
            $districtName = trim((string) ($properties['NAME_3'] ?? ''));

            if ($geoProvince === '' || $districtName === '') {
                continue;
            }

            $provinceId = $this->resolveProvinceId($geoProvince, $provinceLookup);
            if ($provinceId === null) {
                continue;
            }

            $key = $provinceId.'|'.strtolower($districtName);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            if (isset($existingKeys[$key])) {
                $skipped++;

                continue;
            }

            $rows[] = [
                'districtName' => $districtName,
                'provinceId' => $provinceId,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            District::query()->insert($chunk);
        }

        $this->command?->info(sprintf(
            'Pakistan districts: inserted %d, skipped %d existing.',
            count($rows),
            $skipped,
        ));
    }

    /**
     * @param  \Illuminate\Support\Collection<string, Province>  $provinceLookup
     */
    private function resolveProvinceId(string $geoProvince, $provinceLookup): ?int
    {
        $aliases = self::GEOJSON_PROVINCE_ALIASES[$geoProvince] ?? [$geoProvince];

        foreach ($aliases as $alias) {
            $match = $provinceLookup->get(strtolower(trim($alias)));
            if ($match instanceof Province) {
                return (int) $match->provinceId;
            }
        }

        foreach ($provinceLookup as $province) {
            $name = strtolower($province->provinceName);
            $needle = strtolower($geoProvince);

            if (str_contains($name, $needle) || str_contains($needle, $name)) {
                return (int) $province->provinceId;
            }
        }

        return null;
    }
}
