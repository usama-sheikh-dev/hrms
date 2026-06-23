<?php

declare(strict_types=1);

/**
 * NAVTTC regional / sub office pairs (April 2024 organogram).
 *
 * @return list<array{id: string, code: string, name: string, subOffice: array{id: string, code: string, name: string}}>
 */
return [
    [
        'id' => 'org-ro-ict',
        'code' => 'RO-ICT',
        'name' => 'RO (ICT)',
        'subOffice' => [
            'id' => 'org-so-gb-ajk',
            'code' => 'SO-GB-AJK',
            'name' => 'SO (GB & AJK)',
        ],
    ],
    [
        'id' => 'org-ro-karachi',
        'code' => 'RO-KARACHI',
        'name' => 'RO (Karachi)',
        'subOffice' => [
            'id' => 'org-so-larkana',
            'code' => 'SO-LARKANA',
            'name' => 'SO (Larkana)',
        ],
    ],
    [
        'id' => 'org-ro-lahore',
        'code' => 'RO-LAHORE',
        'name' => 'RO (Lahore)',
        'subOffice' => [
            'id' => 'org-so-multan',
            'code' => 'SO-MULTAN',
            'name' => 'SO (Multan)',
        ],
    ],
    [
        'id' => 'org-ro-peshawar',
        'code' => 'RO-PESHAWAR',
        'name' => 'RO (Peshawar)',
        'subOffice' => [
            'id' => 'org-so-fata',
            'code' => 'SO-FATA',
            'name' => 'SO (FATA)',
        ],
    ],
    [
        'id' => 'org-ro-quetta',
        'code' => 'RO-QUETTA',
        'name' => 'RO (Quetta)',
        'subOffice' => [
            'id' => 'org-so-gawadar',
            'code' => 'SO-GAWADAR',
            'name' => 'SO (Gawadar)',
        ],
    ],
];
