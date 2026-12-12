@extends('layouts.app')
@section('title', 'Contact Us | ' . config('app.name', 'Gosgmart'))
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/pages.css') }}">
@endpush
@section('content')
<div class="contact-hero">
    <div class="container">
        <h1>Contact Us</h1>
        <p>WE ARE HERE TO HELP YOU</p>
    </div>
</div>
<section class="contact-section-wrapper">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-center">
            <div class="col-lg-7">
                <div class="form-box">
                    <h3>Send Us A <span>Message</span></h3>
                    <form id="contactForm" data-whatsapp-number="{{ $whatsappNumber }}">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="visually-hidden" for="contactName">Full Name</label>
                                <input class="form-control-custom" id="contactName" name="name" type="text" placeholder="Full Name" maxlength="100" required>
                            </div>
                            <div class="col-md-6">
                                <label class="visually-hidden" for="contactEmail">Email Address</label>
                                <input class="form-control-custom" id="contactEmail" name="email" type="email" placeholder="Email Address" maxlength="254" required>
                            </div>
                        </div>
                        <label class="visually-hidden" for="contactPhone">Phone Number</label>
                        <div class="input-group">
                            <span class="input-group-text">+65</span>
                            <input class="form-control-custom" id="contactPhone" name="phone" type="tel" placeholder="8-digit Singapore number" maxlength="8" pattern="[0-9]{8}" inputmode="numeric" autocomplete="tel-national">
                        </div>
                        <label class="visually-hidden" for="contactMessage">Message</label>
                        <textarea class="form-control-custom" id="contactMessage" name="message" rows="5" placeholder="How can we help you?" maxlength="3000" required></textarea>
                        <button class="submit-btn" type="submit"><i class="fab fa-whatsapp me-2" aria-hidden="true"></i>Send to WhatsApp</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-5 ps-lg-5">
                <div class="info-box">
                    <h3>Reach Out <span>Directly</span></h3>
                    <div class="contact-detail-item">
                        <span class="contact-icon-wrapper"><i class="fas fa-phone-alt" aria-hidden="true"></i></span>
                        <div class="contact-detail-content"><h6>PHONE</h6><p><a href="tel:{{ $phone }}">{{ $phone }}</a></p></div>
                    </div>
                    <div class="contact-detail-item">
                        <span class="contact-icon-wrapper"><i class="fas fa-envelope" aria-hidden="true"></i></span>
                        <div class="contact-detail-content"><h6>EMAIL</h6><p><a href="mailto:{{ $email }}">{{ $email }}</a></p></div>
                    </div>
                    <div class="contact-detail-item">
                        <span class="contact-icon-wrapper"><i class="fas fa-map-marker-alt" aria-hidden="true"></i></span>
                        <div class="contact-detail-content"><h6>OFFICE</h6><p>{{ $address }}</p></div>
                    </div>
                    <a class="whatsapp-btn" href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener noreferrer">
                        <span class="whatsapp-content"><strong>Instant Chat?</strong><span>WhatsApp us for quick support</span></span>
                        <span class="whatsapp-icon"><i class="fab fa-whatsapp" aria-hidden="true"></i></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
<script>
document.getElementById('contactForm').addEventListener('submit', function (event) {
    event.preventDefault();
    const form = event.currentTarget;
    const formData = new FormData(form);
    const phone = String(formData.get('phone') || '').trim();
    const message = [
        'Hello! I am contacting you from the website.',
        '',
        `*Name:* ${String(formData.get('name') || '').trim()}`,
        `*Email:* ${String(formData.get('email') || '').trim()}`,
        ...(phone ? [`*Phone:* +65 ${phone}`] : []),
        '',
        '*Message:*',
        String(formData.get('message') || '').trim(),
    ].join('\n');
    const url = `https://wa.me/${form.dataset.whatsappNumber}?text=${encodeURIComponent(message)}`;
    window.open(url, '_blank', 'noopener,noreferrer');
    form.reset();
});
</script>
@endsection
