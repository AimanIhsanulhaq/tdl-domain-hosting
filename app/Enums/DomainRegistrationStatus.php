<?php

namespace App\Enums;

enum DomainRegistrationStatus: string
{
    case Pending = 'pending';
    case Queued = 'queued';
    case Processing = 'processing';
    case Registered = 'registered';
    case Failed = 'failed';
    case Retrying = 'retrying';
    case Unknown = 'unknown';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Suspended = 'suspended';
    case TransferredOut = 'transferred_out';
}