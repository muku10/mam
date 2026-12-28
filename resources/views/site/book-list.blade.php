@extends('layouts.disclosure', ['page' => $site['book_page']])

@section('tables')
  <x-site.disclosure-accordion icon="images/site/icon-books.svg" :list="$site['book_list']" />
@endsection
