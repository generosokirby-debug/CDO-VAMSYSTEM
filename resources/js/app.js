import './alert.js';

const themeChoices = document.querySelectorAll('[data-theme-choice]');
const savedTheme = document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';

themeChoices.forEach((choice) => {
    choice.checked = choice.value === savedTheme;
    choice.addEventListener('change', () => {
        if (!choice.checked) {
            return;
        }

        if (choice.value === 'dark') {
            document.documentElement.dataset.theme = 'dark';
        } else {
            delete document.documentElement.dataset.theme;
        }

        try {
            localStorage.setItem('cdo-theme', choice.value);
        } catch (error) {
            console.error('Unable to save the appearance preference.', error);
        }
    });
});

const sidebar = document.getElementById('dashboard-sidebar');
const sidebarToggle = document.getElementById('sidebar-toggle');
const sidebarLogoToggle = document.getElementById('sidebar-logo-toggle');
const mobileSidebarToggle = document.getElementById('sidebar-mobile-toggle');
const sidebarOverlay = document.getElementById('sidebar-overlay');
const dashboardContent = document.getElementById('dashboard-content');
const desktopViewport = window.matchMedia('(min-width: 1024px)');

if (sidebar && sidebarToggle && sidebarLogoToggle && mobileSidebarToggle && sidebarOverlay && dashboardContent) {
    const closeSidebar = () => {
        sidebar.classList.add('-translate-x-full');
        sidebarOverlay.classList.add('hidden');
        mobileSidebarToggle.setAttribute('aria-expanded', 'false');
        mobileSidebarToggle.setAttribute('aria-label', 'Open navigation');
        sidebarToggle.setAttribute('aria-expanded', 'false');
        sidebarToggle.setAttribute('aria-label', 'Open navigation');
    };

    const openSidebar = () => {
        sidebar.classList.remove('-translate-x-full');
        sidebarOverlay.classList.remove('hidden');
        mobileSidebarToggle.setAttribute('aria-expanded', 'true');
        mobileSidebarToggle.setAttribute('aria-label', 'Close navigation');
        sidebarToggle.setAttribute('aria-expanded', 'true');
        sidebarToggle.setAttribute('aria-label', 'Close navigation');
    };

    const setSidebarCollapsed = (collapsed) => {
        sidebar.classList.toggle('sidebar-collapsed', collapsed);
        dashboardContent.classList.toggle('sidebar-content-collapsed', collapsed);
        sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
        sidebarToggle.setAttribute('aria-label', 'Collapse sidebar');
        sidebarLogoToggle.setAttribute('aria-expanded', String(!collapsed));
    };

    sidebarToggle.addEventListener('click', () => {
        if (!desktopViewport.matches) {
            closeSidebar();

            return;
        }

        setSidebarCollapsed(true);
    });

    sidebarLogoToggle.addEventListener('click', () => setSidebarCollapsed(false));
    mobileSidebarToggle.addEventListener('click', openSidebar);
    sidebarOverlay.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !desktopViewport.matches && mobileSidebarToggle.getAttribute('aria-expanded') === 'true') {
            closeSidebar();
        }
    });

    desktopViewport.addEventListener('change', () => {
        if (desktopViewport.matches) {
            sidebar.classList.remove('-translate-x-full');
            sidebarOverlay.classList.add('hidden');
            mobileSidebarToggle.setAttribute('aria-expanded', 'false');
            mobileSidebarToggle.setAttribute('aria-label', 'Open navigation');
            sidebarToggle.setAttribute('aria-expanded', String(!sidebar.classList.contains('sidebar-collapsed')));
            sidebarToggle.setAttribute('aria-label', 'Collapse sidebar');

            return;
        }

        setSidebarCollapsed(false);
        closeSidebar();
    });
}

const profilePhotoInput = document.querySelector('[data-profile-photo-input]');
const profilePhotoPreview = document.getElementById('profile-photo-preview');
const profilePhotoFallback = document.getElementById('profile-photo-fallback');

if (profilePhotoInput && profilePhotoPreview && profilePhotoFallback) {
    let previewUrl = null;

    profilePhotoInput.addEventListener('change', () => {
        const selectedFile = profilePhotoInput.files?.[0];

        if (!selectedFile) {
            return;
        }

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }

        previewUrl = URL.createObjectURL(selectedFile);
        profilePhotoPreview.src = previewUrl;
        profilePhotoPreview.classList.remove('hidden');
        profilePhotoFallback.classList.add('hidden');
    });

    window.addEventListener('beforeunload', () => {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }
    });
}

const scannerForm = document.querySelector('[data-qr-scanner-form]');

if (scannerForm) {
    const cameraStart = document.querySelector('[data-camera-start]');
    const cameraStop = document.querySelector('[data-camera-stop]');
    const cameraPreview = document.querySelector('[data-camera-preview]');
    const cameraMessage = document.querySelector('[data-camera-message]');
    const scanResult = document.querySelector('[data-scan-result]');
    const codeInput = scannerForm.querySelector('[name="code"]');
    let cameraStream = null;
    let detector = null;
    let frameRequest = null;
    let sendingScan = false;

    const stopCamera = () => {
        if (frameRequest !== null) {
            cancelAnimationFrame(frameRequest);
            frameRequest = null;
        }

        cameraStream?.getTracks().forEach((track) => track.stop());
        cameraStream = null;
        cameraPreview.srcObject = null;
        cameraPreview.hidden = true;
        cameraStart.hidden = false;
        cameraStop.hidden = true;
    };

    const scanFrame = async () => {
        if (!cameraStream || sendingScan) {
            return;
        }

        try {
            const detectedCodes = await detector.detect(cameraPreview);
            const detectedCode = detectedCodes.find((code) => code.rawValue);

            if (detectedCode) {
                codeInput.value = detectedCode.rawValue;
                scannerForm.requestSubmit();

                return;
            }
        } catch (error) {
            console.error('Unable to read a QR code from the camera.', error);
            cameraMessage.textContent = 'The camera could not read this QR code. You can paste its content below.';
        }

        frameRequest = requestAnimationFrame(scanFrame);
    };

    cameraStart.addEventListener('click', async () => {
        if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
            cameraMessage.textContent = 'Camera scanning is not supported in this browser. Paste the QR content below instead.';

            return;
        }

        try {
            detector = new BarcodeDetector({ formats: ['qr_code'] });
            cameraStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            cameraPreview.srcObject = cameraStream;
            cameraPreview.hidden = false;
            cameraStart.hidden = true;
            cameraStop.hidden = false;
            await cameraPreview.play();
            cameraMessage.textContent = 'Point the camera at a vehicle QR pass.';
            frameRequest = requestAnimationFrame(scanFrame);
        } catch (error) {
            console.error('Unable to start the QR scanner camera.', error);
            cameraMessage.textContent = 'Camera access could not start. Check browser permissions or paste the QR content below.';
            stopCamera();
        }
    });

    cameraStop.addEventListener('click', stopCamera);

    scannerForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        sendingScan = true;
        stopCamera();
        scanResult.textContent = 'Verifying pass…';

        try {
            const response = await fetch(scannerForm.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: new FormData(scannerForm),
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'The pass could not be verified.');
            }

            scanResult.textContent = `${result.scan_result}: ${result.message}${result.plate_number ? ` (${result.plate_number})` : ''}`;
            scanResult.classList.toggle('text-emerald-700', result.access_status === 'granted');
            scanResult.classList.toggle('text-rose-700', result.access_status === 'denied');
            codeInput.value = '';
        } catch (error) {
            console.error('QR pass verification failed.', error);
            scanResult.textContent = error.message || 'The pass could not be verified.';
            scanResult.classList.add('text-rose-700');
        } finally {
            sendingScan = false;
        }
    });

    window.addEventListener('beforeunload', stopCamera);
}
