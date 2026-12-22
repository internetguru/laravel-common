{{-- On its own line and wrapping, so long URLs stay readable in full. --}}
<div class="w-100 text-break"><span data-testid="share-page-url">{{ $url }}</span> <x-ig::copy-url :url="$url" icon-only /></div>
