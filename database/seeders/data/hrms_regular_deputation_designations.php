<?php

/**
 * Regular + Deputation designations (sanctioned posts with substantive BPS).
 * Same titles for both employment types; the seeder creates a separate
 * hrms_designations row per type (Regular id vs Deputation id).
 *
 * @return list<array{sortOrder: int, name: string, bps: int, allowsTimeScale: bool}>
 */
return [
    ['sortOrder' => 1, 'name' => 'Executive Director', 'bps' => 21, 'allowsTimeScale' => true],
    ['sortOrder' => 2, 'name' => 'Director General', 'bps' => 20, 'allowsTimeScale' => true],
    ['sortOrder' => 3, 'name' => 'Director', 'bps' => 19, 'allowsTimeScale' => true],
    ['sortOrder' => 4, 'name' => 'Deputy Director', 'bps' => 18, 'allowsTimeScale' => true],
    ['sortOrder' => 5, 'name' => 'Assistant Director', 'bps' => 17, 'allowsTimeScale' => true],
    ['sortOrder' => 6, 'name' => 'Assistant Accounts Officer (Accounts)', 'bps' => 17, 'allowsTimeScale' => true],
    ['sortOrder' => 7, 'name' => 'Assistant Accounts Officer (Finance)', 'bps' => 17, 'allowsTimeScale' => true],
    ['sortOrder' => 8, 'name' => 'Private Secretary', 'bps' => 17, 'allowsTimeScale' => true],
    ['sortOrder' => 9, 'name' => 'APS', 'bps' => 16, 'allowsTimeScale' => true],
    ['sortOrder' => 10, 'name' => 'Librarian / Building Care Taker', 'bps' => 16, 'allowsTimeScale' => true],
    ['sortOrder' => 11, 'name' => 'Mechanical Transport Officer', 'bps' => 16, 'allowsTimeScale' => true],
    ['sortOrder' => 12, 'name' => 'Cashier', 'bps' => 16, 'allowsTimeScale' => true],
    ['sortOrder' => 13, 'name' => 'Assistant', 'bps' => 15, 'allowsTimeScale' => true],
    ['sortOrder' => 14, 'name' => 'Stenotypist', 'bps' => 14, 'allowsTimeScale' => true],
    ['sortOrder' => 15, 'name' => 'Data Entry Operator', 'bps' => 14, 'allowsTimeScale' => true],
    ['sortOrder' => 16, 'name' => 'Receptionist', 'bps' => 12, 'allowsTimeScale' => true],
    ['sortOrder' => 17, 'name' => 'Hardware Technician', 'bps' => 10, 'allowsTimeScale' => true],
    ['sortOrder' => 18, 'name' => 'General Maintenance Worker', 'bps' => 9, 'allowsTimeScale' => true],
    ['sortOrder' => 19, 'name' => 'Dispatch Rider', 'bps' => 4, 'allowsTimeScale' => true],
    ['sortOrder' => 20, 'name' => 'Driver', 'bps' => 4, 'allowsTimeScale' => true],
    ['sortOrder' => 21, 'name' => 'DMO', 'bps' => 4, 'allowsTimeScale' => true],
    ['sortOrder' => 22, 'name' => 'Electrician', 'bps' => 4, 'allowsTimeScale' => true],
    ['sortOrder' => 23, 'name' => 'Naib Qasid', 'bps' => 1, 'allowsTimeScale' => true],
    ['sortOrder' => 24, 'name' => 'Chowkidar', 'bps' => 1, 'allowsTimeScale' => true],
    ['sortOrder' => 25, 'name' => 'Sanitary Workers', 'bps' => 1, 'allowsTimeScale' => true],
];
