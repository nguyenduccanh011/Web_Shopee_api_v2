<?php

namespace App\Console\Commands;

use App\Services\Shopee\ShopeeClient;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'shopee:auth-link', description: 'Generate Shopee authorization link for sellers to grant access.')]
class ShopeeGenerateAuthLink extends Command
{
    protected $signature = 'shopee:auth-link {--redirect=}';

    protected $description = 'Generate Shopee authorization link for sellers to grant access.';

    public function handle(ShopeeClient $client): int
    {
        $redirect = $this->option('redirect') ?: config('shopee.redirect_url');

        if (empty($redirect)) {
            $this->error('Missing redirect URL. Set SHOPEE_REDIRECT_URL in the environment or pass --redirect.');

            return self::FAILURE;
        }

        $url = $client->getAuthorizationUrl($redirect);
        $this->info('Send this URL to the seller to authorize access:');
        $this->line($url);

        return self::SUCCESS;
    }
}
