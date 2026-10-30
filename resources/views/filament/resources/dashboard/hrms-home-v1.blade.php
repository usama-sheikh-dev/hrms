@php
    use App\Support\HrmsBudgetCalculator;
    use App\Support\HrmsDashboardMetrics;

    $overviewKpis = HrmsDashboardMetrics::overviewSummary();
    $calculatorTotals = HrmsDashboardMetrics::houseMedicalTotals();
    $attendanceMonthly = HrmsDashboardMetrics::attendanceMonthlyTrends();
    $employeesByType = HrmsDashboardMetrics::employeesByEmployeeType();
    $sanctionedStrength = HrmsDashboardMetrics::sanctionedStrengthDataCheck();
    $sanctionedStrengthByType = HrmsDashboardMetrics::sanctionedStrengthByEmploymentType();
    $employeesByOfficeOverview = HrmsDashboardMetrics::employeesByOfficeOverview();
    $employeesIndexUrl = \App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('index');

    $overviewCards = [
        [
            'label' => __('Employee'),
            'value' => $overviewKpis['employeesTotal'],
            'subline' => __('Active :active | Inactive :inactive', [
                'active' => $overviewKpis['employeesActive'],
                'inactive' => $overviewKpis['employeesInactive'],
            ]),
            'icon' => 'ri-team-line',
            'palette' => 1,
        ],
        [
            'label' => __('Jobs'),
            'value' => $overviewKpis['jobsTotal'],
            'subline' => __('Published :published | Draft :draft', [
                'published' => $overviewKpis['jobsPublished'],
                'draft' => $overviewKpis['jobsDraft'],
            ]),
            'icon' => 'ri-briefcase-line',
            'palette' => 2,
        ],
        [
            'label' => __('New Employee'),
            'value' => $overviewKpis['newEmployees30'],
            'subline' => __('Joined in the last 30 days'),
            'icon' => 'ri-user-add-line',
            'palette' => 3,
        ],
        [
            'label' => __('Total House Requisition'),
            'value' => 'PKR '.HrmsBudgetCalculator::formatAmount($calculatorTotals['houseTotal']),
            'subline' => __(':count records | Budget :budget | Balance :balance', [
                'count' => $calculatorTotals['houseCount'],
                'budget' => HrmsBudgetCalculator::formatAmount($calculatorTotals['houseBudget']),
                'balance' => HrmsBudgetCalculator::formatAmount($calculatorTotals['houseBalance']),
            ]),
            'icon' => 'ri-home-4-line',
            'palette' => 2,
        ],
        [
            'label' => __('Total Medical Reimbursement'),
            'value' => 'PKR '.HrmsBudgetCalculator::formatAmount($calculatorTotals['medicalTotal']),
            'subline' => __(':count records | Budget :budget | Balance :balance', [
                'count' => $calculatorTotals['medicalCount'],
                'budget' => HrmsBudgetCalculator::formatAmount($calculatorTotals['medicalBudget']),
                'balance' => HrmsBudgetCalculator::formatAmount($calculatorTotals['medicalBalance']),
            ]),
            'icon' => 'ri-heart-pulse-line',
            'palette' => 4,
        ],
    ];
@endphp

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('build/assets/libs/swiper/swiper-bundle.min.css') }}">
    @vite('resources/assets/scss/pages/nvqf-dashboard.scss')
    <style>
        /* Same pattern as testing_sys Key Metrics Swiper strip */
        #nvqf-dashboard-root .dashboard-cards-swiper {
            overflow: hidden;
            width: 100%;
        }
        #nvqf-dashboard-root .dashboard-cards-swiper:not(.swiper-initialized) .swiper-wrapper {
            display: flex;
            gap: 14px;
            overflow-x: auto;
            scroll-behavior: smooth;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }
        #nvqf-dashboard-root .dashboard-cards-swiper:not(.swiper-initialized) .swiper-wrapper::-webkit-scrollbar {
            display: none;
        }
        #nvqf-dashboard-root .dashboard-cards-swiper:not(.swiper-initialized) .swiper-slide {
            flex: 0 0 100%;
            width: 100% !important;
            max-width: 100%;
            box-sizing: border-box;
            height: auto;
        }
        @media (min-width: 500px) {
            #nvqf-dashboard-root .dashboard-cards-swiper:not(.swiper-initialized) .swiper-slide {
                flex: 0 0 calc((100% - 14px) / 2);
                width: calc((100% - 14px) / 2) !important;
            }
        }
        @media (min-width: 768px) {
            #nvqf-dashboard-root .dashboard-cards-swiper:not(.swiper-initialized) .swiper-slide {
                flex: 0 0 calc((100% - 28px) / 3);
                width: calc((100% - 28px) / 3) !important;
            }
        }
        @media (min-width: 1400px) {
            #nvqf-dashboard-root .dashboard-cards-swiper:not(.swiper-initialized) .swiper-slide {
                flex: 0 0 calc((100% - 42px) / 4);
                width: calc((100% - 42px) / 4) !important;
            }
        }
        @media (min-width: 1600px) {
            #nvqf-dashboard-root .dashboard-cards-swiper:not(.swiper-initialized) .swiper-slide {
                flex: 0 0 calc((100% - 56px) / 5);
                width: calc((100% - 56px) / 5) !important;
            }
        }
        #nvqf-dashboard-root .dashboard-cards-swiper .swiper-wrapper {
            align-items: stretch;
        }
        #nvqf-dashboard-root .dashboard-cards-swiper .swiper-slide {
            height: auto !important;
            display: flex;
            box-sizing: border-box;
        }
        #nvqf-dashboard-root .dashboard-cards-swiper .swiper-slide > .hrms-overview-swiper-card {
            display: flex;
            flex: 1 1 auto;
            width: 100%;
            min-height: 100%;
        }
        #nvqf-dashboard-root .dashboard-cards-swiper .swiper-slide .hrms-metric-card,
        #nvqf-dashboard-root .dashboard-cards-swiper .swiper-slide .hrms-ref-kpi-strip {
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
            width: 100%;
            height: 100% !important;
            min-height: 100%;
        }
        #nvqf-dashboard-root .dashboard-cards-swiper .swiper-slide .hrms-ref-kpi-strip .box-body,
        #nvqf-dashboard-root .dashboard-cards-swiper .swiper-slide .hrms-ref-kpi-strip__inner {
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
            height: 100%;
            min-height: 100%;
        }
        #nvqf-dashboard-root .dashboard-cards-swiper .swiper-slide .hrms-ref-kpi-strip__subline {
            margin-top: auto;
        }
    </style>
@endpush

<div id="nvqf-dashboard-root" class="nvqf-dashboard nvqf-ref-ui fi-hrms-shell hrms-ui-ref hrms-admin-dashboard">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <section class="hrms-metric-grid-section hrms-metric-grid-section--ref mb-6">
                <div class="dashboard-section-header mb-3">
                    <h3 class="dashboard-section-title mb-0">{{ __('Overview') }}</h3>
                </div>
                <div class="swiper dashboard-cards-swiper" wire:ignore aria-label="{{ __('Overview metrics') }}">
                    <div class="swiper-wrapper">
                        @foreach($overviewCards as $card)
                            <div class="swiper-slide">
                                <div class="hrms-overview-swiper-card">
                                    <x-hrms.metric-card
                                        :label="$card['label']"
                                        :value="$card['value']"
                                        :subline="$card['subline']"
                                        :icon="$card['icon']"
                                        :palette="$card['palette']"
                                        colClass="w-full"
                                    />
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <div class="grid grid-cols-12 gap-x-6 gap-y-4 mb-6 items-stretch">
                <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-12 col-span-12 flex flex-col min-h-0">
                    <x-hrms.dashboard-strength-grand-bar :overview="$sanctionedStrengthByType" />
                </div>
                <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-12 col-span-12 flex flex-col min-h-0">
                    <x-hrms.dashboard-employment-type-overview
                        :overview="$employeesByOfficeOverview"
                        :title="__('Employees By Office')"
                        icon="ri-building-4-line"
                        :action-url="$employeesIndexUrl"
                        :divider-label="__('Office breakdown')"
                        :chart-aria-label="__('Employees by office')"
                        :legend-aria-label="__('Office legend')"
                        :breakdown-aria-label="__('Employee count by office')"
                        :empty-message="__('No office headcount data available')"
                    />
                </div>
            </div>

            <div class="grid grid-cols-12 gap-x-6 gap-y-4 mb-6 hrms-dashboard-charts-row items-stretch">
                <x-hrms.dashboard-attendance-trends :trends="$attendanceMonthly" />
                <x-hrms.dashboard-employee-types-chart :data="$employeesByType" />
            </div>

            <div class="grid grid-cols-12 gap-x-6 gap-y-4">
                <x-hrms.dashboard-sanctioned-strength-table :dataset="$sanctionedStrength" :show-grand-bar="false" />
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('build/assets/libs/swiper/swiper-bundle.min.js') }}" data-navigate-track="reload"></script>
    <script data-navigate-track="reload">
        (function () {
            function initDashboardCardsSwiper() {
                var el = document.querySelector('#nvqf-dashboard-root .dashboard-cards-swiper');
                if (!el || typeof Swiper === 'undefined') {
                    return;
                }

                var slideCount = el.querySelectorAll('.swiper-slide').length;
                if (slideCount === 0) {
                    return;
                }

                if (el.swiper) {
                    el.swiper.destroy(true, true);
                }

                var swiper = new Swiper(el, {
                    slidesPerView: 1,
                    spaceBetween: 14,
                    speed: 600,
                    grabCursor: true,
                    observer: true,
                    observeParents: true,
                    watchOverflow: true,
                    autoHeight: false,
                    loop: false,
                    rewind: slideCount > 1,
                    autoplay: slideCount > 1 ? {
                        delay: 2500,
                        disableOnInteraction: false,
                        pauseOnMouseEnter: true,
                    } : false,
                    breakpoints: {
                        500: { slidesPerView: 2, spaceBetween: 14 },
                        768: { slidesPerView: 3, spaceBetween: 14 },
                        1024: { slidesPerView: 3, spaceBetween: 14 },
                        1200: { slidesPerView: 3, spaceBetween: 14 },
                        1400: { slidesPerView: 4, spaceBetween: 14 },
                        1600: { slidesPerView: 5, spaceBetween: 14 },
                    },
                    on: {
                        init: equalizeOverviewCardHeights,
                        resize: equalizeOverviewCardHeights,
                        breakpoint: equalizeOverviewCardHeights,
                        slideChangeTransitionEnd: equalizeOverviewCardHeights,
                    },
                });

                function equalizeOverviewCardHeights() {
                    var slides = el.querySelectorAll('.swiper-slide');
                    if (!slides.length) {
                        return;
                    }

                    var max = 0;
                    slides.forEach(function (slide) {
                        slide.style.height = 'auto';
                        var card = slide.querySelector('.hrms-ref-kpi-strip, .hrms-metric-card');
                        var h = (card || slide).offsetHeight;
                        if (h > max) {
                            max = h;
                        }
                    });

                    if (max < 1) {
                        return;
                    }

                    slides.forEach(function (slide) {
                        slide.style.height = max + 'px';
                    });
                }

                requestAnimationFrame(function () {
                    swiper.update();
                    equalizeOverviewCardHeights();
                });

                window.setTimeout(function () {
                    swiper.update();
                    equalizeOverviewCardHeights();
                }, 150);
            }

            function scheduleDashboardCardsSwiper() {
                initDashboardCardsSwiper();
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', scheduleDashboardCardsSwiper, { once: true });
            } else {
                scheduleDashboardCardsSwiper();
            }

            document.addEventListener('livewire:navigated', scheduleDashboardCardsSwiper);
            window.addEventListener('load', scheduleDashboardCardsSwiper, { once: true });
        })();
    </script>
@endpush
