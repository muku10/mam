@extends('mail.layout')

@section('title', 'Thank you for contacting '.$school)
@section('preheader', 'We have received your message. Your reference number is '.$reference.'.')

@section('content')
  <h1 style="margin:0 0 20px; color:#071f3d; font-size:24px; line-height:1.3; font-weight:bold;">Thank you for getting in touch</h1>

  <p style="margin:0 0 16px;">Dear {{ $contact->first_name }},</p>

  @foreach ($paragraphs as $paragraph)
    <p style="margin:0 0 16px;">{{ $paragraph }}</p>
  @endforeach

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0; background-color:#f8f4e9; border-left:4px solid #c28f1e; border-radius:8px;">
    <tr>
      <td style="padding:18px 22px;">
        <p style="margin:0; color:#6b7280; font-size:12px; letter-spacing:0.08em; text-transform:uppercase;">Your reference number</p>
        <p style="margin:4px 0 6px; color:#071f3d; font-size:26px; font-weight:bold; letter-spacing:0.04em;">#{{ $reference }}</p>
        <p style="margin:0; color:#4b5563; font-size:13px;">Received on {{ $received }}. Please quote this number if you contact us about your message.</p>
      </td>
    </tr>
  </table>

  <p style="margin:0 0 10px; color:#071f3d; font-size:16px; font-weight:bold;">Need to reach us sooner?</p>
  <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 26px; font-size:14px; line-height:1.5;">
    @if ($phone !== '')
      <tr><td style="padding:4px 18px 4px 0; color:#6b7280; vertical-align:top;">Phone</td><td style="padding:4px 0;"><a href="{{ $phoneUrl }}" style="color:#071f3d; text-decoration:none; font-weight:bold;">{{ $phone }}</a></td></tr>
    @endif
    @if ($email !== '')
      <tr><td style="padding:4px 18px 4px 0; color:#6b7280; vertical-align:top;">Email</td><td style="padding:4px 0;"><a href="mailto:{{ $email }}" style="color:#071f3d; text-decoration:none; font-weight:bold;">{{ $email }}</a></td></tr>
    @endif
    @if ($address !== '')
      <tr><td style="padding:4px 18px 4px 0; color:#6b7280; vertical-align:top;">Address</td><td style="padding:4px 0; color:#1f2937;">{{ $address }}</td></tr>
    @endif
  </table>

  <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 28px;">
    <tr>
      <td style="border-radius:999px; background-color:#c28f1e;">
        <a href="{{ $siteUrl }}" style="display:inline-block; padding:12px 28px; color:#ffffff; font-size:14px; font-weight:bold; text-decoration:none; border-radius:999px;">Visit our website</a>
      </td>
    </tr>
  </table>

  <p style="margin:0;">Warm regards,<br><strong style="color:#071f3d;">{{ $signoff }}</strong><br>{{ $school }}@if ($locality !== ''), {{ $locality }}@endif</p>
@endsection

@section('footer')
  This is an automatic confirmation sent because this email address was entered in the Contact Us form on {{ $siteHost }}. If you did not send a message, you can safely ignore this email; nothing else will be sent to you.
@endsection
