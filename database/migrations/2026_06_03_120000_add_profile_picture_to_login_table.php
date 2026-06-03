<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('login') || Schema::hasColumn('login', 'profilePicture')) {
            return;
        }

        Schema::table('login', function (Blueprint $table): void {
            $table->string('profilePicture', 255)->nullable()->after('username');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('login') || ! Schema::hasColumn('login', 'profilePicture')) {
            return;
        }

        Schema::table('login', function (Blueprint $table): void {
            $table->dropColumn('profilePicture');
        });
    }
};
