@extends('layouts.app')
@section('title', 'Choose a New Password')
@section('content')
<section class="container py-5"><div class="row justify-content-center"><div class="col-md-7 col-lg-5"><div class="card border-0 shadow-sm"><div class="card-body p-4">
    <h1 class="h3 fw-bold mb-3">Choose a new password</h1>
    <form method="POST" action="{{ route('password.store') }}">@csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email"></div>
        <div class="mb-3"><label class="form-label" for="password">New password</label><div class="input-group"><input class="form-control" id="password" name="password" type="password" required autocomplete="new-password" minlength="8"><button class="btn btn-outline-secondary" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false"><i class="far fa-eye" aria-hidden="true"></i></button></div></div>
        <div class="mb-3"><label class="form-label" for="password_confirmation">Confirm password</label><div class="input-group"><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" minlength="8"><button class="btn btn-outline-secondary" type="button" data-password-toggle aria-controls="password_confirmation" aria-label="Show password" aria-pressed="false"><i class="far fa-eye" aria-hidden="true"></i></button></div></div>
        <button class="btn btn-primary-custom w-100" type="submit">Update password</button>
    </form>
</div></div></div></div></section>
@endsection
