{{-- Plain-text version (not HTML, so not escaped). --}}
New resume from the website ({!! $school !!})

@foreach ($details as $label => $value)
{!! $label !!}: {!! $value !!}
@endforeach
Received: {!! $received !!} · Ref. #{{ $reference }}

Remarks:
{!! $resume->remarks !!}

The resume file is attached.
Reply to this email to answer {!! $resume->first_name !!} directly.
Open in the admin panel: {!! $adminUrl !!}

--
Sent automatically by the {!! $school !!} website.
{{ $receiptSent ? 'An automatic confirmation was also emailed to the applicant.' : 'No automatic confirmation was sent to the applicant this time.' }}
