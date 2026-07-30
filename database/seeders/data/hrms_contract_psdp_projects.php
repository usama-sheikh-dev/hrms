<?php

/**
 * PSDP projects and designations, each linked to one employment type:
 * - SDP → Contract (Project Pay Scales Under PSDP)
 * - PMYSDP → Short Term
 *
 * One spreadsheet row = one dropdown option (same pay scale does not merge posts).
 *
 * @return list<array{
 *     employeeTypeCode: string,
 *     project: array{code: string, name: string},
 *     designations: list<array{sortOrder: int, name: string, payScale: string}>
 * }>
 */
return [
    [
        'employeeTypeCode' => 'contract_psdp',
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
    ],
    [
        'employeeTypeCode' => 'short_term_expert',
        'project' => [
            'code' => 'PMYSDP',
            'name' => 'Prime Minister’s Youth Skill Development Program (PMYSDP)',
        ],
        'designations' => [
            ['sortOrder' => 1, 'name' => 'Deputy Program Coordinator (Planning Monitoring Reporting & Evaluation) Specialist', 'payScale' => 'PPS-09'],
            ['sortOrder' => 2, 'name' => 'Procurement Specialist', 'payScale' => 'PPS-09'],
            ['sortOrder' => 3, 'name' => 'Deputy Program Coordinator Project Implementation', 'payScale' => 'PPS-09'],
            ['sortOrder' => 4, 'name' => 'Labour Market Expert', 'payScale' => 'PPS-09'],
            ['sortOrder' => 5, 'name' => 'Deputy Program Coordinator IT', 'payScale' => 'PPS-09'],
            ['sortOrder' => 6, 'name' => 'Deputy Program Coordinator (Job Placement)', 'payScale' => 'PPS-09'],
            ['sortOrder' => 7, 'name' => 'Software Developer', 'payScale' => 'PPS-09'],
            ['sortOrder' => 8, 'name' => 'Assistant Program Coordinator', 'payScale' => 'PPS-08'],
            ['sortOrder' => 9, 'name' => 'GIS Expert', 'payScale' => 'PPS-08'],
            ['sortOrder' => 10, 'name' => 'Deputy Coordinator M&C / Content Writer', 'payScale' => 'PPS-08'],
            ['sortOrder' => 11, 'name' => 'Data Analyst', 'payScale' => 'PPS-08'],
            ['sortOrder' => 12, 'name' => 'Assistant Coordinator Research Specialist', 'payScale' => 'PPS-08'],
            ['sortOrder' => 13, 'name' => 'Deputy Assistant Program Coordinator', 'payScale' => 'PPS-07'],
            ['sortOrder' => 14, 'name' => 'Legal Advisor', 'payScale' => 'PPS-07'],
            ['sortOrder' => 15, 'name' => 'Program Assistant', 'payScale' => 'PPS-05'],
            ['sortOrder' => 16, 'name' => 'Research Associates', 'payScale' => 'Lump-Sum Pay'],
        ],
    ],
];
