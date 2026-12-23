@extends('errors.layout')

@section('title', 'Too Many Requests — Universe Tech')
@section('badge', 'Error 429')
@section('code', '429')
@section('heading', 'Please slow down a little')

@section('message')
  You have made too many requests in a short time. Wait about a minute, then try again — the page will be right here.
@endsection
