(function () {
    const JSZIP_CDN = 'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js';
    let jsZipPromise = null;

    function loadJSZip() {
        if (window.JSZip) return Promise.resolve(window.JSZip);
        if (jsZipPromise) return jsZipPromise;
        jsZipPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = JSZIP_CDN;
            script.async = true;
            script.onload = () => window.JSZip ? resolve(window.JSZip) : reject(new Error('JSZip failed to initialize'));
            script.onerror = () => {
                jsZipPromise = null;
                reject(new Error('Failed to load ZIP library'));
            };
            document.head.appendChild(script);
        });
        return jsZipPromise;
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatBytes(bytes) {
        if (!bytes || bytes <= 0) return '0 B';
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }

    window.isZipFile = function (fileOrPath) {
        if (!fileOrPath) return false;
        if (typeof fileOrPath === 'object' && fileOrPath instanceof Blob) {
            const name = (fileOrPath.name || '').toLowerCase();
            const type = (fileOrPath.type || '').toLowerCase();
            return name.endsWith('.zip') || type === 'application/zip' || type === 'application/x-zip-compressed' || type === 'multipart/x-zip';
        }
        const str = String(fileOrPath).trim().toLowerCase();
        if (str.startsWith('data:application/zip') || str.startsWith('data:application/x-zip-compressed')) {
            return true;
        }
        const clean = str.split('?')[0].split('#')[0];
        return clean.endsWith('.zip');
    };

    window.downloadFileItem = function (fileOrUrl, filename) {
        if (!fileOrUrl) return;
        const link = document.createElement('a');
        if (typeof fileOrUrl === 'object' && fileOrUrl instanceof Blob) {
            const url = URL.createObjectURL(fileOrUrl);
            link.href = url;
            link.download = filename || fileOrUrl.name || 'archive.zip';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            setTimeout(() => URL.revokeObjectURL(url), 10000);
            return;
        }
        link.href = String(fileOrUrl);
        link.download = filename || String(fileOrUrl).split('?')[0].split('#')[0].split('/').pop() || 'download.zip';
        link.target = '_blank';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };

    async function readSourceAsArrayBuffer(fileOrUrl) {
        if (typeof fileOrUrl === 'object' && fileOrUrl instanceof Blob) {
            return await fileOrUrl.arrayBuffer();
        }
        const str = String(fileOrUrl);
        if (str.startsWith('data:')) {
            const base64 = str.split(',')[1] || '';
            const binary = atob(base64);
            const len = binary.length;
            const bytes = new Uint8Array(len);
            for (let i = 0; i < len; i++) {
                bytes[i] = binary.charCodeAt(i);
            }
            return bytes.buffer;
        }
        const resp = await fetch(str, { credentials: 'same-origin' });
        if (!resp.ok) throw new Error('HTTP ' + resp.status);
        return await resp.arrayBuffer();
    }

    function getEntryIcon(name) {
        const ext = (name.split('.').pop() || '').toLowerCase();
        if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'].includes(ext)) return 'fa-file-image text-emerald-500';
        if (ext === 'pdf') return 'fa-file-pdf text-red-500';
        if (['doc', 'docx'].includes(ext)) return 'fa-file-word text-blue-500';
        if (['xls', 'xlsx', 'csv'].includes(ext)) return 'fa-file-excel text-green-600';
        if (['zip', 'rar', '7z', 'tar', 'gz'].includes(ext)) return 'fa-file-archive text-amber-500';
        if (['txt', 'md', 'json', 'xml', 'log', 'csv'].includes(ext)) return 'fa-file-alt text-slate-500';
        return 'fa-file text-indigo-400';
    }

    window.renderZipContentsInto = async function (containerEl, fileOrUrl, filename) {
        if (!containerEl) return;
        const displayName = filename || (fileOrUrl && fileOrUrl.name) || (typeof fileOrUrl === 'string' && !fileOrUrl.startsWith('data:') ? fileOrUrl.split('?')[0].split('/').pop() : 'archive.zip');

        containerEl.innerHTML = `
            <div class="flex flex-col items-center justify-center py-8 text-slate-400">
                <i class="fas fa-spinner fa-spin text-2xl text-amber-500 mb-2"></i>
                <p class="text-xs font-bold uppercase tracking-wider">Reading ZIP Archive...</p>
            </div>
        `;

        try {
            const [JSZip, buffer] = await Promise.all([loadJSZip(), readSourceAsArrayBuffer(fileOrUrl)]);
            const zip = await JSZip.loadAsync(buffer);
            const entries = [];
            zip.forEach((relativePath, zipEntry) => {
                entries.push({
                    name: relativePath,
                    dir: zipEntry.dir,
                    size: zipEntry._data ? zipEntry._data.uncompressedSize : 0,
                    entry: zipEntry
                });
            });

            entries.sort((a, b) => {
                if (a.dir !== b.dir) return a.dir ? -1 : 1;
                return a.name.localeCompare(b.name);
            });

            const fileCount = entries.filter(e => !e.dir).length;
            const totalBytes = entries.reduce((sum, e) => sum + (e.dir ? 0 : (e.size || 0)), 0);

            if (entries.length === 0) {
                containerEl.innerHTML = `
                    <div class="py-8 text-center text-slate-400">
                        <i class="fas fa-folder-open text-3xl mb-2"></i>
                        <p class="text-xs font-bold">This ZIP archive is empty.</p>
                    </div>
                `;
                return;
            }

            const rowsHtml = entries.map((item, idx) => {
                if (item.dir) {
                    return `
                        <div class="flex items-center justify-between px-3 py-2 bg-slate-100/70 rounded-lg text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <i class="fas fa-folder text-amber-400 shrink-0"></i>
                                <span class="font-bold text-slate-700 truncate">${escapeHtml(item.name)}</span>
                            </div>
                            <span class="text-[10px] font-bold text-slate-400 uppercase shrink-0">Folder</span>
                        </div>
                    `;
                }
                const iconClass = getEntryIcon(item.name);
                return `
                    <div class="flex items-center justify-between gap-2 px-3 py-2 bg-white hover:bg-amber-50/50 border border-slate-100 rounded-lg text-xs transition-colors">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <i class="fas ${iconClass} shrink-0 text-sm"></i>
                            <span class="font-semibold text-slate-700 truncate" title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-[10px] font-bold text-slate-400">${item.size ? formatBytes(item.size) : ''}</span>
                            <button type="button" data-zip-extract-idx="${idx}" class="px-2 py-1 bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-700 rounded-md text-[10px] font-bold transition-colors" title="Download this file">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');

            containerEl.innerHTML = `
                <div class="w-full text-left">
                    <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-200">
                        <span class="text-xs font-black text-slate-700 uppercase tracking-wider">
                            <i class="fas fa-file-archive text-amber-500 mr-1.5"></i>
                            ${fileCount} File${fileCount === 1 ? '' : 's'} ${totalBytes ? '(' + formatBytes(totalBytes) + ')' : ''}
                        </span>
                        <span class="text-[11px] font-bold text-slate-400 truncate max-w-[200px]" title="${escapeHtml(displayName)}">${escapeHtml(displayName)}</span>
                    </div>
                    <div class="max-h-64 overflow-y-auto space-y-1.5 pr-1">
                        ${rowsHtml}
                    </div>
                </div>
            `;

            containerEl.querySelectorAll('[data-zip-extract-idx]').forEach(btn => {
                btn.addEventListener('click', async (e) => {
                    e.stopPropagation();
                    const idx = parseInt(btn.getAttribute('data-zip-extract-idx'), 10);
                    const target = entries[idx];
                    if (!target || target.dir) return;
                    const origHtml = btn.innerHTML;
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                    btn.disabled = true;
                    try {
                        const blob = await target.entry.async('blob');
                        const baseName = target.name.split('/').pop() || 'file';
                        window.downloadFileItem(blob, baseName);
                    } catch (err) {
                        alert('Could not extract file from ZIP: ' + err.message);
                    } finally {
                        btn.innerHTML = origHtml;
                        btn.disabled = false;
                    }
                });
            });
        } catch (err) {
            containerEl.innerHTML = `
                <div class="py-6 text-center text-slate-500">
                    <i class="fas fa-file-archive text-amber-500 text-3xl mb-2"></i>
                    <p class="text-xs font-bold text-slate-700 mb-1">${escapeHtml(displayName)}</p>
                    <p class="text-[11px] text-slate-400">Preview unavailable (${escapeHtml(err.message)}). You can still download the ZIP archive.</p>
                </div>
            `;
        }
    };

    function ensureZipPreviewModal() {
        let modal = document.getElementById('globalZipPreviewModal');
        if (modal) return modal;

        modal = document.createElement('div');
        modal.id = 'globalZipPreviewModal';
        modal.className = 'hidden fixed inset-0 z-[140] bg-black/75 backdrop-blur-sm flex items-center justify-center p-4';
        modal.innerHTML = `
            <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[88vh]">
                <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
                            <i class="fas fa-file-archive text-lg"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 id="zipPreviewModalTitle" class="text-sm font-black truncate">ZIP Archive Preview</h3>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Archive Contents &amp; Download</p>
                        </div>
                    </div>
                    <button type="button" id="zipPreviewModalCloseTop" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div id="zipPreviewModalBody" class="p-5 overflow-y-auto flex-1 bg-slate-50"></div>
                <div class="px-5 py-3.5 bg-white border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" id="zipPreviewModalDownloadBtn" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl font-bold text-xs flex items-center gap-2 shadow-sm transition-colors">
                        <i class="fas fa-download"></i>
                        <span>Download ZIP</span>
                    </button>
                    <button type="button" id="zipPreviewModalCloseBtn" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs transition-colors">
                        Close
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        const closeModal = () => modal.classList.add('hidden');
        modal.querySelector('#zipPreviewModalCloseTop').addEventListener('click', closeModal);
        modal.querySelector('#zipPreviewModalCloseBtn').addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
        return modal;
    }

    window.openZipPreview = function (fileOrUrl, filename) {
        const modal = ensureZipPreviewModal();
        const titleEl = modal.querySelector('#zipPreviewModalTitle');
        const bodyEl = modal.querySelector('#zipPreviewModalBody');
        const dlBtn = modal.querySelector('#zipPreviewModalDownloadBtn');

        const displayName = filename || (fileOrUrl && fileOrUrl.name) || (typeof fileOrUrl === 'string' && !fileOrUrl.startsWith('data:') ? fileOrUrl.split('?')[0].split('/').pop() : 'archive.zip');
        titleEl.textContent = displayName;

        const newDlBtn = dlBtn.cloneNode(true);
        dlBtn.parentNode.replaceChild(newDlBtn, dlBtn);
        newDlBtn.addEventListener('click', () => window.downloadFileItem(fileOrUrl, displayName));

        modal.classList.remove('hidden');
        window.renderZipContentsInto(bodyEl, fileOrUrl, displayName);
    };

    window.getAttachmentMeta = function (urlOrPath) {
        const str = String(urlOrPath || '').trim();
        const lower = str.toLowerCase();
        if (lower.startsWith('data:image/')) return { isImage: true, isZip: false, icon: 'fa-image', color: 'text-emerald-500', bg: 'bg-slate-50', label: 'Image' };
        if (lower.startsWith('data:application/zip') || lower.startsWith('data:application/x-zip-compressed')) {
            return { isImage: false, isZip: true, icon: 'fa-file-archive', color: 'text-amber-500', bg: 'bg-amber-50', label: 'ZIP' };
        }
        if (lower.startsWith('data:application/pdf')) return { isImage: false, isZip: false, icon: 'fa-file-pdf', color: 'text-red-500', bg: 'bg-red-50', label: 'PDF' };
        if (lower.startsWith('data:')) return { isImage: false, isZip: false, icon: 'fa-file-alt', color: 'text-indigo-500', bg: 'bg-indigo-50', label: 'FILE' };

        const ext = (lower.split('?')[0].split('#')[0].split('.').pop() || '');
        if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'ico', 'heic', 'avif'].includes(ext)) {
            return { isImage: true, isZip: false, icon: 'fa-image', color: 'text-emerald-500', bg: 'bg-slate-50', label: 'Image' };
        }
        if (ext === 'zip') return { isImage: false, isZip: true, icon: 'fa-file-archive', color: 'text-amber-500', bg: 'bg-amber-50', label: 'ZIP' };
        if (['rar', '7z', 'tar', 'gz'].includes(ext)) return { isImage: false, isZip: false, icon: 'fa-file-archive', color: 'text-amber-500', bg: 'bg-amber-50', label: ext.toUpperCase() };
        if (ext === 'pdf') return { isImage: false, isZip: false, icon: 'fa-file-pdf', color: 'text-red-500', bg: 'bg-red-50', label: 'PDF' };
        if (['doc', 'docx'].includes(ext)) return { isImage: false, isZip: false, icon: 'fa-file-word', color: 'text-blue-600', bg: 'bg-blue-50', label: 'DOC' };
        if (['xls', 'xlsx', 'csv'].includes(ext)) return { isImage: false, isZip: false, icon: 'fa-file-excel', color: 'text-emerald-600', bg: 'bg-emerald-50', label: ext.toUpperCase() };
        return { isImage: false, isZip: false, icon: 'fa-file-alt', color: 'text-slate-500', bg: 'bg-slate-50', label: ext ? ext.toUpperCase() : 'FILE' };
    };
})();
