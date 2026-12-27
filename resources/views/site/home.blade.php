@extends('sitelayouts.layout')
@section('content')

<link rel="stylesheet" href="{{ site_css_asset('public/css/landing-page-upgrade.css') }}">

<!-- Section 1 -->
 <section class="hero_Section">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6 order-2 order-md-1 text-center text-md-start">
                <h1 class="h4 head-text-1">Revolutionize Your Library with the Best Library Management Software</h1>
                
                <h2 id="typing-text" class="head-text-2 d-inline"></h2>
                <span class="typing-cursor d-inline h1" aria-hidden="true">|</span>

                
                <p class="head-text-3 mt-4">Optimize your library operations with our feature-rich, user-friendly software perfect for public and private libraries.</p>
                <a href="{{route('register')}}" class="cta">Sign Up for Easy Management</a>
            </div>
            <div class="col-lg-6 order-1 order-md-2 mb-4 mb-md-0">
                <img src="{{ asset('public/img/head.webp') }}" srcset="{{ asset('public/img/head-680.webp') }} 680w, {{ asset('public/img/head.webp') }} 1024w" sizes="(max-width: 575px) 92vw, (max-width: 991px) 80vw, 640px" width="1024" height="769" fetchpriority="high" alt="Library management software" class="img-fluid">
            </div>
        </div>
    </div>
</section> 

<!-- Registration Steps Section -->
<section class="reg-steps-section" id="how-it-works">
    <div class="container">
        <div class="heading text-center mb-5">
            <span>Easy Setup</span>
            <h2>Get Your Library Live in 4 Simple Steps</h2>
        </div>

        <div class="row g-4">
            <!-- Step 1 -->
            <div class="col-lg-3 col-md-6">
                <div class="step-box">
                    <div class="step-number">1</div>
                    <h4 aria-level="3">Create Account</h4>
                    <p>Sign up with your mobile number & library details. Instant OTP verification—no credit card required.</p>
                </div>
            </div>

            <!-- Step 2 -->
            <div class="col-lg-3 col-md-6">
                <div class="step-box">
                    <div class="step-number">2</div>
                    <h4 aria-level="3">Set Shifts & Seats</h4>
                    <p>Configure your branch, floors, and custom shifts (Morning, Evening, 24x7) in a few seconds.</p>
                </div>
            </div>

            <!-- Step 3 -->
            <div class="col-lg-3 col-md-6">
                <div class="step-box">
                    <div class="step-number">3</div>
                    <h4 aria-level="3">Admit Learners</h4>
                    <p>Admit students via desk QR scan with selfie & Aadhaar, or import your existing Excel list.</p>
                </div>
            </div>

            <!-- Step 4 -->
            <div class="col-lg-3 col-md-6">
                <div class="step-box step-highlight">
                    <div class="step-number">4</div>
                    <h4 aria-level="3">Collect Fees & Relax</h4>
                    <p>Automated WhatsApp fee reminders, live seat tracking, and daily collection reports.</p>
                </div>
            </div>
        </div>

        <div class="steps-cta-wrap">
            <a href="{{ route('register') }}" class="cta">Start Managing Now</a>
        </div>
    </div>
</section>

<!-- <section class="mt-2 d-none">
    <div class="owl-carousel owl-theme" id="mainSlider">
        <div class="item">
            <img src="{{ asset('public/img/slider/slider-3.webp') }}" loading="lazy" alt="Libraro library management software screen 1" class="img-fluid rounded-4">
        </div>
        <div class="item">
            <img src="{{ asset('public/img/slider/slider-2.webp') }}" loading="lazy" alt="Libraro library management software screen 2" class="img-fluid rounded-4">
        </div>
        <div class="item">
            <img src="{{ asset('public/img/slider/slider-1.webp') }}" loading="lazy" alt="Libraro library management software screen 3" class="img-fluid rounded-4">
        </div>
    </div>
</section> -->

<!-- <section class="offer d-none">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
            <div class="offer-box alert alert-warning alert-dismissible fade show" role="alert">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="text">
                        <p><b>Limited-Time Offer!</b> Get up to 30% OFF on all products – offer valid until April 15, 2025! Hurry, don’t miss out!</p>
                        <div id="countdown-timer"></div>
                    </div>
                    <a class="btn btn-primary ms-3" href="{{ route('register') }}" target="_blank">Register Now!</a>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                
            </div>
            </div>
        </div>
    </div>
</section> -->

<!-- Section 2 -->
<section class="product-features">
    <div class="container">
        <div class="heading text-center">
            <span>Features of Product</span>
            <h2>Why Choose Libraro ?</h2>
        </div>
        <div class="row d-none">
            <div class="col-lg-4">
                <div class="featureBox">
                    <img src="{{ asset('public/img/dashboard.webp') }}" loading="lazy" alt="Interactive Dashboard" class="img-fluid">
                    <h4 aria-level="3">Interactive Dashboard with Complete Seat Tracking</h4>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="featureBox">
                    <img src="{{ asset('public/img/seat-assignment.webp') }}" loading="lazy" alt="Library seat map with expired and extended seats" class="img-fluid">
                    <h4 aria-level="3">Engage with Our Seat Mapping Feature: Expired and Extended Highlights</h4>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="featureBox">
                    <img src="{{ asset('public/img/reporting.webp') }}" loading="lazy" alt="Library fee collection and reports" class="img-fluid">
                    <h4 aria-level="3">Efficient & Seamless Reporting that makes you Hassle-free</h4>
                </div>
            </div>

        </div>
        <div class="row">
            <div class="col-lg-12">

                <div class="owl-carousel owl-theme" id="featureSlider">

                    <div class="item">
                        <div class="product-features-box">
                            <h4 aria-level="3">Interactive Dashboard with <br>
                                Complete Seat Tracking</h4>
                            <img src="{{ asset('public/img/01.webp') }}" srcset="{{ asset('public/img/01-560.webp') }} 560w, {{ asset('public/img/01.webp') }} 937w" sizes="312px" width="937" height="1139" loading="lazy" alt="Library management system">
                        </div>
                    </div>

                    <div class="item">
                        <div class="product-features-box">
                            <h4 aria-level="3">Engage with Our Seat Mapping Feature: Expired and Extended Highlights</h4>
                            <img src="{{ asset('public/img/02.webp') }}" srcset="{{ asset('public/img/02-560.webp') }} 560w, {{ asset('public/img/02.webp') }} 937w" sizes="312px" width="937" height="1139" loading="lazy" alt="Library manager tool">
                        </div>
                    </div>

                    <div class="item">
                        <div class="product-features-box">
                            <h4 aria-level="3">Efficient & Seamless
                                Reporting that makes you Hassle-free</h4>
                            <img src="{{ asset('public/img/03.webp') }}" srcset="{{ asset('public/img/03-560.webp') }} 560w, {{ asset('public/img/03.webp') }} 937w" sizes="312px" width="937" height="1139" loading="lazy" alt="Online library system">
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</section>

<!-- Section 3: High-Impact Features -->
<section class="product-benefits" id="features">
    <div class="container">
        <div class="heading mb-5 text-center">
            <span class="text-white">High-Impact Features</span>
            <h2>Why Choose Libraro for Your Library?</h2>
        </div>
        <div class="row g-4">
            <!-- Feature 1 -->
            <div class="col-lg-3 col-md-6">
                <div class="benefits">
                    <div class="iconbox">
                        <img src="{{ asset('public/img/libraro-features/detailed-dashboard-160.webp') }}" width="80" height="80" alt="Live Seat Matrix" class="icon" loading="lazy">
                    </div>
                    <h4 aria-level="3">Live Visual Seat Matrix</h4>
                    <span>Real-time color-coded seat layout showing occupied, available, and expiring seats across all shifts.</span>
                </div>
            </div>

            <!-- Feature 2 -->
            <div class="col-lg-3 col-md-6">
                <div class="benefits">
                    <div class="iconbox">
                        <img src="{{ asset('public/img/libraro-features/user-interface-160.webp') }}" width="80" height="80" alt="Automated WhatsApp" class="icon" loading="lazy">
                    </div>
                    <h4 aria-level="3">Automated WhatsApp Due Alerts</h4>
                    <span>Auto-send fee reminders directly on WhatsApp before expiry and share instant fee receipts with 1-click.</span>
                </div>
            </div>

            <!-- Feature 3 -->
            <div class="col-lg-3 col-md-6">
                <div class="benefits">
                    <div class="iconbox">
                        <img src="{{ asset('public/img/libraro-features/identity-card-160.webp') }}" width="80" height="80" alt="Touchless QR Admission" class="icon" loading="lazy">
                    </div>
                    <h4 aria-level="3">Touchless QR Admission</h4>
                    <span>Students scan desk QR code to register online, take selfie, and upload Aadhaar verification digitally.</span>
                </div>
            </div>

            <!-- Feature 4 -->
            <div class="col-lg-3 col-md-6">
                <div class="benefits">
                    <div class="iconbox">
                        <img src="{{ asset('public/img/libraro-features/report-160.webp') }}" width="80" height="80" alt="Payment Collection Reports" class="icon" loading="lazy">
                    </div>
                    <h4 aria-level="3">Payment Collection Reports</h4>
                    <span>Track daily and monthly revenue by UPI, Cash, and Cheque with balancesheets and 1-click CSV/Excel export.</span>
                </div>
            </div>

            <!-- Feature 5 -->
            <div class="col-lg-3 col-md-6">
                <div class="benefits">
                    <div class="iconbox">
                        <img src="{{ asset('public/img/libraro-features/seat-management-160.webp') }}" width="80" height="80" alt="Smart Seat Management" class="icon" loading="lazy">
                    </div>
                    <h4 aria-level="3">Seat Swap & Shift Management</h4>
                    <span>Easily swap learner seats, freeze membership days during exams, and prevent double-booking conflicts.</span>
                </div>
            </div>

            <!-- Feature 6 -->
            <div class="col-lg-3 col-md-6">
                <div class="benefits">
                    <div class="iconbox">
                        <img src="{{ asset('public/img/libraro-features/data-security-160.webp') }}" width="80" height="80" alt="WebGuard Privacy" class="icon" loading="lazy">
                    </div>
                    <h4 aria-level="3">WebGuard™ Data Privacy</h4>
                    <span>Bank-grade encryption ensures learner mobile and email are visible strictly to the authorized library owner.</span>
                </div>
            </div>

            <!-- Feature 7 -->
            <div class="col-lg-3 col-md-6">
                <div class="benefits">
                    <div class="iconbox">
                        <img src="{{ asset('public/img/libraro-features/import-data-160.webp') }}" width="80" height="80" alt="One-Click Data Import" class="icon" loading="lazy">
                    </div>
                    <h4 aria-level="3">One-Click Data Import</h4>
                    <span>Switch effortlessly from physical registers or old spreadsheets. Import your entire student roster in seconds.</span>
                </div>
            </div>

            <!-- Feature 8 -->
            <div class="col-lg-3 col-md-6">
                <div class="benefits">
                    <div class="iconbox">
                        <img src="{{ asset('public/img/libraro-features/directory-listing-160.webp') }}" width="80" height="80" alt="Student ID Cards" class="icon" loading="lazy">
                    </div>
                    <h4 aria-level="3">Digital Student ID Cards</h4>
                    <span>Auto-generate official, printable learner ID cards featuring unique QR codes, photos, and shift timings.</span>
                </div>
            </div>
        </div>

        <div class="row pt-5">
            <div class="col-lg-12 text-center">
                <h4 aria-level="3" class="text-white">Make library management effortless and efficient</h4>
                <a href="{{ url('/#demo') }}" class="cta mt-4" style="display: inline-block;">Get Started Today!</a>
            </div>
        </div>
    </div>
</section>

<div class="our-plan" id="pricing">
    <div class="container">
        <!-- Heading & Refund Guarantee Banner -->
        <div class="heading mb-4 text-center">
            <span class="text-white">Libraro Plans & Pricing</span>
            <h2>Choose the Best Plan for You</h2>
            
            <div class="mt-3">
                <div class="refund-guarantee-badge">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span><strong>7 Days No-Questions-Asked Refund Policy</strong> — 100% Risk Free</span>
                </div>
            </div>
        </div>

        <div class="row g-4 justify-content-center">
            <div class="col-lg-4 payment-mode">
                <select name="plan_mode" id="plan_mode" class="form-select" aria-label="Billing period: monthly or yearly">
                    <option value="1">MONTHLY</option>
                    <option value="2">YEARLY</option>
                </select>
            </div>
        </div>

        <div class="row mt-4 g-4 justify-content-center mb-4 pricing-grid">
            @foreach($subscriptions as $subscription)
                @php
                // Features of current subscription
                $subscriptionFeatures = $features->where('subscription_id', $subscription->id)->whereNull('deleted_at')->pluck('name')->toArray();

                // All unique features
                $allFeatures = $features->pluck('name')->unique()->toArray();
                $checkedFeatureCount = count($subscriptionFeatures);

                $professionalDesc = match((int)$subscription->id) {
                    1 => 'Up to 100 seats & 1 Branch with essential features',
                    2 => 'Up to 200 seats & 2 Branches with smart features',
                    3 => 'Unlimited seats & 3 Branches with all pro features',
                    default => $subscription->plan_description ?? ''
                };
                @endphp

                <div class="col-lg-4 col-md-6">
                    <div class="plan-box {{ $loop->index === 1 ? 'plan-box--popular' : '' }}">
                        @if($loop->index === 1)
                            <span class="plan-badge"><i class="fa-solid fa-star"></i> Most Popular</span>
                        @endif

                        <div class="plan-content">
                            <h4 aria-level="3" class="plan-name">{{$subscription->name}}</h4>
                            <span class="d-block plan-subtitle" id="planDescription_{{$subscription->id}}">{{ $professionalDesc }}</span>

                            <div class="plan-price-row">
                                <div id="subscription_fees_{{$subscription->id}}" class="plan-fees">@if(!is_null($subscription->monthly_fees))₹ {{ $subscription->monthly_fees }}<span>/month</span>@else--@endif</div>
                                <span class="plan-period" id="plan_period_{{$subscription->id}}"></span>
                            </div>
                            <div class="plan-slash-row" id="before_discount_fees_{{$subscription->id}}">@if($subscription->slash_price)<span class="slash">₹ {{ $subscription->slash_price }}</span> <span class="save">(You Save ₹ {{ $subscription->slash_price - $subscription->monthly_fees }})</span>@endif</div>

                            <button class="btn btn-primary button plan-cta buy-now-btn" data-id="{{ $subscription->id }}" data-plan_mode="">
                                Buy Now <i class="fa-solid fa-arrow-right ms-1"></i>
                            </button>
                        </div>

                        <div class="features-header-box d-flex justify-content-between align-items-center mt-4 mb-2 px-3">
                            <span class="features-title font-outfit fw-bold" style="font-size: 0.88rem; color: #18225f;">Included Features</span>
                            <span class="features-count-badge font-outfit fw-bold">
                                <i class="fa-solid fa-circle-check me-1 text-success"></i>{{ $checkedFeatureCount }} Features
                            </span>
                        </div>

                        <ul class="plan-features contents">
                            @foreach($allFeatures as $featureName)
                                @if(in_array($featureName, $subscriptionFeatures))
                                    <li>
                                        <div class="d-flex">
                                            <i class="fa-solid fa-check text-success me-2"></i>
                                            {{ $featureName }}
                                        </div>
                                    </li>
                                @else
                                    <li>
                                        <div class="d-flex">
                                            <i class="fa-solid fa-xmark text-danger me-2"></i>
                                            {{ $featureName }}
                                        </div>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- 3-Plan Detailed Feature Comparison Table -->
        <div class="plans-comparison-section" id="compare-plans">
            <div class="heading text-center mb-4">
                <span>Plan Comparison</span>
                <h2>Compare Plans & Features</h2>
            </div>

            <div class="comparison-card">
                <div class="table-responsive">
                    <table class="table-comparison">
                        <thead>
                            <tr>
                                <th class="col-feature">Features</th>
                                <th class="col-plan">
                                    <span class="plan-head-title">Basic Plan</span>
                                    <span class="plan-head-price">From ₹49 / mo</span>
                                </th>
                                <th class="col-plan col-popular-head">
                                    <span class="plan-head-title">Smart Plan</span>
                                    <span class="plan-head-price">From ₹99 / mo</span>
                                </th>
                                <th class="col-plan">
                                    <span class="plan-head-title">Pro Plan</span>
                                    <span class="plan-head-price">From ₹199 / mo</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Capacity -->
                            <tr class="cat-header-row">
                                <td colspan="4"><i class="fa-solid fa-layer-group"></i> Capacity & Limits</td>
                            </tr>
                            <tr>
                                <td>Learner Capacity</td>
                                <td class="cell-plan">Up to 100 Seats</td>
                                <td class="cell-plan cell-popular">Up to 200 Seats</td>
                                <td class="cell-plan">Unlimited Seats</td>
                            </tr>
                            <tr>
                                <td>Branch Support</td>
                                <td class="cell-plan">1 Branch</td>
                                <td class="cell-plan cell-popular">2 Branches</td>
                                <td class="cell-plan">3+ Branches</td>
                            </tr>
                            <tr>
                                <td>Custom Shifts</td>
                                <td class="cell-plan">Up to 3 Shifts</td>
                                <td class="cell-plan cell-popular">Up to 6 Shifts</td>
                                <td class="cell-plan">Unlimited Shifts</td>
                            </tr>
                            <tr>
                                <td>Floor & Room Setup</td>
                                <td class="cell-plan">Single Floor</td>
                                <td class="cell-plan cell-popular">Multi-Floor</td>
                                <td class="cell-plan">Multi-Floor</td>
                            </tr>

                            <!-- Operations -->
                            <tr class="cat-header-row">
                                <td colspan="4"><i class="fa-solid fa-chair"></i> Seat Operations & Admission</td>
                            </tr>
                            <tr>
                                <td>Live Visual Seat Matrix</td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan cell-popular"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                            </tr>
                            <tr>
                                <td>QR Code Digital Admission</td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan cell-popular"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                            </tr>
                            <tr>
                                <td>Seat Swap & Day Freezing</td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan cell-popular"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                            </tr>
                            <tr>
                                <td>Student ID Card Generator</td>
                                <td class="cell-plan">Single Print</td>
                                <td class="cell-plan cell-popular">Bulk Print</td>
                                <td class="cell-plan">All Batch Print</td>
                            </tr>

                            <!-- WhatsApp -->
                            <tr class="cat-header-row">
                                <td colspan="4"><i class="fa-brands fa-whatsapp"></i> WhatsApp & Communication</td>
                            </tr>
                            <tr>
                                <td>Automated Fee Due Reminders</td>
                                <td class="cell-plan">SMS / Add-on</td>
                                <td class="cell-plan cell-popular"><i class="fa-solid fa-check text-success"></i> Included</td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i> Priority</td>
                            </tr>
                            <tr>
                                <td>WhatsApp Fee Receipts</td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan cell-popular"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                            </tr>
                            <tr>
                                <td>Expired & Extended Student List</td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan cell-popular"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                            </tr>

                            <!-- Reports -->
                            <tr class="cat-header-row">
                                <td colspan="4"><i class="fa-solid fa-chart-line"></i> Revenue & Reports</td>
                            </tr>
                            <tr>
                                <td>Daily & Monthly Collection Reports</td>
                                <td class="cell-plan">Standard</td>
                                <td class="cell-plan cell-popular">Advanced</td>
                                <td class="cell-plan">Full Suite</td>
                            </tr>
                            <tr>
                                <td>Expense Manager & Balance Sheet</td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan cell-popular"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                            </tr>
                            <tr>
                                <td>Excel / CSV Data Export</td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan cell-popular"><i class="fa-solid fa-check text-success"></i></td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i></td>
                            </tr>

                            <!-- Security & Support -->
                            <tr class="cat-header-row">
                                <td colspan="4"><i class="fa-solid fa-shield-halved"></i> Security & Support</td>
                            </tr>
                            <tr>
                                <td>WebGuard™ Student Data Privacy</td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i> Encrypted</td>
                                <td class="cell-plan cell-popular"><i class="fa-solid fa-check text-success"></i> Encrypted</td>
                                <td class="cell-plan"><i class="fa-solid fa-check text-success"></i> Encrypted</td>
                            </tr>
                            <tr>
                                <td>Data Migration Assistance</td>
                                <td class="cell-plan">Self Import</td>
                                <td class="cell-plan cell-popular">Assisted</td>
                                <td class="cell-plan">Dedicated</td>
                            </tr>
                            <tr>
                                <td>Customer Support</td>
                                <td class="cell-plan">Email</td>
                                <td class="cell-plan cell-popular">Phone & WhatsApp</td>
                                <td class="cell-plan">24/7 Priority</td>
                            </tr>
                            <tr>
                                <td>Money-Back Guarantee</td>
                                <td class="cell-plan">7 Days</td>
                                <td class="cell-plan cell-popular">7 Days</td>
                                <td class="cell-plan">7 Days</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td></td>
                                <td>
                                    <button class="btn btn-plan-select buy-now-btn" data-id="1">Choose Basic</button>
                                </td>
                                <td class="cell-popular">
                                    <button class="btn btn-plan-select btn-plan-popular buy-now-btn" data-id="2">Choose Smart</button>
                                </td>
                                <td>
                                    <button class="btn btn-plan-select buy-now-btn" data-id="3">Choose Pro</button>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Customer's Feedback -->
<section class="customer-feedback">

    <div class="container">
        <div class="heading mb-5 text-center text-md-start">
            <span>Customer's Feedback</span>
            <h2>What Our <br>
                Happy Customers Say</h2>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <div class="owl-carousel owl-theme" id="clientsFeedbacks">

                    @if(!($happy_customers->isEmpty()))
                    <div class="item">
                        <div class="feedback-box">
                            <img src="{{url('public/img/comma.png')}}" loading="lazy" alt="comma" class="comma">
                            @php
                                $founderMsg = "As the Founder & Director, I created Libraro to simplify library operations with automation, seamless bookings, and powerful analytics. It's the all-in-one solution for modern libraries!";
                                $isLongFounder = mb_strlen($founderMsg) > 130;
                            @endphp
                            <div class="message">
                                <div class="message-clamp">{{ $founderMsg }}</div>
                                <button type="button" 
                                        class="btn-view-feedback-modal {{ $isLongFounder ? '' : 'd-none' }}" 
                                        data-full-text="{{ $founderMsg }}" 
                                        data-customer-name="Pawan Rathore" 
                                        data-customer-sub="Founder: Libraro" 
                                        data-customer-image="{{ asset('public/img/pawan-profile.jpg') }}" 
                                        data-rating="5">
                                    View all <i class="fa-solid fa-arrow-right-long ms-1"></i>
                                </button>
                            </div>
                            <div class="customer-info">
                                <img src="{{ asset('public/img/pawan-profile.jpg') }}" loading="lazy" alt="user" class="profile rounded-circle">
                                <div class="customer-details">
                                    <h4 aria-level="3" title="Pawan Rathore">Pawan Rathore</h4>
                                    <span title="Founder: Libraro">Founder: Libraro</span>
                                </div>
                                <ul class="customer-ratings" aria-label="5 out of 5 stars">
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="item">
                        <div class="feedback-box">
                            <img src="{{url('public/img/comma.png')}}" loading="lazy" alt="comma" class="comma">
                            @php
                                $sandeepMsg = "We’ve been using Library Manager for over a year now, and it has exceeded all our expectations. The analytics and reporting features provide valuable insights. It’s an all-in-one solution for modern library management!";
                                $isLongSandeep = mb_strlen($sandeepMsg) > 130;
                            @endphp
                            <div class="message">
                                <div class="message-clamp">{{ $sandeepMsg }}</div>
                                <button type="button" 
                                        class="btn-view-feedback-modal {{ $isLongSandeep ? '' : 'd-none' }}" 
                                        data-full-text="{{ $sandeepMsg }}" 
                                        data-customer-name="Sandeep Rathor" 
                                        data-customer-sub="Libraro Manager" 
                                        data-customer-image="{{ asset('public/img/user.png') }}" 
                                        data-rating="5">
                                    View all <i class="fa-solid fa-arrow-right-long ms-1"></i>
                                </button>
                            </div>
                            <div class="customer-info">
                                <img src="{{ asset('public/img/user.png') }}" loading="lazy" alt="user" class="profile">
                                <div class="customer-details">
                                    <h4 aria-level="3" title="Sandeep Rathor">Sandeep Rathor</h4>
                                    <span title="Libraro Manager">Libraro Manager</span>
                                </div>
                                <ul class="customer-ratings" aria-label="5 out of 5 stars">
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                   
                    @foreach($happy_customers as $key => $value)
                    <div class="item">
                        <div class="feedback-box">
                            <img src="{{url('public/img/comma.png')}}" loading="lazy" alt="comma" class="comma">
                            @php
                                $rawMsg = $value->description ?? '';
                                $ownerName = !empty($value->library_owner) ? $value->library_owner : (!empty($value->library_name) ? $value->library_name : 'Library Partner');
                                $subTitle = !empty($value->library_name) ? (!empty($value->city_name) ? $value->library_name . ' • ' . $value->city_name : $value->library_name) : (!empty($value->city_name) ? $value->city_name : 'Verified Partner');
                                $ratingVal = (int)($value->rating ?? 5);
                                $isLong = mb_strlen($rawMsg) > 130 || substr_count($rawMsg, "\n") >= 3;
                            @endphp
                            <div class="message">
                                <div class="message-clamp">{{ $rawMsg }}</div>
                                <button type="button" 
                                        class="btn-view-feedback-modal {{ $isLong ? '' : 'd-none' }}" 
                                        data-full-text="{{ $rawMsg }}" 
                                        data-customer-name="{{ $ownerName }}" 
                                        data-customer-sub="{{ $subTitle }}" 
                                        data-customer-image="{{ asset('public/img/user.png') }}" 
                                        data-rating="{{ $ratingVal }}">
                                    View all <i class="fa-solid fa-arrow-right-long ms-1"></i>
                                </button>
                            </div>
                            <div class="customer-info">
                                <img src="{{ asset('public/img/user.png') }}" loading="lazy" alt="user" class="profile rounded-circle">
                                <div class="customer-details">
                                    <h4 aria-level="3" title="{{ $ownerName }}">{{ $ownerName }}</h4>
                                    <span title="{{ $subTitle }}">{{ $subTitle }}</span>
                                </div>
                                <ul class="customer-ratings" aria-label="{{ $ratingVal }} out of 5 stars">
                                    @for($i = 1; $i <= 5; $i++)
                                        <li><i class="fa-solid fa-star {{ $i <= $ratingVal ? 'star-active' : 'star-inactive' }}"></i></li>
                                    @endfor
                                </ul>
                            </div>
                        </div>
                    </div>
                    @endforeach

                    @else
                    <div class="item">
                        <div class="feedback-box">
                            <img src="{{url('public/img/comma.png')}}" loading="lazy" alt="comma" class="comma">
                            @php
                                $founderMsg = "As the Founder & Director, I created Libraro to simplify library operations with automation, seamless bookings, and powerful analytics. It's the all-in-one solution for modern libraries!";
                                $isLongFounder = mb_strlen($founderMsg) > 130;
                            @endphp
                            <div class="message">
                                <div class="message-clamp">{{ $founderMsg }}</div>
                                <button type="button" 
                                        class="btn-view-feedback-modal {{ $isLongFounder ? '' : 'd-none' }}" 
                                        data-full-text="{{ $founderMsg }}" 
                                        data-customer-name="Pawan Rathore" 
                                        data-customer-sub="Founder: Libraro" 
                                        data-customer-image="{{ asset('public/img/pawan-profile.jpg') }}" 
                                        data-rating="5">
                                    View all <i class="fa-solid fa-arrow-right-long ms-1"></i>
                                </button>
                            </div>
                            <div class="customer-info">
                                <img src="{{ asset('public/img/pawan-profile.jpg') }}" loading="lazy" alt="user" class="profile rounded-circle">
                                <div class="customer-details">
                                    <h4 aria-level="3" title="Pawan Rathore">Pawan Rathore</h4>
                                    <span title="Founder: Libraro">Founder: Libraro</span>
                                </div>
                                <ul class="customer-ratings" aria-label="5 out of 5 stars">
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="item">
                        <div class="feedback-box">
                            <img src="{{url('public/img/comma.png')}}" loading="lazy" alt="comma" class="comma">
                            @php
                                $sandeepMsg = "We’ve been using Library Manager for over a year now, and it has exceeded all our expectations. The analytics and reporting features provide valuable insights. It’s an all-in-one solution for modern library management!";
                                $isLongSandeep = mb_strlen($sandeepMsg) > 130;
                            @endphp
                            <div class="message">
                                <div class="message-clamp">{{ $sandeepMsg }}</div>
                                <button type="button" 
                                        class="btn-view-feedback-modal {{ $isLongSandeep ? '' : 'd-none' }}" 
                                        data-full-text="{{ $sandeepMsg }}" 
                                        data-customer-name="Sandeep Rathor" 
                                        data-customer-sub="Libraro Manager" 
                                        data-customer-image="{{ asset('public/img/user.png') }}" 
                                        data-rating="5">
                                    View all <i class="fa-solid fa-arrow-right-long ms-1"></i>
                                </button>
                            </div>
                            <div class="customer-info">
                                <img src="{{ asset('public/img/user.png') }}" loading="lazy" alt="user" class="profile">
                                <div class="customer-details">
                                    <h4 aria-level="3" title="Sandeep Rathor">Sandeep Rathor</h4>
                                    <span title="Libraro Manager">Libraro Manager</span>
                                </div>
                                <ul class="customer-ratings" aria-label="5 out of 5 stars">
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                    <li><i class="fa-solid fa-star star-active"></i></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Frequently Asked Questions -->
<section class="py-5" id="faqy">
    <div class="container">
        <h2 class="text-center mb-5">Frequently Asked Questions</h2>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                @php
                // Single source for the FAQ accordion and its FAQPage schema, so the two never drift apart.
                $faqs = [
                    ['id' => 'faq_01', 'q' => 'What is Libraro, and how does it work?', 'a' => 'Libraro is a comprehensive library management portal designed to simplify and automate library operations.'],
                    ['id' => 'faq_02', 'q' => 'Who can use Libraro?', 'a' => 'Libraro is suitable for public libraries, and private libraries looking for a modern solution to streamline their library management processes.'],
                    ['id' => 'faq_03', 'q' => 'Is Libraro compatible with different devices?', 'a' => 'Yes, Libraro is accessible on desktops (Preferred), laptops, tablets, and smartphones (Support Available Soon), ensuring convenience for library staff and users anytime, anywhere.'],
                    ['id' => 'faq_04', 'q' => 'Can I import my existing library data into Libraro?', 'a' => 'Absolutely! Libraro allows you to import existing data in bulk using easy-to-use templates (.csv file), making the transition seamless for your library.'],
                    ['id' => 'faq_06', 'q' => 'Is my library data secure with Libraro?', 'a' => 'Security is our top priority. Libraro uses end to end encryption (for Learner Mobile and Email) and data protection measures to ensure your library\'s data is safe and accessible only to authorized users.'],
                    ['id' => 'faq_07', 'q' => 'How do I get support if I face any issues?', 'a' => 'We provide dedicated customer support via email (support@libraro.in), phone (+91-8114479678), and chat to assist you with any technical or operational queries.'],
                ];
                @endphp
                <div class="accordion" id="accordionExample">
                    @foreach($faqs as $faq)
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse"
                                data-bs-target="#{{ $faq['id'] }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="{{ $faq['id'] }}">
                                Q{{ $loop->iteration }}. {{ $faq['q'] }}
                            </button>
                        </h2>
                        <div id="{{ $faq['id'] }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}"
                            data-bs-parent="#accordionExample">
                            <div class="accordion-body">
                                <strong>Answer</strong> {{ $faq['a'] }}
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                <script type="application/ld+json">
                {!! json_encode([
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => collect($faqs)->map(fn ($faq) => [
                        '@type' => 'Question',
                        'name' => $faq['q'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']],
                    ])->values()->all(),
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
                </script>
            </div>
        </div>
    </div>
</section>

<!-- Quick Support -->
<section class="inquiry" id="demo">
    <div class="container">
        <div class="row g-4 align-items-center">
            @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
            @endif
            <div class="col-lg-5 order-2 order-md-2">
                <h2 class="mb-4">Would you like to <br><span>Schedule a free Demo?</span></h2>
                <form class="me-3" id="demoRequest" toolname="request_libraro_demo" tooldescription="Book a free Libraro software demo for a library or study-hall owner: name, mobile number, email, preferred date and time slot.">
                    @csrf
                    <input type="hidden" name="databasemodel" value="">
                    <div class="form-box">
                        <div class="row g-4">
                            <div class="col-lg-12">
                                <input type="text" name="full_name" class="form-control @error('full_name') is-invalid @enderror char-only" placeholder="Full Name" autocomplete="off" id="full_name">
                            </div>
                            
                            <div class="col-lg-12">
                                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" placeholder="Email ID" autocomplete="off" id="email">

                            </div>
                            <div class="col-lg-6">
                                <input type="text" name="mobile_number" class="form-control @error('mobile_number') is-invalid @enderror digit-only" placeholder="Mobile Number" minlength="8" maxlength="10" autocomplete="off" id="mobile_number">
                                @error('mobile_number')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                                @enderror
                            </div>
                            <div class="col-lg-6">
                                <input type="date" name="preferred_date" class="form-control @error('preferred_date') is-invalid @enderror" id="preferred_date" placeholder="Date" min="<?= date('Y-m-d'); ?>">
                                <small class="text-gray" style="font-size: .8rem;">Choose Preferred Slot Date</small>

                            </div>
                            
                            <div class="col-lg-12">
                                <select class="form-select no-validate" id="timeSlot" name="preferred_time" aria-label="Preferred demo time slot">
                                    <option value="">Select Preferred Time Slot</option>
                                    <option value="7:00 AM - 7:30 AM">7:00 AM - 7:30 AM</option>
                                    <option value="7:30 AM - 8:00 AM">7:30 AM - 8:00 AM</option>
                                    <option value="8:00 AM - 8:30 AM">8:00 AM - 8:30 AM</option>
                                    <option value="8:30 AM - 9:00 AM">8:30 AM - 9:00 AM</option>
                                    <option value="9:00 AM - 9:30 AM">9:00 AM - 9:30 AM</option>
                                    <option value="9:30 AM - 10:00 AM">9:30 AM - 10:00 AM</option>
                                    <option value="10:00 AM - 10:30 AM">10:00 AM - 10:30 AM</option>
                                    <option value="10:30 AM - 11:00 AM">10:30 AM - 11:00 AM</option>
                                    <option value="11:00 AM - 11:30 AM">11:00 AM - 11:30 AM</option>
                                    <option value="11:30 AM - 12:00 PM">11:30 AM - 12:00 PM</option>
                                    <option value="12:00 PM - 12:30 PM">12:00 PM - 12:30 PM</option>
                                    <option value="12:30 PM - 1:00 PM">12:30 PM - 1:00 PM</option>
                                    <option value="1:00 PM - 1:30 PM">1:00 PM - 1:30 PM</option>
                                    <option value="1:30 PM - 2:00 PM">1:30 PM - 2:00 PM</option>
                                    <option value="2:00 PM - 2:30 PM">2:00 PM - 2:30 PM</option>
                                    <option value="2:30 PM - 3:00 PM">2:30 PM - 3:00 PM</option>
                                    <option value="3:00 PM - 3:30 PM">3:00 PM - 3:30 PM</option>
                                    <option value="3:30 PM - 4:00 PM">3:30 PM - 4:00 PM</option>
                                    <option value="4:00 PM - 4:30 PM">4:00 PM - 4:30 PM</option>
                                    <option value="4:30 PM - 5:00 PM">4:30 PM - 5:00 PM</option>
                                    <option value="5:00 PM - 5:30 PM">5:00 PM - 5:30 PM</option>
                                    <option value="5:30 PM - 6:00 PM">5:30 PM - 6:00 PM</option>
                                    <option value="6:00 PM - 6:30 PM">6:00 PM - 6:30 PM</option>
                                    <option value="6:30 PM - 7:00 PM">6:30 PM - 7:00 PM</option>
                                    <option value="7:00 PM - 7:30 PM">7:00 PM - 7:30 PM</option>
                                </select>
                            </div>
                            <div class="col-lg-12 form-group">
                                <input type="checkbox" class="me-2 form-check-input " name="terms" id="terms">
                                <label class="form-check-label" for="terms">
                                    I agree to the Libraro <a href="{{ route('term-and-condition') }}" target="_blank">Terms and Conditions.</a><sup class="text-danger">*</sup>
                                </label>
                                <div class="error-msg"></div>
                            </div>
                            <div class="col-lg-4">
                                <button class="btn btn-primary" type="submit">Book My Slot</button>
                            </div>
                        </div>
                    </div>
                </form>

            </div>
            <div class="col-lg-7 order-1 order-md-2">
                <div class="main-box">
                    <div class="support">
                        <img src="{{ asset('public/img/direcotry/call.png') }}" loading="lazy" alt="call">
                        <h4 aria-level="3">We Are Here to<br>Assist you</h4>
                        <p class="m-0">Call : <a href="tel:+918114479678">+91-8114479678</a></p>
                        <p>Mail : <a href="mailto:support@libraro.in">support@libraro.in</a></p>
                    </div>
                    <img src="{{ asset('public/img/contact.webp') }}" loading="lazy" alt="support" class="img-fluid">
                </div>
            </div>
        </div>
    </div>
</section>



@endsection