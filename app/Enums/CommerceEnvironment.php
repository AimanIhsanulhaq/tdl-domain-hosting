<?php

namespace App\Enums;

enum CommerceEnvironment: string
{
    case Sandbox = 'sandbox';
    case Production = 'production';
}