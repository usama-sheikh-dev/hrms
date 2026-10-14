@php
    use App\Filament\Resources\Dashboard\Pages\Dashboard;

    /** @var list<array{key: string, title: string, description: string, icon: string, variant: string, url: string}> $cards */
    $cards = $cards ?? ($this->cards ?? []);
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], method_exists($this, 'getPageClasses') ? $this->getPageClasses() : []))>
    {{-- Inline styles (not @push) so the card skin always loads with this Livewire page. --}}
    <style>
        .hrms-more-actions-page .hrms-reports-index-card {
            position: relative;
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 11.5rem;
            border-radius: 0.875rem;
            box-shadow: 0 1px 2px rgb(15 23 42 / 0.04);
            transition: border-color 0.2s ease, box-shadow 0.25s ease, transform 0.2s ease;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            background: #fff;
        }
        .hrms-more-actions-page .hrms-report-card-link {
            text-decoration: none;
            color: inherit;
            display: block;
            height: 100%;
        }
        .hrms-more-actions-page .hrms-report-card-link:hover .hrms-reports-index-card {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px -8px rgb(15 23 42 / 0.12), 0 4px 8px -4px rgb(15 23 42 / 0.06);
            border-color: #cbd5e1;
        }
        .hrms-more-actions-page .hrms-reports-index-card__body {
            display: flex;
            flex-direction: column;
            flex: 1;
            padding: 1.25rem 1.35rem 1.15rem;
        }
        .hrms-more-actions-page .hrms-reports-index-card__icon {
            width: 2.75rem;
            height: 2.75rem;
            border-radius: 0.75rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 1.25rem;
            background: rgb(37 99 235 / 0.1);
            color: rgb(29 78 216);
        }
        .hrms-more-actions-page .hrms-reports-index-card__cta {
            margin-top: auto;
            padding-top: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.8125rem;
            font-weight: 600;
            color: rgb(29 78 216);
        }
        .hrms-more-actions-page .hrms-reports-index-card--analytics .hrms-reports-index-card__icon { background: rgb(16 185 129 / 0.12); color: rgb(5 150 105); }
        .hrms-more-actions-page .hrms-reports-index-card--analytics .hrms-reports-index-card__cta { color: rgb(5 150 105); }
        .hrms-more-actions-page .hrms-reports-index-card--attendance .hrms-reports-index-card__icon { background: rgb(14 165 233 / 0.1); color: rgb(2 132 199); }
        .hrms-more-actions-page .hrms-reports-index-card--attendance .hrms-reports-index-card__cta { color: rgb(2 132 199); }
        .hrms-more-actions-page .hrms-reports-index-card--late .hrms-reports-index-card__icon { background: rgb(245 158 11 / 0.12); color: rgb(180 83 9); }
        .hrms-more-actions-page .hrms-reports-index-card--late .hrms-reports-index-card__cta { color: rgb(180 83 9); }
        .hrms-more-actions-page .hrms-reports-index-card--absent .hrms-reports-index-card__icon { background: rgb(239 68 68 / 0.1); color: rgb(220 38 38); }
        .hrms-more-actions-page .hrms-reports-index-card--absent .hrms-reports-index-card__cta { color: rgb(220 38 38); }
        .hrms-more-actions-page .hrms-reports-index-card--checkout .hrms-reports-index-card__icon { background: rgb(168 85 247 / 0.12); color: rgb(126 34 206); }
        .hrms-more-actions-page .hrms-reports-index-card--checkout .hrms-reports-index-card__cta { color: rgb(126 34 206); }
        .hrms-more-actions-page .hrms-reports-index-card--leave .hrms-reports-index-card__icon { background: rgb(244 63 94 / 0.1); color: rgb(190 18 60); }
        .hrms-more-actions-page .hrms-reports-index-card--leave .hrms-reports-index-card__cta { color: rgb(190 18 60); }
    </style>

    <div class="main-content app-content hrms-more-actions-page">
        <div class="container-fluid ir-record-page hrms-employee-record-top px-3 px-md-4 pb-8">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-3">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item">
                            <a href="{{ Dashboard::getUrl() }}">{{ __('Dashboard') }}</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="{{ $listUrl }}">{{ $sectionLabel }}</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $breadcrumbLabel }}</li>
                    </ol>
                </nav>
                <div class="btn-list flex flex-wrap gap-2">
                    <x-hrms.view-page-actions
                        :view-url="$viewUrl ?? null"
                        :edit-url="$editUrl ?? null"
                        :list-url="$listUrl"
                    />
                </div>
            </div>

            <div wire:ignore wire:key="hrms-employee-more-header-static" class="mb-4">
                @include('filament.resources.hrms.employees.partials.employee-record-header', [
                    'employee' => $employee,
                    'headingName' => $headingName ?? null,
                    'placementSteps' => $placementSteps ?? null,
                    'placementPath' => $placementPath ?? null,
                    'wingLabel' => $wingLabel ?? null,
                    'upperHierarchyPath' => $upperHierarchyPath ?? null,
                    'recordLabel' => __('More actions'),
                ])
            </div>

            <div class="mb-4">
                <h2 class="text-xl font-semibold text-slate-800 mb-1">{{ __('More Employee Actions') }}</h2>
                <p class="text-sm text-slate-500 mb-0">{{ __('Choose a module to manage for this employee.') }}</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 pb-2">
                @forelse ($cards as $card)
                    <div class="min-w-0">
                        <a href="{{ $card['url'] }}" class="hrms-report-card-link h-full">
                            <div class="hrms-reports-index-card hrms-reports-index-card--{{ $card['variant'] }} box bg-white">
                                <div class="hrms-reports-index-card__body">
                                    <div class="flex items-start gap-3 mb-1">
                                        <div class="hrms-reports-index-card__icon">
                                            <i class="{{ $card['icon'] }}"></i>
                                        </div>
                                        <div class="min-w-0 flex-grow-1">
                                            <h2 class="text-[1.05rem] font-semibold tracking-tight leading-snug mb-1 text-slate-800">
                                                {{ $card['title'] }}
                                            </h2>
                                            <p class="text-[0.8125rem] leading-relaxed text-textmuted m-0 line-clamp-2">
                                                {{ $card['description'] }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="hrms-reports-index-card__cta border-t border-slate-100">
                                        <span>{{ __('Open :title', ['title' => $card['title']]) }}</span>
                                        <i class="ti ti-arrow-right"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                @empty
                    <div class="col-span-full">
                        <div class="box bg-white border border-slate-200 rounded-xl">
                            <div class="box-body text-center text-textmuted py-10">
                                {{ __('No modules are available for this employee.') }}
                            </div>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
    @include('partials.record-detail-styles')
</div>
