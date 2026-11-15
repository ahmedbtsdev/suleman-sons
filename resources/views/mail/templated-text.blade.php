{!! $plain !!}

--
{!! $brand['company'] !!}
@foreach ($brand['address'] as $line)
{!! $line !!}
@endforeach
@foreach ($brand['contact'] as $line)
{!! $line !!}
@endforeach
