@extends('layouts.library')

@section('title', 'Admin Dashboard')

@section('content')

<div class="row justify-content-center mb-4">
    <div class="col-lg-12">
        <div class="table-responsive">
            <table class="table text-center datatable" id="datatable">
                <thead>
                    <tr>
                        <th>{{ __('S.No') }}</th>
                        <th>{{ __('Learner Name') }}</th>
                        <th>{{ __('Frequency') }}</th>
                        <th>{{ __('Purpose') }}</th>
                        <th>{{ __('Resources') }}</th>
                        <th>{{ __('Resource Suggestions') }}</th>
                        <th>{{ __('Rating') }}</th>
                        <th>{{ __('Staff helpful') }}</th>
                        <th>{{ __('Comment') }}</th>
                    </tr>
                </thead>

                <tbody>
                  
                    @foreach($data as $key => $value)
                  
                    <tr>
                        <td>{{$key+1}}</td>
                        <td>{{$value->learner_name}}</td>
                        <td>@if($value->frequency==1)
                        {{ __('Daily') }}
                        @elseif($value->frequency==2)
                        {{ __('Weekly') }}
                        @elseif($value->frequency==3)
                        {{ __('Occasionally') }}
                        @elseif($value->frequency==4)
                        {{ __('Rarely') }}
                        @endif
                        </td>
                        <td> {{$value->purpose}}</td>
                        <td>@if($value->resources==1)
                            {{ __('Yes') }}
                            @else
                           {{ __('No') }}
                            @endif
                        </td>
                        <td> {{$value->resource_suggestions}}</td>
                        <td> {{$value->rating}}</td>
                        <td>@if($value->staff==1)
                        {{ __('Yes') }}
                            @else
                           {{ __('No') }}
                            @endif
                        </td>
                        <td>{{$value->comments}}</td>
                      
                        
                        
                    </tr>
                    @endforeach
                   
                </tbody>
            </table>
        </div>
    </div>
</div>
@include('library.script')
@endsection