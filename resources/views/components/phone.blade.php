@if (filled($number))
    <a href="{{ $href() }}" {{ $attributes->class('text-nowrap')->merge(['data-testid' => 'phone']) }}>{{ $display() }}</a>
@else
    {{ $empty }}
@endif
