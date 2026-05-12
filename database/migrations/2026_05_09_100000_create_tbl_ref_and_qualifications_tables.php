<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tbl_ref_province')) {
            Schema::create('tbl_ref_province', function (Blueprint $table) {
                $table->integer('provinceId', true)->primary();
                $table->string('provinceName', 255)->nullable();
                $table->string('provAbbr', 255)->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('tbl_ref_gender')) {
            Schema::create('tbl_ref_gender', function (Blueprint $table) {
                $table->integer('genderId', true)->primary();
                $table->string('gender', 255)->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('ams_hr_qualifications')) {
            Schema::create('ams_hr_qualifications', function (Blueprint $table) {
                $table->integer('id', true)->primary();
                $table->integer('index_no');
                $table->string('name', 150);
                $table->tinyInteger('active')->default(1)->comment('0=inactive 1=active');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ams_hr_qualifications');
        Schema::dropIfExists('tbl_ref_gender');
        Schema::dropIfExists('tbl_ref_province');
    }
};
