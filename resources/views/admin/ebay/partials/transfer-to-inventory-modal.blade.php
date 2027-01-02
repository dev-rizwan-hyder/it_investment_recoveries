<!-- Transfer to Inventory Modal (Inventory View Layout & Fields) -->
<style>
    #addToInventoryModal .inv-cat-grid > div:first-child {
        grid-column: span 2 / span 2;
    }
    #addToInventoryModal .inv-cat-grid > div {
        display: flex;
        flex-direction: column;
        gap: 0.125rem;
    }
    #addToInventoryModal .inv-cat-grid label {
        font-size: 9px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #94a3b8;
    }
    #addToInventoryModal .inv-cat-grid select {
        width: 100%;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.5rem;
        padding: 0.375rem 0.625rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: #1e293b;
        outline: none;
    }
    #addToInventoryModal .inv-cat-grid select:disabled {
        background-color: #f8fafc;
        color: #94a3b8;
        cursor: not-allowed;
    }
    #addToInventoryModal .inv-cat-grid select:focus {
        border-color: #60a5fa;
    }
</style>

<div id="addToInventoryModal" class="hidden fixed inset-0 z-[110] flex items-center justify-center p-2 sm:p-3" role="dialog" aria-modal="true" aria-labelledby="transfer-inv-modal-title">
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity" onclick="closeAddToInventoryModal()"></div>

    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-[97vw] 2xl:max-w-[1600px] h-[95vh] max-h-[96vh] overflow-hidden flex flex-col transform transition-all animate-in zoom-in-95 duration-200">
        <!-- Modal Header -->
        <div class="px-6 py-2.5 border-b border-slate-100 flex justify-between items-center bg-white shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="h-8 w-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-black text-xs shrink-0">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 id="transfer-inv-modal-title" class="text-sm font-black text-slate-900 tracking-tight leading-none uppercase">Transfer to Inventory</h2>
                        <span id="inv-header-barcode-pill" class="hidden text-[10px] bg-blue-50 text-blue-600 font-black px-2 py-0.5 rounded uppercase tracking-wider">Barcode: <span id="inv-header-barcode"></span></span>
                        <span id="inv-header-folder-type" class="hidden text-[10px] bg-slate-100 text-slate-600 font-bold px-2 py-0.5 rounded uppercase"></span>
                    </div>
                    <p id="inv-name-label" class="text-xs font-semibold text-slate-500 truncate max-w-2xl mt-0.5"></p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" onclick="closeAddToInventoryModal()" class="h-8 w-8 flex items-center justify-center rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-400 hover:text-slate-700 transition-all" aria-label="Close modal" title="Close">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>

        <!-- Modal Form (3-Column Full View Layout matching Inventory View) -->
        <form id="saveToInventoryForm" class="flex flex-col flex-1 overflow-hidden bg-white">
            <input type="hidden" id="inventory-item-id" name="item_id">
            <input type="hidden" id="inv-name" name="name">
            <input type="hidden" id="inv-category" name="category">
            <input type="hidden" id="inv-sub_category" name="sub_category">
            <input type="hidden" id="inv-sub_sub_category" name="sub_sub_category">
            <input type="hidden" id="shippo-distance-unit" name="parcel_distance_unit" value="in">
            <input type="hidden" id="shippo-mass-unit" name="parcel_mass_unit" value="lb">

            <div class="flex-1 overflow-y-auto overscroll-contain p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

                <!-- COLUMN 1: Device & Customer Details (4 Cols) -->
                <div class="lg:col-span-4 bg-slate-50/70 p-3.5 rounded-xl border border-slate-100 space-y-2.5">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-2">
                        <span class="w-4 h-[1.5px] bg-blue-500"></span> Device &amp; Customer
                    </p>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-0.5">
                            <label for="inv-technician" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Client Name</label>
                            <input type="text" id="inv-technician" name="technician" placeholder="Client / Technician"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800 outline-none focus:border-blue-400">
                        </div>
                        <div class="space-y-0.5">
                            <label for="inv-customer-phone" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Customer Phone</label>
                            <input type="text" id="inv-customer-phone" name="customer_phone" autocomplete="tel" placeholder="Phone number"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-400">
                        </div>
                    </div>

                    <div class="space-y-0.5">
                        <label for="inv-customer-email" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Customer Email</label>
                        <input type="email" id="inv-customer-email" name="customer_email" autocomplete="email" placeholder="customer@example.com"
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-400">
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-0.5">
                            <label for="inv-device-type" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Device Type</label>
                            <input type="text" id="inv-device-type" name="device_type" placeholder="Device type"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-400">
                        </div>
                        <div class="space-y-0.5">
                            <label for="inv-os" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Operating System</label>
                            <input type="text" id="inv-os" name="operating_system" placeholder="e.g. Windows 11"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-400">
                        </div>
                    </div>

                    <div class="space-y-0.5">
                        <label for="inv-brand-category" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Brand &amp; Model Number</label>
                        <input type="text" id="inv-brand-category" name="brand_category" placeholder="Brand &amp; Model"
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-400">
                    </div>

                    <div class="space-y-0.5">
                        <label for="inv-device-specs" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Device Specs</label>
                        <textarea id="inv-device-specs" name="device_specs" rows="3" placeholder="CPU, RAM, Storage"
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-400"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-0.5">
                            <label for="inv-status" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Status</label>
                            <select id="inv-status" name="status"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none cursor-pointer focus:border-blue-400">
                                <option value="In Stock">IN STOCK</option>
                                <option value="Out of Stock">OUT OF STOCK</option>
                            </select>
                        </div>
                        <div class="space-y-0.5">
                            <label for="inv-location" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Put Away Location</label>
                            <input type="text" id="inv-location" name="put_away_location" placeholder="e.g. 9A/B3"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-400">
                        </div>
                    </div>

                    <div class="space-y-0.5">
                        <label for="inv-serial-number" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Serial Number</label>
                        <input type="text" id="inv-serial-number" name="serial_number" placeholder="Enter serial number"
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-400">
                    </div>
                </div>

                <!-- COLUMN 2: Category, Stock & Parcel Dimensions (4 Cols) -->
                <div class="lg:col-span-4 space-y-2.5">
                    <!-- Category Hierarchy Card -->
                    <div class="bg-slate-50/70 p-3.5 rounded-xl border border-slate-100 space-y-2">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-2">
                            <span class="w-4 h-[1.5px] bg-emerald-500"></span> Category Hierarchy
                        </p>
                        <div class="inv-cat-grid grid grid-cols-2 gap-2">
                            @include('admin.intake.modals.partials.category-hierarchy-selector')
                        </div>
                    </div>

                    <!-- Pricing & Pallet Card -->
                    <div class="bg-slate-50/70 p-3.5 rounded-xl border border-slate-100 space-y-2.5">
                        <div class="grid grid-cols-2 gap-2">
                            <div class="space-y-0.5">
                                <label for="inv-price" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Price ($)</label>
                                <input type="number" step="0.01" min="0" id="inv-price" name="price" placeholder="0.00"
                                    class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-slate-900 outline-none focus:border-blue-400">
                            </div>
                            <div class="space-y-0.5">
                                <label for="inv-pallet-number" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Pallet Number</label>
                                <select id="inv-pallet-number" name="pallet_number"
                                    class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-400">
                                    <option value="">-- No Pallet --</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-200/50">
                            <div class="space-y-0.5">
                                <label for="inv-quantity" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Quantity</label>
                                <input type="number" id="inv-quantity" name="quantity" min="1"
                                    class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-slate-900 outline-none focus:border-blue-400">
                            </div>
                            <div class="space-y-0.5">
                                <label for="inv-remaining-display" class="text-[9px] font-bold uppercase text-blue-500 tracking-wider">Remaining</label>
                                <input type="text" id="inv-remaining-display" readonly value="0 items"
                                    class="w-full bg-blue-50/80 border border-blue-100 rounded-lg px-2.5 py-1.5 text-xs font-black text-blue-700 outline-none">
                            </div>
                        </div>
                        <p id="quantity-error" class="text-[10px] font-bold text-red-600 hidden" role="status" aria-live="polite">Not enough items available</p>
                    </div>

                    <!-- Shipping Parcel Dimensions -->
                    <div class="bg-slate-50/70 p-3 rounded-xl border border-slate-100 space-y-1.5">
                        <div class="flex justify-between items-center">
                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Parcel Dimensions</p>
                            <span class="text-[9px] font-black text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded">in / lb</span>
                        </div>
                        <div class="grid grid-cols-4 gap-1.5">
                            <div class="space-y-0.5">
                                <label for="shippo-length" class="text-[8px] font-black uppercase text-slate-400">L</label>
                                <input type="number" step="0.01" min="0" id="shippo-length" name="parcel_length" placeholder="Len"
                                    class="w-full bg-white border border-slate-200 rounded-lg px-2 py-1 text-xs font-bold text-slate-900 outline-none focus:border-blue-400 text-center">
                            </div>
                            <div class="space-y-0.5">
                                <label for="shippo-width" class="text-[8px] font-black uppercase text-slate-400">W</label>
                                <input type="number" step="0.01" min="0" id="shippo-width" name="parcel_width" placeholder="Wid"
                                    class="w-full bg-white border border-slate-200 rounded-lg px-2 py-1 text-xs font-bold text-slate-900 outline-none focus:border-blue-400 text-center">
                            </div>
                            <div class="space-y-0.5">
                                <label for="shippo-height" class="text-[8px] font-black uppercase text-slate-400">H</label>
                                <input type="number" step="0.01" min="0" id="shippo-height" name="parcel_height" placeholder="Hgt"
                                    class="w-full bg-white border border-slate-200 rounded-lg px-2 py-1 text-xs font-bold text-slate-900 outline-none focus:border-blue-400 text-center">
                            </div>
                            <div class="space-y-0.5">
                                <label for="shippo-weight" class="text-[8px] font-black uppercase text-slate-400">Wt</label>
                                <input type="number" step="0.01" min="0" id="shippo-weight" name="parcel_weight" placeholder="Lbs"
                                    class="w-full bg-white border border-slate-200 rounded-lg px-2 py-1 text-xs font-bold text-slate-900 outline-none focus:border-blue-400 text-center">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- COLUMN 3: Notes, Photos & Barcode (4 Cols) -->
                <div class="lg:col-span-4 bg-slate-50/70 p-3.5 rounded-xl border border-slate-100 flex flex-col justify-between space-y-2.5">
                    <div class="space-y-0.5">
                        <label for="inv-notes" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Notes / Additional Notes</label>
                        <textarea id="inv-notes" name="notes" rows="3" placeholder="Item notes..."
                            class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs italic font-medium text-slate-600 outline-none resize-y focus:border-blue-400"></textarea>
                    </div>

                    <div class="space-y-2 flex-1 flex flex-col">
                        <div class="flex justify-between items-center">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1.5">
                                <span class="w-4 h-[1.5px] bg-purple-500"></span> Photos &amp; Media
                            </p>
                            <span class="text-[10px] font-bold text-slate-400">(<span id="photo-count">0</span>)</span>
                        </div>
                        <div class="flex-1 bg-white p-2.5 rounded-xl border border-slate-200/80 min-h-[160px] max-h-[240px] overflow-y-auto custom-scrollbar">
                            <div id="repair-photos-preview" class="flex flex-wrap gap-2.5">
                                <label
                                    class="cursor-pointer bg-blue-50 text-blue-600 w-24 h-24 rounded-2xl flex flex-col items-center justify-center text-[10px] font-bold border-2 border-dashed border-blue-200 hover:bg-blue-100 transition-all add-photos-btn">
                                    <i class="fas fa-camera mb-1 text-base"></i>
                                    <span>Add</span>
                                    <input type="file" id="inv-photos" multiple accept="image/*" class="hidden">
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2 pt-1 border-t border-slate-200/60">
                        <div class="space-y-1">
                            <label for="inv-barcode" class="text-[9px] font-bold uppercase text-slate-400 tracking-wider">Barcode</label>
                            <div class="flex items-center gap-2">
                                <input type="text" id="inv-barcode" name="barcode" placeholder="Enter or generate barcode"
                                    class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-mono font-semibold outline-none focus:border-blue-400">
                                <button type="button" id="inv-generate-barcode-btn"
                                    class="px-3 py-2 bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white border border-blue-200 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all shrink-0 flex items-center gap-1.5">
                                    <i class="fas fa-qrcode"></i>
                                    <span>Generate</span>
                                </button>
                            </div>
                        </div>

                        <div id="inv-generated-barcode-display" class="hidden bg-white border border-slate-200 rounded-xl p-2.5">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img id="inv-generated-barcode-image" src="" class="h-10 max-w-[140px] object-contain" alt="Generated barcode">
                                    <div class="min-w-0">
                                        <p id="inv-generated-barcode-number" class="text-xs font-mono font-black text-slate-800 truncate">---</p>
                                        <p id="inv-generated-barcode-text" class="text-[10px] font-mono text-slate-400 truncate">---</p>
                                    </div>
                                </div>
                                <button type="button" id="inv-print-label-btn"
                                    class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[10px] font-black uppercase tracking-wider shrink-0 flex items-center gap-1.5 transition-all">
                                    <i class="fas fa-print"></i>
                                    <span>Print Label</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Modal Footer (Sticky Bottom matching Inventory View) -->
            <div class="px-6 py-2.5 bg-slate-50 border-t border-slate-100 flex justify-between items-center shrink-0">
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Product:</span>
                    <span id="inv-footer-product-no" class="text-[10px] font-extrabold text-slate-700 bg-white border border-slate-200 px-2 py-0.5 rounded uppercase">--</span>
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider ml-2">Source:</span>
                    <span id="inv-footer-folder-type" class="text-[10px] font-bold text-slate-600">--</span>
                </div>
                <div class="flex items-center gap-2 sm:gap-3">
                    <button type="button" onclick="closeAddToInventoryModal()"
                        class="text-[11px] font-black text-slate-400 hover:text-slate-600 transition-colors uppercase tracking-widest px-3 sm:px-4 py-2">Cancel</button>
                    <button type="submit" id="inv-submit-btn"
                        class="px-6 sm:px-8 py-2.5 bg-blue-600 text-white rounded-xl text-[11px] font-black hover:bg-blue-700 shadow-lg shadow-blue-200 transition-all active:scale-95 uppercase tracking-wider flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i id="inv-submit-spinner" class="fas fa-spinner fa-spin hidden"></i>
                        <span id="inv-submit-text">Save to Inventory</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    (function() {
        function syncHeaderBarcode(val) {
            const pill = document.getElementById('inv-header-barcode-pill');
            const text = document.getElementById('inv-header-barcode');
            if (!pill || !text) return;
            const trimmed = String(val || '').trim();
            if (trimmed) {
                text.textContent = trimmed;
                pill.classList.remove('hidden');
            } else {
                text.textContent = '';
                pill.classList.add('hidden');
            }
        }

        window.syncTransferInventoryHeaderBarcode = syncHeaderBarcode;

        function setupBarcodeAndPrint() {
            const genBtn = document.getElementById('inv-generate-barcode-btn');
            const display = document.getElementById('inv-generated-barcode-display');
            const numberEl = document.getElementById('inv-generated-barcode-number');
            const textEl = document.getElementById('inv-generated-barcode-text');
            const imgEl = document.getElementById('inv-generated-barcode-image');
            const barcodeInput = document.getElementById('inv-barcode');
            const printBtn = document.getElementById('inv-print-label-btn');

            if (barcodeInput) {
                barcodeInput.addEventListener('input', () => syncHeaderBarcode(barcodeInput.value));
            }

            if (genBtn) {
                genBtn.addEventListener('click', async () => {
                    genBtn.disabled = true;
                    const prevHtml = genBtn.innerHTML;
                    genBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Generating...</span>';
                    try {
                        const resp = await fetch('/admin/recycling-intake/get-barcode', {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        const data = await resp.json();
                        if (data.success) {
                            const code = data.number || data.barcode || data.barcode_number || '';
                            const imgBase = data.base64 || (data.barcodeBase64 ? 'data:image/png;base64,' + data.barcodeBase64 : '');
                            if (numberEl) numberEl.textContent = code;
                            if (textEl) textEl.textContent = code;
                            if (imgEl && imgBase) imgEl.src = imgBase;
                            if (barcodeInput) {
                                barcodeInput.value = code;
                                syncHeaderBarcode(code);
                            }
                            if (display) display.classList.remove('hidden');
                        } else if (window.showNotification) {
                            window.showNotification(data.error || data.message || 'Failed to generate barcode', 'error');
                        }
                    } catch (e) {
                        console.error(e);
                        if (window.showNotification) {
                            window.showNotification('Failed to generate barcode', 'error');
                        }
                    } finally {
                        genBtn.disabled = false;
                        genBtn.innerHTML = prevHtml;
                    }
                });
            }

            if (printBtn) {
                printBtn.addEventListener('click', () => {
                    const barcode = document.getElementById('inv-generated-barcode-number')?.textContent || barcodeInput?.value || '';
                    const barcodeImage = document.getElementById('inv-generated-barcode-image')?.src || '';
                    const technician = document.getElementById('inv-technician')?.value || 'N/A';
                    const deviceType = document.getElementById('inv-device-type')?.value || 'N/A';
                    const brandModel = document.getElementById('inv-brand-category')?.value || 'N/A';
                    const categorySelect = document.getElementById('inv-category-select');
                    const category = categorySelect?.options[categorySelect?.selectedIndex]?.text || 'N/A';
                    const subCategorySelect = document.getElementById('inv-subcategory-select');
                    const subCategory = subCategorySelect?.options[subCategorySelect?.selectedIndex]?.text || '';
                    const price = document.getElementById('inv-price')?.value || 'N/A';
                    const quantity = document.getElementById('inv-quantity')?.value || 'N/A';
                    const deviceSpecs = document.getElementById('inv-device-specs')?.value || 'N/A';
                    const os = document.getElementById('inv-os')?.value || 'N/A';
                    const printedAt = `Denver: ${new Date().toLocaleString('en-US', {
                        timeZone: 'America/Denver',
                        month: '2-digit',
                        day: '2-digit',
                        year: 'numeric',
                        hour: 'numeric',
                        minute: '2-digit',
                        hour12: true,
                        timeZoneName: 'short',
                    })}`;

                    const esc = (str) => String(str ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;');

                    const printWindow = window.open('', '_blank', 'width=420,height=320');
                    if (!printWindow) return;
                    printWindow.document.write(`
                        <!DOCTYPE html>
                        <html>
                        <head>
                            <meta charset="UTF-8">
                            <title>Inventory Label</title>
                            <style>
                                * { margin: 0; padding: 0; box-sizing: border-box; }
                                @page { size: 3in 2in; margin: 0; }
                                body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; width: 3in; height: 2in; background: white; color: #111827; }
                                .label-container { width: 3in; height: 2in; margin: 0 auto; background: white; padding: 0.08in; border: 1px solid #111; display: flex; flex-direction: column; overflow: hidden; }
                                .label-header { display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #0071e3; padding-bottom: 0.035in; margin-bottom: 0.04in; }
                                .label-header h1 { font-size: 9px; color: #111827; font-weight: 900; letter-spacing: 0.4px; line-height: 1; }
                                .barcode-section { text-align: center; padding: 0.035in 0.04in 0.025in; background: #f8fafc; border: 1px solid #d1d5db; }
                                .barcode-section img { max-width: 100%; height: auto; max-height: 0.38in; margin-bottom: 0.02in; }
                                .barcode-number { font-family: 'Courier New', monospace; font-size: 7px; font-weight: bold; letter-spacing: 0.7px; color: #111827; line-height: 1; }
                                .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.025in 0.05in; margin-top: 0.04in; min-height: 0; flex: 1; }
                                .detail-item { min-width: 0; border-bottom: 1px solid #e5e7eb; padding-bottom: 0.012in; }
                                .detail-item.wide { grid-column: 1 / -1; }
                                .detail-label { display: block; font-weight: bold; color: #0071e3; text-transform: uppercase; letter-spacing: 0.25px; font-size: 5.5px; line-height: 1.05; }
                                .detail-value { display: block; font-weight: 600; color: #111827; font-size: 7px; line-height: 1.12; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                                .footer { text-align: center; margin-top: 0.025in; padding-top: 0.018in; border-top: 1px dashed #ccc; font-size: 5.5px; color: #6b7280; line-height: 1; }
                            </style>
                        </head>
                        <body>
                            <div class="label-container">
                                <div class="label-header"><h1>INVENTORY LABEL</h1></div>
                                <div class="barcode-section">
                                    <img src="${esc(barcodeImage)}" alt="Barcode">
                                    <div class="barcode-number">${esc(barcode)}</div>
                                </div>
                                <div class="detail-grid">
                                    <div class="detail-item wide"><span class="detail-label">Brand &amp; Model</span><span class="detail-value">${esc(brandModel)}</span></div>
                                    <div class="detail-item"><span class="detail-label">Device</span><span class="detail-value">${esc(deviceType)}</span></div>
                                    <div class="detail-item"><span class="detail-label">OS</span><span class="detail-value">${esc(os)}</span></div>
                                    <div class="detail-item wide"><span class="detail-label">Specs</span><span class="detail-value">${esc(deviceSpecs.substring(0, 48))}</span></div>
                                    <div class="detail-item wide"><span class="detail-label">Category</span><span class="detail-value">${esc(category)}${subCategory && subCategory !== '-- Select Sub Category --' ? ' > ' + esc(subCategory.substring(0, 24)) : ''}</span></div>
                                    <div class="detail-item"><span class="detail-label">Price</span><span class="detail-value">${price === 'N/A' ? 'N/A' : '$' + esc(price)}</span></div>
                                    <div class="detail-item"><span class="detail-label">Qty</span><span class="detail-value">${esc(quantity)} Unt</span></div>
                                    <div class="detail-item wide"><span class="detail-label">Client</span><span class="detail-value">${esc(technician)}</span></div>
                                </div>
                                <div class="footer">${esc(printedAt)}</div>
                            </div>
                        </body>
                        </html>
                    `);
                    printWindow.document.close();
                    setTimeout(() => printWindow.print(), 300);
                });
            }
        }

        // Photo preview management with file accumulation, rotation, and drag-to-reorder
        window.inventoryPhotoManager = {
            accumulatedFiles: [],
            isSetup: false,

            generateId: function() {
                return 'ph_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 8);
            },

            setupPhotoUpload: function() {
                const modal = document.getElementById('addToInventoryModal');
                if (!modal || this.isSetup) return;

                const photoInput = modal.querySelector('#inv-photos');
                if (!photoInput) return;

                this.isSetup = true;
                photoInput.addEventListener('change', (e) => this.handlePhotoSelect(e));

                const observer = new MutationObserver(() => {
                    if (modal.classList.contains('hidden')) {
                        this.accumulatedFiles = [];
                        const countEl = document.getElementById('photo-count');
                        if (countEl) countEl.textContent = '0';
                        photoInput.value = '';
                        const previewContainer = document.getElementById('repair-photos-preview');
                        if (previewContainer) {
                            previewContainer.querySelectorAll('[data-photo-wrapper]').forEach(el => el.remove());
                        }
                    }
                });
                observer.observe(modal, { attributes: true, attributeFilter: ['class'] });
            },

            handlePhotoSelect: function(e) {
                const previewContainer = document.getElementById('repair-photos-preview');
                if (!previewContainer) return;

                const newFiles = Array.from(e.target.files || []);
                newFiles.forEach(file => {
                    const exists = this.accumulatedFiles.some(item =>
                        item.file && item.file.name === file.name && item.file.size === file.size && item.file.lastModified === file.lastModified
                    );
                    if (exists) return;

                    const id = this.generateId();
                    const item = { id, file, dataUrl: null };
                    this.accumulatedFiles.push(item);

                    const reader = new FileReader();
                    reader.onload = (event) => {
                        item.dataUrl = event.target.result;
                        this.refreshPhotoPreview();
                    };
                    reader.onerror = () => console.error('Failed to read file:', file.name);
                    reader.readAsDataURL(file);
                });

                e.target.value = '';
                this.refreshPhotoPreview();
            },

            refreshPhotoPreview: function() {
                const previewContainer = document.getElementById('repair-photos-preview');
                if (!previewContainer) return;
                const addButton = previewContainer.querySelector('.add-photos-btn');
                const photoCount = document.getElementById('photo-count');

                previewContainer.querySelectorAll('[data-photo-wrapper]').forEach(el => el.remove());
                if (photoCount) photoCount.textContent = this.accumulatedFiles.length;

                this.accumulatedFiles.forEach((item) => {
                    const wrapper = document.createElement('div');
                    wrapper.setAttribute('data-photo-wrapper', 'true');
                    wrapper.setAttribute('data-id', item.id);
                    wrapper.className = 'relative w-24 h-24 rounded-2xl overflow-hidden border-2 border-blue-400 shadow-md group';
                    wrapper.draggable = true;

                    wrapper.addEventListener('dragstart', (e) => {
                        e.dataTransfer.setData('text/plain', item.id);
                        wrapper.classList.add('opacity-50');
                    });
                    wrapper.addEventListener('dragend', () => wrapper.classList.remove('opacity-50'));
                    wrapper.addEventListener('dragover', (e) => e.preventDefault());
                    wrapper.addEventListener('drop', (e) => {
                        e.preventDefault();
                        const draggedId = e.dataTransfer.getData('text/plain');
                        if (!draggedId || draggedId === item.id) return;
                        this.reorderById(draggedId, item.id);
                    });

                    const img = document.createElement('img');
                    img.className = 'w-full h-full object-cover';
                    img.alt = (item.file && item.file.name) ? item.file.name : (item.filename || 'Photo');
                    if (item.dataUrl) {
                        img.src = item.dataUrl;
                    } else {
                        img.src = '';
                        img.style.background = '#f3f4f6';
                    }
                    wrapper.appendChild(img);

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.title = 'Remove photo';
                    removeBtn.className = 'absolute top-1 right-1 w-5 h-5 bg-red-500 text-white rounded-full text-xs flex items-center justify-center hover:bg-red-600 transition-all opacity-0 group-hover:opacity-100 z-10 shadow-sm';
                    removeBtn.innerHTML = '<i class="fas fa-times text-[8px]"></i>';
                    removeBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        this.removeById(item.id);
                    });
                    wrapper.appendChild(removeBtn);

                    const rotateBtn = document.createElement('button');
                    rotateBtn.type = 'button';
                    rotateBtn.title = 'Rotate 90° Clockwise';
                    rotateBtn.className = 'rotate-btn absolute bottom-1 right-1 w-6 h-6 bg-blue-600 text-white rounded-full text-xs flex items-center justify-center hover:bg-blue-700 transition-all opacity-90 group-hover:opacity-100 z-10 shadow-md';
                    rotateBtn.innerHTML = '<i class="fas fa-redo text-[9px]"></i>';
                    rotateBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        this.rotateById(item.id);
                    });
                    wrapper.appendChild(rotateBtn);

                    if (addButton) previewContainer.insertBefore(wrapper, addButton);
                    else previewContainer.appendChild(wrapper);
                });
            },

            rotateById: function(id) {
                const item = this.accumulatedFiles.find(it => it.id === id);
                if (!item || !item.dataUrl) return;

                const wrapper = document.querySelector(`[data-photo-wrapper][data-id="${id}"]`);
                if (wrapper) {
                    const icon = wrapper.querySelector('.rotate-btn i');
                    if (icon) icon.classList.add('fa-spin');
                }

                const img = new Image();
                img.crossOrigin = 'anonymous';
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d');
                    canvas.width = img.height;
                    canvas.height = img.width;
                    ctx.translate(canvas.width / 2, canvas.height / 2);
                    ctx.rotate((90 * Math.PI) / 180);
                    ctx.drawImage(img, -img.width / 2, -img.height / 2);

                    const newUrl = canvas.toDataURL('image/jpeg', 0.92);
                    item.dataUrl = newUrl;

                    fetch(newUrl)
                        .then(res => res.blob())
                        .then(blob => {
                            const fileName = (item.file && item.file.name) ? item.file.name : (item.filename || 'photo.jpg');
                            item.file = new File([blob], fileName, { type: 'image/jpeg' });
                            this.refreshPhotoPreview();
                        })
                        .catch(() => this.refreshPhotoPreview());
                };
                img.onerror = () => this.refreshPhotoPreview();
                img.src = item.dataUrl;
            },

            removeById: function(id) {
                const idx = this.accumulatedFiles.findIndex(it => it.id === id);
                if (idx > -1) this.accumulatedFiles.splice(idx, 1);
                this.refreshPhotoPreview();
            },

            reorderById: function(draggedId, targetId) {
                const arr = this.accumulatedFiles;
                const from = arr.findIndex(i => i.id === draggedId);
                const to = arr.findIndex(i => i.id === targetId);
                if (from === -1 || to === -1) return;
                const [item] = arr.splice(from, 1);
                arr.splice(to, 0, item);
                this.refreshPhotoPreview();
            },

            getFiles: async function() {
                if (!this.accumulatedFiles || this.accumulatedFiles.length === 0) return [];
                const hasAnyCustomFile = this.accumulatedFiles.some(it => it.file instanceof File);
                if (!hasAnyCustomFile) return [];

                const filePromises = this.accumulatedFiles.map(async (item, idx) => {
                    if (item.file instanceof File) return item.file;
                    if (item.dataUrl || item.existingUrl) {
                        try {
                            const res = await fetch(item.dataUrl || item.existingUrl);
                            const blob = await res.blob();
                            const filename = item.filename || `photo_${idx + 1}.jpg`;
                            return new File([blob], filename, { type: blob.type || 'image/jpeg' });
                        } catch (e) {
                            console.error('Failed to convert image to File blob:', e);
                            return null;
                        }
                    }
                    return null;
                });

                const results = await Promise.all(filePromises);
                return results.filter(f => f !== null);
            }
        };

        // Close on Escape key when Transfer to Inventory modal is visible
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const modal = document.getElementById('addToInventoryModal');
                if (modal && !modal.classList.contains('hidden') && typeof window.closeAddToInventoryModal === 'function') {
                    window.closeAddToInventoryModal();
                }
            }
        });

        function initAll() {
            setupBarcodeAndPrint();
            window.inventoryPhotoManager.setupPhotoUpload();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAll);
        } else {
            initAll();
        }
    })();
</script>
