@extends('layouts.app')
@section('title', 'Store Settings')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <div class="row justify-content-center"><div class="col-lg-8"><div class="card border-0 shadow-sm"><div class="card-body p-4">
        <h1 class="h3 fw-bold mb-4">Store settings &amp; branding</h1>
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.settings.update') }}">@csrf @method('PATCH')
            <div class="mb-3"><label class="form-label" for="site_name">Store name</label><input class="form-control" id="site_name" name="site_name" value="{{ old('site_name', $settings->site_name) }}" maxlength="100" required></div>
            <div class="mb-3"><label class="form-label" for="theme_color">Theme color</label><input class="form-control form-control-color" id="theme_color" name="theme_color" type="color" value="{{ old('theme_color', $settings->theme_color ?: '#0d6efd') }}" required></div>
            <div class="mb-3"><label class="form-label" for="contact_email">Contact email</label><input class="form-control" id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $settings->contact_email) }}" maxlength="255"></div>
            @foreach(['logo' => 'Header logo', 'footer_logo' => 'Footer logo'] as $field => $label)
                <div class="mb-3"><label class="form-label" for="{{ $field }}">{{ $label }}</label><input class="form-control" id="{{ $field }}" name="{{ $field }}" type="file" accept="image/*">@if($settings->{$field})<img class="mt-2" src="{{ asset(str_starts_with($settings->{$field}, 'assets/') || str_starts_with($settings->{$field}, 'storage/') || str_starts_with($settings->{$field}, 'http') ? $settings->{$field} : 'storage/'.$settings->{$field}) }}" alt="{{ $label }}" style="max-height:70px;max-width:220px">@endif</div>
            @endforeach
            <button class="btn btn-primary-custom" type="submit">Save store settings</button>
        </form>
    </div></div></div></div>
</section>
@endsection
