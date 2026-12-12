{{-- Plain-text version (not HTML, so not escaped). --}}
{!! $school !!}

Thank you for applying

Dear {!! $resume->first_name !!},

@foreach ($paragraphs as $paragraph)
{!! $paragraph !!}

@endforeach
@include('mail.partials.receipt-details-text', ['about' => 'application'])

--
This is an automatic confirmation sent because this email address was entered in the Resume form on {!! $siteHost !!}. If you did not send a resume, you can safely ignore this email; nothing else will be sent to you.
