<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\Dashboard\Pages\Dashboard;
use App\Services\Hrms\HrmsOpsPortalAccessService;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsOpsPortalGrant;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Settings → Portal Access Manager → Grant Access (create form pattern).
 */
class HrmsUserManagerGrant extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Grant Access';

    protected static string $routePath = HrmsRouting::PAGE_PORTAL_ACCESS_MANAGER_GRANT;

    protected static ?string $slug = HrmsRouting::PAGE_PORTAL_ACCESS_MANAGER_GRANT;

    protected string $view = 'filament.pages.user-manager-grant';

    /** @var array{roleCode: string, loginId: string, reason: string} */
    public array $form = [
        'roleCode' => '',
        'loginId' => '',
        'reason' => '',
    ];

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_PORTAL_ACCESS_MANAGER_GRANT;
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return HrmsAdPortalAccess::isAdmin($user)
            && Hrms::can($user, HrmsUserManager::PERMISSION, 'create');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        $this->form = [
            'roleCode' => '',
            'loginId' => '',
            'reason' => '',
        ];
    }

    public function updatedFormRoleCode(): void
    {
        $role = (string) ($this->form['roleCode'] ?? '');
        if ($role !== '' && ! in_array($role, HrmsOpsPortalGrant::opsRoleCodes(), true)) {
            $this->form['roleCode'] = '';
        }

        $this->form['loginId'] = '';
        $this->resetErrorBag();
    }

    /**
     * @return array<string, string>
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        return [
            'roleCode' => __('Role'),
            'loginId' => __('User'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $service = app(HrmsOpsPortalAccessService::class);
        $listPage = app(HrmsUserManager::class);

        $roleOptions = [];
        foreach (HrmsOpsPortalGrant::opsRoleCodes() as $code) {
            $roleOptions[] = [
                'id' => $code,
                'name' => $listPage->roleLabel($code),
            ];
        }

        $userOptions = [];
        $selectedRole = (string) ($this->form['roleCode'] ?? '');
        // All users who hold any OPS role; exclude those already granted the selected portal role.
        $excludeRole = in_array($selectedRole, HrmsOpsPortalGrant::opsRoleCodes(), true) ? $selectedRole : null;
        if ($excludeRole !== null) {
            foreach ($service->usersWithAnyOpsRoleEligibleForGrant($excludeRole) as $user) {
                $label = $user['name'];
                if ($user['username'] !== '') {
                    $label .= ' ('.$user['username'].')';
                }
                if ($user['email'] !== '') {
                    $label .= ' — '.$user['email'];
                }
                $userOptions[] = [
                    'id' => (string) $user['id'],
                    'name' => $label,
                ];
            }
        }

        $listUrl = HrmsUserManager::getUrl();
        if (in_array($selectedRole, HrmsOpsPortalGrant::opsRoleCodes(), true)) {
            $listUrl .= '?tab='.rawurlencode($selectedRole);
        }

        return [
            'dashboardUrl' => Dashboard::getUrl(),
            'listUrl' => $listUrl,
            'breadcrumbLabel' => __('Grant Access'),
            'boxTitle' => __('Grant Portal Access'),
            'roleOptions' => $roleOptions,
            'userOptions' => $userOptions,
        ];
    }

    public function save(): void
    {
        $this->validate([
            'form.roleCode' => ['required', 'string', 'in:'.implode(',', HrmsOpsPortalGrant::opsRoleCodes())],
            'form.loginId' => ['required', 'integer', 'min:1'],
            'form.reason' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'form.roleCode' => __('Role'),
            'form.loginId' => __('User'),
            'form.reason' => __('Reason'),
        ]);

        $reason = trim((string) ($this->form['reason'] ?? ''));
        $notes = $reason !== ''
            ? $reason
            : 'Granted via Settings → Portal Access Manager';

        try {
            app(HrmsOpsPortalAccessService::class)->grant(
                (int) $this->form['loginId'],
                (string) $this->form['roleCode'],
                (int) Auth::id(),
                $notes,
            );
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->addError('form.loginId', $e->getMessage());

            return;
        }

        session()->flash('alertType', 'success');
        session()->flash('alertMessage', __('Portal access granted. The user will see the operations portal on next login / refresh.'));

        $this->redirect(
            HrmsUserManager::getUrl().'?tab='.rawurlencode((string) $this->form['roleCode'])
        );
    }
}
