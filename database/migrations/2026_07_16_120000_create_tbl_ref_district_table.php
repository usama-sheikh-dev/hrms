<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_ref_district')) {
            return;
        }

        Schema::create('tbl_ref_district', function (Blueprint $table) {
            $table->integer('districtId', true)->primary();
            $table->string('districtName', 255);
            $table->integer('provinceId');
            $table->unsignedTinyInteger('isActive')->default(1);
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('provinceId')
                ->references('provinceId')
                ->on('tbl_ref_province')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->index(['provinceId', 'districtName']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_ref_district');
    }
};
