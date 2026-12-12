{{-- Shared card shell for login / forgot password / reset password. Field errors are shown inline,
     so the main layout's global alert banner is turned off for these pages. --}}
@extends('layouts.app')

@section('inline-alerts', '1')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}">
@endpush

@section('content')
<section class="auth-page">
    <div class="auth-card">
        <header class="auth-header">
            <span class="auth-icon" aria-hidden="true"><i class="fas @yield('auth-icon', 'fa-lock')"></i></span>
            <h1 class="auth-title">@yield('auth-title')</h1>
            @hasSection('auth-subtitle')
                <p class="auth-subtitle">@yield('auth-subtitle')</p>
            @endif
        </header>

        @if(session('status'))
            <div class="alert alert-success small" role="status">{{ session('status') }}</div>
        @endif

        @yield('auth-body')

        @hasSection('auth-footer')
            <footer class="auth-footer">@yield('auth-footer')</footer>
        @endif
    </div>
</section>
@endsection
