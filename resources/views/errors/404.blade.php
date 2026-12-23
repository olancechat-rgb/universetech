@extends('errors.layout')

@section('title', 'Page Not Found — Universe Tech')
@section('badge', 'Error 404')
@section('code', '404')
@section('heading', 'This page took a wrong turn')

@section('message')
  The page you are looking for doesn't exist, was moved, or the link may have a typo. Check the address — or search the store below and get straight back to the good stuff.
@endsection

@section('extra')
  <form class="err-search" method="get" action="{{ url('/search') }}" role="search">
    <input type="text" name="q" placeholder="Search products, brands or categories…" aria-label="Search products" minlength="2" required>
    <button type="submit">Search</button>
  </form>
  <nav class="err-links" aria-label="Popular pages">
    <a href="{{ url('/category/laptop') }}">Laptops</a>
    <a href="{{ url('/offers') }}">Latest Offers</a>
    <a href="{{ url('/pc-builder') }}">PC Builder</a>
    <a href="{{ url('/servicing') }}">Service Center</a>
    <a href="{{ url('/blog') }}">Blog</a>
    <a href="{{ url('/contact') }}">Contact</a>
  </nav>
@endsection
