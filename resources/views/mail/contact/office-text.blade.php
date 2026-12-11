{{-- Plain-text version (not HTML, so not escaped). --}}
New message from the website ({!! $school !!})

Name:     {!! $contact->full_name !!}
Email:    {!! $contact->email !!}
Subject:  {!! $contact->subject !!}
Received: {!! $received !!} · Ref. #{{ $reference }}

Message:
{!! $contact->message !!}

Reply to this email to answer {!! $contact->first_name !!} directly.
Open in the admin panel: {!! $adminUrl !!}

--
Sent automatically by the {!! $school !!} website.
{{ $receiptSent ? 'An automatic confirmation was also emailed to the visitor.' : 'No automatic confirmation was sent to the visitor this time.' }}
