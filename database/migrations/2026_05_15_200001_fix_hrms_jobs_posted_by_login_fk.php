<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Repair partial run of 2026_05_15_200000 when postedBy was unsignedBigInteger (mismatch with login.loginId).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_jobs')) {
            return;
        }

        Schema::table('hrms_jobs', function (Blueprint $table): void {
            if ($this->foreignKeyExists('hrms_jobs', 'hrms_jobs_postedby_foreign')) {
                $table->dropForeign('hrms_jobs_postedby_foreign');
            }
        });

        Schema::table('hrms_jobs', function (Blueprint $table): void {
            $table->integer('postedBy')->nullable()->comment('login.loginId')->change();
        });

        if (Schema::hasTable('login')) {
            Schema::table('hrms_jobs', function (Blueprint $table): void {
                if (! $this->foreignKeyExists('hrms_jobs', 'hrms_jobs_postedby_foreign')) {
                    $table->foreign('postedBy')
                        ->references('loginId')
                        ->on('login')
                        ->nullOnDelete()
                        ->cascadeOnUpdate();
                }
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_jobs')) {
            return;
        }

        Schema::table('hrms_jobs', function (Blueprint $table): void {
            if ($this->foreignKeyExists('hrms_jobs', 'hrms_jobs_postedby_foreign')) {
                $table->dropForeign('hrms_jobs_postedby_foreign');
            }
        });
    }

    private function foreignKeyExists(string $table, string $name): bool
    {
        $connection = Schema::getConnection();
        $database = $connection->getDatabaseName();

        $row = $connection->selectOne(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
            [$database, $table, $name, 'FOREIGN KEY']
        );

        return $row !== null;
    }
};
