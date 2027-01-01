<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Renew your Libraro plan</title>
</head>
@php
    // the button below carries the link, so the bare link line of the text is left out; *stars* become bold
    $text = trim(preg_replace("/\n{3,}/", "\n\n", str_replace($loginUrl, '', str_replace("\r", '', $body))));
    $html = nl2br(preg_replace('/\*([^*\n]+)\*/', '<strong>$1</strong>', e($text)));
@endphp
<body style="margin:0;padding:0;background-color:#f0f3fb;font-family:Arial,Helvetica,sans-serif;">
    <div style="max-width:600px;margin:0 auto;padding:24px 12px;">
        <div style="background-color:#18225F;border-radius:12px 12px 0 0;padding:20px 28px;color:#ffffff;font-size:22px;font-weight:bold;">Libraro</div>
        <div style="background-color:#ffffff;border-radius:0 0 12px 12px;padding:28px;color:#333333;font-size:16px;line-height:26px;">
            <div>{!! $html !!}</div>
            <p style="margin:28px 0 0;"><a href="{{ $loginUrl }}" style="display:inline-block;padding:12px 28px;background-color:#18225F;color:#ffffff;font-size:16px;font-weight:bold;text-decoration:none;border-radius:8px;">Log in and renew</a></p>
        </div>
        <p style="margin:16px 0 0;text-align:center;color:#6b7690;font-size:13px;line-height:20px;">You get this e-mail because your library is registered on Libraro.</p>
    </div>
</body>
</html>
