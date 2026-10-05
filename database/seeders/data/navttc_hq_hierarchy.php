<?php

/**
 * Official NAVTTC HQ organogram structure — single source of truth for tree shape.
 *
 * Keys are legacy post titles used for stable seed ids and NAVTTC form fallbacks.
 * The Organization module stores designationId + departmentId on tiers; display name
 * is the department (ED / DG / Dir / DD / AD) via {@see \App\Support\NavttcHqHierarchy::buildOrgTreeSeed()}.
 *
 * @return array<string, array{directors: array<string, array{dds: array<string, list<string>>}>}>
 */
return [
    'Director General (A&F)' => [
        'directors' => [
            'Director (Admn)' => [
                'dds' => [
                    'DD (Admn)' => ['AD (Admn-I)', 'AD (Admn-II)'],
                    'DD (Procurement)' => [],
                    'DD (GA)' => ['AD (GA-I)', 'AD (GA-II)', 'AD/Protocol Officer'],
                ],
            ],
            'Director (Finance)' => [
                'dds' => [
                    'DD (Accounts)' => ['AAO (Accounts)'],
                    'DD (Finance)' => ['AAO (Finance)'],
                    'DDO' => [],
                    'DD (Media)' => [],
                ],
            ],
            'Director (Coord / Legal)' => [
                'dds' => [
                    'DD (Coord / Legal)' => [],
                ],
            ],
        ],
    ],
    'Director General (P&D)' => [
        'directors' => [
            'Director (Planning)' => [
                'dds' => [
                    'DD (P&BD)' => [],
                    'DD (PA-I)' => [],
                    'DD (PA-II)' => [],
                ],
            ],
            'Director (M&E)' => [
                'dds' => [
                    'DD (M&E-I)' => ['AD (M&E)'],
                    'DD (M&E-II)' => [],
                ],
            ],
            'Director (NSIS)' => [
                'dds' => [
                    'DD (NSIS)' => ['AD (Database)'],
                    'DD (JPC)' => [],
                ],
            ],
            'Director (IC)' => [
                'dds' => [
                    'DD (IC)' => ['AD (IC)'],
                ],
            ],
        ],
    ],
    'Director General (S&C)' => [
        'directors' => [
            'Director (S&C)' => [
                'dds' => [
                    'DD (Trg)' => [],
                    'DD (TE)' => [],
                    'DD (VT)' => ['AD (VT)'],
                    'DD (Research)' => ['AD (Research)'],
                ],
            ],
        ],
    ],
    'Director General (A&C)' => [
        'directors' => [
            'Director (Affiliation & Registration)' => [
                'dds' => [
                    'DD (Affiliation)' => [],
                    'DD (Reg.)' => ['AD (Reg.)'],
                ],
            ],
            'Director (Cert. & TTB)' => [
                'dds' => [
                    'DD (Cert./TTB)' => [],
                    'DD (Trade/TTB)' => ['AD TTB/RPL'],
                ],
            ],
            'Director (Accreditation)' => [
                'dds' => [
                    'DD (Accr.-I)' => ['AD (Accr.-I)'],
                    'DD (Accr.-II)' => ['AD (Accr.-II)'],
                ],
            ],
            'Director (Audit)' => [
                'dds' => [
                    'DD (Audit)' => ['AD (Audit)'],
                ],
            ],
        ],
    ],
];
