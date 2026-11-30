<?php

namespace App\Models;

use App\Enums\CertificateSourceType;
use App\Enums\CertificateStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Certificate extends DomainModel
{
    private const SOURCE_COLUMNS = [
        'source_type',
        'uploaded_by',
        'uploaded_at',
        'original_filename',
        'file_sha256',
        'file_size_bytes',
        'malware_scan_status',
        'manual_notes',
    ];

    /**
     * @var array<string, bool>
     */
    private static array $sourceSchemaCache = [];

    protected $fillable = [
        'registration_participant_id',
        'training_completion_record_id',
        'training_session_id',
        'training_id',
        'participant_id',
        'approved_by',
        'number',
        'verification_token',
        'file_path',
        'source_type',
        'uploaded_by',
        'uploaded_at',
        'original_filename',
        'file_sha256',
        'file_size_bytes',
        'malware_scan_status',
        'manual_notes',
        'status',
        'issued_at',
        'expires_at',
        'revoked_at',
        'revoked_by',
        'revocation_reason',
        'previous_certificate_id',
        'reissue_reason',
        'reissued_by',
        'reissued_at',
        'snapshot',
        'download_count',
        'last_downloaded_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CertificateStatus::class,
            'source_type' => CertificateSourceType::class,
            'issued_at' => 'immutable_datetime',
            'uploaded_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
            'reissued_at' => 'immutable_datetime',
            'last_downloaded_at' => 'immutable_datetime',
            'snapshot' => 'array',
            'download_count' => 'integer',
            'file_size_bytes' => 'integer',
        ];
    }

    public static function supportsSourceMetadataSchema(?string $connection = null): bool
    {
        $conn = $connection ?? (new static)->getConnectionName() ?? config('database.default');
        $cacheKey = (string) $conn;

        if (! array_key_exists($cacheKey, self::$sourceSchemaCache)) {
            try {
                self::$sourceSchemaCache[$cacheKey] = Schema::connection($conn)->hasColumn('certificates', 'source_type');
            } catch (\Throwable) {
                self::$sourceSchemaCache[$cacheKey] = false;
            }
        }

        return self::$sourceSchemaCache[$cacheKey];
    }

    public static function flushSchemaCache(): void
    {
        self::$sourceSchemaCache = [];
    }

    public function registrationParticipant(): BelongsTo
    {
        return $this->belongsTo(RegistrationParticipant::class);
    }

    public function completionRecord(): BelongsTo
    {
        return $this->belongsTo(TrainingCompletionRecord::class, 'training_completion_record_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function resolvedSourceType(): CertificateSourceType
    {
        if (! self::supportsSourceMetadataSchema($this->getConnectionName())) {
            $snapshotSource = is_array($this->snapshot) ? ($this->snapshot['source_type'] ?? null) : null;

            return CertificateSourceType::tryFrom((string) $snapshotSource) ?? CertificateSourceType::SystemGenerated;
        }

        if ($this->source_type instanceof CertificateSourceType) {
            return $this->source_type;
        }

        return CertificateSourceType::tryFrom((string) $this->source_type) ?? CertificateSourceType::SystemGenerated;
    }

    public function isManuallyUploaded(): bool
    {
        return $this->resolvedSourceType() === CertificateSourceType::ManualUpload;
    }

    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function reissuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reissued_by');
    }

    public function previousCertificate(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_certificate_id');
    }

    public function reissuedCertificate(): HasOne
    {
        return $this->hasOne(self::class, 'previous_certificate_id');
    }

    public function scopeCurrentlyValid(Builder $query): Builder
    {
        return $query->where('status', CertificateStatus::Valid->value)->whereNull('revoked_at')
            ->where(fn ($expiry) => $expiry->whereNull('expires_at')->orWhere('expires_at', '>=', now()));
    }

    public function isValid(): bool
    {
        if ($this->status === CertificateStatus::Revoked || $this->revoked_at !== null) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return $this->status === CertificateStatus::Valid;
    }

    public function isRevoked(): bool
    {
        return $this->status === CertificateStatus::Revoked || $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->status === CertificateStatus::Expired || ($this->expires_at !== null && $this->expires_at->isPast());
    }

    public function recordDownload(): void
    {
        $this->increment('download_count');
        $this->updateQuietly(['last_downloaded_at' => now()]);
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            $model->verification_token ??= (string) Str::uuid();
            $model->status ??= CertificateStatus::Valid;
            if (self::supportsSourceMetadataSchema($model->getConnectionName())) {
                $model->source_type ??= CertificateSourceType::SystemGenerated;
            }
        });

        static::saving(function (self $model): void {
            if (! self::supportsSourceMetadataSchema($model->getConnectionName())) {
                foreach (self::SOURCE_COLUMNS as $column) {
                    $model->offsetUnset($column);
                }
            }
        });
    }
}
