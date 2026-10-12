<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Refined posting table:
 * - rename centreId → placeOfPostingId
 * - rename orgSectionId → directorId, orgSubSection1Id → deputyDirectorId, orgSubSection2Id → assistantDirectorId
 * - add employeeTypeId, reportingSeatId, postedBy
 * - drop unused legacy columns
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employee_postings', 'centreId')
                && ! Schema::hasColumn('hrms_employee_postings', 'placeOfPostingId')) {
                $table->dropForeign(['centreId']);
                $table->renameColumn('centreId', 'placeOfPostingId');
            }

            if (Schema::hasColumn('hrms_employee_postings', 'orgSectionId')
                && ! Schema::hasColumn('hrms_employee_postings', 'directorId')) {
                $table->dropForeign(['orgSectionId']);
                $table->renameColumn('orgSectionId', 'directorId');
            }

            if (Schema::hasColumn('hrms_employee_postings', 'orgSubSection1Id')
                && ! Schema::hasColumn('hrms_employee_postings', 'deputyDirectorId')) {
                $table->dropForeign(['orgSubSection1Id']);
                $table->renameColumn('orgSubSection1Id', 'deputyDirectorId');
            }

            if (Schema::hasColumn('hrms_employee_postings', 'orgSubSection2Id')
                && ! Schema::hasColumn('hrms_employee_postings', 'assistantDirectorId')) {
                $table->dropForeign(['orgSubSection2Id']);
                $table->renameColumn('orgSubSection2Id', 'assistantDirectorId');
            }
        });

        Schema::table('hrms_employee_postings', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employee_postings', 'placeOfPostingId')) {
                $table->foreign('placeOfPostingId')
                    ->references('id')
                    ->on('hrms_offices')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (Schema::hasColumn('hrms_employee_postings', 'directorId')) {
                $table->foreign('directorId')
                    ->references('id')
                    ->on('hrms_org_directors')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (Schema::hasColumn('hrms_employee_postings', 'deputyDirectorId')) {
                $table->foreign('deputyDirectorId')
                    ->references('id')
                    ->on('hrms_org_deputy_directors')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (Schema::hasColumn('hrms_employee_postings', 'assistantDirectorId')) {
                $table->foreign('assistantDirectorId')
                    ->references('id')
                    ->on('hrms_org_assistant_directors')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'employeeTypeId')) {
                $table->foreignId('employeeTypeId')
                    ->nullable()
                    ->after('employeeId')
                    ->constrained('hrms_employee_types')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'reportingSeatId')) {
                $table->unsignedBigInteger('reportingSeatId')->nullable()->after('assistantDirectorId');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'postedBy')) {
                $table->integer('postedBy')->nullable()->after('isCurrent')->comment('login.loginId');
                $table->foreign('postedBy')
                    ->references('loginId')
                    ->on('login')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
        });

        $drop = array_values(array_filter([
            Schema::hasColumn('hrms_employee_postings', 'placeOfPosting') ? 'placeOfPosting' : null,
            Schema::hasColumn('hrms_employee_postings', 'sectionName') ? 'sectionName' : null,
            Schema::hasColumn('hrms_employee_postings', 'sanctionedDesignation') ? 'sanctionedDesignation' : null,
            Schema::hasColumn('hrms_employee_postings', 'workingAsDesignation') ? 'workingAsDesignation' : null,
            Schema::hasColumn('hrms_employee_postings', 'sectionId') ? 'sectionId' : null,
        ]));

        if (Schema::hasColumn('hrms_employee_postings', 'postId')) {
            Schema::table('hrms_employee_postings', function (Blueprint $table): void {
                $table->dropForeign(['postId']);
            });
            $drop[] = 'postId';
        }

        if ($drop !== []) {
            Schema::table('hrms_employee_postings', function (Blueprint $table) use ($drop): void {
                $table->dropColumn($drop);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        Schema::table('hrms_employee_postings', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employee_postings', 'postedBy')) {
                $table->dropForeign(['postedBy']);
                $table->dropColumn('postedBy');
            }

            if (Schema::hasColumn('hrms_employee_postings', 'reportingSeatId')) {
                $table->dropColumn('reportingSeatId');
            }

            if (Schema::hasColumn('hrms_employee_postings', 'employeeTypeId')) {
                $table->dropConstrainedForeignId('employeeTypeId');
            }

            if (! Schema::hasColumn('hrms_employee_postings', 'placeOfPosting')) {
                $table->string('placeOfPosting', 150)->nullable();
            }
            if (! Schema::hasColumn('hrms_employee_postings', 'sectionName')) {
                $table->string('sectionName', 150)->nullable();
            }
            if (! Schema::hasColumn('hrms_employee_postings', 'sanctionedDesignation')) {
                $table->string('sanctionedDesignation', 255)->nullable();
            }
            if (! Schema::hasColumn('hrms_employee_postings', 'workingAsDesignation')) {
                $table->string('workingAsDesignation', 255)->nullable();
            }
            if (! Schema::hasColumn('hrms_employee_postings', 'sectionId')) {
                $table->unsignedBigInteger('sectionId')->nullable();
            }
            if (! Schema::hasColumn('hrms_employee_postings', 'postId')) {
                $table->foreignId('postId')
                    ->nullable()
                    ->constrained('hrms_posts')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
        });

        Schema::table('hrms_employee_postings', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employee_postings', 'placeOfPostingId')
                && ! Schema::hasColumn('hrms_employee_postings', 'centreId')) {
                $table->dropForeign(['placeOfPostingId']);
                $table->renameColumn('placeOfPostingId', 'centreId');
            }

            if (Schema::hasColumn('hrms_employee_postings', 'directorId')
                && ! Schema::hasColumn('hrms_employee_postings', 'orgSectionId')) {
                $table->dropForeign(['directorId']);
                $table->renameColumn('directorId', 'orgSectionId');
            }

            if (Schema::hasColumn('hrms_employee_postings', 'deputyDirectorId')
                && ! Schema::hasColumn('hrms_employee_postings', 'orgSubSection1Id')) {
                $table->dropForeign(['deputyDirectorId']);
                $table->renameColumn('deputyDirectorId', 'orgSubSection1Id');
            }

            if (Schema::hasColumn('hrms_employee_postings', 'assistantDirectorId')
                && ! Schema::hasColumn('hrms_employee_postings', 'orgSubSection2Id')) {
                $table->dropForeign(['assistantDirectorId']);
                $table->renameColumn('assistantDirectorId', 'orgSubSection2Id');
            }
        });

        Schema::table('hrms_employee_postings', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employee_postings', 'centreId')) {
                $table->foreign('centreId')
                    ->references('id')
                    ->on('hrms_offices')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
            if (Schema::hasColumn('hrms_employee_postings', 'orgSectionId')) {
                $table->foreign('orgSectionId')
                    ->references('id')
                    ->on('hrms_org_directors')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
            if (Schema::hasColumn('hrms_employee_postings', 'orgSubSection1Id')) {
                $table->foreign('orgSubSection1Id')
                    ->references('id')
                    ->on('hrms_org_deputy_directors')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
            if (Schema::hasColumn('hrms_employee_postings', 'orgSubSection2Id')) {
                $table->foreign('orgSubSection2Id')
                    ->references('id')
                    ->on('hrms_org_assistant_directors')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
        });
    }
};
