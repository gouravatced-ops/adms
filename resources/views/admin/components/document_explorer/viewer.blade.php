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
            background-color: #0f172a;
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
            transition: none !important;
        }

        /* Instant blackout + heavy blur class applied on screenshot / extension / snipping tool / focus loss */
        body.screenshot-protected .viewer-canvas-container,
        body.screenshot-protected #shadowHostContainer {
            filter: blur(45px) brightness(0) !important;
            opacity: 0 !important;
            visibility: hidden !important;
        }

        #screenshotBlackoutOverlay {
            position: fixed;
            inset: 0;
            z-index: 2147483646;
            background: #000000;
            color: #ffffff;
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 32px;
            backdrop-filter: blur(35px);
        }

        body.screenshot-protected #screenshotBlackoutOverlay {
            display: flex !important;
        }

        #securityToast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 2147483647;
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
                background: #000000 !important;
                height: 100% !important;
                overflow: hidden !important;
            }

            #viewerMainWrapper,
            #securityToast,
            #screenshotBlackoutOverlay {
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

    {{-- Full-Screen Blackout & Blur Shield for Screenshot / Browser Extensions / Snipping Tool / Focus Loss --}}
    <div id="screenshotBlackoutOverlay">
        <div style="max-width: 520px;">
            <i class="bx bx-shield-quarter text-danger" style="font-size: 4.5rem;"></i>
            <h4 class="text-white fw-bold mt-3 mb-2">Screen Capture &amp; Extension Protected</h4>
            <p class="text-muted mb-4" style="color: #94a3b8 !important; font-size: 0.92rem;">
                Document view is automatically blacked out and blurred when the cursor leaves the document toward the browser toolbar/extensions, or when a screenshot shortcut, plugin, or window switch is detected.
            </p>
            <button type="button" class="btn btn-primary px-4" id="btnResumeViewing">
                <i class="bx bx-show me-1"></i> Click Inside to Resume Viewing
            </button>
        </div>
    </div>

    <div id="printBlockedOverlay">
        SECURITY POLICY: Printing and downloading of this document is strictly disabled.
    </div>

    <div id="securityToast">
        <i class="bx bx-shield-x me-1"></i> Action Blocked: Downloading, printing, and screenshots are disabled.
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
                    <div class="small" style="color: #94a3b8; font-size: 0.75rem;">
                        Size: {{ $sizeFormatted }} &bull;
                        <span class="text-warning">
                            <i class="bx bx-lock-alt"></i> Protected View-Only Mode (Download, Print, Plugins &amp; Screenshot Disabled)
                        </span>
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

        {{-- Closed Shadow DOM Host for Protected Canvas Pages --}}
        <div class="viewer-canvas-container" id="shadowHostContainer">
            <div id="loadingIndicator" class="text-center py-5">
                <div class="spinner-border text-info mb-3" role="status"></div>
                <div class="fw-semibold">Rendering protected document pages...</div>
            </div>
        </div>
    </div>

    {{-- PDF.js Library for Canvas Rendering --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>
        (function() {
            const streamUrl = @json(route('admin.data.folder.stream', ['token' => $streamToken]));
            const fileExtension = @json($extension);
            const watermarkText = @json((auth('admin')->user()->admin_name ?? 'Council Office') . ' • ' . request()->ip() . ' • VIEW ONLY');
            const shadowHost = document.getElementById('shadowHostContainer');
            const pageCountIndicator = document.getElementById('pageCountIndicator');
            const zoomPercentLabel = document.getElementById('zoomPercentLabel');
            const securityToast = document.getElementById('securityToast');
            const btnResumeViewing = document.getElementById('btnResumeViewing');

            // Create a CLOSED Shadow Root so browser screenshot extensions cannot query <canvas> elements
            const closedShadow = shadowHost.attachShadow({ mode: 'closed' });
            const shadowStyle = document.createElement('style');
            shadowStyle.textContent = `
                .shadow-pages-list {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    gap: 20px;
                    width: 100%;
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
                    font-family: sans-serif;
                }
            `;
            const pagesContainer = document.createElement('div');
            pagesContainer.className = 'shadow-pages-list';
            pagesContainer.innerHTML = `
                <div style="text-align:center; padding:48px 16px; color:#f8fafc; font-family:sans-serif;">
                    Loading protected document...
                </div>
            `;
            closedShadow.appendChild(shadowStyle);
            closedShadow.appendChild(pagesContainer);

            let toastTimer = null;
            let hardLockUntil = 0;
            let blackPngBlob = null;

            const nativeToDataURL = HTMLCanvasElement.prototype.toDataURL;

            // Synchronously build a solid black PNG image blob to overwrite Windows image clipboard on PrintScreen
            (function createBlackClipboardImage() {
                try {
                    const c = document.createElement('canvas');
                    c.width = 900;
                    c.height = 500;
                    const g = c.getContext('2d');
                    g.fillStyle = '#000000';
                    g.fillRect(0, 0, c.width, c.height);
                    g.fillStyle = '#ef4444';
                    g.font = 'bold 30px sans-serif';
                    g.textAlign = 'center';
                    g.fillText('SCREENSHOT DISABLED', c.width / 2, c.height / 2 - 15);
                    g.fillStyle = '#94a3b8';
                    g.font = '18px sans-serif';
                    g.fillText('Protected Document — Screen Capture is Prohibited', c.width / 2, c.height / 2 + 25);

                    const dataUrl = nativeToDataURL.call(c, 'image/png');
                    const base64 = dataUrl.split(',')[1];
                    const binary = atob(base64);
                    const bytes = new Uint8Array(binary.length);
                    for (let i = 0; i < binary.length; i++) {
                        bytes[i] = binary.charCodeAt(i);
                    }
                    blackPngBlob = new Blob([bytes], { type: 'image/png' });
                } catch (e) {}
            })();

            function showSecurityToast(msg) {
                if (msg) {
                    securityToast.innerHTML = '<i class="bx bx-shield-x me-1"></i> ' + msg;
                }
                securityToast.style.display = 'block';
                clearTimeout(toastTimer);
                toastTimer = setTimeout(function() {
                    securityToast.style.display = 'none';
                }, 3000);
            }

            function overwriteClipboardWithBlackImage() {
                if (!navigator.clipboard) return;

                const writeNow = function() {
                    try {
                        if (blackPngBlob && window.ClipboardItem) {
                            const item = new ClipboardItem({ 'image/png': blackPngBlob });
                            navigator.clipboard.write([item]).catch(function() {
                                if (navigator.clipboard.writeText) {
                                    navigator.clipboard.writeText('').catch(function() {});
                                }
                            });
                        } else if (navigator.clipboard.writeText) {
                            navigator.clipboard.writeText('').catch(function() {});
                        }
                    } catch (e) {}
                };

                // Run immediately and at short intervals to overwrite OS PrintScreen image in clipboard
                writeNow();
                setTimeout(writeNow, 20);
                setTimeout(writeNow, 60);
                setTimeout(writeNow, 150);
                setTimeout(writeNow, 350);
                setTimeout(writeNow, 700);
            }

            function clearClipboard() {
                overwriteClipboardWithBlackImage();
            }

            function activateBlackout(reasonMsg, lockDurationMs) {
                document.body.classList.add('screenshot-protected');
                if (lockDurationMs && lockDurationMs > 0) {
                    hardLockUntil = Math.max(hardLockUntil, Date.now() + lockDurationMs);
                }
                if (reasonMsg) {
                    showSecurityToast(reasonMsg);
                }
            }

            if (btnResumeViewing) {
                btnResumeViewing.addEventListener('click', function() {
                    hardLockUntil = 0;
                    document.body.classList.remove('screenshot-protected');
                });
            }

            // 1. Poison Canvas Readback APIs used by Chrome/Edge Screenshot Extensions (toDataURL, toBlob, getImageData)
            try {
                HTMLCanvasElement.prototype.toDataURL = function() {
                    activateBlackout('Blocked: Browser plugin attempted to read document canvas.', 3000);
                    return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
                };
                HTMLCanvasElement.prototype.toBlob = function(cb) {
                    activateBlackout('Blocked: Browser plugin attempted to export document canvas.', 3000);
                    if (typeof cb === 'function') cb(null);
                };
            } catch (e) {}

            // 2. Block Screen / Tab Sharing API (navigator.mediaDevices.getDisplayMedia)
            try {
                if (navigator.mediaDevices) {
                    navigator.mediaDevices.getDisplayMedia = function() {
                        activateBlackout('Blocked: Screen / Tab capture API is disabled.', 3000);
                        return Promise.reject(new Error('Screen capture is disabled.'));
                    };
                }
            } catch (e) {}

            // 3. Block Automated Scroll-Stitching used by Full-Page Screenshot Plugins (GoFullPage, Awesome Screenshot, FireShot)
            try {
                const blockedScroll = function() {
                    activateBlackout('Blocked: Automated page-capture plugin scroll detected.', 3500);
                };
                window.scrollTo = blockedScroll;
                window.scrollBy = blockedScroll;
            } catch (e) {}

            // 4. Instant Blackout when Cursor Leaves Viewport toward Browser Toolbar / Extension Icons!
            document.documentElement.addEventListener('mouseleave', function() {
                activateBlackout('Protected: Cursor left document area (Browser Toolbar / Extension Guard).', 0);
            }, true);

            document.documentElement.addEventListener('mouseenter', function() {
                if (Date.now() >= hardLockUntil && document.hasFocus() && document.visibilityState === 'visible') {
                    document.body.classList.remove('screenshot-protected');
                }
            }, true);

            // 5. MutationObserver to detect DOM injection by Screenshot Extensions (Lightshot, Nimbus, Awesome Screenshot, etc.)
            const allowedBodyIds = new Set([
                'screenshotBlackoutOverlay',
                'printBlockedOverlay',
                'securityToast',
                'viewerMainWrapper'
            ]);

            const extensionObserver = new MutationObserver(function(mutations) {
                for (const m of mutations) {
                    for (const node of m.addedNodes) {
                        if (node.nodeType === 1) {
                            const tag = (node.tagName || '').toUpperCase();
                            const id = node.id || '';
                            if (
                                (node.parentElement === document.body && !allowedBodyIds.has(id) && tag !== 'SCRIPT') ||
                                tag === 'IFRAME' ||
                                id.toLowerCase().includes('screenshot') ||
                                id.toLowerCase().includes('lightshot') ||
                                id.toLowerCase().includes('fireshot') ||
                                id.toLowerCase().includes('nimbus') ||
                                (node.className && typeof node.className === 'string' && node.className.toLowerCase().includes('capture'))
                            ) {
                                try { node.remove(); } catch (err) {}
                                activateBlackout('Blocked: Browser screenshot extension overlay detected.', 4000);
                            }
                        }
                    }
                }
            });

            extensionObserver.observe(document.documentElement, {
                childList: true,
                subtree: true
            });

            // 6. Override window.print() completely
            window.print = function() {
                activateBlackout('Printing is disabled for this protected document.', 2500);
                return false;
            };

            // 7. Instant Blackout on Window Blur / Snipping Tool (Win+Shift+S) / Extension Popup Click
            window.addEventListener('blur', function() {
                activateBlackout('Screen blacked out: Window lost focus or extension/snipping tool opened.', 0);
            }, true);

            document.addEventListener('visibilitychange', function() {
                if (document.visibilityState !== 'visible') {
                    activateBlackout('Screen blacked out while tab is inactive.', 0);
                }
            }, true);

            setInterval(function() {
                if (!document.hasFocus() || document.visibilityState !== 'visible') {
                    if (!document.body.classList.contains('screenshot-protected')) {
                        document.body.classList.add('screenshot-protected');
                    }
                }
            }, 16);

            // 8. Block Keyboard Shortcuts & Instant Blackout on Modifier Keys (Win, Alt, Shift, Ctrl, PrintScreen, F12)
            window.addEventListener('keydown', function(e) {
                const key = (e.key || '').toLowerCase();
                const isCtrlOrCmd = e.ctrlKey || e.metaKey;

                // Immediately black out the screen the instant ANY modifier or screenshot key is pressed down
                if (
                    e.key === 'PrintScreen' ||
                    e.keyCode === 44 ||
                    e.key === 'Meta' ||
                    e.key === 'OS' ||
                    e.key === 'Control' ||
                    e.key === 'Shift' ||
                    e.key === 'Alt' ||
                    e.metaKey ||
                    e.ctrlKey ||
                    e.shiftKey ||
                    e.altKey ||
                    e.key === 'F12'
                ) {
                    activateBlackout('Protected Mode: Keyboard shortcut / screenshot key blocked.', 2500);
                    clearClipboard();
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    return false;
                }
            }, true);

            window.addEventListener('keyup', function(e) {
                if (
                    e.key === 'PrintScreen' ||
                    e.keyCode === 44 ||
                    e.key === 'Meta' ||
                    e.key === 'OS' ||
                    e.key === 'Control' ||
                    e.key === 'Shift' ||
                    e.key === 'Alt'
                ) {
                    activateBlackout('Action Blocked: Screenshot / shortcut key detected.', 3000);
                    clearClipboard();
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
            }, true);

            window.addEventListener('beforeprint', function(e) {
                activateBlackout('Printing is disabled for this document.', 2500);
                e.preventDefault();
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

            // 9. Fetch & Render Protected PDF into Closed Shadow DOM Canvases with Watermark
            let pdfDoc = null;
            let currentScale = 1.25;
            let isRendering = false;

            function drawSecurityWatermark(ctx, width, height) {
                ctx.save();
                ctx.font = 'bold 16px sans-serif';
                ctx.fillStyle = 'rgba(100, 116, 139, 0.14)';
                ctx.textAlign = 'center';
                ctx.translate(width / 2, height / 2);
                ctx.rotate(-Math.PI / 6);
                for (let y = -height; y < height; y += 160) {
                    for (let x = -width; x < width; x += 420) {
                        ctx.fillText(watermarkText, x, y);
                    }
                }
                ctx.restore();
            }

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

                pagesContainer.innerHTML = '';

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
                    pagesContainer.appendChild(wrapper);

                    await page.render({
                        canvasContext: ctx,
                        viewport: viewport
                    }).promise;

                    drawSecurityWatermark(ctx, canvas.width, canvas.height);
                }

                isRendering = false;
            }

            async function initViewer() {
                try {
                    const buffer = await fetchDocumentArrayBuffer();

                    if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(fileExtension)) {
                        const blob = new Blob([buffer]);
                        const imgUrl = URL.createObjectURL(blob);
                        const img = new Image();
                        img.onload = function() {
                            pagesContainer.innerHTML = '';
                            pageCountIndicator.textContent = '1 Page (Image)';
                            const wrapper = document.createElement('div');
                            wrapper.className = 'pdf-page-wrapper';
                            const canvas = document.createElement('canvas');
                            canvas.width = img.width;
                            canvas.height = img.height;
                            canvas.style.maxWidth = '95vw';
                            canvas.style.height = 'auto';
                            const ctx = canvas.getContext('2d');
                            ctx.drawImage(img, 0, 0);
                            drawSecurityWatermark(ctx, canvas.width, canvas.height);
                            const shield = document.createElement('div');
                            shield.className = 'pdf-page-shield';
                            wrapper.appendChild(canvas);
                            wrapper.appendChild(shield);
                            pagesContainer.appendChild(wrapper);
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
                    pagesContainer.innerHTML = `
                        <div style="background:#dc2626; color:#fff; padding:16px 24px; border-radius:8px; margin-top:24px; font-family:sans-serif;">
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
