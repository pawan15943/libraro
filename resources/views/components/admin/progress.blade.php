{{-- <x-admin.progress :value="64" thin /> (0–100) --}}
@props(['value' => 0, 'thin' => false])
<div {{ $attributes->class(['ax-progress', 'ax-progress--thin' => $thin]) }} role="progressbar" aria-valuenow="{{ (int) $value }}" aria-valuemin="0" aria-valuemax="100">
    <div class="ax-progress__bar" style="width:{{ max(0, min(100, (float) $value)) }}%"></div>
</div>
