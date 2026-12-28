@extends('layouts.disclosure', ['page' => $site['fee_page']])

@section('tables')
  <x-site.disclosure-accordion icon="images/site/icon-fees.svg" :list="$site['fee_list']" />
@endsection
