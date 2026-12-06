{{--
    Shared look of every receipt PDF (dompdf: tables, no flex / grid). Include it in <head> for the styles
    (part 'style') and at the top of <body> for the brand band (part 'band').

    band: $brandName, $brandLines (array of small lines), $brandLogo (public path or ''), $docTitle, $docNo, $docDate
--}}
@if(($part ?? '') === 'style')
<style>
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 10px; line-height: 1.45; color: #1e293b; }
    table { border-collapse: collapse; width: 100%; }
    td, th { vertical-align: top; }

    /* brand band */
    .rc-band { background: #1d3c86; color: #fff; padding: 26px 36px 22px; }
    .rc-logo { width: 56px; height: 56px; border-radius: 14px; background: #fff; text-align: center; overflow: hidden; }
    .rc-logo img { width: 56px; height: 56px; }
    .rc-logo-t { font-size: 24px; font-weight: bold; line-height: 56px; color: #1d3c86; }
    .rc-brand { padding-left: 14px; }
    .rc-brand-n { font-size: 17px; font-weight: bold; color: #fff; line-height: 1.2; }
    .rc-brand-l { font-size: 8.5px; color: #c9d6f3; margin-top: 2px; }
    .rc-doc { text-align: right; }
    .rc-doc-t { font-size: 17px; font-weight: bold; letter-spacing: 3px; color: #fff; }
    .rc-doc-m { font-size: 8.5px; color: #c9d6f3; margin-top: 4px; }
    .rc-doc-m b { color: #fff; }
    .rc-accent { height: 4px; background: #38bdf8; }

    .rc-page { padding: 22px 36px 90px; }

    /* summary boxes */
    .rc-kpis td { padding: 0 5px; width: 25%; }
    .rc-kpis td:first-child { padding-left: 0; }
    .rc-kpis td:last-child { padding-right: 0; }
    .rc-kpi { border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px; background: #fff; }
    .rc-kpi.is-main { background: #eef3fc; border-color: #c9d6f3; }
    .rc-kpi-l { font-size: 7.5px; letter-spacing: 1.2px; text-transform: uppercase; color: #64748b; font-weight: bold; }
    .rc-kpi-v { font-size: 12px; font-weight: bold; color: #0f172a; margin-top: 3px; }
    .rc-kpi.is-main .rc-kpi-v { font-size: 15px; color: #1d3c86; }
    .rc-stamp { display: inline-block; padding: 3px 9px; border-radius: 99px; font-size: 9px; font-weight: bold; letter-spacing: 1px; margin-top: 3px; }
    .rc-stamp.is-paid { background: #dcfce7; color: #15803d; }
    .rc-stamp.is-due { background: #fef3c7; color: #b45309; }

    /* cards */
    .rc-gap { height: 14px; }
    .rc-cols td.rc-col { width: 50%; padding: 0 7px; }
    .rc-cols td.rc-col:first-child { padding-left: 0; }
    .rc-cols td.rc-col:last-child { padding-right: 0; }
    .rc-card { border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; }
    .rc-h { font-size: 8px; letter-spacing: 1.6px; text-transform: uppercase; color: #1d3c86; font-weight: bold; margin-bottom: 7px; }
    .rc-big { font-size: 13px; font-weight: bold; color: #0f172a; margin-bottom: 4px; }
    .rc-kv td { padding: 3px 0; font-size: 9.5px; }
    .rc-kv td.k { color: #64748b; width: 42%; }
    .rc-kv td.v { color: #0f172a; text-align: right; font-weight: bold; }

    /* line items */
    .rc-items { border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; }
    .rc-items th { background: #f1f5f9; color: #475569; font-size: 7.5px; letter-spacing: 1.2px; text-transform: uppercase; text-align: left; padding: 8px 14px; }
    .rc-items th.r, .rc-items td.r { text-align: right; }
    .rc-items td { padding: 8px 14px; border-top: 1px solid #eef2f7; font-size: 10px; color: #1e293b; }
    .rc-items td small { display: block; color: #64748b; font-size: 8.5px; }
    .rc-items tr.is-sub td { color: #64748b; }
    .rc-items tr.is-total td { background: #eef3fc; font-weight: bold; color: #1d3c86; font-size: 11px; }
    .rc-items tr.is-paid td.r { color: #15803d; font-weight: bold; }
    .rc-items tr.is-bal td { font-weight: bold; font-size: 11.5px; border-top: 1.5px solid #cbd5e1; }
    .rc-items tr.is-bal.is-due td.r { color: #be123c; }
    .rc-items tr.is-bal.is-clear td.r { color: #15803d; }
    .rc-neg { color: #be123c; }

    /* history */
    .rc-hist th { font-size: 7.5px; letter-spacing: 1.2px; text-transform: uppercase; color: #64748b; text-align: left; padding: 6px 8px; border-bottom: 1px solid #e2e8f0; }
    .rc-hist td { padding: 6px 8px; font-size: 9.5px; border-bottom: 1px solid #f1f5f9; }
    .rc-hist tr.z td { background: #f8fafc; }
    .rc-hist .r { text-align: right; }
    .rc-pill { display: inline-block; padding: 1px 7px; border-radius: 99px; background: #eef2ff; color: #3730a3; font-size: 8px; font-weight: bold; }
    .green { color: #15803d; font-weight: bold; }
    .red { color: #be123c; font-weight: bold; }

    /* notes + footer */
    .rc-notes { font-size: 8.5px; color: #64748b; }
    .rc-notes ul { margin: 4px 0 0; padding-left: 14px; }
    .rc-notes li { margin-bottom: 2px; }
    .rc-thanks { font-size: 12px; font-weight: bold; color: #1d3c86; text-align: right; }
    .rc-thanks small { display: block; font-size: 8.5px; font-weight: normal; color: #64748b; }
    .rc-foot { position: fixed; left: 0; right: 0; bottom: 0; padding: 10px 36px 14px; border-top: 1px solid #e2e8f0; background: #f8fafc; font-size: 8px; color: #64748b; }
    .rc-foot b { color: #1d3c86; }
    .rc-avoid { page-break-inside: avoid; }
</style>
@elseif(($part ?? '') === 'band')
@php
    $rcLogoPath = !empty($brandLogo) ? public_path($brandLogo) : '';
    $rcLogo = $rcLogoPath && is_file($rcLogoPath) ? base64_encode(file_get_contents($rcLogoPath)) : '';
    $rcMime = $rcLogo ? (@mime_content_type($rcLogoPath) ?: 'image/png') : 'image/png';
@endphp
<div class="rc-band">
    <table>
        <tr>
            <td style="width:56px;">
                <div class="rc-logo">
                    @if($rcLogo)
                        <img src="data:{{ $rcMime }};base64,{{ $rcLogo }}" alt="">
                    @else
                        <div class="rc-logo-t">{{ strtoupper(mb_substr(trim($brandName ?? '') ?: 'L', 0, 1)) }}</div>
                    @endif
                </div>
            </td>
            <td class="rc-brand">
                <div class="rc-brand-n">{{ mb_strtoupper($brandName ?? '') }}</div>
                @foreach(array_filter($brandLines ?? []) as $line)
                    <div class="rc-brand-l">{{ $line }}</div>
                @endforeach
            </td>
            <td class="rc-doc" style="width:42%;">
                <div class="rc-doc-t">{{ $docTitle }}</div>
                <div class="rc-doc-m">No. <b>{{ $docNo }}</b></div>
                <div class="rc-doc-m">Date <b>{{ $docDate }}</b></div>
            </td>
        </tr>
    </table>
</div>
<div class="rc-accent"></div>
@endif
