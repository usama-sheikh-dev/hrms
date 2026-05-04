<div>
    @section('error-body')
    <body class="bg-white">
    @endsection

    <div class="grid grid-cols-12 authentication authentication-cover-main mx-0 min-h-screen">
        <!-- Left Panel - Welcome Section -->
        <div class="xxl:col-span-7 xl:col-span-7 lg:col-span-12 col-span-12 bg-gradient-to-br from-[#1a1a2e] to-[#16213e] relative overflow-hidden">
            <div class="absolute inset-0 opacity-30" style="background-image: url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiPjxkZWZzPjxwYXR0ZXJuIGlkPSJwYXR0ZXJuIiB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHBhdHRlcm5Vbml0cz0idXNlclNwYWNlT25Vc2UiIHBhdHRlcm5UcmFuc2Zvcm09InJvdGF0ZSg0NSkiPjxyZWN0IHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgZmlsbD0icmdiYSgyNTUsMjU1LDI1NSwwLjAzKSIvPjwvcGF0dGVybj48L2RlZnM+PHJlY3QgZmlsbD0idXJsKCNwYXR0ZXJuKSIgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIvPjwvc3ZnPg==');"></div>
            
            <div class="relative z-10 flex items-center justify-center h-full p-8 lg:p-12">
                <div class="text-center px-4 max-w-2xl">
                    <h1 class="text-white font-bold text-3xl lg:text-4xl mb-6">
                        Welcome to NAVTTC Online Institute Registration Portal
                    </h1>
                    <h2 class="text-white text-xl lg:text-2xl mb-6 opacity-90 font-normal" style="font-family: 'Nunito', sans-serif;">
                        نیوٹک آن لائن رجسٹریشن پورٹل میں خوش آمدید
                    </h2>

                    <p class="text-white mb-8 opacity-80 leading-relaxed text-base lg:text-lg">
                        Our mission is to provide direction, support, and an enabling environment to the public and
                        private sectors to implement training for skills development, enhancing social and economic progress.
                    </p>

                    <div class="bg-white/10 backdrop-blur-sm rounded-lg p-4 mb-4">
                        <p class="text-white mb-2">
                            <i class="ri-phone-line me-2 text-[#4cc9f0]"></i>
                            Need help? Call us at
                            <strong class="text-[#fbbf24]">0800-88866</strong>
                        </p>
                        <p class="text-white/70 text-sm mb-0">(Available: Mon - Fri, 8:30 AM - 4:30 PM)</p>
                    </div>

                    <div class="bg-white/10 backdrop-blur-sm rounded-lg p-4 mb-6">
                        <p class="text-white mb-0">
                            <i class="ri-mail-line me-2 text-[#4cc9f0]"></i>
                            Email us at
                            <strong class="text-[#fbbf24]">info.reg@navttc.gov.pk</strong>
                        </p>
                    </div>

                    <!-- QR Code Section -->
                    <div class="mt-8">
                        <h5 class="text-white mb-4 text-lg font-semibold">Institute Registration Requirements</h5>
                        <div class="bg-white p-4 rounded-lg inline-block shadow-lg mb-3">
                            @php
                                $qrCodeRoute = route('QR_instructions') ?? '#';
                            @endphp
                            @if(class_exists('SimpleSoftwareIO\QrCode\Facades\QrCode'))
                                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(130)->errorCorrection('H')->generate($qrCodeRoute) !!}
                            @else
                                <div class="w-[130px] h-[130px] bg-gray-200 flex items-center justify-center rounded">
                                    <span class="text-gray-500 text-xs text-center">QR Code<br>Placeholder</span>
                                </div>
                            @endif
                        </div>
                        <p class="text-white/70 text-sm">
                            Or click
                            <a href="{{ route('pdf_instructions_download') ?? '#' }}"
                                class="text-[#fbbf24] font-semibold underline hover:text-[#fbbf24]/80" target="_blank">
                                here
                            </a>
                            
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Panel - Login Form -->
        <div class="xxl:col-span-5 xl:col-span-5 lg:col-span-12 col-span-12 bg-white flex items-center justify-center p-4 lg:p-8">
            <div class="w-full max-w-md">
                <div class="box border border-defaultborder dark:border-defaultborder/10 shadow-lg">
                    <div class="box-body p-6 lg:p-8">
                        <!-- Error Messages -->
                        @if ($errors->any())
                            <div class="alert alert-danger mb-4 rounded-lg">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $message)
                                        <li>{{ $message }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (session('success'))
                            <div class="alert alert-success mb-4 rounded-lg">{{ session('success') }}</div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger mb-4 rounded-lg">{{ session('error') }}</div>
                        @endif

                        @error('login')
                            <div class="alert alert-danger mb-4 rounded-lg">
                                {{ $message }}
                            </div>
                        @enderror

                        @error('password')
                            <div class="alert alert-danger mb-4 rounded-lg">
                                {{ $message }}
                            </div>
                        @enderror

                        <!-- Logo and Header -->
                        <div class="text-center mb-6">
                            <div class="mb-4 flex justify-center">
                                <img src="{{ asset('build/assets/images/brand-logos/desktop-logo.png') }}" 
                                     alt="NAVTTC Logo" 
                                     class="h-20 w-auto">
                            </div>
                            <p class="h5 mb-2 text-center text-defaulttextcolor">Sign in</p>
                            <p class="mb-4 text-textmuted dark:text-textmuted/50 opacity-70 font-normal text-center">
                                Already have an account? Please sign in<br>
                                <span class="font-normal">اگر آپ کا پہلے سے اکاونٹ بنا ہوا ہے تو یہاں سا ئن ان کریں</span>
                            </p>
                        </div>

                        <!-- Login Form -->
                        <form wire:submit="login">
                            <div class="grid grid-cols-12 gap-y-4">
                                <!-- Email/Username Field -->
                                <div class="xl:col-span-12 col-span-12">
                                    <label for="login" class="form-label text-defaulttextcolor">
                                        Email or Username <sup class="text-xs text-danger">*</sup>
                                    </label>
                                    <input 
                                        type="text" 
                                        id="login"
                                        wire:model="login"
                                        class="form-control @error('login') border-danger @enderror" 
                                        placeholder="Enter your email or username"
                                        autofocus
                                        autocomplete="username"
                                        required>
                                    @error('login')
                                        <div class="text-danger text-xs mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Password Field -->
                                <div class="xl:col-span-12 col-span-12 mb-2">
                                    <div class="flex justify-between items-center mb-2">
                                        <label for="password" class="form-label text-defaulttextcolor block mb-0">
                                            Password <sup class="text-xs text-danger">*</sup>
                                        </label>
                                        <a href="{{ route('password.request') ?? '#' }}" 
                                           class="text-xs text-primary hover:underline font-normal text-textmuted dark:text-textmuted/50">
                                            Forgot Password?
                                        </a>
                                    </div>
                                    <div class="relative">
                                        <input 
                                            type="{{ $showPassword ? 'text' : 'password' }}"
                                            id="password"
                                            wire:model="password"
                                            class="form-control create-password-input @error('password') border-danger @enderror pr-10" 
                                            placeholder="Enter your password"
                                            autocomplete="current-password"
                                            required>
                                        <button 
                                            type="button"
                                            wire:click="togglePassword"
                                            class="show-password-button absolute right-3 top-1/2 -translate-y-1/2 text-textmuted dark:text-textmuted/50 hover:text-defaulttextcolor">
                                            <i class="ri-eye-{{ $showPassword ? 'line' : 'off-line' }} align-middle text-lg"></i>
                                        </button>
                                    </div>
                                    @error('password')
                                        <div class="text-danger text-xs mt-1">{{ $message }}</div>
                                    @enderror
                                    
                                    <!-- Remember Me -->
                                    <div class="mt-2">
                                        <div class="form-check">
                                            <input 
                                                type="checkbox" 
                                                id="remember"
                                                wire:model="remember"
                                                class="form-check-input">
                                            <label for="remember" class="form-check-label text-textmuted dark:text-textmuted/50 font-normal">
                                                Remember Me
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <div class="grid mt-4">
                                <button 
                                    type="submit" 
                                    class="ti-btn ti-btn-primary w-full">
                                    Sign in
                                </button>
                            </div>
                        </form>

                        <!-- Register Link -->
                        <div class="text-center mt-6">
                            <p class="text-textmuted dark:text-textmuted/50 mt-3 mb-3 text-sm">
                                <span class="font-normal">اگر آپ کا اکاونٹ نہیں بنا ہوا تو</span> 
                                <a href="{{ route('register') ?? '#' }}" class="text-primary hover:underline">
                                    یہاں سائن اپ کریں
                                </a>
                            </p>
                            <a href="{{ route('register') ?? '#' }}" 
                               class="ti-btn ti-btn-outline-primary w-full">
                                Register Institute | انسٹیٹیوٹ رجسٹر کریں
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @section('scripts')
    <script src="{{ asset('build/assets/show-password.js') }}"></script>
    <script>
        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        alert.remove();
                    }, 500);
                }, 5000);
            });
        });
    </script>
    @endsection
</div>
