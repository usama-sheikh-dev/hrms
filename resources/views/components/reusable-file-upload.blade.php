@props([
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'accept' => 'image/*,.pdf', // Default file types
    'maxSize' => '5MB', // Max file size
    'colSpan' => 'xl:col-span-12 col-span-12', // Default to full width
    'helpText' => null, // Custom help text
    'name' => null, // Optional name attribute (auto-generated if not provided)
    'hideLabel' => false,
    'compact' => false,
])

@php
    $name = $name ?? str_replace(['data.', '.'], ['', '_'], $wireModel);
    $fieldId = 'file_' . md5($wireModel . $name);
    
    // Get the current value from the parent component's data
    // This could be a string (path) or a TemporaryUploadedFile object
    $currentValue = data_get($this, $wireModel);
    $fileName = null;
    $displayFileName = null;
    $isTempFile = false;

    if ($currentValue instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
        $fileName = $currentValue->getClientOriginalName();
        $displayFileName = $fileName;
        $isTempFile = true;
    } elseif (is_string($currentValue) && !empty($currentValue)) {
        $fileName = basename($currentValue);
        // Remove timestamp prefix (format: YmdHis_originalname.ext)
        if (preg_match('/^\d{14}_(.+)$/', $fileName, $matches)) {
            $displayFileName = $matches[1];
        } else {
            $displayFileName = $fileName;
        }
    }
@endphp

<div @class([$colSpan, 'hrms-file-upload-field' => true, 'hrms-file-upload-field--compact' => $compact]) wire:key="container_{{ $fieldId }}">
    @if(! $hideLabel && ($label !== '' || $required))
        <label for="{{ $fieldId }}" class="ti-form-label">
            {{ $label }}
            @if($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif
    
    <div class="relative" x-data="{ uploading: false, progress: 0 }" 
         x-on:livewire-upload-start="uploading = true" 
         x-on:livewire-upload-finish="uploading = false" 
         x-on:livewire-upload-error="uploading = false" 
         x-on:livewire-upload-progress="progress = $event.detail.progress">
        
        <input 
            type="file" 
            id="{{ $fieldId }}"
            wire:model="{{ $wireModel }}"
            accept="{{ $accept }}"
            @class([
                'form-control block w-full border border-gray-200 !p-0 file:rounded-none file:border-0 file:mr-0 focus:shadow-sm dark:focus:shadow-white/10 rounded-sm text-sm focus:z-10 focus:outline-0 focus:border-gray-200 dark:focus:border-white/10 dark:border-white/10 dark:text-white/50',
                'file:h-full file:px-4 file:py-0' => $compact,
                'file:h-full file:px-4 file:py-3' => ! $compact,
                'is-invalid border-danger ring-2 ring-red-500' => $errors->has($errorKey ?? $wireModel),
            ])
            @if($required && !$fileName) required @endif
            x-data="{ isViewOnly: false }"
            x-init="
                isViewOnly = $el.closest('.view-only-mode') !== null;
                if (isViewOnly) { $el.disabled = true; $el.style.display = 'none'; $el.style.pointerEvents = 'none'; }
            "
        >

        {{-- Progress Bar --}}
        <div x-show="uploading" class="mt-2">
            <div class="progress progress-xs">
                <div class="progress-bar bg-primary" role="progressbar" :style="'width: ' + progress + '%'" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <span class="text-xs text-muted">Uploading... <span x-text="progress"></span>%</span>
        </div>

        {{-- Show current file if selected - More compact inline display --}}
        @if($displayFileName)
            <div class="mt-1 flex items-center gap-2 text-xs">
                <div class="flex items-center gap-1 text-muted">
                    @if(Str::endsWith(strtolower($displayFileName), ['.jpg', '.jpeg', '.png', '.gif', '.webp', '.bmp']))
                        <i class="ri-image-line text-primary"></i>
                    @elseif(Str::endsWith(strtolower($displayFileName), ['.pdf']))
                        <i class="ri-file-pdf-line text-danger"></i>
                    @else
                        <i class="ri-file-text-line text-info"></i>
                    @endif
                    <span class="font-medium">
                        {{ $isTempFile ? 'Selected:' : 'Current:' }}
                    </span>
                </div>
                <span class="text-defaulttextcolor dark:text-white font-medium truncate" 
                      style="max-width: 300px;" 
                      title="{{ $displayFileName }}">
                    {{ $displayFileName }}
                </span>
                @if($isTempFile)
                    <button type="button" 
                            wire:click="$set('{{ $wireModel }}', null)" 
                            class="text-gray-400 hover:text-danger ml-auto"
                            title="Remove file">
                        <i class="ri-close-circle-fill"></i>
                    </button>
                @endif
            </div>
        @endif
    </div>

    @error($errorKey ?? $wireModel)
        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
    @enderror
    @if($helpText)
        <div class="form-text">{{ $helpText }}</div>
    @endif
    
</div>

