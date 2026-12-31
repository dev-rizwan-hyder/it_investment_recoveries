/* jshint ignore:start */
/* eslint-disable */
/**
 * Item Intake - Part 1: Refurb / E-commerce Intake
 * Handles: Refurb/E-commerce Intake, eBay Product Intake, Refurbished Intake
 */

(function () {
    if (typeof ItemIntakeManager === "undefined") {
        console.error("ItemIntakeManager base class not found. Ensure item-intake.js is loaded first.");
        return;
    }

    ItemIntakeManager.prototype.applyRefurbUI = function () {
        const ebayFolderTypeWrapper = document.getElementById("ebay-folder-type-wrapper");
        const ebayPersonFieldWrapper = document.getElementById("ebay-person-field-wrapper");
        const ebayLinksSection = document.getElementById("ebay-links-section");
        const ebayLinkWrapper = document.getElementById("ebay-link-wrapper");
        const websiteLinkWrapper = document.getElementById("website-link-wrapper");
        const socialMediaLinkWrapper = document.getElementById("social-media-link-wrapper");
        const categorySelectionWrapper = document.getElementById("category-selection-wrapper");
        const brandWrapper = document.getElementById("brand-wrapper");
        const modelWrapper = document.getElementById("model-wrapper");
        const itemNameLabel = document.getElementById("item-name-label");
        const intakeEmployeeWrapper = document.getElementById("intake-employee-wrapper");
        const cameraBtnWrapper = document.getElementById("camera-capture-btn-wrapper");
        const parcelDimensionsWrapper = document.getElementById("parcel-dimensions-wrapper");

        if (ebayFolderTypeWrapper) ebayFolderTypeWrapper.classList.remove("hidden");
        if (ebayPersonFieldWrapper) ebayPersonFieldWrapper.classList.remove("hidden");
        if (parcelDimensionsWrapper) parcelDimensionsWrapper.classList.remove("hidden");
        if (ebayLinksSection) ebayLinksSection.classList.remove("hidden");
        if (ebayLinkWrapper) ebayLinkWrapper.classList.remove("hidden");
        if (websiteLinkWrapper) websiteLinkWrapper.classList.remove("hidden");
        if (socialMediaLinkWrapper) socialMediaLinkWrapper.classList.remove("hidden");
        if (categorySelectionWrapper) {
            categorySelectionWrapper.classList.remove("hidden");
            const mainCatSelect = document.getElementById("main-category-select");
            if (mainCatSelect && mainCatSelect.options.length <= 1 && typeof this.loadCategories === "function") {
                this.loadCategories();
            }
        }
        if (brandWrapper) brandWrapper.classList.add("hidden");
        if (modelWrapper) modelWrapper.classList.add("hidden");
        if (intakeEmployeeWrapper) intakeEmployeeWrapper.classList.remove("hidden");
        if (itemNameLabel) itemNameLabel.textContent = "Item Name/ Description *";
        if (cameraBtnWrapper) cameraBtnWrapper.classList.remove("hidden");
    };

    ItemIntakeManager.prototype.printSerialLabel = function () {
        const serialField = document.getElementById("serial-number-field");
        const serial = (serialField ? serialField.value : "").trim();
        if (!serial) {
            alert("Please enter or generate a serial number first before printing.");
            if (serialField) serialField.focus();
            return;
        }

        const getSelectText = (selector) => {
            const el = document.querySelector(selector);
            if (!el || !el.value) return "";
            const opt = el.options[el.selectedIndex];
            const txt = opt ? (opt.textContent || "").trim() : "";
            return /^select\b/i.test(txt) ? "" : txt;
        };

        const getInputVal = (selector) => {
            const el = document.querySelector(selector);
            return el ? (el.value || "").trim() : "";
        };

        const esc = (val) =>
            String(val ?? "").replace(/[&<>"']/g, (ch) => ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#39;",
            }[ch]));

        const folderType = getSelectText("#ebay-folder-type-select") || getInputVal("#ebay-folder-type-select") || "N/A";
        const category = getSelectText("#main-category-select") || "N/A";
        const subCategory = getSelectText("#sub-category-select") || "—";
        const subSubCategory = getSelectText("#sub-sub-category-select") || "—";
        const itemName = getInputVal('input[name="item_name"]') || "N/A";
        const location = getInputVal('input[name="put_away_location"]') || "N/A";
        const grade = getSelectText('select[name="grade"]') || "N/A";
        const rawValue = getInputVal('input[name="estimated_value"]');
        const valueDisplay = rawValue !== "" && !Number.isNaN(Number(rawValue))
            ? "$" + Number(rawValue).toFixed(2)
            : "$0.00";
        const rawWeight = getInputVal('input[name="weight"]');
        const weightDisplay = rawWeight !== "" && !Number.isNaN(Number(rawWeight))
            ? Number(rawWeight).toFixed(2) + " lbs"
            : "0.00 lbs";
        const rawQty = getInputVal('input[name="quantity"]');
        const qtyDisplay = rawQty !== "" ? rawQty : "1";

        const printWindow = window.open("", "_blank", "height=620,width=480");
        if (!printWindow) {
            alert("Popup blocked! Please allow popups for this site to print.");
            return;
        }

        const jsSafeSerial = JSON.stringify(serial);

        printWindow.document.write(`<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Item Label - ${esc(serial)}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }
        body {
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .label-card {
            width: 3in;
            background: #fff;
            border: 1.5px solid #0f172a;
            border-radius: 4px;
            padding: 0.14in 0.15in 0.12in;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
            overflow: hidden;
        }
        .label-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            border-bottom: 1.5px solid #0f172a;
            padding-bottom: 5px;
        }
        .brand-title {
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #334155;
        }
        .folder-badge {
            background: #0f172a;
            color: #fff;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 2px 7px;
            border-radius: 3px;
            white-space: nowrap;
        }
        .section {
            border-bottom: 1px solid #cbd5e1;
            padding: 5px 0;
        }
        .field-label {
            font-size: 7px;
            font-weight: 800;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            color: #64748b;
            line-height: 1.1;
            margin-bottom: 1px;
        }
        .item-name {
            font-size: 11px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.22;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }
        .field-value {
            font-size: 9.5px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
            word-break: break-word;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px 8px;
        }
        .grid-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 0.8fr;
            gap: 4px 6px;
        }
        .cell {
            min-width: 0;
        }
        .barcode-block {
            padding-top: 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .barcode-block .field-label {
            margin-bottom: 2px;
        }
        #serial-barcode-svg {
            width: 100%;
            max-width: 2.65in;
            height: auto;
            display: block;
        }
        .print-actions {
            margin-top: 14px;
            text-align: center;
        }
        .print-actions button {
            background: #0f172a;
            color: #fff;
            border: none;
            padding: 9px 22px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
        }
        .print-actions button:hover {
            background: #2563eb;
        }
        @page {
            size: 3in auto;
            margin: 0;
        }
        @media print {
            html, body {
                background: #fff !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 3in !important;
                height: auto !important;
                min-height: 0 !important;
                display: block !important;
            }
            .label-card {
                width: 3in !important;
                height: auto !important;
                border: 1px solid #0f172a !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                page-break-inside: avoid !important;
            }
            .print-actions {
                display: none !important;
            }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"><\/script>
</head>
<body>
    <div class="label-card">
        <div>
            <div class="label-header">
                <span class="brand-title">Item Intake Label</span>
                <span class="folder-badge">${esc(folderType)}</span>
            </div>

            <div class="section">
                <div class="field-label">Item Name / Description</div>
                <div class="item-name">${esc(itemName)}</div>
            </div>

            <div class="section">
                <div class="field-label">Category</div>
                <div class="field-value">${esc(category)}</div>
            </div>

            <div class="section grid-2">
                <div class="cell">
                    <div class="field-label">Sub Category</div>
                    <div class="field-value">${esc(subCategory)}</div>
                </div>
                <div class="cell">
                    <div class="field-label">Sub Sub Category</div>
                    <div class="field-value">${esc(subSubCategory)}</div>
                </div>
            </div>

            <div class="section">
                <div class="field-label">Location</div>
                <div class="field-value">${esc(location)}</div>
            </div>

            <div class="section">
                <div class="field-label">Grade</div>
                <div class="field-value">${esc(grade)}</div>
            </div>

            <div class="section grid-3">
                <div class="cell">
                    <div class="field-label">Value ($)</div>
                    <div class="field-value">${esc(valueDisplay)}</div>
                </div>
                <div class="cell">
                    <div class="field-label">Weight</div>
                    <div class="field-value">${esc(weightDisplay)}</div>
                </div>
                <div class="cell">
                    <div class="field-label">Qty</div>
                    <div class="field-value">${esc(qtyDisplay)}</div>
                </div>
            </div>
        </div>

        <div class="barcode-block">
            <div class="field-label">Serial Number</div>
            <svg id="serial-barcode-svg"></svg>
        </div>
    </div>

    <div class="print-actions">
        <button onclick="window.print()">Print</button>
    </div>

    <script>
        window.onload = function() {
            try {
                if (window.JsBarcode) {
                    JsBarcode("#serial-barcode-svg", ${jsSafeSerial}, {
                        format: "CODE128",
                        width: 1.8,
                        height: 46,
                        displayValue: true,
                        font: "monospace",
                        fontSize: 13,
                        fontOptions: "bold",
                        textMargin: 3,
                        margin: 2
                    });
                }
            } catch (err) {
                console.error("Barcode render error:", err);
            }
            setTimeout(function() {
                window.print();
            }, 300);
        };
    <\/script>
</body>
</html>`);
        printWindow.document.close();
    };

    ItemIntakeManager.prototype.scanSerialFromCamera = function () {
        const serialField = document.getElementById("serial-number-field");
        if (!serialField) return;

        const existingOverlay = document.getElementById("serial-camera-overlay");
        if (existingOverlay) existingOverlay.remove();

        const overlay = document.createElement("div");
        overlay.id = "serial-camera-overlay";
        overlay.style.cssText = "position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.85);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:20px;";
        overlay.innerHTML = `
            <div style="background:white;padding:24px;border-radius:16px;max-width:420px;width:100%;text-align:center;position:relative;box-shadow:0 20px 25px -5px rgba(0,0,0,0.1);">
                <h3 style="font-weight:bold;font-size:18px;margin-bottom:12px;color:#1e293b;">Scan Serial Barcode</h3>
                <div id="serial-interactive" style="width:100%;height:240px;background:#0f172a;border-radius:12px;overflow:hidden;position:relative;margin-bottom:16px;display:flex;align-items:center;justify-content:center;color:white;">Scanning camera...</div>
                <div style="display:flex;gap:8px;">
                    <input type="text" id="serial-manual-input" placeholder="Or type serial number..." style="flex:1;padding:10px;border:1px solid #cbd5e1;border-radius:10px;font-size:14px;outline:none;">
                    <button type="button" id="serial-use-manual" style="background:#2563eb;color:white;padding:10px 16px;border-radius:10px;font-weight:bold;font-size:13px;">Save</button>
                </div>
                <button type="button" id="close-serial-camera" style="position:absolute;top:12px;right:16px;background:none;border:none;font-size:24px;color:#64748b;cursor:pointer;">&times;</button>
            </div>
        `;
        document.body.appendChild(overlay);

        const closeBtn = overlay.querySelector("#close-serial-camera");
        const useBtn = overlay.querySelector("#serial-use-manual");
        const manualInput = overlay.querySelector("#serial-manual-input");
        const targetDiv = overlay.querySelector("#serial-interactive");

        const cleanup = () => {
            if (typeof Quagga !== "undefined") {
                try { Quagga.stop(); } catch(e) {}
            }
            overlay.remove();
        };

        closeBtn.addEventListener("click", cleanup);
        useBtn.addEventListener("click", () => {
            if (manualInput.value.trim()) {
                serialField.value = manualInput.value.trim();
            }
            cleanup();
        });
        manualInput.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                if (manualInput.value.trim()) {
                    serialField.value = manualInput.value.trim();
                }
                cleanup();
            }
        });

        if (typeof Quagga !== "undefined" && targetDiv) {
            Quagga.init({
                inputStream: {
                    name: "Live",
                    type: "LiveStream",
                    target: targetDiv,
                    constraints: { facingMode: "environment" }
                },
                decoder: {
                    readers: ["code_128_reader", "code_39_reader", "ean_reader", "upc_reader"]
                },
                locate: true
            }, (err) => {
                if (!err) {
                    Quagga.start();
                    Quagga.onDetected((data) => {
                        if (data && data.codeResult && data.codeResult.code) {
                            serialField.value = data.codeResult.code;
                            if (window.navigator.vibrate) window.navigator.vibrate(100);
                            cleanup();
                        }
                    });
                }
            });
        }
    };

    ItemIntakeManager.prototype.initCameraFeatures = function () {
        const openCameraBtn = document.getElementById("open-camera-capture-btn");
        const shutterBtn = document.getElementById("intake-camera-shutter-btn");
        const closeXBtn = document.getElementById("camera-close-x-btn");
        const doneBtn = document.getElementById("intake-camera-done-btn");
        const switchBtn = document.getElementById("camera-switch-btn");
        const fallbackInput = document.getElementById("intake-camera-fallback-input");

        if (openCameraBtn) {
            openCameraBtn.addEventListener("click", (e) => {
                e.preventDefault();
                this.openCameraModal();
            });
        }

        if (shutterBtn) {
            shutterBtn.addEventListener("click", (e) => {
                e.preventDefault();
                this.captureCameraPhoto();
            });
        }

        if (closeXBtn) {
            closeXBtn.addEventListener("click", (e) => {
                e.preventDefault();
                this.closeCameraModal();
            });
        }

        if (doneBtn) {
            doneBtn.addEventListener("click", (e) => {
                e.preventDefault();
                this.closeCameraModal();
            });
        }

        const cancelBtn = document.getElementById("camera-cancel-btn");
        if (cancelBtn) {
            cancelBtn.addEventListener("click", (e) => {
                e.preventDefault();
                this.closeCameraModal();
            });
        }

        const cameraModalEl = document.getElementById("intake-camera-modal");
        if (cameraModalEl) {
            cameraModalEl.addEventListener("click", (e) => {
                if (e.target === cameraModalEl) {
                    this.closeCameraModal();
                }
            });
        }

        if (switchBtn) {
            switchBtn.addEventListener("click", (e) => {
                e.preventDefault();
                this.switchCamera();
            });
        }

        if (fallbackInput) {
            fallbackInput.addEventListener("change", async (e) => {
                const files = Array.from(e.target.files);
                e.target.value = "";
                for (const file of files) {
                    let processedFile = file;
                    if (file.type && file.type.startsWith("image/") && typeof compressIntakePhoto === "function") {
                        processedFile = await compressIntakePhoto(file);
                    }
                    this.accumulatedFiles.push(processedFile);
                    if (typeof renderPalletPhotoPreviews === "function") {
                        renderPalletPhotoPreviews();
                    }
                    const thumbUrl = URL.createObjectURL(processedFile);
                    this.addCameraThumbnail(processedFile, thumbUrl);
                    this.updateCameraCounts();
                }
            });
        }

        document.addEventListener("keydown", (e) => {
            const modal = document.getElementById("intake-camera-modal");
            if (modal && !modal.classList.contains("hidden")) {
                if (e.key === "Escape") {
                    e.preventDefault();
                    this.closeCameraModal();
                } else if (e.code === "Space" || e.key === "Enter") {
                    if (document.activeElement?.tagName !== "INPUT" && document.activeElement?.tagName !== "TEXTAREA") {
                        e.preventDefault();
                        this.captureCameraPhoto();
                    }
                }
            }
        });
    };

    ItemIntakeManager.prototype.openCameraModal = function () {
        if (typeof this.stopScanner === "function") {
            this.stopScanner();
        }

        const modal = document.getElementById("intake-camera-modal");
        if (modal) {
            modal.classList.remove("hidden");
            modal.style.display = "flex";
            document.body.style.overflow = "hidden";
        }

        this.renderAllCameraThumbnails();
        this.updateCameraCounts();
        this.startCameraStream();
    };

    ItemIntakeManager.prototype.startCameraStream = async function () {
        const video = document.getElementById("intake-camera-video");
        const errorBox = document.getElementById("intake-camera-error");
        const errorMsg = document.getElementById("intake-camera-error-msg");

        if (errorBox) errorBox.classList.add("hidden");

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (errorBox) {
                errorBox.classList.remove("hidden");
                if (errorMsg) errorMsg.textContent = "Live camera access is not supported by this browser. Use the device camera button below.";
            }
            return;
        }

        try {
            if (this.cameraStream) {
                this.cameraStream.getTracks().forEach((t) => t.stop());
                this.cameraStream = null;
            }

            const constraints = {
                video: {
                    facingMode: { ideal: this.cameraFacingMode },
                    width: { ideal: 1920 },
                    height: { ideal: 1080 }
                },
                audio: false
            };

            this.cameraStream = await navigator.mediaDevices.getUserMedia(constraints);
            if (video) {
                video.setAttribute("autoplay", "");
                video.setAttribute("muted", "");
                video.setAttribute("playsinline", "");
                video.setAttribute("webkit-playsinline", "");
                video.srcObject = this.cameraStream;
                try {
                    await video.play();
                } catch (playErr) {
                    console.log("Video play non-fatal:", playErr);
                }
            }
        } catch (err) {
            console.warn("Ideal camera mode failed, attempting fallback constraints:", err);
            try {
                this.cameraStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                if (video) {
                    video.setAttribute("autoplay", "");
                    video.setAttribute("muted", "");
                    video.setAttribute("playsinline", "");
                    video.setAttribute("webkit-playsinline", "");
                    video.srcObject = this.cameraStream;
                    try {
                        await video.play();
                    } catch (playErr) {
                        console.log("Video play non-fatal:", playErr);
                    }
                }
            } catch (fallbackErr) {
                console.error("Camera access failed:", fallbackErr);
                if (errorBox) {
                    errorBox.classList.remove("hidden");
                    if (errorMsg) {
                        if (fallbackErr.name === "NotAllowedError" || fallbackErr.name === "PermissionDeniedError") {
                            errorMsg.textContent = "Camera permission denied. Please allow camera permissions in your browser or use the button below.";
                        } else if (fallbackErr.name === "NotFoundError" || fallbackErr.name === "DevicesNotFoundError") {
                            errorMsg.textContent = "No camera found on this device. You can attach images using the button below.";
                        } else {
                            errorMsg.textContent = "Unable to start camera: " + (fallbackErr.message || "Unknown error") + ". You can use the button below.";
                        }
                    }
                }
            }
        }
    };

    ItemIntakeManager.prototype.captureCameraPhoto = function () {
        const video = document.getElementById("intake-camera-video");
        const canvas = document.getElementById("intake-camera-canvas");
        const flash = document.getElementById("intake-camera-flash");

        if (!video || !this.cameraStream || video.readyState < 2) {
            return;
        }

        if (flash) {
            flash.style.opacity = "0.85";
            setTimeout(() => { flash.style.opacity = "0"; }, 120);
        }

        if (window.navigator && window.navigator.vibrate) {
            try { window.navigator.vibrate(50); } catch (e) {}
        }

        const vw = video.videoWidth || 1280;
        const vh = video.videoHeight || 720;
        canvas.width = vw;
        canvas.height = vh;

        const ctx = canvas.getContext("2d");
        ctx.drawImage(video, 0, 0, vw, vh);

        canvas.toBlob(async (blob) => {
            if (!blob) return;

            const timestamp = Date.now();
            const rand = Math.floor(Math.random() * 1000);
            const filename = `camera_${timestamp}_${rand}.jpg`;
            const rawFile = new File([blob], filename, { type: "image/jpeg", lastModified: timestamp });

            let finalFile = rawFile;
            if (typeof compressIntakePhoto === "function") {
                try {
                    finalFile = await compressIntakePhoto(rawFile, 1920, 0.85);
                } catch (e) {
                    finalFile = rawFile;
                }
            }

            this.accumulatedFiles.push(finalFile);

            if (typeof renderPalletPhotoPreviews === "function") {
                renderPalletPhotoPreviews();
            }

            const thumbUrl = URL.createObjectURL(finalFile);
            const photoNum = this.accumulatedFiles.filter(f => f.type && f.type.startsWith("image/")).length;
            this.addCameraThumbnail(finalFile, thumbUrl, photoNum);
            this.updateCameraCounts();
        }, "image/jpeg", 0.88);
    };

    ItemIntakeManager.prototype.renderAllCameraThumbnails = function () {
        const container = document.getElementById("intake-camera-thumbs-container");
        if (!container) return;
        container.innerHTML = "";

        const imageFiles = this.accumulatedFiles.filter(f => f.type && f.type.startsWith("image/"));
        if (imageFiles.length === 0) {
            container.innerHTML = `
                <div id="camera-thumbs-empty" class="w-full text-center py-4 text-xs text-slate-500 italic flex items-center justify-center gap-2">
                    <i class="fas fa-camera text-slate-600"></i>
                    <span>Captured photos will appear here as you snap them...</span>
                </div>
            `;
        } else {
            imageFiles.forEach((file, idx) => {
                const thumbUrl = URL.createObjectURL(file);
                this.addCameraThumbnail(file, thumbUrl, idx + 1);
            });
        }
    };

    ItemIntakeManager.prototype.addCameraThumbnail = function (file, thumbUrl, photoNumber) {
        const container = document.getElementById("intake-camera-thumbs-container");
        if (!container) return;

        const emptyMsg = document.getElementById("camera-thumbs-empty");
        if (emptyMsg) emptyMsg.remove();

        const num = photoNumber || this.accumulatedFiles.filter(f => f.type && f.type.startsWith("image/")).length;

        const thumb = document.createElement("div");
        thumb.className = "relative flex-shrink-0 w-16 h-16 sm:w-20 sm:h-20 rounded-xl overflow-hidden border-2 border-emerald-400 shadow-lg group animate-scaleIn bg-slate-800";
        thumb.innerHTML = `
            <img src="${thumbUrl}" class="w-full h-full object-cover" />
            <span class="absolute bottom-1 left-1 bg-black/80 text-emerald-300 text-[10px] font-black px-1.5 py-0.5 rounded backdrop-blur-xs">#${num}</span>
            <button type="button" class="absolute top-1 right-1 bg-red-600 hover:bg-red-700 text-white w-5 h-5 rounded-full flex items-center justify-center text-[10px] shadow transition-colors" title="Delete photo">
                <i class="fas fa-times"></i>
            </button>
        `;

        thumb.querySelector("button").addEventListener("click", (e) => {
            e.preventDefault();
            e.stopPropagation();
            const idx = this.accumulatedFiles.indexOf(file);
            if (idx > -1) {
                this.accumulatedFiles.splice(idx, 1);
                if (typeof renderPalletPhotoPreviews === "function") {
                    renderPalletPhotoPreviews();
                }
                this.renderAllCameraThumbnails();
                this.updateCameraCounts();
            }
        });

        container.appendChild(thumb);
        thumb.scrollIntoView({ behavior: "smooth", inline: "end" });
    };

    ItemIntakeManager.prototype.updateCameraCounts = function () {
        const count = this.accumulatedFiles.length;
        const counterText = document.getElementById("intake-camera-counter-text");
        if (counterText) {
            counterText.textContent = `${count} Captured`;
        }
        const carouselCount = document.getElementById("intake-camera-carousel-count");
        if (carouselCount) {
            carouselCount.textContent = count;
        }
        const badge = document.getElementById("photo-count-badge");
        if (badge) {
            badge.textContent = `${count} attached`;
        }
        const doneBtnCount = document.getElementById("camera-done-btn-count");
        if (doneBtnCount) {
            doneBtnCount.textContent = count;
        }
        const doneBtnSpan = document.querySelector("#intake-camera-done-btn span");
        if (doneBtnSpan && !doneBtnCount) {
            doneBtnSpan.textContent = count > 0 ? `Done (${count})` : "Done";
        }
    };

    ItemIntakeManager.prototype.switchCamera = function () {
        this.cameraFacingMode = this.cameraFacingMode === "environment" ? "user" : "environment";
        this.startCameraStream();
    };

    ItemIntakeManager.prototype.closeCameraModal = function () {
        if (this.cameraStream) {
            this.cameraStream.getTracks().forEach((track) => track.stop());
            this.cameraStream = null;
        }
        const video = document.getElementById("intake-camera-video");
        if (video) {
            video.pause();
            video.srcObject = null;
        }
        const modal = document.getElementById("intake-camera-modal");
        if (modal) {
            modal.classList.add("hidden");
            modal.style.display = "none";
        }
        document.body.style.overflow = "";

        if (typeof renderPalletPhotoPreviews === "function") {
            renderPalletPhotoPreviews();
        }
        this.updateCameraCounts();
    };
})();
/* jshint ignore:end */
/* eslint-enable */
