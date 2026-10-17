<div class="contact-hero">
    <h1>
        <span class="c-icon headset">
            <i class="ph ph-headset"></i>
        </span>
        Get in Touch
    </h1>
    <p>We are here to help with anything you need for Successworks.</p>
</div>

<div class="c-section-hd">
    <span class="c-section-icon">
        <i class="ph ph-buildings"></i>
    </span>
    <h2>Business Contact</h2>
    <div class="line"></div>
</div>

<div class="contact-grid">
    <div class="c-card">
        <div class="c-icon user">
            <i class="ph ph-user"></i>
        </div>
        <div>
            <div class="c-label">Contact Person</div>
            <div class="c-value">{{ $contact['name'] }}</div>
        </div>
    </div>

    <div class="c-card">
        <div class="c-icon phone">
            <i class="ph ph-phone"></i>
        </div>
        <div>
            <div class="c-label">Phone Number</div>
            <div class="c-value">
                <a href="tel:+91{{ $contact['phone'] }}">+91 {{ $contact['phone'] }}</a>
            </div>
        </div>
    </div>

    <div class="c-card">
        <div class="c-icon email">
            <i class="ph ph-envelope"></i>
        </div>
        <div>
            <div class="c-label">Email Address</div>
            <div class="c-value">
                <a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>
            </div>
        </div>
    </div>

    <div class="c-card">
        <div class="c-icon whatsapp">
            <i class="ph-fill ph-whatsapp-logo"></i>
        </div>
        <div>
            <div class="c-label">WhatsApp Support</div>
            <div class="c-value">
                <a href="https://wa.me/91{{ $contact['phone'] }}" target="_blank">Chat with us</a>
            </div>
            <div class="c-quick-actions">
                <a class="c-btn c-btn-success" href="https://wa.me/91{{ $contact['phone'] }}" target="_blank">
                    <i class="ph-fill ph-whatsapp-logo" style="font-size: 15px;"></i> WhatsApp
                </a>
            </div>
        </div>
    </div>
</div>

<div class="c-section-hd">
    <span class="c-section-icon">
        <i class="ph ph-map-pin"></i>
    </span>
    <h2>Office Location</h2>
    <div class="line"></div>
</div>

<div class="c-full">
    <div class="c-icon map">
        <i class="ph ph-map-trifold"></i>
    </div>
    <div>
        <div class="c-label">Office Address</div>
        <div class="c-value" style="line-height: 1.6;">
            {{ $contact['address'] }}
        </div>
    </div>
</div>

<div class="map-card">
    <iframe
        src="https://www.google.com/maps?q={{ $mapQuery }}&output=embed"
        allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
    </iframe>
</div>
