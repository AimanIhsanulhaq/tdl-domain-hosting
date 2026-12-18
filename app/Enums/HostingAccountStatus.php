<?php

namespace App\Enums;

enum HostingAccountStatus: string
{
    case Pending = 'pending';
    case Queued = 'queued';
    case Provisioning = 'provisioning';
    case Active = 'active';
    case Suspended = 'suspended';
    case Expired = 'expired';
    case Terminated = 'terminated';
    case Failed = 'failed';
    case Retrying = 'retrying';
    case Unknown = 'unknown';
    case Cancelled = 'cancelled';
}