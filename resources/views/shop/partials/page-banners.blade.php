@if($banners->isNotEmpty())
<div class="container my-3">
        <div id="pageBannerCarousel" class="carousel slide main-banner" data-bs-ride="carousel" data-bs-interval="3000" data-bs-pause="false" data-bs-wrap="true">
            @if($banners->count() > 1)
                <div class="carousel-indicators">
                    @foreach($banners as $banner)
                        <button type="button" data-bs-target="#pageBannerCarousel" data-bs-slide-to="{{ $loop->index }}" class="{{ $loop->first ? 'active' : '' }}" @if($loop->first) aria-current="true" @endif aria-label="Banner {{ $loop->iteration }}"></button>
                    @endforeach
                </div>
            @endif
            <div class="carousel-inner">
                @foreach($banners as $banner)
                    <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                        @if($banner->link)<a href="{{ $banner->link }}">@endif
                            <img src="{{ \App\Services\StoreImage::url($banner->image) }}" alt="{{ $banner->title ?: 'Page banner '.$loop->iteration }}" class="img-fluid w-100 rounded-3 d-block" style="height:auto" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                        @if($banner->link)</a>@endif
                    </div>
                @endforeach
            </div>
            @if($banners->count() > 1)
                <button class="carousel-control-prev" type="button" data-bs-target="#pageBannerCarousel" data-bs-slide="prev" aria-label="Previous banner">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#pageBannerCarousel" data-bs-slide="next" aria-label="Next banner">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                </button>
            @endif
        </div>
</div>
@endif
