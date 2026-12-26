{{--
    Server-rendered library card in the same design as the /search-libraries cards
    (CSS: library-directory-upgrade.css, scoped by .directory-upgrade-wrap).
    Only real data: no default rating, no assumed amenities. Expects $card.
--}}
@php
    // No photo uploaded: show a brand tile with the library's initials (not a stock photo
    // that could be mistaken for the real library). Also used if the photo fails to load.
    $initials = collect(preg_split('/\s+/', trim(preg_replace('/[^\pL\pN\s]/u', ' ', $card->name))))
        ->filter()->reject(fn ($w) => ctype_digit($w))->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'L';
    $tileTones = ['tone-teal', 'tone-navy', 'tone-sky', 'tone-amber'];
    $tone = $tileTones[$card->branch->id % count($tileTones)];
    $amenities = [
        '2' => ['fa-solid fa-snowflake text-info', 'AC'],
        '1' => ['fa-solid fa-wifi text-primary', 'WiFi'],
        '15' => ['fa-solid fa-bolt text-warning', 'Power Backup'],
        '18' => ['fa-solid fa-lock text-secondary', 'Locker'],
        '17' => ['fa-solid fa-droplet text-primary', 'RO Water'],
        '3' => ['fa-solid fa-lightbulb text-warning', 'Desk Lamp'],
    ];
    $chips = collect($amenities)->filter(fn ($a, $id) => in_array((string) $id, $card->features, true))->take(4);
    $waText = rawurlencode('Hello Libraro, I am a student interested in reserving a study seat at ' . $card->name . '. Is a seat available?');
@endphp
<div class="lib-card">
    <div class="lib-img-wrap {{ $card->photo ? '' : 'no-photo' }}">
        <div class="lib-initials-tile {{ $tone }}" aria-hidden="true">
            <span class="lib-initials">{{ $initials }}</span>
            <span class="lib-initials-note"><i class="fa-solid fa-book-open"></i> Photo not added yet</span>
        </div>
        @if($card->has_ac)
            <span class="badge-category-tag tag-verified"><i class="fa-solid fa-snowflake me-1"></i> AC</span>
        @endif
        @if($card->is_24_hours)
            <span class="badge-city-tag"><i class="fa-solid fa-clock me-1"></i> 24 Hours</span>
        @endif
        @if($card->photo)
            <img src="{{ $card->photo }}" alt="{{ $card->name }}" loading="lazy" class="lib-real-photo" onerror="this.parentNode.classList.add('no-photo'); this.remove();">
        @endif
        <div class="lib-photo-scrim"></div>
        @if($card->review_count > 0)
            <span class="badge-rating-tag"><i class="fa-solid fa-star"></i> {{ number_format($card->rating, 1) }}</span>
        @endif
    </div>
    <div class="lib-card-body">
        <a href="{{ $card->url }}" class="lib-title" title="{{ $card->name }}">{{ $card->name }}</a>
        <div class="lib-address" title="{{ $card->address }}">
            <i class="fa-solid fa-location-dot text-danger flex-shrink-0"></i>
            <span class="address-text">{{ $card->address ?: 'Address on request' }}</span>
        </div>
        @if($chips->isNotEmpty())
            <div class="student-amenities-row">
                @foreach($chips as [$icon, $label])
                    <span class="amenity-chip"><i class="{{ $icon }}"></i> {{ $label }}</span>
                @endforeach
            </div>
        @endif
        <div class="student-trust-strip">
            <i class="fa-solid fa-indian-rupee-sign text-success flex-shrink-0"></i>
            <span>{{ $card->min_price ? 'From ₹' . $card->min_price . ' / month' : 'Fees on enquiry' }}</span>
        </div>
        <div class="card-action-bar">
            <a href="{{ $card->url }}" class="btn-view-lib">
                <span>View Library</span> <i class="fa-solid fa-arrow-right"></i>
            </a>
            <a href="tel:+918114479678" class="btn-quick-call" title="Call Libraro: +91-8114479678">
                <i class="fa-solid fa-phone"></i>
            </a>
            <a href="https://api.whatsapp.com/send?phone=918114479678&text={{ $waText }}" target="_blank" rel="noopener noreferrer" class="btn-quick-wa" title="WhatsApp Libraro">
                <i class="fa-brands fa-whatsapp"></i>
            </a>
        </div>
    </div>
</div>
