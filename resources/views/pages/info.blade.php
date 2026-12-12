@extends('layouts.app')
@section('title', $page['title'] . ' | ' . config('app.name', 'Gosgmart'))
@section('content')
<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4 p-md-5">
                    <h1 class="fw-bold mb-3">{{ $page['title'] }}</h1>
                    <p class="text-muted mb-4">{{ $page['intro'] }}</p>

                    @if(isset($page['faqs']))
                        <div class="accordion" id="storeFaq">
                            @foreach($page['faqs'] as $faq)
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="faq-heading-{{ $loop->index }}">
                                        <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq-answer-{{ $loop->index }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="faq-answer-{{ $loop->index }}">
                                            {{ $faq['question'] }}
                                        </button>
                                    </h2>
                                    <div id="faq-answer-{{ $loop->index }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" aria-labelledby="faq-heading-{{ $loop->index }}" data-bs-parent="#storeFaq">
                                        <div class="accordion-body text-muted">{{ $faq['answer'] }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @elseif(!empty($page['contact']))
                        <div class="row g-4">
                            <div class="col-md-4">
                                <h2 class="h5 fw-bold"><i class="fas fa-map-marker-alt text-primary me-2" aria-hidden="true"></i>Address</h2>
                                <p class="text-muted mb-0">3007 UBI RD 1,<br>#06-428, S408701</p>
                            </div>
                            <div class="col-md-4">
                                <h2 class="h5 fw-bold"><i class="fas fa-phone-alt text-primary me-2" aria-hidden="true"></i>Phone</h2>
                                <a href="tel:+6588212377">+65 88212377</a>
                            </div>
                            <div class="col-md-4">
                                <h2 class="h5 fw-bold"><i class="fas fa-envelope text-primary me-2" aria-hidden="true"></i>Email</h2>
                                <a href="mailto:amrealestatein@gmail.com">amrealestatein@gmail.com</a>
                            </div>
                        </div>
                    @else
                        @foreach($page['sections'] as $section)
                            <section class="mb-4">
                                <h2 class="h4 fw-bold">{{ $section['title'] }}</h2>
                                <p class="text-muted mb-0">{{ $section['body'] }}</p>
                            </section>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
