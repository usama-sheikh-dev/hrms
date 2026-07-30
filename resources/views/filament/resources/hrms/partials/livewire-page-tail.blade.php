{{--
    Mirrors vendor/filament-panels/components/page/index.blade.php (bottom section) so HRMS pages
    can use the same theme shell as User Management without wrapping content in <x-filament-panels::page>.
--}}

@if (! ($this instanceof \Filament\Tables\Contracts\HasTable))
    <x-filament-actions::modals />
@elseif ($this->isTableLoaded() && filled($this->defaultTableAction))
    <div
        wire:init="mountAction(@js($this->defaultTableAction) , @if (filled($this->defaultTableActionArguments)) @js($this->defaultTableActionArguments) @else {} @endif , @js(['table' => true, 'recordKey' => $this->defaultTableActionRecord]))"
    ></div>
@endif

@if (filled($this->defaultAction))
    <div
        wire:init="mountAction(@js($this->defaultAction) @if (filled($this->defaultActionArguments) || filled($this->defaultActionContext)) , @if (filled($this->defaultActionArguments)) @js($this->defaultActionArguments) @else {} @endif @endif @if (filled($this->defaultActionContext)) , @js($this->defaultActionContext) @endif)"
    ></div>
@endif

{{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::PAGE_END, scopes: $this->getRenderHookScopes()) }}

@if (method_exists($this, 'hasUnsavedDataChangesAlert') && $this->hasUnsavedDataChangesAlert())
    @if (\Filament\Support\Facades\FilamentView::hasSpaMode())
        @script
            <script>
                setUpSpaModeUnsavedDataChangesAlert({
                    body: @js(__('filament-panels::unsaved-changes-alert.body')),
                    resolveLivewireComponentUsing: () => @this,
                    $wire,
                })
            </script>
        @endscript
    @else
        @script
            <script>
                setUpUnsavedDataChangesAlert({ $wire })
            </script>
        @endscript
    @endif
@endif

@if ((! app()->hasDebugModeEnabled()) && $this->hasErrorNotifications())
    @script
        <script>
            const errorNotifications = @js($this->getErrorNotifications())

            Livewire.hook('request', ({ payload, fail }) => {
                fail(({ status, preventDefault }) => {
                    if (JSON.parse(payload).components.length === 1) {
                        for (const component of JSON.parse(payload)
                            .components) {
                            if (
                                JSON.parse(component.snapshot).data
                                    .isFilamentNotificationsComponent
                            ) {
                                return
                            }
                        }
                    }

                    preventDefault()

                    const errorNotification =
                        errorNotifications[status] ?? errorNotifications['']

                    new FilamentNotification()
                        .title(errorNotification.title)
                        .body(errorNotification.body)
                        .danger()
                        .send()
                })
            })
        </script>
    @endscript
@endif

<x-filament-panels::unsaved-action-changes-alert />
