/* jshint ignore:start */
/* eslint-disable */
/**
 * Item Intake - Part 2: Data Destruction Intake
 * Handles: Data Destruction Items list, serialization, single label printing
 */

(function () {
    if (typeof ItemIntakeManager === "undefined") {
        console.error("ItemIntakeManager base class not found. Ensure item-intake.js is loaded first.");
        return;
    }

    ItemIntakeManager.prototype.applyDataDestructionUI = function () {
        const standardFields = document.getElementById("standard-item-fields");
        const ddSection = document.getElementById("data-destruction-items-section");
        const headerText = document.getElementById("dd-items-header-text");
        const headerIcon = document.getElementById("dd-items-header-icon");
        const badge = document.getElementById("dd-items-count-badge");

        // Keep standard fields (category, condition, value, weight, quantity) visible;
        // per-item fields (name/brand/model/serial) are hidden by selectIntakeType.
        if (ddSection) ddSection.classList.remove("hidden");

        const isConsignment = this.intakeType === "Consignment Intake";
        if (headerText) headerText.textContent = isConsignment ? "Consignment Items" : "Nist / Data Items";
        if (headerIcon) headerIcon.className = isConsignment ? "fas fa-list text-teal-600" : "fas fa-list text-red-500";
        if (badge) badge.className = isConsignment
            ? "bg-teal-50 text-teal-700 px-3 py-1 rounded-full text-xs font-black"
            : "bg-red-50 text-red-600 px-3 py-1 rounded-full text-xs font-black";

        this.ddItems = [{ name: "", brand: "", model: "", description: "", serial: "", previousAssetTag: "", manufactureSerial: "" }];
        this.renderDataDestructionItems();

        const ddQtyInput = document.querySelector('input[name="quantity"]');
        if (ddQtyInput) {
            ddQtyInput.value = "";
            ddQtyInput.readOnly = false;
            ddQtyInput.style.backgroundColor = "";
        }
    };

    ItemIntakeManager.prototype.renderDataDestructionItems = function () {
        const container = document.getElementById("data-destruction-items-list");
        if (!container) return;
        
        const badge = document.getElementById("dd-items-count-badge");
        if (badge) {
            badge.textContent = `${this.ddItems.length} Item${this.ddItems.length > 1 ? "s" : ""}`;
        }
        
        container.innerHTML = this.ddItems.map((item, idx) => {
            const isOnlyItem = this.ddItems.length === 1;
            const removeBtnHtml = isOnlyItem ? "" : `
                <button type="button" class="remove-dd-item-btn absolute top-4 right-4 text-slate-400 hover:text-red-500 transition-colors w-7 h-7 rounded-full flex items-center justify-center hover:bg-red-50" data-index="${idx}" title="Remove Item">
                    <i class="fas fa-trash-alt text-sm"></i>
                </button>
            `;
            return `
                <div class="dd-item-row p-5 bg-[#f8fafc] border border-[#e2e8f0] rounded-2xl relative group animate-in fade-in duration-300" data-index="${idx}">
                    ${removeBtnHtml}
                    <div class="grid grid-cols-1 md:grid-cols-${this.intakeType === 'IT Assets Intake' ? 4 : 3} gap-4 pr-6">
                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Item Name</label>
                            <input type="text" class="dd-item-name form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#2563eb] bg-white" placeholder="e.g. Laptop" value="${this.escapeHtml(item.name || '')}">
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Brand</label>
                            <input type="text" class="dd-item-brand form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#2563eb] bg-white" placeholder="e.g. Dell" value="${this.escapeHtml(item.brand || '')}">
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Model</label>
                            <input type="text" class="dd-item-model form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#2563eb] bg-white" placeholder="e.g. Latitude" value="${this.escapeHtml(item.model || '')}">
                        </div>
                        ${this.intakeType === 'IT Assets Intake' ? `
                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Description</label>
                            <input type="text" class="dd-item-description form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#2563eb] bg-white" placeholder="e.g. Description" value="${this.escapeHtml(item.description || '')}">
                        </div>
                        ` : ''}
                    </div>
                    
                    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 pr-6">
                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Previous Asset Tag SN</label>
                            <div class="flex gap-1.5">
                                <input type="text" class="dd-item-previous-asset-tag form-input flex-1 p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#2563eb] bg-white" placeholder="e.g. AT123456" value="${this.escapeHtml(item.previousAssetTag || '')}">
                                <button type="button" class="generate-dd-serial-btn bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="${idx}" data-field="previousAssetTag" title="Generate (fills N/A)">
                                    <i class="fas fa-magic text-[11px]"></i> Gen
                                </button>
                                <button type="button" class="scan-dd-serial-btn bg-green-50 hover:bg-green-100 text-green-700 border border-green-200 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="${idx}" data-field="previousAssetTag" title="Scan Barcode">
                                    <i class="fas fa-camera text-[11px]"></i> Scan
                                </button>
                            </div>
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Manufacture Serial Number</label>
                            <div class="flex gap-1.5">
                                <input type="text" class="dd-item-manufacture-serial form-input flex-1 p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#2563eb] bg-white" placeholder="e.g. MSN789012" value="${this.escapeHtml(item.manufactureSerial || '')}">
                                <button type="button" class="generate-dd-serial-btn bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="${idx}" data-field="manufactureSerial" title="Generate (fills N/A)">
                                    <i class="fas fa-magic text-[11px]"></i> Gen
                                </button>
                                <button type="button" class="scan-dd-serial-btn bg-green-50 hover:bg-green-100 text-green-700 border border-green-200 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="${idx}" data-field="manufactureSerial" title="Scan Barcode">
                                    <i class="fas fa-camera text-[11px]"></i> Scan
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 space-y-1.5 pr-6">
                        <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">ITIR Asset Serial Number</label>
                        <div class="flex gap-1.5">
                            <input type="text" class="dd-item-serial form-input flex-1 p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#2563eb] bg-white" placeholder="e.g. ABC123XYZ" value="${this.escapeHtml(item.serial || '')}">
                            <button type="button" class="generate-dd-serial-btn bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="${idx}" data-field="serial" title="Generate Serial Number">
                                <i class="fas fa-magic text-[11px]"></i> Gen
                            </button>
                            <button type="button" class="scan-dd-serial-btn bg-green-50 hover:bg-green-100 text-green-700 border border-green-200 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="${idx}" data-field="serial" title="Scan Barcode">
                                <i class="fas fa-camera text-[11px]"></i> Scan
                            </button>
                        </div>
                    </div>
                    
                    <div class="mt-4 pt-3 border-t border-slate-200/60 flex items-center justify-between">
                        <span class="text-[11px] font-bold text-slate-400">SEQ #${idx + 1}</span>
                        <button type="button" class="print-dd-serial-btn bg-slate-800 hover:bg-slate-700 text-white px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 shadow-sm" data-index="${idx}">
                            <i class="fas fa-print text-xs"></i> Print Serial Label
                        </button>
                    </div>
                </div>
            `;
        }).join("");
        
        container.querySelectorAll(".dd-item-row").forEach(row => {
            const idx = parseInt(row.dataset.index, 10);
            row.querySelector(".dd-item-name")?.addEventListener("input", (e) => {
                this.ddItems[idx].name = e.target.value;
            });
            row.querySelector(".dd-item-brand")?.addEventListener("input", (e) => {
                this.ddItems[idx].brand = e.target.value;
            });
            row.querySelector(".dd-item-model")?.addEventListener("input", (e) => {
                this.ddItems[idx].model = e.target.value;
            });
            if (this.intakeType === 'IT Assets Intake') {
                row.querySelector(".dd-item-description")?.addEventListener("input", (e) => {
                    this.ddItems[idx].description = e.target.value;
                });
            }
            row.querySelector(".dd-item-serial")?.addEventListener("input", (e) => {
                this.ddItems[idx].serial = e.target.value;
            });
            row.querySelector(".dd-item-previous-asset-tag")?.addEventListener("input", (e) => {
                this.ddItems[idx].previousAssetTag = e.target.value;
            });
            row.querySelector(".dd-item-manufacture-serial")?.addEventListener("input", (e) => {
                this.ddItems[idx].manufactureSerial = e.target.value;
            });
            
            row.querySelectorAll(".generate-dd-serial-btn").forEach(btn => {
                btn.addEventListener("click", (e) => {
                    e.preventDefault();
                    const field = btn.dataset.field;
                    let value = "";
                    if (field === "previousAssetTag" || field === "manufactureSerial") {
                        value = "N/A";
                    } else {
                        value = "SN" + Math.floor(1000000000 + Math.random() * 9000000000);
                    }
                    this.ddItems[idx][field] = value;
                    // Convert camelCase to kebab-case for class selector
                    const classField = field.replace(/([A-Z])/g, '-$1').toLowerCase();
                    const input = row.querySelector(`.dd-item-${classField}`);
                    if (input) input.value = value;
                });
            });
            
            row.querySelectorAll(".scan-dd-serial-btn").forEach(btn => {
                btn.addEventListener("click", (e) => {
                    e.preventDefault();
                    const field = btn.dataset.field;
                    this.openSerialScanner(idx, field);
                });
            });
            
            row.querySelector(".print-dd-serial-btn")?.addEventListener("click", (e) => {
                e.preventDefault();
                this.printSingleDdItemLabel(idx);
            });
        });
    };

    ItemIntakeManager.prototype.openSerialScanner = function (itemIndex, field) {
        if (typeof Quagga === "undefined") {
            alert("Barcode scanner not available. Please check your connection.");
            return;
        }

        const overlay = document.createElement("div");
        overlay.id = "serial-scanner-overlay";
        overlay.style.cssText = "position:fixed;inset:0;background:rgba(0,0,0,0.9);z-index:9999;display:flex;flex-direction:column;align-items:center;justify-content:center;color:white;";
        overlay.innerHTML = `
            <div style="width:100%;max-width:400px;background:#0f172a;border-radius:16px;overflow:hidden;padding:20px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                    <h3 style="font-size:18px;font-weight:700;">Scan Barcode</h3>
                    <button id="close-serial-scanner" style="background:none;border:none;color:#94a3b8;font-size:24px;cursor:pointer;padding:0;">&times;</button>
                </div>
                <div id="serial-scanner-target" style="width:100%;height:240px;background:#000;border-radius:12px;overflow:hidden;position:relative;"></div>
                <p style="margin-top:16px;text-align:center;color:#94a3b8;font-size:14px;">Point camera at barcode</p>
                <p id="scanner-status" style="margin-top:8px;text-align:center;color:#22c55e;font-size:14px;font-weight:600;"></p>
            </div>
        `;
        document.body.appendChild(overlay);

        const closeBtn = overlay.querySelector("#close-serial-scanner");
        const statusEl = overlay.querySelector("#scanner-status");
        const targetDiv = overlay.querySelector("#serial-scanner-target");

        const closeScanner = () => {
            if (this.quaggaStarted) {
                Quagga.stop();
                this.quaggaStarted = false;
            }
            overlay.remove();
        };

        closeBtn.addEventListener("click", closeScanner);
        overlay.addEventListener("click", (e) => {
            if (e.target === overlay) closeScanner();
        });

        Quagga.init(
            {
                inputStream: {
                    name: "Live",
                    type: "LiveStream",
                    target: targetDiv,
                    constraints: { facingMode: "environment" },
                },
                decoder: {
                    readers: ["code_128_reader", "ean_reader", "code_39_reader", "upc_reader"],
                },
                locate: true,
            },
            (err) => {
                if (err) {
                    statusEl.textContent = "Camera error: " + err.message;
                    return;
                }
                Quagga.start();
                this.quaggaStarted = true;
                statusEl.textContent = "Scanner ready - point at barcode";
            }
        );

        Quagga.onDetected((data) => {
            const code = data.codeResult.code;
            if (code && code.trim()) {
                statusEl.textContent = "Scanned: " + code;
                this.ddItems[itemIndex][field] = code.trim();
                
                const container = document.getElementById("data-destruction-items-list");
                if (container) {
                    const row = container.querySelector(`.dd-item-row[data-index="${itemIndex}"]`);
                    if (row) {
                        const input = row.querySelector(`.dd-item-${field}`);
                        if (input) input.value = code.trim();
                    }
                }
                
                setTimeout(closeScanner, 500);
            }
        });
    };

    ItemIntakeManager.prototype.printSingleDdItemLabel = function (idx) {
        const item = this.ddItems[idx];
        if (!item) return;

        const name = item.name || "N/A";
        const brand = item.brand || "N/A";
        const model = item.model || "N/A";
        const serial = item.serial || "N/A";
        const previousAssetTag = item.previousAssetTag || "N/A";
        const manufactureSerial = item.manufactureSerial || "N/A";

        const serialBarcode = (item.serial && item.serial.trim()) ? item.serial.trim() : (this.barcode || "N/A");
        const intakeBarcode = this.barcode || "N/A";
        const createdDate = new Date().toLocaleDateString();

        const barcodeImageSrc = `https://bwipjs-api.metafloor.com/?bcid=code128&text=${encodeURIComponent(serialBarcode)}&scale=2&height=12&includetext=false`;
        const labelSubtitle = this.intakeType === "IT Assets Intake" ? "IT Assets" : (this.intakeType === "Consignment Intake" ? "Consignment" : "Data Destruction");

        const html = `
            <section class="recycling-print-label">
                <div class="label-head">
                    <strong>IT Investment Recoveries</strong>
                    <span>${this.escapeHtml(labelSubtitle)}</span>
                </div>
                <div class="barcode-block">
                    <img src="${this.escapeHtml(barcodeImageSrc)}" alt="serial barcode">
                    <div>${this.escapeHtml(serialBarcode)}</div>
                </div>
                <div class="label-grid">
                    ${this.renderLabelRow("Item Name", name)}
                    ${this.renderLabelRow("Brand", brand)}
                    ${this.renderLabelRow("Model", model)}
                    ${this.renderLabelRow("ITIR Asset Serial Number", serial)}
                    ${this.renderLabelRow("Previous Asset Tag SN", previousAssetTag)}
                    ${this.renderLabelRow("Manufacture Serial Number", manufactureSerial)}
                    ${this.renderLabelRow("Intake Barcode", intakeBarcode)}
                    ${this.renderLabelRow("Date", createdDate)}
                </div>
                <div class="label-checks">
                   <span><i></i> Verified</span>
                   <span><i></i> Label Printed</span>
                </div>
                <div class="label-foot">
                    ${this.escapeHtml(this.formatDenverDateTime())}
                </div>
            </section>
        `;

        this.openLabelPrintWindow(html);
    };

    ItemIntakeManager.prototype.addDataDestructionItem = function () {
        this.ddItems.push({ name: "", brand: "", model: "", description: "", serial: "", previousAssetTag: "", manufactureSerial: "" });
        this.renderDataDestructionItems();
    };

    ItemIntakeManager.prototype.removeDataDestructionItem = function (index) {
        if (this.ddItems.length > 1) {
            this.ddItems.splice(index, 1);
            this.renderDataDestructionItems();
        }
    };
})();
/* jshint ignore:end */
/* eslint-enable */