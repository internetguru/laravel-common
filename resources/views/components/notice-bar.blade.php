@if ($sortedNotices)
    <div class="container-fluid alert alert-{{ $variant }} mb-0 rounded-0{{ $shown ? '' : ' d-none' }}" data-testid="{{ $testid }}">
        <ul class="ig-notices list-unstyled mb-0" role="list" x-data="noticeBar" x-on:ig-notices-changed.window="refresh()" data-set="{{ $set }}" @if ($remembered !== null) data-remembered="{{ $remembered }}" @endif>
            @foreach ($sortedNotices as $notice)
                <li @class(['ig-notice', "ig-notice-{$notice->type}", $notice->class, 'ig-notice-open' => $notice === $open, 'd-none' => $notice->hidden]) data-type="{{ $notice->type }}" data-key="{{ $notice->key() }}" @if ($notice->testid) data-testid="{{ $notice->testid }}" @endif @if (! in_array($notice, $shown, true)) hidden @endif>
                    <button type="button" class="ig-notice-toggle" aria-expanded="{{ $notice === $open ? 'true' : 'false' }}" x-on:click="toggle($el.parentElement)">{{ $notice->iconHtml() }}<span class="ig-notice-label">{{ $notice->chipLabel() }}</span><span class="ig-notice-colon">:</span></button>
                    <span class="ig-notice-description" @if ($notice !== $open) hidden @endif>{!! $notice->description !!}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
