<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Draft = 'draft';
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Transferred = 'transferred';

    public function label(): string
    {
        return __('status.'.$this->value);
    }
}
