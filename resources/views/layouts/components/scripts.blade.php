
        <!-- SCROLL-TO-TOP -->
        <div class="scrollToTop">
                <span class="arrow"><i class="ti ti-arrow-narrow-up text-xl"></i></span>
        </div>
        <div id="responsive-overlay"></div>

        <!-- POPPER JS -->
        <script src="{{asset('build/assets/libs/@popperjs/core/umd/popper.min.js')}}"></script>

        <!-- NODE WAVES JS -->
        <script src="{{asset('build/assets/libs/node-waves/waves.min.js')}}"></script>

        <!-- COLOR PICKER JS -->
        <script src="{{asset('build/assets/libs/@simonwep/pickr/pickr.es5.min.js')}}"></script>
        <script src="{{asset('build/assets/libs/flatpickr/flatpickr.min.js')}}"></script>

        <!-- SWITCH JS -->
        <script src="{{asset('build/assets/switch.js')}}"></script>

        <!-- PRELINE JS -->
        <script src="{{asset('build/assets/libs/preline/preline.js')}}"></script>
        @include('partials.preline-autoinit-guard')

        <!-- SIMPLEBAR JS -->
        <script src="{{asset('build/assets/libs/simplebar/simplebar.min.js')}}"></script>
        @vite('resources/assets/js/simplebar.js')


        <!-- Auto Complete JS -->
        <script src="{{asset('build/assets/libs/@tarekraafat/autocomplete.js/autoComplete.min.js')}}"></script>
        