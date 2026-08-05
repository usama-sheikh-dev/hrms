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
     * Badge classes for category chips (same pattern as status / leave-type badges).
     */
    public static function categoryBadgeClass(?string $category): string
    {
        return match (strtolower(trim((string) $category))) {
            'policy' => 'bg-primary/10 text-primary',
            'procedure' => 'bg-info/10 text-info',
            'guideline' => 'bg-success/10 text-success',
            'hr_notice' => 'bg-warning/10 text-warning',
            'general' => 'bg-secondary/10 text-secondary',
            default => 'bg-secondary/10 text-secondary',
        };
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

    public static function statusBadgeClass(?string $status): string
    {
        return match (strtolower(trim((string) $status))) {
            'published' => 'bg-success/10 text-success',
            'draft' => 'bg-secondary/10 text-secondary',
            default => 'bg-secondary/10 text-secondary',
        };
    }
}
