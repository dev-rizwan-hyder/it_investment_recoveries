/* jshint ignore:start */
/* eslint-disable */
/**
 * Item Intake - Part 5: Universal Waste Intake
 * Handles: Universal Waste Intake multi-item repeatable workflow, weight/qty calculation,
 * pallet subtraction across multiple items, serial scanning/generation, and label printing.
 */

(function () {
    if (typeof ItemIntakeManager === "undefined") {
        console.error("ItemIntakeManager base class not found. Ensure item-intake.js is loaded first.");
        return;
    }

    // Store categories hierarchy for cascading dropdowns
    let categoriesHierarchy = {};
    let allCategories = {};

    const childrenRequests = {};

    function indexCategory(cat) {
        if (!cat || cat.id === undefined || cat.id === null) return;
        allCategories[cat.id] = cat;
        if (!categoriesHierarchy[cat.id]) {
            categoriesHierarchy[cat.id] = { children: [], loaded: false };
        }
        categoriesHierarchy[cat.id].data = cat;
    }

    /**
     * Load top-level categories (sub-levels are fetched on demand)
     */
    function loadCategoriesData() {
        return fetch(CATEGORIES_API, { method: 'GET', headers: { 'Accept': 'application/json' } })
            .then(response => response.json())
            .then(data => {
                if (data.success && Array.isArray(data.categories)) {
                    data.categories.forEach(indexCategory);
                }
            })
            .catch(err => console.error("Failed to load categories:", err));
    }

    /**
     * Fetch (once) and cache the children of a category. The route is GET-only.
     */
    function fetchChildCategories(parentId) {
        if (!parentId) return Promise.resolve([]);
        if (categoriesHierarchy[parentId] && categoriesHierarchy[parentId].loaded) {
            return Promise.resolve(getSubCategoriesForParent(parentId));
        }
        if (!childrenRequests[parentId]) {
            const url = SUB_CATEGORIES_API + (SUB_CATEGORIES_API.includes('?') ? '&' : '?') + 'parent_id=' + encodeURIComponent(parentId);
            childrenRequests[parentId] = fetch(url, { method: 'GET', headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(subData => {
                    if (!categoriesHierarchy[parentId]) categoriesHierarchy[parentId] = { children: [], loaded: false };
                    const children = (subData.success && Array.isArray(subData.categories)) ? subData.categories : [];
                    children.forEach(indexCategory);
                    categoriesHierarchy[parentId].children = children.map(c => c.id);
                    categoriesHierarchy[parentId].loaded = true;
                    return getSubCategoriesForParent(parentId);
                })
                .catch(err => {
                    console.error("Failed to load sub categories:", err);
                    delete childrenRequests[parentId];
                    return [];
                });
        }
        return childrenRequests[parentId];
    }

    /**
     * Fill a <select> with options, keeping the given value selected
     */
    function fillCategorySelect(select, placeholder, categories, selectedId) {
        if (!select) return;
        select.innerHTML = '';
        const first = document.createElement('option');
        first.value = '';
        first.textContent = placeholder;
        select.appendChild(first);
        categories.forEach(cat => {
            const option = document.createElement('option');
            option.value = cat.id;
            option.textContent = cat.name;
            if (selectedId !== undefined && selectedId !== null && String(selectedId) === String(cat.id)) {
                option.selected = true;
            }
            select.appendChild(option);
        });
        select.disabled = categories.length === 0;
    }

    /**
     * Get sub-categories for a parent category ID
     */
    function getSubCategoriesForParent(parentId) {
        if (!categoriesHierarchy[parentId]) return [];
        return categoriesHierarchy[parentId].children.map(id => allCategories[id]).filter(Boolean);
    }

    /**
     * Get category name by ID
     */
    function getCategoryNameById(id) {
        return (allCategories[id] || {}).name || '';
    }

    function createEmptyUwItem() {
        return {
            name: "",
            brand: "",
            model: "",
            previousAssetTag: "",
            manufactureSerial: "",
            serial: "",
            description: "",
            estimatedItemCount: "",
            grossWeight: "",
            tareWeight: "",
            netWeight: 0,
            putAwayLocation: "",
            category: "",
            categoryId: "",
            subCategory: "",
            subCategoryId: "",
            subSubCategory: "",
            subSubCategoryId: "",
            notes: "",
            photos: []
        };
    }

    ItemIntakeManager.prototype.applyUniversalWasteUI = function () {
        const standardFields = document.getElementById("standard-item-fields");
        const standardHeading = document.getElementById("standard-item-details-heading");
        const standardNotes = document.getElementById("standard-notes-wrapper");
        const photoSection = document.getElementById("photo-section");
        const ddSection = document.getElementById("data-destruction-items-section");
        const uwSection = document.getElementById("universal-waste-items-section");
        const saveDraftBtn = document.getElementById("save-draft-item-btn");

        if (standardFields) standardFields.classList.add("hidden");
        if (standardHeading) standardHeading.classList.add("hidden");
        if (standardNotes) standardNotes.classList.add("hidden");
        if (photoSection) photoSection.classList.add("hidden");
        if (ddSection) ddSection.classList.add("hidden");
        if (uwSection) uwSection.classList.remove("hidden");

        this.ddItems = [];
        this.uwItems = [createEmptyUwItem()];

        if (saveDraftBtn) {
            saveDraftBtn.classList.remove("hidden");
        }

        const addUwBtn = document.getElementById("add-uw-item-btn");
        if (addUwBtn && !addUwBtn.dataset.uwBound) {
            addUwBtn.dataset.uwBound = "1";
            addUwBtn.addEventListener("click", (e) => {
                e.preventDefault();
                this.addUniversalWasteItem();
            });
        }

        // Load categories before rendering
        loadCategoriesData().then(() => {
            this.renderUniversalWasteItems();
            this.updateRemainingDisplay();
        }).catch(err => {
            console.error("Failed to load categories, proceeding without cascading:", err);
            this.renderUniversalWasteItems();
            this.updateRemainingDisplay();
        });
    };

    ItemIntakeManager.prototype.getUniversalWasteTotals = function () {
        const items = Array.isArray(this.uwItems) ? this.uwItems : [];
        let totalQty = 0;
        let totalGrossWeight = 0;
        let totalTareWeight = 0;
        let totalNetWeight = 0;

        items.forEach((item) => {
            const qty = Math.max(0, parseInt(item.estimatedItemCount, 10) || 0);
            const gross = Math.max(0, parseFloat(item.grossWeight) || 0);
            const tare = Math.max(0, parseFloat(item.tareWeight) || 0);
            const net = Math.max(0, gross - tare);
            item.netWeight = net;

            totalQty += qty;
            totalGrossWeight += gross;
            totalTareWeight += tare;
            totalNetWeight += net;
        });

        return { totalQty, totalGrossWeight, totalTareWeight, totalNetWeight };
    };

    ItemIntakeManager.prototype.addUniversalWasteItem = function () {
        if (!Array.isArray(this.uwItems)) {
            this.uwItems = [];
        }
        this.uwItems.push(createEmptyUwItem());
        this.renderUniversalWasteItems();
        this.updateRemainingDisplay();
    };

    ItemIntakeManager.prototype.removeUniversalWasteItem = function (index) {
        if (Array.isArray(this.uwItems) && this.uwItems.length > 1) {
            this.uwItems.splice(index, 1);
            this.renderUniversalWasteItems();
            this.updateRemainingDisplay();
        }
    };

    ItemIntakeManager.prototype.renderUniversalWasteItems = function () {
        const container = document.getElementById("universal-waste-items-list");
        if (!container) return;

        const badge = document.getElementById("uw-items-count-badge");
        if (badge) {
            badge.textContent = `${this.uwItems.length} Item${this.uwItems.length > 1 ? "s" : ""}`;
        }

        container.innerHTML = this.uwItems.map((item, idx) => {
            const isOnlyItem = this.uwItems.length === 1;
            const gross = parseFloat(item.grossWeight) || 0;
            const tare = parseFloat(item.tareWeight) || 0;
            const net = Math.max(0, gross - tare);
            item.netWeight = net;

            const removeBtnHtml = isOnlyItem ? "" : `
                <button type="button" class="remove-uw-item-btn absolute top-4 right-4 text-slate-400 hover:text-red-500 transition-colors w-7 h-7 rounded-full flex items-center justify-center hover:bg-red-50" data-index="${idx}" title="Remove Item">
                    <i class="fas fa-trash-alt text-sm"></i>
                </button>
            `;

            const photosCount = Array.isArray(item.photos) ? item.photos.length : 0;

            return `
                <div class="uw-item-row p-5 bg-[#f8fafc] border border-[#e2e8f0] rounded-2xl relative group animate-in fade-in duration-300" data-index="${idx}">
                    ${removeBtnHtml}

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pr-6">
                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Item Name/Description</label>
                            <input type="text" class="uw-item-name form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#10b981] bg-white" placeholder="e.g. Laptop" value="${this.escapeHtml(item.name || "")}">
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Brand</label>
                            <input type="text" class="uw-item-brand form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#10b981] bg-white" placeholder="e.g. Dell" value="${this.escapeHtml(item.brand || "")}">
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Model</label>
                            <input type="text" class="uw-item-model form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#10b981] bg-white" placeholder="e.g. Latitude" value="${this.escapeHtml(item.model || "")}">
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 pr-6">
                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Previous Asset Tag SN</label>
                            <div class="flex gap-1.5">
                                <input type="text" class="uw-item-previous-asset-tag form-input flex-1 p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#10b981] bg-white" placeholder="e.g. AT123456" value="${this.escapeHtml(item.previousAssetTag || "")}">
                                <button type="button" class="generate-uw-serial-btn bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="${idx}" data-field="previousAssetTag" title="Generate (fills N/A)">
                                    <i class="fas fa-magic text-[11px]"></i> Gen
                                </button>
                                <button type="button" class="scan-uw-serial-btn bg-green-50 hover:bg-green-100 text-green-700 border border-green-200 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="${idx}" data-field="previousAssetTag" title="Scan Barcode">
                                    <i class="fas fa-camera text-[11px]"></i> Scan
                                </button>
                            </div>
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Manufacture Serial Number</label>
                            <div class="flex gap-1.5">
                                <input type="text" class="uw-item-manufacture-serial form-input flex-1 p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#10b981] bg-white" placeholder="e.g. MSN789012" value="${this.escapeHtml(item.manufactureSerial || "")}">
                                <button type="button" class="generate-uw-serial-btn bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="${idx}" data-field="manufactureSerial" title="Generate (fills N/A)">
                                    <i class="fas fa-magic text-[11px]"></i> Gen
                                </button>
                                <button type="button" class="scan-uw-serial-btn bg-green-50 hover:bg-green-100 text-green-700 border border-green-200 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="${idx}" data-field="manufactureSerial" title="Scan Barcode">
                                    <i class="fas fa-camera text-[11px]"></i> Scan
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 space-y-1.5 pr-6">
                        <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">ITIR Asset Serial Number</label>
                        <div class="flex gap-1.5">
                            <input type="text" class="uw-item-serial form-input flex-1 p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#10b981] bg-white" placeholder="e.g. ABC123XYZ" value="${this.escapeHtml(item.serial || "")}">
                            <button type="button" class="generate-uw-serial-btn bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="${idx}" data-field="serial" title="Generate Serial Number">
                                <i class="fas fa-magic text-[11px]"></i> Gen
                            </button>
                            <button type="button" class="scan-uw-serial-btn bg-green-50 hover:bg-green-100 text-green-700 border border-green-200 px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="${idx}" data-field="serial" title="Scan Barcode">
                                <i class="fas fa-camera text-[11px]"></i> Scan
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-200/60 flex items-center justify-between">
                        <span class="text-[11px] font-bold text-slate-400">SEQ #${idx + 1}</span>
                        <button type="button" class="print-uw-serial-btn bg-slate-800 hover:bg-slate-700 text-white px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 shadow-sm" data-index="${idx}">
                            <i class="fas fa-print text-xs"></i> Print Serial Label
                        </button>
                    </div>

                    <div class="mt-4 pt-4 border-t border-slate-200/60 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Description</label>
                                <input type="text" class="uw-item-description form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#10b981] bg-white" placeholder="e.g., Mixed Electronics Pallet" value="${this.escapeHtml(item.description || "")}">
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Estimated Item Count</label>
                                <input type="number" min="0" step="1" class="uw-item-count form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#10b981] bg-white" placeholder="e.g., 25" value="${this.escapeHtml(item.estimatedItemCount || "")}">
                                <p class="uw-qty-remaining-text text-[11px] text-[#64748b] font-medium ${this.selectedPalletId ? '' : 'hidden'}">Remaining Quantity: --</p>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="bg-white border border-slate-200 rounded-xl p-3.5">
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Gross Weight (lbs)</p>
                                    <input type="number" step="0.01" min="0" class="uw-item-gross-weight w-full bg-transparent border-none outline-none text-base font-black text-slate-800 p-0" placeholder="0.00" value="${this.escapeHtml(item.grossWeight || "")}">
                                </div>
                                <div class="bg-white border border-slate-200 rounded-xl p-3.5">
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Tare Weight (lbs)</p>
                                    <input type="number" step="0.01" min="0" class="uw-item-tare-weight w-full bg-transparent border-none outline-none text-base font-black text-slate-800 p-0" placeholder="0.00" value="${this.escapeHtml(item.tareWeight || "")}">
                                </div>
                                <div class="bg-blue-600 rounded-xl p-3.5 flex flex-col justify-between">
                                    <p class="text-[10px] font-black text-blue-200 uppercase tracking-widest mb-1.5">Calculated Net</p>
                                    <p class="uw-net-weight-display text-base font-black text-white">${net.toFixed(2)} lbs</p>
                                </div>
                            </div>
                            <p class="uw-weight-remaining-text text-[11px] text-[#64748b] font-medium ${this.selectedPalletId ? '' : 'hidden'}">Remaining Weight: -- lbs</p>
                        </div>

                        <div class="mt-4 pt-4 border-t border-slate-200/60 space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="space-y-1.5">
                                    <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Category</label>
                                    <select class="uw-item-category form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#10b981] bg-white" data-index="${idx}">
                                        <option value="">Select Category</option>
                                        ${Object.values(allCategories)
                                            .filter(cat => !cat.parent_id)
                                            .map(cat => `<option value="${cat.id}" ${String(item.categoryId || '') === String(cat.id) ? 'selected' : ''}>${this.escapeHtml ? this.escapeHtml(cat.name) : cat.name}</option>`)
                                            .join('')}
                                    </select>
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Sub Category</label>
                                    <select class="uw-item-sub-category form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#10b981] bg-white" data-index="${idx}">
                                        <option value="">Select Sub Category</option>
                                    </select>
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Sub Sub Category</label>
                                    <select class="uw-item-sub-sub-category form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#10b981] bg-white" data-index="${idx}">
                                        <option value="">Select Sub Sub Category</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Put-away Location *</label>
                            <input type="text" class="uw-item-location form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none focus:border-[#10b981] bg-white" placeholder="e.g. Warehouse A, Shelf 2" value="${this.escapeHtml(item.putAwayLocation || "")}">
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Notes / Additional Notes</label>
                            <textarea rows="2" class="uw-item-notes form-input w-full p-2.5 border border-[#e2e8f0] rounded-xl text-xs outline-none resize-none focus:border-[#10b981] bg-white" placeholder="Enter notes or additional details...">${this.escapeHtml(item.notes || "")}</textarea>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="text-[11px] font-bold text-[#475569] uppercase tracking-wider">Photos &amp; Files</label>
                                <span class="uw-photo-count-badge text-[11px] font-semibold text-slate-500 bg-white border border-slate-200 px-2.5 py-0.5 rounded-full">${photosCount} attached</span>
                            </div>
                            <div class="uw-photo-previews flex flex-wrap gap-2"></div>
                            <label class="inline-flex cursor-pointer bg-white hover:bg-slate-100 border-2 border-dashed border-slate-200 px-4 py-2.5 rounded-xl font-bold text-xs text-slate-500 transition-all items-center gap-2">
                                <i class="fas fa-folder-open text-slate-400"></i>
                                <span>Select Photos &amp; Files</span>
                                <input type="file" class="uw-item-photos hidden" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.zip">
                            </label>
                        </div>
                    </div>
                </div>
            `;
        }).join("");

        this.bindUniversalWasteRowEvents(container);
    };

    ItemIntakeManager.prototype.bindUniversalWasteRowEvents = function (container) {
        container.querySelectorAll(".uw-item-row").forEach((row) => {
            const idx = parseInt(row.dataset.index, 10);

            row.querySelector(".remove-uw-item-btn")?.addEventListener("click", (e) => {
                e.preventDefault();
                this.removeUniversalWasteItem(idx);
            });

            row.querySelector(".uw-item-name")?.addEventListener("input", (e) => {
                this.uwItems[idx].name = e.target.value;
            });
            row.querySelector(".uw-item-brand")?.addEventListener("input", (e) => {
                this.uwItems[idx].brand = e.target.value;
            });
            row.querySelector(".uw-item-model")?.addEventListener("input", (e) => {
                this.uwItems[idx].model = e.target.value;
            });
            row.querySelector(".uw-item-previous-asset-tag")?.addEventListener("input", (e) => {
                this.uwItems[idx].previousAssetTag = e.target.value;
            });
            row.querySelector(".uw-item-manufacture-serial")?.addEventListener("input", (e) => {
                this.uwItems[idx].manufactureSerial = e.target.value;
            });
            row.querySelector(".uw-item-serial")?.addEventListener("input", (e) => {
                this.uwItems[idx].serial = e.target.value;
            });
            row.querySelector(".uw-item-description")?.addEventListener("input", (e) => {
                this.uwItems[idx].description = e.target.value;
            });
            row.querySelector(".uw-item-location")?.addEventListener("input", (e) => {
                this.uwItems[idx].putAwayLocation = e.target.value;
            });
            const catSelect = row.querySelector(".uw-item-category");
            const subCatSelect = row.querySelector(".uw-item-sub-category");
            const subSubCatSelect = row.querySelector(".uw-item-sub-sub-category");

            // Restore sub / sub-sub lists for this row (e.g. after re-render when adding an item)
            const restoreItem = this.uwItems[idx];
            fillCategorySelect(subSubCatSelect, "Select Sub Sub Category", [], null);
            if (restoreItem && restoreItem.categoryId) {
                fetchChildCategories(restoreItem.categoryId).then(subs => {
                    fillCategorySelect(subCatSelect, "Select Sub Category", subs, restoreItem.subCategoryId);
                    if (restoreItem.subCategoryId) {
                        return fetchChildCategories(restoreItem.subCategoryId).then(subSubs => {
                            fillCategorySelect(subSubCatSelect, "Select Sub Sub Category", subSubs, restoreItem.subSubCategoryId);
                        });
                    }
                });
            } else {
                fillCategorySelect(subCatSelect, "Select Sub Category", [], null);
            }

            catSelect?.addEventListener("change", (e) => {
                const categoryId = e.target.value;
                this.uwItems[idx].categoryId = categoryId;
                this.uwItems[idx].category = getCategoryNameById(categoryId);
                this.uwItems[idx].subCategoryId = "";
                this.uwItems[idx].subCategory = "";
                this.uwItems[idx].subSubCategoryId = "";
                this.uwItems[idx].subSubCategory = "";

                fillCategorySelect(subCatSelect, "Loading...", [], null);
                fillCategorySelect(subSubCatSelect, "Select Sub Sub Category", [], null);
                if (!categoryId) {
                    fillCategorySelect(subCatSelect, "Select Sub Category", [], null);
                    return;
                }
                fetchChildCategories(categoryId).then(subs => {
                    if (String(this.uwItems[idx].categoryId) !== String(categoryId)) return; // changed again meanwhile
                    fillCategorySelect(subCatSelect, "Select Sub Category", subs, null);
                });
            });

            subCatSelect?.addEventListener("change", (e) => {
                const subCategoryId = e.target.value;
                this.uwItems[idx].subCategoryId = subCategoryId;
                this.uwItems[idx].subCategory = getCategoryNameById(subCategoryId);
                this.uwItems[idx].subSubCategoryId = "";
                this.uwItems[idx].subSubCategory = "";

                if (!subCategoryId) {
                    fillCategorySelect(subSubCatSelect, "Select Sub Sub Category", [], null);
                    return;
                }
                fillCategorySelect(subSubCatSelect, "Loading...", [], null);
                fetchChildCategories(subCategoryId).then(subSubs => {
                    if (String(this.uwItems[idx].subCategoryId) !== String(subCategoryId)) return;
                    fillCategorySelect(subSubCatSelect, "Select Sub Sub Category", subSubs, null);
                });
            });

            subSubCatSelect?.addEventListener("change", (e) => {
                const subSubCategoryId = e.target.value;
                this.uwItems[idx].subSubCategoryId = subSubCategoryId;
                this.uwItems[idx].subSubCategory = getCategoryNameById(subSubCategoryId);
            });
            row.querySelector(".uw-item-notes")?.addEventListener("input", (e) => {
                this.uwItems[idx].notes = e.target.value;
            });

            const updateRowWeightsAndTotals = () => {
                const gross = Math.max(0, parseFloat(this.uwItems[idx].grossWeight) || 0);
                const tare = Math.max(0, parseFloat(this.uwItems[idx].tareWeight) || 0);
                const net = Math.max(0, gross - tare);
                this.uwItems[idx].netWeight = net;
                const netEl = row.querySelector(".uw-net-weight-display");
                if (netEl) netEl.textContent = `${net.toFixed(2)} lbs`;
                // Remaining weight is pallet-based; updateRemainingDisplay handles it
                this.updateRemainingDisplay();
            };

            row.querySelector(".uw-item-count")?.addEventListener("input", (e) => {
                this.uwItems[idx].estimatedItemCount = e.target.value;
                // Remaining quantity is pallet-based; updateRemainingDisplay handles it
                this.updateRemainingDisplay();
            });
            row.querySelector(".uw-item-gross-weight")?.addEventListener("input", (e) => {
                this.uwItems[idx].grossWeight = e.target.value;
                updateRowWeightsAndTotals();
            });
            row.querySelector(".uw-item-tare-weight")?.addEventListener("input", (e) => {
                this.uwItems[idx].tareWeight = e.target.value;
                updateRowWeightsAndTotals();
            });

            row.querySelectorAll(".generate-uw-serial-btn").forEach((btn) => {
                btn.addEventListener("click", (e) => {
                    e.preventDefault();
                    const field = btn.dataset.field;
                    const value = (field === "previousAssetTag" || field === "manufactureSerial")
                        ? "N/A"
                        : "SN" + Math.floor(1000000000 + Math.random() * 9000000000);
                    this.uwItems[idx][field] = value;
                    const classField = field.replace(/([A-Z])/g, "-$1").toLowerCase();
                    const input = row.querySelector(`.uw-item-${classField}`);
                    if (input) input.value = value;
                });
            });

            row.querySelectorAll(".scan-uw-serial-btn").forEach((btn) => {
                btn.addEventListener("click", (e) => {
                    e.preventDefault();
                    this.scanUwSerial(idx, btn.dataset.field);
                });
            });

            row.querySelector(".print-uw-serial-btn")?.addEventListener("click", (e) => {
                e.preventDefault();
                this.printSingleUwItemLabel(idx);
            });

            const photoInput = row.querySelector(".uw-item-photos");
            const previewContainer = row.querySelector(".uw-photo-previews");
            const countBadge = row.querySelector(".uw-photo-count-badge");

            const renderRowPhotos = () => {
                if (!previewContainer) return;
                const files = this.uwItems[idx].photos || [];
                if (countBadge) countBadge.textContent = `${files.length} attached`;
                previewContainer.innerHTML = "";
                files.forEach((file, fileIdx) => {
                    const wrap = document.createElement("div");
                    wrap.className = "relative w-16 h-16 rounded-xl overflow-hidden border border-slate-200 bg-white flex items-center justify-center group/photo";
                    if (file.type && file.type.startsWith("image/")) {
                        const img = document.createElement("img");
                        img.className = "w-full h-full object-cover";
                        img.src = URL.createObjectURL(file);
                        wrap.appendChild(img);
                    } else {
                        const lowerName = (file.name || "").toLowerCase();
                        const isZip = (typeof window.isZipFile === "function" && window.isZipFile(file)) || lowerName.endsWith(".zip");
                        const iconCls = isZip ? "fas fa-file-archive text-amber-500" : "fas fa-file text-slate-400";
                        wrap.innerHTML = `<div class="text-center p-1 cursor-pointer" title="${this.escapeHtml(file.name)}"><i class="${iconCls} text-base block mb-0.5"></i><span class="text-[8px] font-bold text-slate-600 truncate block max-w-[56px]">${this.escapeHtml(file.name)}</span></div>`;
                        if (isZip) {
                            wrap.classList.add("cursor-pointer");
                            wrap.addEventListener("click", (ev) => {
                                if (ev.target.closest("button")) return;
                                if (typeof window.openZipPreview === "function") window.openZipPreview(file, file.name);
                            });
                        }
                    }
                    const dlBtn = document.createElement("button");
                    dlBtn.type = "button";
                    dlBtn.className = "absolute bottom-0.5 right-0.5 w-4 h-4 rounded-full bg-blue-600 text-white text-[8px] flex items-center justify-center opacity-0 group-hover/photo:opacity-100 transition-opacity";
                    dlBtn.innerHTML = '<i class="fas fa-download"></i>';
                    dlBtn.title = "Download";
                    dlBtn.addEventListener("click", (ev) => {
                        ev.preventDefault();
                        ev.stopPropagation();
                        if (typeof window.downloadFileItem === "function") window.downloadFileItem(file, file.name);
                    });
                    wrap.appendChild(dlBtn);
                    const rmBtn = document.createElement("button");
                    rmBtn.type = "button";
                    rmBtn.className = "absolute top-0.5 right-0.5 w-4 h-4 rounded-full bg-red-600 text-white text-[9px] flex items-center justify-center opacity-0 group-hover/photo:opacity-100 transition-opacity";
                    rmBtn.innerHTML = "&times;";
                    rmBtn.addEventListener("click", (ev) => {
                        ev.preventDefault();
                        this.uwItems[idx].photos.splice(fileIdx, 1);
                        renderRowPhotos();
                    });
                    wrap.appendChild(rmBtn);
                    previewContainer.appendChild(wrap);
                });
            };

            renderRowPhotos();

            photoInput?.addEventListener("change", (e) => {
                const newFiles = Array.from(e.target.files || []);
                if (!Array.isArray(this.uwItems[idx].photos)) {
                    this.uwItems[idx].photos = [];
                }
                newFiles.forEach((f) => this.uwItems[idx].photos.push(f));
                e.target.value = "";
                renderRowPhotos();
            });
        });
    };

    ItemIntakeManager.prototype.scanUwSerial = function (itemIndex, field) {
        if (typeof Quagga === "undefined") {
            alert("Barcode scanner not available. Please check your connection.");
            return;
        }

        const overlay = document.createElement("div");
        overlay.id = "uw-serial-scanner-overlay";
        overlay.style.cssText = "position:fixed;inset:0;background:rgba(0,0,0,0.9);z-index:9999;display:flex;flex-direction:column;align-items:center;justify-content:center;color:white;";
        overlay.innerHTML = `
            <div style="width:100%;max-width:400px;background:#0f172a;border-radius:16px;overflow:hidden;padding:20px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                    <h3 style="font-size:18px;font-weight:700;">Scan Barcode</h3>
                    <button id="close-uw-serial-scanner" style="background:none;border:none;color:#94a3b8;font-size:24px;cursor:pointer;padding:0;">&times;</button>
                </div>
                <div id="uw-serial-scanner-target" style="width:100%;height:240px;background:#000;border-radius:12px;overflow:hidden;position:relative;"></div>
                <p style="margin-top:16px;text-align:center;color:#94a3b8;font-size:14px;">Point camera at barcode</p>
                <p id="uw-scanner-status" style="margin-top:8px;text-align:center;color:#22c55e;font-size:14px;font-weight:600;"></p>
            </div>
        `;
        document.body.appendChild(overlay);

        const closeBtn = overlay.querySelector("#close-uw-serial-scanner");
        const statusEl = overlay.querySelector("#uw-scanner-status");
        const targetDiv = overlay.querySelector("#uw-serial-scanner-target");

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
                    constraints: { facingMode: "environment" }
                },
                decoder: {
                    readers: ["code_128_reader", "ean_reader", "code_39_reader", "upc_reader"]
                },
                locate: true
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
            const code = data?.codeResult?.code;
            if (code && code.trim()) {
                statusEl.textContent = "Scanned: " + code;
                this.uwItems[itemIndex][field] = code.trim();
                const container = document.getElementById("universal-waste-items-list");
                const row = container?.querySelector(`.uw-item-row[data-index="${itemIndex}"]`);
                const classField = field.replace(/([A-Z])/g, "-$1").toLowerCase();
                const input = row?.querySelector(`.uw-item-${classField}`);
                if (input) input.value = code.trim();
                setTimeout(closeScanner, 500);
            }
        });
    };

    ItemIntakeManager.prototype.printSingleUwItemLabel = function (idx) {
        const item = this.uwItems[idx];
        if (!item) return;

        const serialBarcode = (item.serial && item.serial.trim()) ? item.serial.trim() : (this.barcode || "N/A");
        const barcodeImageSrc = `https://bwipjs-api.metafloor.com/?bcid=code128&text=${encodeURIComponent(serialBarcode)}&scale=2&height=12&includetext=false`;
        const net = Math.max(0, (parseFloat(item.grossWeight) || 0) - (parseFloat(item.tareWeight) || 0));

        const html = `
            <section class="recycling-print-label">
                <div class="label-head">
                    <strong>IT Investment Recoveries</strong>
                    <span>Universal Waste</span>
                </div>
                <div class="barcode-block">
                    <img src="${this.escapeHtml(barcodeImageSrc)}" alt="serial barcode">
                    <div>${this.escapeHtml(serialBarcode)}</div>
                </div>
                <div class="label-grid">
                    ${this.renderLabelRow("Item Name", item.name || "N/A")}
                    ${this.renderLabelRow("Brand", item.brand || "N/A")}
                    ${this.renderLabelRow("Model", item.model || "N/A")}
                    ${this.renderLabelRow("ITIR Asset Serial Number", item.serial || "N/A")}
                    ${this.renderLabelRow("Previous Asset Tag SN", item.previousAssetTag || "N/A")}
                    ${this.renderLabelRow("Manufacture Serial Number", item.manufactureSerial || "N/A")}
                    ${this.renderLabelRow("Qty / Net Wt", `${parseInt(item.estimatedItemCount, 10) || 0} / ${net.toFixed(2)} lbs`)}
                    ${this.renderLabelRow("Location", item.putAwayLocation || "N/A")}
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

    /**
     * Serialize universal waste items for submission
     * Returns array of items formatted for database storage
     */
    ItemIntakeManager.prototype.serializeUniversalWasteItems = function () {
        return (Array.isArray(this.uwItems) ? this.uwItems : []).map((item) => {
            const photoArray = [];
            if (Array.isArray(item.photos)) {
                item.photos.forEach((file) => {
                    if (file instanceof File) {
                        photoArray.push(file);
                    }
                });
            }
            
            // Convert category IDs to names
            const categoryName = item.categoryId ? getCategoryNameById(item.categoryId) : (item.category || "").trim();
            const subCategoryName = item.subCategoryId ? getCategoryNameById(item.subCategoryId) : (item.subCategory || "").trim();
            const subSubCategoryName = item.subSubCategoryId ? getCategoryNameById(item.subSubCategoryId) : (item.subSubCategory || "").trim();
            
            return {
                name: (item.name || "").trim(),
                brand: (item.brand || "").trim(),
                model: (item.model || "").trim(),
                previousAssetTag: (item.previousAssetTag || "").trim(),
                manufactureSerial: (item.manufactureSerial || "").trim(),
                serial: (item.serial || "").trim(),
                description: (item.description || "").trim(),
                estimatedItemCount: Math.max(0, parseInt(item.estimatedItemCount, 10) || 0),
                grossWeight: Math.max(0, parseFloat(item.grossWeight) || 0),
                tareWeight: Math.max(0, parseFloat(item.tareWeight) || 0),
                netWeight: Math.max(0, (parseFloat(item.grossWeight) || 0) - (parseFloat(item.tareWeight) || 0)),
                putAwayLocation: (item.putAwayLocation || "").trim(),
                category: categoryName,
                subCategory: subCategoryName,
                subSubCategory: subSubCategoryName,
                notes: (item.notes || "").trim(),
                photos: photoArray
            };
        });
    };

    /**
     * Add totals section to form after items list
     */
    ItemIntakeManager.prototype.renderUniversalWasteTotals = function () {
        const totals = this.getUniversalWasteTotals();
        const totalsContainer = document.getElementById("universal-waste-totals");
        
        if (!totalsContainer) return;

        const html = `
            <div class="bg-gradient-to-r from-emerald-50 to-blue-50 border border-emerald-200 rounded-2xl p-6 space-y-4">
                <h4 class="text-[14px] font-bold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-chart-pie text-emerald-600"></i> Summary Totals
                </h4>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div class="bg-white rounded-xl p-3.5 border border-emerald-100 shadow-sm">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Total Quantity</p>
                        <p class="text-2xl font-black text-emerald-600">${totals.totalQty}</p>
                        <p class="text-[10px] text-slate-500 mt-1">PCS</p>
                    </div>

                    <div class="bg-white rounded-xl p-3.5 border border-blue-100 shadow-sm">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Total Weight</p>
                        <p class="text-2xl font-black text-blue-600">${totals.totalNetWeight.toFixed(2)}</p>
                        <p class="text-[10px] text-slate-500 mt-1">Lbs</p>
                    </div>

                    <div class="bg-white rounded-xl p-3.5 border border-orange-100 shadow-sm">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Gross Weight</p>
                        <p class="text-2xl font-black text-orange-600">${totals.totalGrossWeight.toFixed(2)}</p>
                        <p class="text-[10px] text-slate-500 mt-1">Lbs</p>
                    </div>

                    <div class="bg-white rounded-xl p-3.5 border border-red-100 shadow-sm">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Tare Weight</p>
                        <p class="text-2xl font-black text-red-600">${totals.totalTareWeight.toFixed(2)}</p>
                        <p class="text-[10px] text-slate-500 mt-1">Lbs</p>
                    </div>
                </div>

                <div class="pt-3 border-t border-emerald-100">
                    <p class="text-[11px] text-slate-600 font-medium"><strong>${this.uwItems.length}</strong> item(s) added to this intake</p>
                </div>
            </div>
        `;

        totalsContainer.innerHTML = html;
    };

    /**
     * Update remaining display including totals
     */
    const baseUpdateRemainingDisplay = ItemIntakeManager.prototype.updateRemainingDisplay;
    ItemIntakeManager.prototype.updateRemainingDisplay = function () {
        // Pallet-based remaining quantity/weight (base class also fills the per-row UW texts)
        if (typeof baseUpdateRemainingDisplay === "function") {
            baseUpdateRemainingDisplay.call(this);
        }

        if (this.intakeType === "Universal Waste Intake" || this.intakeType === "Universal Waste") {
            // Remaining figures only make sense against a selected pallet
            const showRemaining = !!this.selectedPalletId;
            document.querySelectorAll("#universal-waste-items-list .uw-qty-remaining-text, #universal-waste-items-list .uw-weight-remaining-text")
                .forEach((el) => el.classList.toggle("hidden", !showRemaining));
            this.renderUniversalWasteTotals();
        }
    };
})();
/* jshint ignore:end */
/* eslint-enable */
