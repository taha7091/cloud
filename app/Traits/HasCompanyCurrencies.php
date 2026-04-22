<?php

namespace App\Traits;

use App\Models\Currency;
use App\Models\CurrencyRate;
use Illuminate\Support\Facades\Log;

trait HasCompanyCurrencies
{
    protected function getCurrencyRate($companyId, $currencyId = null)
    {
        if (!$companyId) return 1.0;

        $currencyId = $currencyId ?? Currency::where('company_id', $companyId)->where('is_base', true)->first()?->id;

        if (!$currencyId) return 1.0;

        $baseCurrency = Currency::where('company_id', $companyId)
            ->where('is_base', true)
            ->first();

        if (!$baseCurrency || $baseCurrency->id == $currencyId) {
            return 1.0;
        }

        $latestRate = CurrencyRate::where('company_id', $companyId)
            ->where('from_currency_id', $baseCurrency->id)
            ->where('to_currency_id', $currencyId)
            ->where('is_active', true)
            ->orderBy('effective_date', 'desc')
            ->first();

        $rate = null;
        $rateSource = 'direct';

        if ($latestRate) {
            $rate = (float) $latestRate->rate;
        } else {
            $inverseRate = CurrencyRate::where('company_id', $companyId)
                ->where('from_currency_id', $currencyId)
                ->where('to_currency_id', $baseCurrency->id)
                ->where('is_active', true)
                ->orderBy('effective_date', 'desc')
                ->first();

            if ($inverseRate && (float) $inverseRate->rate > 0) {
                $rate = 1 / (float) $inverseRate->rate;
                $rateSource = 'inverse';
            }
        }

        $rate = $rate ?? 1.0;

        Log::info('Currency Rate Lookup', [
            'company_id' => $companyId,
            'base' => $baseCurrency->code,
            'target_id' => $currencyId,
            'target_code' => Currency::find($currencyId)?->code,
            'rate' => $rate,
            'source' => $rateSource,
        ]);

        return $rate;
    }

    protected function getCurrencySymbol($companyId, $currencyId = null)
    {
        if (!$companyId) return '$';

        $currency = Currency::where('company_id', $companyId)
            ->where('id', $currencyId)
            ->where('is_active', true)
            ->first();

        return $currency ? ($currency->symbol ?: $currency->code) : '$';
    }
}

