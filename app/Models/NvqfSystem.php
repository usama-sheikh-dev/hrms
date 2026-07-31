<?php

namespace App\Models;

use App\Enums\NvqfSsoIntent;
use App\Enums\NvqfSystemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class NvqfSystem extends Model
{
    public const REGISTRY_SLUG = 'nvqf-registry';

    public const REGISTRATION_SLUG = 'institute-management-system';

    public const AMS_SLUG = 'accreditation-management-system';

    public const QDS_SLUG = 'qualification-development-system';

    public const HRMS_SLUG = 'hr-management-system';

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected $table = 'tbl_nvqf_systems';

    protected $fillable = [
        'name',
        'slug',
        'system_id',
        'target_admin_roles',
        'status',
        'system_url',
        'description',
        'card_color',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'status' => NvqfSystemStatus::class,
            'system_id' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function sysSystem(): BelongsTo
    {
        return $this->belongsTo(SysSystem::class, 'system_id', 'systemId');
    }

    /**
     * @return list<string>
     */
    public static function targetAdminRoleCodesForSystemId(int $systemId): array
    {
        $raw = static::query()->where('system_id', $systemId)->value('target_admin_roles');

        if (! filled($raw)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', (string) $raw))));
    }

    public function hasResolvableTargetUrl(bool $forSso): bool
    {
        if ($this->status !== NvqfSystemStatus::Active || ! $this->is_active) {
            return false;
        }

        if ($forSso) {
            return $this->resolvedBaseUrlForSsoConsume() !== '';
        }

        return filled($this->resolvedPublicBaseUrl());
    }

    public function resolvedPublicBaseUrl(): ?string
    {
        if (filled($this->system_url)) {
            return rtrim((string) $this->system_url, '/');
        }

        $portalUrl = $this->relationLoaded('sysSystem')
            ? $this->sysSystem?->portalUrl
            : $this->sysSystem()->value('portalUrl');

        if (filled($portalUrl)) {
            return rtrim((string) $portalUrl, '/');
        }

        return null;
    }

    public function resolvedBaseUrlForSsoConsume(): string
    {
        $url = $this->resolvedPublicBaseUrl();

        if ($url === null || $url === '') {
            return '';
        }

        return $this->stripAdminPathsFromUrl($url);
    }

    public function resolvedRoleBasedSsoUrl(): ?string
    {
        if (! config('nvqf_sso.enabled') || ! config('nvqf_sso.role_based_launch_enabled')) {
            return $this->resolvedPublicBaseUrl();
        }

        if (! $this->hasResolvableTargetUrl(true)) {
            return null;
        }

        return route('nvqf.sso.launch', [
            'nvqf_system' => $this->slug,
            'intent' => NvqfSsoIntent::RoleBased->value,
        ]);
    }

    private function stripAdminPathsFromUrl(string $url): string
    {
        foreach (['/admin/dashboard', '/admin'] as $suffix) {
            while ($suffix !== '' && Str::endsWith($url, $suffix)) {
                $url = substr($url, 0, -strlen($suffix));
                $url = rtrim($url, '/');
            }
        }

        return $url;
    }
}
