@extends('sitelayouts.layout')
@section('content')
<section class="inner-header">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <h1>Privacy Policy</h1>
            </div>
        </div>
    </div>
</section>

<section class="breadcrumb">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Privacy Policy</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>
<section class="page-content">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <p>Effective Date: 01-01-2025</p>
                <p>At Libraro, we are committed to protecting your privacy. This policy explains how we collect, use, and safeguard your information.</p>
                <h6 aria-level="2">1. Information We Collect:</h6>
                <ul>
                    <li><b>Personal Information:</b> Includes name, email, phone number, billing address, and payment details collected during registration or transactions.</li>
                    <li><b>Usage Data:</b> Non-personal data such as IP address, browser type, and interaction with our platform.</li>
                    <li><b>Cookies:</b> We use cookies to improve your experience and analyze website performance.</li>
                </ul>

                <h6 aria-level="2">2. How We Use Your Information:</h6>
                <ul>
                    <li>To provide and improve our services.</li>
                    <li>To process transactions and manage your account.</li>
                    <li>To send updates, notifications, or promotional content (you can opt out).</li>
                    <li>To ensure compliance with legal obligations and prevent fraud.</li>
                </ul>

                <h6 aria-level="2">3. Data Sharing:</h6>
                <ul>
                    <li>We do not sell or rent your personal data.</li>
                    <li>Data is shared with trusted third-party service providers (e.g., payment processors) to deliver services.</li>
                    <li>Information may be disclosed if required by law or to protect our rights.</li>
                </ul>

                <h6 aria-level="2">4. Data Security:</h6>
                <ul>
                    <li>We use industry-standard security measures to protect your information.</li>
                    <li>While we strive for robust security, no method of data transmission or storage is completely secure.</li>
                </ul>

                <h6 aria-level="2">5. Your Rights:</h6>

                <ul>
                    <li>Access, update, or delete your personal data by contacting us at support@librarymanager.in.</li>
                    <li>Opt out of promotional communications at any time.</li>
                </ul>

                <h6 aria-level="2">6. Children's Privacy:</h6>
                <ul>
                    <li>Libraro is not intended for children under 13. We do not knowingly collect data from children. Contact us if you believe we have.</li>
                </ul>

                <h6 aria-level="2">7. Changes to This Policy:</h6>
                <ul>
                    <li>We may update this Privacy Policy periodically. Changes will be posted on this page with an updated effective date.</li>
                </ul>

                <h6 aria-level="2">8. Contact Us:
                For questions or concerns, contact us at:</h6>
                <ul>
                    <li>Email: <a href="mailto:support@libraro.in">support@libraro.in</a></li>
                    <li>Phone: <a href="tel:+91-8114479678">+91-8114479678</a></li>
                    <li>Address: H.No. 955 Vinoba Bhave Nagar Kota, Rajasthan 324005</li>
                </ul>

                <p>By using Libraro, you acknowledge and agree to this Privacy Policy.</p>
            </div>
        </div>
    </div>
</section>
@endsection