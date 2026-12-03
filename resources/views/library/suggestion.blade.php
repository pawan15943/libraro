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
                        <th>{{ __('Title') }}</th>
                        <th>{{ __('Description') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Response') }}</th>
                        
                    </tr>
                </thead>

                <tbody>
                  
                    @foreach($data as $key => $value)
                  
                    <tr>
                        <td>{{$key+1}}</td>
                        <td>{{$value->learner_name}}</td>
                       
                        <td> {{$value->title}}</td>
                        <td> {{$value->description}}</td>
                        <td>@if($value->status==1)
                            <span class="text-success">{{ __('Resolved') }}</span>
                            @else
                            <span class="text-danger">{{ __('Pending') }}</span>
                            @endif
                        </td>
                        <td>{{$value->response ?? __('NA')}}</td>
                      
                        
                        
                    </tr>
                    @endforeach
                   
                </tbody>
            </table>
        </div>
    </div>
</div>
@include('library.script')
@endsection