<section id="page-banners" class="admin-settings-section mt-4">
    <h2>Page banners</h2>
    <p>Choose a page for each image. Active banners rotate in ascending order. Upload images up to 5 MB each.</p>
    @if(!$banners->contains('page', 'home'))
        <p class="small">Home currently uses the three built-in banners. Adding a Home banner replaces this set.</p>
    @endif
    @if(session('status') && str_contains(session('status'), 'banner'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if(old('banner_key') && $errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    @foreach($banners->prepend(new \App\Models\Banner(['page' => 'home', 'status' => true, 'sort_order' => 0])) as $banner)
        @php
            $key = $banner->id ?? 'new';
            $preview = \App\Services\StoreImage::url($banner->image);
            $retry = (string) old('banner_key') === (string) $key;
        @endphp
        <details class="border rounded-3 p-3 mb-3" @if($retry || !$banner->exists) open @endif>
            <summary class="fw-bold">
                @if($banner->exists)
                    @if($preview)<img class="rounded mx-2" src="{{ $preview }}" width="84" height="44" style="object-fit:cover" alt="">@endif
                    {{ \App\Models\Banner::PAGES[$banner->page] }} · {{ $banner->title ?: 'Banner #'.$key }}
                    <span class="badge {{ $banner->status ? 'bg-success' : 'bg-secondary' }}">{{ $banner->status ? 'Active' : 'Hidden' }}</span>
                    @unless($preview)<span class="text-danger small">Image missing</span>@endunless
                @else
                    Add banner
                @endif
            </summary>
            <form method="POST" enctype="multipart/form-data" class="row g-3 mt-1"
                  action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}">
                @csrf
                @if($banner->exists) @method('PATCH') @endif
                <input type="hidden" name="banner_key" value="{{ $key }}">
                <div class="col-md-6">
                    <label class="form-label" for="page-{{ $key }}">Page</label>
                    <select class="form-select" name="page" id="page-{{ $key }}" required>
                        @foreach(\App\Models\Banner::PAGES as $value => $label)
                            <option value="{{ $value }}" @selected(($retry ? old('page') : $banner->page) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="title-{{ $key }}">Title / alternative text</label>
                    <input class="form-control" id="title-{{ $key }}" name="title" maxlength="255" value="{{ $retry ? old('title') : $banner->title }}">
                </div>
                <div class="col-12">
                    <label class="form-label" for="image-{{ $key }}">{{ $banner->exists ? 'Replace image' : 'Banner image' }}</label>
                    <input class="form-control" type="file" name="image" id="image-{{ $key }}" accept="image/*" data-preview="preview-{{ $key }}" @required(!$banner->exists)>
                    <img id="preview-{{ $key }}" class="rounded w-100 mt-2" style="max-height:220px;object-fit:contain" @if($preview) src="{{ $preview }}" @else hidden @endif alt="Banner preview">
                </div>
                <div class="col-md-7">
                    <label class="form-label" for="link-{{ $key }}">Link (optional)</label>
                    <input class="form-control" type="url" id="link-{{ $key }}" name="link" maxlength="255" placeholder="https://" value="{{ $retry ? old('link') : $banner->link }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="order-{{ $key }}">Order</label>
                    <input class="form-control" type="number" id="order-{{ $key }}" name="sort_order" min="0" max="65535" required value="{{ $retry ? old('sort_order') : $banner->sort_order }}">
                </div>
                <label class="col-6 col-md-2 align-self-end pb-2"><input type="checkbox" name="status" value="1" @checked($retry ? old('status') : $banner->status)> Active</label>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary-custom">{{ $banner->exists ? 'Save banner' : 'Add banner' }}</button>
                    @if($banner->exists)<button form="delete-{{ $key }}" class="btn btn-outline-danger">Delete</button>@endif
                </div>
            </form>
            @if($banner->exists)
                <form id="delete-{{ $key }}" method="POST" action="{{ route('admin.banners.destroy', $banner) }}" onsubmit="return confirm('Delete this banner?')">
                    @csrf @method('DELETE')
                </form>
            @endif
        </details>
    @endforeach
</section>
