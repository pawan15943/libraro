{{-- Hub: what is left before the library is active, in the owner's own order. Needs $library, $setupSteps, $isSuper --}}
@php
    $b = $setupSteps['branch_id'];
    $steps = [
        ['verified', 'E-mail verified', 'The owner gets a 6-digit code by e-mail.'],
        ['paid', 'Plan & payment', 'A paid plan that is running today.'],
        ['branch', 'Branch, seats & plans', 'Seats, opening hours and the 1 MONTH plan.'],
        ['floor', 'Floors (optional)', 'Seat numbers of each floor. Can be added any time.'],
        ['shifts', 'Shifts & prices', 'Timings and the 1-month price.'],
        ['active', 'Active', 'Done on its own after the last step. The owner gets a mail.'],
    ];
    $now = collect($steps)->first(fn ($s) => $s[0] !== 'floor' && ! $setupSteps[$s[0]])[0]; // floors never hold the set-up up
    $doneCount = collect($steps)->filter(fn ($s) => $s[0] !== 'floor' && $setupSteps[$s[0]])->count();
@endphp
<x-admin.card title="Library set-up" :subtitle="$doneCount . ' of ' . (count($steps) - 1) . ' steps done. The same steps the owner follows.'" icon="list-checks" icon-tone="teal">
    <ol class="ax-setup">
        @foreach($steps as $i => [$key, $label, $text])
            <li class="{{ $setupSteps[$key] ? 'is-done' : ($key === $now ? 'is-now' : '') }}" @if($key === $now) aria-current="step" @endif>
                <span class="ax-setup__n">@if($setupSteps[$key])<x-admin.icon name="check" size="sm" />@else{{ $i + 1 }}@endif</span>
                <div class="ax-setup__txt"><p class="ax-ttl">{{ $label }}</p><p class="ax-small">{{ $text }}</p></div>
                @if($key === 'floor' && $b && ! $setupSteps['floor'])
                    <div class="ax-setup__act">@can('has-permission', 'edit-branches')<x-admin.button variant="secondary" size="sm" icon="layers" :href="route('library.branch.seatHour', $b) . '#floors'">Add floors</x-admin.button>@endcan</div>
                @endif
                @if($key === $now)
                    <div class="ax-setup__act">
                        @if($key === 'verified')
                            @can('has-permission', 'edit-libraries')<form method="POST" action="{{ route('library.verify.otp') }}" class="ax-setup__otp">
                                @csrf
                                <input type="hidden" name="library_id" value="{{ $library->id }}">
                                <input type="text" name="email_otp" maxlength="6" inputmode="numeric" autocomplete="off" required class="ax-input @error('email_otp') is-invalid @enderror" placeholder="6-digit code" aria-label="Verification code">
                                <x-admin.button type="submit" size="sm" icon="check">Verify</x-admin.button>
                            </form>@endcan
                            @can('has-permission', 'edit-libraries')<form method="POST" action="{{ route('library.manage.sendVerification', $library->id) }}">@csrf<x-admin.button type="submit" variant="secondary" size="sm" icon="send">Send a new code</x-admin.button></form>@endcan
                            @error('email_otp')<span class="ax-help ax-help--error" style="flex-basis:100%">{{ $message }}</span>@enderror
                        @elseif($key === 'paid')
                            @if(Gate::allows('has-permission', ['manage-library-payments']))<x-admin.button size="sm" icon="credit-card" :href="route('library.payment', $library->id)">Record payment</x-admin.button>
                            @else<span class="ax-small">Someone with payment access records it.</span>@endif
                        @elseif($key === 'branch')
                            @can('has-permission', 'add-branches')<x-admin.button size="sm" icon="plus" :href="route('library.branch.create', $library->id)">Add branch</x-admin.button>@endcan
                        @elseif($key === 'shifts')
                            @can('has-permission', 'manage-branch-plans')<x-admin.button size="sm" icon="clock" :href="route('library.branch.plantypes', $b)">Add shifts</x-admin.button>@endcan
                        @elseif(Gate::allows('has-permission', ['change-library-status']))
                            <form method="POST" action="{{ route('library.manage.status', $library->id) }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="status" value="1"><input type="hidden" name="library_type" value="{{ $library->library_type }}">
                                <x-admin.button type="submit" size="sm" icon="toggle-right">Make active</x-admin.button>
                            </form>
                        @endif
                    </div>
                @endif
            </li>
        @endforeach
    </ol>
</x-admin.card>
