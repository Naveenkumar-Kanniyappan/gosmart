@extends('layouts.app')
@section('title', 'Credentials')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <h1 class="h3 fw-bold mb-3">Environment credentials</h1>
    <p class="text-muted">Manage settings from the project's <code>.env</code> file. Cards follow the blank-line sections in that file; <code>.env.example</code> is not used. Secret values are never displayed; enter a new value to replace one, or remove the setting to clear it.</p>

    @if(session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('credentials')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    <div id="environment-save-status" class="alert alert-info" role="status" aria-live="polite" hidden></div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold">Add environment setting</h2>
            <form class="row g-3" method="POST" action="{{ route('admin.credentials.store') }}" data-env-save>
                @csrf
                <div class="col-md-5">
                    <label class="form-label" for="new-credential-key">Setting name</label>
                    <input class="form-control" id="new-credential-key" name="key" type="text" maxlength="64" pattern="[A-Z][A-Z0-9_]{0,63}" autocomplete="off" required>
                    @error('key')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="new-credential-value">Value</label>
                    <input class="form-control" id="new-credential-value" name="value" type="password" autocomplete="new-password" maxlength="4096" required>
                    @error('value')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary-custom w-100" type="submit">Add</button>
                </div>
            </form>
        </div>
    </div>

    @forelse($groups as $group)
        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 px-4 pt-4 pb-0">
                <h2 class="h5 fw-bold mb-0">{{ $group['title'] }}</h2>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    @foreach($group['settings'] as $setting)
                        <div class="col-12 col-xl-6">
                            <div class="border rounded-3 p-3 h-100">
                                <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                                    <div>
                                        <code>{{ $setting['key'] }}</code>
                                        @if($setting['key'] === 'APP_KEY')
                                            <div class="small text-warning-emphasis">Changing this can invalidate sessions and encrypted data.</div>
                                        @endif
                                    </div>
                                    <span class="badge {{ $setting['configured'] ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $setting['configured'] ? 'Set' : 'Empty' }}</span>
                                </div>
                                <form class="d-flex gap-2" method="POST" action="{{ route('admin.credentials.update', $setting['key']) }}" data-env-save>
                                    @csrf
                                    @method('PATCH')
                                    @if($setting['secret'])
                                        <input class="form-control" name="value" type="password" autocomplete="new-password" maxlength="4096" placeholder="{{ $setting['configured'] ? 'Configured — leave blank to keep' : 'Not set — enter a value' }}" aria-label="New value for {{ $setting['key'] }}">
                                    @else
                                        <input class="form-control" name="value" type="text" value="{{ $setting['value'] }}" maxlength="4096" required aria-label="Value for {{ $setting['key'] }}">
                                    @endif
                                    <button class="btn btn-sm btn-outline-primary flex-shrink-0" type="submit">Save</button>
                                </form>
                                @if($setting['secret'])
                                    <span class="small text-muted d-block mt-1">Secret value is hidden.</span>
                                @endif
                                <div class="mt-2">
                                    @if($setting['deletable'])
                                        <form method="POST" action="{{ route('admin.credentials.destroy', $setting['key']) }}" data-env-save onsubmit="return confirm('Remove {{ $setting['key'] }} from .env? This may affect app features.');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete setting</button>
                                        </form>
                                    @else
                                        <span class="small text-muted">Required setting</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @empty
        <div class="card border-0 shadow-sm">
            <div class="card-body py-5 text-center text-muted">No environment settings were found in <code>.env</code>.</div>
        </div>
    @endforelse
    <p class="small text-muted mt-3 mb-0">Changes are saved to <code>.env</code> and Laravel's configuration cache is cleared. Some changes may require restarting the app server.</p>
</section>
@endsection
@push('scripts')
<script>
    (() => {
        const status = document.getElementById('environment-save-status');
        const indexUrl = @json(route('admin.credentials.index'));
        const pause = (milliseconds) => new Promise((resolve) => window.setTimeout(resolve, milliseconds));

        function showStatus(className, message) {
            status.className = `alert ${className}`;
            status.textContent = message;
            status.hidden = false;
        }

        async function waitForServer() {
            const indexPath = new URL(indexUrl, window.location.href).pathname;
            for (let attempt = 0; attempt < 60; attempt++) {
                try {
                    const response = await fetch(indexUrl, {
                        cache: 'no-store',
                        credentials: 'same-origin',
                        headers: { Accept: 'text/html' }
                    });
                    if (response.redirected) {
                        const destination = new URL(response.url, window.location.href);
                        if (destination.pathname !== indexPath) {
                            window.location.assign(response.url);
                            return false;
                        }
                    }
                    if (response.ok) return true;
                } catch {
                    // The development server drops connections while it restarts after .env changes.
                }
                await pause(500);
            }

            return false;
        }

        async function reloadAfterSave() {
            showStatus('alert-info', 'Saved. Waiting for the server to reload…');
            await pause(1000);
            if (await waitForServer()) {
                window.location.assign(indexUrl);
                return;
            }

            showStatus('alert-danger', 'The setting may have been saved, but the server did not reconnect. Restart it and reload this page.');
        }

        document.querySelectorAll('form[data-env-save]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                if (event.defaultPrevented) return;
                event.preventDefault();

                const buttons = [...form.querySelectorAll('button[type="submit"]')];
                buttons.forEach((button) => { button.disabled = true; });
                showStatus('alert-info', 'Saving environment setting…');

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    if (response.ok || response.status >= 500) {
                        await reloadAfterSave();
                        return;
                    }

                    const result = await response.json().catch(() => ({}));
                    const errors = result.errors ? Object.values(result.errors).flat().join(' ') : '';
                    showStatus('alert-danger', errors || result.message || 'Could not save the environment setting.');
                } catch {
                    await reloadAfterSave();
                } finally {
                    buttons.forEach((button) => { button.disabled = false; });
                }
            });
        });
    })();
</script>
@endpush
