<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Renames legacy snake_case columns to camelCase on HRMS-owned tables (`hrms_*`)
 * when the DB was created from older migrations. Does not alter imported tables
 * such as `login`, `sys_roles`, `sys_systems`, etc. Skips when already camelCase.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        // Fresh installs use camelCase from create migrations; completed renames
        // have employmentType. Legacy / half-done DBs still have employment_type.
        if (! Schema::hasColumn('hrms_employees', 'employment_type')) {
            if (Schema::hasColumn('hrms_employees', 'employmentType')) {
                return;
            }
        }

        foreach ($this->tablesThatMayHaveForeignKeys() as $table) {
            $this->dropForeignKeysOnTable($table);
        }

        $this->renameTableColumns('hrms_leave_segments', [
            'leave_request_id' => 'leaveRequestId',
            'pay_type_id' => 'payTypeId',
            'segment_from' => 'segmentFrom',
            'segment_to' => 'segmentTo',
            'days_count' => 'daysCount',
            'segment_order' => 'segmentOrder',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_leave_requests', [
            'employee_id' => 'employeeId',
            'leave_from' => 'leaveFrom',
            'leave_to' => 'leaveTo',
            'total_days' => 'totalDays',
            'approved_by' => 'approvedBy',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_contracts', [
            'employee_id' => 'employeeId',
            'project_id' => 'projectId',
            'centre_id' => 'centreId',
            'appointment_mode_id' => 'appointmentModeId',
            'designation_id' => 'designationId',
            'contract_from' => 'contractFrom',
            'contract_to' => 'contractTo',
            'remuneration_rate' => 'remunerationRate',
            'remuneration_type' => 'remunerationType',
            'total_days' => 'totalDays',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_requisitions', [
            'employee_id' => 'employeeId',
            'candidate_name' => 'candidateName',
            'current_pay_scale_id' => 'currentPayScaleId',
            'parent_org_id' => 'parentOrgId',
            'offered_post_id' => 'offeredPostId',
            'date_of_requisition' => 'dateOfRequisition',
            'date_of_joining' => 'dateOfJoining',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_employee_postings', [
            'employee_id' => 'employeeId',
            'post_id' => 'postId',
            'centre_id' => 'centreId',
            'section_id' => 'sectionId',
            'appointment_mode_id' => 'appointmentModeId',
            'actual_pay_scale_id' => 'actualPayScaleId',
            'parent_org_id' => 'parentOrgId',
            'sanctioned_designation' => 'sanctionedDesignation',
            'working_as_designation' => 'workingAsDesignation',
            'date_from' => 'dateFrom',
            'date_to' => 'dateTo',
            'is_current' => 'isCurrent',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_posts', [
            'post_code' => 'postCode',
            'designation_id' => 'designationId',
            'pay_scale_id' => 'payScaleId',
            'centre_id' => 'centreId',
            'section_id' => 'sectionId',
            'quota_type' => 'quotaType',
            'sanctioned_date' => 'sanctionedDate',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_deputation_periods', [
            'employee_id' => 'employeeId',
            'parent_org_id' => 'parentOrgId',
            'borrowing_org_id' => 'borrowingOrgId',
            'position_at_departure' => 'positionAtDeparture',
            'initial_period_from' => 'initialPeriodFrom',
            'initial_period_to' => 'initialPeriodTo',
            'extended_period_from' => 'extendedPeriodFrom',
            'extended_period_to' => 'extendedPeriodTo',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_employee_documents', [
            'employee_id' => 'employeeId',
            'document_type' => 'documentType',
            'file_name' => 'fileName',
            'file_path' => 'filePath',
            'uploaded_by' => 'uploadedBy',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_employees', [
            'employee_code' => 'employeeCode',
            'first_name' => 'firstName',
            'last_name' => 'lastName',
            'date_of_birth' => 'dateOfBirth',
            'profile_photo' => 'profilePhoto',
            'department_id' => 'departmentId',
            'designation_id' => 'designationId',
            'manager_id' => 'managerId',
            'employment_type' => 'employmentType',
            'joining_date' => 'joiningDate',
            'user_id' => 'userId',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
            'emp_number' => 'empNumber',
            'project_id' => 'projectId',
            'date_of_retirement' => 'dateOfRetirement',
            'domicile_province_id' => 'domicileProvinceId',
            'qualification_id' => 'qualificationId',
            'is_active' => 'isActive',
        ]);

        $this->renameTableColumns('hrms_designations', [
            'department_id' => 'departmentId',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_centres', [
            'province_id' => 'provinceId',
            'is_active' => 'isActive',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_projects', [
            'project_code' => 'projectCode',
            'project_name' => 'projectName',
            'start_date' => 'startDate',
            'end_date' => 'endDate',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_external_depts', [
            'org_type' => 'orgType',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_appointment_modes', [
            'is_active' => 'isActive',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_leave_paytypes', [
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_pay_scales', [
            'numeric_grade' => 'numericGrade',
            'scale_type' => 'scaleType',
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->renameTableColumns('hrms_departments', [
            'created_at' => 'createdAt',
            'updated_at' => 'updatedAt',
        ]);

        $this->addCamelCaseForeignKeys();
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        if (! Schema::hasColumn('hrms_employees', 'departmentId')) {
            return;
        }

        foreach ($this->tablesThatMayHaveForeignKeys() as $table) {
            $this->dropForeignKeysOnTable($table);
        }

        $this->renameTableColumns('hrms_departments', [
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_pay_scales', [
            'numericGrade' => 'numeric_grade',
            'scaleType' => 'scale_type',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_leave_paytypes', [
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_appointment_modes', [
            'isActive' => 'is_active',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_external_depts', [
            'orgType' => 'org_type',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_projects', [
            'projectCode' => 'project_code',
            'projectName' => 'project_name',
            'startDate' => 'start_date',
            'endDate' => 'end_date',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_centres', [
            'provinceId' => 'province_id',
            'isActive' => 'is_active',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_designations', [
            'departmentId' => 'department_id',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_employees', [
            'employeeCode' => 'employee_code',
            'firstName' => 'first_name',
            'lastName' => 'last_name',
            'dateOfBirth' => 'date_of_birth',
            'profilePhoto' => 'profile_photo',
            'departmentId' => 'department_id',
            'designationId' => 'designation_id',
            'managerId' => 'manager_id',
            'employmentType' => 'employment_type',
            'joiningDate' => 'joining_date',
            'userId' => 'user_id',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
            'empNumber' => 'emp_number',
            'projectId' => 'project_id',
            'dateOfRetirement' => 'date_of_retirement',
            'domicileProvinceId' => 'domicile_province_id',
            'qualificationId' => 'qualification_id',
            'isActive' => 'is_active',
        ]);

        $this->renameTableColumns('hrms_employee_documents', [
            'employeeId' => 'employee_id',
            'documentType' => 'document_type',
            'fileName' => 'file_name',
            'filePath' => 'file_path',
            'uploadedBy' => 'uploaded_by',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_deputation_periods', [
            'employeeId' => 'employee_id',
            'parentOrgId' => 'parent_org_id',
            'borrowingOrgId' => 'borrowing_org_id',
            'positionAtDeparture' => 'position_at_departure',
            'initialPeriodFrom' => 'initial_period_from',
            'initialPeriodTo' => 'initial_period_to',
            'extendedPeriodFrom' => 'extended_period_from',
            'extendedPeriodTo' => 'extended_period_to',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_posts', [
            'postCode' => 'post_code',
            'designationId' => 'designation_id',
            'payScaleId' => 'pay_scale_id',
            'centreId' => 'centre_id',
            'sectionId' => 'section_id',
            'quotaType' => 'quota_type',
            'sanctionedDate' => 'sanctioned_date',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_employee_postings', [
            'employeeId' => 'employee_id',
            'postId' => 'post_id',
            'centreId' => 'centre_id',
            'sectionId' => 'section_id',
            'appointmentModeId' => 'appointment_mode_id',
            'actualPayScaleId' => 'actual_pay_scale_id',
            'parentOrgId' => 'parent_org_id',
            'sanctionedDesignation' => 'sanctioned_designation',
            'workingAsDesignation' => 'working_as_designation',
            'dateFrom' => 'date_from',
            'dateTo' => 'date_to',
            'isCurrent' => 'is_current',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_requisitions', [
            'employeeId' => 'employee_id',
            'candidateName' => 'candidate_name',
            'currentPayScaleId' => 'current_pay_scale_id',
            'parentOrgId' => 'parent_org_id',
            'offeredPostId' => 'offered_post_id',
            'dateOfRequisition' => 'date_of_requisition',
            'dateOfJoining' => 'date_of_joining',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_contracts', [
            'employeeId' => 'employee_id',
            'projectId' => 'project_id',
            'centreId' => 'centre_id',
            'appointmentModeId' => 'appointment_mode_id',
            'designationId' => 'designation_id',
            'contractFrom' => 'contract_from',
            'contractTo' => 'contract_to',
            'remunerationRate' => 'remuneration_rate',
            'remunerationType' => 'remuneration_type',
            'totalDays' => 'total_days',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_leave_requests', [
            'employeeId' => 'employee_id',
            'leaveFrom' => 'leave_from',
            'leaveTo' => 'leave_to',
            'totalDays' => 'total_days',
            'approvedBy' => 'approved_by',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->renameTableColumns('hrms_leave_segments', [
            'leaveRequestId' => 'leave_request_id',
            'payTypeId' => 'pay_type_id',
            'segmentFrom' => 'segment_from',
            'segmentTo' => 'segment_to',
            'daysCount' => 'days_count',
            'segmentOrder' => 'segment_order',
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
        ]);

        $this->addSnakeCaseForeignKeys();
    }

    /**
     * @param  array<string, string>  $fromTo  snake_case key => camelCase value
     */
    private function renameTableColumns(string $table, array $fromTo): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $toApplyDoctrine = [];
        foreach ($fromTo as $from => $to) {
            if (! Schema::hasColumn($table, $from) || Schema::hasColumn($table, $to)) {
                continue;
            }
            if ($this->mysqlColumnNeedsRawRename($table, $from)) {
                $this->renameMysqlColumnPreservingDefinition($table, $from, $to);
            } else {
                $toApplyDoctrine[$from] = $to;
            }
        }

        if ($toApplyDoctrine === []) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($toApplyDoctrine): void {
            foreach ($toApplyDoctrine as $from => $to) {
                $blueprint->renameColumn($from, $to);
            }
        });
    }

    private function mysqlColumnNeedsRawRename(string $table, string $column): bool
    {
        $database = DB::getDatabaseName();
        $row = DB::selectOne(
            'SELECT DATA_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$database, $table, $column]
        );
        if ($row === null) {
            return false;
        }

        return match (strtolower((string) ($row->DATA_TYPE ?? ''))) {
            'enum', 'set' => true,
            default => false,
        };
    }

    private function renameMysqlColumnPreservingDefinition(string $table, string $from, string $to): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $from) || Schema::hasColumn($table, $to)) {
            return;
        }

        $database = DB::getDatabaseName();
        $row = DB::selectOne(
            'SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLUMN_COMMENT,
                    COLLATION_NAME, CHARACTER_SET_NAME, DATA_TYPE
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$database, $table, $from]
        );
        if ($row === null) {
            return;
        }

        $qi = static fn (string $s): string => '`'.str_replace('`', '``', $s).'`';

        $columnType = (string) $row->COLUMN_TYPE;
        $nullable = (($row->IS_NULLABLE ?? '') === 'YES') ? ' NULL' : ' NOT NULL';
        $charsetCollate = '';
        if (! empty($row->CHARACTER_SET_NAME) && ! empty($row->COLLATION_NAME)) {
            $charsetCollate = ' CHARACTER SET '.(string) $row->CHARACTER_SET_NAME
                .' COLLATE '.(string) $row->COLLATION_NAME;
        }

        $defaultSql = $this->mysqlColumnDefaultClause($row);
        $extra = trim((string) ($row->EXTRA ?? ''));
        $extraSql = $extra !== '' ? ' '.strtoupper($extra) : '';
        $comment = (string) ($row->COLUMN_COMMENT ?? '');
        $commentSql = $comment !== '' ? ' COMMENT '.DB::connection()->getPdo()->quote($comment) : '';

        $sql = 'ALTER TABLE '.$qi($table).' CHANGE '.$qi($from).' '.$qi($to).' '
            .$columnType.$charsetCollate.$nullable.$defaultSql.$extraSql.$commentSql;

        DB::statement($sql);
    }

    private function mysqlColumnDefaultClause(object $row): string
    {
        $def = $row->COLUMN_DEFAULT ?? null;
        if ($def === null) {
            return '';
        }

        $defStr = (string) $def;
        $lower = strtolower($defStr);
        if (str_contains($lower, 'current_timestamp')) {
            return ' DEFAULT CURRENT_TIMESTAMP';
        }

        $dataType = strtolower((string) ($row->DATA_TYPE ?? ''));
        if ($dataType === 'bit') {
            return ' DEFAULT '.$defStr;
        }

        if (in_array($dataType, ['enum', 'set', 'char', 'varchar', 'text', 'tinytext', 'mediumtext', 'longtext', 'binary', 'varbinary'], true)) {
            $literal = $this->mysqlUnquoteInformationSchemaDefault($defStr);
            $escaped = str_replace("'", "''", $literal);

            return " DEFAULT '".$escaped."'";
        }

        if (is_numeric($defStr)) {
            return ' DEFAULT '.$defStr;
        }

        $escaped = str_replace("'", "''", $this->mysqlUnquoteInformationSchemaDefault($defStr));

        return " DEFAULT '".$escaped."'";
    }

    private function mysqlUnquoteInformationSchemaDefault(string $value): string
    {
        $v = trim($value);
        if (strlen($v) >= 2 && $v[0] === "'" && $v[strlen($v) - 1] === "'") {
            $inner = substr($v, 1, -1);

            return str_replace("''", "'", $inner);
        }

        return $v;
    }

    private function dropForeignKeysOnTable(string $table): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $database = DB::getDatabaseName();
        $rows = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_TYPE = ?',
            [$database, $table, 'FOREIGN KEY']
        );

        foreach ($rows as $row) {
            $name = $row->CONSTRAINT_NAME ?? null;
            if (! is_string($name) || $name === '') {
                continue;
            }
            try {
                DB::statement('ALTER TABLE `'.$table.'` DROP FOREIGN KEY `'.$name.'`');
            } catch (\Throwable) {
            }
        }
    }

    /**
     * @return list<string>
     */
    private function tablesThatMayHaveForeignKeys(): array
    {
        return [
            'hrms_leave_segments',
            'hrms_leave_requests',
            'hrms_contracts',
            'hrms_requisitions',
            'hrms_employee_postings',
            'hrms_posts',
            'hrms_deputation_periods',
            'hrms_employee_documents',
            'hrms_employees',
            'hrms_designations',
            'hrms_centres',
        ];
    }

    private function addCamelCaseForeignKeys(): void
    {
        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('departmentId')
                ->references('id')
                ->on('hrms_departments')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        }, 'hrms_designations');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('departmentId')
                ->references('id')
                ->on('hrms_departments')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('designationId')
                ->references('id')
                ->on('hrms_designations')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('managerId')
                ->nullable()
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('userId')
                ->references('loginId')
                ->on('login')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('projectId')
                ->references('id')
                ->on('hrms_projects')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('domicileProvinceId')
                ->references('provinceId')
                ->on('tbl_ref_province')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('qualificationId')
                ->references('id')
                ->on('ams_hr_qualifications')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('employeeId')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        }, 'hrms_employee_documents');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('uploadedBy')
                ->references('loginId')
                ->on('login')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_documents');

        if (Schema::hasTable('tbl_ref_province')) {
            $this->tryFk(function (Blueprint $table): void {
                $table->foreign('provinceId')
                    ->references('provinceId')
                    ->on('tbl_ref_province')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            }, 'hrms_centres');
        }

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('designationId')
                ->references('id')
                ->on('hrms_designations')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        }, 'hrms_posts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('payScaleId')
                ->nullable()
                ->references('id')
                ->on('hrms_pay_scales')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_posts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('centreId')
                ->nullable()
                ->references('id')
                ->on('hrms_centres')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_posts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('sectionId')
                ->nullable()
                ->references('id')
                ->on('hrms_departments')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_posts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('employeeId')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('postId')
                ->nullable()
                ->references('id')
                ->on('hrms_posts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('centreId')
                ->nullable()
                ->references('id')
                ->on('hrms_centres')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('sectionId')
                ->nullable()
                ->references('id')
                ->on('hrms_departments')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('appointmentModeId')
                ->nullable()
                ->references('id')
                ->on('hrms_appointment_modes')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('actualPayScaleId')
                ->nullable()
                ->references('id')
                ->on('hrms_pay_scales')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('parentOrgId')
                ->nullable()
                ->references('id')
                ->on('hrms_external_depts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('employeeId')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        }, 'hrms_deputation_periods');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('parentOrgId')
                ->nullable()
                ->references('id')
                ->on('hrms_external_depts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_deputation_periods');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('borrowingOrgId')
                ->nullable()
                ->references('id')
                ->on('hrms_external_depts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_deputation_periods');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('employeeId')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        }, 'hrms_leave_requests');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('leaveRequestId')
                ->references('id')
                ->on('hrms_leave_requests')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        }, 'hrms_leave_segments');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('payTypeId')
                ->references('id')
                ->on('hrms_leave_paytypes')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        }, 'hrms_leave_segments');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('employeeId')
                ->nullable()
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_requisitions');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('currentPayScaleId')
                ->nullable()
                ->references('id')
                ->on('hrms_pay_scales')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_requisitions');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('parentOrgId')
                ->nullable()
                ->references('id')
                ->on('hrms_external_depts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_requisitions');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('offeredPostId')
                ->nullable()
                ->references('id')
                ->on('hrms_posts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_requisitions');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('employeeId')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        }, 'hrms_contracts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('projectId')
                ->nullable()
                ->references('id')
                ->on('hrms_projects')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_contracts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('centreId')
                ->nullable()
                ->references('id')
                ->on('hrms_centres')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_contracts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('appointmentModeId')
                ->nullable()
                ->references('id')
                ->on('hrms_appointment_modes')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_contracts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('designationId')
                ->references('id')
                ->on('hrms_designations')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        }, 'hrms_contracts');
    }

    private function addSnakeCaseForeignKeys(): void
    {
        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('department_id')
                ->references('id')
                ->on('hrms_departments')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        }, 'hrms_designations');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('department_id')
                ->references('id')
                ->on('hrms_departments')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('designation_id')
                ->references('id')
                ->on('hrms_designations')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('manager_id')
                ->nullable()
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('user_id')
                ->references('loginId')
                ->on('login')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('project_id')
                ->references('id')
                ->on('hrms_projects')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('domicile_province_id')
                ->references('provinceId')
                ->on('tbl_ref_province')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('qualification_id')
                ->references('id')
                ->on('ams_hr_qualifications')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        }, 'hrms_employees');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('employee_id')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        }, 'hrms_employee_documents');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('uploaded_by')
                ->references('loginId')
                ->on('login')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_documents');

        if (Schema::hasTable('tbl_ref_province')) {
            $this->tryFk(function (Blueprint $table): void {
                $table->foreign('province_id')
                    ->references('provinceId')
                    ->on('tbl_ref_province')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            }, 'hrms_centres');
        }

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('designation_id')
                ->references('id')
                ->on('hrms_designations')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        }, 'hrms_posts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('pay_scale_id')
                ->nullable()
                ->references('id')
                ->on('hrms_pay_scales')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_posts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('centre_id')
                ->nullable()
                ->references('id')
                ->on('hrms_centres')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_posts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('section_id')
                ->nullable()
                ->references('id')
                ->on('hrms_departments')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_posts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('employee_id')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('post_id')
                ->nullable()
                ->references('id')
                ->on('hrms_posts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('centre_id')
                ->nullable()
                ->references('id')
                ->on('hrms_centres')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('section_id')
                ->nullable()
                ->references('id')
                ->on('hrms_departments')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('appointment_mode_id')
                ->nullable()
                ->references('id')
                ->on('hrms_appointment_modes')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('actual_pay_scale_id')
                ->nullable()
                ->references('id')
                ->on('hrms_pay_scales')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('parent_org_id')
                ->nullable()
                ->references('id')
                ->on('hrms_external_depts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_employee_postings');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('employee_id')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        }, 'hrms_deputation_periods');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('parent_org_id')
                ->nullable()
                ->references('id')
                ->on('hrms_external_depts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_deputation_periods');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('borrowing_org_id')
                ->nullable()
                ->references('id')
                ->on('hrms_external_depts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_deputation_periods');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('employee_id')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        }, 'hrms_leave_requests');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('leave_request_id')
                ->references('id')
                ->on('hrms_leave_requests')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        }, 'hrms_leave_segments');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('pay_type_id')
                ->references('id')
                ->on('hrms_leave_paytypes')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        }, 'hrms_leave_segments');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('employee_id')
                ->nullable()
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_requisitions');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('current_pay_scale_id')
                ->nullable()
                ->references('id')
                ->on('hrms_pay_scales')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_requisitions');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('parent_org_id')
                ->nullable()
                ->references('id')
                ->on('hrms_external_depts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_requisitions');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('offered_post_id')
                ->nullable()
                ->references('id')
                ->on('hrms_posts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_requisitions');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('employee_id')
                ->references('id')
                ->on('hrms_employees')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        }, 'hrms_contracts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('project_id')
                ->nullable()
                ->references('id')
                ->on('hrms_projects')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_contracts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('centre_id')
                ->nullable()
                ->references('id')
                ->on('hrms_centres')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_contracts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('appointment_mode_id')
                ->nullable()
                ->references('id')
                ->on('hrms_appointment_modes')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        }, 'hrms_contracts');

        $this->tryFk(function (Blueprint $table): void {
            $table->foreign('designation_id')
                ->references('id')
                ->on('hrms_designations')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        }, 'hrms_contracts');
    }

    private function tryFk(\Closure $blueprintCallback, string $table): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        try {
            Schema::table($table, $blueprintCallback);
        } catch (\Throwable) {
        }
    }
};
