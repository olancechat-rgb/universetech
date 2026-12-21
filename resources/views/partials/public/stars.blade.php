@php
    /** @var float|null $rating  @var int $size px per star */
    $rating = (float) ($rating ?? 0);
    $size = (int) ($size ?? 14);
    $path = 'M12 2l3 6.6 7 .8-5.2 4.8L18.3 21 12 17.3 5.7 21l1.5-6.8L2 9.4l7-.8z';
@endphp
<span class="stars" aria-label="Rated {{ round($rating, 1) }} out of 5">
  @foreach (range(1, 5) as $i)
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="currentColor" @if ($i > round($rating)) opacity=".35" @endif><path d="{{ $path }}"/></svg>
  @endforeach
</span>
