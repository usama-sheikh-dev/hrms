<div>
    <div class="main-content app-content">
        <div class="container-fluid">

            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-3">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Reusable components</li>
                        </ol>
                    </nav>
                    <h1 class="text-xl font-semibold mt-2 mb-0">Blade components</h1>
                    <p class="text-muted mb-0 mt-1 small">
                        Pick a component to render a <strong>sample</strong> in the preview area. Modals and role-specific UIs may appear empty or need JavaScript to open in real screens.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-4">
                <div class="col-span-12 lg:col-span-5 xl:col-span-4">
                    <div class="box custom-box mb-0">
                        <div class="box-header">
                            <div class="box-title">Component</div>
                        </div>
                        <div class="box-body">
                            <label for="component-catalog-select" class="ti-form-label">Choose component</label>
                            <select
                                id="component-catalog-select"
                                wire:model.live="selected"
                                class="ti-form-select w-full"
                            >
                                @foreach ($components as $row)
                                    <option value="{{ $row['dot'] }}">{{ $row['label'] }}</option>
                                @endforeach
                            </select>
                            @if ($this->selectedPath)
                                <p class="small text-muted mt-3 mb-0">
                                    <span class="text-textmuted">File:</span>
                                    <code class="small">{{ $this->selectedPath }}</code>
                                </p>
                            @endif
                            @if ($this->selectedUsage)
                                <p class="small text-muted mt-2 mb-0">
                                    <span class="text-textmuted">Typical usage:</span>
                                    <code class="user-select-all small d-block mt-1">{{ $this->selectedUsage }}</code>
                                </p>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-span-12 lg:col-span-7 xl:col-span-8">
                    <div class="box custom-box mb-0">
                        <div class="box-header flex items-center justify-between gap-2 flex-wrap">
                            <div class="box-title mb-0">Live preview</div>
                            @if ($selected)
                                <span class="badge bg-primary/10 text-primary text-xs font-normal">Sample props</span>
                            @endif
                        </div>
                        <div class="box-body">
                            <div
                                wire:key="component-preview-{{ $selected }}"
                                class="component-catalog-preview-area rounded-lg border border-defaultborder bg-white dark:bg-bodybg p-4 min-h-[14rem]"
                            >
                                {!! $this->previewHtml !!}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="box custom-box mt-4">
                <div class="box-header">
                    <div class="box-title">Full list ({{ count($components) }})</div>
                </div>
                <div class="box-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Component</th>
                                    <th scope="col">Usage</th>
                                    <th scope="col">Path</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($components as $row)
                                    <tr class="{{ $selected === ($row['dot'] ?? '') ? 'table-active' : '' }}">
                                        <td>{{ $row['label'] }}</td>
                                        <td><code class="user-select-all small">{{ $row['usage'] }}</code></td>
                                        <td class="text-muted small">{{ $row['path'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
