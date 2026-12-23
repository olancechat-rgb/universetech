@extends('errors.layout')

@section('title', 'Access Denied — Universe Tech')
@section('badge', 'Error 403')
@section('code', '403')
@section('heading', "You don't have access to this page")

@section('message')
  This area is restricted to authorized accounts. If you think you should be able to open it, sign in with the right account — or contact our team and we will point you in the right direction.
@endsection
