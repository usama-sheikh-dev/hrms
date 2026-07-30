<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default palette ID
    |--------------------------------------------------------------------------
    | The key of the preset used when no palette is saved in the browser.
    | Must match one of the keys in 'presets' below.
    */
    'default_palette_id' => 'default',

    /*
    |--------------------------------------------------------------------------
    | Dashboard colour palettes
    |--------------------------------------------------------------------------
    | Presets shown in the NVQS dashboard colour dropdown. Each preset has:
    | - name: Label shown in the UI (update to change display name).
    | - colors: Array of 8 hex colours used for cards, widgets, and charts.
    | Add or remove presets here; the dropdown and JS will use this list.
    */
    'presets' => [
        'default' => [
            'name' => 'Default',
            'colors' => [
                '#2F4798',
                '#4B62BE',
                '#10B981',
                '#F59E0B',
                '#EC4899',
                '#EF4444',
                '#ef4444cc',
                '#0F1729',
            ],
        ],
        'ocean' => [
            'name' => 'Ocean',
            'colors' => [
                '#0ea5e9',
                '#06b6d4',
                '#0284c7',
                '#0891b2',
                '#22d3ee',
                '#38bdf8',
                '#7dd3fc',
                '#bae6fd',
            ],
        ],
        'forest' => [
            'name' => 'Forest',
            'colors' => [
                '#059669',
                '#10b981',
                '#34d399',
                '#6ee7b7',
                '#047857',
                '#064e3b',
                '#a7f3d0',
                '#d1fae5',
            ],
        ],
        'sunset' => [
            'name' => 'Sunset',
            'colors' => [
                '#f97316',
                '#fb923c',
                '#f59e0b',
                '#fbbf24',
                '#ef4444',
                '#f87171',
                '#fca5a5',
                '#fecaca',
            ],
        ],
        'monochrome' => [
            'name' => 'Monochrome',
            'colors' => [
                '#374151',
                '#4b5563',
                '#6b7280',
                '#9ca3af',
                '#d1d5db',
                '#e5e7eb',
                '#f3f4f6',
                '#1f2937',
            ],
        ],
        'berry' => [
            'name' => 'Berry',
            'colors' => [
                '#7c3aed',
                '#a855f7',
                '#c084fc',
                '#d946ef',
                '#9333ea',
                '#6d28d9',
                '#a78bfa',
                '#e879f9',
            ],
        ],
        'emerald' => [
            'name' => 'Emerald',
            'colors' => [
                '#0d9488',
                '#14b8a6',
                '#2dd4bf',
                '#5eead4',
                '#0f766e',
                '#134e4a',
                '#99f6e4',
                '#ccfbf1',
            ],
        ],
        'coral' => [
            'name' => 'Coral',
            'colors' => [
                '#e11d48',
                '#f43f5e',
                '#fb7185',
                '#fda4af',
                '#be123c',
                '#9f1239',
                '#fecdd3',
                '#ffe4e6',
            ],
        ],
        'slate' => [
            'name' => 'Slate',
            'colors' => [
                '#475569',
                '#64748b',
                '#94a3b8',
                '#cbd5e1',
                '#334155',
                '#1e293b',
                '#e2e8f0',
                '#f1f5f9',
            ],
        ],
        'autumn' => [
            'name' => 'Autumn',
            'colors' => [
                '#b45309',
                '#d97706',
                '#f59e0b',
                '#fbbf24',
                '#92400e',
                '#78350f',
                '#fde68a',
                '#fef3c7',
            ],
        ],
        'violet' => [
            'name' => 'Violet',
            'colors' => [
                '#5b21b6',
                '#7c3aed',
                '#8b5cf6',
                '#a78bfa',
                '#4c1d95',
                '#3730a3',
                '#c4b5fd',
                '#ede9fe',
            ],
        ],
    ],

];
