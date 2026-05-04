<div>
    <!-- Start::app-content -->
    <div class="main-content app-content">
        <div class="container-fluid">

            <!-- Page Header -->
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ \App\Filament\Resources\UserManagement\UserManagementResource::getUrl('index') }}">User Management</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Create User</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex gap-2">
                    <a href="{{ \App\Filament\Resources\UserManagement\UserManagementResource::getUrl('index') }}" 
                       class="ti-btn bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 btn-wave">
                        <i class="ri-arrow-left-line me-1"></i>Back to User Management
                    </a>
                </div>
            </div>
            <!-- Page Header Close -->

            <!-- Start:: row-1 -->
            <div class="grid grid-cols-12 gap-x-6">
                {{-- Server validation errors (e.g. "Name required", "email already taken") --}}
                @php
                    $createErrors = method_exists($this, 'getErrorBag') ? $this->getErrorBag()->all() : [];
                @endphp
                @if(!empty($createErrors))
                    <div class="col-span-12 mb-4 rounded-lg border border-danger/20 bg-danger/5 px-4 py-3 text-danger" role="alert">
                        <p class="font-semibold">Please fix the following errors:</p>
                        <ul class="mt-2 list-inside list-disc text-sm">
                            @foreach($createErrors as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form 
                    id="user-management-form"
                    wire:submit.prevent="create"
                    class="col-span-12 space-y-3"
                    autocomplete="off"
                    x-data="userManagementForm(@js(true), @js($this->data ?? []), @js($this->selectedRole ?? 'convener'))"
                    @submit.prevent="handleSubmit($event)"
                >
                    {{-- Prevent aggressive browser autofill (Chrome/Edge) --}}
                    <input type="text" name="__autofill_username" autocomplete="username" class="hidden" tabindex="-1" aria-hidden="true">
                    <input type="password" name="__autofill_password" autocomplete="new-password" class="hidden" tabindex="-1" aria-hidden="true">
                    @include('filament.resources.user-management._user-form-fields', ['isCreate' => true])
                </form>
            </div>
            <!-- End:: row-1 -->

        </div>
    </div>
    <!-- End::app-content -->
</div>

@push('scripts')
<script>
    const userManagementIndexUrl = @js(\App\Filament\Resources\UserManagement\UserManagementResource::getUrl('index'));

    // Reset Create button when Livewire request finishes (success or validation error) so user can click again.
    // "respond" runs on every response (200 and 422), so the button resets after first and subsequent submits.
    document.addEventListener('livewire:init', function() {
        Livewire.hook('commit', ({ component, respond }) => {
            if (component.el.querySelector('#user-management-form')) {
                respond(() => {
                    requestAnimationFrame(() => {
                        var root = component.el;
                        if (root && root.querySelector('#user-management-form')) {
                            root.dispatchEvent(new CustomEvent('user-create-request-finished', { bubbles: true }));
                        }
                    });
                });
            }
        });
    });

    // Alpine.js validation component for User Management form
    window.userManagementForm = function(isCreate = true, initialData = {}, initialRole = 'convener') {
        // Initialize data object from backend
        const initial = {
            name: initialData.name || '',
            username: initialData.username || '',
            email: initialData.email || '',
            password: initialData.password || '',
            role: initialData.role || initialRole,
            mobile: initialData.mobile || '',
            wing_id: initialData.wing_id || null,
            designation_id: initialData.designation_id || null,
            assessor_mobile: initialData.assessor_mobile || '',
            cnic: initialData.cnic || '',
            permanent_address: initialData.permanent_address || '',
            bank_name: initialData.bank_name || '',
            account_no: initialData.account_no || '',
            account_title: initialData.account_title || '',
            qualification: initialData.qualification || '',
            date_of_birth: initialData.date_of_birth || '',
        };

        return {
            isCreate: isCreate,
            data: JSON.parse(JSON.stringify(initial)),
            selectedRole: initialRole,
            errors: {},
            serverErrors: {},
            touchedFields: new Set(),
            _validationTimeout: null,
            isSubmitting: false,

            // Debounced validation (300ms delay)
            validateAllDebounced() {
                if (this._validationTimeout) {
                    clearTimeout(this._validationTimeout);
                }
                this._validationTimeout = setTimeout(() => {
                    this.validateAll(false);
                }, 300);
            },

            // Mark field as touched
            markTouched(fieldName) {
                this.touchedFields.add(fieldName);
                this.showServerErrorBanner = false;
                // Clear error if field is being edited
                if (this.errors[fieldName]) {
                    delete this.errors[fieldName];
                }
            },

            // Validation functions
            validateName(value) {
                if (!value || value.trim() === '') {
                    return 'Full Name is required.';
                }
                if (value.length > 30) {
                    return 'Full Name must not exceed 30 characters.';
                }
                return null;
            },

            validateUsername(value) {
                if (!value || value.trim() === '') {
                    return 'Username is required.';
                }
                if (value.length > 30) {
                    return 'Username must not exceed 30 characters.';
                }
                // Username uniqueness is checked server-side via Livewire
                return null;
            },

            validateEmail(value) {
                if (!value || value.trim() === '') {
                    return 'Email is required.';
                }
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(value)) {
                    return 'Please enter a valid email address.';
                }
                // Email uniqueness is checked server-side via Livewire
                return null;
            },

            validatePassword(value) {
                if (this.isCreate) {
                    if (!value || value.trim() === '') {
                        return 'Password is required.';
                    }
                    if (value.length < 8) {
                        return 'Password must be at least 8 characters.';
                    }
                } else {
                    // For edit, password is optional
                    if (value && value.length < 8) {
                        return 'Password must be at least 8 characters.';
                    }
                }
                return null;
            },

            validateRole(value) {
                if (!value || value === '') {
                    return 'Role is required.';
                }
                if (!['convener', 'assessor', 'committee'].includes(value)) {
                    return 'Please select a valid role.';
                }
                return null;
            },

            validateMobile(value) {
                if (!value || value.trim() === '') {
                    return 'Mobile is required.';
                }
                const cleaned = value.replace(/[\s\-]/g, '');
                if (cleaned.startsWith('+92')) {
                    if (cleaned.length !== 13 || !/^\+92[0-9]{10}$/.test(cleaned)) {
                        return 'Invalid format. Use +92XXXXXXXXXX (13 characters).';
                    }
                } else if (cleaned.startsWith('03')) {
                    if (cleaned.length !== 11 || !/^03[0-9]{9}$/.test(cleaned)) {
                        return 'Invalid format. Use 03XXXXXXXXX (11 characters).';
                    }
                } else {
                    return 'Mobile must start with +92 or 03.';
                }
                return null;
            },

            validateCnic(value) {
                if (!value || value.trim() === '') {
                    return 'CNIC is required.';
                }
                const digits = value.replace(/[^0-9]/g, '');
                if (digits.length !== 13) {
                    return 'CNIC must be 13 digits (format: XXXXX-XXXXXXX-X).';
                }
                // CNIC uniqueness is checked server-side via Livewire
                return null;
            },

            validateBankName(value) {
                if (!value || value.trim() === '') {
                    return 'Bank Name is required.';
                }
                if (/[0-9]/.test(value)) {
                    return 'Bank name cannot contain numbers.';
                }
                return null;
            },

            validateAccountNo(value) {
                if (!value || value.trim() === '') {
                    return 'Account Number is required.';
                }
                if (!/^[0-9]+$/.test(value)) {
                    return 'Account number can only contain numbers.';
                }
                return null;
            },

            validateAccountTitle(value) {
                if (!value || value.trim() === '') {
                    return 'Account Title is required.';
                }
                if (/[0-9]/.test(value)) {
                    return 'Account title cannot contain numbers.';
                }
                return null;
            },

            // Validate all fields
            validateAll(markAllTouched = false) {
                const nextErrors = {};
                const role = this.selectedRole || this.data.role || '';

                if (markAllTouched) {
                    // Mark all fields as touched on submit
                    ['name', 'username', 'email', 'password', 'role', 'mobile', 'wing_id', 'designation_id', 
                     'assessor_mobile', 'cnic', 'permanent_address', 'bank_name', 'account_no', 
                     'account_title', 'qualification', 'date_of_birth'].forEach(f => this.touchedFields.add(f));
                }

                // Basic Information
                const nameError = this.validateName(this.data.name);
                if (nameError) nextErrors['name'] = nameError;

                const usernameError = this.validateUsername(this.data.username);
                if (usernameError) nextErrors['username'] = usernameError;

                const emailError = this.validateEmail(this.data.email);
                if (emailError) nextErrors['email'] = emailError;

                const passwordError = this.validatePassword(this.data.password);
                if (passwordError) nextErrors['password'] = passwordError;

                const roleError = this.validateRole(role);
                if (roleError) nextErrors['role'] = roleError;

                // Role-specific validations
                if (role === 'convener') {
                    const mobileError = this.validateMobile(this.data.mobile);
                    if (mobileError) nextErrors['mobile'] = mobileError;

                    if (!this.data.wing_id) {
                        nextErrors['wing_id'] = 'Wing/Section is required.';
                    }

                    if (!this.data.designation_id) {
                        nextErrors['designation_id'] = 'Designation is required.';
                    }
                } else if (role === 'assessor') {
                    const assessorMobileError = this.validateMobile(this.data.assessor_mobile);
                    if (assessorMobileError) nextErrors['assessor_mobile'] = assessorMobileError;

                    const cnicError = this.validateCnic(this.data.cnic);
                    if (cnicError) nextErrors['cnic'] = cnicError;

                    if (!this.data.permanent_address || this.data.permanent_address.trim() === '') {
                        nextErrors['permanent_address'] = 'Permanent Address is required.';
                    }

                    const bankNameError = this.validateBankName(this.data.bank_name);
                    if (bankNameError) nextErrors['bank_name'] = bankNameError;

                    const accountNoError = this.validateAccountNo(this.data.account_no);
                    if (accountNoError) nextErrors['account_no'] = accountNoError;

                    const accountTitleError = this.validateAccountTitle(this.data.account_title);
                    if (accountTitleError) nextErrors['account_title'] = accountTitleError;

                    if (!this.data.qualification || this.data.qualification.trim() === '') {
                        nextErrors['qualification'] = 'Qualification is required.';
                    }

                    if (!this.data.date_of_birth || this.data.date_of_birth.trim() === '') {
                        nextErrors['date_of_birth'] = 'Date of Birth is required.';
                    }
                }

                // Merge server errors (keep server authoritative)
                const merged = { ...nextErrors, ...this.serverErrors };

                // Filter errors by touched fields (unless markAllTouched)
                const filtered = {};
                for (const [key, msg] of Object.entries(merged)) {
                    if (markAllTouched || this.touchedFields.has(key)) {
                        filtered[key] = msg;
                    }
                }

                this.errors = filtered;
                return Object.keys(merged).length === 0;
            },

            // Sync Alpine data to Livewire before submission
            syncToLivewire() {
                if (!this.$wire) return;
                
                // Update Livewire data object
                this.$wire.set('data.name', this.data.name, false);
                this.$wire.set('data.username', this.data.username, false);
                this.$wire.set('data.email', this.data.email, false);
                this.$wire.set('data.password', this.data.password, false);
                this.$wire.set('data.role', this.selectedRole || this.data.role, false);
                this.$wire.set('selectedRole', this.selectedRole, false);
                
                if (this.selectedRole === 'convener') {
                    this.$wire.set('data.mobile', this.data.mobile, false);
                    this.$wire.set('data.wing_id', this.data.wing_id, false);
                    this.$wire.set('data.designation_id', this.data.designation_id, false);
                } else if (this.selectedRole === 'assessor') {
                    this.$wire.set('data.assessor_mobile', this.data.assessor_mobile, false);
                    this.$wire.set('data.cnic', this.data.cnic, false);
                    this.$wire.set('data.permanent_address', this.data.permanent_address, false);
                    this.$wire.set('data.bank_name', this.data.bank_name, false);
                    this.$wire.set('data.account_no', this.data.account_no, false);
                    this.$wire.set('data.account_title', this.data.account_title, false);
                    this.$wire.set('data.qualification', this.data.qualification, false);
                    this.$wire.set('data.date_of_birth', this.data.date_of_birth, false);
                }
            },

            // Handle form submission
            handleSubmit(event) {
                // Validate all fields (no isSubmitting guard - wire:loading disables the button during request, so third+ attempts always go through)
                const isValid = this.validateAll(true);

                if (!isValid) {
                    event.preventDefault();
                    // Scroll to first error
                    const firstErrorField = Object.keys(this.errors)[0];
                    if (firstErrorField) {
                        const input = document.querySelector(`[name="data.${firstErrorField}"], [name="${firstErrorField}"]`);
                        if (input) {
                            input.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            input.focus();
                        }
                    }
                    return false;
                }

                // Sync Alpine data to Livewire so the next request has the latest values
                this.syncToLivewire();

                // Set submitting state to show loading button
                this.isSubmitting = true;

                // Call create() after state is synced so the server receives filled data (avoids empty-data submit race)
                this.$nextTick(() => {
                    if (this.$wire) {
                        this.$wire.create();
                    }
                });
            },

            // Initialize
            init() {
                this.errors = {};
                this.serverErrors = {};
                this.touchedFields = new Set();
                this.isSubmitting = false;

                // Watch for role changes to update data.role
                this.$watch('selectedRole', (newRole) => {
                    this.data.role = newRole;
                    this.validateAllDebounced();
                });

                this.$nextTick(() => {
                    const form = document.getElementById('user-management-form');
                    if (!form) return;

                    // Mark fields as touched on input/blur
                    const markTouched = (evt) => {
                        const name = evt?.target?.name;
                        if (name) {
                            const fieldName = name.replace('data.', '');
                            this.markTouched(fieldName);
                            this.validateAllDebounced();
                        }
                    };

                    const blurHandler = (evt) => {
                        markTouched(evt);
                        this.validateAll(false);
                    };

                    form.addEventListener('input', markTouched, true);
                    form.addEventListener('change', markTouched, true);
                    form.addEventListener('blur', blurHandler, true);

                    // Watch for Livewire validation errors and merge them
                    if (this.$wire) {
                        this.$watch(() => {
                            try {
                                // Check if Livewire has errors
                                const errorBag = this.$wire.__instance?.serverMemo?.errors || {};
                                return errorBag;
                            } catch (e) {
                                return {};
                            }
                        }, (errors) => {
                            if (errors && Object.keys(errors).length > 0) {
                                // Convert Livewire error keys (data.field) to Alpine keys (field)
                                const converted = {};
                                for (const [key, messages] of Object.entries(errors)) {
                                    const fieldName = key.replace('data.', '');
                                    if (Array.isArray(messages) && messages.length > 0) {
                                        converted[fieldName] = messages[0];
                                        this.touchedFields.add(fieldName);
                                    } else if (typeof messages === 'string') {
                                        converted[fieldName] = messages;
                                        this.touchedFields.add(fieldName);
                                    }
                                }
                                this.serverErrors = converted;
                                this.validateAll();
                                if (this.isSubmitting) {
                                    this.isSubmitting = false;
                                }
                            } else {
                                this.serverErrors = {};
                            }
                        }, { deep: true });

                        // Watch for Livewire's loading state to reset isSubmitting when request completes
                        this.$watch(() => {
                            try {
                                return this.$wire.__instance?.serverMemo?.processing || false;
                            } catch (e) {
                                return false;
                            }
                        }, (isProcessing) => {
                            // When Livewire finishes processing (isProcessing becomes false), reset isSubmitting
                            if (!isProcessing && this.isSubmitting) {
                                // Small delay to ensure the response is processed
                                setTimeout(() => {
                                    this.isSubmitting = false;
                                }, 100);
                            }
                        });

                        // Listen for successful creation from Livewire
                        const userCreatedHandler = () => {
                            this.isSubmitting = false;
                            // Force navigation to index (same UX as edit flow)
                            window.location.href = userManagementIndexUrl;
                        };
                        window.addEventListener('user-created', userCreatedHandler);

                        // Listen for creation errors from Livewire
                        const userCreateFailedHandler = () => {
                            this.isSubmitting = false;
                        };
                        window.addEventListener('user-create-failed', userCreateFailedHandler);

                        // Listen for validation errors (e.g. email/username already taken) so Create button resets
                        const userCreateValidationFailedHandler = () => {
                            this.isSubmitting = false;
                        };
                        window.addEventListener('user-create-validation-failed', userCreateValidationFailedHandler);

                        // When Livewire request finishes (success or validation error), reset button so user can click Create again
                        this._requestFinishedHandler = (e) => {
                            const formEl = document.getElementById('user-management-form');
                            if (formEl && e.target && e.target.contains && e.target.contains(formEl)) {
                                this.isSubmitting = false;
                            }
                        };
                        window.addEventListener('user-create-request-finished', this._requestFinishedHandler);

                        // Store handlers for cleanup
                        this._userCreatedHandler = userCreatedHandler;
                        this._userCreateFailedHandler = userCreateFailedHandler;
                        this._userCreateValidationFailedHandler = userCreateValidationFailedHandler;
                    }
                });
            },

            // Cleanup
            destroy() {
                if (this._validationTimeout) {
                    clearTimeout(this._validationTimeout);
                    this._validationTimeout = null;
                }
                
                // Remove event listeners
                if (this._userCreatedHandler) {
                    window.removeEventListener('user-created', this._userCreatedHandler);
                }
                if (this._userCreateFailedHandler) {
                    window.removeEventListener('user-create-failed', this._userCreateFailedHandler);
                }
                if (this._userCreateValidationFailedHandler) {
                    window.removeEventListener('user-create-validation-failed', this._userCreateValidationFailedHandler);
                }
                if (this._requestFinishedHandler) {
                    window.removeEventListener('user-create-request-finished', this._requestFinishedHandler);
                }
            }
        };
    };
</script>
@endpush

