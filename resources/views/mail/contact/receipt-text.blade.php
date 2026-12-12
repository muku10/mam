{{-- Plain-text version (not HTML, so not escaped). --}}
{!! $school !!}

Thank you for getting in touch

Dear {!! $contact->first_name !!},

@foreach ($paragraphs as $paragraph)
{!! $paragraph !!}

@endforeach
@include('mail.partials.receipt-details-text', ['about' => 'message'])

--
This is an automatic confirmation sent because this email address was entered in the Contact Us form on {!! $siteHost !!}. If you did not send a message, you can safely ignore this email; nothing else will be sent to you.
