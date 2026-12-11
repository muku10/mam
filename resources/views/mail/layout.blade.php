{{--
  Branded email layout (table-based, inline styles: email apps ignore <style>
  and external CSS). The crest is embedded in the email, not loaded from the web.
  Sections: title, preheader (inbox preview line), content, footer.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light only">
  <meta name="supported-color-schemes" content="light">
  <title>@yield('title')</title>
</head>
<body style="margin:0; padding:0; background-color:#eef1f5; -webkit-text-size-adjust:100%;">
  <div style="display:none; max-height:0; overflow:hidden; opacity:0; color:#eef1f5;">@yield('preheader')</div>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#eef1f5;">
    <tr>
      <td align="center" style="padding:32px 12px;">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px; background-color:#ffffff; border-radius:14px; overflow:hidden; font-family:Arial, Helvetica, sans-serif; color:#1f2937;">
          <tr>
            <td align="center" style="background-color:#071f3d; padding:28px 32px 24px;">
              @isset($message)
                <img src="{{ $message->embed(public_path('images/mail/crest.png')) }}" width="72" alt="{{ $school }} crest" style="display:block; width:72px; height:auto; border:0; margin:0 auto 12px;">
              @endisset
              <p style="margin:0; color:#ffffff; font-size:20px; font-weight:bold; line-height:1.3;">{{ $school }}</p>
              @if ($tagline !== '')
                <p style="margin:6px 0 0; color:#e0ba63; font-size:13px; line-height:1.4;">{{ $tagline }}</p>
              @endif
            </td>
          </tr>
          <tr><td style="height:4px; line-height:4px; font-size:0; background-color:#c28f1e;">&nbsp;</td></tr>
          <tr>
            <td style="padding:36px 40px 32px; font-size:15px; line-height:1.65;">
              @yield('content')
            </td>
          </tr>
          <tr>
            <td style="background-color:#f8f4e9; padding:20px 40px; font-size:12px; line-height:1.6; color:#6b7280;">
              @yield('footer')
            </td>
          </tr>
        </table>
        <p style="margin:18px 0 0; font-family:Arial, Helvetica, sans-serif; font-size:12px; line-height:1.6; color:#8a94a3;">
          {{ $school }}@if ($address !== '') · {{ $address }}@endif
        </p>
      </td>
    </tr>
  </table>
</body>
</html>
