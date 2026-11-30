<?php

namespace Stage2aProposals;

use App\Exceptions\BookingException;
use App\Models\Certificate;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isolated Stage 2A Eloquent model supporting version chains and distinct Superseded status.
 */
class Stage2aCertificate extends Certificate
{
    protected $table = 'certificates';

    protected $fillable = [
        'registration_participant_id',
        'version',
        'is_current',
        'training_completion_record_id',
        'training_session_id',
        'training_id',
        'participant_id',
        'approved_by',
        'number',
        'verification_token',
        'status',
        'file_path',
        'issued_at',
        'expires_at',
        'revoked_at',
        'revoked_by',
        'revocation_reason',
        'previous_certificate_id',
        'reissue_reason',
        'reissued_by',
        'reissued_at',
        'reissue_request_id',
        'superseded_at',
        'superseded_by',
        'superseded_by_certificate_id',
        'snapshot',
        'download_count',
        'last_downloaded_at',
    ];

    protected static function booted(): void
    {
        parent::booted();

        static::saving(function (Stage2aCertificate $certificate): void {
            if ($certificate->id !== null) {
                if ($certificate->previous_certificate_id !== null && (int) $certificate->previous_certificate_id === (int) $certificate->id) {
                    throw new BookingException('A certificate cannot reference itself as its previous certificate.');
                }
                if ($certificate->superseded_by_certificate_id !== null && (int) $certificate->superseded_by_certificate_id === (int) $certificate->id) {
                    throw new BookingException('A certificate cannot reference itself as its successor certificate.');
                }
            }
        });
    }

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'version' => 'integer',
            'is_current' => 'boolean',
            'status' => Stage2aCertificateStatus::class,
            'superseded_at' => 'immutable_datetime',
        ]);
    }

    public function previousCertificate(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_certificate_id');
    }

    public function supersededByCertificate(): BelongsTo
    {
        return $this->belongsTo(self::class, 'superseded_by_certificate_id');
    }

    public function supersededByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'superseded_by');
    }

    public function isSuperseded(): bool
    {
        return $this->status === Stage2aCertificateStatus::Superseded
            || ! (bool) $this->is_current
            || $this->superseded_at !== null;
    }

    public function isRevoked(): bool
    {
        return $this->status === Stage2aCertificateStatus::Revoked || $this->revoked_at !== null;
    }

    public function isValid(): bool
    {
        return $this->status === Stage2aCertificateStatus::Valid
            && (bool) $this->is_current
            && $this->revoked_at === null
            && $this->superseded_at === null
            && ($this->expires_at === null || ! $this->expires_at->isPast());
    }
}
