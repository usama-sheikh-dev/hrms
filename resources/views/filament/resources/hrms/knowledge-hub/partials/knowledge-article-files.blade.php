@php
    $existingFiles = collect();
    if (
        isset($this->record)
        && $this->record instanceof \App\Models\HrmsKnowledgeArticle
        && $this->record->exists
    ) {
        $existingFiles = $this->record->relationLoaded('files')
            ? $this->record->files->reject(
                fn ($file) => in_array((int) $file->id, $this->removedKnowledgeFileIds ?? [], true),
            )
            : $this->record->files()
                ->whereNotIn('id', $this->removedKnowledgeFileIds ?? [])
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get();
    }

    $hasPending = count($this->knowledgeFileNames ?? []) > 0;
    $hasExisting = $existingFiles->isNotEmpty();
    $showTable = $hasPending || $hasExisting;
@endphp

<div class="hrms-knowledge-files-field w-full xl:col-span-12 lg:col-span-12 md:col-span-12 sm:col-span-12 col-span-12">
    <div class="mb-3">
        <p class="ti-form-label mb-0">{{ __('Attachments') }}</p>
    </div>

    @if($showTable)
        <div class="rounded-lg border border-slate-200 overflow-hidden bg-white shadow-sm mb-3">
            <div class="overflow-x-auto">
                <table class="ti-custom-table mb-0 w-full min-w-[560px]">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-2.5 text-start text-sm font-semibold text-slate-700 w-[38%]">
                                {{ __('File name') }} <span class="text-danger">*</span>
                            </th>
                            <th class="px-4 py-2.5 text-start text-sm font-semibold text-slate-700">
                                {{ __('Document') }} <span class="text-danger">*</span>
                            </th>
                            <th class="px-4 py-2.5 text-end text-sm font-semibold text-slate-700 w-14">
                                <span class="sr-only">{{ __('Remove') }}</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($existingFiles as $file)
                            <tr wire:key="existing-kh-file-{{ $file->id }}" class="border-t border-slate-100">
                                <td class="px-4 py-3 align-top">
                                    <input
                                        type="text"
                                        class="form-control w-full bg-slate-50"
                                        value="{{ $file->fileName }}"
                                        readonly
                                    />
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="flex flex-wrap items-center gap-2 text-sm">
                                        <span class="inline-flex items-center gap-1 text-slate-700 truncate max-w-[14rem]" title="{{ $file->fileName }}">
                                            <i class="ri-file-pdf-2-line text-danger"></i>
                                            {{ $file->fileName }}
                                        </span>
                                        @if(filled($file->filePath))
                                            <a
                                                href="{{ route('file.view', ['path' => $file->filePath]) }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="ti-btn ti-btn-xs ti-btn-light"
                                            >
                                                {{ __('View') }}
                                            </a>
                                            <a
                                                href="{{ route('file.download', ['path' => $file->filePath]) }}"
                                                class="ti-btn ti-btn-xs ti-btn-outline-primary"
                                            >
                                                {{ __('Download') }}
                                            </a>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top text-end">
                                    <button
                                        type="button"
                                        class="ti-btn ti-btn-sm ti-btn-light text-danger"
                                        wire:click="removeExistingKnowledgeFile({{ (int) $file->id }})"
                                        title="{{ __('Remove') }}"
                                    >
                                        <i class="ri-close-line"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach

                        @foreach($this->knowledgeFileNames as $key => $name)
                            <tr wire:key="pending-kh-file-{{ $key }}" class="border-t border-slate-100">
                                <td class="px-4 py-3 align-top">
                                    <input
                                        type="text"
                                        class="form-control w-full"
                                        wire:model.defer="knowledgeFileNames.{{ $key }}"
                                        placeholder="{{ __('File name') }}"
                                        maxlength="255"
                                    />
                                    @error('knowledgeFileNames.'.$key)
                                        <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                                    @enderror
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <x-reusable-file-upload
                                        wireModel="knowledgeFileUploads.{{ $key }}"
                                        :hideLabel="true"
                                        :compact="true"
                                        accept=".pdf,application/pdf"
                                        maxSize="5MB"
                                        colSpan=""
                                    />
                                    @error('knowledgeFileUploads.'.$key)
                                        <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                                    @enderror
                                </td>
                                <td class="px-4 py-3 align-top text-end">
                                    <button
                                        type="button"
                                        class="ti-btn ti-btn-sm ti-btn-light text-danger"
                                        wire:click="removeKnowledgeFile({{ json_encode($key) }})"
                                        title="{{ __('Remove') }}"
                                    >
                                        <i class="ri-close-line"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <button
        type="button"
        class="ti-btn ti-btn-outline-primary btn-wave inline-flex items-center"
        wire:click="addKnowledgeFile"
        wire:loading.attr="disabled"
        wire:target="addKnowledgeFile"
    >
        <i class="ri-add-line me-1" wire:loading.remove wire:target="addKnowledgeFile"></i>
        <i class="ri-loader-4-line animate-spin me-1" wire:loading wire:target="addKnowledgeFile"></i>
        {{ __('Add documents') }}
    </button>
</div>
