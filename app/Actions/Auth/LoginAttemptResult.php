<?php

namespace App\Actions\Auth;

use App\Enums\LoginAttemptStatus;
use App\Models\User;

/**
 * Hasil terstruktur dari VerifikasiLoginAction.
 */
final readonly class LoginAttemptResult
{
    public function __construct(
        public LoginAttemptStatus $status,
        public ?User $user = null,
        public ?int $retryAfterSeconds = null,
    ) {}

    public function successful(): bool
    {
        return $this->status === LoginAttemptStatus::Success;
    }
}
