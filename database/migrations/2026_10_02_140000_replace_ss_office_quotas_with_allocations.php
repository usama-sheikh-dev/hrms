<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Replace legacy Naib-Qasid office quotas with a general seat-allocation table
 * used by Sanctioned Strength create/edit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('hrms_sanctioned_strength_office_quotas');

        if (! Schema::hasTable('hrms_sanctioned_strength_allocations')) {
            Schema::create('hrms_sanctioned_strength_allocations', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('sanctionedStrengthId');
                $table->string('officeScope', 40);
                $table->unsignedBigInteger('orgHeadId')->nullable();
                $table->unsignedBigInteger('orgRegionalOfficeId')->nullable();
                $table->unsignedBigInteger('orgSubOfficeId')->nullable();
                $table->unsignedInteger('seats')->default(0);
                $table->unsignedInteger('sortOrder')->default(0);
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->index(['sanctionedStrengthId', 'sortOrder'], 'hrms_ss_alloc_parent_sort_idx');

                $table->foreign('sanctionedStrengthId', 'hrms_ss_alloc_parent_fk')
                    ->references('id')
                    ->on('hrms_sanctioned_strengths')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();

                if (Schema::hasTable('hrms_org_heads')) {
                    $table->foreign('orgHeadId', 'hrms_ss_alloc_head_fk')
                        ->references('id')
                        ->on('hrms_org_heads')
                        ->cascadeOnUpdate()
                        ->restrictOnDelete();
                }

                if (Schema::hasTable('hrms_org_regional_offices')) {
                    $table->foreign('orgRegionalOfficeId', 'hrms_ss_alloc_ro_fk')
                        ->references('id')
                        ->on('hrms_org_regional_offices')
                        ->cascadeOnUpdate()
                        ->restrictOnDelete();
                }

                if (Schema::hasTable('hrms_org_sub_offices')) {
                    $table->foreign('orgSubOfficeId', 'hrms_ss_alloc_so_fk')
                        ->references('id')
                        ->on('hrms_org_sub_offices')
                        ->cascadeOnUpdate()
                        ->restrictOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_sanctioned_strength_allocations');

        if (! Schema::hasTable('hrms_sanctioned_strength_office_quotas')
            && Schema::hasTable('hrms_sanctioned_strengths')
        ) {
            Schema::create('hrms_sanctioned_strength_office_quotas', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('sanctionedStrengthId');
                $table->string('officeLabel', 150)->nullable();
                $table->unsignedBigInteger('centreId')->nullable();
                $table->unsignedBigInteger('orgHeadId')->nullable();
                $table->unsignedBigInteger('orgRegionalOfficeId')->nullable();
                $table->unsignedBigInteger('orgSubOfficeId')->nullable();
                $table->unsignedInteger('sanctioned')->default(0);
                $table->unsignedInteger('sortOrder')->default(0);
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->index(['sanctionedStrengthId', 'sortOrder'], 'hrms_ss_oq_parent_sort_idx');

                $table->foreign('sanctionedStrengthId', 'hrms_ss_oq_parent_fk')
                    ->references('id')
                    ->on('hrms_sanctioned_strengths')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
            });
        }
    }
};
