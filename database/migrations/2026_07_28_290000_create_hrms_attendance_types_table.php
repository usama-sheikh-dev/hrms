<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_attendance_types')) {
            $this->seedDefaultTypes();

            return;
        }

        Schema::create('hrms_attendance_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->unsignedInteger('sortOrder')->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
        });

        $this->seedDefaultTypes();
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_attendance_types');
    }

    private function seedDefaultTypes(): void
    {
        $now = now();
        $defaults = [
            ['code' => 'present', 'name' => 'Present', 'sortOrder' => 1],
            ['code' => 'absent', 'name' => 'Absent', 'sortOrder' => 2],
            ['code' => 'late', 'name' => 'Late', 'sortOrder' => 3],
            ['code' => 'on_duty', 'name' => 'On-Duty', 'sortOrder' => 4],
            ['code' => 'too_late', 'name' => 'Too Late', 'sortOrder' => 5],
            ['code' => 'official_duty', 'name' => 'Official Duty', 'sortOrder' => 6],
            ['code' => 'earned_leave', 'name' => 'Earned Leave', 'sortOrder' => 7],
            ['code' => 'official_tour', 'name' => 'Official Tour', 'sortOrder' => 8],
        ];

        foreach ($defaults as $type) {
            $exists = DB::table('hrms_attendance_types')
                ->where('code', $type['code'])
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('hrms_attendance_types')->insert([
                'code' => $type['code'],
                'name' => $type['name'],
                'sortOrder' => $type['sortOrder'],
                'status' => 'active',
                'createdAt' => $now,
                'updatedAt' => $now,
            ]);
        }
    }
};
