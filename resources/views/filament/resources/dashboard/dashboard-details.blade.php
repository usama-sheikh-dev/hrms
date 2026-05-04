<div>
    @php
        $pageTitle = $this->getPageTitle();
        if ($type === 'district-wise') {
            $districtWiseData = $this->getDistrictWiseApplications;
        } else {
            $institutes = $this->getInstitutes;
            $chartData = $this->getChartData;
        }
    @endphp

    <!-- Start::app-content -->
    <div class="main-content app-content">
        <div class="container-fluid">

            <!-- Page Header -->
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
                        </ol>
                    </nav>
                    <h1 class="page-title font-medium text-lg mb-0">{{ $pageTitle }}</h1>
                </div>
                <div>
                    <a href="{{ route('filament.admin.pages.dashboard') }}" class="ti-btn ti-btn-secondary btn-wave">
                        <i class="ti ti-arrow-left me-1"></i> Back to Dashboard
                    </a>
                </div>
            </div>
            <!-- Page Header Close -->

            <!-- Start::row-1 - Table Section -->
            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header flex items-center justify-between">
                            <h5 class="box-title mb-0">{{ $pageTitle }}</h5>
                            <div class="relative w-1/2 max-w-[300px]">
                                <input 
                                    type="search" 
                                    wire:model.live.debounce.300ms="searchInstitute"
                                    class="form-control pr-12 w-full"
                                    placeholder="{{ $type === 'district-wise' ? 'Search by District, Province or Tehsil' : 'Search by Institute Name' }}"
                                    style="padding: 0.6rem 0.75rem !important;"
                                >
                            </div>
                        </div>
                        <div class="box-body space-y-2">
                            @if($type === 'district-wise')
                                {{-- Custom Table with Horizontal Scroll --}}
                                <div class="data-table-wrapper table-bordered">
                                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover data-table-component">
                                        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                            <tr>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">#</th>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">District</th>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Province</th>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Tehsil</th>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">New Registration</th>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Renewal</th>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($districtWiseData as $index => $item)
                                                <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                    <td class="text-start">{{ $index + 1 }}</td>
                                                    <td class="text-start">
                                                        <span class="font-semibold">{{ $item->district_name }}</span>
                                                    </td>
                                                    <td class="text-start">
                                                        <span class="text-textmuted dark:text-textmuted/50">{{ $item->province_name }}</span>
                                                    </td>
                                                    <td class="text-start">
                                                        <span class="text-textmuted dark:text-textmuted/50">{{ $item->tehsil_name }}</span>
                                                    </td>
                                                    <td class="text-start">
                                                        <span class="badge bg-primary/10 text-primary">{{ number_format($item->new_registration) }}</span>
                                                    </td>
                                                    <td class="text-start">
                                                        <span class="badge bg-success/10 text-success">{{ number_format($item->renewal) }}</span>
                                                    </td>
                                                    <td class="text-start">
                                                        <span class="font-semibold">{{ number_format($item->total) }}</span>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="7" class="text-center py-4">
                                                        <p class="text-muted">No data available.</p>
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                {{-- Custom Table with Horizontal Scroll --}}
                                <div class="data-table-wrapper table-bordered">
                                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover data-table-component">
                                        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                            <tr>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">#</th>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Institute Name</th>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Address</th>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Stream</th>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Owner Name</th>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Phone</th>
                                                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Mobile</th>
                                                @if(in_array($type, ['new-registration', 'renewal', 'ttc', 'tvet', 'total-deposit-slip']))
                                                    <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Application Type</th>
                                                    <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Amount Paid</th>
                                                    <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Date of Deposit</th>
                                                    @if($type == 'total-deposit-slip')
                                                        <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Bank Name</th>
                                                        <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Bank Branch</th>
                                                    @endif
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($institutes as $index => $institute)
                                                <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                    <td class="text-start">{{ $index + 1 }}</td>
                                                    <td class="text-start">{{ $institute->institute_name ?? 'N/A' }}</td>
                                                    <td class="text-start">{{ $institute->institute_stream ?? 'N/A' }}</td>
                                                    <td class="text-start">{{ $institute->owner_of_institute_name ?? 'N/A' }}</td>
                                                    <td class="text-start">{{ $institute->owner_of_institute_telephone ?? 'N/A' }}</td>
                                                    <td class="text-start">{{ $institute->owner_of_institute_mobile ?? 'N/A' }}</td>
                                                    @if(in_array($type, ['new-registration', 'renewal', 'ttc', 'tvet', 'total-deposit-slip']))
                                                        <td class="text-start">
                                                            @if(isset($institute->application_type))
                                                                @if($institute->application_type == 1)
                                                                    <span class="badge bg-primary/10 text-primary">New Registration</span>
                                                                @elseif($institute->application_type == 2)
                                                                    <span class="badge bg-success/10 text-success">Renewal</span>
                                                                @else
                                                                    <span class="badge bg-secondary/10 text-secondary">N/A</span>
                                                                @endif
                                                            @else
                                                                <span class="badge bg-secondary/10 text-secondary">N/A</span>
                                                            @endif
                                                        </td>
                                                        <td class="text-start">
                                                            @if(isset($institute->amount_paid))
                                                                {{ number_format($institute->amount_paid) }} PKR
                                                            @else
                                                                N/A
                                                            @endif
                                                        </td>
                                                        <td class="text-start">
                                                            @if(isset($institute->date_of_deposit))
                                                                {{ \Carbon\Carbon::parse($institute->date_of_deposit)->format('d-M-Y') }}
                                                            @else
                                                                N/A
                                                            @endif
                                                        </td>
                                                        @if($type == 'total-deposit-slip')
                                                            <td class="text-start">{{ $institute->bank_name ?? 'N/A' }}</td>
                                                            <td class="text-start">{{ $institute->bank_branch ?? 'N/A' }}</td>
                                                        @endif
                                                    @endif
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="{{ $type == 'total-deposit-slip' ? '12' : (in_array($type, ['new-registration', 'renewal', 'ttc', 'tvet']) ? '10' : '7') }}" class="text-center py-4">
                                                        <p class="text-muted">No institute applications found.</p>
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            <!-- End::row-2 -->

        </div>
    </div>
    <!-- End::app-content -->

</div>

