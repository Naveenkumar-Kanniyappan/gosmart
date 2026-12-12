@extends('layouts.app')
@section('title', 'Contact Us | ' . config('app.name', 'Gosgmart'))
@push('styles')
<style>
    :root {
        --theme-blue: var(--primary-color);
        --theme-green: #25d366;
        --bg-color: #faf7f2;
    }
    body { background-color: var(--bg-color); }
    .contact-hero {
        background: linear-gradient(rgba(10, 25, 47, .7), rgba(10, 25, 47, .9)), url('{{ asset('assets/assets/banner 1.png') }}') center/cover;
        color: white;
        padding: 120px 0;
        text-align: center;
        margin-bottom: 60px;
    }
    .contact-hero h1 { font-weight: 700; font-size: clamp(2.4rem, 5vw, 3.5rem); margin-bottom: 10px; text-shadow: 2px 2px 4px rgba(0,0,0,.5); }
    .contact-hero p { font-size: 1rem; letter-spacing: 2px; text-transform: uppercase; font-weight: 600; text-shadow: 1px 1px 2px rgba(0,0,0,.5); }
    .contact-section-wrapper { padding-bottom: 80px; }
    .form-box { background: #fff; border-radius: 30px; padding: clamp(24px, 5vw, 50px); box-shadow: 0 20px 50px rgba(0,0,0,.05); }
    .form-box h3, .info-box h3 { font-weight: 700; color: var(--theme-blue); margin-bottom: 30px; font-size: 1.8rem; }
    .form-box h3 span, .info-box h3 span { color: var(--theme-blue); }
    .form-control-custom { display: block; width: 100%; margin-bottom: 20px; padding: 15px 20px; border: 0; border-radius: 10px; background: #f8f9fa; color: #495057; font-size: .95rem; }
    .form-control-custom::placeholder { color: #adb5bd; }
    .form-control-custom:focus { outline: none; box-shadow: 0 0 0 2px rgba(27,75,110,.2); }
    .form-box .input-group { margin-bottom: 20px; }
    .form-box .input-group .form-control-custom { margin-bottom: 0; }
    .submit-btn { width: 100%; border: 0; border-radius: 10px; padding: 15px; background: var(--theme-blue); color: white; font-weight: 600; transition: all .3s ease; }
    .submit-btn:hover { background: var(--primary-color); color: white; }
    .info-box { padding: 20px 0; }
    .info-box h3 { margin-bottom: 40px; }
    .contact-detail-item { display: flex; align-items: center; margin-bottom: 30px; }
    .contact-icon-wrapper { width: 50px; height: 50px; display: flex; justify-content: center; align-items: center; flex: 0 0 50px; margin-right: 20px; border-radius: 12px; background: rgba(var(--primary-color-rgb),.15); color: var(--theme-blue); font-size: 1.2rem; }
    .contact-detail-content h6 { margin-bottom: 5px; color: #888; font-size: .75rem; font-weight: 600; letter-spacing: 1px; text-transform: uppercase; }
    .contact-detail-content p { margin-bottom: 0; color: var(--theme-blue); font-size: 1.05rem; font-weight: 700; }
    .contact-detail-content a { color: inherit; text-decoration: none; }
    .whatsapp-btn { display: flex; justify-content: space-between; align-items: center; margin-top: 40px; padding: 20px; border-radius: 15px; background: var(--theme-green); color: white; text-decoration: none; box-shadow: 0 10px 20px rgba(37,211,102,.2); transition: all .3s ease; }
    .whatsapp-btn:hover { transform: translateY(-3px); color: white; box-shadow: 0 15px 25px rgba(37,211,102,.3); }
    .whatsapp-content strong { display: block; margin-bottom: 5px; font-size: 1.1rem; }
    .whatsapp-content span { font-size: .85rem; opacity: .9; }
    .whatsapp-icon { font-size: 2rem; }
</style>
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
        <div class="row g-5 align-items-center">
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
