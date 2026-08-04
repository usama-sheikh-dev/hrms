@props([
    'wireProperty' => '', // Livewire property name (e.g., 'logo_image_file')
    'wireModel' => null, // Livewire wire:model for normal (non-deferred) uploads (e.g., 'form.photo')
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for normal (wireModel) mode
    'accept' => '*', // File types to accept (e.g., 'image/*', '.pdf,.doc,.docx', etc.)
    'maxSize' => '5MB', // Max file size
    'colSpan' => 'col-span-12 lg:col-span-6',
    'helpText' => null,
    'name' => null, // Optional name attribute
    'showPreview' => false, // Show preview for images
    'existingFile' => null, // Existing file path to show preview
    'validationType' => null, // Validation type for error key (e.g., 'logo_image', 'pdf_document')
])

@php
    $isWireModelMode = filled($wireModel);

    if (!$isWireModelMode) {
        $name = $name ?? str_replace(['.', '_'], ['', '_'], $wireProperty);
        $fieldId = 'deferred_file_' . md5($wireProperty . $name . ($label ?? ''));
        $maxSizeBytes = 5 * 1024 * 1024; // Default 5MB
        if (preg_match('/(\d+)\s*MB/i', $maxSize, $matches)) {
            $maxSizeBytes = (int)$matches[1] * 1024 * 1024;
        } elseif (preg_match('/(\d+)\s*KB/i', $maxSize, $matches)) {
            $maxSizeBytes = (int)$matches[1] * 1024;
        }
        // Get validation field name (for error display)
        $validationFieldName = $validationType ?? str_replace('_file', '', $wireProperty);
        // Get existing file name for JavaScript (avoid Blade directives in JS)
        $existingFileNameJs = $existingFile ? basename($existingFile) : '';
    } else {
        $fieldId = null;
        $validationFieldName = null;
        $existingFileNameJs = '';
    }
@endphp

@if($isWireModelMode)
    <x-form.reusable-file-upload
        :renderWrapper="true"
        :deferred="false"
        :label="$label"
        :colSpan="$colSpan"
        :existingFile="$existingFile"
        wireModel="{{ $wireModel }}"
        :accept="$accept"
        :maxSize="$maxSize"
        :required="$required"
        :errorKey="$errorKey ?? $wireModel"
        :helpText="$helpText"
    />
@else
    <x-form.field
        :label="$label"
        :required="$required"
        :colSpan="$colSpan"
    >
        <x-form.reusable-file-upload
            wireProperty="{{ $wireProperty }}"
            :deferred="true"
            :name="$name"
            :accept="$accept"
            :maxSize="$maxSize"
            :required="$required"
            :validationType="$validationFieldName"
            :existingFile="$existingFile"
            :customFieldId="$fieldId"
            :helpText="$helpText"
        />
    
        <script>
        // Register field immediately - Blade components render inline
        (function() {
            // Initialize deferredFileFields if it doesn't exist
            if (typeof window.deferredFileFields === 'undefined') {
                window.deferredFileFields = {};
                console.log('🆕 Initialized window.deferredFileFields');
            }
            
            // Store the field ID and wire property for use in form submission
            // ALL file pickers are registered in deferredFileFields (required or not)
            window.deferredFileFields['{{ $fieldId }}'] = '{{ $wireProperty }}';
            console.log('✅ Registered file field:', '{{ $fieldId }}', '->', '{{ $wireProperty }}');
            
            // Initialize deferredFileValidationFields if it doesn't exist
            if (typeof window.deferredFileValidationFields === 'undefined') {
                window.deferredFileValidationFields = {};
            }
            
            // Register file field for validation if required
            @if($required)
                // Register this field for validation
                window.deferredFileValidationFields['{{ $fieldId }}'] = {
                    fieldName: '{{ $validationFieldName }}',
                    required: true
                };
                console.log('✅ Registered REQUIRED file field:', '{{ $fieldId }}', 'fieldName:', '{{ $validationFieldName }}');
            @else
                // Even if not required, register it (but mark as not required)
                window.deferredFileValidationFields['{{ $fieldId }}'] = {
                    fieldName: '{{ $validationFieldName }}',
                    required: false
                };
                console.log('✅ Registered optional file field:', '{{ $fieldId }}', 'fieldName:', '{{ $validationFieldName }}');
            @endif
            
            // Log all registered fields
            console.log('📋 Total deferredFileFields registered:', Object.keys(window.deferredFileFields).length);
            console.log('📋 deferredFileFields:', window.deferredFileFields);
            
            // Re-register on Livewire updates to ensure persistence
            if (typeof Livewire !== 'undefined') {
                Livewire.hook('morph.updated', () => {
                    // Re-register after Livewire morphs
                    if (typeof window.deferredFileFields === 'undefined') {
                        window.deferredFileFields = {};
                    }
                    window.deferredFileFields['{{ $fieldId }}'] = '{{ $wireProperty }}';
                    console.log('🔄 Re-registered after Livewire morph:', '{{ $fieldId }}', '->', '{{ $wireProperty }}');
                });
            }
        })();
        
        // Completely isolate this file input from Livewire
        (function() {
            function isolateFileInput() {
                const fileInput = document.getElementById('{{ $fieldId }}');
                if (!fileInput) {
                    setTimeout(isolateFileInput, 100);
                    return;
                }

                const getFileUi = (id) => {
                    return {
                        fileNameDisplay: document.getElementById(id + '_filename'),
                        fileNameText: document.getElementById(id + '_filename_text'),
                        noFileDisplay: document.getElementById(id + '_no_file'),
                    };
                };

                const setFileUiName = (id, name) => {
                    const { fileNameDisplay, fileNameText, noFileDisplay } = getFileUi(id);
                    const textEl = fileNameText || fileNameDisplay;
                    if (!fileNameDisplay || !textEl) return;

                    const trimmed = (name || '').trim();
                    if (trimmed) {
                        textEl.textContent = trimmed;
                        textEl.setAttribute('title', trimmed);
                        fileNameDisplay.style.display = 'inline-flex';
                        if (noFileDisplay) {
                            noFileDisplay.style.display = 'none';
                        }
                    } else {
                        textEl.textContent = '';
                        fileNameDisplay.style.display = 'none';
                        if (noFileDisplay) {
                            noFileDisplay.style.display = 'inline-flex';
                        }
                    }
                };
                
                // Add native event listener to trigger auto-click when file is selected
                fileInput.addEventListener('change', function(e) {
                    console.log('🔴 Native change event fired for field: {{ $fieldId }}');
                    console.log('🔴 Files:', e.target.files.length);
                    
                    if (e.target.files && e.target.files.length > 0) {
                        const file = e.target.files[0];
                        console.log('📁 File selected:', file.name, 'Size:', ((file.size / 1024).toFixed(2) + ' KB'));
                        
                        // Update file name display - show timestamped preview name
                        const fileNameDisplay = document.getElementById('{{ $fieldId }}_filename');
                        if (fileNameDisplay) {
                            // Generate timestamped preview name (YYYYMMDD_HHMMSS_originalname)
                            const now = new Date();
                            const year = now.getFullYear();
                            const month = String(now.getMonth() + 1).padStart(2, '0');
                            const day = String(now.getDate()).padStart(2, '0');
                            const hours = String(now.getHours()).padStart(2, '0');
                            const minutes = String(now.getMinutes()).padStart(2, '0');
                            const seconds = String(now.getSeconds()).padStart(2, '0');
                            const timestamp = `${year}${month}${day}_${hours}${minutes}${seconds}`;
                            const fileExtension = file.name.split('.').pop();
                            const fileNameWithoutExt = file.name.substring(0, file.name.lastIndexOf('.')) || file.name;
                            const timestampedName = `${timestamp}_${fileNameWithoutExt}.${fileExtension}`;
                            setFileUiName('{{ $fieldId }}', timestampedName);
                            console.log('📝 File name display updated to:', timestampedName);
                        }
                        
                        // Find form element first (outside conditional)
                        const form = fileInput.closest('form');
                        const formElement = fileInput.closest('form[x-data]');
                        
                        // Clear validation error using Alpine.js
                        const isRequired = {{ $required ? 'true' : 'false' }};
                        if (isRequired && formElement) {
                            const formAlpine = Alpine.$data(formElement);
                            if (formAlpine && formAlpine.errors) {
                                formAlpine.errors['{{ $validationFieldName }}'] = '';
                                console.log('✅ Validation error cleared for: {{ $validationFieldName }}');
                            }
                            // Also dispatch event to clear error
                            document.dispatchEvent(new CustomEvent('file-validation', {
                                detail: { fieldName: '{{ $validationFieldName }}', error: '' }
                            }));
                        }
                        
                        // DO NOT auto-click button - wait for user to click Update/Create manually
                        // File is stored locally and will be uploaded only when Update/Create is clicked
                    } else {
                        // Restore existing file name if no new file selected
                        const existingFileName = '{{ $existingFileNameJs }}';
                        setFileUiName('{{ $fieldId }}', existingFileName || '');
                    }
                }, true);
                
                // Remove any Livewire attributes that might have been added
                fileInput.removeAttribute('wire:model');
                fileInput.removeAttribute('wire:model.defer');
                fileInput.removeAttribute('wire:model.lazy');
                fileInput.setAttribute('data-livewire-ignore', 'true');
                
                // Add a capture-phase listener to stop ALL events before they reach Livewire
                // This must run FIRST (capture phase) to prevent Livewire from seeing the event
                fileInput.addEventListener('change', function(e) {
                    e.stopImmediatePropagation();
                    e.stopPropagation();
                    e.preventDefault();
                    return false;
                }, true); // Capture phase - runs before any other listeners (including Livewire)
                
                // Also prevent input events
                fileInput.addEventListener('input', function(e) {
                    e.stopImmediatePropagation();
                    e.stopPropagation();
                    e.preventDefault();
                    return false;
                }, true);
                
                // Prevent Livewire from attaching to this input
                fileInput.setAttribute('wire:ignore', 'true');
                fileInput.setAttribute('wire:ignore.self', 'true');
                
                // Remove any wire:model attributes that Livewire might add
                const observer = new MutationObserver(function(mutations) {
                    mutations.forEach(function(mutation) {
                        if (mutation.type === 'attributes') {
                            const target = mutation.target;
                            if (target.hasAttribute('wire:model') || 
                                target.hasAttribute('wire:model.defer') || 
                                target.hasAttribute('wire:model.lazy')) {
                                target.removeAttribute('wire:model');
                                target.removeAttribute('wire:model.defer');
                                target.removeAttribute('wire:model.lazy');
                                target.setAttribute('wire:ignore', 'true');
                                target.setAttribute('wire:ignore.self', 'true');
                            }
                        }
                    });
                });
                
                observer.observe(fileInput, {
                    attributes: true,
                    attributeFilter: ['wire:model', 'wire:model.defer', 'wire:model.lazy']
                });
            }
            
            // Run immediately if DOM is ready, otherwise wait
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', isolateFileInput);
            } else {
                isolateFileInput();
            }
            
            // Re-isolate after Livewire initializes (in case it adds listeners)
            if (typeof Livewire !== 'undefined') {
                Livewire.hook('morph.updated', () => {
                    setTimeout(() => {
                        isolateFileInput();
                        // Clear file input value to allow selecting the same file again
                        const fileInput = document.getElementById('{{ $fieldId }}');
                        if (fileInput) {
                            fileInput.value = '';
                        }
                        // Update file name display - read from the updated DOM (Blade will have updated it)
                        const { fileNameDisplay, fileNameText, noFileDisplay } = getFileUi('{{ $fieldId }}');
                        const textEl = fileNameText || fileNameDisplay;
                        if (fileNameDisplay && textEl) {
                            // The span content is already updated by Livewire morphing
                            // Just ensure visibility matches the content
                            if (textEl.textContent.trim()) {
                                fileNameDisplay.style.display = 'inline-flex';
                                if (noFileDisplay) {
                                    noFileDisplay.style.display = 'none';
                                }
                            } else {
                                fileNameDisplay.style.display = 'none';
                                if (noFileDisplay) {
                                    noFileDisplay.style.display = 'inline-flex';
                                }
                            }
                        }
                    }, 50);
                });
            }
            
            // Also listen for Livewire events
            document.addEventListener('livewire:init', isolateFileInput);
            document.addEventListener('livewire:load', isolateFileInput);
            
            // Restore file name display on page load/after Livewire updates
            (function restoreFileName() {
                const fileNameDisplay = document.getElementById('{{ $fieldId }}_filename');
                const fileNameText = document.getElementById('{{ $fieldId }}_filename_text');
                const noFileDisplay = document.getElementById('{{ $fieldId }}_no_file');
                const existingFileName = '{{ $existingFileNameJs }}';
                
                const textEl = fileNameText || fileNameDisplay;
                if (fileNameDisplay && textEl) {
                    if (existingFileName) {
                        if (!textEl.textContent.trim()) {
                            textEl.textContent = existingFileName;
                            textEl.setAttribute('title', existingFileName);
                            fileNameDisplay.style.display = 'inline-flex';
                            if (noFileDisplay) {
                                noFileDisplay.style.display = 'none';
                            }
                        }
                    } else {
                        // No existing file - show "No file chosen"
                        if (!textEl.textContent.trim()) {
                            fileNameDisplay.style.display = 'none';
                            if (noFileDisplay) {
                                noFileDisplay.style.display = 'inline-flex';
                            }
                        }
                    }
                }
                
                // Retry if element not found yet
                if (!fileNameDisplay) {
                    setTimeout(restoreFileName, 100);
                }
            })();
        })();
        
        // Global function to handle deferred file change (extracted from Alpine expression to avoid Blade directive issues)
        window.handleDeferredFileChange = function(event, fieldId, maxSizeBytes, maxSize, existingFileNameJs, validationFieldName, required) {
            const getFileUi = (id) => {
                return {
                    fileNameDisplay: document.getElementById(id + '_filename'),
                    fileNameText: document.getElementById(id + '_filename_text'),
                    noFileDisplay: document.getElementById(id + '_no_file'),
                };
            };
            const setFileUiName = (id, name) => {
                const { fileNameDisplay, fileNameText, noFileDisplay } = getFileUi(id);
                const textEl = fileNameText || fileNameDisplay;
                if (!fileNameDisplay || !textEl) return;

                const trimmed = (name || '').trim();
                if (trimmed) {
                    textEl.textContent = trimmed;
                    textEl.setAttribute('title', trimmed);
                    fileNameDisplay.style.display = 'inline-flex';
                    if (noFileDisplay) {
                        noFileDisplay.style.display = 'none';
                    }
                } else {
                    textEl.textContent = '';
                    fileNameDisplay.style.display = 'none';
                    if (noFileDisplay) {
                        noFileDisplay.style.display = 'inline-flex';
                    }
                }
            };

            console.log('🔵 Alpine.js change handler triggered for:', fieldId);
            // Prevent any Livewire interaction - stop all event propagation
            event.stopImmediatePropagation();
            event.stopPropagation();
            
            const file = event.target.files[0];
            console.log('🔵 File object:', file ? file.name : 'No file');
            if (file) {
                console.log('📁 File picker dismissed - File selected:', file.name, 'Size:', ((file.size / 1024).toFixed(2) + ' KB'));
                
                // Validate file size
                if (file.size > maxSizeBytes) {
                    alert('File size exceeds ' + maxSize + '. Please choose a smaller file.');
                    event.target.value = '';
                    setFileUiName(fieldId, existingFileNameJs || '');
                    return;
                }
                
                // Update file name display - show timestamped preview name
                const fileNameDisplay = document.getElementById(fieldId + '_filename');
                
                if (fileNameDisplay) {
                    // Generate timestamped preview name (YYYYMMDD_HHMMSS_originalname)
                    const now = new Date();
                    const year = now.getFullYear();
                    const month = String(now.getMonth() + 1).padStart(2, '0');
                    const day = String(now.getDate()).padStart(2, '0');
                    const hours = String(now.getHours()).padStart(2, '0');
                    const minutes = String(now.getMinutes()).padStart(2, '0');
                    const seconds = String(now.getSeconds()).padStart(2, '0');
                    const timestamp = year + month + day + '_' + hours + minutes + seconds;
                    const fileExtension = file.name.split('.').pop();
                    const fileNameWithoutExt = file.name.substring(0, file.name.lastIndexOf('.')) || file.name;
                    const timestampedName = timestamp + '_' + fileNameWithoutExt + '.' + fileExtension;
                    setFileUiName(fieldId, timestampedName);
                    console.log('📝 File name display updated to:', timestampedName);
                }
                
                // Clear validation error when file is selected using Alpine.js (no Livewire)
                if (required) {
                    const formElement = event.target.closest('form[x-data]');
                    if (formElement) {
                        const formAlpine = Alpine.$data(formElement);
                        if (formAlpine && formAlpine.errors) {
                            formAlpine.errors[validationFieldName] = '';
                            console.log('✅ Validation error cleared for:', validationFieldName);
                        }
                    }
                    // Also dispatch event to clear error
                    document.dispatchEvent(new CustomEvent('file-validation', {
                        detail: { fieldName: validationFieldName, error: '' }
                    }));
                }
                
                // DO NOT auto-click button - wait for user to click Update/Create manually
                // File is stored locally and will be uploaded only when Update/Create is clicked
            } else {
                // Restore existing file name if no new file selected
                setFileUiName(fieldId, existingFileNameJs || '');
            }
        };
        </script>
    
    {{-- Error display for validation - inside x-form.field so it can access form's errors object --}}
    @if($required)
        <template x-if="errors['{{ $validationFieldName }}'] && errors['{{ $validationFieldName }}'] !== ''">
            <span class="text-danger text-xs mt-1 block" x-text="errors['{{ $validationFieldName }}']"></span>
        </template>
    @endif
    </x-form.field>
@endif
