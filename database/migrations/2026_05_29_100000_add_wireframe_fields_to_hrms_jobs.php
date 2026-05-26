<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_jobs')) {
            return;
        }

        Schema::table('hrms_jobs', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_jobs', 'jobCode')) {
                $table->string('jobCode', 40)->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('hrms_jobs', 'bps')) {
                $table->string('bps', 20)->nullable()->after('title');
            }
            if (! Schema::hasColumn('hrms_jobs', 'location')) {
                $table->string('location', 150)->nullable()->after('experienceLevel');
            }
            if (! Schema::hasColumn('hrms_jobs', 'employmentType')) {
                $table->string('employmentType', 50)->nullable()->after('location');
            }
            if (! Schema::hasColumn('hrms_jobs', 'minimumExperienceYears')) {
                $table->unsignedTinyInteger('minimumExperienceYears')->nullable()->after('employmentType');
            }
            if (! Schema::hasColumn('hrms_jobs', 'closesAt')) {
                $table->date('closesAt')->nullable()->after('minimumExperienceYears');
            }
            if (! Schema::hasColumn('hrms_jobs', 'publishedAt')) {
                $table->timestamp('publishedAt')->nullable()->after('status');
            }
            if (! Schema::hasColumn('hrms_jobs', 'summary')) {
                $table->text('summary')->nullable()->after('description');
            }
            if (! Schema::hasColumn('hrms_jobs', 'responsibilities')) {
                $table->text('responsibilities')->nullable()->after('summary');
            }
            if (! Schema::hasColumn('hrms_jobs', 'qualifications')) {
                $table->text('qualifications')->nullable()->after('requirements');
            }
            if (! Schema::hasColumn('hrms_jobs', 'preferredSkills')) {
                $table->text('preferredSkills')->nullable()->after('qualifications');
            }
            if (! Schema::hasColumn('hrms_jobs', 'benefits')) {
                $table->text('benefits')->nullable()->after('preferredSkills');
            }
            if (! Schema::hasColumn('hrms_jobs', 'applicationInstructions')) {
                $table->text('applicationInstructions')->nullable()->after('benefits');
            }
            if (! Schema::hasColumn('hrms_jobs', 'applicationEmail')) {
                $table->string('applicationEmail', 150)->nullable()->after('applicationInstructions');
            }
            if (! Schema::hasColumn('hrms_jobs', 'publishChannelJobPortal')) {
                $table->boolean('publishChannelJobPortal')->default(false)->after('applicationEmail');
            }
            if (! Schema::hasColumn('hrms_jobs', 'publishChannelNavttc')) {
                $table->boolean('publishChannelNavttc')->default(false)->after('publishChannelJobPortal');
            }
            if (! Schema::hasColumn('hrms_jobs', 'publishChannelMedia')) {
                $table->boolean('publishChannelMedia')->default(false)->after('publishChannelNavttc');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_jobs')) {
            return;
        }

        Schema::table('hrms_jobs', function (Blueprint $table): void {
            foreach ([
                'jobCode', 'bps', 'location', 'employmentType', 'minimumExperienceYears', 'closesAt',
                'publishedAt', 'summary', 'responsibilities', 'qualifications', 'preferredSkills',
                'benefits', 'applicationInstructions', 'applicationEmail',
                'publishChannelJobPortal', 'publishChannelNavttc', 'publishChannelMedia',
            ] as $col) {
                if (Schema::hasColumn('hrms_jobs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
