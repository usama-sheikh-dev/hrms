@extends('layouts.custom-master')

@section('styles')
  

@endsection

@section('content')

@section('error-body')
<body>
@endsection
        <div class="page error-bg">
            <!-- Start::error-page -->
            <div class="error-page">
                <div class="container">
                    <div class="my-auto">
                        <div class="grid grid-cols-11 items-center justify-center h-full">
                        <div class="xl:col-span-2 lg:col-span-2 md:col-span-1 col-span-12"></div>
                        <div class="xl:col-span-7 lg:col-span-7 md:col-span-9 col-span-12 px-2">
                                <p class="error-text mb-4">500</p>
                                <p class="text-[1.5rem] font-normal mb-2">Something went wrong!</p>
                                <p class="text-[15px] mb-[3rem] text-textmuted dark:text-textmuted/50">We’re experiencing a temporary system issue. Please try again later.</p>
                                <a href="{{ url('/') }}" class="ti-btn ti-btn-primary"><i class="ri-arrow-left-line align-middle me-1 inline-block"></i> BACK TO HOME PAGE</a>
                            </div>
                        <div class="xl:col-span-2 lg:col-span-2 md:col-span-1 col-span-12"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
@endsection

@section('scripts')@endsection