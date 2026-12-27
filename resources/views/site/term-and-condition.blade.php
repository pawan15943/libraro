@extends('sitelayouts.layout')
@section('content')
<section class="inner-header">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <h1>Terms and Conditions</h1>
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
                        <li class="breadcrumb-item active" aria-current="page">Terms and Conditions</li>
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

                <h6 aria-level="2">Terms and Conditions for Libraro</h6>

                <b>Effective Date:</b> [Insert Date]

                <p>Welcome to Libraro, accessible via <a href="{{ url('/') }}">libraro.in</a>. By using our services, you agree to comply with the following terms and conditions. Please read them carefully before accessing or using our website.</p>

                <h6 aria-level="2">1. Acceptance of Terms</h6>
                <ul>
                    <li>By accessing or using Libraro, you agree to be bound by these Terms and Conditions and our Privacy Policy.</li>
                    <li>If you do not agree, you must not use our website or services.</li>
                </ul>

                <h6 aria-level="2">2. Use of Services</h6>
                <ul>
                    <li>Libraro provides library management tools for educational institutions and individuals.</li>
                    <li>You agree to use our services only for lawful purposes and in accordance with these Terms.</li>
                </ul>

                <h6 aria-level="2">3. User Accounts</h6>
                <ul>
                    <li>To access certain features, you may need to register and create an account.</li>
                    <li>You are responsible for maintaining the confidentiality of your account information and for all activities under your account.</li>
                    <li>Notify us immediately of any unauthorized access or use of your account.</li>
                </ul>

                <h6 aria-level="2">4. Payment and Subscriptions</h6>
                <ul>
                    <li>Some features of Libraro may require payment or subscription.</li>
                    <li>All fees are non-refundable unless stated otherwise.</li>
                    <li>You are responsible for providing accurate payment information and ensuring timely payment of fees.</li>
                </ul>

                <h6 aria-level="2">5. Intellectual Property</h6>
                <ul>
                    <li>All content, software, and materials on Libraro, including text, graphics, logos, and code, are the intellectual property of Libraro or its licensors.</li>
                    <li>You may not copy, reproduce, or distribute any content without prior written consent.</li>
                </ul>

                <h6 aria-level="2">6. Prohibited Activities</h6>
                <ul>
                    <li>You may not:
                    <ul>
                        <li>Use Libraro for any illegal or unauthorized purpose.</li>
                        <li>Interfere with or disrupt our website or servers.</li>
                        <li>Attempt to gain unauthorized access to other accounts or systems.</li>
                    </ul>
                    </li>
                </ul>

                <h6 aria-level="2">7. Limitation of Liability</h6>
                <ul>
                    <li>Libraro is provided on an "as is" and "as available" basis. We make no warranties or representations regarding the accuracy, reliability, or availability of our services.</li>
                    <li>To the maximum extent permitted by law, Libraro and its affiliates are not liable for any damages arising from your use of our website or services.</li>
                </ul>

                <h6 aria-level="2">8. Termination</h6>
                <ul>
                    <li>We reserve the right to suspend or terminate your access to Libraro at any time for any reason, including violation of these Terms.</li>
                    <li>Upon termination, your right to use Libraro will immediately cease.</li>
                </ul>

                <h6 aria-level="2">9. Changes to Terms</h6>
                <ul>
                    <li>We may update these Terms and Conditions periodically. Changes will be posted on this page with an updated effective date.</li>
                    <li>Your continued use of Libraro after changes are made constitutes acceptance of the updated Terms.</li>
                </ul>

                <h6 aria-level="2">10. Governing Law</h6>
                <ul>
                    <li>These Terms are governed by the laws of India. Any disputes arising from these Terms will be subject to the exclusive jurisdiction of the courts in Kota, Rajasthan.</li>
                </ul>

                <h6 aria-level="2">11. Contact Us</h6>
                <ul>
                    <li>For questions or concerns regarding these Terms, contact us at:
                    <ul>
                        <li>Email: <a href="mailto:support@libraro.in">support@libraro.in</a></li>
                        <li>Phone: <a href="tel:+91-8114479678">+91-8114479678</a></li>
                        <li>Address: H.No. 955 Vinoba Bhave Nagar Kota, Rajasthan 324005</li>
                    </ul>
                    </li>
                </ul>

                <p>By using Libraro, you agree to these Terms and Conditions. Thank you for choosing our services.</p>



            </div>
        </div>
    </div>
</section>
@endsection