<input type="hidden" name="_modal" value="{{ $modal }}">
@if($errors->any() && old('_modal') === $modal)
    <div class="alert alert-danger py-2" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
@endif
