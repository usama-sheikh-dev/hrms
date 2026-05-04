<div>
    <!-- Start::app-content -->
    <div class="main-content app-content">
        <div class="container-fluid">

            <!-- Page Header -->
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Email Configuration</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <!-- Page Header Close -->

            <!-- Alert Messages -->
            @if($alertMessage)
                <x-alert 
                    type="{{ $alertType }}" 
                    message="{{ $alertMessage }}" 
                    :dismissible="true"
                    :autoDismiss="true"
                />
            @endif

            <!-- Start:: row-1 -->
            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header">
                            <div class="box-title">
                                Email Configuration
                            </div>
                        </div>
                        <div class="box-body">
                            <form wire:submit.prevent="save">
                                <div class="grid grid-cols-12 gap-6">
                                    <!-- Mailer -->
                                    <div class="xl:col-span-6 col-span-12">
                                        <label class="ti-form-label">Mailer <span class="text-danger">*</span></label>
                                        <select wire:model="mailer" class="ti-form-select">
                                            <option value="smtp">SMTP</option>
                                            <option value="sendmail">Sendmail</option>
                                            <option value="mailgun">Mailgun</option>
                                            <option value="ses">Amazon SES</option>
                                            <option value="postmark">Postmark</option>
                                            <option value="log">Log (for testing)</option>
                                            <option value="array">Array (for testing)</option>
                                        </select>
                                        @error('mailer') <span class="text-danger text-sm">{{ $message }}</span> @enderror
                                    </div>

                                    <!-- SMTP Host -->
                                    <div class="xl:col-span-6 col-span-12">
                                        <label class="ti-form-label">SMTP Host <span class="text-danger">*</span></label>
                                        <input type="text" wire:model="host" class="ti-form-input" placeholder="smtp.gmail.com">
                                        @error('host') <span class="text-danger text-sm">{{ $message }}</span> @enderror
                                    </div>

                                    <!-- SMTP Port -->
                                    <div class="xl:col-span-6 col-span-12">
                                        <label class="ti-form-label">SMTP Port <span class="text-danger">*</span></label>
                                        <input type="number" wire:model="port" class="ti-form-input" placeholder="587">
                                        @error('port') <span class="text-danger text-sm">{{ $message }}</span> @enderror
                                    </div>

                                    <!-- Encryption -->
                                    <div class="xl:col-span-6 col-span-12">
                                        <label class="ti-form-label">Encryption</label>
                                        <select wire:model="encryption" class="ti-form-select">
                                            <option value="tls">TLS</option>
                                            <option value="ssl">SSL</option>
                                        </select>
                                        @error('encryption') <span class="text-danger text-sm">{{ $message }}</span> @enderror
                                    </div>

                                    <!-- Username -->
                                    <div class="xl:col-span-6 col-span-12">
                                        <label class="ti-form-label">SMTP Username</label>
                                        <input type="text" wire:model="username" class="ti-form-input" placeholder="your-email@gmail.com">
                                        @error('username') <span class="text-danger text-sm">{{ $message }}</span> @enderror
                                    </div>

                                    <!-- Password -->
                                    <div class="xl:col-span-6 col-span-12">
                                        <label class="ti-form-label">SMTP Password</label>
                                        <input type="password" wire:model="password" class="ti-form-input" placeholder="Your SMTP password">
                                        @error('password') <span class="text-danger text-sm">{{ $message }}</span> @enderror
                                    </div>

                                    <!-- From Address -->
                                    <div class="xl:col-span-6 col-span-12">
                                        <label class="ti-form-label">From Address <span class="text-danger">*</span></label>
                                        <input type="email" wire:model="fromAddress" class="ti-form-input" placeholder="noreply@example.com">
                                        @error('fromAddress') <span class="text-danger text-sm">{{ $message }}</span> @enderror
                                    </div>

                                    <!-- From Name -->
                                    <div class="xl:col-span-6 col-span-12">
                                        <label class="ti-form-label">From Name <span class="text-danger">*</span></label>
                                        <input type="text" wire:model="fromName" class="ti-form-input" placeholder="NAVTTC Registration System">
                                        @error('fromName') <span class="text-danger text-sm">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex items-center gap-2 mt-6">
                                    <button type="submit" class="ti-btn ti-btn-primary btn-wave">
                                        <i class="ri-save-line me-1"></i>Save Settings
                                    </button>
                                    <button type="button" wire:click="testConnection" class="ti-btn ti-btn-secondary btn-wave">
                                        <i class="ri-mail-send-line me-1"></i>Test Connection
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End:: row-1 -->

        </div>
    </div>
    <!-- End::app-content -->
</div>

