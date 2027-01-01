{{-- Call icon of a lead: always shown. Who may not see the number gets no number in the page: admin-crm.js asks
     for it (crm.calls.dial) at the tap and opens the dialer. $class, $text (optional label) --}}
@php $seesMobile = \App\Support\LibraryContact::seesMobile(); @endphp
<a href="{{ $seesMobile ? 'tel:+91'.$lead->mobile : '#' }}" role="button" class="{{ $class }}" data-crm-call="{{ $crm['can']['call'] ? 'log' : 'only' }}" @unless($seesMobile) data-crm-dial="{{ route('crm.calls.dial', $lead->id) }}" @endunless title="Call +91 {{ $lead->shown_mobile }}" aria-label="Call {{ $lead->display_name }}"><i class="ci ci-phone"></i>@isset($text)<span>{{ $text }}</span>@endisset</a>
