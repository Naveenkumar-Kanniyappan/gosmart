@extends('layouts.auth')
@section('title', 'Sign in')
@section('auth-icon', 'fa-lock')
@section('auth-title', 'Sign in to your account')
@section('auth-subtitle', 'Welcome back. Please enter your details.')

@section('auth-body')
<form method="POST" action="{{ route('login') }}" novalidate>
    @csrf
    <div class="mb-3">
        <label class="form-label" for="login">Email or username</label>
        <input id="login" type="text" name="login" class="form-control @error('login') is-invalid @enderror" value="{{ old('login') }}" placeholder="you@example.com" autocomplete="username" required autofocus>
        @error('login')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <div class="d-flex justify-content-between align-items-baseline">
            <label class="form-label" for="password">Password</label>
            <a class="auth-link" href="{{ route('password.request') }}">Forgot password?</a>
        </div>
        <div class="auth-password">
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Enter your password" autocomplete="current-password" required>
            <button class="auth-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false"><i class="far fa-eye" aria-hidden="true"></i></button>
        </div>
        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
        <label class="form-check-label" for="remember">Remember me</label>
    </div>

    <button type="submit" class="btn btn-primary-custom w-100">Sign in</button>
</form>
@endsection

@section('auth-footer')
Don't have an account? <a href="{{ route('register') }}">Create an account</a>
@endsection
