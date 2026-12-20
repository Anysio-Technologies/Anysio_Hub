<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlanCode;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Package codes Anysio gives to one customer or a campaign (see PlanCode, PlanCodeService). */
class PlanCodeController extends Controller
{
    public function index(Request $request, Product $product): View
    {
        $codes = PlanCode::with('plan')->withCount('redemptions')
            ->whereIn('plan_id', $product->plans()->select('id'))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q
                ->where('code', 'like', '%'.strtoupper(trim($request->string('q'))).'%')
                ->orWhere('email', 'like', '%'.trim($request->string('q')).'%')
                ->orWhere('note', 'like', '%'.trim($request->string('q')).'%')))
            ->latest()->paginate(50)->withQueryString();

        return view('admin.plan-codes.index', [
            'product' => $product,
            'plans' => $product->plans()->active()->orderBy('name')->get(),
            'codes' => $codes,
            'countries' => collect(config('product_pricing.countries', []))->sort()->all(),
        ]);
    }

    /** Makes one or more random codes with the same settings. */
    public function store(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', Rule::exists('plans', 'id')->where('product_id', $product->id)->where('status', 'active')],
            'quantity' => ['required', 'integer', 'min:1', 'max:200'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'email' => ['nullable', 'email', 'max:255'],
            'country' => ['nullable', Rule::in(array_keys(config('product_pricing.countries', [])))],
            'price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'discount_rate' => ['nullable', 'integer', 'min:1', 'max:100'],
            'trial_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'expires_at' => ['nullable', 'date', 'after:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        if (filled($data['email'] ?? null) && $data['quantity'] > 1) {
            return back()->withInput()->withErrors(['quantity' => 'A code tied to one email is made one at a time.']);
        }

        // A special price is in the currency of that country's price, so it needs a country.
        $price = null;
        if (filled($data['price'] ?? null)) {
            if (blank($data['country'] ?? null)) {
                return back()->withInput()->withErrors(['country' => 'Choose the country the special price is for.']);
            }
            $plan = $product->plans()->findOrFail($data['plan_id']);
            $price = Money::toMinor($data['price'], $plan->priceFor($data['country'])['currency']);
        }

        $made = DB::transaction(function () use ($data, $price, $request) {
            $made = [];
            for ($i = 0; $i < $data['quantity']; $i++) {
                $made[] = $this->createUnique([
                    'plan_id' => $data['plan_id'],
                    'max_uses' => $data['max_uses'] ?? 1,
                    'email' => isset($data['email']) ? mb_strtolower($data['email']) : null,
                    'country' => $data['country'] ?? null,
                    'price' => $price,
                    'discount_rate' => $data['discount_rate'] ?? null,
                    'trial_days' => $data['trial_days'] ?? null,
                    'expires_at' => isset($data['expires_at']) ? now()->parse($data['expires_at'])->endOfDay() : null,
                    'note' => $data['note'] ?? null,
                    'status' => PlanCode::STATUS_ACTIVE,
                    'created_by' => $request->user()->id,
                ])->code;
            }

            return $made;
        });

        return redirect()->route('admin.plan-codes.index', $product)
            ->with('success', count($made).' code(s) made: '.implode(', ', $made));
    }

    /** Turns a code off (or on again). Subscriptions already made with it are not changed. */
    public function update(Request $request, PlanCode $planCode): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in([PlanCode::STATUS_ACTIVE, PlanCode::STATUS_DISABLED])]]);
        $planCode->update($data);

        return back()->with('success', 'Code '.$planCode->code.($data['status'] === PlanCode::STATUS_ACTIVE ? ' turned on.' : ' turned off.'));
    }

    private function createUnique(array $attributes): PlanCode
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                return DB::transaction(fn () => PlanCode::create(['code' => PlanCode::generateCode()] + $attributes));
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw new \RuntimeException('Could not make a unique code.');
    }
}
