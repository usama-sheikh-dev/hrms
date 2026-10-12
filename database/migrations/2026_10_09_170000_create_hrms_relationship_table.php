<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Default Family Tree relationship catalog (display name).
     * Legacy form keys match strtolower(name): spouse, father, …
     *
     * @var list<string>
     */
    public const DEFAULT_RELATIONSHIPS = [
        'Spouse',
        'Father',
        'Mother',
        'Son',
        'Daughter',
        'Brother',
        'Sister',
        'Other',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('hrms_relationship')) {
            Schema::create('hrms_relationship', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 100);
                $table->unsignedSmallInteger('sortOrder')->default(0);
                $table->boolean('isActive')->default(true);
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->unique('name');
                $table->index(['isActive', 'sortOrder']);
            });
        }

        $this->seedDefaults();
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_relationship');
    }

    private function seedDefaults(): void
    {
        if (! Schema::hasTable('hrms_relationship')) {
            return;
        }

        $now = now();

        foreach (self::DEFAULT_RELATIONSHIPS as $index => $name) {
            $exists = DB::table('hrms_relationship')
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->exists();

            if ($exists) {
                DB::table('hrms_relationship')
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->update([
                        'name' => $name,
                        'sortOrder' => $index + 1,
                        'isActive' => true,
                        'updatedAt' => $now,
                    ]);

                continue;
            }

            DB::table('hrms_relationship')->insert([
                'name' => $name,
                'sortOrder' => $index + 1,
                'isActive' => true,
                'createdAt' => $now,
                'updatedAt' => $now,
            ]);
        }
    }
};
