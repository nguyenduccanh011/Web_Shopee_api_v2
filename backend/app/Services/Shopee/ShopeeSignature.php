<?php

namespace App\Services\Shopee;

class ShopeeSignature
{
    public const CONTEXT_ACCESS_TOKEN = 'access_token';
    public const CONTEXT_SHOP_ID = 'shop_id';
    public const CONTEXT_MERCHANT_ID = 'merchant_id';

    public function __construct(private readonly string $partnerKey)
    {
    }

    public function generate(string $path, int $timestamp, array $context = []): string
    {
        $baseString = $this->buildBaseString($path, $timestamp, $context);

        return hash_hmac('sha256', $baseString, $this->partnerKey);
    }

    private function buildBaseString(string $path, int $timestamp, array $context): string
    {
        // Reference: Shopee OpenPlatform signature formula (Authorization & Authentication doc, 2025-09-16).
        $parts = [
            config('shopee.partner_id'),
            $path,
            $timestamp,
        ];

        if (isset($context[self::CONTEXT_ACCESS_TOKEN])) {
            $parts[] = $context[self::CONTEXT_ACCESS_TOKEN];
        }

        if (isset($context[self::CONTEXT_SHOP_ID])) {
            $parts[] = $context[self::CONTEXT_SHOP_ID];
        }

        if (isset($context[self::CONTEXT_MERCHANT_ID])) {
            $parts[] = $context[self::CONTEXT_MERCHANT_ID];
        }

        return implode('', $parts);
    }
}
