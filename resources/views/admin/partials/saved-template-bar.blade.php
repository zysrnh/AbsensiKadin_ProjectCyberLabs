<!-- Reusable Saved Message Template Bar (Client-Friendly) -->
<div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2" id="savedTemplateBar_{{ $type }}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">Template Pesan Tersimpan</span>
        <div class="flex items-center gap-1.5">
            <button type="button" onclick="clearSavedTemplateEditor('{{ $textareaId }}', '{{ $onUpdateCallback }}')" class="px-2.5 py-1 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg text-[11px] font-semibold text-slate-700 cursor-pointer transition-all active:scale-95">
                Tulis Kosong
            </button>
            <button type="button" onclick="saveCurrentAsCustomTemplate('{{ $type }}', '{{ $textareaId }}')" class="px-2.5 py-1 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-[11px] font-bold cursor-pointer transition-all active:scale-95">
                + Simpan Template
            </button>
        </div>
    </div>
    <div class="flex items-center gap-2">
        <select id="savedTemplateSelect_{{ $type }}" onchange="applySavedTemplate('{{ $type }}', '{{ $textareaId }}', '{{ $onUpdateCallback }}')" class="flex-1 px-3 py-2 bg-white border border-slate-200 rounded-lg text-xs font-semibold text-slate-900 focus:outline-none focus:border-blue-600 cursor-pointer">
            <option value="">— Pilih Template Pesan —</option>
            @foreach($savedTemplates ?? [] as $tpl)
                <option value="{{ $tpl['id'] }}" data-preset="{{ !empty($tpl['is_preset']) ? '1' : '0' }}">{{ $tpl['name'] }}</option>
            @endforeach
        </select>
        <button type="button" id="btnDeleteSavedTpl_{{ $type }}" onclick="deleteSelectedCustomTemplate('{{ $type }}')" class="hidden px-2.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-lg text-xs font-bold cursor-pointer transition-all active:scale-95" title="Hapus template ini">
            Hapus
        </button>
    </div>
</div>

<script>
    window._savedTemplatesStore = window._savedTemplatesStore || {};
    window._savedTemplatesStore['{{ $type }}'] = @json($savedTemplates ?? []);

    window.applySavedTemplate = function(type, textareaId, callbackName) {
        const select = document.getElementById('savedTemplateSelect_' + type);
        const delBtn = document.getElementById('btnDeleteSavedTpl_' + type);
        const ta = document.getElementById(textareaId);
        if (!select || !ta) return;

        const chosenId = select.value;
        const list = window._savedTemplatesStore[type] || [];
        const found = list.find(t => t.id === chosenId);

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
    };

    window.clearSavedTemplateEditor = function(textareaId, callbackName) {
        const ta = document.getElementById(textareaId);
        if (!ta) return;
        ta.value = "Dear *{nama}*,\n\n";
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

                const select = document.getElementById('savedTemplateSelect_' + type);
                const opt = document.createElement('option');
                opt.value = data.template.id;
                opt.textContent = data.template.name;
                opt.selected = true;
                select.appendChild(opt);
                document.getElementById('btnDeleteSavedTpl_' + type)?.classList.remove('hidden');

                Swal.fire({ icon: 'success', title: 'Tersimpan!', text: data.message, timer: 1500, showConfirmButton: false });
            })
            .catch(err => Swal.fire({ icon: 'error', title: 'Gagal', text: err.message }));
        });
    };

    window.deleteSelectedCustomTemplate = function(type) {
        const select = document.getElementById('savedTemplateSelect_' + type);
        const id = select?.value;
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
                const opt = select.querySelector(`option[value="${id}"]`);
                if (opt) opt.remove();
                select.value = '';
                document.getElementById('btnDeleteSavedTpl_' + type)?.classList.add('hidden');
                Swal.fire({ icon: 'success', title: 'Terhapus', timer: 1200, showConfirmButton: false });
            })
            .catch(err => Swal.fire({ icon: 'error', title: 'Gagal', text: err.message }));
        });
    };
</script>
