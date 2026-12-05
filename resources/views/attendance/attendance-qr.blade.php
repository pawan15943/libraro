@extends('layouts.library')

@section('title', __('Student Attendance Kiosk'))

@section('content')
<script src="https://unpkg.com/@lottiefiles/dotlottie-wc@0.8.11/dist/dotlottie-wc.js" type="module"></script>
<link rel="stylesheet" href="{{ asset('public/css/attendance-kiosk.css') }}?v={{ @filemtime(public_path('css/attendance-kiosk.css')) }}">

<div class="attendance-kiosk-module kq-clean" id="kioskRoot">

    {{-- QR / Scanner switch --}}
    <div class="kiosk-tab-wrapper">
        <div class="kiosk-tab-nav" role="tablist">
            <button class="kiosk-tab-btn active" data-bs-toggle="pill" data-bs-target="#qrTab" id="stopScanner" type="button" role="tab">
                <i class="fa-solid fa-qrcode"></i><span>{{ __('QR Code') }}</span>
            </button>
            <button class="kiosk-tab-btn" data-bs-toggle="pill" data-bs-target="#scannerTab" id="startScanner" type="button" role="tab">
                <i class="fa-solid fa-camera"></i><span>{{ __('Scanner') }}</span>
            </button>
        </div>
    </div>

    <div class="tab-content">

        {{-- QR: learners scan this from their phone (refreshes every 30s) --}}
        <div class="tab-pane fade show active" id="qrTab" role="tabpanel">
            <div class="kiosk-card-body">
                <h5 class="kiosk-card-title">{{ __('Scan to mark attendance') }}</h5>
                <div class="qr-frame-wrapper">
                    <img id="qrImg" class="qr-img-tag" alt="{{ __('Loading Attendance QR Code...') }}">
                </div>
                <ol class="kq-steps">
                    <li><b>1</b>{{ __('Open camera') }}</li>
                    <li><b>2</b>{{ __('Scan QR') }}</li>
                    <li><b>3</b>{{ __('Attendance marked') }}</li>
                </ol>

                {{-- Fixed QR poster: print once and stick in the library (never expires) --}}
                <div class="kq-print">
                    <span><i class="fa-solid fa-thumbtack"></i> {{ __('Fixed QR') }}</span>
                    <a href="{{ route('attendance.qrcode.poster', ['download' => 1]) }}" class="kq-btn noLoader"><i class="fa-solid fa-download"></i> {{ __('Download poster') }}</a>
                    <a href="{{ route('attendance.qrcode.poster') }}" target="_blank" class="kq-btn noLoader"><i class="fa-solid fa-print"></i> {{ __('Print') }}</a>
                </div>
            </div>
        </div>

        {{-- Scanner: staff scans the learner ID card with this device camera --}}
        <div class="tab-pane fade" id="scannerTab" role="tabpanel">
            <div class="kiosk-card-body">
                <h5 class="kiosk-card-title">{{ __('Show your ID card to the camera') }}</h5>

                <div class="scanner-viewport-box">
                    <div id="scanner-wrapper"><div id="reader"></div></div>
                    <div class="scanner-reticle-overlay" id="scannerReticle"><div class="laser-scan-line"></div></div>
                </div>

                <div id="successAnimation" style="display:none; text-align:center;" class="mb-3">
                    <dotlottie-wc src="https://lottie.host/79d3a6d1-4651-47a2-8204-6780dff68b52/BS5YmTvc3K.lottie" style="width: 260px; margin: 0 auto;" autoplay loop></dotlottie-wc>
                </div>
                <div id="failedAnimation" style="display:none; text-align:center;" class="mb-3">
                    <dotlottie-wc src="https://lottie.host/b8f1b3ee-de1b-4b39-ba80-4f3bc61b8f6b/GWE4EE0dMM.lottie" style="width: 260px; margin: 0 auto;" autoplay loop></dotlottie-wc>
                </div>
                <div id="errorAnimation" style="display:none; text-align:center;" class="mb-3">
                    <dotlottie-wc src="https://lottie.host/767cd45c-30a6-4317-b53b-e756f423efd8/7B9WsqgVFT.lottie" style="width: 260px; margin: 0 auto;" autoplay loop></dotlottie-wc>
                </div>

                <div id="scanMsg" class="scan-feedback-banner waiting">
                    <i class="fa-solid fa-camera me-1"></i> {{ __('Waiting for ID Card scan...') }}
                </div>

                <ol class="kq-steps">
                    <li><b>1</b>{{ __('Allow camera') }}</li>
                    <li><b>2</b>{{ __('Show ID card') }}</li>
                    <li><b>3</b>{{ __('Attendance marked') }}</li>
                </ol>
            </div>
        </div>

    </div>
</div>

<!-- Dependencies -->
<script src="https://unpkg.com/html5-qrcode"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>
    /* ====================================================================
       1. AUDIO FEEDBACK (scanner)
       ==================================================================== */
    const audioSuccess = new Audio("{{ asset('public/audio/success.mp3') }}");
    const audioExpired = new Audio("{{ asset('public/audio/expired.mp3') }}");
    const audioError = new Audio("{{ asset('public/audio/error.mpeg') }}");
    const audioExtension = new Audio("{{ asset('public/audio/extension.mp3') }}");
    [audioSuccess, audioExpired, audioError, audioExtension].forEach(a => a.preload = 'auto');

    function playAudio(audioObj) {
        if (audioObj) {
            audioObj.currentTime = 0;
            audioObj.play().catch(e => console.log('Audio autoplay prevented:', e));
        }
    }

    /* ====================================================================
       2. ROLLING QR — new token every 30 seconds
       ==================================================================== */
    let backupQR = null;

    function loadQR() {
        $.ajax({
            url: "{{ route('attendance.qrcode') }}",
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                backupQR = data.fallback;
                showQR(data.primary);
            },
            error: function() {
                if (backupQR) showQR(backupQR);
            }
        });
    }

    function showQR(token) {
        $('#qrImg').attr(
            'src',
            'https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=' + encodeURIComponent(token)
        );
    }

    loadQR();
    setInterval(loadQR, 30000);

    /* ====================================================================
       3. HTML5 CAMERA SCANNER (ID CARD MODE)
       ==================================================================== */
    let scanner = null;
    let scanDone = false;

    function stopScanner() {
        if (scanner) {
            return scanner.stop()
                .then(() => {
                    scanner.clear();
                    scanner = null;
                })
                .catch(err => {
                    console.error('Stop error:', err);
                    scanner = null;
                });
        }
        return Promise.resolve();
    }

    function startScanner() {
        scanDone = false;
        setScanFeedback(lpT('Waiting for ID Card scan...'), 'waiting');
        document.getElementById('scannerReticle').style.display = 'block';

        scanner = new Html5Qrcode("reader");

        scanner.start(
            { facingMode: "environment" },
            { fps: 10, qrbox: 250 },
            (decodedText) => {
                if (scanDone) return;
                scanDone = true;
                setScanFeedback(lpT('ID detected! Verifying attendance...'), 'waiting');
                submitScan(decodedText);
            }
        ).catch(err => {
            console.error('Camera error:', err);
            setScanFeedback(lpT('Camera access failed. Please enable camera permissions.'), 'error');
            scanner = null;
        });
    }

    function setScanFeedback(message, type = 'waiting') {
        const msgEl = document.getElementById('scanMsg');
        msgEl.className = 'scan-feedback-banner ' + type;

        let icon = '<i class="fa-solid fa-camera me-1"></i> ';
        if (type === 'success') {
            icon = '<i class="fa-solid fa-circle-check text-success me-1"></i> ';
        } else if (type === 'error') {
            icon = '<i class="fa-solid fa-triangle-exclamation text-danger me-1"></i> ';
        }

        msgEl.innerHTML = icon + message;
    }

    function submitScan(qrText) {
        stopScanner().then(() => {
            fetch("{{ route('library.attendance.scan') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ qr: qrText })
            })
            .then(res => res.json())
            .then(res => {
                const statusType = res.type || res.status;
                const isSuccess = res.status === true || statusType === 'success' || statusType === 'extension';

                if (isSuccess) {
                    setScanFeedback(res.message || lpT('Attendance punched successfully!'), 'success');
                } else {
                    setScanFeedback(res.message || lpT('Attendance validation failed.'), 'error');
                }

                // Hide all animations first
                const successAnim = document.getElementById('successAnimation');
                const failedAnim = document.getElementById('failedAnimation');
                const errorAnim = document.getElementById('errorAnimation');

                successAnim.style.display = 'none';
                failedAnim.style.display  = 'none';
                errorAnim.style.display   = 'none';

                let animation = errorAnim;
                let audio = audioError;

                if (statusType === 'success' || (res.status === true && statusType !== 'extension')) {
                    animation = successAnim;
                    audio = audioSuccess;
                } else if (statusType === 'expired') {
                    animation = failedAnim;
                    audio = audioExpired;
                } else if (statusType === 'extension') {
                    animation = successAnim;
                    audio = audioExtension;
                } else {
                    animation = errorAnim;
                    audio = audioError;
                }

                playAudio(audio);

                // Hide scanner UI and show Lottie animation
                document.getElementById('scanner-wrapper').style.display = 'none';
                document.getElementById('scannerReticle').style.display = 'none';
                animation.style.display = 'block';

                // Restart scanner AFTER 5-second animation delay
                setTimeout(() => {
                    animation.style.display = 'none';
                    document.getElementById('scanner-wrapper').style.display = 'block';
                    document.getElementById('scannerReticle').style.display = 'block';
                    scanDone = false;
                    startScanner();
                }, 5000);
            })
            .catch(() => {
                scanDone = false;
                playAudio(audioError);
                setScanFeedback(lpT('Network error while processing scan. Please try again.'), 'error');
                startScanner();
            });
        });
    }

    /* ====================================================================
       4. TAB EVENT LISTENERS
       ==================================================================== */
    document.getElementById('startScanner').addEventListener('click', () => {
        stopScanner().then(startScanner);
    });

    document.getElementById('stopScanner').addEventListener('click', () => {
        stopScanner();
    });

    // Cleanup scanner when navigating away from Scanner tab
    $('button[data-bs-toggle="pill"]').on('shown.bs.tab', function(e) {
        const target = $(e.target).data('bs-target');
        if (target === '#qrTab' && scanner) {
            stopScanner();
        }
    });
</script>
@endsection