<!-- Reusable Saved Message Template Bar (Custom Dropdown + Micro Animation) -->
<div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2" id="savedTemplateBar_{{ $type }}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wider" data-i18n="tpl_saved_title">Template Pesan Tersimpan</span>
        <div class="flex items-center gap-1.5">
            <button type="button" onclick="clearSavedTemplateEditor('{{ $textareaId }}', '{{ $onUpdateCallback }}')" class="px-2.5 py-1 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg text-[11px] font-semibold text-slate-700 cursor-pointer transition-all active:scale-95" data-i18n="tpl_btn_clear">
                Tulis Kosong
            </button>
            <button type="button" onclick="saveCurrentAsCustomTemplate('{{ $type }}', '{{ $textareaId }}')" class="px-2.5 py-1 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-[11px] font-bold cursor-pointer transition-all active:scale-95" data-i18n="tpl_btn_save">
                + Simpan Template
            </button>
        </div>
    </div>

    <div class="flex items-center gap-2">
        <div class="relative flex-1" id="savedTplDropdownWrap_{{ $type }}">
            <input type="hidden" id="savedTemplateSelect_{{ $type }}" value="">
            <button type="button" onclick="toggleSavedTplMenu(event, '{{ $type }}')" class="w-full px-3 py-2 bg-white hover:bg-slate-50/80 border border-slate-200 hover:border-slate-300 rounded-lg text-xs font-semibold text-slate-800 flex items-center justify-between gap-2 transition-all duration-150 active:scale-[0.99] cursor-pointer text-left">
                <span id="savedTemplateLabel_{{ $type }}" class="truncate" data-i18n="tpl_select_placeholder">— Pilih Template Pesan —</span>
                <svg id="savedTemplateChevron_{{ $type }}" class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200 ease-out" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div id="savedTemplateMenu_{{ $type }}" class="opacity-0 -translate-y-1.5 scale-95 pointer-events-none transition-all duration-200 ease-out origin-top absolute left-0 right-0 top-full mt-1.5 bg-white border border-slate-200 rounded-xl shadow-xl z-50 p-1.5 space-y-0.5 max-h-60 overflow-y-auto">
                @foreach($savedTemplates ?? [] as $tpl)
                    <button type="button"
                        data-tpl-id="{{ $tpl['id'] }}"
                        onclick="selectSavedTemplateOption('{{ $type }}', '{{ $tpl['id'] }}', '{{ $textareaId }}', '{{ $onUpdateCallback }}')"
                        class="w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-slate-700 hover:bg-slate-100 hover:translate-x-0.5 transition-all duration-150 flex items-center justify-between gap-2 cursor-pointer">
                        <span class="truncate">{{ $tpl['name'] }}</span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ !empty($tpl['is_preset']) ? 'bg-slate-100 text-slate-500' : 'bg-blue-50 text-blue-700' }}">
                            {{ !empty($tpl['is_preset']) ? 'Default' : 'Custom' }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        <button type="button" id="btnDeleteSavedTpl_{{ $type }}" onclick="deleteSelectedCustomTemplate('{{ $type }}')" class="hidden px-2.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-lg text-xs font-bold cursor-pointer transition-all active:scale-95 shrink-0" title="Hapus template ini" data-i18n="tpl_btn_delete">
            Hapus
        </button>
    </div>
</div>

<script>
    window._savedTemplatesStore = window._savedTemplatesStore || {};
    window._savedTemplatesStore['{{ $type }}'] = @json($savedTemplates ?? []);
    window._savedTemplatesCallbacks = window._savedTemplatesCallbacks || {};
    window._savedTemplatesCallbacks['{{ $type }}'] = { textareaId: '{{ $textareaId }}', callbackName: '{{ $onUpdateCallback }}' };

    window.setSavedTplMenuOpen = function(type, open) {
        const menu = document.getElementById('savedTemplateMenu_' + type);
        const chevron = document.getElementById('savedTemplateChevron_' + type);
        if (!menu) return;
        if (open) {
            menu.classList.remove('opacity-0', '-translate-y-1.5', 'scale-95', 'pointer-events-none');
            menu.classList.add('opacity-100', 'translate-y-0', 'scale-100', 'pointer-events-auto');
            if (chevron) chevron.classList.add('rotate-180');
        } else {
            menu.classList.add('opacity-0', '-translate-y-1.5', 'scale-95', 'pointer-events-none');
            menu.classList.remove('opacity-100', 'translate-y-0', 'scale-100', 'pointer-events-auto');
            if (chevron) chevron.classList.remove('rotate-180');
        }
    };

    window.toggleSavedTplMenu = function(e, type) {
        e.stopPropagation();
        const menu = document.getElementById('savedTemplateMenu_' + type);
        const isClosed = menu.classList.contains('pointer-events-none');
        window.setSavedTplMenuOpen(type, isClosed);
    };

    window.selectSavedTemplateOption = function(type, chosenId, textareaId, callbackName) {
        const hiddenInput = document.getElementById('savedTemplateSelect_' + type);
        const labelEl = document.getElementById('savedTemplateLabel_' + type);
        const delBtn = document.getElementById('btnDeleteSavedTpl_' + type);
        const ta = document.getElementById(textareaId);
        if (!ta) return;

        const list = window._savedTemplatesStore[type] || [];
        const found = list.find(t => t.id === chosenId);

        if (hiddenInput) hiddenInput.value = chosenId;
        if (labelEl && found) labelEl.textContent = found.name;

        if (delBtn) {
            if (found && !found.is_preset) {
                delBtn.classList.remove('hidden');
            } else {
                delBtn.classList.add('hidden');
            }
        }

        if (found) {
            ta.value = found.content;
            if (typeof window[callbackName] === 'function') {
                window[callbackName](ta.value);
            }
        }
        window.setSavedTplMenuOpen(type, false);
    };

    document.addEventListener('click', function(e) {
        const wrap = document.getElementById('savedTplDropdownWrap_{{ $type }}');
        if (wrap && !wrap.contains(e.target)) {
            window.setSavedTplMenuOpen('{{ $type }}', false);
        }
    });

    window.clearSavedTemplateEditor = function(textareaId, callbackName) {
        const ta = document.getElementById(textareaId);
        if (!ta) return;
        ta.value = "";
        ta.focus();
        if (typeof window[callbackName] === 'function') {
            window[callbackName](ta.value);
        }
    };

    window.saveCurrentAsCustomTemplate = function(type, textareaId) {
        const ta = document.getElementById(textareaId);
        const content = (ta?.value || '').trim();
        if (!content) {
            Swal.fire({ icon: 'warning', title: 'Pesan Kosong', text: 'Tulis isi pesan terlebih dahulu sebelum menyimpan template.' });
            return;
        }

        Swal.fire({
            title: 'Simpan Template Pesan',
            input: 'text',
            inputLabel: 'Nama Template',
            inputPlaceholder: 'Contoh: Executive Invite EN / Reminder H-1',
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#0f172a',
            inputValidator: (val) => !val || !val.trim() ? 'Nama template wajib diisi!' : null
        }).then(result => {
            if (!result.isConfirmed) return;

            fetch("{{ route('admin.wa.saved-templates.save') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ type, name: result.value.trim(), content })
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) throw new Error(data.message || 'Gagal menyimpan.');
                window._savedTemplatesStore[type].push(data.template);

                const menu = document.getElementById('savedTemplateMenu_' + type);
                const cfg = window._savedTemplatesCallbacks[type] || {};
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.dataset.tplId = data.template.id;
                btn.className = 'w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-slate-700 hover:bg-slate-100 hover:translate-x-0.5 transition-all duration-150 flex items-center justify-between gap-2 cursor-pointer';
                btn.onclick = () => window.selectSavedTemplateOption(type, data.template.id, cfg.textareaId, cfg.callbackName);
                btn.innerHTML = `<span class="truncate"></span><span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 bg-blue-50 text-blue-700">Custom</span>`;
                btn.querySelector('span').textContent = data.template.name;
                menu.appendChild(btn);

                document.getElementById('savedTemplateSelect_' + type).value = data.template.id;
                document.getElementById('savedTemplateLabel_' + type).textContent = data.template.name;
                document.getElementById('btnDeleteSavedTpl_' + type)?.classList.remove('hidden');

                Swal.fire({ icon: 'success', title: 'Tersimpan!', text: data.message, timer: 1500, showConfirmButton: false });
            })
            .catch(err => Swal.fire({ icon: 'error', title: 'Gagal', text: err.message }));
        });
    };

    window.deleteSelectedCustomTemplate = function(type) {
        const hiddenInput = document.getElementById('savedTemplateSelect_' + type);
        const id = hiddenInput?.value;
        if (!id) return;

        Swal.fire({
            title: 'Hapus Template Ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc2626'
        }).then(result => {
            if (!result.isConfirmed) return;

            fetch("{{ route('admin.wa.saved-templates.delete') }}", {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ type, id })
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) throw new Error(data.message || 'Gagal menghapus.');
                window._savedTemplatesStore[type] = (window._savedTemplatesStore[type] || []).filter(t => t.id !== id);
                document.querySelector(`#savedTemplateMenu_${type} button[data-tpl-id="${id}"]`)?.remove();
                hiddenInput.value = '';
                document.getElementById('savedTemplateLabel_' + type).textContent = '— Pilih Template Pesan —';
                document.getElementById('btnDeleteSavedTpl_' + type)?.classList.add('hidden');
                Swal.fire({ icon: 'success', title: 'Terhapus', timer: 1200, showConfirmButton: false });
            })
            .catch(err => Swal.fire({ icon: 'error', title: 'Gagal', text: err.message }));
        });
    };
</script>
