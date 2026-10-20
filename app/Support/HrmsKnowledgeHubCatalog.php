<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsKnowledgeArticleCategory;

final class HrmsKnowledgeHubCatalog
{
    /**
     * Legacy slug => display name (badge aliases / empty-table fallback).
     *
     * @var array<string, string>
     */
    private const LEGACY_CATEGORY_LABELS = [
        'policy' => 'Organizational policy',
        'procedure' => 'Office procedure',
        'guideline' => 'Guideline',
        'hr_notice' => 'HR notice',
        'general' => 'General information',
    ];

    /**
     * Dropdown options for article category (id => name from lookup table).
     *
     * @return array<string, string>
     */
    public static function categoryOptions(int|string|null $includeId = null): array
    {
        $options = HrmsKnowledgeArticleCategory::selectOptions($includeId);
        if ($options !== []) {
            return $options;
        }

        // Safe fallback before migrate/seed (synthetic ids are not persisted).
        $fallback = [];
        $i = 1;
        foreach (self::LEGACY_CATEGORY_LABELS as $label) {
            $fallback[(string) $i] = $label;
            $i++;
        }

        return $fallback;
    }

    public static function categoryLabel(?string $categoryName): string
    {
        $raw = trim((string) $categoryName);
        if ($raw === '') {
            return '—';
        }

        $slug = strtolower($raw);
        if (isset(self::LEGACY_CATEGORY_LABELS[$slug])) {
            return self::LEGACY_CATEGORY_LABELS[$slug];
        }

        return $raw;
    }

    /**
     * Badge classes for category chips (same pattern as status / leave-type badges).
     */
    public static function categoryBadgeClass(?string $categoryName): string
    {
        $key = strtolower(trim((string) $categoryName));

        return match ($key) {
            'policy', 'organizational policy' => 'bg-primary/10 text-primary',
            'procedure', 'office procedure' => 'bg-info/10 text-info',
            'guideline' => 'bg-success/10 text-success',
            'hr_notice', 'hr notice' => 'bg-warning/10 text-warning',
            'general', 'general information' => 'bg-secondary/10 text-secondary',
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
