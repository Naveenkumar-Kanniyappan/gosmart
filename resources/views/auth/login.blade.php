@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body p-4 p-md-5">
                    <h3 class="fw-bold mb-4 text-center">Welcome <span class="text-primary">Back</span></h3>

                    <form method="POST" action="{{ route('login') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="login">Email Address or Username</label>
                            <input id="login" type="text" name="login" class="form-control @error('login') is-invalid @enderror" value="{{ old('login') }}" autocomplete="username" required autofocus>
                            @error('login')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="password">Password</label>
                            <div class="input-group has-validation">
                                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" required>
                                <button class="btn btn-outline-secondary" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false"><i class="far fa-eye" aria-hidden="true"></i></button>
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary-custom w-100 mb-3">Login</button>
                    </form>
                    <p class="text-end"><a href="{{ route('password.request') }}">Forgot password?</a></p>
                    <div class="text-center mt-3">
                        <p>Don't have an account? <a href="{{ route('register') }}" class="text-primary fw-bold">Sign Up (Step by Step)</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
