<?php

namespace App\Services;

use App\Models\Kartusoal;
use App\Models\User;

/**
 * Aturan tunggal siklus hidup Kartu Soal:
 * - draft / revision / rejected : boleh diubah, dihapus, diajukan ulang.
 * - submitted                   : terkunci; hanya peninjau yang boleh menyetujui,
 *                                 menolak, atau meminta revisi.
 * - approved                    : terkunci; hanya peninjau yang boleh membatalkan persetujuan.
 *
 * Penyusun kartu (pembuat atau guru pengampu) tidak boleh menyetujui atau menolak
 * kartunya sendiri.
 */
final class KartusoalWorkflowService
{
    /** Status yang mengizinkan perubahan master, butir, penghapusan, dan pengajuan. */
    public const MUTABLE_STATUSES = ['draft', 'revision', 'rejected'];

    /** Status yang boleh dibatalkan persetujuannya oleh peninjau. */
    public const CANCELLABLE_STATUSES = ['submitted', 'approved'];

    public static function dapatDiubah(Kartusoal $kartu): bool
    {
        return in_array(strtolower((string) ($kartu->status ?? 'draft')), self::MUTABLE_STATUSES, true);
    }

    public static function peninjau(?User $user): bool
    {
        return (bool) $user?->hasRole(['admin', 'panitia']);
    }

    /**
     * Penyusun = pembuat kartu (created_by) atau guru pengampu kartu (teacher_id).
     */
    public static function penyusun(?User $user, Kartusoal $kartu): bool
    {
        if (! $user) {
            return false;
        }

        if ((int) $kartu->created_by === (int) $user->id) {
            return true;
        }

        $teacherId = $user->teacher?->id;

        return $teacherId !== null && (int) $kartu->teacher_id === (int) $teacherId;
    }

    /**
     * Siapa yang boleh mengelola kartu: admin/panitia, pembuat kartu, atau guru pengampu.
     */
    public static function dapatMengelola(?User $user, Kartusoal $kartu): bool
    {
        if (! $user) {
            return false;
        }

        if (self::peninjau($user)) {
            return true;
        }

        if (! $user->hasRole('guru')) {
            return false;
        }

        if ((int) $kartu->created_by === (int) $user->id) {
            return true;
        }

        $teacherId = $user->teacher?->id;

        return $teacherId !== null && (int) $kartu->teacher_id === (int) $teacherId;
    }

    /** Boleh mengubah master/butir (status mutable dan berhak mengelola). */
    public static function dapatUbah(?User $user, Kartusoal $kartu): bool
    {
        return self::dapatMengelola($user, $kartu) && self::dapatDiubah($kartu);
    }

    /** Boleh mengajukan approval (status mutable dan berhak mengelola). */
    public static function dapatDiajukan(?User $user, Kartusoal $kartu): bool
    {
        return self::dapatMengelola($user, $kartu) && self::dapatDiubah($kartu);
    }

    public static function dapatApprove(?User $user, Kartusoal $kartu): bool
    {
        return $kartu->status === 'submitted'
            && self::peninjau($user)
            && ! self::penyusun($user, $kartu);
    }

    public static function dapatRevisi(?User $user, Kartusoal $kartu): bool
    {
        return $kartu->status === 'submitted' && self::peninjau($user);
    }

    /** Penolakan adalah keputusan peninjau lain (bukan penyusun kartu). */
    public static function dapatTolak(?User $user, Kartusoal $kartu): bool
    {
        return $kartu->status === 'submitted'
            && self::peninjau($user)
            && ! self::penyusun($user, $kartu);
    }

    public static function dapatBatalkanPersetujuan(?User $user, Kartusoal $kartu): bool
    {
        return self::peninjau($user)
            && in_array($kartu->status, self::CANCELLABLE_STATUSES, true);
    }
}
