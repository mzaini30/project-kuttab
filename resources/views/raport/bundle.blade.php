@foreach ($items as $i => $item)
    @if ($i > 0)
        <div style="page-break-before: always;"></div>
    @endif
    @include($item['view'], $item['data'])
@endforeach
