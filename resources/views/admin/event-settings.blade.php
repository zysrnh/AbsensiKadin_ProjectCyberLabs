@extends('layouts.admin')

@section('title', 'Pengaturan Acara - Wonderful 2026')
@section('page_title', 'Pengaturan Acara')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endpush

@section('content')
<div class="space-y-5 w-full">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="ev_title">Pengaturan Informasi Acara</h1>
            <p class="text-xs text-slate-500 mt-0.5" data-i18n="ev_subtitle">Kustomisasi informasi kegiatan yang tampil di halaman depan pendaftaran (Flyer, Waktu, Lokasi, Dresscode, dan Peta).</p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <button type="button" id="btnToggleCreateEvent" onclick="toggleCreateEventPanel()" class="btn-3d-blue px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl border border-blue-600 transition-all duration-200 active:scale-95 flex items-center gap-1.5 cursor-pointer shadow-2xs">
                <svg id="iconToggleCreateEvent" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span data-i18n="ev_btn_add">Tambah Event Baru</span>
            </button>
            <a href="{{ route('events.show', $settings['event_slug']) }}" target="_blank" class="btn-3d-white px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs rounded-xl border border-slate-200 transition-all duration-200 active:scale-95 flex items-center gap-1.5 shadow-2xs">
                <span data-i18n="ev_btn_view_public">Lihat Halaman Depan</span>
                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
            </a>
        </div>
    </div>

    <!-- Inline Collapsible Panel: Tambah Event Baru (Tanpa Pop-up) -->
    <div id="panelCreateEvent" class="overflow-hidden transition-all duration-300 ease-out max-h-0 opacity-0 -translate-y-2 pointer-events-none">
        <div class="card-3d p-6 border-blue-200/80 bg-white space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider" data-i18n="ev_create_title">Buat Event Baru</h2>
                    <p class="text-[11px] text-slate-400 mt-0.5" data-i18n="ev_create_subtitle">Link undangan &amp; form pendaftaran unik akan dibuat otomatis.</p>
                </div>
                <button type="button" onclick="toggleCreateEventPanel(false)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold transition-all active:scale-95 cursor-pointer" data-i18n="btn_close">
                    Tutup
                </button>
            </div>

            <form action="{{ route('admin.event-settings.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-6">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Judul / Nama Event *</label>
                        <input type="text" name="title" required placeholder="Contoh: Kadin Business Summit 2026" class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Tanggal Acara *</label>
                        <input type="text" name="date" id="createEventDate" required readonly placeholder="Pilih tanggal..." class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all cursor-pointer">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Waktu Acara *</label>
                        <input type="hidden" name="time" id="createEventTimeCombined" value="09.00 - 16.00 WIB">
                        <div class="grid grid-cols-2 gap-1.5">
                            <input type="text" id="createTimeStart" readonly value="09.00" placeholder="Mulai" class="input-3d w-full px-2.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-center font-semibold text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white cursor-pointer">
                            <input type="text" id="createTimeEnd" readonly value="16.00" placeholder="Selesai" class="input-3d w-full px-2.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-center font-semibold text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white cursor-pointer">
                        </div>
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Nama Venue *</label>
                        <input type="text" name="venue_name" required placeholder="Contoh: Menara Kadin Jakarta" class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all">
                    </div>
                    <div class="md:col-span-5">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Lengkap Venue *</label>
                        <input type="text" name="venue_address" required placeholder="Jl. H.R. Rasuna Said, Jakarta Selatan" class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Kuota (Opsional)</label>
                        <input type="number" min="1" name="registration_quota" placeholder="Tanpa batas" class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all">
                    </div>
                </div>
                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" onclick="toggleCreateEventPanel(false)" class="px-4 py-2 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 transition-all active:scale-95 cursor-pointer" data-i18n="btn_cancel">Batal</button>
                    <button type="submit" class="btn-3d-blue px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold border border-blue-600 transition-all active:scale-95 cursor-pointer" data-i18n="ev_btn_save_create">Simpan &amp; Buat Event</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Daftar Event (Multi-Event Selector & Link Unik) -->
    <div class="card-3d p-5 space-y-3">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
            <div>
                <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider"><span data-i18n="ev_list_title">Daftar Event</span> ({{ $events->count() }})</h2>
                <p class="text-[11px] text-slate-400" data-i18n="ev_list_subtitle">Setiap event memiliki link undangan, form pendaftaran, dan data peserta yang terpisah.</p>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($events as $ev)
                @php $isSelected = $activeEvent && $activeEvent->id === $ev->id; @endphp
                <div class="p-3.5 rounded-xl border {{ $isSelected ? 'border-blue-500 bg-blue-50/50' : 'border-slate-200 bg-white' }} flex flex-col justify-between gap-2.5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-bold text-slate-900 truncate">{{ $ev->title }}</span>
                                @if($isSelected)
                                    <span class="px-1.5 py-0.5 text-[10px] font-bold bg-blue-600 text-white rounded">Dipilih</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $ev->date ?: '-' }} &bull; {{ $ev->participants_count }} Peserta &bull; {{ $ev->invitation_guests_count }} Calon Tamu</p>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $ev->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $ev->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-[11px]">
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="copyTextValue('{{ route('events.show', $ev->slug) }}', 'Link Undangan')" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded transition-all duration-150 active:scale-95 cursor-pointer">
                                Salin Link Undangan
                            </button>
                            <button type="button" onclick="copyTextValue('{{ route('events.register', $ev->slug) }}', 'Link Form')" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded transition-all duration-150 active:scale-95 cursor-pointer">
                                Salin Link Form
                            </button>
                        </div>
                        <a href="{{ route('admin.event-settings', ['event_id' => $ev->id]) }}" class="px-2.5 py-1 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded transition-all duration-150 active:scale-95">
                            {{ $isSelected ? 'Sedang Diedit' : 'Pilih & Edit' }}
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Alert Notifikasi -->
    @if(session('success'))
        <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs flex items-center gap-2 font-medium">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs">
            <p class="font-bold mb-1">Terjadi kesalahan pengisian formulir:</p>
            <ul class="list-disc list-inside space-y-0.5 ml-2 text-rose-700 font-medium">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form Setting Acara -->
    <form action="{{ route('admin.event-settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        <input type="hidden" name="event_id" value="{{ $settings['event_id'] }}">

        <!-- Card 1: Visual & Identitas Acara -->
        <div class="card-3d p-6 space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">1. Flyer & Identitas Acara</h2>
                <p class="text-[11px] text-slate-400 mt-0.5">Unggah poster visual kegiatan dan tentukan judul resmi acara.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                <!-- Preview Flyer -->
                <div class="md:col-span-4">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">
                        Flyer / Poster Acara
                    </label>
                    <div class="border border-slate-200 rounded-xl p-3.5 bg-slate-50 text-center space-y-2.5">
                        <input type="hidden" name="remove_flyer" id="removeFlyerInput" value="0">

                        <!-- Gambar Preview / Placeholder -->
                        <div id="flyerPreviewContainer" class="relative overflow-hidden rounded-xl border border-slate-200 bg-slate-100 min-h-[180px] max-h-[260px] flex items-center justify-center p-2">
                            <img 
                                id="flyerPreviewImage" 
                                src="{{ !empty($settings['event_flyer']) ? asset($settings['event_flyer']) : '' }}" 
                                alt="Flyer Acara" 
                                class="{{ empty($settings['event_flyer']) ? 'hidden' : '' }} w-full h-auto max-h-[240px] object-contain rounded-lg shadow-2xs"
                            >
                            
                            <div id="flyerPlaceholder" class="{{ !empty($settings['event_flyer']) ? 'hidden' : '' }} w-full py-10 flex flex-col items-center justify-center text-slate-400">
                                <svg class="w-10 h-10 text-slate-300 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="text-xs font-semibold text-slate-500">Belum ada flyer</span>
                                <span class="text-[10px] text-slate-400 mt-0.5">Pilih file gambar untuk pratinjau</span>
                            </div>
                        </div>

                        <!-- Info File Terpilih & Tombol Batal/Hapus -->
                        <div id="flyerActionRow" class="flex items-center justify-between text-[11px] px-1 {{ empty($settings['event_flyer']) ? 'hidden' : '' }}">
                            <span id="flyerFileName" class="text-slate-600 font-mono truncate max-w-[160px] text-left">
                                {{ !empty($settings['event_flyer']) ? basename($settings['event_flyer']) : '' }}
                            </span>
                            <button 
                                type="button" 
                                id="btnRemoveFlyer" 
                                onclick="removeCurrentFlyer()" 
                                class="text-rose-600 hover:text-rose-700 font-bold hover:underline cursor-pointer"
                            >
                                Hapus Flyer
                            </button>
                        </div>

                        <!-- Input File -->
                        <div>
                            <input 
                                type="file" 
                                name="flyer_file" 
                                id="flyerFileInput" 
                                accept="image/jpeg,image/png,image/webp,image/jpg,image/avif" 
                                onchange="handleFlyerSelect(this)"
                                class="text-xs text-slate-600 w-full file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800 cursor-pointer"
                            >
                        </div>
                        <span class="text-[10px] text-slate-400 block">Format: JPG, PNG, WEBP, AVIF (Maksimal 10MB)</span>

                        <!-- Opsi Penyesuaian Tampilan Flyer di Halaman Regis -->
                        <div class="pt-2.5 text-left border-t border-slate-200 space-y-1.5">
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">
                                Proporsi Tampilan di Halaman Regis
                            </label>
                            <div class="space-y-1.5">
                                <label class="flex items-start gap-2 p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer transition-colors">
                                    <input 
                                        type="radio" 
                                        name="event_flyer_fit" 
                                        value="contain" 
                                        {{ ($settings['event_flyer_fit'] ?? 'contain') === 'contain' ? 'checked' : '' }}
                                        class="mt-0.5 text-blue-600 focus:ring-blue-500"
                                    >
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-800 block text-[11px]">Tampil Utuh (Bebas Terpotong)</span>
                                        <span class="text-[10px] text-slate-400 block leading-tight">Flyer muncul penuh dari ujung atas hingga bawah tanpa ada gambar/teks terpotong.</span>
                                    </div>
                                </label>
                                <label class="flex items-start gap-2 p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer transition-colors">
                                    <input 
                                        type="radio" 
                                        name="event_flyer_fit" 
                                        value="cover" 
                                        {{ ($settings['event_flyer_fit'] ?? '') === 'cover' ? 'checked' : '' }}
                                        class="mt-0.5 text-blue-600 focus:ring-blue-500"
                                    >
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-800 block text-[11px]">Isi Penuh Wadah (Potong Sisi)</span>
                                        <span class="text-[10px] text-slate-400 block leading-tight">Mengisi seluruh wadah kartu, tepi flyer dapat terpotong jika rasio gambar berbeda.</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Input Detail Judul & Penyelenggara -->
                <div class="md:col-span-8 space-y-4">
                    <div>
                        <label for="event_title" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                            Judul / Nama Acara <span class="text-rose-500">*</span>
                        </label>
                        <input 
                            type="text" 
                            name="event_title" 
                            id="event_title" 
                            value="{{ old('event_title', $settings['event_title']) }}" 
                            required 
                            class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all"
                        >
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
                        <div class="sm:col-span-5">
                            <label for="event_slug" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Slug URL Unik
                            </label>
                            <input 
                                type="text" 
                                name="event_slug" 
                                id="event_slug" 
                                value="{{ old('event_slug', $settings['event_slug']) }}" 
                                class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white"
                            >
                        </div>
                        <div class="sm:col-span-4">
                            <label for="registration_quota" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Kuota (Opsional)
                            </label>
                            <input 
                                type="number" 
                                min="1"
                                name="registration_quota" 
                                id="registration_quota" 
                                value="{{ old('registration_quota', $settings['registration_quota']) }}" 
                                placeholder="Tanpa batas"
                                class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white"
                            >
                        </div>
                        <div class="sm:col-span-3 flex items-center h-[38px]">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" {{ ($settings['is_active'] ?? true) ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 w-4 h-4">
                                <span class="text-xs font-bold text-slate-800">Event Aktif</span>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="event_organizer" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Penyelenggara (Diselenggarakan Oleh)
                            </label>
                            <input 
                                type="text" 
                                name="event_organizer" 
                                id="event_organizer" 
                                value="{{ old('event_organizer', $settings['event_organizer']) }}" 
                                placeholder="Contoh: Wonderful & Executive Board"
                                class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all"
                            >
                            <span class="text-[10px] text-slate-400 mt-1 block">Tampil pada bagian "Diselenggarakan Oleh" di halaman depan pendaftaran.</span>
                        </div>

                        <div>
                            <label for="event_dresscode" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Dresscode Acara <span class="text-rose-500">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="event_dresscode" 
                                id="event_dresscode" 
                                value="{{ old('event_dresscode', $settings['event_dresscode']) }}" 
                                required 
                                placeholder="Contoh: Batik Formal / Pakaian Bisnis" 
                                class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all"
                            >
                        </div>
                    </div>

                    <!-- Event Deck (PDF / PPTX) untuk Lampiran Email Approval -->
                    <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <label for="event_deck_file" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                    Event Deck (PDF / PPTX)
                                </label>
                                <p class="text-[11px] text-slate-400">Otomatis dilampirkan saat peserta disetujui (Approved).</p>
                            </div>
                            @if(!empty($settings['event_deck_path']))
                                <div class="flex items-center gap-2">
                                    <a href="{{ asset($settings['event_deck_path']) }}" target="_blank" class="px-2.5 py-1 bg-white border border-slate-200 rounded-lg text-[11px] font-bold text-blue-600 hover:bg-blue-50">
                                        Lihat Deck
                                    </a>
                                    <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 font-semibold cursor-pointer">
                                        <input type="checkbox" name="remove_event_deck" value="1" class="rounded border-slate-300 text-rose-600">
                                        Hapus
                                    </label>
                                </div>
                            @endif
                        </div>
                        <input type="file" name="event_deck_file" id="event_deck_file" accept=".pdf,.ppt,.pptx" class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-slate-200 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100 cursor-pointer">
                    </div>

                    <div>
                        <label for="event_description" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                            Deskripsi / Tentang Acara
                        </label>
                        <textarea 
                            name="event_description" 
                            id="event_description" 
                            rows="3" 
                            class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all leading-relaxed" 
                            placeholder="Jelaskan gambaran umum kegiatan..."
                        >{{ old('event_description', $settings['event_description']) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Jadwal, Tempat, & Peta -->
        <div class="card-3d p-6 space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">2. Jadwal, Lokasi & Peta Lokasi</h2>
                <p class="text-[11px] text-slate-400 mt-0.5">Atur waktu pelaksanaan, nama gedung, serta integrasi peta Google Maps.</p>
            </div>

            <!-- Jadwal Waktu -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="event_date" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Tanggal Acara <span class="text-rose-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="event_date" 
                        id="event_date" 
                        value="{{ old('event_date', $settings['event_date']) }}" 
                        required 
                        readonly
                        placeholder="Pilih tanggal acara..." 
                        class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all cursor-pointer"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Jam / Waktu Pelaksanaan <span class="text-rose-500">*</span>
                    </label>
                    <input type="hidden" name="event_time" id="event_time" value="{{ old('event_time', $settings['event_time']) }}">
                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="relative">
                            <input type="text" id="editTimeStart" readonly placeholder="Jam Mulai" class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white cursor-pointer">
                            <span class="absolute right-3 top-2.5 text-[10px] font-bold text-slate-400 pointer-events-none">Mulai</span>
                        </div>
                        <div class="relative">
                            <input type="text" id="editTimeEnd" readonly placeholder="Jam Selesai" class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white cursor-pointer">
                            <span class="absolute right-3 top-2.5 text-[10px] font-bold text-slate-400 pointer-events-none">Selesai</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lokasi Gedung -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="event_venue_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Nama Gedung / Ballroom <span class="text-rose-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="event_venue_name" 
                        id="event_venue_name" 
                        value="{{ old('event_venue_name', $settings['event_venue_name']) }}" 
                        required 
                        placeholder="Contoh: SCBD Area" 
                        class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all"
                    >
                </div>

                <div>
                    <label for="event_maps_url" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Tautan Google Maps Langsung (Link URL)
                    </label>
                    <input 
                        type="url" 
                        name="event_maps_url" 
                        id="event_maps_url" 
                        value="{{ old('event_maps_url', $settings['event_maps_url']) }}" 
                        placeholder="https://maps.google.com/?q=..." 
                        class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all"
                    >
                </div>
            </div>

            <div>
                <label for="event_venue_address" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                    Alamat Lengkap Venue <span class="text-rose-500">*</span>
                </label>
                <textarea 
                    name="event_venue_address" 
                    id="event_venue_address" 
                    rows="2" 
                    required 
                    class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all leading-relaxed" 
                    placeholder="Contoh: SCBD Area, Jakarta Selatan"
                >{{ old('event_venue_address', $settings['event_venue_address']) }}</textarea>
            </div>

            <!-- Embed Iframe Google Maps -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="event_maps_iframe" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        Kode Embed Iframe Google Maps (Opsional)
                    </label>
                    <span class="text-[10px] text-slate-400">Salin dari Google Maps > Share > Embed a map</span>
                </div>
                <textarea 
                    name="event_maps_iframe" 
                    id="event_maps_iframe" 
                    rows="3" 
                    class="input-3d w-full px-3.5 py-2.5 bg-slate-50 font-mono text-xs text-slate-800 border border-slate-200 rounded-xl focus:outline-none focus:border-blue-600 focus:bg-white transition-all" 
                    placeholder="Contoh: <iframe src=&quot;https://www.google.com/maps/embed?...&quot; ...></iframe>"
                >{{ old('event_maps_iframe', $settings['event_maps_iframe']) }}</textarea>
                <p class="text-[11px] text-slate-500 mt-1">Jika diisi, peta Google Maps interaktif akan langsung tayang di landing page acara.</p>
            </div>
        </div>

        <!-- Card 3: Tampilan Layar Sambutan TV (Display Mode) -->
        <div class="card-3d p-6 space-y-5">
            <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">3. Tampilan Layar Sambutan TV (Display Mode)</h2>
                    <p class="text-[11px] text-slate-400 mt-0.5">Kustomisasi teks sambutan standby pada layar besar stage / foyer sebelum tamu melakukan tap tiket QR.</p>
                </div>
                <a href="{{ route('admin.display') }}" target="_blank" class="text-[11px] font-bold text-blue-600 hover:underline flex items-center gap-1">
                    <span>Buka Layar Display</span>
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="display_welcome_text" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Teks Pembuka Sambutan (Baris 1)
                    </label>
                    <input 
                        type="text" 
                        name="display_welcome_text" 
                        id="display_welcome_text" 
                        value="{{ old('display_welcome_text', $settings['display_welcome_text'] ?? 'Selamat Datang di') }}" 
                        placeholder="Contoh: Selamat Datang di" 
                        class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all"
                    >
                </div>

                <div>
                    <label for="display_event_title" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Judul Utama di Layar TV (Baris 2)
                    </label>
                    <input 
                        type="text" 
                        name="display_event_title" 
                        id="display_event_title" 
                        value="{{ old('display_event_title', $settings['display_event_title'] ?? 'Wonderful 2026') }}" 
                        placeholder="Contoh: Wonderful 2026" 
                        class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all"
                    >
                </div>
            </div>

            <div>
                <label for="display_instruction_text" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                    Teks Petunjuk / Keterangan di Layar
                </label>
                <textarea 
                    name="display_instruction_text" 
                    id="display_instruction_text" 
                    rows="2" 
                    class="input-3d w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-none focus:border-blue-600 focus:bg-white transition-all leading-relaxed" 
                    placeholder="Contoh: Silakan arahkan tiket QR Anda pada meja registrasi. Layar ini akan otomatis menampilkan verifikasi kehadiran secara real-time."
                >{{ old('display_instruction_text', $settings['display_instruction_text'] ?? 'Silakan arahkan tiket QR Anda pada meja registrasi. Layar ini akan otomatis menampilkan verifikasi kehadiran secara real-time.') }}</textarea>
            </div>
        </div>

        <!-- Tombol Aksi Simpan Solid Charcoal -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <button 
                type="submit" 
                class="btn-3d-dark px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl border border-slate-900 transition-all cursor-pointer flex items-center gap-2 shadow-2xs"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>Simpan Perubahan Acara</span>
            </button>
        </div>
    </form>

</div>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof flatpickr === 'undefined') return;

        // Date Picker (Panel Buat Event Baru & Form Edit Event)
        flatpickr('#createEventDate', {
            locale: 'id',
            dateFormat: 'l, j F Y',
            defaultDate: new Date()
        });

        flatpickr('#event_date', {
            locale: 'id',
            dateFormat: 'l, j F Y',
            allowInput: true
        });

        // Helper sinkronisasi jam mulai - jam selesai -> "09.00 - 16.00 WIB"
        function bindTimeRange(startId, endId, targetId) {
            const startEl = document.getElementById(startId);
            const endEl = document.getElementById(endId);
            const targetEl = document.getElementById(targetId);
            if (!startEl || !endEl || !targetEl) return;

            const existing = (targetEl.value || '').match(/(\d{1,2}[:.]\d{2})\s*[-–]\s*(\d{1,2}[:.]\d{2})/);
            const initStart = existing ? existing[1].replace(':', '.') : (startEl.value || '09.00');
            const initEnd = existing ? existing[2].replace(':', '.') : (endEl.value || '16.00');
            startEl.value = initStart;
            endEl.value = initEnd;

            const sync = () => {
                targetEl.value = `${startEl.value} - ${endEl.value} WIB`;
            };

            const timeConfig = {
                enableTime: true,
                noCalendar: true,
                dateFormat: 'H.i',
                time_24hr: true,
                minuteIncrement: 15,
                onChange: sync
            };

            flatpickr(startEl, { ...timeConfig, defaultDate: initStart });
            flatpickr(endEl, { ...timeConfig, defaultDate: initEnd });
            sync();
        }

        bindTimeRange('createTimeStart', 'createTimeEnd', 'createEventTimeCombined');
        bindTimeRange('editTimeStart', 'editTimeEnd', 'event_time');
    });

    window.toggleCreateEventPanel = function(forceOpen = null) {
        const panel = document.getElementById('panelCreateEvent');
        const icon = document.getElementById('iconToggleCreateEvent');
        if (!panel) return;

        const isClosed = panel.classList.contains('max-h-0');
        const shouldOpen = forceOpen !== null ? forceOpen : isClosed;

        if (shouldOpen) {
            panel.classList.remove('max-h-0', 'opacity-0', '-translate-y-2', 'pointer-events-none');
            panel.classList.add('max-h-[700px]', 'opacity-100', 'translate-y-0', 'pointer-events-auto');
            if (icon) icon.classList.add('rotate-45');
        } else {
            panel.classList.add('max-h-0', 'opacity-0', '-translate-y-2', 'pointer-events-none');
            panel.classList.remove('max-h-[700px]', 'opacity-100', 'translate-y-0', 'pointer-events-auto');
            if (icon) icon.classList.remove('rotate-45');
        }
    };

    window.copyTextValue = function(text, label) {
        navigator.clipboard.writeText(text).then(() => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'success', title: label + ' Disalin', text: text, timer: 1600, showConfirmButton: false });
            } else {
                alert(label + ' disalin: ' + text);
            }
        });
    };
</script>
@endsection

@push('scripts')
<script>
    function handleFlyerSelect(input) {
        const file = input.files && input.files[0];
        const previewImg = document.getElementById('flyerPreviewImage');
        const placeholder = document.getElementById('flyerPlaceholder');
        const actionRow = document.getElementById('flyerActionRow');
        const fileNameEl = document.getElementById('flyerFileName');
        const removeInput = document.getElementById('removeFlyerInput');

        if (!file) return;

        // Validasi ukuran sisi klien (10MB)
        const maxSize = 10 * 1024 * 1024;
        if (file.size > maxSize) {
            Swal.fire({
                icon: 'warning',
                title: 'Ukuran File Terlalu Besar',
                text: `Ukuran file flyer Anda adalah ${(file.size / (1024 * 1024)).toFixed(1)} MB. Batas maksimal yang diperbolehkan adalah 10 MB.`,
                confirmButtonColor: '#0f172a'
            });
            input.value = '';
            return;
        }

        // Tampilkan instant preview via URL.createObjectURL
        const objectUrl = URL.createObjectURL(file);
        previewImg.src = objectUrl;
        previewImg.classList.remove('hidden');
        placeholder.classList.add('hidden');

        // Tampilkan info file
        actionRow.classList.remove('hidden');
        const sizeFormatted = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
        fileNameEl.textContent = `${file.name} (${sizeFormatted})`;
        removeInput.value = '0';
    }

    function removeCurrentFlyer() {
        const input = document.getElementById('flyerFileInput');
        const previewImg = document.getElementById('flyerPreviewImage');
        const placeholder = document.getElementById('flyerPlaceholder');
        const actionRow = document.getElementById('flyerActionRow');
        const removeInput = document.getElementById('removeFlyerInput');

        input.value = '';
        previewImg.src = '';
        previewImg.classList.add('hidden');
        placeholder.classList.remove('hidden');
        actionRow.classList.add('hidden');
        removeInput.value = '1';
    }
</script>
@endpush
