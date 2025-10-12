<?php

namespace App\Services\Shopee;

class LogisticsChannelMapper
{
    public function __construct(private readonly ShopeeLogisticsService $logistics)
    {
    }

    public function nameFor(?int $channelId, array $packagePayload = []): ?string
    {
        if ($channelId === null) {
            return null;
        }

        $byId = (array) (config('logistics_channels.by_id') ?? []);
        if (isset($byId[$channelId]) && is_string($byId[$channelId]) && $byId[$channelId] !== '') {
            return $byId[$channelId];
        }

        // Try from cached channel list for active shop
        $map = $this->logistics->getChannelMap();
        if (isset($map[$channelId]) && is_string($map[$channelId]) && $map[$channelId] !== '') {
            return $map[$channelId];
        }

        // Fallbacks from payload if present
        foreach (['logistics_service_name', 'logistics_description', 'service_type', 'delivery_type', 'mode'] as $k) {
            if (isset($packagePayload[$k]) && is_string($packagePayload[$k]) && $packagePayload[$k] !== '') {
                return $packagePayload[$k];
            }
        }

        return null;
    }
}
