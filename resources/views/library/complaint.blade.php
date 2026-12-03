@extends('layouts.library')

@section('title', 'Admin Dashboard')

@section('content')

<div class="modal" tabindex="-1" id="clarificationModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Provide Remarks') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <p class="m-0">{{ __('Eneter your clearification in detail :') }}</p>
                <textarea id="remarkText" rows="4" cols="50" class="form-control" ></textarea>
                              
            </div>
            <div class="modal-footer">
                <button id="submitStatus" class="btn btn-primary">{{ __('Submit') }}</button>
            </div>
        </div>
    </div>
</div>





@if (session('error'))
<div class="alert alert-danger">
    {{ session('error') }}
</div>
@endif
@if (session('success'))
<div class="alert alert-success">
    {{ session('success') }}
</div>
@endif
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
                        <th>{{ __('Action') }}</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($data as $key => $value)

                    <tr>
                        <td>{{$key+1}}</td>
                        <td>{{$value->learner_name}}</td>
                        <td> {{$value->title}}</td>
                        <td> {{$value->description}}</td>
                        <td>
                            @if($value->status==1)
                            <span class="text-success">{{ __('Resolved') }}</span>
                            @elseif($value->status==2)
                            <span class="text-danger">{{ __('Reject') }}</span>
                            @elseif($value->status==3)
                            <span class="text-danger">{{ __('Clarification') }}</span>
                            @else
                            <span class="text-info">{{ __('Pending') }}</span>
                            @endif


                        </td>
                        <td>{{$value->response}}</td>

                        <td>
                            <ul class="actionalbls">
                                <li>
                                    <select class="form-control statusDropdown" data-row-id="{{$value->id}}">
                                        <option value="">{{ __('Select Status') }}</option>
                                        <option value="1">{{ __('Resolved') }}</option>
                                        <option value="2">{{ __('Reject') }}</option>
                                        <option value="3">{{ __('Clarification') }}</option>
                                    </select>
                                </li>
                            </ul>
                        </td>
                    </tr>
                    @endforeach

                </tbody>
            </table>
        </div>
    </div>
</div>



@include('library.script')
@endsection
