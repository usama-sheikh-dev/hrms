<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\HrmsOrganogram;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Shared behaviour for organogram tier models (head … assistant director).
 *
 * Provides the slice of behaviour that Organization CRUD relies on:
 * a virtual `level`, soft-inactive delete, and active-children checks.
 */
trait HasHrmsOrganogramLevel
{
    /**
     * Virtual organogram level (head, wing, section, …) derived from the model class.
     */
    protected function level(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => HrmsOrganogram::levelForRecord($this),
        );
    }

    /**
     * Organization CRUD never hard-deletes tier rows — status becomes inactive
     *.
     */
    public function delete()
    {
        if (! $this->exists) {
            return null;
        }

        if ($this->status === 'inactive') {
            return true;
        }

        $this->status = 'inactive';

        return $this->save();
    }

    public function hasActiveChildren(): bool
    {
        return HrmsOrganogram::tierHasActiveChildren($this);
    }
}
