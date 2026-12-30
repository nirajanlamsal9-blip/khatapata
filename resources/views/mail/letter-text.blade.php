{!! $title !!}

@foreach ($paras as $text)
{!! $text !!}

@endforeach
@if ($code)
{!! $code !!}

@endif
@foreach ($list as [$head, $text])
{!! $head !!}: {!! $text !!}

@endforeach
@if ($button)
{!! $button[0] !!}: {!! $button[1] !!}

@endif
@foreach ($after as $text)
{!! $text !!}

@endforeach
