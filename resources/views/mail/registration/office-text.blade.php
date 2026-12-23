{{-- Plain-text version (not HTML, so not escaped). --}}
New admission registration from the website ({!! $school !!})

@foreach ($details as $label => $value)
{!! $label !!}: {!! $value !!}
@endforeach
Received: {!! $received !!} · Ref. #{{ $reference }}

All details and uploaded files are in the admin panel: {!! $adminUrl !!}

--
Sent automatically by the {!! $school !!} website. The form does not ask for an email address, so please contact the family by phone.
