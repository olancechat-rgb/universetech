@extends('errors.layout')

@section('title', 'Session Expired — Universe Tech')
@section('badge', 'Error 419')
@section('code', '419')
@section('heading', 'Your session has expired')

@section('message')
  For your security this form timed out. Go back to the previous page, refresh it and try again — nothing you entered has been lost from your account.
@endsection
