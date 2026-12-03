<?php

namespace App\Http\Middleware;

use App\Services\CurrencyService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DetectVisitorCurrency
{
    /**
     * Automatically detect storefront display currency on a visitor's first visit
     * from CDN country headers or cached public IP geolocation, while strictly
     * preserving manual currency switches and skipping admin/webhook/crawler traffic.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->is('admin', 'admin/*', 'livewire/*', 'webhook/*', 'currency/*', 'up')
        ) {
            return $next($request);
        }

        // Local/Testing helper: allow ?geo_country=US (or ?geo_country=RESET) to simulate first-visit GeoIP manually
        if (app()->environment('local', 'testing') && $request->has('geo_country')) {
            $sim = strtoupper(trim((string) $request->query('geo_country', '')));
            if ($sim === 'RESET') {
                session()->forget(['user_currency', 'currency_manually_selected', 'geo_detected_country']);
            } elseif (preg_match('/^[A-Z]{2}$/', $sim)) {
                $detectedCurrency = CurrencyService::mapCountryCodeToCurrency($sim);
                session([
                    'user_currency'        => $detectedCurrency,
                    'geo_detected_country' => $sim,
                ]);
                session()->forget('currency_manually_selected');

                return $next($request);
            }
        }

        if (session('currency_manually_selected') || session()->has('user_currency')) {
            return $next($request);
        }

        $userAgent = strtolower((string) $request->userAgent());
        if ($userAgent !== '' && preg_match('/bot|crawl|spider|slurp|lighthouse|headless/', $userAgent)) {
            return $next($request);
        }

        $countryCode = CurrencyService::detectVisitorCountryCode($request);
        if ($countryCode !== null) {
            $detectedCurrency = CurrencyService::mapCountryCodeToCurrency($countryCode);
            session([
                'user_currency'        => $detectedCurrency,
                'geo_detected_country' => $countryCode,
            ]);
        }

        return $next($request);
    }
}
