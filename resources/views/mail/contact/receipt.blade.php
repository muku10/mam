@extends('mail.layout')

@section('title', 'Thank you for contacting '.$school)
@section('preheader', 'We have received your message. Your reference number is '.$reference.'.')

@section('content')
  <h1 style="margin:0 0 20px; color:#071f3d; font-size:24px; line-height:1.3; font-weight:bold;">Thank you for getting in touch</h1>

  <p style="margin:0 0 16px;">Dear {{ $contact->first_name }},</p>

  @foreach ($paragraphs as $paragraph)
    <p style="margin:0 0 16px;">{{ $paragraph }}</p>
  @endforeach

  @include('mail.partials.receipt-details', ['about' => 'message'])
@endsection

@section('footer')
  This is an automatic confirmation sent because this email address was entered in the Contact Us form on {{ $siteHost }}. If you did not send a message, you can safely ignore this email; nothing else will be sent to you.
@endsection
