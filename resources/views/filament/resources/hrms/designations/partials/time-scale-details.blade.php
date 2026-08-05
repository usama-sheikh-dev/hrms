@if((bool) ($this->data['allowsTimeScale'] ?? false))
    <div class="w-full rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-3 md:px-4">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
            <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                <label class="ti-form-label mb-2 block">
                    {{ __('Time Scale BPS') }} <span class="text-danger">*</span>
                </label>
                <input
                    type="number"
                    min="1"
                    max="22"
                    wire:model="data.timeScaleBps"
                    class="form-control w-full @error('data.timeScaleBps') border-danger @enderror"
                    placeholder="{{ __('e.g. 17') }}"
                />
                @error('data.timeScaleBps')
                    <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                @enderror
            </div>

            <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                <label class="ti-form-label mb-2 block">
                    {{ __('Set Date of Time Scale') }} <span class="text-danger">*</span>
                </label>
                <input
                    type="text"
                    wire:model.live="data.timeScaleDate"
                    class="form-control w-full hrms-flatpickr-date-input @error('data.timeScaleDate') border-danger @enderror"
                    placeholder="dd-mm-yyyy"
                    autocomplete="off"
                    readonly
                    data-max-date=""
                />
                @error('data.timeScaleDate')
                    <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>
@endif
