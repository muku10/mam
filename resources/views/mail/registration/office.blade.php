@extends('mail.layout')

@section('title', 'New admission registration')
@section('preheader', $registration->full_name.' – '.$registration->class)

@section('content')
  <p style="margin:0 0 4px; color:#c28f1e; font-size:12px; font-weight:bold; letter-spacing:0.08em; text-transform:uppercase;">Online Registration form</p>
  <h1 style="margin:0 0 22px; color:#071f3d; font-size:24px; line-height:1.3; font-weight:bold;">New admission registration</h1>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px; font-size:14px; line-height:1.5; border-top:1px solid #e5e7eb;">
    @foreach ($details + ['Received' => $received.' · Ref. #'.$reference] as $label => $value)
      <tr><td width="130" style="padding:10px 12px 10px 0; color:#6b7280; border-bottom:1px solid #e5e7eb; vertical-align:top;">{{ $label }}</td><td style="padding:10px 0; border-bottom:1px solid #e5e7eb; color:#071f3d; word-break:break-word;">{{ $value }}</td></tr>
    @endforeach
  </table>

  <p style="margin:0 0 22px; font-size:14px;">All other details and the uploaded files are kept in the admin panel, to protect the child’s personal data.</p>

  <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 8px;">
    <tr>
      <td style="border-radius:999px; background-color:#c28f1e;">
        <a href="{{ $adminUrl }}" style="display:inline-block; padding:12px 26px; color:#ffffff; font-size:14px; font-weight:bold; text-decoration:none; border-radius:999px;">Open in admin panel</a>
      </td>
    </tr>
  </table>
@endsection

@section('footer')
  Sent automatically by the {{ $school }} website. The form does not ask for an email address, so please contact the family by phone.
@endsection
