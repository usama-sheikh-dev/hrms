<?php

declare(strict_types=1);

/**
 * Restore person full names for portal demo employees (role labels were incorrectly stored in fullName).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * employeeCode => full person name
     *
     * @var array<string, string>
     */
    private const FULL_NAMES_BY_CODE = [
        'DEMO-ED' => 'Ali Ahmed',
        'EMP-2401' => 'Ali Ahmed',
        'NAV-2401' => 'Ali Ahmed',
        'DEMO-DG' => 'Ahmad Khan',
        'EMP-2402' => 'Ahmad Khan',
        'NAV-2402' => 'Ahmad Khan',
        'DEMO-AD1' => 'Hassan Ali',
        'EMP-2403' => 'Hassan Ali',
        'NAV-2403' => 'Hassan Ali',
        'DEMO-AD2' => 'Usman Raza',
        'EMP-2404' => 'Usman Raza',
        'NAV-2404' => 'Usman Raza',
    ];

    /**
     * Role-style names that should never appear as fullName for portal demos.
     *
     * @var list<string>
     */
    private const ROLE_LABEL_FULL_NAMES = [
        'AD I',
        'AD II',
        'Demo Executive Director',
        'Demo Director General (P&D)',
        'Demo Director General',
        'Executive Director',
        'Director General',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees') || ! Schema::hasColumn('hrms_employees', 'fullName')) {
            return;
        }

        foreach (self::FULL_NAMES_BY_CODE as $code => $fullName) {
            DB::table('hrms_employees')
                ->where('employeeCode', $code)
                ->update([
                    'fullName' => $fullName,
                    'updatedAt' => now(),
                ]);
        }

        // Catch rows still holding role labels under known portal emails.
        $emailMap = [
            'ali.ahmed@gmail.com' => 'Ali Ahmed',
            'executive.director@hrms.demo' => 'Ali Ahmed',
            'ahmad.khan@gmail.com' => 'Ahmad Khan',
            'director.general@hrms.demo' => 'Ahmad Khan',
            'hassan.ali@gmail.com' => 'Hassan Ali',
            'ad1@hrms.demo' => 'Hassan Ali',
            'usman.raza@gmail.com' => 'Usman Raza',
            'ad2@hrms.demo' => 'Usman Raza',
        ];

        foreach ($emailMap as $email => $fullName) {
            DB::table('hrms_employees')
                ->where('email', $email)
                ->whereIn('fullName', self::ROLE_LABEL_FULL_NAMES)
                ->update([
                    'fullName' => $fullName,
                    'updatedAt' => now(),
                ]);
        }

        if (Schema::hasTable('login') && Schema::hasColumn('login', 'Name')) {
            $loginNames = [
                'executive.director' => 'Ali Ahmed',
                'director.general' => 'Ahmad Khan',
                'AD1' => 'Hassan Ali',
                'AD2' => 'Usman Raza',
            ];
            foreach ($loginNames as $username => $name) {
                DB::table('login')
                    ->where('username', $username)
                    ->update([
                        'Name' => $name,
                        'updatedAt' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Non-reversible data fix.
    }
};
