{{-- Wrapping, so long URLs stay readable in full. --}}
<div class="w-100 d-flex align-items-center justify-content-between column-gap-2 border rounded px-3 py-2"><span class="text-break" data-testid="share-page-url">{{ $url }}</span> <x-ig::copy-url :url="$url" icon-only /></div>
