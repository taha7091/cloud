<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\CurrencyRate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CurrencyController extends Controller
{
    public function index()
    {
        [$companyId, $selectedBrand] = $this->resolveContext();

        $currencies = Currency::query()
            ->where('company_id', $companyId)
            ->orderByDesc('is_base')
            ->orderBy('sort_order')
            ->orderBy('code')
            ->paginate(20, ['*'], 'currencies_page');

        $rates = CurrencyRate::query()
            ->with(['fromCurrency:id,code,name', 'toCurrency:id,code,name'])
            ->where('company_id', $companyId)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'rates_page');

        $currencyOptions = Currency::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderByDesc('is_base')
            ->orderBy('code')
            ->get(['id', 'name', 'code', 'symbol', 'is_base']);

        return view('admin.currencies.index', compact('currencies', 'rates', 'currencyOptions', 'selectedBrand'));
    }

    public function store(Request $request)
    {
        [$companyId] = $this->resolveContext();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => [
                'required',
                'string',
                'max:10',
                Rule::unique('currencies', 'code')->where('company_id', $companyId),
            ],
            'symbol' => 'nullable|string|max:20',
            'decimal_places' => 'nullable|integer|min:0|max:6',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'is_base' => 'nullable|boolean',
        ]);

        if (!empty($validated['is_base'])) {
            Currency::where('company_id', $companyId)->update(['is_base' => false]);
        }

        Currency::create([
            'company_id' => $companyId,
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'symbol' => isset($validated['symbol']) ? trim($validated['symbol']) : null,
            'decimal_places' => (int) ($validated['decimal_places'] ?? 2),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'is_base' => (bool) ($validated['is_base'] ?? false),
        ]);

        return redirect()->route('admin.currencies.index')->with('success', 'Currency created successfully.');
    }

    public function update(Request $request, Currency $currency)
    {
        [$companyId] = $this->resolveContext();
        $this->ensureCurrencyAccess($currency, $companyId);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => [
                'required',
                'string',
                'max:10',
                Rule::unique('currencies', 'code')
                    ->where('company_id', $companyId)
                    ->ignore($currency->id),
            ],
            'symbol' => 'nullable|string|max:20',
            'decimal_places' => 'nullable|integer|min:0|max:6',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'is_base' => 'nullable|boolean',
        ]);

        if (!empty($validated['is_base'])) {
            Currency::where('company_id', $companyId)
                ->where('id', '!=', $currency->id)
                ->update(['is_base' => false]);
        }

        $currency->update([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'symbol' => isset($validated['symbol']) ? trim($validated['symbol']) : null,
            'decimal_places' => (int) ($validated['decimal_places'] ?? 2),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'is_base' => (bool) ($validated['is_base'] ?? false),
        ]);

        return redirect()->route('admin.currencies.index')->with('success', 'Currency updated successfully.');
    }

    public function destroy(Currency $currency)
    {
        [$companyId] = $this->resolveContext();
        $this->ensureCurrencyAccess($currency, $companyId);

        if ($currency->is_base) {
            return redirect()->route('admin.currencies.index')->with('error', 'Base currency cannot be deleted.');
        }

        $currency->delete();

        return redirect()->route('admin.currencies.index')->with('success', 'Currency deleted successfully.');
    }

    public function storeRate(Request $request)
    {
        [$companyId] = $this->resolveContext();

        $validated = $request->validate([
            'from_currency_id' => ['required', 'integer', Rule::exists('currencies', 'id')->where('company_id', $companyId)],
            'to_currency_id' => ['required', 'integer', Rule::exists('currencies', 'id')->where('company_id', $companyId)],
            'rate' => 'required|numeric|gt:0',
            'effective_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ]);

        if ((int) $validated['from_currency_id'] === (int) $validated['to_currency_id']) {
            return redirect()->route('admin.currencies.index')->with('error', 'From and to currency must be different.');
        }

        CurrencyRate::create([
            'company_id' => $companyId,
            'from_currency_id' => $validated['from_currency_id'],
            'to_currency_id' => $validated['to_currency_id'],
            'rate' => $validated['rate'],
            'effective_date' => $validated['effective_date'],
            'notes' => $validated['notes'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('admin.currencies.index')->with('success', 'Currency rate created successfully.');
    }

    public function updateRate(Request $request, CurrencyRate $currencyRate)
    {
        [$companyId] = $this->resolveContext();
        $this->ensureRateAccess($currencyRate, $companyId);

        $validated = $request->validate([
            'from_currency_id' => ['required', 'integer', Rule::exists('currencies', 'id')->where('company_id', $companyId)],
            'to_currency_id' => ['required', 'integer', Rule::exists('currencies', 'id')->where('company_id', $companyId)],
            'rate' => 'required|numeric|gt:0',
            'effective_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ]);

        if ((int) $validated['from_currency_id'] === (int) $validated['to_currency_id']) {
            return redirect()->route('admin.currencies.index')->with('error', 'From and to currency must be different.');
        }

        $duplicateExists = CurrencyRate::query()
            ->where('company_id', $companyId)
            ->where('from_currency_id', $validated['from_currency_id'])
            ->where('to_currency_id', $validated['to_currency_id'])
            ->whereDate('effective_date', $validated['effective_date'])
            ->where('id', '!=', $currencyRate->id)
            ->exists();

        if ($duplicateExists) {
            return redirect()->route('admin.currencies.index')->with('error', 'A rate for this pair and date already exists.');
        }

        $currencyRate->update([
            'from_currency_id' => $validated['from_currency_id'],
            'to_currency_id' => $validated['to_currency_id'],
            'rate' => $validated['rate'],
            'effective_date' => $validated['effective_date'],
            'notes' => $validated['notes'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return redirect()->route('admin.currencies.index')->with('success', 'Currency rate updated successfully.');
    }

    public function destroyRate(CurrencyRate $currencyRate)
    {
        [$companyId] = $this->resolveContext();
        $this->ensureRateAccess($currencyRate, $companyId);

        $currencyRate->delete();

        return redirect()->route('admin.currencies.index')->with('success', 'Currency rate deleted successfully.');
    }

    private function resolveContext(): array
    {
        $user = Auth::user();
        $selectedBrand = $user->selectedBrand;
        $companyId = (int) ($user->company_id ?: optional($selectedBrand)->company_id);

        if ($companyId <= 0) {
            abort(403, 'Currency setup requires a company context.');
        }

        return [$companyId, $selectedBrand];
    }

    private function ensureCurrencyAccess(Currency $currency, int $companyId): void
    {
        if ((int) $currency->company_id !== $companyId) {
            abort(403, 'Access denied.');
        }
    }

    private function ensureRateAccess(CurrencyRate $currencyRate, int $companyId): void
    {
        if ((int) $currencyRate->company_id !== $companyId) {
            abort(403, 'Access denied.');
        }
    }
}
