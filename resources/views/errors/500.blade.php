@extends('errors.layout')

@section('title', 'Server Error — Universe Tech')
@section('badge', 'Error 500')
@section('code', '500')
@section('heading', 'Something went wrong on our side')

@section('message')
  We hit an unexpected error while loading this page. Our team has been notified — please try again in a moment. If it keeps happening, call our hotline and we will sort it out.
@endsection
