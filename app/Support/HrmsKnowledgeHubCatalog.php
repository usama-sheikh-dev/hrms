<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsKnowledgeHubCatalog
{
    /**
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return [
            'policy' => __('Organizational policy'),
            'procedure' => __('Office procedure'),
            'guideline' => __('Guideline'),
            'hr_notice' => __('HR notice'),
            'general' => __('General information'),
        ];
    }

    public static function categoryLabel(?string $category): string
    {
        $key = strtolower(trim((string) $category));

        return self::categoryOptions()[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            'draft' => __('Draft'),
            'published' => __('Published'),
        ];
    }
}
