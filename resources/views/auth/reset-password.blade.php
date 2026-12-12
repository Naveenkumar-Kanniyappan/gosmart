@extends('layouts.auth')
@section('title', 'Set a new password')
@section('auth-icon', 'fa-shield-alt')
@section('auth-title', 'Set a new password')
@section('auth-subtitle', 'Choose a strong password you haven’t used before.')

@section('auth-body')
<form method="POST" action="{{ route('password.store') }}" novalidate>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="mb-3">
        <label class="form-label" for="email">Email address</label>
        <input id="email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $email) }}" autocomplete="email" required>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @error('token')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label class="form-label" for="password">New password</label>
        <div class="auth-password">
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" minlength="8" aria-describedby="passwordHelp" required>
            <button class="auth-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false"><i class="far fa-eye" aria-hidden="true"></i></button>
        </div>
        @error('password')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @else
            <div id="passwordHelp" class="form-text">At least 8 characters.</div>
        @enderror
    </div>

    <div class="mb-3">
        <label class="form-label" for="password_confirmation">Confirm new password</label>
        <div class="auth-password">
            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" minlength="8" required>
            <button class="auth-toggle" type="button" data-password-toggle aria-controls="password_confirmation" aria-label="Show password" aria-pressed="false"><i class="far fa-eye" aria-hidden="true"></i></button>
        </div>
    </div>

    <button type="submit" class="btn btn-primary-custom w-100">Reset password</button>
</form>
@endsection

@section('auth-footer')
<a href="{{ route('login') }}"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Back to sign in</a>
@endsection
