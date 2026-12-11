@extends('mail.layout')

@section('title', 'New website enquiry')
@section('preheader', $contact->full_name.' wrote: '.$contact->subject)

@section('content')
  <p style="margin:0 0 4px; color:#c28f1e; font-size:12px; font-weight:bold; letter-spacing:0.08em; text-transform:uppercase;">Contact Us form</p>
  <h1 style="margin:0 0 22px; color:#071f3d; font-size:24px; line-height:1.3; font-weight:bold;">New message from the website</h1>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px; font-size:14px; line-height:1.5; border-top:1px solid #e5e7eb;">
    <tr><td width="110" style="padding:10px 12px 10px 0; color:#6b7280; border-bottom:1px solid #e5e7eb; vertical-align:top;">Name</td><td style="padding:10px 0; border-bottom:1px solid #e5e7eb; font-weight:bold; color:#071f3d;">{{ $contact->full_name }}</td></tr>
    <tr><td style="padding:10px 12px 10px 0; color:#6b7280; border-bottom:1px solid #e5e7eb; vertical-align:top;">Email</td><td style="padding:10px 0; border-bottom:1px solid #e5e7eb;"><a href="{{ $replyUrl }}" style="color:#071f3d;">{{ $contact->email }}</a></td></tr>
    <tr><td style="padding:10px 12px 10px 0; color:#6b7280; border-bottom:1px solid #e5e7eb; vertical-align:top;">Subject</td><td style="padding:10px 0; border-bottom:1px solid #e5e7eb;">{{ $contact->subject }}</td></tr>
    <tr><td style="padding:10px 12px 10px 0; color:#6b7280; border-bottom:1px solid #e5e7eb; vertical-align:top;">Received</td><td style="padding:10px 0; border-bottom:1px solid #e5e7eb;">{{ $received }} · Ref. #{{ $reference }}</td></tr>
  </table>

  <p style="margin:0 0 8px; color:#071f3d; font-size:14px; font-weight:bold;">Message</p>
  <div style="margin:0 0 26px; padding:18px 20px; background-color:#f6f8fb; border:1px solid #e5e7eb; border-radius:8px; font-size:15px; line-height:1.65; color:#1f2937; word-break:break-word;">{!! nl2br(e($contact->message), false) !!}</div>

  <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 8px;">
    <tr>
      <td style="border-radius:999px; background-color:#c28f1e;">
        <a href="{{ $replyUrl }}" style="display:inline-block; padding:12px 26px; color:#ffffff; font-size:14px; font-weight:bold; text-decoration:none; border-radius:999px;">Reply to {{ $contact->first_name }}</a>
      </td>
      <td style="width:12px;">&nbsp;</td>
      <td style="border-radius:999px; border:1px solid #071f3d;">
        <a href="{{ $adminUrl }}" style="display:inline-block; padding:11px 24px; color:#071f3d; font-size:14px; font-weight:bold; text-decoration:none; border-radius:999px;">Open in admin panel</a>
      </td>
    </tr>
  </table>
  <p style="margin:12px 0 0; color:#6b7280; font-size:13px;">Pressing Reply in your mail app also answers {{ $contact->email }} directly.</p>
@endsection

@section('footer')
  Sent automatically by the {{ $school }} website.
  @if ($receiptSent)
    An automatic confirmation (reference #{{ $reference }}) was also emailed to the visitor.
  @else
    No automatic confirmation was sent to the visitor this time (limit of 2 per address per hour, or the email could not be delivered).
  @endif
@endsection
