<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Designations: payScaleLabel → payScaleGrade
        if (Schema::hasTable('hrms_designations') && Schema::hasColumn('hrms_designations', 'payScaleLabel')) {
            Schema::table('hrms_designations', function (Blueprint $table): void {
                if (! Schema::hasColumn('hrms_designations', 'payScaleGrade')) {
                    $table->string('payScaleGrade', 50)->nullable()->after('name');
                }
            });

            DB::table('hrms_designations')->orderBy('id')->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('hrms_designations')
                        ->where('id', $row->id)
                        ->update(['payScaleGrade' => $row->payScaleLabel]);
                }
            });

            Schema::table('hrms_designations', function (Blueprint $table): void {
                $table->dropColumn('payScaleLabel');
            });
        } elseif (Schema::hasTable('hrms_designations') && ! Schema::hasColumn('hrms_designations', 'payScaleGrade')) {
            Schema::table('hrms_designations', function (Blueprint $table): void {
                $table->string('payScaleGrade', 50)->nullable()->after('name');
            });
        }

        // 2) Employees: replace payScaleId FK with payScaleGrade string from designation / catalog
        if (Schema::hasTable('hrms_employees')) {
            if (! Schema::hasColumn('hrms_employees', 'payScaleGrade')) {
                Schema::table('hrms_employees', function (Blueprint $table): void {
                    $table->string('payScaleGrade', 50)->nullable()->after('designationId');
                });
            }

            if (Schema::hasColumn('hrms_employees', 'payScaleId')) {
                $this->backfillEmployeePayScaleGrade();
                $this->dropForeignKeysOn('hrms_employees', ['payScaleId']);
                Schema::table('hrms_employees', function (Blueprint $table): void {
                    $table->dropColumn('payScaleId');
                });
            }
        }

        // 3) Posts: replace payScaleId with payScaleGrade
        if (Schema::hasTable('hrms_posts')) {
            if (! Schema::hasColumn('hrms_posts', 'payScaleGrade')) {
                Schema::table('hrms_posts', function (Blueprint $table): void {
                    $table->string('payScaleGrade', 50)->nullable()->after('designationId');
                });
            }

            if (Schema::hasColumn('hrms_posts', 'payScaleId')) {
                $this->backfillPostPayScaleGrade();
                $this->dropForeignKeysOn('hrms_posts', ['payScaleId']);
                Schema::table('hrms_posts', function (Blueprint $table): void {
                    $table->dropColumn('payScaleId');
                });
            }
        }

        // 4) Employee postings: drop unused actualPayScaleId
        if (Schema::hasTable('hrms_employee_postings') && Schema::hasColumn('hrms_employee_postings', 'actualPayScaleId')) {
            $this->dropForeignKeysOn('hrms_employee_postings', ['actualPayScaleId']);
            Schema::table('hrms_employee_postings', function (Blueprint $table): void {
                $table->dropColumn('actualPayScaleId');
            });
        }

        // 5) Drop pay scales catalog
        Schema::dropIfExists('hrms_pay_scales');
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_pay_scales')) {
            Schema::create('hrms_pay_scales', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 30)->nullable();
                $table->string('label', 150);
                $table->unsignedTinyInteger('numericGrade')->nullable();
                $table->string('scaleType', 50)->nullable();
                $table->timestamp('createdAt')->nullable();
                $table->timestamp('updatedAt')->nullable();
            });
        }

        if (Schema::hasTable('hrms_designations') && Schema::hasColumn('hrms_designations', 'payScaleGrade')) {
            Schema::table('hrms_designations', function (Blueprint $table): void {
                if (! Schema::hasColumn('hrms_designations', 'payScaleLabel')) {
                    $table->string('payScaleLabel', 50)->nullable()->after('name');
                }
            });

            DB::table('hrms_designations')->orderBy('id')->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('hrms_designations')
                        ->where('id', $row->id)
                        ->update(['payScaleLabel' => $row->payScaleGrade]);
                }
            });

            Schema::table('hrms_designations', function (Blueprint $table): void {
                $table->dropColumn('payScaleGrade');
            });
        }

        if (Schema::hasTable('hrms_employees') && Schema::hasColumn('hrms_employees', 'payScaleGrade')) {
            Schema::table('hrms_employees', function (Blueprint $table): void {
                if (! Schema::hasColumn('hrms_employees', 'payScaleId')) {
                    $table->unsignedBigInteger('payScaleId')->nullable()->after('designationId');
                }
            });
            Schema::table('hrms_employees', function (Blueprint $table): void {
                $table->dropColumn('payScaleGrade');
            });
        }

        if (Schema::hasTable('hrms_posts') && Schema::hasColumn('hrms_posts', 'payScaleGrade')) {
            Schema::table('hrms_posts', function (Blueprint $table): void {
                if (! Schema::hasColumn('hrms_posts', 'payScaleId')) {
                    $table->unsignedBigInteger('payScaleId')->nullable()->after('designationId');
                }
            });
            Schema::table('hrms_posts', function (Blueprint $table): void {
                $table->dropColumn('payScaleGrade');
            });
        }
    }

    private function backfillEmployeePayScaleGrade(): void
    {
        if (! Schema::hasTable('hrms_pay_scales')) {
            DB::statement('
                UPDATE hrms_employees e
                LEFT JOIN hrms_designations d ON d.id = e.designationId
                SET e.payScaleGrade = d.payScaleGrade
                WHERE e.payScaleGrade IS NULL
            ');

            return;
        }

        DB::statement('
            UPDATE hrms_employees e
            LEFT JOIN hrms_pay_scales ps ON ps.id = e.payScaleId
            LEFT JOIN hrms_designations d ON d.id = e.designationId
            SET e.payScaleGrade = COALESCE(ps.label, ps.code, d.payScaleGrade)
            WHERE e.payScaleGrade IS NULL
        ');
    }

    private function backfillPostPayScaleGrade(): void
    {
        if (! Schema::hasTable('hrms_pay_scales')) {
            DB::statement('
                UPDATE hrms_posts p
                LEFT JOIN hrms_designations d ON d.id = p.designationId
                SET p.payScaleGrade = d.payScaleGrade
                WHERE p.payScaleGrade IS NULL
            ');

            return;
        }

        DB::statement('
            UPDATE hrms_posts p
            LEFT JOIN hrms_pay_scales ps ON ps.id = p.payScaleId
            LEFT JOIN hrms_designations d ON d.id = p.designationId
            SET p.payScaleGrade = COALESCE(ps.label, ps.code, d.payScaleGrade)
            WHERE p.payScaleGrade IS NULL
        ');
    }

    /**
     * @param  list<string>  $columns
     */
    private function dropForeignKeysOn(string $table, array $columns): void
    {
        $database = DB::getDatabaseName();

        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                continue;
            }

            $keys = DB::select(
                'SELECT CONSTRAINT_NAME
                 FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = ?
                   AND TABLE_NAME = ?
                   AND COLUMN_NAME = ?
                   AND REFERENCED_TABLE_NAME IS NOT NULL',
                [$database, $table, $column]
            );

            foreach ($keys as $key) {
                $name = $key->CONSTRAINT_NAME ?? null;
                if (filled($name)) {
                    DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$name}`");
                }
            }
        }
    }
};
