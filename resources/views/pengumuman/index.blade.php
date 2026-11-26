@extends('layouts.cbt_admin')

@section('title', 'Pengumuman')
@section('page-title', 'Pengumuman')
@section('page-icon', 'bi-megaphone-fill')
@section('page-subtitle', 'Informasi & pengumuman sekolah untuk guru, siswa, dan rombel')

@section('page-actions')
    <button type="button" onclick="window.location.reload()"
            class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400"
            aria-label="Muat ulang daftar pengumuman">
        <i class="bi bi-arrow-repeat"></i> Muat Ulang
    </button>
    @if($isAdmin)
    <button type="button" onclick="tambahPost()" class="inline-flex items-center gap-1 rounded-lg bg-primary-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
        <i class="bi bi-plus"></i> Tulis Pengumuman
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
        width: 42px; height: 42px; border-radius: 9999px;
        background: linear-gradient(135deg, #0ea5e9 0%, #2563eb 100%);
        color: #fff;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 1rem; flex-shrink: 0;
    }
    .comment-avatar {
        width: 34px; height: 34px; border-radius: 9999px;
        background: #2563eb; color: #fff;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.8rem; font-weight: 700; flex-shrink: 0;
    }
    .comment-avatar-sm { width: 26px; height: 26px; font-size: 0.7rem; }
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
@endphp

<div class="w-full space-y-4" x-data="{ search: '' }">

    {{-- ── Filter Bar ─────────────────────────────────────────────────────── --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-surface px-4 py-3 shadow-card">
        <div class="relative flex-1 min-w-[220px]">
            <i class="bi bi-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted"></i>
            <input type="text"
                   x-model.debounce.150ms="search"
                   placeholder="Cari isi pengumuman atau nama penulis..."
                   class="w-full rounded-lg border border-line bg-surface-muted py-1.5 pl-8 pr-8 text-xs text-ink-strong placeholder:text-ink-muted focus:border-primary-500 focus:bg-surface focus:outline-none focus:ring-2 focus:ring-primary-500/20">
            <button type="button" x-show="search" @click="search = ''"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-ink-muted hover:text-ink-strong"
                    aria-label="Bersihkan pencarian">
                <i class="bi bi-x-circle-fill text-xs"></i>
            </button>
        </div>
        <div class="flex items-center gap-2">
            <x-admin::badge variant="secondary">{{ $pengumumans->count() }} pengumuman</x-admin::badge>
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
        @endphp
        <article class="post-card overflow-hidden rounded-2xl border border-line bg-surface shadow-card transition hover:border-line-strong"
                 id="card-{{ $p->id }}"
                 x-show="!search.trim() || @js($searchText).includes(search.trim().toLowerCase())">
            <div id="parent{{ $p->id }}">

                {{-- Header post --}}
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line bg-surface-muted/60 px-5 py-3.5">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="post-author-avatar">
                            {{ strtoupper(substr($p->author?->name ?? 'A', 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="truncate text-sm font-bold text-ink-strong">{{ $p->author?->name ?? 'Administrator' }}</span>
                                <x-admin::badge variant="secondary" class="text-[10px]">{{ ucfirst($p->author?->role ?? 'admin') }}</x-admin::badge>
                            </div>
                            <div class="mt-0.5 flex items-center gap-1.5 text-xs text-ink-muted">
                                <i class="bi bi-clock"></i>
                                <span>{{ $p->created_at?->translatedFormat('d M Y, H:i') }} WIB</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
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
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button type="button" class="btn-action btn-action-delete"
                                    onclick="hapusPost({{ $p->id }})" title="Hapus pengumuman"
                                    aria-label="Hapus pengumuman">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Isi post --}}
                <div class="whitespace-pre-wrap px-5 py-4 text-sm leading-relaxed text-ink">{{ $p->body }}</div>

                {{-- Footer: suka & komentar --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line bg-surface-muted/30 px-5 py-2.5">
                    <div class="flex items-center gap-4">
                        <button type="button"
                                id="like-btn-{{ $p->id }}"
                                onclick="togglePostLike({{ $p->id }})"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold transition hover:bg-surface-muted {{ $likedByMe ? 'text-rose-600' : 'text-ink-muted hover:text-rose-600' }}"
                                aria-label="Sukai pengumuman">
                            <i class="bi {{ $likedByMe ? 'bi-heart-fill' : 'bi-heart' }}" id="like-icon-{{ $p->id }}"></i>
                            <span id="like-count-{{ $p->id }}">{{ $postLikesCount }}</span> Suka
                        </button>

                        @if(!$isPengawas)
                        <button type="button"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold text-primary-600 transition hover:bg-primary-50 hover:text-primary-700"
                                data-id="{{ $p->id }}"
                                onclick="openKomentar({{ $p->id }})"
                                aria-label="Tulis komentar pada pengumuman ini">
                            <i class="bi bi-reply-fill"></i>
                            <span>Tulis Komentar</span>
                        </button>
                        @endif
                    </div>

                    <button type="button" id="trigger{{ $p->id }}"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong"
                            aria-expanded="false" aria-controls="collapse-{{ $p->id }}"
                            onclick="toggleComments({{ $p->id }})">
                        <i class="bi bi-chat-left-text"></i>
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
                    </div>
                    <div id="konten{{ $p->id }}" class="space-y-2 p-4"></div>
                    @if($p->comments_count == 0)
                    <div id="empty-comment-{{ $p->id }}" class="px-4 pb-4 text-center text-xs text-ink-muted">
                        Belum ada komentar. Jadilah yang pertama berkomentar.
                    </div>
                    @else
                    <div id="loadmore{{ $p->id }}"
                         onclick="getComments({{ $p->id }})"
                         class="cursor-pointer pb-3 text-center"
                         role="button" tabindex="0">
                        <span class="text-xs font-bold text-primary-600 hover:underline">
                            Muat komentar <i class="bi bi-chevron-down"></i>
                        </span>
                    </div>
                    @endif
                </div>

            </div>
        </article>
        @empty
        <x-admin::card>
            <x-admin::empty-state icon="bi-megaphone" message="Belum ada pengumuman yang ditujukan untuk Anda.">
                @if($isAdmin)
                <x-admin::button variant="primary" size="sm" icon="bi bi-plus" class="mt-3" onclick="tambahPost()">
                    Buat Pengumuman Pertama
                </x-admin::button>
                @endif
            </x-admin::empty-state>
        </x-admin::card>
        @endforelse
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
                <i class="bi bi-megaphone text-primary-600"></i>Tulis Pengumuman
            </h5>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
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
                            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs font-semibold text-ink-strong shadow-2xs transition hover:border-primary-400">
                                <input type="checkbox" name="kepada[]" value="guru" class="kepada-chk h-3.5 w-3.5 rounded border-line-strong text-primary-600 focus:ring-primary-500">
                                <i class="bi bi-person-badge text-primary-600"></i> Semua Guru
                            </label>
                            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs font-semibold text-ink-strong shadow-2xs transition hover:border-primary-400">
                                <input type="checkbox" name="kepada[]" value="siswa" class="kepada-chk h-3.5 w-3.5 rounded border-line-strong text-primary-600 focus:ring-primary-500">
                                <i class="bi bi-people-fill text-emerald-600"></i> Semua Siswa
                            </label>
                        </div>

                        @if($kelas->isNotEmpty())
                        <div class="border-t border-line pt-2">
                            <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Atau per Rombel / Kelas:</div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($kelas as $k)
                                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-line bg-surface px-2 py-1 text-xs font-medium text-ink transition hover:border-primary-400">
                                    <input type="checkbox" name="kepada[]" value="{{ $k->id }}" class="kepada-chk h-3.5 w-3.5 rounded border-line-strong text-primary-600 focus:ring-primary-500">
                                    <span>{{ $k->name }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                <div>
                    <label for="text-pengumuman" class="{{ $lbl }}">Isi Pengumuman <span class="text-red-600">*</span></label>
                    <textarea class="{{ $inp }}" id="text-pengumuman" name="body" rows="6"
                        placeholder="Tulis informasi atau pengumuman di sini..." required></textarea>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" id="btn-submit-pengumuman" class="{{ $btnPrimary }}">
                    <i class="bi bi-send-fill"></i> <span>Kirim</span>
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
            <h5 class="{{ $modalTitle }}" id="komentarLabel"><i class="bi bi-chat-dots text-primary-600"></i> Tulis Komentar</h5>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <form id="komentar">
            @csrf
            <div class="{{ $modalBody }}">
                <input type="hidden" id="id-post" name="id_post" value="">
                <div class="flex items-start gap-3">
                    <img class="h-10 w-10 shrink-0 rounded-full border border-line object-cover shadow-2xs"
                        src="{{ asset('assets/img/guru.png') }}" alt="Avatar pengguna">
                    <div class="min-w-0 flex-1">
                        <label for="commentText" class="sr-only">Isi komentar</label>
                        <textarea name="text" id="commentText" rows="3"
                            class="{{ $inpArea }}"
                            placeholder="Tulis komentar... Gunakan @nama untuk mention" required></textarea>
                        <div class="{{ $help }}">
                            <i class="bi bi-at"></i> Ketik @ untuk mention seseorang
                        </div>
                    </div>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}">
                    <i class="bi bi-send"></i> Kirim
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
            <h5 class="{{ $modalTitle }}" id="balasanLabel"><i class="bi bi-reply text-sky-600"></i> Tulis Balasan</h5>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <form id="balasan">
            @csrf
            <div class="{{ $modalBody }}">
                <input type="hidden" id="id-comment" name="id_comment" value="">
                <div class="flex items-start gap-3">
                    <img class="h-10 w-10 shrink-0 rounded-full border border-line object-cover shadow-2xs"
                        src="{{ asset('assets/img/guru.png') }}" alt="Avatar pengguna">
                    <div class="min-w-0 flex-1">
                        <label for="replyText" class="sr-only">Isi balasan</label>
                        <textarea name="text" id="replyText" rows="3"
                            class="{{ $inpArea }}"
                            placeholder="Tulis balasan... Gunakan @nama untuk mention" required></textarea>
                        <div class="{{ $help }}">
                            <i class="bi bi-at"></i> Ketik @ untuk mention seseorang
                        </div>
                    </div>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnSky }}">
                    <i class="bi bi-reply"></i> Balas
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
/* Store 'modals' dan 'collapse' sudah didaftarkan layout (cbt_admin) — lengkap dengan
   show() dan penutup ESC. Halaman ini dulu memanggil Alpine.store() ulang, dan store
   penggantinya tidak punya show(): komponen lain yang memanggil $store.modals.show()
   di layar ini mati diam-diam. */
@php
    // URL aksi dari nama rute, bukan rakitan string dari prefix /cbt — dulu
    // variabel prefix inilah yang membuat semua AJAX mati saat prefix rute berubah.
    // Rute ber-{id} memakai placeholder __ID__ yang diisi lewat aksiId().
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

/* Toast: pakai helper global cbtToast() yang dimuat layout.
   (File show.toast.js tidak pernah dimuat, jadi showSuccessToast/showDangerToast
    tidak pernah terdefinisi dan memicu ReferenceError.) */
function showSuccessToast(msg) { if (window.cbtToast) cbtToast('success', msg); else console.log(msg); }
function showDangerToast(msg)   { if (window.cbtToast) cbtToast('error', msg);   else console.log(msg); }

/* ── Escape HTML (komentar & balasan berasal dari input user) ── */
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
    var avatar = '<div class="comment-avatar mr-2">' + esc((c.nama_guru || 'A').charAt(0).toUpperCase()) + '</div>';
    var replyBtn = isPengawas ? '' :
        '<button class="ml-2 inline-flex items-center gap-1 text-xs text-slate-500 transition hover:text-primary-600" ' +
        'onclick="openBalasan(' + c.id_comment + ')" aria-label="Balas komentar ini">' +
        '<i class="bi bi-reply"></i> Balas</button>';

    var repliesHtml = '';
    if (c.replies && c.replies.length > 0) {
        c.replies.forEach(function (r) { repliesHtml += renderReply(r); });
    }

    return '' +
    '<div class="flex mb-2" id="comment-' + c.id_comment + '">' +
        avatar +
        '<div class="min-w-0 flex-1">' +
            '<div class="rounded-xl border border-line bg-surface p-2">' +
                '<span class="font-bold text-[0.875em] comment-text">' + esc(c.nama_guru || 'Admin') + '</span>' +
                '<p class="mb-0 text-[0.875em] comment-text">' + esc(c.text) + '</p>' +
            '</div>' +
            '<div class="mt-1 flex items-center gap-2">' +
                '<span class="text-xs text-slate-500">' + createTime(c.tanggal) + '</span>' +
                replyBtn +
            '</div>' +
            '<div class="replies-container pl-3">' + repliesHtml + '</div>' +
        '</div>' +
    '</div>';
}

function renderReply(r) {
    var avatar = '<div class="comment-avatar comment-avatar-sm mr-2">' +
        esc((r.nama_guru || 'A').charAt(0).toUpperCase()) + '</div>';
    return '' +
    '<div class="mt-1 mb-1 flex" id="reply-' + (r.id_balasan || r.id) + '">' +
        avatar +
        '<div class="min-w-0 flex-1">' +
            '<div class="rounded-xl border border-line bg-surface p-2">' +
                '<span class="font-bold text-[0.875em]">' + esc(r.nama_guru || 'Admin') + '</span>' +
                '<p class="mb-0 text-[0.875em]">' + esc(r.text) + '</p>' +
            '</div>' +
            '<span class="text-xs text-slate-500">' + createTime(r.tanggal) + '</span>' +
        '</div>' +
    '</div>';
}

/* ── Ambil komentar ── */
function getComments(idPost) {
    $('#loading' + idPost).removeClass('hidden');
    $('#loadmore' + idPost).hide();
    $.get(AKSI.getComments, { id_post: idPost }, function (res) {
        $('#loading' + idPost).addClass('hidden');
        if (res.status) {
            addComments(idPost, res.data, true);
        }
    }, 'json').fail(function (xhr) {
        $('#loading' + idPost).addClass('hidden');
        if (xhr.status === 403) showDangerToast('Anda tidak berhak melihat komentar pengumuman ini.');
    });
}

function addComments(idPost, comments, replace) {
    var $container = $('#konten' + idPost);
    if (replace) $container.empty();
    $('#empty-comment-' + idPost).hide();
    comments.forEach(function (c) { $container.append(renderComment(c)); });
    var $label = $('#trigger' + idPost).find('.comment-count-label');
    var nextCount = replace ? comments.length : ((parseInt($label.attr('data-count'), 10) || 0) + comments.length);
    $label.attr('data-count', nextCount).text(nextCount + ' Komentar');
}

function addReplies(idComment, replies, replace) {
    var $container = $('#comment-' + idComment + ' .replies-container');
    if (replace) $container.empty();
    replies.forEach(function (r) { $container.append(renderReply(r)); });
}

/* ── Like pengumuman ── */
window.togglePostLike = function (idPost) {
    $.post(AKSI.toggleLike, { _token: CSRF_TOKEN, id_post: idPost }, function (res) {
        if (res.status && res.data) {
            var liked = !!res.data.liked;
            $('#like-count-' + idPost).text(res.data.count);
            $('#like-icon-' + idPost)
                .toggleClass('bi-heart-fill', liked)
                .toggleClass('bi-heart', !liked);
            $('#like-btn-' + idPost)
                .toggleClass('text-rose-600', liked)
                .toggleClass('text-ink-muted', !liked);
        }
    }, 'json').fail(function () {
        showDangerToast('Gagal memproses suka.');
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
function tambahPost() {
    $('#id-post-pengumuman').val('');
    $('#text-pengumuman').val('');
    setKepadaValues([]);
    $('#pengumumanLabel').html('<i class="bi bi-megaphone text-primary-600"></i>Tulis Pengumuman');
    $('#btn-submit-pengumuman span').text('Kirim');
    Alpine.store('modals').show('#pengumumanModal');
}

function editPost(id) {
    $.get(aksiId('show', id), function (res) {
        if (res.status) {
            var p = res.data;
            $('#id-post-pengumuman').val(p.id);
            $('#text-pengumuman').val(p.body);
            setKepadaValues(p.audience || []);
            $('#pengumumanLabel').html('<i class="bi bi-pencil text-amber-500"></i>Edit Pengumuman');
            $('#btn-submit-pengumuman span').text('Perbarui');
            Alpine.store('modals').show('#pengumumanModal');
        }
    }, 'json').fail(function () {
        showDangerToast('Gagal memuat data pengumuman.');
    });
}

async function hapusPost(id) {
    var ok = window.cbtConfirm
        ? await cbtConfirm('Komentar & suka pada pengumuman ini ikut terhapus. Data tidak dapat dikembalikan!', {
            title: 'Hapus Pengumuman?',
            icon: 'warning',
            okText: 'Ya, Hapus!'
        })
        : confirm('Hapus pengumuman ini?');
    if (!ok) return;

    $.ajax({
        url: aksiId('destroy', id),
        type: 'DELETE',
        data: { _token: CSRF_TOKEN },
        success: function (res) {
            if (res.status) {
                showSuccessToast(res.message);
                $('#parent' + id).closest('.post-card').fadeOut(350, function () { $(this).remove(); });
            } else {
                showDangerToast(res.message);
            }
        },
        error: function (xhr) {
            showDangerToast((xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menghapus pengumuman.');
        }
    });
}

/* ── Submit form pengumuman ── */
$('#formpengumuman').on('submit', function (e) {
    e.preventDefault();
    var $form  = $(this);
    var idPost = $('#id-post-pengumuman').val();
    var isEdit = idPost !== '';
    var url    = isEdit ? aksiId('update', idPost) : AKSI.store;
    var method = isEdit ? 'PUT' : 'POST';

    if (document.querySelectorAll('#kepada-picker .kepada-chk:checked').length === 0) {
        showDangerToast('Pilih minimal satu penerima (Kepada).');
        return;
    }

    $('#btn-submit-pengumuman').prop('disabled', true)
        .html('<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Mengirim...');

    $.ajax({
        url: url, type: method, data: $form.serialize(), dataType: 'json',
        success: function (res) {
            if (res.status) {
                showSuccessToast(res.message);
                setTimeout(function () { location.reload(); }, 800);
            } else {
                showDangerToast(res.message || 'Gagal');
            }
        },
        error: function (xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan saat menyimpan.';
            showDangerToast(msg);
        },
        complete: function () {
            $('#btn-submit-pengumuman').prop('disabled', false)
                .html('<i class="bi bi-send-fill"></i> <span>' + (isEdit ? 'Perbarui' : 'Kirim') + '</span>');
        }
    });
});

/* ── Submit komentar ── */
$('#komentar').on('submit', function (e) {
    e.preventDefault();
    var $form  = $(this);
    var idPost = $form.find('#id-post').val();
    $.ajax({
        url: AKSI.komentar,
        type: 'POST',
        data: $form.serialize(),
        dataType: 'json',
        beforeSend: function () {
            $form.find('button[type="submit"]').prop('disabled', true)
                .html('<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Mengirim...');
        },
        success: function (res) {
            if (res.status) {
                $('#empty-comment-' + idPost).hide();
                addComments(idPost, [res.data], false);
                Alpine.store('modals').hide();
                $form[0].reset();
                showSuccessToast('Komentar berhasil ditambahkan');
            } else {
                showDangerToast(res.message || 'Gagal');
            }
        },
        error: function (xhr) {
            showDangerToast((xhr.responseJSON && xhr.responseJSON.message) || 'Gagal mengirim komentar.');
        },
        complete: function () {
            $form.find('button[type="submit"]').prop('disabled', false)
                .html('<i class="bi bi-send"></i> Kirim');
        }
    });
});

/* ── Submit balasan ── */
$('#balasan').on('submit', function (e) {
    e.preventDefault();
    var $form     = $(this);
    var idComment = $form.find('#id-comment').val();
    $.ajax({
        url: AKSI.balasan,
        type: 'POST',
        data: $form.serialize(),
        dataType: 'json',
        beforeSend: function () {
            $form.find('button[type="submit"]').prop('disabled', true)
                .html('<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Mengirim...');
        },
        success: function (res) {
            if (res.status) {
                addReplies(idComment, [res.data], false);
                Alpine.store('modals').hide();
                $form[0].reset();
                showSuccessToast('Balasan berhasil ditambahkan');
            } else {
                showDangerToast(res.message || 'Gagal');
            }
        },
        error: function (xhr) {
            showDangerToast((xhr.responseJSON && xhr.responseJSON.message) || 'Gagal mengirim balasan.');
        },
        complete: function () {
            $form.find('button[type="submit"]').prop('disabled', false)
                .html('<i class="bi bi-reply"></i> Balas');
        }
    });
});

/* ── Modal komentar / balasan ── */
window.openKomentar = function (idPost) {
    document.getElementById('id-post').value = idPost;
    Alpine.store('modals').show('#komentarModal');
};
window.openBalasan = function (idComment) {
    document.getElementById('id-comment').value = idComment;
    Alpine.store('modals').show('#balasanModal');
};

/* ── Tribute.js @mention ──
   tribute.min.js adalah salinan lokal (plugins/tributejs). Tanpa penjaga ini,
   satu berkas yang gagal dimuat melempar ReferenceError di tengah blok <script>
   dan MEMATIKAN seluruh sisanya
   — termasuk window.toggleComments di bawah, jadi tombol "N Komentar" ikut mati
   dan komentar tidak bisa dibuka sama sekali. Mention adalah kemewahan; laci
   komentar bukan. */
@if(!$isPengawas)
if (typeof Tribute === 'function') {
    var mentionTribute = new Tribute({
        trigger: '@',
        values: function (text, cb) {
            $.get(AKSI.searchUsers, { query: text }, function (res) {
                cb(res.data || []);
            }, 'json');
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
    if (open && $('#konten' + idPost).children().length === 0) {
        getComments(idPost);
    }
};
</script>
@endpush
