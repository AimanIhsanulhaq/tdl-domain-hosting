<?php

namespace App\Console\Commands;

use App\Exceptions\RegistrarException;
use App\Services\Registrars\DynadotSandboxRegistrar;
use Illuminate\Console\Command;
use Throwable;

class CheckDynadotSandbox extends Command
{
    protected $signature = 'domnex:check-dynadot-sandbox {domain : An ordinary .com, .net or .org domain}';

    protected $description = 'Read-only check of isolated Dynadot sandbox credentials and availability';

    public function handle(DynadotSandboxRegistrar $registrar): int
    {
        try {
            $balances = $registrar->balances();
            $lookup = $registrar->search((string) $this->argument('domain'));

            $this->info('Dynadot sandbox connection verified.');
            $this->line('USD sandbox balance: '.($balances['USD'] ?? 'not returned'));
            $this->line('Domain: '.$lookup['domain']);
            $this->line('Availability: '.($lookup['available'] ? 'available' : 'unavailable'));
            // Omit arbitrary provider price text from logs and console.
            $this->line('Price data returned: '.($lookup['price_text'] === null ? 'no' : 'yes'));
            $this->line('No contacts, orders, registrations or charges were created.');

            return self::SUCCESS;
        } catch (RegistrarException $exception) {
            $this->error($exception->getMessage());
        } catch (Throwable) {
            $this->error('Sandbox check failed. Inspect configuration without exposing credentials.');
        }

        return self::FAILURE;
    }
}
