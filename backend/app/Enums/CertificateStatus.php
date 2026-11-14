<?php

namespace App\Enums;

enum CertificateStatus: string
{
    case Uploaded = 'uploaded';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __('status.'.$this->value);
    }
}
