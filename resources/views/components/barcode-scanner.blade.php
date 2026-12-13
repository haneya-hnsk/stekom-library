@props([
    'target',
    'label' => 'Scan barcode',
])

<button
    type="button"
    class="btn btn-outline-secondary"
    data-barcode-scanner-trigger
    data-barcode-target="{{ $target }}"
>
    {{ $label }}
</button>

<div
    class="modal fade"
    tabindex="-1"
    role="dialog"
    aria-modal="true"
    aria-label="{{ $label }}"
    data-barcode-scanner-modal
    data-barcode-target="{{ $target }}"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5">{{ $label }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted">Arahkan kamera ke barcode. Kode yang terbaca akan dimasukkan ke kolom buku.</p>
                <div class="ratio ratio-4x3 overflow-hidden rounded bg-dark">
                    <video
                        class="h-100 w-100 object-fit-contain"
                        muted
                        playsinline
                        data-barcode-scanner-video
                    ></video>
                </div>
                <p class="mt-3 mb-0" role="status" aria-live="polite" data-barcode-scanner-status>
                    Siap memindai barcode.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
