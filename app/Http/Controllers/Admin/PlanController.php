<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlanController extends Controller
{
    /** PMS limit fields, kept in plans.limits so other products can add their own. */
    public const LIMIT_FIELDS = [
        'base_lease' => 'Leases included',
        'max_lease_limit' => 'Most extra leases allowed',
        'extra_lease_price' => 'Price per extra lease (RM)',
    ];

    public function create(Product $product): View
    {
        return view('admin.plans.form', ['product' => $product, 'plan' => new Plan(['price_mode' => Plan::MODE_MONTHLY, 'status' => 'active'])]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $product->plans()->create($this->validated($request));

        return redirect()->route('admin.products.edit', $product)->with('success', 'Plan added.');
    }

    public function edit(Plan $plan): View
    {
        return view('admin.plans.form', ['product' => $plan->product, 'plan' => $plan]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $plan->update($this->validated($request, $plan));

        return redirect()->route('admin.products.edit', $plan->product_id)->with('success', 'Plan saved.');
    }

    private function validated(Request $request, ?Plan $plan = null): array
    {
        $data = $request->validate([
            'ref_code' => ['required', 'string', 'max:100', Rule::unique('plans')->ignore($plan?->id)],
            'name' => ['required', 'string', 'max:100'],
            'price_mode' => ['required', Rule::in([Plan::MODE_MONTHLY, Plan::MODE_YEARLY])],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'limits' => ['array'],
            'limits.base_lease' => ['nullable', 'integer', 'min:0'],
            'limits.max_lease_limit' => ['nullable', 'integer', 'min:0'],
            'limits.extra_lease_price' => ['nullable', 'numeric', 'min:0'],
            'is_demo' => ['boolean'],
        ]);
        if ($request->boolean('is_demo') && ((float) $data['price'] > 0 || (float) $data['commission_rate'] > 0)) {
            throw ValidationException::withMessages(['is_demo' => 'A demo plan must be free (price and commission 0).']);
        }

        $limits = $data['limits'] ?? [];
        if (isset($limits['extra_lease_price'])) {
            $limits['extra_lease_price'] = Money::toSen($limits['extra_lease_price']);
        }

        return [
            'ref_code' => $data['ref_code'],
            'name' => $data['name'],
            'price_mode' => $data['price_mode'],
            'price' => Money::toSen($data['price']),
            // Stored like PMS: 5% is saved as 500.
            'commission_rate' => (int) round($data['commission_rate'] * 100),
            'status' => $data['status'],
            'limits' => array_map(fn ($v) => (int) $v, array_filter($limits, fn ($v) => $v !== null && $v !== ''))
                + ($request->boolean('is_demo') ? [Plan::LIMIT_DEMO => 1] : []),
        ];
    }
}
