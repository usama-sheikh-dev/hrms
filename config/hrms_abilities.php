<?php

declare(strict_types=1);

/**
 * Module.action slugs from the HRMS RBAC guide → sys_permissions.permissionCode + CRUD operation.
 * Used by {@see \App\Support\Hrms::ability()} and {@see \App\Http\Middleware\EnsureHrmsAbility}.
 *
 * Session-authenticated web requests use the same checks (JWT mentioned in the doc is not used here).
 */
return [
    'employee.create' => ['HRMS_EMPLOYEES', 'create'],
    'employee.view' => ['HRMS_EMPLOYEES', 'read'],
    'employee.update' => ['HRMS_EMPLOYEES', 'update'],
    'employee.delete' => ['HRMS_EMPLOYEES', 'delete'],

    'payroll.run' => ['HRMS_PAYROLL_EXECUTE', 'create'],
    'payroll.view' => ['HRMS_PAYROLL', 'read'],

    'attendance.view' => ['HRMS_ATTENDANCE', 'read'],
    'attendance.mark' => ['HRMS_ATTENDANCE', 'update'],
    'attendance.import' => ['HRMS_ATTENDANCE', 'create'],

    'leave.view' => ['HRMS_LEAVE', 'read'],
    'leave.submit' => ['HRMS_LEAVE', 'create'],
    'leave.update' => ['HRMS_LEAVE', 'update'],
    'leave.approve' => ['HRMS_LEAVE_APPROVE', 'read'],

    'recruitment.view' => ['HRMS_RECRUITMENT', 'read'],
    'recruitment.create' => ['HRMS_RECRUITMENT', 'create'],
    'recruitment.manage' => ['HRMS_RECRUITMENT', 'update'],
    'recruitment.delete' => ['HRMS_RECRUITMENT', 'delete'],
    'reports.view' => ['HRMS_REPORTS', 'read'],

    'knowledge.view' => ['HRMS_KNOWLEDGE_HUB', 'read'],
    'knowledge.create' => ['HRMS_KNOWLEDGE_HUB', 'create'],
    'knowledge.update' => ['HRMS_KNOWLEDGE_HUB', 'update'],
    'knowledge.delete' => ['HRMS_KNOWLEDGE_HUB', 'delete'],

    'self.profile.view' => ['HRMS_SELF_PROFILE', 'read'],
    'self.payslip.view' => ['HRMS_SELF_PAYSLIP', 'read'],
    'self.leave.request' => ['HRMS_LEAVE', 'create'],
];
