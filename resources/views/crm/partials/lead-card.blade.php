{{-- One lead in the queue / list. Phones: two round buttons (WhatsApp, Call) + "…", a tap anywhere else opens the lead.
     Wider screens: the full button row at the bottom. --}}
<article class="crm-lead prio-{{ $lead->priority }} {{ $lead->calls_count && ! $lead->next_follow_up_at ? 'is-called' : '' }}" data-lead='@json($lead->sheetData())'>
    <div class="crm-lead__top">
        <x-ui.avatar :name="$lead->display_name" soft class="prio-{{ $lead->priority }}" title="{{ ucfirst($lead->priority) }} lead" />
        <div class="crm-lead__id">
            <a href="{{ route('crm.leads.show', $lead->id) }}" class="crm-lead__title"><span class="ax-lib">{{ $lead->display_name }}</span></a>
            <div class="crm-lead__sub">
                @if(\App\Support\LibraryContact::seesMobile())<a href="tel:+91{{ $lead->mobile }}" class="crm-mono">+91 {{ $lead->mobile }}</a>@else<span class="crm-mono">+91 {{ $lead->shown_mobile }}</span>@endif
                @if($lead->library_name && $lead->contact_name)<span>{{ $lead->contact_name }}</span>@endif
                @php $placeShown = $lead->relationLoaded('libraryInfo') && optional($lead->getRelation('libraryInfo'))->place; @endphp
                @if($placeShown)
                    @if($lead->district)<span>{{ $lead->district }}</span>@endif
                @elseif($lead->city || $lead->district)<span>{{ collect([$lead->city, $lead->district])->filter()->unique(fn ($v) => mb_strtolower(trim($v)))->implode(', ') }}</span>@endif
            </div>
        </div>
        <div class="crm-lead__quick">
            @if($crm['can']['message'])<button type="button" class="crm-round is-wa" data-crm-open="message" data-channel="whatsapp" aria-label="WhatsApp {{ $lead->display_name }}"><i class="ci ci-whatsapp"></i></button>@endif
            @if($crm['can']['dial'])<a href="tel:+91{{ $lead->mobile }}" class="crm-round is-call" data-crm-call aria-label="Call {{ $lead->display_name }}"><i class="ci ci-phone"></i></a>@elseif($crm['can']['call'])<button type="button" class="crm-round" data-crm-open="call" aria-label="Log a call with {{ $lead->display_name }}"><i class="ci ci-clipboard-check"></i></button>@endif
        </div>
    </div>
    @include('crm.partials.library-info', ['class' => 'crm-lead__sub'])
    <div class="crm-lead__chips">
        @include('crm.partials.follow-chip')
        @include('crm.partials.stage-chip')
        @if($lead->source === 'signup' && ! \Illuminate\Support\Str::contains(mb_strtolower($lead->subStage->name ?? ''), 'not paid'))<x-ui.badge tone="orange" pill>Not paid</x-ui.badge>@endif
    </div>
    <div class="crm-lead__last">
        @if($lead->last_called_at)
            <i class="ci ci-phone"></i>
            <span>{{ $lead->lastDisposition->name ?? 'Called' }} · {{ $lead->last_called_at->diffForHumans(null, true, true) }} ago</span>
            <span class="shrink-0 text-label-3">· {{ $lead->calls_count }} {{ \Illuminate\Support\Str::plural('call', $lead->calls_count) }}</span>
        @else
            <i class="ci ci-circle-dot"></i><span>Not called yet · added {{ $lead->created_at->diffForHumans(null, true) }} ago</span>
        @endif
        @if($lead->agent)<span class="crm-lead__agent" title="Assigned to {{ $lead->agent->name }}"><i class="ci ci-user"></i> {{ \Illuminate\Support\Str::before(trim($lead->agent->name), ' ') }}</span>@endif
        <button type="button" class="crm-lead__more" data-crm-lead-menu aria-label="More for {{ $lead->display_name }}"><i class="ci ci-ellipsis"></i></button>
    </div>
    <div class="crm-lead__foot">@include('crm.partials.lead-actions')</div>
</article>
