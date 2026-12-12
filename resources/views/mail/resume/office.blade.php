@extends('mail.layout')

@section('title', 'New resume')
@section('preheader', $resume->full_name.' applied for: '.$resume->applied_for)

@section('content')
  <p style="margin:0 0 4px; color:#c28f1e; font-size:12px; font-weight:bold; letter-spacing:0.08em; text-transform:uppercase;">Resume form</p>
  <h1 style="margin:0 0 22px; color:#071f3d; font-size:24px; line-height:1.3; font-weight:bold;">New resume from the website</h1>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px; font-size:14px; line-height:1.5; border-top:1px solid #e5e7eb;">
    @foreach ($details + ['Received' => $received.' · Ref. #'.$reference] as $label => $value)
      <tr><td width="130" style="padding:10px 12px 10px 0; color:#6b7280; border-bottom:1px solid #e5e7eb; vertical-align:top;">{{ $label }}</td><td style="padding:10px 0; border-bottom:1px solid #e5e7eb; color:#071f3d; word-break:break-word;">{{ $value }}</td></tr>
    @endforeach
  </table>

  <p style="margin:0 0 8px; color:#071f3d; font-size:14px; font-weight:bold;">Remarks</p>
  <div style="margin:0 0 22px; padding:18px 20px; background-color:#f6f8fb; border:1px solid #e5e7eb; border-radius:8px; font-size:15px; line-height:1.65; color:#1f2937; word-break:break-word;">{!! nl2br(e($resume->remarks), false) !!}</div>
  <p style="margin:0 0 26px; font-size:14px;">The resume file is attached to this email.</p>

  <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 8px;">
    <tr>
      <td style="border-radius:999px; background-color:#c28f1e;">
        <a href="{{ $replyUrl }}" style="display:inline-block; padding:12px 26px; color:#ffffff; font-size:14px; font-weight:bold; text-decoration:none; border-radius:999px;">Reply to {{ $resume->first_name }}</a>
      </td>
      <td style="width:12px;">&nbsp;</td>
      <td style="border-radius:999px; border:1px solid #071f3d;">
        <a href="{{ $adminUrl }}" style="display:inline-block; padding:11px 24px; color:#071f3d; font-size:14px; font-weight:bold; text-decoration:none; border-radius:999px;">Open in admin panel</a>
      </td>
    </tr>
  </table>
  <p style="margin:12px 0 0; color:#6b7280; font-size:13px;">Pressing Reply in your mail app also answers {{ $resume->email }} directly.</p>
@endsection

@section('footer')
  Sent automatically by the {{ $school }} website.
  @if ($receiptSent)
    An automatic confirmation (reference #{{ $reference }}) was also emailed to the applicant.
  @else
    No automatic confirmation was sent to the applicant this time (limit of 2 per address per hour, or the email could not be delivered).
  @endif
@endsection
