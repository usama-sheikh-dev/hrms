<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsJobApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class HrmsCandidateToEmployeeConversionService
{
    public function __construct(
        private readonly HrmsEmployeeOnboardingService $onboarding,
    ) {}

    /**
     * Atomic: login user + role + employee + application link + onboarding rows.
     *
     * @param  array{
     *   designation_id:int,
     *   manager_id?:int|null,
     *   joining_date:string,
     *   employee_type_id?:int,
     *   employment_type?:string,
     *   password?:string|null,
     *   first_name?:string|null,
     *   last_name?:string|null
     * }  $payload
     * @return array{employee: HrmsEmployee, user: User, temporary_password: ?string}
     */
    public function convertFromApplication(int $applicationId, array $payload, int $performedByLoginId): array
    {
        return DB::transaction(function () use ($applicationId, $payload, $performedByLoginId): array {
            /** @var HrmsJobApplication $application */
            $application = HrmsJobApplication::query()
                ->lockForUpdate()
                ->with(['candidate', 'job.department'])
                ->findOrFail($applicationId);

            if ($application->stage !== 'selected') {
                throw new InvalidArgumentException('Only applications in the selected stage can be converted to an employee.');
            }

            if ($application->convertedEmployeeId !== null) {
                throw new InvalidArgumentException('This application has already been converted.');
            }

            $candidate = $application->candidate;
            if ($candidate === null) {
                throw new InvalidArgumentException('Candidate not found for this application.');
            }

            $job = $application->job;
            if ($job === null) {
                throw new InvalidArgumentException('Job not found for this application.');
            }

            $email = $candidate->email !== null ? trim((string) $candidate->email) : '';
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Candidate must have a valid email address before conversion.');
            }

            $this->assertEmailAvailable($email);

            $designationId = (int) $payload['designation_id'];
            $departmentId = (int) $job->departmentId;

            if (! HrmsDesignation::query()
                ->whereKey($designationId)
                ->where('departmentId', $departmentId)
                ->where('status', 'active')
                ->exists()) {
                throw new InvalidArgumentException('The chosen designation must be active and belong to the job\'s department.');
            }

            $managerId = isset($payload['manager_id']) && $payload['manager_id'] !== null && $payload['manager_id'] !== ''
                ? (int) $payload['manager_id']
                : null;

            if ($managerId !== null && ! HrmsEmployee::query()->whereKey($managerId)->where('isActive', true)->exists()) {
                throw new InvalidArgumentException('Invalid manager selected.');
            }

            $employeeTypeId = $this->resolveEmployeeTypeId($payload);

            $joiningDate = (string) $payload['joining_date'];

            [$firstName, $lastName] = $this->resolveNames($candidate->name, $payload['first_name'] ?? null, $payload['last_name'] ?? null);

            $plainPassword = isset($payload['password']) && is_string($payload['password']) && $payload['password'] !== ''
                ? $payload['password']
                : Str::random(20);

            $temporaryPassword = isset($payload['password']) && is_string($payload['password']) && $payload['password'] !== ''
                ? null
                : $plainPassword;

            $systemId = (int) config('hrms.system_id', 8);
            $username = $this->uniqueUsernameFromEmail($email);

            try {
                $user = $this->createLoginUser(
                    name: (string) $candidate->name,
                    email: $email,
                    username: $username,
                    password: $plainPassword,
                    systemId: $systemId,
                );
            } catch (\Illuminate\Database\QueryException $e) {
                if ((string) $e->getCode() === '23000') {
                    throw new InvalidArgumentException('Could not create login account (duplicate username or email).', 0, $e);
                }
                throw $e;
            }

            $user->assignRole('HRMS_EMPLOYEE', 'global', null, $performedByLoginId);

            $employee = new HrmsEmployee;
            $employee->firstName = $firstName;
            $employee->lastName = $lastName;
            $employee->email = $email;
            $employee->phone = $candidate->phone;
            $employee->departmentId = $departmentId;
            $employee->designationId = $designationId;
            $employee->managerId = $managerId;
            $employee->employeeTypeId = $employeeTypeId;
            $employee->joiningDate = $joiningDate;
            $employee->status = 'active';
            $employee->isActive = true;
            $employee->userId = (int) $user->getKey();
            $employee->save();

            $application->convertedEmployeeId = (int) $employee->getKey();
            $application->save();

            $this->onboarding->createDefaultChecklistForEmployee((int) $employee->getKey());

            return [
                'employee' => $employee->fresh(),
                'user' => $user->fresh(),
                'temporary_password' => $temporaryPassword,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolveEmployeeTypeId(array $payload): int
    {
        if (isset($payload['employee_type_id']) && $payload['employee_type_id'] !== null && $payload['employee_type_id'] !== '') {
            $id = (int) $payload['employee_type_id'];
            if (! HrmsEmployeeType::query()->active()->whereKey($id)->exists()) {
                throw new InvalidArgumentException('Invalid employment type selected.');
            }

            return $id;
        }

        $code = isset($payload['employment_type']) ? (string) $payload['employment_type'] : '';
        if ($code === '') {
            throw new InvalidArgumentException('Employment type is required.');
        }

        $type = HrmsEmployeeType::query()->active()->where('code', $code)->first();
        if ($type === null) {
            throw new InvalidArgumentException('Invalid employment type.');
        }

        return (int) $type->getKey();
    }

    private function assertEmailAvailable(string $email): void
    {
        $lower = Str::lower($email);

        if (User::query()->whereRaw('LOWER(email) = ?', [$lower])->exists()) {
            throw new InvalidArgumentException('This email is already registered to a user account. Use a different email on the candidate record or merge accounts before converting.');
        }

        if (HrmsEmployee::query()->whereRaw('LOWER(email) = ?', [$lower])->exists()) {
            throw new InvalidArgumentException('This email is already used by an employee record.');
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveNames(string $fullName, ?string $firstOverride, ?string $lastOverride): array
    {
        if (filled($firstOverride) && filled($lastOverride)) {
            return [trim((string) $firstOverride), trim((string) $lastOverride)];
        }

        $fullName = trim($fullName);
        if ($fullName === '') {
            return ['New', 'Employee'];
        }

        $parts = preg_split('/\s+/u', $fullName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($parts === []) {
            return ['New', 'Employee'];
        }

        $first = array_shift($parts);
        $last = $parts !== [] ? implode(' ', $parts) : $first;

        return [Str::limit($first, 100, ''), Str::limit($last, 100, '')];
    }

    private function uniqueUsernameFromEmail(string $email): string
    {
        $local = Str::before($email, '@');
        $local = Str::slug($local, '_') ?: 'user';
        $local = Str::limit($local, 40, '');
        $base = $local;
        $username = $base;
        $n = 0;
        while (User::query()->where('username', $username)->exists()) {
            $n++;
            $suffix = '_'.Str::lower(Str::random(4));
            $username = Str::limit($base, 50 - strlen($suffix), '').$suffix;
            if ($n > 20) {
                $username = 'u_'.Str::lower(Str::random(12));
            }
        }

        return $username;
    }

    private function createLoginUser(string $name, string $email, string $username, string $password, int $systemId): User
    {
        return User::create([
            'Name' => $name,
            'email' => $email,
            'username' => $username,
            'password' => $password,
            'systemId' => $systemId,
            'status' => 1,
            'emailVerifiedAt' => now(),
        ]);
    }
}
