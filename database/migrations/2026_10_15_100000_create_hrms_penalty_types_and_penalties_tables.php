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
        if (! Schema::hasTable('hrms_penalty_types')) {
            Schema::create('hrms_penalty_types', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 100);
                $table->unsignedInteger('sortOrder')->default(0);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_penalties')) {
            Schema::create('hrms_penalties', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('penaltyTypeId');
                $table->string('name', 150);
                $table->unsignedInteger('sortOrder')->default(0);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->foreign('penaltyTypeId')
                    ->references('id')
                    ->on('hrms_penalty_types')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
            });
        }

        $this->seedCatalog();
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_penalties');
        Schema::dropIfExists('hrms_penalty_types');
    }

    private function seedCatalog(): void
    {
        if (! Schema::hasTable('hrms_penalty_types') || ! Schema::hasTable('hrms_penalties')) {
            return;
        }

        $now = now();

        $types = [
            ['name' => 'Major', 'sortOrder' => 1],
            ['name' => 'Minor', 'sortOrder' => 2],
        ];

        foreach ($types as $type) {
            $exists = DB::table('hrms_penalty_types')->where('name', $type['name'])->exists();
            if ($exists) {
                DB::table('hrms_penalty_types')
                    ->where('name', $type['name'])
                    ->update([
                        'sortOrder' => $type['sortOrder'],
                        'status' => 'active',
                        'updatedAt' => $now,
                    ]);
            } else {
                DB::table('hrms_penalty_types')->insert([
                    'name' => $type['name'],
                    'sortOrder' => $type['sortOrder'],
                    'status' => 'active',
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ]);
            }
        }

        $typeIdByName = DB::table('hrms_penalty_types')
            ->pluck('id', 'name')
            ->map(fn ($id) => (int) $id)
            ->all();

        $penalties = [
            'Major' => [
                'Reduction to a lower post',
                'Compulsory retirement',
                'Removal from Service',
                'Dismissal from service',
            ],
            'Minor' => [
                'Censure',
                'Withholding of promotion',
                'Withholding of increment',
                'Recovery from pay',
            ],
        ];

        foreach ($penalties as $typeName => $names) {
            $typeId = $typeIdByName[$typeName] ?? null;
            if ($typeId === null) {
                continue;
            }

            foreach (array_values($names) as $index => $name) {
                $exists = DB::table('hrms_penalties')
                    ->where('penaltyTypeId', $typeId)
                    ->where('name', $name)
                    ->exists();

                if ($exists) {
                    DB::table('hrms_penalties')
                        ->where('penaltyTypeId', $typeId)
                        ->where('name', $name)
                        ->update([
                            'sortOrder' => $index + 1,
                            'status' => 'active',
                            'updatedAt' => $now,
                        ]);
                } else {
                    DB::table('hrms_penalties')->insert([
                        'penaltyTypeId' => $typeId,
                        'name' => $name,
                        'sortOrder' => $index + 1,
                        'status' => 'active',
                        'createdAt' => $now,
                        'updatedAt' => $now,
                    ]);
                }
            }
        }
    }
};
