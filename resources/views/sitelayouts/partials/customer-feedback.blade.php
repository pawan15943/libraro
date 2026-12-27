{{-- Shared "What Our Happy Customers Say" carousel: used by home and Find My Library (search-libraries) so both stay identical. Needs $happy_customers. --}}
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
