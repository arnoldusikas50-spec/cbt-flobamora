<?php

namespace App\Http\Controllers;

use App\Actions\Praktik\CatatAktivitasPraktikAction;
use App\Actions\Praktik\HapusBerkasPraktikAction;
use App\Actions\Praktik\MulaiPraktikAction;
use App\Actions\Praktik\SimpanDraftPraktikAction;
use App\Actions\Praktik\SubmitPraktikAction;
use App\Actions\Praktik\UnggahBerkasPraktikAction;
use App\Http\Controllers\Concerns\ResolvesStudent;
use App\Http\Requests\Praktik\CatatAktivitasPraktikRequest;
use App\Http\Requests\Praktik\PraktikJawabanRequest;
use App\Models\Praktik;
use App\Models\PraktikFile;
use App\Models\PraktikHasil;
use App\Services\PraktikBerkasService;
use App\Services\PraktikKetersediaanService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Alur siswa ujian praktik (port Frontend\CbtPraktikSiswa CI4).
 *
 * Sisi guru/admin modul ini sudah lebih dulu dipindahkan, tetapi tidak ada satu pun jalur
 * yang menulis cbt_praktik_hasil — siswa tidak bisa mengumpulkan apa pun dan guru menilai
 * tabel kosong. Di port ini CI4 yang memercayai hasil POST (praktik_id/hasil_id bebas,
 * tipe aktivitas bebas, batasan_file mentah) diganti pemeriksaan kepemilikan di setiap aksi.
 */
class PraktikSiswaController extends Controller
{
    use ResolvesStudent;

    public function __construct(
        private readonly PraktikKetersediaanService $ketersediaan,
        private readonly PraktikBerkasService $batasBerkas,
        private readonly MulaiPraktikAction $mulai,
        private readonly SimpanDraftPraktikAction $draft,
        private readonly SubmitPraktikAction $submit,
        private readonly UnggahBerkasPraktikAction $unggah,
        private readonly HapusBerkasPraktikAction $hapusBerkas,
        private readonly CatatAktivitasPraktikAction $catat
    ) {}

    public function index(Request $request): View
    {
        return view('cbt.siswa.praktik.index', [
            'praktiks' => $this->ketersediaan->daftar($this->studentFor($request)),
        ]);
    }

    public function konfirmasi(Request $request, int $praktikId): View|RedirectResponse
    {
        $student = $this->studentFor($request);
        $praktik = $this->praktik($praktikId);
        $gerbang = $this->ketersediaan->periksa($praktik, $student);

        if (! $gerbang['available']) {
            return redirect()->route('cbt.praktik_siswa.index')->withErrors(['praktik' => $gerbang['message']]);
        }

        return view('cbt.siswa.praktik.konfirmasi', [
            'praktik' => $praktik,
            'gerbang' => $gerbang,
            'rubriks' => $praktik->rubriks()->with('levels')->get(),
        ]);
    }

    public function mulai(Request $request): JsonResponse
    {
        $request->validate(['praktik_id' => ['required', 'integer', 'exists:cbt_praktik,id']]);

        $student = $this->studentFor($request);
        $praktik = $this->praktik((int) $request->input('praktik_id'));

        try {
            $hasil = $this->mulai->execute($praktik, $student, $request->ip(), $request->userAgent());
        } catch (InvalidArgumentException $e) {
            return $this->gagal($e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Ujian dimulai',
            'redirect' => route('cbt.praktik_siswa.ujian', $praktik->id),
            'data' => ['hasil_id' => $hasil->id],
        ]);
    }

    public function ujian(Request $request, int $praktikId): View|RedirectResponse
    {
        $student = $this->studentFor($request);
        $praktik = $this->praktik($praktikId);
        $hasil = $this->ketersediaan->hasil($praktik, $student);

        if (! $hasil) {
            return redirect()->route('cbt.praktik_siswa.konfirmasi', $praktik->id);
        }

        if ($hasil->status_pengerjaan === PraktikHasil::STATUS_SELESAI) {
            return redirect()->route('cbt.praktik_siswa.hasil', $praktik->id);
        }

        $sisa = $this->ketersediaan->sisaWaktu($praktik, $hasil);

        if ($sisa === 0) {
            // Halaman tidak boleh menampilkan form yang sudah tidak bisa dikumpulkan.
            $this->submit->execute($hasil, [], true, 'waktu_habis', $request->ip(), $request->userAgent());

            return redirect()->route('cbt.praktik_siswa.index')
                ->withErrors(['praktik' => 'Waktu pengerjaan habis — jawaban disubmit otomatis.']);
        }

        return view('cbt.siswa.praktik.ujian', [
            'praktik' => $praktik,
            'hasil' => $hasil,
            'batas' => $this->batasBerkas->batas($praktik),
            'berkas' => PraktikFile::where('hasil_id', $hasil->id)->orderBy('id')->get(),
            'rubriks' => $praktik->rubriks()->with('levels')->get(),
            'sisaWaktu' => $sisa,
        ]);
    }

    public function saveDraft(PraktikJawabanRequest $request): JsonResponse
    {
        $hasil = $this->hasilMilikSiswa($request);

        try {
            $tersimpan = $this->draft->execute($hasil, $request->jawaban(), $request->ip(), $request->userAgent());
        } catch (InvalidArgumentException $e) {
            return $this->gagal($e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Draft disimpan',
            'data' => ['waktu' => $tersimpan->updated_at?->toIso8601String()],
        ]);
    }

    public function unggahBerkas(Request $request): JsonResponse
    {
        $request->validate([
            'praktik_id' => ['required', 'integer', 'exists:cbt_praktik,id'],
            'hasil_id' => ['required', 'integer', 'exists:cbt_praktik_hasil,id'],
            'berkas' => ['required', 'file'],
        ]);

        $hasil = $this->hasilMilikSiswa($request);

        try {
            $catatan = $this->unggah->execute($hasil, $request->file('berkas'), $request->ip(), $request->userAgent());
        } catch (InvalidArgumentException $e) {
            return $this->gagal($e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Berkas tersimpan',
            'data' => [
                'id' => $catatan->id,
                'nama_file' => $catatan->nama_file_asli,
                'ukuran' => $catatan->ukuran_file,
                'url' => asset($catatan->path_file),
            ],
        ]);
    }

    public function hapusBerkas(Request $request, int $fileId): JsonResponse
    {
        $file = PraktikFile::findOrFail($fileId);

        $this->pastikanMilikSiswa($request, $file->siswa_id);

        try {
            $this->hapusBerkas->execute($file, $request->ip(), $request->userAgent());
        } catch (InvalidArgumentException $e) {
            return $this->gagal($e->getMessage());
        }

        return response()->json(['success' => true, 'message' => 'Berkas dihapus']);
    }

    public function submit(PraktikJawabanRequest $request): JsonResponse
    {
        $hasil = $this->hasilMilikSiswa($request);

        try {
            $dikumpulkan = $this->submit->execute(
                $hasil,
                $request->jawaban(),
                false,
                null,
                $request->ip(),
                $request->userAgent()
            );
        } catch (InvalidArgumentException $e) {
            return $this->gagal($e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Jawaban terkumpul',
            'redirect' => route('cbt.praktik_siswa.hasil', $dikumpulkan->praktik_id),
        ]);
    }

    /**
     * Pengumpulan otomatis saat timer browser habis.
     */
    public function autoSubmit(Request $request, int $praktikId): JsonResponse
    {
        $student = $this->studentFor($request);
        $praktik = $this->praktik($praktikId);
        $hasil = $this->ketersediaan->hasil($praktik, $student);

        if (! $hasil) {
            return $this->gagal('Pengerjaan belum dimulai.');
        }

        if ($hasil->status_pengerjaan === PraktikHasil::STATUS_SELESAI) {
            return response()->json(['success' => true, 'message' => 'Jawaban sudah terkumpul']);
        }

        $dikumpulkan = $this->submit->execute($hasil, [], true, 'waktu_habis', $request->ip(), $request->userAgent());

        return response()->json([
            'success' => true,
            'message' => 'Waktu habis — jawaban disubmit otomatis',
            'redirect' => route('cbt.praktik_siswa.hasil', $dikumpulkan->praktik_id),
        ]);
    }

    public function aktivitas(CatatAktivitasPraktikRequest $request): JsonResponse
    {
        $student = $this->studentFor($request);
        $praktik = $this->praktik((int) $request->input('praktik_id'));

        try {
            $log = $this->catat->execute(
                $praktik,
                $student,
                $request->string('tipe_aktivitas')->toString(),
                (array) $request->input('detail', []),
                $request->ip(),
                $request->userAgent()
            );
        } catch (InvalidArgumentException $e) {
            return $this->gagal($e->getMessage());
        }

        return response()->json([
            'success' => true,
            'data' => ['dicatat' => $log !== null],
        ]);
    }

    /**
     * Sumber kebenaran timer — browser hanya bertanya, tidak menghitung sendiri (G7).
     */
    public function waktu(Request $request, int $praktikId): JsonResponse
    {
        $student = $this->studentFor($request);
        $praktik = $this->praktik($praktikId);
        $hasil = $this->ketersediaan->hasil($praktik, $student);

        if (! $hasil || $hasil->status_pengerjaan === PraktikHasil::STATUS_SELESAI) {
            return response()->json(['success' => false, 'ended' => true, 'message' => 'Ujian telah berakhir']);
        }

        $sisa = $this->ketersediaan->sisaWaktu($praktik, $hasil);

        if ($sisa === 0) {
            return response()->json(['success' => false, 'ended' => true, 'message' => 'Waktu habis']);
        }

        return response()->json([
            'success' => true,
            'ended' => false,
            'sisa_waktu' => $sisa,
            'warning' => $sisa !== null && $sisa <= 300,
        ]);
    }

    public function hasil(Request $request, int $praktikId): View|RedirectResponse
    {
        $student = $this->studentFor($request);
        $praktik = $this->praktik($praktikId);
        $hasil = $this->ketersediaan->hasil($praktik, $student);

        if (! $hasil || $hasil->status_pengerjaan !== PraktikHasil::STATUS_SELESAI) {
            return redirect()->route('cbt.praktik_siswa.index')
                ->withErrors(['praktik' => 'Hasil ujian belum tersedia.']);
        }

        return view('cbt.siswa.praktik.hasil', [
            'praktik' => $praktik,
            'hasil' => $hasil,
            'berkas' => PraktikFile::where('hasil_id', $hasil->id)->orderBy('id')->get(),
            'rubriks' => $praktik->rubriks()->get(),
            'rincian' => (array) ($hasil->rincian_nilai_rubrik ?? []),
        ]);
    }

    private function praktik(int $praktikId): Praktik
    {
        return Praktik::with('mapel')->findOrFail($praktikId);
    }

    private function hasilMilikSiswa(Request $request): PraktikHasil
    {
        $hasil = PraktikHasil::findOrFail((int) $request->input('hasil_id'));

        $this->pastikanMilikSiswa($request, $hasil->siswa_id);

        if ((int) $request->input('praktik_id') !== (int) $hasil->praktik_id) {
            abort(403, 'Jawaban ini bukan milik ujian yang dikirim.');
        }

        return $hasil;
    }

    private function pastikanMilikSiswa(Request $request, int $siswaId): void
    {
        if ($siswaId !== $this->studentFor($request)->id) {
            abort(403, 'Akses ditolak: data ini bukan milik Anda.');
        }
    }

    private function gagal(string $message): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], 422);
    }
}
