@extends('layouts.app')
@section('title', 'Forgot Password')
@section('content')
<section class="container py-5"><div class="row justify-content-center"><div class="col-md-7 col-lg-5"><div class="card border-0 shadow-sm"><div class="card-body p-4">
    <h1 class="h3 fw-bold mb-3">Reset your password</h1>
    <p class="text-muted">Enter your account email and we will send a password reset link.</p>
    <form method="POST" action="{{ route('password.email') }}">@csrf
        <div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"></div>
        <button class="btn btn-primary-custom w-100" type="submit">Send reset link</button>
    </form>
</div></div></div></div></section>
@endsection
