<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsJobs\Concerns;

use App\Models\HrmsJob;
use App\Models\HrmsJobAppointmentMode;
use App\Models\HrmsJobExperienceLevel;
use App\Models\HrmsOrgWing;
use App\Support\HrmsJobPosting;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait ManagesHrmsJobForm
{
    protected function initializeJobFormDefaults(): void
    {
        // Vacancies stay empty on create so the placeholder shows until the user enters a value.
        $this->data['positionsCount'] = $this->data['positionsCount'] ?? '';

        $this->data['status'] = $this->data['status'] ?? 'draft';
        $this->data['title'] = $this->data['title'] ?? '';
        $this->data['jobCode'] = filled($this->data['jobCode'] ?? null)
            ? (string) $this->data['jobCode']
            : HrmsJob::generateJobCode();
        $this->data['bps'] = $this->data['bps'] ?? '';
        $this->data['location'] = filled($this->data['location'] ?? null)
            ? (string) $this->data['location']
            : 'Islamabad (HQ)';
        // Empty so the dropdown shows "Select appointment mode" / "Select experience level".
        $this->data['employmentType'] = $this->data['employmentType'] ?? '';
        $this->data['experienceLevel'] = $this->data['experienceLevel'] ?? '';
        $this->data['closesAt'] = filled($this->data['closesAt'] ?? null)
            ? (string) $this->data['closesAt']
            : now()->addDays(30)->format('d-m-Y');
        $this->data['summary'] = $this->data['summary'] ?? '';
        $this->data['description'] = $this->data['description'] ?? '';
        $this->data['responsibilities'] = $this->data['responsibilities'] ?? '';
        $this->data['requirements'] = $this->data['requirements'] ?? '';
        $this->data['qualifications'] = $this->data['qualifications'] ?? '';
        $this->data['preferredSkills'] = $this->data['preferredSkills'] ?? '';
        $this->data['benefits'] = $this->data['benefits'] ?? '';
        $this->data['applicationEmail'] = $this->data['applicationEmail'] ?? '';
        $this->data['publishChannelJobPortal'] = (bool) ($this->data['publishChannelJobPortal'] ?? false);
        $this->data['publishChannelNavttc'] = (bool) ($this->data['publishChannelNavttc'] ?? false);
        $this->data['publishChannelMedia'] = (bool) ($this->data['publishChannelMedia'] ?? false);
        $this->data['minimumExperienceYears'] = $this->data['minimumExperienceYears'] ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function collectJobFormData(string $status): array
    {
        $summary = trim((string) ($this->data['summary'] ?? ''));

        return [
            'jobCode' => filled($this->data['jobCode'] ?? null)
                ? trim((string) $this->data['jobCode'])
                : null,
            'title' => trim((string) ($this->data['title'] ?? '')),
            'bps' => trim((string) ($this->data['bps'] ?? '')),
            'orgWingId' => $this->resolveOrgWingId(),
            'summary' => $summary,
            'description' => $summary !== '' ? $summary : ($this->data['description'] ?? null),
            'responsibilities' => $this->data['responsibilities'] ?? null,
            'requirements' => $this->data['requirements'] ?? null,
            'qualifications' => $this->data['qualifications'] ?? null,
            'preferredSkills' => $this->data['preferredSkills'] ?? null,
            'benefits' => $this->data['benefits'] ?? null,
            'applicationEmail' => trim((string) ($this->data['applicationEmail'] ?? '')),
            'experienceLevel' => filled($this->data['experienceLevel'] ?? null)
                ? trim((string) $this->data['experienceLevel'])
                : null,
            'location' => $this->data['location'] ?? null,
            'employmentType' => filled($this->data['employmentType'] ?? null)
                ? trim((string) $this->data['employmentType'])
                : null,
            'minimumExperienceYears' => filled($this->data['minimumExperienceYears'] ?? null)
                ? (int) $this->data['minimumExperienceYears']
                : null,
            'closesAt' => $this->normalizeJobDateToYmd($this->data['closesAt'] ?? null),
            'positionsCount' => filled($this->data['positionsCount'] ?? null)
                ? max(1, (int) $this->data['positionsCount'])
                : null,
            'status' => $status,
            'publishChannelJobPortal' => (bool) ($this->data['publishChannelJobPortal'] ?? false),
            'publishChannelNavttc' => (bool) ($this->data['publishChannelNavttc'] ?? false),
            'publishChannelMedia' => (bool) ($this->data['publishChannelMedia'] ?? false),
        ];
    }

    protected function validateJobForm(bool $publishing): void
    {
        $rules = [
            'data.title' => ['required', 'string', 'max:150'],
            'data.bps' => ['required', 'string', 'max:20'],
            'data.closesAt' => ['required', 'string'],
            'data.summary' => ['nullable', 'string'],
            'data.responsibilities' => ['nullable', 'string'],
            'data.requirements' => ['nullable', 'string'],
            'data.qualifications' => ['nullable', 'string'],
            'data.preferredSkills' => ['nullable', 'string'],
            'data.benefits' => ['nullable', 'string'],
            'data.applicationEmail' => ['nullable', 'email', 'max:150'],
            'data.experienceLevel' => $this->jobLookupNameRules(
                HrmsJobExperienceLevel::selectOptions(
                    isset($this->data['experienceLevel']) ? (string) $this->data['experienceLevel'] : null
                ),
                required: true,
            ),
            'data.location' => ['nullable', 'string', 'max:150'],
            'data.employmentType' => $this->jobLookupNameRules(
                HrmsJobAppointmentMode::selectOptions(
                    isset($this->data['employmentType']) ? (string) $this->data['employmentType'] : null
                ),
                required: true,
            ),
            'data.minimumExperienceYears' => ['nullable', 'integer', 'min:0', 'max:50'],
            'data.positionsCount' => ['required', 'integer', 'min:1', 'max:9999'],
            'data.jobCode' => ['nullable', 'string', 'max:40'],
        ];

        $this->validate($rules);

        if ($this->normalizeJobDateToYmd($this->data['closesAt'] ?? null) === null) {
            throw ValidationException::withMessages([
                'data.closesAt' => 'Enter a valid closing date (dd-mm-yyyy).',
            ]);
        }

        if (! $publishing) {
            return;
        }

        $data = $this->data;
        $errors = [];

        if (! HrmsJobPosting::hasActivePublishChannel($data)) {
            $errors['data.publishChannelJobPortal'] = 'Select at least one channel where this job should be published.';
        }

        if (! filled($data['applicationEmail'] ?? null)) {
            $errors['data.applicationEmail'] = 'Enter the email address where candidates should send applications.';
        }

        $summary = trim((string) ($data['summary'] ?? ''));
        $resp = trim((string) ($data['responsibilities'] ?? ''));
        $req = trim((string) ($data['requirements'] ?? ''));
        if ($summary === '' && $resp === '' && $req === '') {
            $errors['data.summary'] = 'Add a summary or key responsibilities / requirements before publishing.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Required fields for Alpine "Missing:" line (employee / org-unit create pattern).
     *
     * @return array<string, string> field key => label
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        // Closing date is auto-filled on create, so it is omitted from Missing:.
        return [
            'title' => 'Job title',
            'bps' => 'BPS scale',
            'positionsCount' => 'Vacancies',
            'employmentType' => 'Appointment mode',
            'experienceLevel' => 'Experience level',
        ];
    }

    /**
     * @param  array<string, string>  $options  name => name from lookup tables
     * @return list<\Illuminate\Contracts\Validation\ValidationRule|string>
     */
    protected function jobLookupNameRules(array $options, bool $required = false): array
    {
        $allowed = array_values(array_filter(
            array_map(static fn ($name): string => trim((string) $name), array_keys($options)),
            static fn (string $name): bool => $name !== '',
        ));

        $rules = [$required ? 'required' : 'nullable', 'string', 'max:100'];
        if ($allowed !== []) {
            $rules[] = Rule::in($allowed);
        }

        return $rules;
    }

    protected function normalizeJobDateToYmd(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $s = trim((string) $value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
            return $s;
        }

        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $s, $m)) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }

        try {
            return \Carbon\Carbon::parse($s)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function finalizeJobAttributes(array $data, bool $publishing): array
    {
        if ($publishing) {
            $data['status'] = 'open';
            $data['publishedAt'] = now();
        } else {
            $data['status'] = 'draft';
        }

        $existingId = isset($this->record) ? $this->record?->getKey() : null;
        if (! $existingId) {
            $data['jobCode'] = \App\Services\HrmsCodeGenerator::nextOrKeep(
                (string) ($data['jobCode'] ?? ''),
                'JOB',
                'hrms_jobs',
                'jobCode',
            );
        } elseif (! filled($data['jobCode'] ?? null)) {
            $data['jobCode'] = HrmsJob::generateJobCode();
        }

        $data['applicationEmail'] = filled($data['applicationEmail'] ?? null)
            ? $data['applicationEmail']
            : null;

        return $data;
    }

    protected function resolveOrgWingId(): int
    {
        if (isset($this->record) && $this->record instanceof HrmsJob && $this->record->orgWingId) {
            return (int) $this->record->orgWingId;
        }

        $orgWingId = HrmsOrgWing::query()
            ->where('status', 'active')
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->value('id')
            ?? HrmsOrgWing::query()->orderBy('id')->value('id');

        if ($orgWingId === null) {
            throw ValidationException::withMessages([
                'data.title' => 'No organogram wing exists in the system. Create a wing before saving job postings.',
            ]);
        }

        return (int) $orgWingId;
    }
}
