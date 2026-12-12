@extends('layouts.app')
@section('title', 'Manage Testimonials')
@section('content')
<section class="container py-5">
    @include('admin._nav')
    <h1 class="h3 fw-bold mb-4">Customer testimonials</h1>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4"><h2 class="h5 fw-bold">Add testimonial</h2><form class="row g-3" method="POST" enctype="multipart/form-data" action="{{ route('admin.testimonials.store') }}">@csrf
        <div class="col-md-3"><label class="form-label" for="testimonial_name">Name</label><input class="form-control" id="testimonial_name" name="name" required maxlength="255"></div>
        <div class="col-md-2"><label class="form-label" for="testimonial_rating">Rating</label><select class="form-select" id="testimonial_rating" name="rating">@for($rating=5;$rating>=1;$rating--)<option value="{{ $rating }}">{{ $rating }} / 5</option>@endfor</select></div>
        <div class="col-md-4"><label class="form-label" for="testimonial_message">Message</label><textarea class="form-control" id="testimonial_message" name="message" rows="2" required maxlength="2000"></textarea></div>
        <div class="col-md-2"><label class="form-label" for="testimonial_image">Photo</label><input class="form-control" id="testimonial_image" name="image" type="file" accept="image/*"></div>
        <div class="col-md-1 form-check pt-4"><input class="form-check-input" id="testimonial_status" name="status" type="checkbox" value="1" checked><label class="form-check-label" for="testimonial_status">Active</label></div>
        <div class="col-12"><button class="btn btn-primary-custom" type="submit">Add testimonial</button></div>
    </form></div></div>
    <div class="row g-3">
        @forelse($testimonials as $testimonial)
            <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-body p-4"><form class="row g-3" method="POST" enctype="multipart/form-data" action="{{ route('admin.testimonials.update', $testimonial) }}">@csrf @method('PATCH')
                <div class="col-md-6"><label class="form-label" for="name_{{ $testimonial->id }}">Name</label><input class="form-control" id="name_{{ $testimonial->id }}" name="name" value="{{ $testimonial->name }}" required maxlength="255"></div>
                <div class="col-md-3"><label class="form-label" for="rating_{{ $testimonial->id }}">Rating</label><select class="form-select" id="rating_{{ $testimonial->id }}" name="rating">@for($rating=5;$rating>=1;$rating--)<option value="{{ $rating }}" @selected($testimonial->rating === $rating)>{{ $rating }} / 5</option>@endfor</select></div>
                <div class="col-md-3 form-check pt-4"><input class="form-check-input" id="active_{{ $testimonial->id }}" name="status" type="checkbox" value="1" @checked($testimonial->status)><label class="form-check-label" for="active_{{ $testimonial->id }}">Active</label></div>
                <div class="col-12"><label class="form-label" for="message_{{ $testimonial->id }}">Message</label><textarea class="form-control" id="message_{{ $testimonial->id }}" name="message" rows="3" required maxlength="2000">{{ $testimonial->message }}</textarea></div>
                <div class="col-md-8"><label class="form-label" for="image_{{ $testimonial->id }}">Replace photo</label><input class="form-control" id="image_{{ $testimonial->id }}" name="image" type="file" accept="image/*"></div>
                <div class="col-12 d-flex gap-2"><button class="btn btn-sm btn-primary" type="submit">Save</button></form><form method="POST" action="{{ route('admin.testimonials.destroy', $testimonial) }}" onsubmit="return confirm('Delete this testimonial?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form></div>
            </div></div></div>
        @empty
            <div class="col-12"><p class="text-muted">No testimonials configured.</p></div>
        @endforelse
    </div>
</section>
@endsection
