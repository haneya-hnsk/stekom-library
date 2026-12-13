import { BrowserMultiFormatReader } from '@zxing/browser';

const activeScanners = new WeakMap();
const initializedRoots = new WeakSet();

function updateStatus(modal, message, isError = false) {
    const status = modal.querySelector('[data-barcode-scanner-status]');

    status.textContent = message;
    status.classList.toggle('text-danger', isError);
    status.classList.toggle('text-muted', !isError);
}

function stopScanner(modal) {
    const scanner = activeScanners.get(modal);

    if (!scanner) {
        return;
    }

    scanner.stopped = true;
    scanner.controls?.stop();
    scanner.video.srcObject?.getTracks?.().forEach((track) => track.stop());
    scanner.video.srcObject = null;
    activeScanners.delete(modal);
}

function cameraErrorMessage(error) {
    if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
        return 'Akses kamera ditolak. Izinkan akses kamera di browser lalu coba lagi.';
    }

    if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
        return 'Kamera tidak ditemukan pada perangkat ini.';
    }

    return 'Kamera tidak dapat dibuka. Periksa izin kamera dan coba lagi.';
}

async function startScanner(modal) {
    stopScanner(modal);

    const scanner = {
        controls: null,
        stopped: false,
        video: modal.querySelector('[data-barcode-scanner-video]'),
    };

    activeScanners.set(modal, scanner);
    updateStatus(modal, 'Meminta izin kamera...');

    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
        updateStatus(modal, 'Kamera memerlukan HTTPS atau localhost.', true);
        stopScanner(modal);

        return;
    }

    try {
        const reader = new BrowserMultiFormatReader();

        const controls = await reader.decodeFromVideoDevice(undefined, scanner.video, (result, error, controls) => {
            if (scanner.stopped || !result) {
                return;
            }

            scanner.controls = controls;

            const target = document.getElementById(modal.dataset.barcodeTarget);

            if (!target) {
                updateStatus(modal, 'Kolom tujuan barcode tidak ditemukan.', true);
                stopScanner(modal);

                return;
            }

            target.value = result.getText();
            target.dispatchEvent(new Event('input', { bubbles: true }));
            target.dispatchEvent(new Event('change', { bubbles: true }));
            updateStatus(modal, 'Barcode berhasil dipindai.');
            stopScanner(modal);
            window.bootstrap.Modal.getOrCreateInstance(modal).hide();
        });

        scanner.controls = controls;

        if (scanner.stopped) {
            controls.stop();
        } else {
            updateStatus(modal, 'Memindai barcode...');
        }
    } catch (error) {
        if (!scanner.stopped) {
            updateStatus(modal, cameraErrorMessage(error), true);
            stopScanner(modal);
        }
    }
}

export function initializeBarcodeScanners(root = document) {
    if (initializedRoots.has(root)) {
        return;
    }

    initializedRoots.add(root);

    root.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const trigger = event.target.closest('[data-barcode-scanner-trigger]');

        if (!trigger || !root.contains(trigger)) {
            return;
        }

        const modal = trigger.nextElementSibling;

        if (!modal?.matches('[data-barcode-scanner-modal]')) {
            return;
        }

        if (!window.bootstrap?.Modal) {
            updateStatus(modal, 'Komponen pemindai tidak tersedia. Muat ulang halaman dan coba lagi.', true);

            return;
        }

        window.bootstrap.Modal.getOrCreateInstance(modal).show();
    });

    root.addEventListener('shown.bs.modal', (event) => {
        if (event.target instanceof Element && event.target.matches('[data-barcode-scanner-modal]')) {
            startScanner(event.target);
        }
    });

    root.addEventListener('hidden.bs.modal', (event) => {
        if (event.target instanceof Element && event.target.matches('[data-barcode-scanner-modal]')) {
            stopScanner(event.target);
        }
    });
}

initializeBarcodeScanners();
