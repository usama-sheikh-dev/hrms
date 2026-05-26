<?php

/**
 * NAVTTC HQ organogram seed tree (aligned with wireframe navttcOrgMapping.ts).
 *
 * @return array<string, mixed>
 */
return [
    'id' => 'org-head',
    'code' => 'HEAD-ED',
    'name' => 'Executive Director',
    'level' => 'head',
    'children' => [
        [
            'id' => 'org-wing-pd',
            'code' => 'WING-PD',
            'name' => 'Director General (Planning & Development)',
            'level' => 'wing',
            'legacyDepartmentCode' => 'PD',
            'children' => [
                [
                    'id' => 'org-sec-pd-nsis',
                    'code' => 'SEC-NSIS',
                    'name' => 'Director (NSIS)',
                    'level' => 'section',
                    'children' => [[
                        'id' => 'org-ss1-pd-nsis-dd',
                        'code' => 'SS1-DD-NSIS',
                        'name' => 'Deputy Director (NSIS)',
                        'level' => 'sub_section_1',
                        'children' => [[
                            'id' => 'org-ss2-pd-nsis-ad',
                            'code' => 'SS2-AD-NSIS',
                            'name' => 'Assistant Director (NSIS)',
                            'level' => 'sub_section_2',
                        ]],
                    ]],
                ],
                [
                    'id' => 'org-sec-pd-plan',
                    'code' => 'SEC-PLAN',
                    'name' => 'Director (Planning)',
                    'level' => 'section',
                    'children' => [[
                        'id' => 'org-ss1-pd-plan-dd',
                        'code' => 'SS1-DD-PLAN',
                        'name' => 'Deputy Director (Planning)',
                        'level' => 'sub_section_1',
                        'children' => [[
                            'id' => 'org-ss2-pd-plan-ad',
                            'code' => 'SS2-AD-PLAN',
                            'name' => 'Assistant Director (Planning)',
                            'level' => 'sub_section_2',
                        ]],
                    ]],
                ],
                [
                    'id' => 'org-sec-pd-me',
                    'code' => 'SEC-ME',
                    'name' => 'Director (Monitoring & Evaluation)',
                    'level' => 'section',
                    'children' => [[
                        'id' => 'org-ss1-pd-me-dd',
                        'code' => 'SS1-DD-ME',
                        'name' => 'Deputy Director (M&E)',
                        'level' => 'sub_section_1',
                        'children' => [[
                            'id' => 'org-ss2-pd-me-ad',
                            'code' => 'SS2-AD-ME',
                            'name' => 'Assistant Director (M&E)',
                            'level' => 'sub_section_2',
                        ]],
                    ]],
                ],
                [
                    'id' => 'org-sec-pd-innov',
                    'code' => 'SEC-INNOV',
                    'name' => 'Director (Innovation & Partnerships)',
                    'level' => 'section',
                    'children' => [[
                        'id' => 'org-ss1-pd-innov-dd',
                        'code' => 'SS1-DD-INNOV',
                        'name' => 'Deputy Director (Innovation)',
                        'level' => 'sub_section_1',
                        'children' => [[
                            'id' => 'org-ss2-pd-innov-ad',
                            'code' => 'SS2-AD-INNOV',
                            'name' => 'Assistant Director (Innovation)',
                            'level' => 'sub_section_2',
                        ]],
                    ]],
                ],
            ],
        ],
        [
            'id' => 'org-wing-af',
            'code' => 'WING-AF',
            'name' => 'Director General (Administration & Finance)',
            'level' => 'wing',
            'legacyDepartmentCode' => 'AF',
            'children' => [
                ['id' => 'org-sec-af-admin', 'code' => 'SEC-ADMIN', 'name' => 'Director (Administration)', 'level' => 'section', 'children' => [[
                    'id' => 'org-ss1-af-admin-dd', 'code' => 'SS1-DD-ADMIN', 'name' => 'Deputy Director (Administration)', 'level' => 'sub_section_1',
                    'children' => [['id' => 'org-ss2-af-admin-ad', 'code' => 'SS2-AD-ADMIN', 'name' => 'Assistant Director (Administration)', 'level' => 'sub_section_2']],
                ]]],
                ['id' => 'org-sec-af-finance', 'code' => 'SEC-FIN', 'name' => 'Director (Finance)', 'level' => 'section', 'children' => [[
                    'id' => 'org-ss1-af-fin-dd', 'code' => 'SS1-DD-FIN', 'name' => 'Deputy Director (Finance)', 'level' => 'sub_section_1',
                    'children' => [['id' => 'org-ss2-af-fin-ad', 'code' => 'SS2-AD-FIN', 'name' => 'Assistant Director (Finance)', 'level' => 'sub_section_2']],
                ]]],
                ['id' => 'org-sec-af-hr', 'code' => 'SEC-HR', 'name' => 'Director (Human Resource)', 'level' => 'section', 'children' => [[
                    'id' => 'org-ss1-af-hr-dd', 'code' => 'SS1-DD-HR', 'name' => 'Deputy Director (HR)', 'level' => 'sub_section_1',
                    'children' => [['id' => 'org-ss2-af-hr-ad', 'code' => 'SS2-AD-HR', 'name' => 'Assistant Director (HR)', 'level' => 'sub_section_2']],
                ]]],
                ['id' => 'org-sec-af-estate', 'code' => 'SEC-ESTATE', 'name' => 'Director (Estate & Logistics)', 'level' => 'section', 'children' => [[
                    'id' => 'org-ss1-af-estate-dd', 'code' => 'SS1-DD-ESTATE', 'name' => 'Deputy Director (Estate)', 'level' => 'sub_section_1',
                    'children' => [['id' => 'org-ss2-af-estate-ad', 'code' => 'SS2-AD-ESTATE', 'name' => 'Assistant Director (Estate)', 'level' => 'sub_section_2']],
                ]]],
            ],
        ],
        [
            'id' => 'org-wing-ac',
            'code' => 'WING-AC',
            'name' => 'Director General (Accreditation & Certification)',
            'level' => 'wing',
            'legacyDepartmentCode' => 'AC',
            'children' => [
                ['id' => 'org-sec-ac-accred', 'code' => 'SEC-ACCRED', 'name' => 'Director (Accreditation)', 'level' => 'section', 'children' => [[
                    'id' => 'org-ss1-ac-accred-dd', 'code' => 'SS1-DD-ACCRED', 'name' => 'Deputy Director (Accreditation)', 'level' => 'sub_section_1',
                    'children' => [['id' => 'org-ss2-ac-accred-ad', 'code' => 'SS2-AD-ACCRED', 'name' => 'Assistant Director (Accreditation)', 'level' => 'sub_section_2']],
                ]]],
                ['id' => 'org-sec-ac-cert', 'code' => 'SEC-CERT', 'name' => 'Director (Certification)', 'level' => 'section', 'children' => [[
                    'id' => 'org-ss1-ac-cert-dd', 'code' => 'SS1-DD-CERT', 'name' => 'Deputy Director (Certification)', 'level' => 'sub_section_1',
                    'children' => [['id' => 'org-ss2-ac-cert-ad', 'code' => 'SS2-AD-CERT', 'name' => 'Assistant Director (Certification)', 'level' => 'sub_section_2']],
                ]]],
                ['id' => 'org-sec-ac-quality', 'code' => 'SEC-QA', 'name' => 'Director (Quality Assurance)', 'level' => 'section', 'children' => [[
                    'id' => 'org-ss1-ac-qa-dd', 'code' => 'SS1-DD-QA', 'name' => 'Deputy Director (Quality Assurance)', 'level' => 'sub_section_1',
                    'children' => [['id' => 'org-ss2-ac-qa-ad', 'code' => 'SS2-AD-QA', 'name' => 'Assistant Director (Quality Assurance)', 'level' => 'sub_section_2']],
                ]]],
            ],
        ],
        [
            'id' => 'org-wing-sc',
            'code' => 'WING-SC',
            'name' => 'Director General (Sector Coordination)',
            'level' => 'wing',
            'legacyDepartmentCode' => 'SC',
            'children' => [
                ['id' => 'org-sec-sc-curr', 'code' => 'SEC-CURR', 'name' => 'Director (Curricula)', 'level' => 'section', 'children' => [[
                    'id' => 'org-ss1-sc-curr-dd', 'code' => 'SS1-DD-CURR', 'name' => 'Deputy Director (Curricula)', 'level' => 'sub_section_1',
                    'children' => [['id' => 'org-ss2-sc-curr-ad', 'code' => 'SS2-AD-CURR', 'name' => 'Assistant Director (Curricula)', 'level' => 'sub_section_2']],
                ]]],
                ['id' => 'org-sec-sc-standards', 'code' => 'SEC-STD', 'name' => 'Director (Standards)', 'level' => 'section', 'children' => [[
                    'id' => 'org-ss1-sc-std-dd', 'code' => 'SS1-DD-STD', 'name' => 'Deputy Director (Standards)', 'level' => 'sub_section_1',
                    'children' => [['id' => 'org-ss2-sc-std-ad', 'code' => 'SS2-AD-STD', 'name' => 'Assistant Director (Standards)', 'level' => 'sub_section_2']],
                ]]],
                ['id' => 'org-sec-sc-assess', 'code' => 'SEC-ASSESS', 'name' => 'Director (Assessment)', 'level' => 'section', 'children' => [[
                    'id' => 'org-ss1-sc-assess-dd', 'code' => 'SS1-DD-ASSESS', 'name' => 'Deputy Director (Assessment)', 'level' => 'sub_section_1',
                    'children' => [['id' => 'org-ss2-sc-assess-ad', 'code' => 'SS2-AD-ASSESS', 'name' => 'Assistant Director (Assessment)', 'level' => 'sub_section_2']],
                ]]],
            ],
        ],
    ],
];
