@props([
    'title' => null,
])

@php
    $welcomeTitle = $title ?? config(
        'app.dashboard_welcome',
        'Welcome to NAVTTC Online Human Resource Management System'
    );
    $monthYear = now()->format('F Y');
    $showDashboardFilterUi = request()->routeIs('filament.admin.pages.dashboard') && ! request()->has('v1');
@endphp

<div class="hrms-dashboard-page-header">
    <div class="hrms-dashboard-page-header__inner flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
        <div class="hrms-dashboard-page-header__intro min-w-0">
            <h1 class="hrms-dashboard-page-header__title mb-0">{{ $welcomeTitle }}</h1>
            <p class="hrms-dashboard-page-header__status mb-0" role="status" aria-live="polite">
                <span class="hrms-dashboard-page-header__live-group">
                    <span class="hrms-dashboard-page-header__live-dot" aria-hidden="true"></span>
                    <span class="hrms-dashboard-page-header__live-label">{{ __('Live') }}</span>
                </span>
                <span class="hrms-dashboard-page-header__sep" aria-hidden="true">·</span>
                <span>{{ __('Updated just now') }}</span>
                <span class="hrms-dashboard-page-header__sep" aria-hidden="true">·</span>
                <span>{{ $monthYear }}</span>
            </p>
        </div>
        <div class="hrms-dashboard-page-header__actions flex-shrink-0 flex items-center gap-2">
            @if ($showDashboardFilterUi)
                <button type="button"
                    id="hrms-dashboard-filter-trigger"
                    class="hrms-dashboard-filter-trigger ti-btn ti-btn-sm ti-btn-outline-primary btn-wave waves-effect waves-light !my-0 whitespace-nowrap transition-colors bg-white dark:bg-bodybg inline-flex items-center gap-1 relative"
                    aria-expanded="false"
                    aria-controls="hrms-dashboard-filter-panel"
                    aria-label="{{ __('Open dashboard filters') }}">
                    <i class="ri-filter-3-line align-middle text-[0.9375rem] leading-none" aria-hidden="true"></i>
                    <span>{{ __('Filter') }}</span>
                    <span class="hrms-dashboard-filter-trigger__dot" aria-hidden="true"></span>
                </button>
            @endif
            @include('layouts.components.nvqf-text-size-control')
        </div>
    </div>
</div>

@if ($showDashboardFilterUi)
    {{-- Inline open/close: Vite module can load after Alpine/Livewire; keep this always available --}}
    <script>
        (function () {
            if (window.__hrmsDashboardFilterInlineBound) return;
            window.__hrmsDashboardFilterInlineBound = true;

            var PANEL_ID = 'hrms-dashboard-filter-panel';
            var TRIGGER_ID = 'hrms-dashboard-filter-trigger';
            var BACKDROP_ID = PANEL_ID + '-backdrop';

            function panel() { return document.getElementById(PANEL_ID); }
            function trigger() { return document.getElementById(TRIGGER_ID); }

            function isOpen() {
                var el = panel();
                return !!(el && (el.classList.contains('open') || el.classList.contains('opened')));
            }

            function moveToBody() {
                var el = panel();
                if (!el) return;
                if (el.parentElement === document.body) return;

                // Moving an Alpine root breaks nested reactivity (dropdown label stuck).
                // Destroy → move → re-init so x-model / selectedTitle keep working.
                var hadAlpine = !!(el._x_dataStack && el._x_dataStack.length);
                if (hadAlpine && window.Alpine && typeof window.Alpine.destroyTree === 'function') {
                    try { window.Alpine.destroyTree(el); } catch (e) {}
                }
                document.body.appendChild(el);
                if (hadAlpine && window.Alpine && typeof window.Alpine.initTree === 'function') {
                    try { window.Alpine.initTree(el); } catch (e) {}
                }
            }

            function removeBackdrop() {
                var bd = document.getElementById(BACKDROP_ID);
                if (bd) bd.remove();
                document.body.classList.remove('overflow-hidden', 'hs-overlay-open', 'overlay-open');
                document.documentElement.classList.remove('overflow-hidden', 'hs-overlay-open', 'overlay-open');
                document.body.style.overflow = '';
            }

            function ensureBackdrop() {
                if (document.getElementById(BACKDROP_ID)) return;
                var bd = document.createElement('div');
                bd.id = BACKDROP_ID;
                bd.className = 'hs-overlay-backdrop fixed inset-0 bg-gray-900/50';
                bd.style.zIndex = '10150';
                bd.addEventListener('click', closePanel);
                document.body.appendChild(bd);
                document.body.classList.add('overflow-hidden', 'hs-overlay-open', 'overlay-open');
            }

            function openPanel() {
                moveToBody();
                var el = panel();
                if (!el) {
                    console.warn('[HRMS Filter] Panel #' + PANEL_ID + ' not found in DOM');
                    return;
                }
                el.classList.remove('hidden');
                el.classList.add('open', 'opened');
                el.setAttribute('aria-hidden', 'false');
                el.style.display = 'flex';
                el.style.pointerEvents = '';
                el.style.transform = 'translateX(0)';
                el.style.zIndex = '10160';
                ensureBackdrop();
                var btn = trigger();
                if (btn) btn.setAttribute('aria-expanded', 'true');
            }

            function closePanel() {
                var el = panel();
                if (!el) return;
                el.classList.remove('open', 'opened');
                el.classList.add('hidden');
                el.setAttribute('aria-hidden', 'true');
                el.style.display = 'none';
                el.style.pointerEvents = 'none';
                el.style.transform = '';
                removeBackdrop();
                var btn = trigger();
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }

            function togglePanel(e) {
                if (e) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                if (isOpen()) closePanel();
                else openPanel();
            }

            function onDocClick(e) {
                var t = e.target;
                if (!t || !t.closest) return;

                if (t.closest('#' + TRIGGER_ID)) {
                    togglePanel(e);
                    return;
                }
                if (t.closest('[data-hrms-filter-close]')) {
                    e.preventDefault();
                    closePanel();
                    return;
                }
                if (t.closest('[data-hrms-filter-apply]')) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (typeof window.applyHrmsDashboardFilters === 'function') {
                        window.applyHrmsDashboardFilters();
                    } else {
                        console.warn('[HRMS Filter] apply helper not loaded yet');
                    }
                    return;
                }
                if (t.closest('[data-hrms-filter-reset]')) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (typeof window.resetHrmsDashboardFilters === 'function') {
                        window.resetHrmsDashboardFilters();
                    }
                    return;
                }
                if (t.closest('#' + BACKDROP_ID)) {
                    closePanel();
                }
            }

            function onKey(e) {
                if (e.key === 'Escape' && isOpen()) closePanel();
            }

            document.addEventListener('click', onDocClick, true);
            document.addEventListener('keydown', onKey);
            window.closeHrmsDashboardFilterPanel = closePanel;
            window.openHrmsDashboardFilterPanel = openPanel;

            // Ensure closed on first paint if panel already in DOM
            function ensureClosed() {
                moveToBody();
                var el = panel();
                if (el && !el.classList.contains('open')) {
                    el.style.display = 'none';
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', ensureClosed);
            } else {
                ensureClosed();
            }
            document.addEventListener('livewire:navigated', function () {
                window.setTimeout(ensureClosed, 0);
            });
        })();
    </script>
@endif
