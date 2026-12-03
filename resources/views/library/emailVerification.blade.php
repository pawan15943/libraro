@extends('layouts.library')

@section('content')

<!-- Breadcrumb -->
<div class="row">
    <div class="d-flex bradcrumb">
        <h4>{{ __('Verify Email id via OTP') }}</h4>
        
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="#">{{ __('Dashboard') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('Add Library Plan') }}</li>
            </ol>
        </nav>
    </div>
   @error('email')
        <div class="text-danger">{{ $message }}</div>
    @enderror

<pre>
{{ print_r(session()->all(), true) }}
</pre>

</div>

<div class="card">
    <div class="row">
        <form method="POST" action="{{ route('library.verify.otp') }}" class="validateForm">
            @csrf
            <div class="row g-4">
                <div class="col-lg-12">
                    <label for="">{{ __('Enter OTP') }} <span>*</span></label>
                    <input type="hidden" name="email" class="@error('email') is-invalid @enderror" value="{{ session('library_email') ?? session('email') }}">
                    @error('email')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                    @enderror
                    <input type="hidden" name="user_type" value="admin">
                    <input type="text" class="form-control  @error('email_otp') is-invalid @enderror" name="email_otp" maxlength="10"
                        value="{{ old('email_otp') }}" placeholder="{{ __('Enter OTP') }}">
                    @error('email_otp')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                    @enderror

                </div>
                <div class="col-lg-12">
                    <button type="submit" class="btn btn-primary button">{{ __('Verify OTP') }}</button>
                </div>
            </div>
        </form>
    </div>
</div>


@include('library.script')

@endsection