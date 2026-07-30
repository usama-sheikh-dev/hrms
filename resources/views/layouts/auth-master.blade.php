<!DOCTYPE html>
<html lang="en" dir="ltr" data-nav-layout="vertical" class="light" data-header-styles="light" data-menu-styles="dark" data-width="fullwidth">

    <head>

        <!-- META DATA -->
        <meta charset="UTF-8">
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="Description" content="{{ config('app.name', 'HRMS') }} — {{ config('app.tagline', 'Human Resources Management System') }}">
        <meta name="Author" content="Spruko Technologies Private Limited">
        <meta name="keywords" content="template admin, dashboard, laravel template, admin panel laravel, admin dashboard template, template dashboard, laravel, laravel vite, admin, laravel framework, tailwind css, laravel dashboard, dashboard admin template, laravel tailwind, tailwind admin template, dashboard tailwind, tailwind dashboard, tailwind dashboard template">
        
        <!-- TITLE -->
        <title>{{ config('app.name', 'HRMS') }}</title>

        <!-- FAVICON -->
        <link rel="icon" href="{{asset('images/navttcfavicon.png')}}" type="image/png">

        <!-- ICONS CSS -->
        <link href="{{asset('build/assets/icon-fonts/icons.css')}}" rel="stylesheet">
        
        <!-- APP SCSS -->
        @vite(['resources/sass/app.scss'])

        <!-- APP CSS -->
        @vite(['resources/css/app.css'])

        @include('layouts.components.styles')
        
        <!-- MAIN JS -->
        <script src="{{asset('build/assets/main.js')}}"></script>

        @stack('styles')
        
        @filamentStyles
        @livewireStyles

    </head>

    <body>

        <!-- LOADER -->
        <div id="loader" >
            <img src="{{asset('build/assets/images/media/loader.svg')}}" alt="">
        </div>
        <!-- LOADER -->

        <!-- MAIN-CONTENT (No header, sidebar, or footer for auth pages) -->
        @yield('content')

        <!-- SCRIPTS -->
        @include('layouts.components.scripts')

        @stack('scripts')
        
        @livewireScripts
        @filamentScripts

        <!-- STICKY JS -->
        <script src="{{asset('build/assets/sticky.js')}}"></script>

        <!-- APP JS -->
        @vite('resources/js/app.js')

        <!-- CUSTOM-SWITCHER JS -->
        @vite('resources/assets/js/custom-switcher.js')
        
        <!-- END SCRIPTS -->
    </body>

</html>

