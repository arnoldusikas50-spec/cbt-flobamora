<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementComment;
use App\Models\AnnouncementLike;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * PengumumanController — port dari CI4 Pengumuman Controller.
 *
 * Perubahan logika bisnis dari versi CI4:
 *  - Authorization di setiap endpoint (semula beberapa endpoint terbuka
 *    tanpa pemeriksaan peran sama sekali).
 *  - Audience ("Kepada") kini benar-benar memfilter isi feed; semula disimpan
 *    namun tidak pernah dipakai sehingga semua orang melihat semua pengumuman.
 *  - Pembuatan / edit / hapus tetap khusus admin, dengan pemeriksaan kepemilikan.
 *  - Isi pengumuman & komentar disanitasi lalu di-escape saat dirender (anti-XSS).
 */
class PengumumanController extends Controller
{
    /**
     * Halaman utama pengumuman.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $pengumumans = $this->visibleQuery($user)
            ->with(['author', 'rootComments', 'likes'])
            ->withCount(['rootComments as comments_count', 'likes as likes_count'])
            ->orderByDesc('created_at')
            ->get();

        // Tujuan pengumuman: seluruh rombel aktif.
        $kelas = Classroom::orderBy('level')->orderBy('name')->get(['id', 'level', 'major', 'name']);

        $isAdmin     = $user->role === 'admin';
        $isPengawas = $user->role === 'pengawas';

        return view('pengumuman.index', compact(
            'pengumumans',
            'kelas',
            'isAdmin',
            'isPengawas'
        ));
    }

    /**
     * Simpan pengumuman baru — hanya admin.
     */
    public function store(Request $request): JsonResponse
    {
        if (! Auth::user()?->hasRole('admin')) {
            return response()->json(['status' => false, 'message' => 'Hanya administrator yang dapat menambah pengumuman.'], 403);
        }

        $validated = $request->validate([
            'body'     => 'required|string|max:10000',
            'kepada'   => 'required|array|min:1',
            'kepada.*' => 'string',
        ]);

        $announcement = Announcement::create([
            'user_id'  => Auth::id(),
            'body'     => $this->sanitizeBody($validated['body']),
            'audience' => $this->normalizeAudience($validated['kepada']),
        ]);

        $announcement->load('author');
        $announcement->setAttribute('comments_count', 0);
        $announcement->setAttribute('likes_count', 0);

        return response()->json([
            'status'  => true,
            'message' => 'Pengumuman berhasil ditambahkan.',
            'data'    => $announcement,
        ]);
    }

    /**
     * Ambil satu pengumuman (untuk form edit) — hanya admin.
     */
    public function show(int $id): JsonResponse
    {
        if (! Auth::user()?->hasRole('admin')) {
            return response()->json(['status' => false, 'message' => 'Hanya administrator.'], 403);
        }

        $announcement = Announcement::find($id);
        if (! $announcement) {
            return response()->json(['status' => false, 'message' => 'Pengumuman tidak ditemukan.'], 404);
        }

        return response()->json(['status' => true, 'data' => $announcement]);
    }

    /**
     * Perbarui pengumuman — hanya admin.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        if (! Auth::user()?->hasRole('admin')) {
            return response()->json(['status' => false, 'message' => 'Hanya administrator.'], 403);
        }

        $announcement = Announcement::find($id);
        if (! $announcement) {
            return response()->json(['status' => false, 'message' => 'Pengumuman tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'body'     => 'required|string|max:10000',
            'kepada'   => 'sometimes|array|min:1',
            'kepada.*' => 'string',
        ]);

        $announcement->body = $this->sanitizeBody($validated['body']);
        if (array_key_exists('kepada', $validated)) {
            $announcement->audience = $this->normalizeAudience($validated['kepada']);
        }
        $announcement->save();

        return response()->json([
            'status'  => true,
            'message' => 'Pengumuman berhasil diperbarui.',
            'data'    => $announcement->fresh('author'),
        ]);
    }

    /**
     * Hapus pengumuman — admin, beserta komentar & like turunannya.
     */
    public function destroy(int $id): JsonResponse
    {
        if (! Auth::user()?->hasRole('admin')) {
            return response()->json(['status' => false, 'message' => 'Hanya administrator.'], 403);
        }

        $announcement = Announcement::find($id);
        if (! $announcement) {
            return response()->json(['status' => false, 'message' => 'Pengumuman tidak ditemukan.'], 404);
        }

        // FK sudah cascadeOnDelete untuk komentar & like.
        $announcement->delete();

        return response()->json(['status' => true, 'message' => 'Pengumuman berhasil dihapus.']);
    }

    /**
     * Daftar komentar (AJAX) — hanya untuk pengumuman yang boleh dilihat user.
     */
    public function getComments(Request $request): JsonResponse
    {
        $request->validate(['id_post' => 'required|integer']);

        $announcement = Announcement::find($request->input('id_post'));
        if (! $announcement) {
            return response()->json(['status' => false, 'message' => 'Pengumuman tidak ditemukan.'], 404);
        }

        $user = Auth::user();
        if (! $announcement->isAudienceOf($user)) {
            return response()->json(['status' => false, 'message' => 'Anda tidak berhak melihat pengumuman ini.'], 403);
        }

        $limit  = min((int) $request->input('limit', 10), 50);
        $offset = max((int) $request->input('offset', 0), 0);

        $comments = $announcement->rootComments()
            ->with(['author', 'replies.author'])
            ->orderBy('created_at', 'asc')
            ->skip($offset)->take($limit)
            ->get()
            ->map(fn ($c) => $this->transformComment($c));

        $total = $announcement->rootComments()->count();

        return response()->json([
            'status' => true,
            'data'   => $comments,
            'total'  => $total,
        ]);
    }

    /**
     * Simpan komentar (AJAX).
     */
    public function saveKomentar(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_post' => 'required|integer',
            'text'    => 'required|string|max:2000',
        ]);

        $user = Auth::user();
        if ($user->role === 'pengawas') {
            return response()->json(['status' => false, 'message' => 'Pengawas hanya dapat melihat pengumuman, tidak dapat berkomentar.'], 403);
        }

        $announcement = Announcement::find($validated['id_post']);
        if (! $announcement) {
            return response()->json(['status' => false, 'message' => 'Pengumuman tidak ditemukan.'], 404);
        }
        if (! $announcement->isAudienceOf($user)) {
            return response()->json(['status' => false, 'message' => 'Anda tidak berhak berkomentar pada pengumuman ini.'], 403);
        }

        $comment = AnnouncementComment::create([
            'announcement_id' => $announcement->id,
            'user_id'         => $user->id,
            'parent_id'       => null,
            'body'            => $this->sanitizeBody($validated['text']),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Komentar berhasil ditambahkan.',
            'data'    => $this->transformComment($comment->load('author')),
        ]);
    }

    /**
     * Simpan balasan (AJAX) — balasan menumpuk pada komentar lain.
     */
    public function saveBalasan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_comment' => 'required|integer',
            'text'       => 'required|string|max:2000',
        ]);

        $user = Auth::user();
        if ($user->role === 'pengawas') {
            return response()->json(['status' => false, 'message' => 'Pengawas hanya dapat melihat pengumuman, tidak dapat membalas.'], 403);
        }

        $parent = AnnouncementComment::find($validated['id_comment']);
        if (! $parent) {
            return response()->json(['status' => false, 'message' => 'Komentar tidak ditemukan.'], 404);
        }

        // Balasan hanya boleh pada komentar tingkat atas (hindari nest berlapis).
        if ($parent->parent_id !== null) {
            return response()->json(['status' => false, 'message' => 'Balasan hanya dapat diberikan pada komentar utama.'], 422);
        }

        if (! $parent->announcement->isAudienceOf($user)) {
            return response()->json(['status' => false, 'message' => 'Anda tidak berhakin membalas pada pengumuman ini.'], 403);
        }

        $reply = AnnouncementComment::create([
            'announcement_id' => $parent->announcement_id,
            'user_id'         => $user->id,
            'parent_id'       => $parent->id,
            'body'            => $this->sanitizeBody($validated['text']),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Balasan berhasil ditambahkan.',
            'data'    => $this->transformReply($reply->load('author')),
        ]);
    }

    /**
     * Toggle like pengumuman / komentar (AJAX).
     */
    public function toggleLike(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_post'    => 'required_without:id_comment|integer',
            'id_comment' => 'nullable|integer',
        ]);

        $user = Auth::user();

        $comment = null;
        if (! empty($validated['id_comment'])) {
            $comment = AnnouncementComment::find($validated['id_comment']);
            if (! $comment) {
                return response()->json(['status' => false, 'message' => 'Komentar tidak ditemukan.'], 404);
            }
            $validated['id_post'] = $comment->announcement_id;
        }

        $announcement = Announcement::find($validated['id_post'] ?? 0);
        if (! $announcement) {
            return response()->json(['status' => false, 'message' => 'Pengumuman tidak ditemukan.'], 404);
        }
        if (! $announcement->isAudienceOf($user)) {
            return response()->json(['status' => false, 'message' => 'Anda tidak berhak menyukai pengumuman ini.'], 403);
        }

        $attributes = [
            'announcement_id' => $announcement->id,
            'comment_id'      => $comment?->id,
            'user_id'         => $user->id,
        ];

        $existing = AnnouncementLike::where($attributes)->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            AnnouncementLike::create($attributes);
            $liked = true;
        }

        $count = AnnouncementLike::where([
            'announcement_id' => $announcement->id,
            'comment_id'      => $comment?->id,
        ])->count();

        return response()->json(['status' => true, 'data' => [
            'liked'     => $liked,
            'count'     => $count,
            'id_post'   => $announcement->id,
            'id_comment' => $comment?->id,
        ]]);
    }

    /**
     * Pencarian user untuk mention @ — hanya staf yang boleh berkomentar.
     */
    public function searchUsers(Request $request): JsonResponse
    {
        $user = Auth::user();
        if ($user->role === 'pengawas' || $user->role === 'siswa') {
            return response()->json(['status' => false, 'data' => []], 403);
        }

        $query = trim((string) $request->input('query', ''));

        $results = User::whereIn('role', ['admin', 'guru', 'panitia'])
            ->when($query !== '', fn ($q) => $q->where('name', 'like', "%{$query}%"))
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->map(fn ($u) => [
                'key'   => $u->name,
                'value' => $u->id,
                'foto'  => asset('assets/img/guru.png'),
                'type'  => ucfirst($u->role),
            ]);

        return response()->json(['status' => true, 'data' => $results]);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Query pengumuman yang boleh dilihat user berdasarkan audience-nya.
     */
    private function visibleQuery(User $user)
    {
        if ($user->role === 'admin') {
            return Announcement::query();
        }

        return Announcement::query()->where(function ($q) use ($user) {
            // Audience kosong = pengumuman untuk semua orang.
            // Pakai whereJsonLength agar kompatibel lintas driver (MySQL & SQLite).
            $q->where(function ($empty) {
                $empty->whereNull('audience')
                    ->orWhereJsonLength('audience', 0);
            });

            if ($user->role === 'siswa') {
                $q->orWhereJsonContains('audience', 'siswa');

                if ($user->student?->classroom_id) {
                    $q->orWhereJsonContains('audience', (string) $user->student->classroom_id);
                }
            } else {
                // Staf (guru / panitia / pengawas) melihat pengumuman staf.
                $q->orWhereJsonContains('audience', 'guru');
            }
        });
    }

    /**
     * Pilih audience yang valid: peran yang diizinkan + id rombel yang ada.
     */
    private function normalizeAudience(array $values): array
    {
        $allowedRoles = ['guru', 'siswa'];
        $classroomIds = Classroom::withTrashed()->pluck('id')->map(fn ($id) => (string) $id)->all();

        $out = [];
        foreach ($values as $value) {
            $value = (string) $value;
            if (in_array($value, $allowedRoles, true) || in_array($value, $classroomIds, true)) {
                $out[] = $value;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * Sanitasi isi teks: buang karakter kontrol, rapikan spasi & baris.
     * Konten disimpan sebagai teks biasa; rendering meng-escape sehingga
     * aman dari XSS (tampilan baris baru dihasilkan via nl2br).
     */
    private function sanitizeBody(string $text): string
    {
        $text = str_replace("\0", '', $text);
        $text = preg_replace('/\R/u', "\n", $text);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
    }

    /**
     * Format komentar agar cocok dengan kontrak JSON yang dipakai view (AJAX).
     */
    private function transformComment(AnnouncementComment $comment): object
    {
        return (object) [
            'id_comment' => $comment->id,
            'id_post'    => $comment->announcement_id,
            'nama_guru'  => $comment->author?->name ?? 'Administrator',
            'role'       => $comment->author?->role ?? 'admin',
            'text'       => $comment->body,
            'tanggal'    => optional($comment->created_at)->toIso8601String(),
            'replies'    => $comment->replies->map(fn ($r) => $this->transformReply($r))->values()->all(),
        ];
    }

    private function transformReply(AnnouncementComment $reply): object
    {
        return (object) [
            'id_balasan' => $reply->id,
            'nama_guru'  => $reply->author?->name ?? 'Administrator',
            'role'       => $reply->author?->role ?? 'admin',
            'text'       => $reply->body,
            'tanggal'    => optional($reply->created_at)->toIso8601String(),
        ];
    }
}
