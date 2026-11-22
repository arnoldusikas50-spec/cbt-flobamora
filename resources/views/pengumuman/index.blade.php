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
    /* Tribute.js @Mention Styling — kulit penuh, jadi CSS bawaan CDN tidak dimuat.
       max-width & .no-match dulu diwarisi dari tribute.css; tanpa keduanya daftar
       mention bisa melebar tak tentu dan baris "tidak ada yang cocok" tetap terasa
       seperti bisa diklik. */
    .tribute-container {
        position: absolute; top: 100%; left: 0; z-index: 9999;
        background: #fff; border: 1px solid #ddd; border-radius: 12px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.12); max-height: 280px;
        overflow-y: auto; min-width: 260px; max-width: 320px;
    }
    .tribute-container ul { list-style: none; margin: 0; padding: 8px 0; }
    .tribute-container li { padding: 8px 16px; cursor: pointer; transition: background .15s; }
    .tribute-container li:hover, .tribute-container li.highlight {
        background: linear-gradient(135deg, #f0f8ff 0%, #e6f2ff 100%);
    }
    .tribute-container li.no-match { cursor: default; }
    .comment-text .mention { color: #1877f2; font-weight: 600; }

    .post-card { border: 1px solid #ebedf2; border-radius: 12px; overflow: hidden; }
    .post-author-avatar {
        width: 45px; height: 45px; border-radius: 50%;
        background: #16a34a; color: #fff;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 1.2rem; flex-shrink: 0;
    }
    .comment-avatar {
        width: 36px; height: 36px; border-radius: 50%;
        background: #2563eb; color: #fff;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.85rem; font-weight: 700; flex-shrink: 0;
    }
    /* Avatar balasan lebih kecil. Aturan sendiri, bukan style="…": dua-duanya selector
       satu kelas, jadi w-7/h-7 dari Tailwind bisa kalah atau menang tergantung urutan
       stylesheet — dan urutan itu bukan hak halaman ini untuk diasumsikan. */
    .comment-avatar-sm { width: 28px; height: 28px; font-size: 0.7rem; }
</style>
@endsection

@section('content')
@php
    $inp = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $inpArea = 'w-full resize-none rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $lbl = 'mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600';
    $help = 'mt-1 text-xs text-slate-500';
    $btnBase = 'inline-flex items-center justify-center gap-1.5 rounded-lg text-sm font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary-600 px-4 py-2 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnGhost = $btnBase.' border border-slate-300 bg-white px-4 py-2 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400';
    $btnSky = $btnBase.' bg-sky-600 px-4 py-2 text-white shadow-sm hover:bg-sky-700 focus-visible:ring-sky-500';
    $iconBtn = 'inline-flex h-8 w-8 items-center justify-center rounded-lg border transition focus:outline-none focus-visible:ring-2';
    $iconWarn = $iconBtn.' border-amber-300 text-amber-600 hover:bg-amber-500 hover:text-white focus-visible:ring-amber-400';
    $iconDanger = $iconBtn.' border-red-300 text-red-600 hover:bg-red-600 hover:text-white focus-visible:ring-red-400';
    $linkBtn = 'inline-flex items-center gap-1 font-bold text-primary-600 transition hover:text-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500';
    $linkMuted = 'inline-flex items-center gap-1 text-slate-500 transition hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400';
    $modalOverlay = 'fixed inset-0 z-[1055] flex items-start justify-center overflow-y-auto bg-slate-900/55 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl';
    $modalHead = 'flex items-start justify-between gap-3 border-b border-slate-200 bg-slate-50/90 px-4 py-3';
    $modalTitle = 'flex items-center gap-2 text-sm font-bold text-slate-800';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition hover:bg-slate-200/70 focus:outline-none focus-visible:ring-2';
    $modalBody = 'p-4';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-4 py-3';
@endphp

<div class="fade-in-up">

    {{-- ── Panel Pengumuman ──────────────────────────────────────────────── --}}
    <x-admin::card padding="p-0">
        <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
            <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                <i class="bi bi-megaphone"></i> Daftar Pengumuman
            </h4>
        </div>

        <div class="p-4">
            @forelse($pengumumans as $p)
            @php
                $labels = $p->audienceLabels();
            @endphp
            <div class="post-card fade-in-up mb-4 bg-white shadow-sm" id="card-{{ $p->id }}">
                <div id="parent{{ $p->id }}">

                    {{-- Header post --}}
                    <div class="flex items-center gap-2 border-b border-slate-200 bg-slate-50 p-3">
                        <div class="flex min-w-0 flex-1 items-center">
                            <div class="post-author-avatar mr-3">
                                {{ strtoupper(substr($p->author?->name ?? 'A', 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <span class="block truncate font-bold">{{ $p->author?->name ?? 'Administrator' }}</span>
                                <small class="text-xs text-slate-500">
                                    {{ $p->created_at?->format('D, d M Y H:i') }}
                                    <span class="mx-1">·</span>
                                    {{ ucfirst($p->author?->role ?? 'admin') }}
                                </small>
                            </div>
                        </div>

                        {{-- Audience badge --}}
                        <div class="mr-2 flex flex-wrap justify-end gap-1" aria-label="Tujuan pengumuman">
                            @forelse($labels as $label)
                                <x-admin::badge variant="primary" class="text-[0.65rem]">{{ $label }}</x-admin::badge>
                            @empty
                                <x-admin::badge variant="secondary" class="text-[0.65rem]">Semua Warga</x-admin::badge>
                            @endforelse
                        </div>

                        @if($isAdmin)
                        <div class="ml-auto flex gap-1">
                            <button type="button" class="{{ $iconWarn }}"
                                    onclick="editPost({{ $p->id }})" title="Edit pengumuman"
                                    aria-label="Edit pengumuman">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button type="button" class="{{ $iconDanger }}"
                                    onclick="hapusPost({{ $p->id }})" title="Hapus pengumuman"
                                    aria-label="Hapus pengumuman">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                        @endif
                    </div>

                    {{-- Isi post (plain text, di-escape lalu nl2br) --}}
                    <div class="whitespace-pre-wrap p-4 text-justify">{{ $p->body }}</div>

                    {{-- Footer: komentar --}}
                    <div class="border-t border-slate-200 bg-white p-2">
                        <div class="flex items-center justify-between">
                            @if(!$isPengawas)
                            <button type="button" class="{{ $linkBtn }}"
                                    data-id="{{ $p->id }}"
                                    onclick="openKomentar({{ $p->id }})"
                                    aria-label="Tulis komentar pada pengumuman ini">
                                <i class="bi bi-reply"></i>
                                <span class="text-sm">Tulis Komentar</span>
                            </button>
                            @else
                            <div></div>
                            @endif
                            <button type="button" id="trigger{{ $p->id }}"
                                    class="{{ $linkMuted }}"
                                    aria-expanded="false" aria-controls="collapse-{{ $p->id }}"
                                    onclick="toggleComments({{ $p->id }})">
                                <span class="text-sm">{{ $p->comments_count }} Komentar</span>
                                <i class="bi bi-chat-left-text"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Collapse komentar --}}
                    <div id="collapse-{{ $p->id }}" class="bg-slate-50"
                         x-show="$store.collapse.isOpen('{{ $p->id }}')" x-cloak x-transition
                         data-id="{{ $p->id }}">
                        <div id="loading{{ $p->id }}" class="hidden p-3 text-center">
                            <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-primary-600 border-t-transparent"
                                  role="status" aria-label="Memuat komentar"></span>
                        </div>
                        <div id="konten{{ $p->id }}" class="p-3"></div>
                        @if($p->comments_count == 0)
                        <div id="empty-comment-{{ $p->id }}" class="p-3 text-center text-sm text-slate-500">
                            Belum ada komentar
                        </div>
                        @else
                        <div id="loadmore{{ $p->id }}"
                             onclick="getComments({{ $p->id }})"
                             class="mb-2 cursor-pointer p-2 text-center"
                             role="button" tabindex="0">
                            <small class="text-xs font-bold text-primary-600">
                                Lihat komentar lainnya <i class="bi bi-chevron-down"></i>
                            </small>
                        </div>
                        @endif
                    </div>

                </div>
            </div>
            @empty
            <div class="empty-state">
                <i class="bi bi-megaphone"></i>
                <p>Belum ada pengumuman yang ditujukan untuk Anda.</p>
                @if($isAdmin)
                <button class="mt-2 inline-flex items-center gap-1 rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                        onclick="tambahPost()">
                    <i class="bi bi-plus"></i> Buat Pengumuman Pertama
                </button>
                @endif
            </div>
            @endforelse
        </div>
    </x-admin::card>

</div>

{{-- ============================================================
     Modal Tulis/Edit Pengumuman (admin only)
     ============================================================ --}}
@if($isAdmin)
<div id="pengumumanModal" role="dialog" aria-modal="true" aria-labelledby="pengumumanLabel" tabindex="-1"
     x-show="$store.modals.open === '#pengumumanModal'" x-cloak x-transition.opacity
     class="{{ $modalOverlay }}"
     @click.self="$store.modals.hide()">
    <div class="{{ $modalPanel }} my-8 max-w-[760px]">
        <div class="{{ $modalHead }}">
            <h5 class="{{ $modalTitle }}" id="pengumumanLabel">
                <i class="bi bi-megaphone text-primary-600"></i>Tulis Info/Pengumuman
            </h5>
            <button type="button" class="{{ $modalClose }} text-slate-500 hover:text-slate-800" @click="$store.modals.hide()" aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <form id="formpengumuman">
            @csrf
            <div class="{{ $modalBody }}">
                <input type="hidden" id="id-post-pengumuman" name="id_post" value="">
                <div class="mb-3">
                    <label for="opsi-kepada" class="{{ $lbl }}">Kepada <span class="text-red-600">*</span></label>
                    <select id="opsi-kepada" name="kepada[]" class="{{ $inp }}" multiple required
                            aria-describedby="kepada-help">
                        <option value="guru">Semua Guru</option>
                        <option value="siswa">Semua Siswa</option>
                        @foreach($kelas as $k)
                        <option value="{{ $k->id }}">{{ $k->name }} (Kelas {{ $k->level }})</option>
                        @endforeach
                    </select>
                    <div class="{{ $help }}" id="kepada-help">Pilih satu atau lebih penerima. Tahan Ctrl/⌘ untuk memilih banyak.</div>
                </div>
                <div class="mb-3">
                    <label for="text-pengumuman" class="{{ $lbl }}">Isi Pengumuman <span class="text-red-600">*</span></label>
                    <textarea class="{{ $inp }}" id="text-pengumuman" name="body" rows="6"
                        placeholder="Tulis pengumuman di sini..." required></textarea>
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
    <div class="{{ $modalPanel }} max-w-[600px]">
        <div class="flex items-start justify-between gap-3 bg-primary-600 px-4 py-3 text-white">
            <h5 class="flex items-center gap-2 text-sm font-bold text-white" id="komentarLabel"><i class="bi bi-chat-dots"></i> Tulis Komentar</h5>
            <button type="button" class="{{ $modalClose }} text-white/80 hover:bg-white/20 hover:text-white" @click="$store.modals.hide()" aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <form id="komentar">
            @csrf
            <div class="{{ $modalBody }}">
                <input type="hidden" id="id-post" name="id_post" value="">
                <div class="flex items-start">
                    <img class="mr-3 h-12 w-12 shrink-0 rounded-full border border-slate-200 object-cover shadow-sm"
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
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">
                    <i class="bi bi-x-lg"></i> Batal
                </button>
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
    <div class="{{ $modalPanel }} max-w-[600px]">
        <div class="flex items-start justify-between gap-3 bg-sky-600 px-4 py-3 text-white">
            <h5 class="flex items-center gap-2 text-sm font-bold text-white" id="balasanLabel"><i class="bi bi-reply"></i> Tulis Balasan</h5>
            <button type="button" class="{{ $modalClose }} text-white/80 hover:bg-white/20 hover:text-white" @click="$store.modals.hide()" aria-label="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <form id="balasan">
            @csrf
            <div class="{{ $modalBody }}">
                <input type="hidden" id="id-comment" name="id_comment" value="">
                <div class="flex items-start">
                    <img class="mr-3 h-12 w-12 shrink-0 rounded-full border border-slate-200 object-cover shadow-sm"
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
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">
                    <i class="bi bi-x-lg"></i> Batal
                </button>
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
            '<div class="rounded-xl border border-slate-200 bg-white p-2">' +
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
            '<div class="rounded-xl border border-slate-200 bg-white p-2">' +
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
    $('#trigger' + idPost).find('span.text-sm').text(comments.length + ' Komentar');
}

function addReplies(idComment, replies, replace) {
    var $container = $('#comment-' + idComment + ' .replies-container');
    if (replace) $container.empty();
    replies.forEach(function (r) { $container.append(renderReply(r)); });
}

/* ── Tambah / Edit Post ── */
function tambahPost() {
    $('#id-post-pengumuman').val('');
    $('#text-pengumuman').val('');
    $('#opsi-kepada').val(null);
    $('#pengumumanLabel').html('<i class="bi bi-megaphone mr-2 text-primary-600"></i>Tulis Pengumuman');
    $('#btn-submit-pengumuman span').text('Kirim');
    Alpine.store('modals').show('#pengumumanModal');
}

function editPost(id) {
    $.get(aksiId('show', id), function (res) {
        if (res.status) {
            var p = res.data;
            $('#id-post-pengumuman').val(p.id);
            $('#text-pengumuman').val(p.body);
            $('#opsi-kepada').val(p.audience || []);
            $('#pengumumanLabel').html('<i class="bi bi-pencil mr-2 text-amber-500"></i>Edit Pengumuman');
            $('#btn-submit-pengumuman span').text('Perbarui');
            Alpine.store('modals').show('#pengumumanModal');
        }
    }, 'json').fail(function () {
        showDangerToast('Gagal memuat data pengumuman.');
    });
}

function hapusPost(id) {
    Swal.fire({
        title: 'Hapus Pengumuman?',
        text: 'Komentar & like pada pengumuman ini ikut terhapus. Data tidak dapat dikembalikan!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
    }).then(function (result) {
        if (!result.isConfirmed) return;
        $.ajax({
            url: aksiId('destroy', id),
            type: 'DELETE',
            data: { _token: CSRF_TOKEN },
            success: function (res) {
                if (res.status) {
                    showSuccessToast(res.message);
                    $('#parent' + id).closest('.post-card').fadeOut(400, function () { $(this).remove(); });
                } else {
                    showDangerToast(res.message);
                }
            },
            error: function (xhr) {
                showDangerToast((xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menghapus pengumuman.');
            }
        });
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

    if (!$('#opsi-kepada').val() || $('#opsi-kepada').val().length === 0) {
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
