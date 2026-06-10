<?php



declare(strict_types=1);



namespace Database\Seeders;



use App\Models\HrmsEmployee;

use App\Models\HrmsEmployeeType;

use App\Support\HrmsEmployeeAppointmentTerms;

use Illuminate\Database\Seeder;



class HrmsEmployeeTypesSeeder extends Seeder

{

  public function run(): void

  {

    $rows = [

      [

        'code' => 'regular',

        'name' => 'Regular',

        'sortOrder' => 1,

        'calculationBasis' => HrmsEmployeeAppointmentTerms::BASIS_DOB_RETIREMENT_AGE,

        'retirementAgeYears' => 60,

        'durationLabel' => 'Till age 60',

        'appointmentNotes' => 'Regular appointment — tenure till age 60, calculated from date of birth.',

        'isExtendable' => false,

      ],

      [

        'code' => 'promotion',

        'name' => 'Promotion',

        'sortOrder' => 2,

        'calculationBasis' => HrmsEmployeeAppointmentTerms::BASIS_DOB_RETIREMENT_AGE,

        'retirementAgeYears' => 60,

        'durationLabel' => 'Till age 60',

        'appointmentNotes' => 'Promotion — tenure till age 60, calculated from date of birth.',

        'isExtendable' => false,

      ],

      [

        'code' => 'pps',

        'name' => 'Contract — Project Pay Scale (PPS)',

        'sortOrder' => 3,

        'calculationBasis' => HrmsEmployeeAppointmentTerms::BASIS_JOINING_DURATION,

        'durationYears' => 1,

        'durationLabel' => '1 yr (ext.)',

        'appointmentNotes' => 'Project Pay Scale (PPS). Term calculated from joining date and may be extended.',

        'isExtendable' => true,

      ],

      [

        'code' => 'spps',

        'name' => 'Contract — Special Professional Pay Scale (SPPS)',

        'sortOrder' => 4,

        'calculationBasis' => HrmsEmployeeAppointmentTerms::BASIS_JOINING_DURATION,

        'durationYears' => 1,

        'durationLabel' => '1 yr (ext.)',

        'appointmentNotes' => 'Special Professional Pay Scale (SPPS). Term calculated from joining date and may be extended.',

        'isExtendable' => true,

      ],

      [

        'code' => 'short_term_expert',

        'name' => 'Contract — Short Term Expert',

        'sortOrder' => 5,

        'calculationBasis' => HrmsEmployeeAppointmentTerms::BASIS_JOINING_DURATION,

        'durationDays' => 89,

        'durationLabel' => '89 days (ext.)',

        'appointmentNotes' => 'Short Term Expert — 89 days from joining date (extendable).',

        'isExtendable' => true,

      ],

      [

        'code' => 'deputation',

        'name' => 'Deputation',

        'sortOrder' => 6,

        'calculationBasis' => HrmsEmployeeAppointmentTerms::BASIS_JOINING_DURATION,

        'durationYears' => 3,

        'maxExtensionYears' => 2,

        'durationLabel' => '3 yrs +2 yr ext.',

        'appointmentNotes' => 'Deputation is initially for 3 years and may be extended for a further period of 2 years.',

        'isExtendable' => true,

      ],

      [

        'code' => 'acting_charge',

        'name' => 'Acting Charge',

        'sortOrder' => 7,

        'calculationBasis' => HrmsEmployeeAppointmentTerms::BASIS_JOINING_DURATION,

        'durationDays' => 89,

        'durationLabel' => '89 days',

        'appointmentNotes' => 'Acting Charge — 89 days from joining date.',

        'isExtendable' => false,

      ],

      [

        'code' => 'additional_charge',

        'name' => 'Additional Charge',

        'sortOrder' => 8,

        'calculationBasis' => HrmsEmployeeAppointmentTerms::BASIS_JOINING_DURATION,

        'durationDays' => 89,

        'durationLabel' => '89 days',

        'appointmentNotes' => 'Additional Charge — 89 days from joining date.',

        'isExtendable' => false,

      ],

      [

        'code' => 'current_charge',

        'name' => 'Current Charge',

        'sortOrder' => 9,

        'calculationBasis' => HrmsEmployeeAppointmentTerms::BASIS_JOINING_DURATION,

        'durationDays' => 89,

        'durationLabel' => '89 days',

        'appointmentNotes' => 'Current Charge — 89 days from joining date.',

        'isExtendable' => false,

      ],

      [

        'code' => 'resource_person',

        'name' => 'Resource Person',

        'sortOrder' => 10,

        'calculationBasis' => HrmsEmployeeAppointmentTerms::BASIS_JOINING_DURATION,

        'durationDays' => 89,

        'durationLabel' => '89 days',

        'appointmentNotes' => 'Resource Person — 89 days from joining date.',

        'isExtendable' => false,

      ],

    ];



    foreach ($rows as $row) {

      HrmsEmployeeType::query()->updateOrCreate(

        ['code' => $row['code']],

        [

          'name' => $row['name'],

          'sortOrder' => $row['sortOrder'],

          'status' => 'active',

          'calculationBasis' => $row['calculationBasis'],

          'retirementAgeYears' => $row['retirementAgeYears'] ?? null,

          'durationDays' => $row['durationDays'] ?? null,

          'durationMonths' => $row['durationMonths'] ?? null,

          'durationYears' => $row['durationYears'] ?? null,

          'maxExtensionYears' => $row['maxExtensionYears'] ?? null,

          'isExtendable' => $row['isExtendable'] ?? false,

          'durationLabel' => $row['durationLabel'] ?? null,

          'appointmentNotes' => $row['appointmentNotes'] ?? null,

        ],

      );

    }



    $this->migrateLegacyAppointmentTypes();



    $legacyCodes = [

      'full_time',

      'part_time',

      'contract',

      'intern',

      'project_based',

      'adp',

      'nvqf',

      'skills',

      'dpl',

    ];



    $regularId = HrmsEmployeeType::query()->where('code', 'regular')->value('id');

    $legacyIds = HrmsEmployeeType::query()

      ->whereIn('code', $legacyCodes)

      ->pluck('id')

      ->all();



    if ($regularId && $legacyIds !== []) {

      HrmsEmployee::query()

        ->whereIn('employeeTypeId', $legacyIds)

        ->update(['employeeTypeId' => $regularId]);

    }



    HrmsEmployeeType::query()

      ->whereIn('code', $legacyCodes)

      ->update(['status' => 'inactive']);

  }



  private function migrateLegacyAppointmentTypes(): void

  {

    $ppsId = HrmsEmployeeType::query()->where('code', 'pps')->value('id');

    $sppsId = HrmsEmployeeType::query()->where('code', 'spps')->value('id');



    $legacyPpsCodes = ['pps_6_months', 'pps_1_year', 'pps_5_years'];

    $legacySppsCodes = ['spps_1_year'];



    if ($ppsId) {

      $legacyPpsIds = HrmsEmployeeType::query()

        ->whereIn('code', $legacyPpsCodes)

        ->pluck('id')

        ->all();



      if ($legacyPpsIds !== []) {

        HrmsEmployee::query()

          ->whereIn('employeeTypeId', $legacyPpsIds)

          ->update(['employeeTypeId' => $ppsId]);



        HrmsEmployeeType::query()

          ->whereIn('code', $legacyPpsCodes)

          ->update(['status' => 'inactive']);

      }

    }



    if ($sppsId) {

      $legacySppsIds = HrmsEmployeeType::query()

        ->whereIn('code', $legacySppsCodes)

        ->pluck('id')

        ->all();



      if ($legacySppsIds !== []) {

        HrmsEmployee::query()

          ->whereIn('employeeTypeId', $legacySppsIds)

          ->update(['employeeTypeId' => $sppsId]);



        HrmsEmployeeType::query()

          ->whereIn('code', $legacySppsCodes)

          ->update(['status' => 'inactive']);

      }

    }

  }

}

