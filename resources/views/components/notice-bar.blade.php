@if ($sortedNotices)
    <div class="container-fluid alert alert-{{ $variant }} mb-0 rounded-0{{ $open ? '' : ' d-none' }}" data-testid="{{ $testid }}">
        <ul class="ig-notices list-unstyled mb-0" role="list" x-data="noticeBar" x-on:ig-notices-changed.window="refresh()">
            @foreach ($sortedNotices as $notice)
                <li @class(['ig-notice', "ig-notice-{$notice->type}", $notice->class, 'ig-notice-open' => $notice === $open, 'd-none' => $notice->hidden]) data-type="{{ $notice->type }}" @if ($notice->testid) data-testid="{{ $notice->testid }}" @endif>
                    <button type="button" class="ig-notice-chip" aria-expanded="false" x-on:click="choose($el.parentElement)" @if ($notice === $open) hidden @endif>{{ $notice->iconHtml() }}{{ $notice->chipLabel() }}</button>
                    <span class="ig-notice-text" tabindex="-1" @if ($notice !== $open) hidden @endif>{{ $notice->iconHtml() }} @if ($notice->label)<strong>{{ $notice->label }}:</strong> @endif{!! $notice->description !!}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
