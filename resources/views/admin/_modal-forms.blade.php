{{--
    Shared behaviour for admin pages whose create/edit forms live in Bootstrap modals.
    Each modal form posts a hidden "_modal" field with its modal id. After a failed save the page
    reloads with that id in old input: errors are shown inside that modal (see admin._modal-errors)
    and it is opened again. Errors from forms outside a modal (e.g. delete) show above the table.
--}}
@php($openModal = old('_modal'))
@if(session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif
@if($errors->any() && ! $openModal)
    <div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
@endif
@if($errors->any() && $openModal)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var modal = document.getElementById(@json($openModal));
                if (modal && window.bootstrap) { bootstrap.Modal.getOrCreateInstance(modal).show(); }
            });
        </script>
    @endpush
@endif
