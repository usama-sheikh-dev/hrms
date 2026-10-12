<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\HrmsOffice;
use App\Support\HrmsOfficeScope;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * officeId FK is the source of truth; officeScope is a derived type string for UI/compat.
 */
trait HasHrmsOfficeId
{
    public function office(): BelongsTo
    {
        return $this->belongsTo(HrmsOffice::class, 'officeId');
    }

    /**
     * Virtual officeScope from catalog type (column may be dropped).
     */
    protected function officeScope(): Attribute
    {
        return Attribute::make(
            get: function (?string $value): ?string {
                if ($this->relationLoaded('office') && $this->office) {
                    return (string) $this->office->type;
                }

                if (filled($this->attributes['officeId'] ?? null)) {
                    $type = HrmsOffice::query()
                        ->whereKey((int) $this->attributes['officeId'])
                        ->value('type');

                    if (filled($type)) {
                        return (string) $type;
                    }
                }

                // Legacy column fallback while migrating.
                return filled($value) ? (string) $value : null;
            },
        );
    }

    public function scopeOfficeScope($query, string $scope)
    {
        return HrmsOfficeScope::constrainQueryToType($query, $scope);
    }

    public function scopeOfOfficeType($query, ?string $type)
    {
        return HrmsOfficeScope::constrainQueryToType($query, $type);
    }
}
