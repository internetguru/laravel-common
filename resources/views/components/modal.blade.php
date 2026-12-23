<div id="{{ $id }}" {{ $attributes->merge(['class' => 'ig-modal' . ($open ? '' : ' d-none')]) }}>
    <div
        class="modal fade show"
        tabindex="-1"
        aria-modal="true"
        role="dialog"
        @if ($title) aria-labelledby="{{ $id }}-label" @endif
        style="display: block;"
        onclick="if (event.target === this) { window.igModal.close('{{ $id }}'); }"
    >
        <div class="modal-dialog{{ $centered ? ' modal-dialog-centered' : '' }}">
            <div class="modal-content">
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <{{ $titleTag }} class="modal-title" id="{{ $id }}-label">{{ $title }}</{{ $titleTag }}>
                        <button
                            type="button"
                            class="btn-close"
                            aria-label="{{ __('ig-common::layouts.close') }}"
                            onclick="window.igModal.close('{{ $id }}')"
                        ></button>
                    </div>

                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
</div>

@include('ig-common::components.partials.modal-script')

{{-- The script is emitted once, with the first modal rendered; Blade renders a page's content before
     its layout, so a modal earlier in the page can run before it and waits in the queue --}}
<script>window.igModal ? window.igModal.register(@js($id), @js((object) array_filter(['hash' => $hash, 'wire' => $wireOpen]))) : (window.igModalQueue ??= []).push([@js($id), @js((object) array_filter(['hash' => $hash, 'wire' => $wireOpen]))]);</script>
