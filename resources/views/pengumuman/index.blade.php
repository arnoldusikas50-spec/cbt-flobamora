@extends('layouts.cbt_admin')

@section('title', 'Pengumuman')
@section('page-title', 'Pengumuman')
@section('page-icon', 'ri-megaphone-fill')
@section('page-subtitle', 'Informasi & pengumuman sekolah untuk guru, siswa, dan rombel')

@section('page-actions')
    <button type="button" onclick="window.location.reload()"
            class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-surface px-3 py-1.5 text-xs font-semibold text-ink-muted shadow-xs transition hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400"
            aria-label="Muat ulang daftar pengumuman">
        <i class="ri ri-refresh-line"></i> Muat Ulang
    </button>
    @if($isAdmin)
    <button type="button" onclick="tambahPost()"
            class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
        <i class="ri ri-add-line"></i> Tulis Pengumuman
    </button>
    @endif
@endsection

@section('styles')
<style>
    .tribute-container {
        position: absolute; top: 100%; left: 0; z-index: 9999;
        background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.12); max-height: 280px;
        overflow-y: auto; min-width: 260px; max-width: 320px;
    }
    .tribute-container ul { list-style: none; margin: 0; padding: 8px 0; }
    .tribute-container li { padding: 8px 16px; cursor: pointer; transition: background .15s; }
    .tribute-container li:hover, .tribute-container li.highlight {
        background: linear-gradient(135deg, #f0f8ff 0%, #e6f2ff 100%);
    }
    .tribute-container li.no-match { cursor: default; }
    .comment-text .mention { color: #2563eb; font-weight: 600; }

    .post-author-avatar {
        width: 44px; height: 44px; border-radius: 9999px;
        background: linear-gradient(135deg, #0b5fef 0%, #0943aa 100%);
        color: #fff;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 1.1rem; flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(11,95,239,.28);
    }
    .comment-avatar {
        width: 32px; height: 32px; border-radius: 9999px;
        background: linear-gradient(135deg, #0b5fef 0%, #0943aa 100%);
        color: #fff;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.75rem; font-weight: 700; flex-shrink: 0;
    }
    .comment-avatar-sm { width: 26px; height: 26px; font-size: 0.65rem; }

    .post-card { transition: box-shadow .2s, border-color .2s; }
    .post-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,.08); }

    /* Sticky filter */
    .filter-sticky {
        position: sticky;
        top: 0;
        z-index: 20;
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
    }
</style>
@endsection

@section('content')
@php
    $inp = 'w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $inpArea = 'w-full resize-none rounded-xl border border-line-strong bg-surface-muted px-3 py-2 text-sm text-ink-strong transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $lbl = 'mb-1.5 block text-xs font-bold uppercase tracking-wider text-ink-muted';
    $help = 'mt-1.5 text-xs text-ink-muted';
    $btnBase = 'inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary-600 px-4 py-2 text-white shadow-xs hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnGhost = $btnBase.' border border-line-strong bg-surface px-4 py-2 text-ink hover:bg-surface-muted focus-visible:ring-primary-500/40';
    $btnSky = $btnBase.' bg-sky-600 px-4 py-2 text-white shadow-xs hover:bg-sky-700 focus-visible:ring-sky-500';
    $modalOverlay = 'fixed inset-0 z-[1055] flex items-start justify-center overflow-y-auto bg-slate-900/60 p-4 backdrop-blur-xs sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl';
    $modalHead = 'flex items-center justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3.5';
    $modalTitle = 'flex items-center gap-2 text-sm font-bold text-ink-strong';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong focus:outline-none';
    $modalBody = 'p-5';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3';
    $currentUserId = auth()->id();

    $totalPengumuman = $pengumumans->count();
    $pengumumanHariIni = $pengumumans->filter(fn($p) => $p->created_at && $p->created_at->isToday())->count();
    $pengumumanBelumDibaca = 0; // placeholder
@endphp

<div class="w-full space-y-4" x-data="{ search: '', filter: 'semua' }">

    {{-- ── KPI Stats (admin only) ──────────────────────────────────────────── --}}
    @if($isAdmin)
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-line bg-surface px-4 py-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-50 text-primary-600">
                    <i class="ri ri-megaphone-fill text-sm"></i>
                </div>
                <div>
                    <div class="text-lg font-bold text-ink-strong leading-none">{{ $totalPengumuman }}</div>
                    <div class="mt-0.5 text-[11px] font-medium text-ink-muted">Total Pengumuman</div>
                </div>
            </div>
        </div>
        <div class="rounded-xl border border-line bg-surface px-4 py-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                    <i class="ri ri-calendar-check-line text-sm"></i>
                </div>
                <div>
                    <div class="text-lg font-bold text-ink-strong leading-none">{{ $pengumumanHariIni }}</div>
                    <div class="mt-0.5 text-[11px] font-medium text-ink-muted">Hari Ini</div>
                </div>
            </div>
        </div>
        <div class="col-span-2 sm:col-span-1 rounded-xl border border-line bg-surface px-4 py-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                    <i class="ri ri-group-fill text-sm"></i>
                </div>
                <div>
                    <div class="text-lg font-bold text-ink-strong leading-none">{{ $kelas->count() }}</div>
                    <div class="mt-0.5 text-[11px] font-medium text-ink-muted">Rombel Aktif</div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ── Filter Bar (Sticky) ──────────────────────────────────────────────── --}}
    <div class="filter-sticky rounded-xl border border-line bg-surface/95 px-4 py-3 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="relative flex-1 min-w-[180px] max-w-xs">
                <i class="ri ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted"></i>
                <input type="text"
                       x-model.debounce.200ms="search"
                       placeholder="Cari pengumuman atau penulis..."
                       class="w-full rounded-lg border border-line bg-surface-muted py-1.5 pl-8 pr-8 text-xs text-ink-strong placeholder:text-ink-muted focus:border-primary-500 focus:bg-surface focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                <button type="button" x-show="search" @click="search = ''"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-ink-muted hover:text-ink-strong"
                        aria-label="Bersihkan pencarian">
                    <i class="ri ri-close-circle-fill text-xs"></i>
                </button>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($isAdmin)
                <div class="flex rounded-lg border border-line bg-surface-muted overflow-hidden text-xs">
                    <button type="button" @click="filter = 'semua'"
                            :class="filter === 'semua' ? 'bg-primary-600 text-white' : 'text-ink-muted hover:bg-surface'"
                            class="px-3 py-1.5 font-semibold transition">Semua</button>
                    <button type="button" @click="filter = 'guru'"
                            :class="filter === 'guru' ? 'bg-primary-600 text-white' : 'text-ink-muted hover:bg-surface'"
                            class="px-3 py-1.5 font-semibold transition">Guru</button>
                    <button type="button" @click="filter = 'siswa'"
                            :class="filter === 'siswa' ? 'bg-primary-600 text-white' : 'text-ink-muted hover:bg-surface'"
                            class="px-3 py-1.5 font-semibold transition">Siswa</button>
                </div>
                @endif
                <x-admin::badge variant="secondary">{{ $totalPengumuman }} pengumuman</x-admin::badge>
            </div>
        </div>
    </div>

    {{-- ── Feed Pengumuman ────────────────────────────────────────────────── --}}
    <div class="space-y-4">
        @forelse($pengumumans as $p)
        @php
            $labels = $p->audienceLabels();
            $likedByMe = $p->likes->where('comment_id', null)->where('user_id', $currentUserId)->isNotEmpty();
            $postLikesCount = $p->likes->where('comment_id', null)->count();
            $searchText = mb_strtolower(($p->author?->name ?? 'Administrator') . ' ' . $p->body . ' ' . implode(' ', $labels));
            // audience sebagai string json untuk filter alpine
            $audienceJson = json_encode($p->audience ?? []);
        @endphp
        <article class="post-card overflow-hidden rounded-2xl border border-line bg-surface shadow-card"
                 id="card-{{ $p->id }}"
                 x-show="
                    (!search.trim() || @js($searchText).includes(search.trim().toLowerCase())) &&
                    (filter === 'semua' || @js(array_values($p->audience ?? [])).includes(filter))
                 ">
            <div id="parent{{ $p->id }}">

                {{-- Header post --}}
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line px-5 py-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="post-author-avatar">
                            {{ strtoupper(substr($p->author?->name ?? 'A', 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="truncate text-sm font-bold text-ink-strong">{{ $p->author?->name ?? 'Administrator' }}</span>
                                <x-admin::badge variant="secondary" class="text-[10px]">{{ ucfirst($p->author?->role ?? 'admin') }}</x-admin::badge>
                            </div>
                            <div class="mt-0.5 flex items-center gap-1.5 text-[11px] text-ink-muted">
                                <i class="ri ri-time-line"></i>
                                <span>{{ $p->created_at?->translatedFormat('d M Y, H:i') }} WIB</span>
                                @if($p->created_at?->isToday())
                                    <span class="rounded-full bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700">Baru</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        {{-- Audience badges --}}
                        <div class="flex flex-wrap justify-end gap-1" aria-label="Tujuan pengumuman">
                            @forelse($labels as $label)
                                <x-admin::badge variant="primary" class="text-[10px]">{{ $label }}</x-admin::badge>
                            @empty
                                <x-admin::badge variant="secondary" class="text-[10px]">Semua Warga</x-admin::badge>
                            @endforelse
                        </div>

                        @if($isAdmin)
                        <div class="btn-action-group ml-1">
                            <button type="button" class="btn-action btn-action-edit"
                                    onclick="editPost({{ $p->id }})" title="Edit pengumuman"
                                    aria-label="Edit pengumuman">
                                <i class="ri ri-edit-line"></i>
                            </button>
                            <button type="button" class="btn-action btn-action-delete"
                                    onclick="hapusPost({{ $p->id }})" title="Hapus pengumuman"
                                    aria-label="Hapus pengumuman">
                                <i class="ri ri-delete-bin-line"></i>
                            </button>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Isi post --}}
                <div class="whitespace-pre-wrap px-5 py-4 text-sm leading-relaxed text-ink">{{ $p->body }}</div>

                {{-- Footer: suka & komentar --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line bg-surface-muted/40 px-5 py-2.5">
                    <div class="flex items-center gap-3">
                        <button type="button"
                                id="like-btn-{{ $p->id }}"
                                onclick="togglePostLike({{ $p->id }})"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition hover:bg-surface {{ $likedByMe ? 'text-rose-600' : 'text-ink-muted hover:text-rose-600' }}"
                                aria-label="Sukai pengumuman">
                            <i class="ri {{ $likedByMe ? 'ri-heart-fill' : 'ri-heart-line' }}" id="like-icon-{{ $p->id }}"></i>
                            <span id="like-count-{{ $p->id }}">{{ $postLikesCount }}</span> Suka
                        </button>

                        @if(!$isPengawas)
                        <button type="button"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-primary-600 transition hover:bg-primary-50 hover:text-primary-700"
                                data-id="{{ $p->id }}"
                                onclick="openKomentar({{ $p->id }})"
                                aria-label="Tulis komentar pada pengumuman ini">
                            <i class="ri ri-reply-fill"></i>
                            <span>Tulis Komentar</span>
                        </button>
                        @endif
                    </div>

                    <button type="button" id="trigger{{ $p->id }}"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong"
                            aria-expanded="false" aria-controls="collapse-{{ $p->id }}"
                            onclick="toggleComments({{ $p->id }})">
                        <i class="ri ri-chat-1-line"></i>
                        <span class="comment-count-label" data-count="{{ $p->comments_count }}">{{ $p->comments_count }} Komentar</span>
                    </button>
                </div>

                {{-- Collapse komentar --}}
                <div id="collapse-{{ $p->id }}" class="border-t border-line bg-surface-muted/60"
                     x-show="$store.collapse.isOpen('{{ $p->id }}')" x-cloak x-transition
                     data-id="{{ $p->id }}">
                    <div id="loading{{ $p->id }}" class="hidden p-4 text-center">
                        <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-primary-600 border-t-transparent"
                              role="status" aria-label="Memuat komentar"></span>
                        <span class="ml-2 text-xs text-ink-muted">Memuat komentar...</span>
                    </div>
                    <div id="konten{{ $p->id }}" class="space-y-2 p-4"></div>
                    @if($p->comments_count == 0)
                    <div id="empty-comment-{{ $p->id }}" class="px-4 pb-4 text-center text-xs text-ink-muted">
                        <i class="ri ri-chat-1-line text-ink-muted/50 text-2xl mb-1 block"></i>
                        Belum ada komentar. Jadilah yang pertama berkomentar.
                    </div>
                    @else
                    <div id="loadmore{{ $p->id }}"
                         onclick="getComments({{ $p->id }})"
                         class="cursor-pointer pb-3 text-center"
                         role="button" tabindex="0">
                        <span class="text-xs font-bold text-primary-600 hover:underline">
                            Muat komentar <i class="ri ri-arrow-down-s-line"></i>
                        </span>
                    </div>
                    @endif
                </div>

            </div>
        </article>
        @empty
        <x-admin::card>
            <x-admin::empty-state icon="ri-megaphone-line" message="Belum ada pengumuman yang ditujukan untuk Anda.">
                @if($isAdmin)
                <x-admin::button variant="primary" size="sm" icon="ri ri-add-line" class="mt-3" onclick="tambahPost()">
                    Buat Pengumuman Pertama
                </x-admin::button>
                @endif
            </x-admin::empty-state>
        </x-admin::card>
        @endforelse

        {{-- No search result --}}
        <div x-show="search.trim() && {{ $totalPengumuman }} > 0"
             x-cloak
             class="rounded-2xl border border-line bg-surface py-10 text-center shadow-card"
             id="no-search-result"
             style="display:none">
            <i class="ri ri-search-line text-3xl text-ink-muted/40"></i>
            <p class="mt-2 text-sm font-semibold text-ink-muted">Tidak ada pengumuman yang cocok</p>
            <p class="text-xs text-ink-muted/70">Coba kata kunci lain</p>
        </div>
    </div>

</div>

{{-- ============================================================
     Modal Tulis/Edit Pengumuman (admin only)
     ============================================================ --}}
@if($isAdmin)
<div id="pengumumanModal" role="dialog" aria-modal="true" aria-labelledby="pengumumanLabel" tabindex="-1"
     x-show="$store.modals.open === '#pengumumanModal'" x-cloak x-transition.opacity
     class="{{ $modalOverlay }}"
     @click.self="$store.modals.hide()">
    <div class="{{ $modalPanel }} my-8 max-w-2xl">
        <div class="{{ $modalHead }}">
            <h5 class="{{ $modalTitle }}" id="pengumumanLabel">
                <i class="ri ri-megaphone-line text-primary-600"></i>Tulis Pengumuman
            </h5>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup">
                <i class="ri ri-close-line"></i>
            </button>
        </div>
        <form id="formpengumuman">
            @csrf
            <div class="{{ $modalBody }} space-y-4">
                <input type="hidden" id="id-post-pengumuman" name="id_post" value="">

                <div>
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <label class="{{ $lbl }} mb-0">Kepada (Target Penerima) <span class="text-red-600">*</span></label>
                        <div class="flex items-center gap-2 text-[11px]">
                            <button type="button" onclick="pilihSemuaKepada(true)" class="font-semibold text-primary-600 hover:underline">Pilih Semua</button>
                            <span class="text-line-strong">·</span>
                            <button type="button" onclick="pilihSemuaKepada(false)" class="font-semibold text-ink-muted hover:underline">Kosongkan</button>
                        </div>
                    </div>

                    <div id="kepada-picker" class="rounded-xl border border-line bg-surface-muted/50 p-3 space-y-2.5 max-h-48 overflow-y-auto">
                        <div class="flex flex-wrap gap-2">
                            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs font-semibold text-ink-strong shadow-2xs transition hover:border-primary-400 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:checked]:text-primary-700">
                                <input type="checkbox" name="kepada[]" value="guru" class="kepada-chk h-3.5 w-3.5 rounded border-line-strong text-primary-600 focus:ring-primary-500">
                                <i class="ri ri-id-card-line text-primary-600"></i> Semua Guru
                            </label>
                            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs font-semibold text-ink-strong shadow-2xs transition hover:border-primary-400 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:checked]:text-primary-700">
                                <input type="checkbox" name="kepada[]" value="siswa" class="kepada-chk h-3.5 w-3.5 rounded border-line-strong text-primary-600 focus:ring-primary-500">
                                <i class="ri ri-group-fill text-emerald-600"></i> Semua Siswa
                            </label>
                        </div>

                        @if($kelas->isNotEmpty())
                        <div class="border-t border-line pt-2">
                            <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Atau per Rombel / Kelas:</div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($kelas as $k)
                                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-line bg-surface px-2 py-1 text-xs font-medium text-ink transition hover:border-primary-400 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:checked]:text-primary-700">
                                    <input type="checkbox" name="kepada[]" value="{{ $k->id }}" class="kepada-chk h-3.5 w-3.5 rounded border-line-strong text-primary-600 focus:ring-primary-500">
                                    <span>{{ $k->name }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                    <p class="mt-1.5 text-xs text-ink-muted"><i class="ri ri-information-line"></i> Pilih minimal satu penerima. Pengumuman hanya tampil untuk penerima yang dipilih.</p>
                </div>

                <div>
                    <label for="text-pengumuman" class="{{ $lbl }}">Isi Pengumuman <span class="text-red-600">*</span></label>
                    <textarea class="{{ $inp }}" id="text-pengumuman" name="body" rows="6"
                        placeholder="Tulis informasi atau pengumuman di sini..." required></textarea>
                    <p class="mt-1.5 text-xs text-ink-muted"><i class="ri ri-at-line"></i> Ketik @ untuk mention seseorang</p>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" id="btn-submit-pengumuman" class="{{ $btnPrimary }}">
                    <i class="ri ri-send-plane-fill"></i> <span>Kirim</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- ============================================================
     Modal Tulis Komentar
     ============================================================ --}}
@if(!$isPengawas)
<div id="komentarModal" role="dialog" aria-modal="true" aria-labelledby="komentarLabel" tabindex="-1"
     x-show="$store.modals.open === '#komentarModal'" x-cloak x-transition.opacity
     class="{{ $modalOverlay }}"
     @click.self="$store.modals.hide()">
    <div class="{{ $modalPanel }} max-w-xl">
        <div class="{{ $modalHead }}">
            <h5 class="{{ $modalTitle }}" id="komentarLabel"><i class="ri ri-chat-3-line text-primary-600"></i> Tulis Komentar</h5>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup">
                <i class="ri ri-close-line"></i>
            </button>
        </div>
        <form id="komentar">
            @csrf
            <div class="{{ $modalBody }}">
                <input type="hidden" id="id-post" name="id_post" value="">
                <div class="flex items-start gap-3">
                    <div class="post-author-avatar h-10 w-10 text-sm shrink-0">
                        {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <label for="commentText" class="sr-only">Isi komentar</label>
                        <textarea name="text" id="commentText" rows="3"
                            class="{{ $inpArea }}"
                            placeholder="Tulis komentar... Gunakan @nama untuk mention" required></textarea>
                        <div class="{{ $help }}">
                            <i class="ri ri-at-line"></i> Ketik @ untuk mention seseorang
                        </div>
                    </div>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}">
                    <i class="ri ri-send-plane-line"></i> Kirim
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Tulis Balasan --}}
<div id="balasanModal" role="dialog" aria-modal="true" aria-labelledby="balasanLabel" tabindex="-1"
     x-show="$store.modals.open === '#balasanModal'" x-cloak x-transition.opacity
     class="{{ $modalOverlay }}"
     @click.self="$store.modals.hide()">
    <div class="{{ $modalPanel }} max-w-xl">
        <div class="{{ $modalHead }}">
            <h5 class="{{ $modalTitle }}" id="balasanLabel"><i class="ri ri-reply-line text-sky-600"></i> Tulis Balasan</h5>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup">
                <i class="ri ri-close-line"></i>
            </button>
        </div>
        <form id="balasan">
            @csrf
            <div class="{{ $modalBody }}">
                <input type="hidden" id="id-comment" name="id_comment" value="">
                <div class="flex items-start gap-3">
                    <div class="post-author-avatar h-10 w-10 text-sm shrink-0">
                        {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <label for="replyText" class="sr-only">Isi balasan</label>
                        <textarea name="text" id="replyText" rows="3"
                            class="{{ $inpArea }}"
                            placeholder="Tulis balasan... Gunakan @nama untuk mention" required></textarea>
                        <div class="{{ $help }}">
                            <i class="ri ri-at-line"></i> Ketik @ untuk mention seseorang
                        </div>
                    </div>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnSky }}">
                    <i class="ri ri-reply-line"></i> Balas
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/tributejs/tribute.min.js') }}"></script>
<script>
/* Store 'modals' dan 'collapse' sudah didaftarkan layout (cbt_admin). */
@php
    $urlAksi = [
        'store'       => route('cbt.pengumuman.store'),
        'komentar'    => route('cbt.pengumuman.komentar'),
        'balasan'     => route('cbt.pengumuman.balasan'),
        'getComments' => route('cbt.pengumuman.getComments'),
        'searchUsers' => route('cbt.pengumuman.search_users'),
        'toggleLike'  => route('cbt.pengumuman.toggleLike'),
        'show'        => route('cbt.pengumuman.show', ['id' => '__ID__']),
        'update'      => route('cbt.pengumuman.update', ['id' => '__ID__']),
        'destroy'     => route('cbt.pengumuman.destroy', ['id' => '__ID__']),
    ];
@endphp
var AKSI = {!! json_encode($urlAksi, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP) !!};
var aksiId = function (nama, id) { return AKSI[nama].replace('__ID__', encodeURIComponent(id)); };

var CSRF_TOKEN = '{{ csrf_token() }}';
var isAdmin    = {{ $isAdmin ? 'true' : 'false' }};
var isPengawas = {{ $isPengawas ? 'true' : 'false' }};

function showSuccessToast(msg) { if (window.cbtToast) cbtToast('success', msg); else console.log(msg); }
function showDangerToast(msg)   { if (window.cbtToast) cbtToast('error', msg);   else console.log(msg); }

/* ── Fetch helpers (pengganti $.ajax / $.get / $.post) ── */
function apiGet(url, params) {
    var qs = new URLSearchParams(params || {}).toString();
    return fetch(qs ? url + '?' + qs : url, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    }).then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (json) {
            return { ok: res.ok, status: res.status, json: json };
        });
    });
}

function apiSend(url, method, data) {
    var body;
    if (data instanceof FormData) {
        body = data;
        if (!body.has('_token')) body.append('_token', CSRF_TOKEN);
    } else {
        body = new URLSearchParams(data || {});
        if (!body.has('_token')) body.set('_token', CSRF_TOKEN);
    }
    return fetch(url, {
        method: method,
        body: body,
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': CSRF_TOKEN,
        },
        credentials: 'same-origin',
    }).then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (json) {
            return { ok: res.ok, status: res.status, json: json };
        });
    });
}

function byId(id) { return document.getElementById(id); }
function val(id) { var el = byId(id); return el ? el.value : ''; }
function setVal(id, v) { var el = byId(id); if (el) el.value = v; }
function formData(id) { return new FormData(byId(id)); }

/* ── Escape HTML ── */
function esc(s) {
    return String(s == null ? '' : s)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

/* ── timeAgo ── */
function createTime(d) {
    var date  = new Date(d);
    if (isNaN(date)) return '—';
    var sHour = String(date.getHours()).padStart(2,'0');
    var sMin  = String(date.getMinutes()).padStart(2,'0');
    var diff  = Math.floor((Date.now() - date) / 86400000);
    if (diff <= 0) return sHour + ':' + sMin;
    if (diff === 1) return 'kemarin ' + sHour + ':' + sMin;
    return diff + 'h lalu, ' + sHour + ':' + sMin;
}

/* ── Render comment HTML ── */
function renderComment(c) {
    var initials = esc((c.nama_guru || 'A').charAt(0).toUpperCase());
    var avatar = '<div class="comment-avatar mr-2">' + initials + '</div>';
    var replyBtn = isPengawas ? '' :
        '<button class="inline-flex items-center gap-1 text-xs text-slate-500 transition hover:text-primary-600 ml-2" ' +
        'onclick="openBalasan(' + c.id_comment + ')" aria-label="Balas komentar ini">' +
        '<i class="ri ri-reply-line"></i> Balas</button>';

    var repliesHtml = '';
    if (c.replies && c.replies.length > 0) {
        c.replies.forEach(function (r) { repliesHtml += renderReply(r); });
    }

    return '' +
    '<div class="flex mb-3" id="comment-' + c.id_comment + '">' +
        avatar +
        '<div class="min-w-0 flex-1">' +
            '<div class="rounded-xl border border-line bg-surface p-2.5">' +
                '<span class="font-bold text-xs text-ink-strong">' + esc(c.nama_guru || 'Admin') + '</span>' +
                '<p class="mb-0 mt-0.5 text-xs leading-relaxed text-ink">' + esc(c.text) + '</p>' +
            '</div>' +
            '<div class="mt-1 flex items-center gap-2">' +
                '<span class="text-[11px] text-slate-400">' + createTime(c.tanggal) + '</span>' +
                replyBtn +
            '</div>' +
            '<div class="replies-container pl-3 mt-1">' + repliesHtml + '</div>' +
        '</div>' +
    '</div>';
}

function renderReply(r) {
    var initials = esc((r.nama_guru || 'A').charAt(0).toUpperCase());
    var avatar = '<div class="comment-avatar comment-avatar-sm mr-2">' + initials + '</div>';
    return '' +
    '<div class="mt-1 mb-1 flex" id="reply-' + (r.id_balasan || r.id) + '">' +
        avatar +
        '<div class="min-w-0 flex-1">' +
            '<div class="rounded-xl border border-line bg-surface p-2">' +
                '<span class="font-bold text-xs text-ink-strong">' + esc(r.nama_guru || 'Admin') + '</span>' +
                '<p class="mb-0 mt-0.5 text-xs leading-relaxed text-ink">' + esc(r.text) + '</p>' +
            '</div>' +
            '<span class="text-[11px] text-slate-400">' + createTime(r.tanggal) + '</span>' +
        '</div>' +
    '</div>';
}

/* ── Ambil komentar ── */
function getComments(idPost) {
    byId('loading' + idPost).classList.remove('hidden');
    byId('loadmore' + idPost).style.display = 'none';
    apiGet(AKSI.getComments, { id_post: idPost }).then(function (res) {
        byId('loading' + idPost).classList.add('hidden');
        if (res.status === 403) {
            showDangerToast('Anda tidak berhak melihat komentar pengumuman ini.');
            return;
        }
        if (res.ok && res.json.status) {
            addComments(idPost, res.json.data, true);
        }
    });
}

function addComments(idPost, comments, replace) {
    var container = byId('konten' + idPost);
    if (replace) container.innerHTML = '';
    var empty = byId('empty-comment-' + idPost);
    if (empty) empty.style.display = 'none';
    comments.forEach(function (c) { container.insertAdjacentHTML('beforeend', renderComment(c)); });
    var label = document.querySelector('#trigger' + idPost + ' .comment-count-label');
    if (label) {
        var nextCount = replace ? comments.length : ((parseInt(label.dataset.count, 10) || 0) + comments.length);
        label.dataset.count = nextCount;
        label.textContent = nextCount + ' Komentar';
    }
}

function addReplies(idComment, replies, replace) {
    var comment = byId('comment-' + idComment);
    if (!comment) return;
    var container = comment.querySelector('.replies-container');
    if (replace) container.innerHTML = '';
    replies.forEach(function (r) { container.insertAdjacentHTML('beforeend', renderReply(r)); });
}

/* ── Like pengumuman ── */
window.togglePostLike = function (idPost) {
    apiSend(AKSI.toggleLike, 'POST', { id_post: idPost }).then(function (res) {
        if (!res.ok) { showDangerToast('Gagal memproses suka.'); return; }
        var data = res.json.data;
        if (res.json.status && data) {
            var liked = !!data.liked;
            byId('like-count-' + idPost).textContent = data.count;
            byId('like-icon-' + idPost).classList.toggle('ri-heart-fill', liked);
            byId('like-icon-' + idPost).classList.toggle('ri-heart-line', !liked);
            var btn = byId('like-btn-' + idPost);
            btn.classList.toggle('text-rose-600', liked);
            btn.classList.toggle('text-ink-muted', !liked);
        }
    });
};

/* ── Pemilih penerima (Kepada) ── */
window.pilihSemuaKepada = function (checked) {
    document.querySelectorAll('#kepada-picker .kepada-chk').forEach(function (chk) {
        chk.checked = checked;
    });
};

function setKepadaValues(values) {
    var set = new Set((values || []).map(String));
    document.querySelectorAll('#kepada-picker .kepada-chk').forEach(function (chk) {
        chk.checked = set.has(String(chk.value));
    });
}

/* ── Tambah / Edit Post ── */
window.tambahPost = function () {
    setVal('id-post-pengumuman', '');
    setVal('text-pengumuman', '');
    setKepadaValues([]);
    byId('pengumumanLabel').innerHTML = '<i class="ri ri-megaphone-line text-primary-600"></i>Tulis Pengumuman';
    byId('btn-submit-pengumuman').querySelector('span').textContent = 'Kirim';
    Alpine.store('modals').show('#pengumumanModal');
};

window.editPost = function (id) {
    apiGet(aksiId('show', id)).then(function (res) {
        if (res.ok && res.json.status) {
            var p = res.json.data;
            setVal('id-post-pengumuman', p.id);
            setVal('text-pengumuman', p.body);
            setKepadaValues(p.audience || []);
            byId('pengumumanLabel').innerHTML = '<i class="ri ri-edit-line text-amber-500"></i>Edit Pengumuman';
            byId('btn-submit-pengumuman').querySelector('span').textContent = 'Perbarui';
            Alpine.store('modals').show('#pengumumanModal');
        } else {
            showDangerToast('Gagal memuat data pengumuman.');
        }
    }).catch(function () {
        showDangerToast('Gagal memuat data pengumuman.');
    });
};

window.hapusPost = async function (id) {
    var ok = window.cbtConfirm
        ? await cbtConfirm('Komentar & suka pada pengumuman ini ikut terhapus. Data tidak dapat dikembalikan!', {
            title: 'Hapus Pengumuman?',
            icon: 'warning',
            okText: 'Ya, Hapus!'
        })
        : confirm('Hapus pengumuman ini?');
    if (!ok) return;

    apiSend(aksiId('destroy', id), 'DELETE').then(function (res) {
        if (res.json.status) {
            showSuccessToast(res.json.message);
            var card = byId('parent' + id) ? byId('parent' + id).closest('.post-card') : null;
            if (card) {
                card.style.transition = 'opacity .35s';
                card.style.opacity = '0';
                setTimeout(function () { card.remove(); }, 360);
            }
        } else {
            showDangerToast(res.json.message);
        }
    });
};

/* ── Submit form pengumuman ── */
function bindSubmitPengumuman() {
    var form = byId('formpengumuman');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var idPost = val('id-post-pengumuman');
        var isEdit = idPost !== '';
        var url    = isEdit ? aksiId('update', idPost) : AKSI.store;
        var method = isEdit ? 'PUT' : 'POST';

        if (document.querySelectorAll('#kepada-picker .kepada-chk:checked').length === 0) {
            showDangerToast('Pilih minimal satu penerima (Kepada).');
            return;
        }

        var btn = byId('btn-submit-pengumuman');
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Mengirim...';

        apiSend(url, method, formData('formpengumuman')).then(function (res) {
            if (res.ok && res.json.status) {
                showSuccessToast(res.json.message);
                setTimeout(function () { location.reload(); }, 800);
            } else {
                showDangerToast(res.json.message || 'Gagal');
            }
        }).catch(function () {
            showDangerToast('Terjadi kesalahan saat menyimpan.');
        }).finally(function () {
            btn.disabled = false;
            btn.innerHTML = '<i class="ri ri-send-plane-fill"></i> <span>' + (isEdit ? 'Perbarui' : 'Kirim') + '</span>';
        });
    });
}

/* ── Submit komentar ── */
function bindSubmitKomentar() {
    var form = byId('komentar');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var idPost = form.querySelector('#id-post').value;
        var btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Mengirim...';

        apiSend(AKSI.komentar, 'POST', formData('komentar')).then(function (res) {
            if (res.json.status) {
                var empty = byId('empty-comment-' + idPost);
                if (empty) empty.style.display = 'none';
                addComments(idPost, [res.json.data], false);
                Alpine.store('modals').hide();
                form.reset();
                showSuccessToast('Komentar berhasil ditambahkan');
            } else {
                showDangerToast(res.json.message || 'Gagal');
            }
        }).catch(function () {
            showDangerToast('Gagal mengirim komentar.');
        }).finally(function () {
            btn.disabled = false;
            btn.innerHTML = '<i class="ri ri-send-plane-line"></i> Kirim';
        });
    });
}

/* ── Submit balasan ── */
function bindSubmitBalasan() {
    var form = byId('balasan');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var idComment = form.querySelector('#id-comment').value;
        var btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Mengirim...';

        apiSend(AKSI.balasan, 'POST', formData('balasan')).then(function (res) {
            if (res.json.status) {
                addReplies(idComment, [res.json.data], false);
                Alpine.store('modals').hide();
                form.reset();
                showSuccessToast('Balasan berhasil ditambahkan');
            } else {
                showDangerToast(res.json.message || 'Gagal');
            }
        }).catch(function () {
            showDangerToast('Gagal mengirim balasan.');
        }).finally(function () {
            btn.disabled = false;
            btn.innerHTML = '<i class="ri ri-reply-line"></i> Balas';
        });
    });
}

/* ── Modal komentar / balasan ── */
window.openKomentar = function (idPost) {
    setVal('id-post', idPost);
    Alpine.store('modals').show('#komentarModal');
};
window.openBalasan = function (idComment) {
    setVal('id-comment', idComment);
    Alpine.store('modals').show('#balasanModal');
};

/* ── Tribute.js @mention ── */
@if(!$isPengawas)
if (typeof Tribute === 'function') {
    var mentionTribute = new Tribute({
        trigger: '@',
        values: function (text, cb) {
            apiGet(AKSI.searchUsers, { query: text }).then(function (res) {
                cb(res.json.data || []);
            });
        },
        lookup: 'key',
        fillAttr: 'key',
        menuItemTemplate: function (item) {
            return '<div class="flex items-center gap-2">' +
                '<img src="' + esc(item.original.foto) + '" alt="" class="rounded-full w-7 h-7 object-cover">' +
                '<div><div class="font-bold text-[0.875em]">' + esc(item.original.key) + '</div>' +
                '<div class="text-[0.7rem] text-slate-500">' + esc(item.original.type) + '</div></div></div>';
        },
    });

    var commentEl = document.getElementById('commentText');
    var replyEl   = document.getElementById('replyText');
    if (commentEl) mentionTribute.attach(commentEl);
    if (replyEl)   mentionTribute.attach(replyEl);
}
@endif

/* ── Collapse: buka komentar + load saat pertama dibuka ── */
window.toggleComments = function (idPost) {
    var store = Alpine.store('collapse');
    store.toggle(idPost);
    var open = store.isOpen(idPost);
    var trigger = document.getElementById('trigger' + idPost);
    if (trigger) trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    var konten = byId('konten' + idPost);
    if (open && konten && konten.childElementCount === 0) {
        getComments(idPost);
    }
};

document.addEventListener('DOMContentLoaded', function () {
    bindSubmitPengumuman();
    bindSubmitKomentar();
    bindSubmitBalasan();
});
</script>
@endpush
