<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Secure Document Viewer — {{ $fileName }}</title>

    <link rel="icon" type="image/x-icon" href="{{ asset('assets/admin/assets/img/favicon/favicon.ico') }}" />
    <link rel="stylesheet" href="{{ asset('assets/admin/assets/vendor/fonts/boxicons.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/admin/assets/vendor/css/core.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/admin/assets/vendor/css/theme-default.css') }}" />

    <style>
        * {
            -webkit-user-select: none !important;
            -moz-user-select: none !important;
            -ms-user-select: none !important;
            user-select: none !important;
            -webkit-touch-callout: none !important;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            height: 100%;
            background-color: #1e293b;
            color: #f8fafc;
            overflow-x: hidden;
            font-family: 'Public Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        .viewer-topbar {
            position: sticky;
            top: 0;
            z-index: 1050;
            background: #0f172a;
            border-bottom: 1px solid #334155;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
        }

        .viewer-file-title {
            font-weight: 600;
            font-size: 0.95rem;
            color: #ffffff;
            max-width: 480px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .viewer-canvas-container {
            padding: 24px 16px 60px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
            min-height: calc(100vh - 64px);
        }

        .pdf-page-wrapper {
            position: relative;
            background: #ffffff;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.45);
            border-radius: 4px;
            overflow: hidden;
        }

        .pdf-page-wrapper canvas {
            display: block;
            pointer-events: none;
        }

        /* Transparent shield over every page to block canvas context-menu / drag / save */
        .pdf-page-shield {
            position: absolute;
            inset: 0;
            z-index: 10;
            background: transparent;
        }

        .page-number-badge {
            position: absolute;
            bottom: 10px;
            right: 12px;
            z-index: 15;
            background: rgba(15, 23, 42, 0.78);
            color: #f8fafc;
            font-size: 0.75rem;
            padding: 3px 10px;
            border-radius: 12px;
            pointer-events: none;
        }

        #securityToast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 2000;
            background: #dc2626;
            color: #ffffff;
            padding: 12px 18px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            box-shadow: 0 8px 24px rgba(220, 38, 38, 0.45);
            display: none;
        }

        #printBlockedOverlay {
            display: none;
        }

        /* Strictly block printing via CSS @media print */
        @media print {
            html,
            body {
                background: #ffffff !important;
                height: 100% !important;
                overflow: hidden !important;
            }

            #viewerMainWrapper,
            #securityToast {
                display: none !important;
                visibility: hidden !important;
            }

            #printBlockedOverlay {
                display: flex !important;
                align-items: center;
                justify-content: center;
                height: 100vh;
                text-align: center;
                color: #dc2626;
                font-size: 22px;
                font-weight: 700;
                padding: 40px;
            }
        }
    </style>
</head>

<body oncontextmenu="return false;" ondragstart="return false;" onselectstart="return false;">

    <div id="printBlockedOverlay">
        SECURITY POLICY: Printing and downloading of this document is strictly disabled.
    </div>

    <div id="securityToast">
        <i class="bx bx-shield-x me-1"></i> Action Blocked: Downloading and printing are disabled for security.
    </div>

    <div id="viewerMainWrapper">
        {{-- Sticky Top Control Bar (No Download / No Print Buttons) --}}
        <div class="viewer-topbar">
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-danger px-2 py-2">
                    <i class="bx bxs-file-pdf fs-5"></i>
                </span>
                <div>
                    <div class="viewer-file-title" title="{{ $fileName }}">{{ $fileName }}</div>
                    <div class="small text-slate-300" style="color: #94a3b8; font-size: 0.75rem;">
                        Size: {{ $sizeFormatted }} &bull;
                        <span class="text-warning"><i class="bx bx-lock-alt"></i> Protected View-Only Mode (Download &amp; Ctrl+P Disabled)</span>
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-secondary px-3 py-2" id="pageCountIndicator">
                    Loading pages...
                </span>

                <div class="btn-group btn-group-sm" role="group" aria-label="Zoom Controls">
                    <button type="button" class="btn btn-outline-light" id="btnZoomOut" title="Zoom Out">
                        <i class="bx bx-minus"></i>
                    </button>
                    <button type="button" class="btn btn-outline-light" id="btnZoomReset" title="Reset Zoom">
                        <span id="zoomPercentLabel">125%</span>
                    </button>
                    <button type="button" class="btn btn-outline-light" id="btnZoomIn" title="Zoom In">
                        <i class="bx bx-plus"></i>
                    </button>
                </div>

                <button type="button" class="btn btn-sm btn-danger ms-2" onclick="window.close();">
                    <i class="bx bx-x me-1"></i> Close Tab
                </button>
            </div>
        </div>

        {{-- Main Canvas Area --}}
        <div class="viewer-canvas-container" id="canvasContainer">
            <div id="loadingIndicator" class="text-center py-5">
                <div class="spinner-border text-info mb-3" role="status"></div>
                <div class="fw-semibold">Rendering protected document pages...</div>
            </div>
        </div>
    </div>

    {{-- PDF.js Library for Canvas Rendering (No Browser PDF Toolbar / No Download Button) --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>
        (function() {
            const streamUrl = @json(route('admin.data.folder.stream', ['token' => $streamToken]));
            const fileExtension = @json($extension);
            const canvasContainer = document.getElementById('canvasContainer');
            const loadingIndicator = document.getElementById('loadingIndicator');
            const pageCountIndicator = document.getElementById('pageCountIndicator');
            const zoomPercentLabel = document.getElementById('zoomPercentLabel');
            const securityToast = document.getElementById('securityToast');

            let toastTimer = null;
            function showSecurityToast(msg) {
                if (msg) {
                    securityToast.innerHTML = '<i class="bx bx-shield-x me-1"></i> ' + msg;
                }
                securityToast.style.display = 'block';
                clearTimeout(toastTimer);
                toastTimer = setTimeout(function() {
                    securityToast.style.display = 'none';
                }, 2800);
            }

            // 1. Override window.print() completely
            window.print = function() {
                showSecurityToast('Printing is disabled for this protected document.');
                return false;
            };

            // 2. Block Ctrl+P, Cmd+P, Ctrl+S, Cmd+S, Ctrl+U, Ctrl+Shift+I/J/C, F12, PrintScreen
            window.addEventListener('keydown', function(e) {
                const key = (e.key || '').toLowerCase();
                const isCtrlOrCmd = e.ctrlKey || e.metaKey;

                if (
                    (isCtrlOrCmd && (key === 'p' || key === 's' || key === 'u' || key === 'c' || key === 'a')) ||
                    (isCtrlOrCmd && e.shiftKey && (key === 'i' || key === 'j' || key === 'c' || key === 's' || key === 'p')) ||
                    e.key === 'F12' ||
                    e.key === 'PrintScreen' ||
                    e.keyCode === 44
                ) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    showSecurityToast('Action Blocked: Printing & saving shortcuts (Ctrl+P / Ctrl+S) are disabled.');
                    return false;
                }
            }, true);

            window.addEventListener('keyup', function(e) {
                if (e.key === 'PrintScreen' || e.keyCode === 44) {
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText('').catch(function() {});
                    }
                    showSecurityToast('Screenshots are restricted on protected documents.');
                }
            }, true);

            window.addEventListener('beforeprint', function(e) {
                e.preventDefault();
                showSecurityToast('Printing is disabled for this document.');
            });

            document.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                showSecurityToast('Right-click is disabled on protected documents.');
                return false;
            }, true);

            document.addEventListener('copy', function(e) {
                e.preventDefault();
                return false;
            }, true);

            // 3. Fetch protected binary stream via XHR (with X-Requested-With header)
            let pdfDoc = null;
            let currentScale = 1.25;
            let isRendering = false;

            function fetchDocumentArrayBuffer() {
                return new Promise(function(resolve, reject) {
                    const xhr = new XMLHttpRequest();
                    xhr.open('GET', streamUrl, true);
                    xhr.responseType = 'arraybuffer';
                    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                    xhr.onload = function() {
                        if (xhr.status >= 200 && xhr.status < 300) {
                            resolve(xhr.response);
                        } else {
                            reject(new Error('Failed to load document stream (HTTP ' + xhr.status + ')'));
                        }
                    };
                    xhr.onerror = function() {
                        reject(new Error('Network error while loading protected document.'));
                    };
                    xhr.send();
                });
            }

            async function renderAllPages() {
                if (!pdfDoc || isRendering) return;
                isRendering = true;
                zoomPercentLabel.textContent = Math.round(currentScale * 100) + '%';

                // Clear existing rendered pages
                canvasContainer.innerHTML = '';

                for (let pageNum = 1; pageNum <= pdfDoc.numPages; pageNum++) {
                    const page = await pdfDoc.getPage(pageNum);
                    const viewport = page.getViewport({ scale: currentScale });

                    const wrapper = document.createElement('div');
                    wrapper.className = 'pdf-page-wrapper';
                    wrapper.style.width = Math.floor(viewport.width) + 'px';
                    wrapper.style.height = Math.floor(viewport.height) + 'px';

                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d');
                    canvas.width = Math.floor(viewport.width);
                    canvas.height = Math.floor(viewport.height);

                    const shield = document.createElement('div');
                    shield.className = 'pdf-page-shield';

                    const badge = document.createElement('div');
                    badge.className = 'page-number-badge';
                    badge.textContent = 'Page ' + pageNum + ' of ' + pdfDoc.numPages;

                    wrapper.appendChild(canvas);
                    wrapper.appendChild(shield);
                    wrapper.appendChild(badge);
                    canvasContainer.appendChild(wrapper);

                    await page.render({
                        canvasContext: ctx,
                        viewport: viewport
                    }).promise;
                }

                isRendering = false;
            }

            async function initViewer() {
                try {
                    const buffer = await fetchDocumentArrayBuffer();

                    // Handle image files on canvas if non-PDF
                    if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(fileExtension)) {
                        const blob = new Blob([buffer]);
                        const imgUrl = URL.createObjectURL(blob);
                        const img = new Image();
                        img.onload = function() {
                            canvasContainer.innerHTML = '';
                            pageCountIndicator.textContent = '1 Page (Image)';
                            const wrapper = document.createElement('div');
                            wrapper.className = 'pdf-page-wrapper';
                            const canvas = document.createElement('canvas');
                            canvas.width = img.width;
                            canvas.height = img.height;
                            canvas.style.maxWidth = '95vw';
                            canvas.style.height = 'auto';
                            canvas.getContext('2d').drawImage(img, 0, 0);
                            const shield = document.createElement('div');
                            shield.className = 'pdf-page-shield';
                            wrapper.appendChild(canvas);
                            wrapper.appendChild(shield);
                            canvasContainer.appendChild(wrapper);
                            URL.revokeObjectURL(imgUrl);
                        };
                        img.src = imgUrl;
                        return;
                    }

                    if (!window.pdfjsLib) {
                        throw new Error('PDF rendering library could not be loaded.');
                    }

                    window.pdfjsLib.GlobalWorkerOptions.workerSrc =
                        'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

                    const loadingTask = window.pdfjsLib.getDocument({ data: buffer });
                    pdfDoc = await loadingTask.promise;

                    pageCountIndicator.textContent = 'Total Pages: ' + pdfDoc.numPages;
                    await renderAllPages();
                } catch (err) {
                    canvasContainer.innerHTML = `
                        <div class="alert alert-danger mt-4">
                            <strong>Unable to render document:</strong> ${err.message || 'Unknown error'}
                        </div>
                    `;
                }
            }

            document.getElementById('btnZoomIn').addEventListener('click', function() {
                if (currentScale < 2.5 && !isRendering) {
                    currentScale = +(currentScale + 0.25).toFixed(2);
                    renderAllPages();
                }
            });

            document.getElementById('btnZoomOut').addEventListener('click', function() {
                if (currentScale > 0.5 && !isRendering) {
                    currentScale = +(currentScale - 0.25).toFixed(2);
                    renderAllPages();
                }
            });

            document.getElementById('btnZoomReset').addEventListener('click', function() {
                if (!isRendering) {
                    currentScale = 1.25;
                    renderAllPages();
                }
            });

            initViewer();
        })();
    </script>
</body>

</html>

