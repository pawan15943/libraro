@extends('sitelayouts.layout')
@section('content')

<section class="inner-header">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <h1>About Libraro</h1>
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
                        <li class="breadcrumb-item active" aria-current="page">About Us</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<section class="page-content about-page">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <p class="about-lead">Libraro is <strong>library management software for study libraries</strong>, self-study centres, reading rooms and abhyasikas in India. Owners use it to run seats, shifts, admissions, fees, renewals and attendance from one place, on a phone or a laptop. Students use the Libraro directory to find a study library near them, with fees, timings and facilities.</p>

                <p>Libraro is not book-lending software. It does not catalogue books or track loans. It is built for the paid study spaces that have grown in every Indian city, where students rent a seat by the shift or the month to prepare for exams, and where the owner's real work is managing seats and collecting fees on time.</p>

                <h2>Why we built Libraro</h2>

                <p>Most study libraries still run on a register, a WhatsApp group and an Excel sheet. That works for the first 20 seats. After that, the same problems keep coming back:</p>

                <ul>
                    <li>Two students are given the same seat in the same shift.</li>
                    <li>Renewals are missed because nobody noticed the plan had expired.</li>
                    <li>Part payments and discounts are written on paper and forgotten.</li>
                    <li>The owner cannot say which seats are free without walking the floor.</li>
                    <li>Every receipt, reminder and admission form is done by hand.</li>
                </ul>

                <p>We built Libraro so that a study library owner can see every seat, every student and every rupee on one screen, and spend less time on paperwork.</p>

                <h2>What library owners can do with Libraro</h2>

                <h3>Seats and shifts</h3>
                <p>A live seat map shows which seats are booked, free or about to expire in each shift. Libraro supports multiple shifts and floors, checks for overlapping bookings before a seat is given, and lets you swap a student's seat or move them to another plan in a few clicks. This is the core of our <a href="{{ route('blog-detail', ['slug' => 'best-seat-management-system-for-library-complete-guide-2026']) }}">library seat management system</a>.</p>

                <h3>Admissions and seat booking</h3>
                <p>Students can join by scanning your library's QR code and filling the admission form on their own phone, so your desk does not need to type every detail. Existing students can be imported from an Excel file in one step. Read how <a href="{{ route('blog-detail', ['slug' => 'why-a-library-seat-booking-software-is-necessary-for-every-library']) }}">library seat booking</a> works with QR.</p>

                <h3>Fees, renewals and receipts</h3>
                <p>Record full or part payments, give discounts, and see an expiry list of students whose plans are ending. Fee reminders and receipts can be sent on WhatsApp with one click, and payment collection reports show what came in by day and by month.</p>

                <h3>Attendance, ID cards and daily operations</h3>
                <p>QR attendance records when students come in. You can also print student ID cards, manage lockers, track expenses, give separate logins to staff, and run more than one branch from the same account.</p>

                <h3>Data privacy</h3>
                <p>Student mobile numbers and email addresses are visible only to the library that the student joined. Each library sees its own data and nothing else.</p>

                <h2>For students: find a study library near you</h2>
                <p>Libraro also runs a free <a href="{{ route('libraries.index') }}">study library directory</a>. Search by city to compare study libraries near you, with monthly fees, shifts, AC, 24-hour access and other facilities, and send an enquiry to the library directly.</p>

                <h2>Simple pricing</h2>
                <p>Libraro costs less than one student's monthly fee. The Basic plan starts at <strong>₹49 a month (₹499 a year)</strong>, the Smart plan is ₹99 a month (₹999 a year) and the Pro plan is ₹199 a month (₹1,999 a year). Every library gets a free demo and free setup, and the <a href="{{ route('refund-policy') }}">7-day no-questions-asked refund policy</a> applies. See all features on the <a href="{{ url('/#pricing') }}">pricing section</a>.</p>

                <h2>Who is behind Libraro</h2>
                <p>Libraro is built and supported by <strong>Techito</strong>, an IT company based in Kota, Rajasthan. Kota is one of India's best-known cities for exam preparation and has a large number of self-study libraries. Our team helps every new library with setup and stays available on phone and WhatsApp after that.</p>

                <h2>Frequently asked questions</h2>

                <h3>Is Libraro a library management system for schools or colleges?</h3>
                <p>No. Libraro is built for paid study libraries, reading rooms and self-study centres. School and college libraries that need book cataloguing and loans need a different kind of <a href="{{ route('blog-detail', ['slug' => 'library-management-system-in-india']) }}">library management system</a>.</p>

                <h3>Do I need to install anything?</h3>
                <p>No. Libraro runs in the browser on a phone, tablet or laptop.</p>

                <h3>Can I move my existing students from Excel?</h3>
                <p>Yes. Existing student lists can be imported from an Excel file, and our team helps during the free setup.</p>

                <h3>How do I start?</h3>
                <p>Book a <a href="{{ url('/#demo') }}">free demo</a>, or call or WhatsApp us on <a href="tel:+918114479678">+91-8114479678</a>. You can also write to <a href="mailto:support@libraro.in">support@libraro.in</a>.</p>

                <div class="about-cta">
                    <p class="about-cta-text">Ready to run your study library from one screen?</p>
                    <a href="{{ url('/#demo') }}" class="about-cta-btn">Book a free demo</a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
