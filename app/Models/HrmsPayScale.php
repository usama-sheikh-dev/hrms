<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsPayScale extends Model
{
    protected $table = 'hrms_pay_scales';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'code',
        'label',
        'numericGrade',
        'scaleType',
    ];

    protected function casts(): array
    {
        return [
            'numericGrade' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(HrmsEmployee::class, 'payScaleId');
    }

    /**
     * @return array<int|string, string>
     */
    public static function selectOptions(?string $scaleType = 'BPS'): array
    {
        return static::query()
            ->when(filled($scaleType), fn ($q) => $q->where('scaleType', $scaleType))
            ->whereNotNull('numericGrade')
            ->orderBy('numericGrade')
            ->orderBy('label')
            ->get()
            ->mapWithKeys(fn (self $scale): array => [
                (int) $scale->id => $scale->label,
            ])
            ->all();
    }

    public static function findIdByBpsLabel(?string $label): ?int
    {
        return self::findIdByPayScaleLabel($label);
    }

    public static function findIdByPayScaleLabel(?string $label): ?int
    {
        if (! filled($label)) {
            return null;
        }

        $normalized = strtoupper(trim((string) $label));
        $normalized = preg_replace('/\s+/', '-', $normalized) ?: $normalized;

        $exact = static::query()
            ->where(function ($query) use ($normalized, $label): void {
                $raw = strtoupper(trim((string) $label));
                $query->whereRaw("UPPER(REPLACE(label, ' ', '-')) = ?", [$normalized])
                    ->orWhereRaw('UPPER(code) = ?', [$normalized])
                    ->orWhereRaw('UPPER(label) = ?', [$raw]);
            })
            ->value('id');

        if ($exact) {
            return (int) $exact;
        }

        if (preg_match('/^(BPS|PPS)[-\s]?(\d{1,2})$/i', $normalized, $matches)) {
            $type = strtoupper($matches[1]);
            $grade = (int) $matches[2];

            $id = static::query()
                ->where('scaleType', $type)
                ->where('numericGrade', $grade)
                ->value('id');

            if ($id) {
                return (int) $id;
            }
        }

        return null;
    }
}
