<!-- Modal Smart Import Excel (Auto-Detect Header + Preview Mapping) -->
<div id="smartExcelImportModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
        <!-- Header -->
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
            <div>
                <h3 id="smartImportTitle" class="text-sm sm:text-base font-extrabold text-slate-900" data-i18n="imp_title">Import Data Excel (.xlsx / .csv)</h3>
                <p class="text-xs text-slate-500 mt-0.5" data-i18n="imp_subtitle">Mendukung header Bahasa Indonesia &amp; Inggris, urutan kolom bebas, dan deteksi duplikat otomatis.</p>
            </div>
            <button type="button" onclick="closeSmartExcelImport()" class="w-8 h-8 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-slate-500 cursor-pointer transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Body -->
        <div class="p-5 overflow-y-auto space-y-3.5 flex-1">
            <!-- Step 1: Upload & Template -->
            <div id="smartImportStepUpload" class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5">
                    <div class="text-xs text-slate-600 font-medium" data-i18n="imp_template_hint">
                        Belum punya file atau mau pakai format standar?
                    </div>
                    <a id="smartImportTemplateBtn" href="#" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-200 hover:bg-slate-100 text-slate-800 rounded-xl text-xs font-bold shadow-2xs transition-colors">
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span data-i18n="imp_download_tpl">Download Template (.xlsx)</span>
                    </a>
                </div>

                <label for="smartImportFileInput" class="block border-2 border-dashed border-slate-300 hover:border-slate-500 rounded-xl p-4 text-center cursor-pointer bg-slate-50/40 hover:bg-slate-50 transition-colors">
                    <svg class="w-7 h-7 text-slate-400 mx-auto mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                    <p class="text-xs sm:text-sm font-bold text-slate-800" id="smartImportFileName" data-i18n="imp_dropzone_title">Klik untuk pilih file Excel (.xlsx, .csv, .ods)</p>
                    <p class="text-[11px] text-slate-500 mt-0.5" data-i18n="imp_dropzone_desc">Maksimal 20 MB. Jika file Anda masih berformat .xls lama, silakan Save As ke .xlsx terlebih dahulu.</p>
                    <input type="file" id="smartImportFileInput" accept=".xlsx,.csv,.ods,.txt" class="hidden" onchange="handleSmartImportFileSelect(this)">
                </label>

                <div id="smartImportErrorBox" class="hidden p-3 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-700 font-medium"></div>

                <!-- Contoh Format Tabel Excel di Dalam Modal -->
                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="px-3.5 py-2 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wider" data-i18n="imp_example_title">Contoh Format Isi Excel</span>
                        <span class="text-[11px] text-slate-500" data-i18n="imp_example_note">Urutan kolom bebas (otomatis terdeteksi)</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-[11px]">
                            <thead>
                                <tr class="bg-slate-900 text-white">
                                    <th class="px-2.5 py-2 font-semibold whitespace-nowrap" data-i18n="imp_col_name">Nama Lengkap</th>
                                    <th class="px-2.5 py-2 font-semibold whitespace-nowrap" data-i18n="imp_col_phone">No. HP / WhatsApp</th>
                                    <th class="px-2.5 py-2 font-semibold whitespace-nowrap" data-i18n="imp_col_email">Email</th>
                                    <th class="px-2.5 py-2 font-semibold whitespace-nowrap" data-i18n="imp_col_company">Perusahaan</th>
                                    <th class="px-2.5 py-2 font-semibold whitespace-nowrap" data-i18n="imp_col_position">Jabatan</th>
                                    <th class="px-2.5 py-2 font-semibold whitespace-nowrap" data-i18n="imp_col_industry">Industri</th>
                                    <th class="px-2.5 py-2 font-semibold whitespace-nowrap" data-i18n="imp_col_subindustry">Sub-Industri</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                                <tr>
                                    <td class="px-2.5 py-1.5 whitespace-nowrap">Andi Wijaya</td>
                                    <td class="px-2.5 py-1.5 font-mono whitespace-nowrap">081234567891</td>
                                    <td class="px-2.5 py-1.5 whitespace-nowrap">andi@teknologi.id</td>
                                    <td class="px-2.5 py-1.5 whitespace-nowrap">PT Teknologi Maju</td>
                                    <td class="px-2.5 py-1.5 whitespace-nowrap">VP Engineering</td>
                                    <td class="px-2.5 py-1.5 whitespace-nowrap">Technology</td>
                                    <td class="px-2.5 py-1.5 whitespace-nowrap">Cloud Infrastructure</td>
                                </tr>
                                <tr class="bg-slate-50/50">
                                    <td class="px-2.5 py-1.5 whitespace-nowrap">Dewi Lestari</td>
                                    <td class="px-2.5 py-1.5 font-mono whitespace-nowrap">6281299887766</td>
                                    <td class="px-2.5 py-1.5 whitespace-nowrap">dewi@energi.co.id</td>
                                    <td class="px-2.5 py-1.5 whitespace-nowrap">Energi Nusantara Tbk</td>
                                    <td class="px-2.5 py-1.5 whitespace-nowrap">Director of Strategy</td>
                                    <td class="px-2.5 py-1.5 whitespace-nowrap">Energy</td>
                                    <td class="px-2.5 py-1.5 whitespace-nowrap">Renewable Energy</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Step 2: Preview & Column Mapping -->
            <div id="smartImportStepPreview" class="hidden space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 bg-emerald-50 border border-emerald-200 rounded-lg p-3">
                    <div class="text-xs text-emerald-900">
                        Ditemukan <strong id="smartImportTotalRows">0</strong> baris data. Periksa kecocokan kolom di bawah sebelum import:
                    </div>
                    <button type="button" onclick="resetSmartExcelImport()" class="text-xs font-semibold text-slate-700 underline hover:text-slate-900" data-i18n="imp_change_file">
                        Ganti File
                    </button>
                </div>

                <div class="border border-slate-200 rounded-lg overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr id="smartImportMappingRow" class="bg-slate-100 border-b border-slate-200"></tr>
                            <tr id="smartImportHeaderRow" class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold"></tr>
                        </thead>
                        <tbody id="smartImportPreviewBody" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/70 flex items-center justify-between gap-2">
            <span id="smartImportStatusText" class="text-xs text-slate-500"></span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="closeSmartExcelImport()" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 rounded-xl text-xs font-bold cursor-pointer transition-colors" data-i18n="btn_cancel">
                    Batal
                </button>
                <button type="button" id="smartImportCommitBtn" onclick="submitSmartExcelImport()" disabled class="px-4 py-2 bg-slate-900 hover:bg-slate-800 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed text-white rounded-xl text-xs font-bold cursor-pointer transition-colors" data-i18n="imp_btn_process">
                    Proses Import
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    window._smartImportState = {
        previewUrl: '',
        commitUrl: '',
        tempToken: '',
        extension: '',
        headers: [],
        mapping: {},
        targetFields: {}
    };

    window.openSmartExcelImport = function(config) {
        window._smartImportState.previewUrl = config.previewUrl;
        window._smartImportState.commitUrl = config.commitUrl;
        const lang = window.currentAdminLang || 'id';
        const dict = window.adminTranslations?.[lang] || {};
        document.getElementById('smartImportTitle').textContent = (lang === 'en' ? (dict.imp_title || 'Import Excel Data (.xlsx / .csv)') : (config.title || dict.imp_title || 'Import Data Excel'));
        document.getElementById('smartImportTemplateBtn').href = config.templateUrl || '#';
        resetSmartExcelImport();
        if (typeof applyAdminLanguage === 'function') applyAdminLanguage(lang);
        document.getElementById('smartExcelImportModal').classList.remove('hidden');
    };

    window.closeSmartExcelImport = function() {
        document.getElementById('smartExcelImportModal').classList.add('hidden');
    };

    window.resetSmartExcelImport = function() {
        window._smartImportState.tempToken = '';
        window._smartImportState.extension = '';
        const lang = window.currentAdminLang || 'id';
        const dict = window.adminTranslations?.[lang] || {};
        document.getElementById('smartImportFileInput').value = '';
        document.getElementById('smartImportFileName').textContent = dict.imp_dropzone_title || 'Klik untuk pilih file Excel (.xlsx, .csv, .ods)';
        document.getElementById('smartImportErrorBox').classList.add('hidden');
        document.getElementById('smartImportStepUpload').classList.remove('hidden');
        document.getElementById('smartImportStepPreview').classList.add('hidden');
        document.getElementById('smartImportCommitBtn').disabled = true;
        document.getElementById('smartImportStatusText').textContent = '';
    };

    window.handleSmartImportFileSelect = async function(input) {
        const file = input.files && input.files[0];
        if (!file) return;

        const errBox = document.getElementById('smartImportErrorBox');
        const statusEl = document.getElementById('smartImportStatusText');
        errBox.classList.add('hidden');
        document.getElementById('smartImportFileName').textContent = file.name;
        statusEl.textContent = 'Membaca file & mencocokkan kolom...';

        const formData = new FormData();
        formData.append('file', file);

        try {
            const res = await fetch(window._smartImportState.previewUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Gagal membaca file.');
            }

            window._smartImportState.tempToken = data.temp_token;
            window._smartImportState.extension = data.extension;
            window._smartImportState.headers = data.headers;
            window._smartImportState.mapping = data.mapping;
            window._smartImportState.targetFields = data.target_fields;

            renderSmartImportPreview(data);
            statusEl.textContent = 'Siap diimport.';
        } catch (err) {
            errBox.textContent = err.message;
            errBox.classList.remove('hidden');
            statusEl.textContent = '';
        }
    };

    function renderSmartImportPreview(data) {
        document.getElementById('smartImportTotalRows').textContent = data.total_rows;

        const mappingRow = document.getElementById('smartImportMappingRow');
        const headerRow = document.getElementById('smartImportHeaderRow');
        const tbody = document.getElementById('smartImportPreviewBody');

        mappingRow.innerHTML = '';
        headerRow.innerHTML = '';
        tbody.innerHTML = '';

        data.headers.forEach((header, idx) => {
            const thMap = document.createElement('th');
            thMap.className = 'p-2 min-w-[150px]';
            const select = document.createElement('select');
            select.className = 'w-full px-2 py-1.5 bg-white border border-slate-300 rounded text-xs font-semibold text-slate-800';
            select.dataset.colIndex = idx;
            select.onchange = function() {
                window._smartImportState.mapping[idx] = this.value;
            };

            Object.entries(data.target_fields).forEach(([val, label]) => {
                const opt = document.createElement('option');
                opt.value = val;
                opt.textContent = label;
                if (data.mapping[idx] === val) {
                    opt.selected = true;
                }
                select.appendChild(opt);
            });

            thMap.appendChild(select);
            mappingRow.appendChild(thMap);

            const thHead = document.createElement('th');
            thHead.className = 'px-3 py-2 whitespace-nowrap';
            thHead.textContent = header;
            headerRow.appendChild(thHead);
        });

        data.preview_rows.forEach(row => {
            const tr = document.createElement('tr');
            row.forEach(cell => {
                const td = document.createElement('td');
                td.className = 'px-3 py-2 text-slate-700 whitespace-nowrap max-w-[200px] truncate';
                td.textContent = cell || '-';
                tr.appendChild(td);
            });
            tbody.appendChild(tr);
        });

        document.getElementById('smartImportStepUpload').classList.add('hidden');
        document.getElementById('smartImportStepPreview').classList.remove('hidden');
        document.getElementById('smartImportCommitBtn').disabled = false;
    }

    window.submitSmartExcelImport = async function() {
        const btn = document.getElementById('smartImportCommitBtn');
        const statusEl = document.getElementById('smartImportStatusText');
        btn.disabled = true;
        btn.textContent = 'Mengimport...';
        statusEl.textContent = 'Menyimpan data ke database...';

        try {
            const res = await fetch(window._smartImportState.commitUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    temp_token: window._smartImportState.tempToken,
                    extension: window._smartImportState.extension,
                    mapping: window._smartImportState.mapping
                })
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Gagal mengimport data.');
            }

            closeSmartExcelImport();
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Import Selesai',
                    text: data.message,
                    confirmButtonColor: '#0f172a'
                }).then(() => window.location.reload());
            } else {
                alert(data.message);
                window.location.reload();
            }
        } catch (err) {
            statusEl.textContent = err.message;
            btn.disabled = false;
            btn.textContent = 'Proses Import';
        }
    };
</script>
