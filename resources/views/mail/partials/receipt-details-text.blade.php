Your reference number: #{{ $reference }}
Received on {!! $received !!}. Please quote this number if you contact us about your {{ $about }}.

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

