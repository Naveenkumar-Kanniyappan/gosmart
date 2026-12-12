@extends('layouts.auth')
@section('title', 'Forgot password')
@section('auth-icon', 'fa-key')
@section('auth-title', 'Forgot your password?')
@section('auth-subtitle', "Enter your account email and we'll send you a link to reset it.")

@section('auth-body')
<form method="POST" action="{{ route('password.email') }}" novalidate>
    @csrf
    <div class="mb-3">
        <label class="form-label" for="email">Email address</label>
        <input id="email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required autofocus>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <button type="submit" class="btn btn-primary-custom w-100">Send reset link</button>
</form>
@endsection

@section('auth-footer')
<a href="{{ route('login') }}"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Back to sign in</a>
@endsection
