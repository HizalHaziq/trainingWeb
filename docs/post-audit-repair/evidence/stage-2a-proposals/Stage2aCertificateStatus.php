<?php

namespace Stage2aProposals;

enum Stage2aCertificateStatus: string
{
    case Valid = 'valid';
    case Superseded = 'superseded';
    case Revoked = 'revoked';
    case Expired = 'expired';

    public function getLabel(): string
    {
        return match ($this) {
            self::Valid => 'Valid',
            self::Superseded => 'Superseded',
            self::Revoked => 'Revoked',
            self::Expired => 'Expired',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Valid => 'success',
            self::Superseded => 'warning',
            self::Revoked => 'danger',
            self::Expired => 'gray',
        };
    }
}
