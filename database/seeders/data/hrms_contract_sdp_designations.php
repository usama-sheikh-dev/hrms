<?php

/**
 * Contract (Under PSDP) — Skills Development Program (SDP) designations.
 * Kept for reference; primary seed source is hrms_contract_psdp_projects.php.
 *
 * @return array{
 *     project: array{code: string, name: string},
 *     designations: list<array{sortOrder: int, name: string, payScale: string}>
 * }
 */
return [
    'project' => [
        'code' => 'SDP',
        'name' => 'Skills Development Program (SDP)',
    ],
    'designations' => [
        ['sortOrder' => 1, 'name' => 'Deputy Program Coordinator (Planning Monitoring Reporting & Evaluation)', 'payScale' => 'PPS-09'],
        ['sortOrder' => 2, 'name' => 'Deputy Coordinator M&C / Content Writer', 'payScale' => 'PPS-08'],
        ['sortOrder' => 3, 'name' => 'Data Analyst', 'payScale' => 'PPS-08'],
        ['sortOrder' => 4, 'name' => 'MIS Expert', 'payScale' => 'PPS-08'],
        ['sortOrder' => 5, 'name' => 'Software Architect', 'payScale' => 'PPS-08'],
        ['sortOrder' => 6, 'name' => 'Assistant Coordinator (G&C)', 'payScale' => 'PPS-07'],
        ['sortOrder' => 7, 'name' => 'Web Developer', 'payScale' => 'PPS-07'],
        ['sortOrder' => 8, 'name' => 'Software Developer', 'payScale' => 'PPS-07'],
        ['sortOrder' => 9, 'name' => 'Network Administration', 'payScale' => 'PPS-07'],
        ['sortOrder' => 10, 'name' => 'Data Base Admin', 'payScale' => 'PPS-07'],
        ['sortOrder' => 11, 'name' => 'Mobile App Developer', 'payScale' => 'PPS-07'],
        ['sortOrder' => 12, 'name' => 'Call Center Agent', 'payScale' => 'PPS-06'],
        ['sortOrder' => 13, 'name' => 'Program Assistant', 'payScale' => 'PPS-05'],
    ],
];
