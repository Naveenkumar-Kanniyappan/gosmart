@extends('layouts.app')
@section('title', 'Store Settings')
@section('content')
<section class="container py-5 admin-settings-page">
    @include('admin._nav')
    <div class="row justify-content-center"><div class="col-lg-8"><div class="card border-0 shadow-sm"><div class="card-body p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <h1 class="h3 fw-bold mb-0">Store settings &amp; branding</h1>
            <a href="#page-banners" class="btn btn-outline-primary btn-sm">Manage page banners</a>
        </div>
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.settings.update') }}">@csrf @method('PATCH')
            <section class="admin-settings-section" aria-labelledby="settings-brand-heading">
                <h2 id="settings-brand-heading">Store identity</h2>
                <p>Set the name shown across your store and upload its logos.</p>
                <div class="mb-3"><label class="form-label" for="site_name">Store name</label><input class="form-control @error('site_name') is-invalid @enderror" id="site_name" name="site_name" value="{{ old('site_name', $settings->site_name) }}" maxlength="100" required>@error('site_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="row g-3">
                    @foreach(['logo' => 'Header logo', 'footer_logo' => 'Footer logo'] as $field => $label)
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                            <input class="form-control" id="{{ $field }}" name="{{ $field }}" type="file" accept="image/*" data-preview="{{ $field }}-preview">
                            @php($logoUrl = \App\Services\StoreImage::url($settings->{$field}))
                            @if($settings->{$field} && !$logoUrl)
                                <p class="text-danger small">Saved upload is missing. Choose a replacement.</p>
                            @endif
                            <img id="{{ $field }}-preview" class="admin-settings-logo-preview mt-2 {{ $field === 'footer_logo' ? 'bg-dark' : '' }}"
                                src="{{ $logoUrl ?: asset($field === 'logo' ? 'assets/assets/logo.png' : 'assets/assets/Logo%20white.png') }}" alt="Current {{ strtolower($label) }}">
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="admin-settings-section" aria-labelledby="settings-style-heading">
                <h2 id="settings-style-heading">Theme and typography</h2>
                <p>These choices apply to the storefront and admin workspace.</p>
                <div class="row g-3 align-items-end">
                    <div class="col-md-4"><label class="form-label" for="theme_color">Primary theme color</label><input class="form-control form-control-color @error('theme_color') is-invalid @enderror" id="theme_color" name="theme_color" type="color" value="{{ old('theme_color', $settings->theme_color ?: '#0d6efd') }}" required>@error('theme_color')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-8"><label class="form-label" for="font_family">Font family</label><select class="form-select @error('font_family') is-invalid @enderror" id="font_family" name="font_family" required>@foreach(config('store.font_families', ['system' => 'System default']) as $fontKey => $fontLabel)<option value="{{ $fontKey }}" data-family="{{ $fontKey === 'custom' ? ($settings->custom_font_name ?: 'Custom font') : config('store.font_css_names.'.$fontKey, 'system-ui') }}" @selected(old('font_family', $settings->font_family ?: 'system') === $fontKey)>{{ $fontLabel }}</option>@endforeach</select>@error('font_family')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                </div>
                <div class="admin-font-preview mt-3" id="fontPreview" aria-live="polite">The quick brown fox jumps over the lazy dog · 0123456789</div>
                <div class="admin-custom-font-fields mt-3" id="customFontFields" @if(old('font_family', $settings->font_family ?: 'system') !== 'custom') hidden @endif>
                    <div class="mb-3"><label class="form-label" for="custom_font_name">Custom font name</label><input class="form-control @error('custom_font_name') is-invalid @enderror" id="custom_font_name" name="custom_font_name" value="{{ old('custom_font_name', $settings->custom_font_name) }}" maxlength="60" pattern="[A-Za-z0-9][A-Za-z0-9 _-]*" placeholder="For example, My Store Font">@error('custom_font_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="mb-2"><label class="form-label" for="custom_font_file">Import font file</label><input class="form-control @error('custom_font_file') is-invalid @enderror" id="custom_font_file" name="custom_font_file" type="file" accept=".woff,.woff2,.ttf,.otf">@error('custom_font_file')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <small class="text-muted">Accepted: WOFF, WOFF2, TTF, OTF · Maximum 4 MB. Uploading a new file replaces the current custom font.</small>
                    @if($settings->custom_font_path)<div class="small text-muted mt-2">Current file: {{ basename($settings->custom_font_path) }}</div>@endif
                </div>
            </section>

            <section class="admin-settings-section" aria-labelledby="settings-contact-heading">
                <h2 id="settings-contact-heading">Store contact</h2>
                <p>Contact email shown to customers.</p>
                <div class="mb-3"><label class="form-label" for="contact_email">Contact email</label><input class="form-control @error('contact_email') is-invalid @enderror" id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $settings->contact_email) }}" maxlength="255">@error('contact_email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </section>
            <button class="btn btn-primary-custom" type="submit">Save store settings</button>
        </form>
        @include('admin.content.banners')
    </div></div></div></div>
</section>
@endsection
@push('scripts')
<script>
(() => {
    document.querySelectorAll('[data-preview]').forEach(input => {
        const preview = document.getElementById(input.dataset.preview);
        const saved = preview.getAttribute('src');
        input.addEventListener('change', () => {
            if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
            preview.hidden = !input.files.length && !saved;
            if (input.files.length) preview.src = URL.createObjectURL(input.files[0]);
            else if (saved) preview.src = saved;
            else preview.removeAttribute('src');
        });
    });
    const selector = document.getElementById('font_family');
    const customFields = document.getElementById('customFontFields');
    const fontName = document.getElementById('custom_font_name');
    const preview = document.getElementById('fontPreview');
    if (!selector || !customFields || !preview) return;
    const updateFontPreview = () => {
        const option = selector.selectedOptions[0];
        const isCustom = selector.value === 'custom';
        customFields.hidden = !isCustom;
        fontName?.toggleAttribute('required', isCustom);
        const family = isCustom ? (fontName?.value.trim() || option.dataset.family) : option.dataset.family;
        preview.style.fontFamily = `"${family || 'system-ui'}", system-ui, sans-serif`;
    };
    selector.addEventListener('change', updateFontPreview);
    fontName?.addEventListener('input', updateFontPreview);
    updateFontPreview();
})();
</script>
@endpush
