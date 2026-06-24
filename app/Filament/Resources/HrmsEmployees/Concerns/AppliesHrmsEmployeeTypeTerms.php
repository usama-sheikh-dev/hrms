<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Models\HrmsEmployeeType;
use App\Support\HrmsEmployeeTypeTerms;

trait AppliesHrmsEmployeeTypeTerms
{
  /**
   * @param  array<string, mixed>  $data
   * @return array<string, mixed>
   */
  protected function applyEmployeeTypeTerms(array $data): array
  {
    $typeId = $data['employeeTypeId'] ?? null;
    if (! filled($typeId)) {
      return $data;
    }

    $type = HrmsEmployeeType::query()->find((int) $typeId);
    if (! $type instanceof HrmsEmployeeType) {
      return $data;
    }

    $terms = HrmsEmployeeTypeTerms::resolve(
      $type,
      $data['dateOfBirth'] ?? null,
      $data['joiningDate'] ?? null,
    );

    if (filled($terms['duration'])) {
      $data['duration'] = $terms['duration'];
    }

    $data['dateOfRetirement'] = $terms['dateOfRetirement'];

    return $data;
  }
}
