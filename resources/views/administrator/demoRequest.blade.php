@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
    @include('administrator.partials.demo-requests')
@endsection
