<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsKnowledgeArticleCategory;

final class HrmsKnowledgeHubCatalog
{
    /**
     * Legacy slug => display name (used when lookup table is empty / for badge aliases).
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
     * Dropdown options for article category (name => name from lookup table).
     *
     * @return array<string, string>
     */
    public static function categoryOptions(?string $includeName = null): array
    {
        $options = HrmsKnowledgeArticleCategory::selectOptions($includeName);
        if ($options !== []) {
            return $options;
        }

        // Safe fallback before migrate/seed.
        $fallback = [];
        foreach (self::LEGACY_CATEGORY_LABELS as $label) {
            $fallback[$label] = $label;
        }

        $includeName = filled($includeName) ? trim((string) $includeName) : '';
        if ($includeName !== '' && ! array_key_exists($includeName, $fallback)) {
            $fallback = [$includeName => $includeName] + $fallback;
        }

        return $fallback;
    }

    public static function categoryLabel(?string $category): string
    {
        $raw = trim((string) $category);
        if ($raw === '') {
            return '—';
        }

        $options = self::categoryOptions($raw);
        if (isset($options[$raw])) {
            return $options[$raw];
        }

        $slug = strtolower($raw);
        if (isset(self::LEGACY_CATEGORY_LABELS[$slug])) {
            return self::LEGACY_CATEGORY_LABELS[$slug];
        }

        return ucfirst(str_replace('_', ' ', $raw));
    }

    /**
     * Badge classes for category chips (same pattern as status / leave-type badges).
     */
    public static function categoryBadgeClass(?string $category): string
    {
        $key = strtolower(trim((string) $category));

        // Accept both stored display names and legacy slugs.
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
