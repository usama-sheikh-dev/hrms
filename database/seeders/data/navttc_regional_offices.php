<?php

declare(strict_types=1);

/**
 * NAVTTC regional / sub office pairs (April 2024 organogram).
 * Matched by name under the default head (no externalId / code on tier tables).
 *
 * @return list<array{name: string, subOffice: array{name: string}}>
 */
return [
    [
        'name' => 'RO (ICT)',
        'subOffice' => [
            'name' => 'SO (GB & AJK)',
        ],
    ],
    [
        'name' => 'RO (Karachi)',
        'subOffice' => [
            'name' => 'SO (Larkana)',
        ],
    ],
    [
        'name' => 'RO (Lahore)',
        'subOffice' => [
            'name' => 'SO (Multan)',
        ],
    ],
    [
        'name' => 'RO (Peshawar)',
        'subOffice' => [
            'name' => 'SO (FATA)',
        ],
    ],
    [
        'name' => 'RO (Quetta)',
        'subOffice' => [
            'name' => 'SO (Gawadar)',
        ],
    ],
];
