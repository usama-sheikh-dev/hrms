<?php

declare(strict_types=1);

use App\Support\HrmsOfficeScope;
use App\Support\NavttcRegionalHierarchy;

/**
 * Regional & sub office wing trees (April 2024 organogram PDF).
 * HQ wings (org-wing-pd/af/ac/sc) are managed separately and are not listed here.
 *
 * @return list<array{parentExternalId: string, officeScope: string, wings: list<array<string, mixed>>}>
 */
$ro = HrmsOfficeScope::REGIONAL_OFFICE;
$so = HrmsOfficeScope::SUB_OFFICE;

$ddAd = static fn (string $dd, ?string $ad = null): array => ['dd' => $dd, 'ad' => $ad];

return [
    [
        'parentExternalId' => 'org-ro-ict',
        'officeScope' => $ro,
        'wings' => [
            NavttcRegionalHierarchy::wingWithSections(
                'org-ro-ict-wing-dg',
                'RO-ICT-DG',
                'Director General (ICT)',
                $ro,
                [
                    [
                        'name' => 'Director (ICT)',
                        'ddBranches' => [
                            $ddAd('Deputy Director', 'Assistant Director'),
                            $ddAd('Deputy Director', 'Assistant Director'),
                            $ddAd('Deputy Director', 'Assistant Director'),
                        ],
                    ],
                    [
                        'name' => 'Director (CoE)',
                        'ddBranches' => [
                            $ddAd('Deputy Director', 'Assistant Director'),
                            $ddAd('Deputy Director', 'Assistant Director'),
                            $ddAd('Deputy Director', 'Assistant Director'),
                        ],
                    ],
                ],
            ),
        ],
    ],
    [
        'parentExternalId' => 'org-so-gb-ajk',
        'officeScope' => $so,
        'wings' => [
            NavttcRegionalHierarchy::wingNode(
                'org-so-gb-ajk-wing-dir',
                'SO-GB-DG',
                'Director General (SO GB & AJK)',
                $so,
                'Director (SO-GB)',
                [
                    $ddAd('Deputy Director (SO-GB)'),
                    $ddAd('Deputy Director (SO-AJ&K)', 'Assistant Director'),
                ],
            ),
        ],
    ],
    [
        'parentExternalId' => 'org-ro-karachi',
        'officeScope' => $ro,
        'wings' => [
            NavttcRegionalHierarchy::wingNode(
                'org-ro-karachi-wing-dg',
                'RO-KHI-DG',
                'Director General (RO Karachi)',
                $ro,
                'Director',
                [
                    $ddAd('Deputy Director', 'Assistant Director'),
                    $ddAd('Deputy Director', 'Assistant Director'),
                    $ddAd('Deputy Director'),
                ],
            ),
        ],
    ],
    [
        'parentExternalId' => 'org-so-larkana',
        'officeScope' => $so,
        'wings' => [
            NavttcRegionalHierarchy::wingNode(
                'org-so-larkana-wing-dg',
                'SO-LRK-DG',
                'Director General (SO Larkana)',
                $so,
                'Director (SO Larkana)',
                [
                    $ddAd('Deputy Director (SO-Larkana)'),
                ],
            ),
        ],
    ],
    [
        'parentExternalId' => 'org-ro-lahore',
        'officeScope' => $ro,
        'wings' => [
            NavttcRegionalHierarchy::wingNode(
                'org-ro-lahore-wing-dg',
                'RO-LHR-DG',
                'Director General (RO Lahore)',
                $ro,
                'Director',
                [
                    $ddAd('Deputy Director', 'Assistant Director'),
                    $ddAd('Deputy Director', 'Assistant Director'),
                    $ddAd('Deputy Director', 'Assistant Director'),
                ],
            ),
        ],
    ],
    [
        'parentExternalId' => 'org-so-multan',
        'officeScope' => $so,
        'wings' => [
            NavttcRegionalHierarchy::wingNode(
                'org-so-multan-wing-dg',
                'SO-MLT-DG',
                'Director General (SO Multan)',
                $so,
                'Director (SO Multan)',
                [
                    $ddAd('Deputy Director (SO-Multan)', 'Assistant Director'),
                ],
            ),
        ],
    ],
    [
        'parentExternalId' => 'org-ro-peshawar',
        'officeScope' => $ro,
        'wings' => [
            NavttcRegionalHierarchy::wingNode(
                'org-ro-peshawar-wing-dg',
                'RO-PSH-DG',
                'Director General (RO Peshawar)',
                $ro,
                'Director',
                [
                    $ddAd('Deputy Director', 'Assistant Director'),
                    $ddAd('Deputy Director', 'Assistant Director'),
                    $ddAd('Deputy Director'),
                ],
            ),
        ],
    ],
    [
        'parentExternalId' => 'org-so-fata',
        'officeScope' => $so,
        'wings' => [
            NavttcRegionalHierarchy::wingNode(
                'org-so-fata-wing-dg',
                'SO-FATA-DG',
                'Director General (SO FATA)',
                $so,
                'Director (SO FATA)',
                [
                    $ddAd('Deputy Director (SO-FATA)'),
                ],
            ),
        ],
    ],
    [
        'parentExternalId' => 'org-ro-quetta',
        'officeScope' => $ro,
        'wings' => [
            NavttcRegionalHierarchy::wingNode(
                'org-ro-quetta-wing-dg',
                'RO-QTA-DG',
                'Director General (RO Quetta)',
                $ro,
                'Director',
                [
                    $ddAd('Deputy Director', 'Assistant Director'),
                    $ddAd('Deputy Director', 'Assistant Director'),
                ],
            ),
        ],
    ],
    [
        'parentExternalId' => 'org-so-gawadar',
        'officeScope' => $so,
        'wings' => [
            NavttcRegionalHierarchy::wingNode(
                'org-so-gawadar-wing-dg',
                'SO-GWD-DG',
                'Director General (SO Gawadar)',
                $so,
                'Director (SO Gawadar)',
                [
                    $ddAd('Deputy Director (SO-Gawadar)'),
                ],
            ),
        ],
    ],
];
