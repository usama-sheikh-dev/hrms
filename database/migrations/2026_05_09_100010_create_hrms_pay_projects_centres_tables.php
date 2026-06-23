<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_pay_scales')) {
            Schema::create('hrms_pay_scales', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->nullable();
                $table->string('label', 150);
                $table->unsignedTinyInteger('numericGrade')->nullable();
                $table->string('scaleType', 50)->nullable()->comment('BPS, SPS, etc.');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_leave_paytypes')) {
            Schema::create('hrms_leave_paytypes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('label', 150);
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        // hrms_external_depts removed — no longer used.

        if (! Schema::hasTable('hrms_offices')) {
            Schema::create('hrms_offices', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->nullable();
                $table->string('name', 150);
                $table->string('type', 50)->nullable()->comment('HQ, RO, sub-office');
                $table->integer('provinceId')->nullable();
                $table->boolean('isActive')->default(true);
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->foreign('provinceId')
                    ->references('provinceId')
                    ->on('tbl_ref_province')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        // hrms_projects removed — no UI or API consumers.
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_offices');
        Schema::dropIfExists('hrms_leave_paytypes');
        Schema::dropIfExists('hrms_pay_scales');
    }
};
