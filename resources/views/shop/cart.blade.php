@extends('layouts.app')
@section('title', 'Your cart')
{{-- Item errors are shown on their row, so the layout's global alert banner is turned off here. --}}
@section('inline-alerts', '1')
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/cart.css') }}">
@endpush
@php
    $money = fn ($amount) => '$'.number_format((float) $amount, 2);
    $imageUrl = function ($product) {
        $path = $product?->image ?: $product?->images->first()?->path;
        if (! $path) {
            return asset('assets/assets/products/placeholder.svg');
        }

        return asset(str_starts_with($path, 'assets/') || str_starts_with($path, 'storage/') || str_starts_with($path, 'http') ? $path : 'storage/'.$path);
    };
    // Errors not tied to a cart line (e.g. redirected back from checkout).
    $pageErrors = collect($errors->getMessages())->reject(fn ($messages, $key) => str_starts_with($key, 'item_'))->flatten();
@endphp
@section('content')
<section class="cart-page">
    <div class="container">
        <header class="cart-header">
            <h1 class="cart-title">Your cart</h1>
            @if($items->isNotEmpty())
                <span class="cart-count">{{ $count }} {{ Str::plural('item', $count) }}</span>
            @endif
        </header>

        @if(session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @foreach($pageErrors as $message)
            <div class="alert alert-danger" role="alert">{{ $message }}</div>
        @endforeach

        @if($items->isEmpty())
            <div class="cart-empty">
                <span class="cart-empty__icon" aria-hidden="true"><i class="fas fa-shopping-cart"></i></span>
                <h2 class="cart-empty__title">Your cart is empty</h2>
                <p class="cart-empty__text">Browse the shop and add items to see them here.</p>
                <a class="btn btn-primary-custom cart-empty__cta" href="{{ route('shop') }}">Continue shopping</a>
            </div>
        @else
            <div class="row g-4">
                <div class="col-lg-8">
                    <ul class="cart-items" aria-label="Items in your cart">
                        @foreach($items as $item)
                            @php
                                $line = $lines[$item->id];
                                $product = $item->product;
                                $maxQty = max(1, min(\App\Services\CartTotals::MAX_QTY_PER_ITEM, $line['stock']));
                                $issueText = match ($line['issue']) {
                                    'unavailable' => 'This product is no longer available. Please remove it.',
                                    'needs_option' => 'Please choose an option for this product.',
                                    'option_unavailable' => 'This option is no longer available. Please remove it.',
                                    'insufficient', 'insufficient_option' => $line['stock'] < 1 ? 'Out of stock. Please remove it.' : "Only {$line['stock']} left in stock. Please reduce the quantity.",
                                    default => null,
                                };
                                $rowError = $errors->first('item_'.$item->id) ?: $issueText;
                            @endphp
                            <li class="cart-item {{ $rowError ? 'cart-item--issue' : '' }}">
                                <a class="cart-item__image" href="{{ route('product.show', $product) }}" tabindex="-1" aria-hidden="true">
                                    <img src="{{ $imageUrl($product) }}" alt="" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('assets/assets/products/placeholder.svg') }}'">
                                </a>

                                <div class="cart-item__info">
                                    <a class="cart-item__name" href="{{ route('product.show', $product) }}">{{ $product->name }}</a>
                                    <div class="cart-item__meta">
                                        @if($item->variant)
                                            <span>{{ $item->variant->label }}</span>
                                        @else
                                            <span>{{ rtrim(rtrim(number_format((float) $product->unit_amount, 2), '0'), '.') }} {{ $product->unit }}</span>
                                        @endif
                                        <span aria-hidden="true">·</span>
                                        <span>{{ $money($line['unit_price']) }} each</span>
                                    </div>
                                    @if($rowError)
                                        <p class="cart-item__issue" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> {{ $rowError }}</p>
                                    @elseif($line['stock'] <= 5)
                                        <p class="cart-item__stock cart-item__stock--low">Only {{ $line['stock'] }} left</p>
                                    @else
                                        <p class="cart-item__stock">In stock</p>
                                    @endif
                                </div>

                                <div class="cart-item__actions">
                                    @if($line['issue'] === 'needs_option')
                                        <a class="cart-item__choose" href="{{ route('product.show', $product) }}">Choose option</a>
                                    @elseif(! in_array($line['issue'], ['unavailable', 'option_unavailable'], true))
                                        <form class="cart-qty" method="POST" action="{{ route('cart.update', $item) }}" data-cart-qty>
                                            @csrf @method('PATCH')
                                            <button type="button" class="cart-qty__btn" data-step="-1" aria-label="Decrease quantity of {{ $product->name }}" @disabled($item->qty <= 1)>−</button>
                                            <input class="cart-qty__input" type="number" name="qty" value="{{ $item->qty }}" min="1" max="{{ $maxQty }}" inputmode="numeric" aria-label="Quantity of {{ $product->name }}">
                                            <button type="button" class="cart-qty__btn" data-step="1" aria-label="Increase quantity of {{ $product->name }}" @disabled($item->qty >= $maxQty)>+</button>
                                        </form>
                                    @endif
                                    <div class="cart-item__total">{{ $money($line['line_total']) }}</div>
                                    <form method="POST" action="{{ route('cart.remove', $item) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="cart-remove" aria-label="Remove {{ $product->name }} from cart"><i class="far fa-trash-alt" aria-hidden="true"></i> Remove</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <a class="cart-continue" href="{{ route('shop') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Continue shopping</a>
                </div>

                <div class="col-lg-4">
                    <aside class="cart-summary" aria-label="Order summary">
                        <h2 class="cart-summary__title">Order summary</h2>
                        <dl class="cart-summary__rows">
                            <div><dt>Subtotal ({{ $count }} {{ Str::plural('item', $count) }})</dt><dd>{{ $money($subtotal) }}</dd></div>
                            <div><dt>GST (9%)</dt><dd>{{ $money($gst) }}</dd></div>
                            <div><dt>Delivery</dt><dd class="text-muted">Calculated at checkout</dd></div>
                            <div class="cart-summary__total"><dt>Estimated total</dt><dd>{{ $money($total) }}</dd></div>
                        </dl>
                        @if($has_issues)
                            <p class="cart-summary__blocked" role="alert">Fix the items marked in your cart to continue.</p>
                            <span class="btn btn-primary-custom w-100 disabled" aria-disabled="true">Proceed to checkout</span>
                        @else
                            <a class="btn btn-primary-custom w-100" href="{{ route('checkout') }}">Proceed to checkout</a>
                        @endif
                        <p class="cart-summary__note"><i class="fas fa-lock" aria-hidden="true"></i> Secure payment with PayPal</p>
                    </aside>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
    // Stepper buttons and typed quantities submit the row's form; without JS, Enter still submits.
    document.querySelectorAll('[data-cart-qty]').forEach((form) => {
        const input = form.querySelector('input[name="qty"]');
        const submit = () => {
            const value = Math.min(Math.max(parseInt(input.value, 10) || 1, 1), parseInt(input.max, 10));
            if (String(value) !== input.defaultValue) {
                input.value = value;
                form.requestSubmit();
            } else {
                input.value = value;
            }
        };
        form.querySelectorAll('[data-step]').forEach((button) => button.addEventListener('click', () => {
            input.value = (parseInt(input.value, 10) || 1) + parseInt(button.dataset.step, 10);
            submit();
        }));
        input.addEventListener('change', submit);
    });
</script>
@endpush
