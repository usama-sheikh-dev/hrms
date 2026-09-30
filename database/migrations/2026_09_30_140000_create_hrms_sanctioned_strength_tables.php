<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Approved-posts catalog (replaces runtime use of navttc_sanctioned_strength_data_check.php).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_sanctioned_strengths')) {
            Schema::create('hrms_sanctioned_strengths', function (Blueprint $table): void {
                $table->id();
                $table->unsignedSmallInteger('serial');
                $table->string('postName', 150);
                $table->unsignedBigInteger('designationId');
                $table->unsignedBigInteger('payScaleId')->nullable();
                $table->string('bpsLabel', 20)->nullable();
                $table->unsignedInteger('sanctioned')->default(0);
                $table->unsignedInteger('contingentSlots')->default(0);
                $table->text('remarks')->nullable();
                $table->string('cadreGroup', 30)->default('support');
                $table->string('donor', 100)->nullable();
                $table->unsignedInteger('sortOrder')->default(0);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->date('asOf')->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->unique('serial', 'hrms_ss_serial_unique');
                $table->index(['status', 'sortOrder'], 'hrms_ss_status_sort_idx');
                $table->index(['cadreGroup', 'sortOrder'], 'hrms_ss_cadre_sort_idx');

                $table->foreign('designationId', 'hrms_ss_designation_fk')
                    ->references('id')
                    ->on('hrms_designations')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                $table->foreign('payScaleId', 'hrms_ss_pay_scale_fk')
                    ->references('id')
                    ->on('hrms_pay_scales')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('hrms_sanctioned_strength_office_quotas')) {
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

                $table->foreign('centreId', 'hrms_ss_oq_centre_fk')
                    ->references('id')
                    ->on('hrms_offices')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                $table->foreign('orgHeadId', 'hrms_ss_oq_head_fk')
                    ->references('id')
                    ->on('hrms_org_heads')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                $table->foreign('orgRegionalOfficeId', 'hrms_ss_oq_ro_fk')
                    ->references('id')
                    ->on('hrms_org_regional_offices')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                $table->foreign('orgSubOfficeId', 'hrms_ss_oq_so_fk')
                    ->references('id')
                    ->on('hrms_org_sub_offices')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('hrms_sanctioned_strength_footnotes')) {
            Schema::create('hrms_sanctioned_strength_footnotes', function (Blueprint $table): void {
                $table->id();
                $table->text('body');
                $table->unsignedInteger('sortOrder')->default(0);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->index(['status', 'sortOrder'], 'hrms_ss_fn_status_sort_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_sanctioned_strength_office_quotas');
        Schema::dropIfExists('hrms_sanctioned_strength_footnotes');
        Schema::dropIfExists('hrms_sanctioned_strengths');
    }
};
