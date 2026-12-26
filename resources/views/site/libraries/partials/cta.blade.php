{{-- Bottom CTA band: students → WhatsApp help, owners → register. Optional $cityName. --}}
@php
    $ctaWa = rawurlencode('Hello Libraro, I am a student looking for a study library seat' . (!empty($cityName) ? ' in ' . $cityName : '') . '. Please help me.');
@endphp
<section class="lib-seo-section">
    <div class="container">
        <div class="lib-seo-cta">
            <div class="lib-seo-cta-box student">
                <span class="lib-seo-cta-icon" aria-hidden="true"><i class="fa-solid fa-user-graduate"></i></span>
                <div>
                    <h2>Need a study seat{{ !empty($cityName) ? ' in ' . $cityName : '' }}?</h2>
                    <p>Tell us your area and timing. We will help you find a library with a free seat.</p>
                </div>
                <a class="lib-seo-cta-btn wa" href="https://api.whatsapp.com/send?phone=918114479678&text={{ $ctaWa }}" target="_blank" rel="noopener noreferrer">
                    <i class="fa-brands fa-whatsapp"></i> WhatsApp us
                </a>
            </div>
            <div class="lib-seo-cta-box owner">
                <span class="lib-seo-cta-icon" aria-hidden="true"><i class="fa-solid fa-building-columns"></i></span>
                <div>
                    <h2>Own a library?</h2>
                    <p>List your library on Libraro and manage seats, fees and attendance in one place.</p>
                </div>
                <a class="lib-seo-cta-btn" href="{{ route('register') }}">
                    List your library <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</section>
