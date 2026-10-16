<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createRegularTable();
        $this->createDeputationInTable();
        $this->createContractSppsTable();
        $this->createContractPsdpTable();
        $this->createResourcePersonTable();
        $this->createShortTermTable();
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_short_term');
        Schema::dropIfExists('hrms_employee_resource_person');
        Schema::dropIfExists('hrms_employee_contract_psdp');
        Schema::dropIfExists('hrms_employee_contract_spps');
        Schema::dropIfExists('hrms_employee_deputation_in');
        Schema::dropIfExists('hrms_employee_regular');
    }

    private function employee(Blueprint $table): void
    {
        $table->foreignId('employeeId')
            ->unique()
            ->constrained('hrms_employees')
            ->cascadeOnUpdate()
            ->cascadeOnDelete();
    }

    private function timestamps(Blueprint $table): void
    {
        $table->timestamp('createdAt')->nullable();
        $table->timestamp('updatedAt')->nullable();
    }

    private function createRegularTable(): void
    {
        if (Schema::hasTable('hrms_employee_regular')) {
            return;
        }

        Schema::create('hrms_employee_regular', function (Blueprint $table): void {
            $table->id();
            $this->employee($table);
            $table->string('payScaleGrade', 100)->nullable();
            $table->date('governmentServiceEntryDate')->nullable();
            $table->foreignId('quotaId')->nullable()->constrained('hrms_quotas')->cascadeOnUpdate()->nullOnDelete();
            $table->date('dateOfRetirement')->nullable();
            $table->string('previousDepartmentName', 255)->nullable();
            $table->string('previousDesignationWithBps', 255)->nullable();
            $this->timestamps($table);
        });
    }

    private function createDeputationInTable(): void
    {
        if (Schema::hasTable('hrms_employee_deputation_in')) {
            return;
        }

        Schema::create('hrms_employee_deputation_in', function (Blueprint $table): void {
            $table->id();
            $this->employee($table);
            $table->string('parentOffice', 255)->nullable();
            $table->string('parentOfficeDesignation', 255)->nullable();
            $table->string('parentOfficePayScale', 100)->nullable();
            $table->string('occupationalGroupCtp', 255)->nullable();
            $table->date('governmentServiceEntryDate')->nullable();
            $table->date('dateOfRetirement')->nullable();
            $table->unsignedInteger('initialDeputationPeriodYears')->nullable();
            $table->date('deputationCompletionDate')->nullable();
            $table->string('payScaleInNavttc', 100)->nullable();
            $table->string('firstTimePostingInNavttc', 10)->nullable();
            $table->string('deputationTermNumber', 20)->nullable();
            $table->string('deputationFileNo', 100)->nullable();
            $table->unsignedInteger('extensionFurtherPeriodYears')->nullable();
            $table->date('extendedWithEffectFrom')->nullable();
            $table->date('dateOfExpiryOfDeputation')->nullable();
            $this->timestamps($table);
        });
    }

    private function createContractSppsTable(): void
    {
        if (Schema::hasTable('hrms_employee_contract_spps')) {
            return;
        }

        Schema::create('hrms_employee_contract_spps', function (Blueprint $table): void {
            $table->id();
            $this->employee($table);
            $table->string('payScaleGrade', 100)->nullable();
            $table->unsignedInteger('initialContractPeriodMonths')->nullable();
            $table->date('contractInitialExpiryDate')->nullable();
            $this->timestamps($table);
        });
    }

    private function createContractPsdpTable(): void
    {
        if (Schema::hasTable('hrms_employee_contract_psdp')) {
            return;
        }

        Schema::create('hrms_employee_contract_psdp', function (Blueprint $table): void {
            $table->id();
            $this->employee($table);
            $table->foreignId('projectId')->nullable()->constrained('hrms_projects')->cascadeOnUpdate()->nullOnDelete();
            $table->string('payScaleGrade', 100)->nullable();
            $table->unsignedInteger('initialContractPeriodMonths')->nullable();
            $table->date('contractInitialExpiryDate')->nullable();
            $this->timestamps($table);
        });
    }

    private function createResourcePersonTable(): void
    {
        if (Schema::hasTable('hrms_employee_resource_person')) {
            return;
        }

        Schema::create('hrms_employee_resource_person', function (Blueprint $table): void {
            $table->id();
            $this->employee($table);
            $table->unsignedInteger('termDays')->nullable();
            $table->date('expiryDate')->nullable();
            $this->timestamps($table);
        });
    }

    private function createShortTermTable(): void
    {
        if (Schema::hasTable('hrms_employee_short_term')) {
            return;
        }

        Schema::create('hrms_employee_short_term', function (Blueprint $table): void {
            $table->id();
            $this->employee($table);
            $table->foreignId('projectId')->nullable()->constrained('hrms_projects')->cascadeOnUpdate()->nullOnDelete();
            $table->string('payScaleGrade', 100)->nullable();
            $table->unsignedInteger('termDays')->nullable();
            $table->date('expiryDate')->nullable();
            $this->timestamps($table);
        });
    }
};
