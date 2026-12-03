@extends('layouts.library')

@section('title', __('Admin Dashboard'))

@section('content')


<div class="dashboard learner">
    <div class="row">
        <div class="col-lg-6">
            <div class="greeting-container">
                <i id="greeting-icon" class="fas fa-sun greeting-icon"></i>
                <h2 id="greeting-message" class="typing-text">{{ __('Good Morning! Library Owner') }}</h2>
            </div>
        </div>
        <div class="col-lg-6">
            <ul class="QuickAction">
                <li><a href="{{ route('seats') }}"><i class="fa fa-plus"></i> {{ __('Book A Seat') }}</a></li>
                <li><a href="{{ route('seats.history') }}"><i class="fa fa-chair"></i> {{ __('View Seat Booking Matrix') }}</a></li>
            </ul>
        </div>
    </div>
    <div class="row g-4">
        <div class="col-lg-9">
            <div class="dashboard-Header">
                <img src="{{url('public/img/bg-library-welcome.png')}}" alt="{{ __('library') }}" class="img-fluid rounded">
                <h1>{{ __('Welcome to') }} <span>Libraro</span><br>
                    {{ __('Let’s Make Your') }} <span class="typing-text"> {{ __('Library the Place to Be!') }} 📚🌟</span></h1>
            </div>
        </div>
     
    </div>
  
 


</div>









@endsection