<?php

/**
 * Regular + Deputation designations (sanctioned posts with substantive BPS).
 * Same titles for both employment types; the seeder creates a separate
 * hrms_designations row per type (Regular id vs Deputation id).
 *
 * Optional orgType maps BPS-17+ organogram posts used by Organization tiers.
 *
 * @return list<array{sortOrder: int, name: string, bps: int, orgType?: string}>
 */
return [
    ['sortOrder' => 1, 'name' => 'Executive Director', 'bps' => 21, 'orgType' => 'Head'],
    ['sortOrder' => 2, 'name' => 'Director General', 'bps' => 20, 'orgType' => 'Director General (Wing)'],
    ['sortOrder' => 3, 'name' => 'Director', 'bps' => 19, 'orgType' => 'Director'],
    ['sortOrder' => 4, 'name' => 'Deputy Director', 'bps' => 18, 'orgType' => 'Deputy Director'],
    ['sortOrder' => 5, 'name' => 'Assistant Director', 'bps' => 17, 'orgType' => 'Assistant Director'],
    ['sortOrder' => 6, 'name' => 'Assistant Accounts Officer (Accounts)', 'bps' => 17],
    ['sortOrder' => 7, 'name' => 'Assistant Accounts Officer (Finance)', 'bps' => 17],
    ['sortOrder' => 8, 'name' => 'Private Secretary', 'bps' => 17],
    ['sortOrder' => 9, 'name' => 'APS', 'bps' => 16],
    ['sortOrder' => 10, 'name' => 'Librarian / Building Care Taker', 'bps' => 16],
    ['sortOrder' => 11, 'name' => 'Mechanical Transport Officer', 'bps' => 16],
    ['sortOrder' => 12, 'name' => 'Cashier', 'bps' => 16],
    ['sortOrder' => 13, 'name' => 'Assistant', 'bps' => 15],
    ['sortOrder' => 14, 'name' => 'Stenotypist', 'bps' => 14],
    ['sortOrder' => 15, 'name' => 'Data Entry Operator', 'bps' => 14],
    ['sortOrder' => 16, 'name' => 'Receptionist', 'bps' => 12],
    ['sortOrder' => 17, 'name' => 'Hardware Technician', 'bps' => 10],
    ['sortOrder' => 18, 'name' => 'General Maintenance Worker', 'bps' => 9],
    ['sortOrder' => 19, 'name' => 'Dispatch Rider', 'bps' => 4],
    ['sortOrder' => 20, 'name' => 'Driver', 'bps' => 4],
    ['sortOrder' => 21, 'name' => 'DMO', 'bps' => 4],
    ['sortOrder' => 22, 'name' => 'Electrician', 'bps' => 4],
    ['sortOrder' => 23, 'name' => 'Naib Qasid', 'bps' => 1],
    ['sortOrder' => 24, 'name' => 'Chowkidar', 'bps' => 1],
    ['sortOrder' => 25, 'name' => 'Sanitary Workers', 'bps' => 1],
];
