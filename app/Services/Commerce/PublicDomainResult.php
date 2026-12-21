<?php

namespace App\Services\Commerce;

use Illuminate\Support\Arr;

class PublicDomainResult
{
    public static function format(array $result): array
    {
        return Arr::only($result, [
            'domain',
            'available',
            'status',
            'registration_price',
            'renewal_price',
            'currency',
            'pricing_available',
        ]);
    }

    public static function collection(array $results): array
    {
        return array_values(array_map(
            fn (array $result) => self::format($result),
            $results
        ));
    }
}