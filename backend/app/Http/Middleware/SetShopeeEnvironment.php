<?php

namespace App\Http\Middleware;

use App\Models\ShopeeConfig;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class SetShopeeEnvironment
{
    public function handle(Request $request, Closure $next)
    {
        $requested = $request->query('env');
        $sessionEnv = null;
        if (method_exists($request, 'hasSession') && $request->hasSession()) {
            $sessionEnv = $request->session()->get('shopee_env');
        }

        $env = null;
        if (in_array($requested, ['sandbox', 'production'], true)) {
            $env = $requested;
            if (method_exists($request, 'hasSession') && $request->hasSession()) {
                $request->session()->put('shopee_env', $env);
            }
        } elseif (in_array($sessionEnv, ['sandbox', 'production'], true)) {
            $env = $sessionEnv;
        }

        if ($env) {
            config([
                'shopee.env' => $env,
                'shopee.use_sandbox' => $env === 'sandbox',
            ]);

            // Load DB-stored overrides for this environment (partner_id/key, redirect_url)
            try {
                $conf = ShopeeConfig::query()->where('environment', $env)->first();
                if ($conf) {
                    $overrides = [];
                    if (!empty($conf->partner_id)) {
                        $overrides['shopee.partner_id'] = $conf->partner_id;
                    }
                    if (!empty($conf->partner_key_encrypted)) {
                        try {
                            $overrides['shopee.partner_key'] = Crypt::decryptString($conf->partner_key_encrypted);
                        } catch (Throwable) {
                            // ignore decrypt error
                        }
                    }
                    if (!empty($conf->redirect_url)) {
                        $overrides['shopee.redirect_url'] = $conf->redirect_url;
                    }
                    if (!empty($overrides)) {
                        config($overrides);
                    }
                }
            } catch (Throwable) {
                // ignore
            }
        }

        return $next($request);
    }
}
