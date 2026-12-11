{{-- Plain-text version (not HTML, so not escaped). --}}
{!! $school !!}

Thank you for getting in touch

Dear {!! $contact->first_name !!},

@foreach ($paragraphs as $paragraph)
{!! $paragraph !!}

@endforeach
Your reference number: #{{ $reference }}
Received on {!! $received !!}. Please quote this number if you contact us about your message.

Need to reach us sooner?
@if ($phone !== '')
Phone:   {!! $phone !!}
@endif
@if ($email !== '')
Email:   {!! $email !!}
@endif
@if ($address !== '')
Address: {!! $address !!}
@endif

Website: {!! $siteUrl !!}

Warm regards,
{!! $signoff !!}
{!! $school !!}@if ($locality !== ''), {!! $locality !!}@endif


--
This is an automatic confirmation sent because this email address was entered in the Contact Us form on {!! $siteHost !!}. If you did not send a message, you can safely ignore this email; nothing else will be sent to you.
