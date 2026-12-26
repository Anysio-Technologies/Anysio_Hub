<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('admin.products.index', ['products' => Product::withCount(['plans', 'subscriptions'])->orderBy('sort_order')->get()]);
    }

    public function create(): View
    {
        return view('admin.products.form', ['product' => new Product(['status' => Product::STATUS_COMING_SOON])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $product = Product::create($this->validated($request));

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product added.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', ['product' => $product->load(['plans' => fn ($query) => $query->withCount('prices')])]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);
        if (blank($data['webhook_secret'] ?? null)) {
            unset($data['webhook_secret']); // keep the saved secret unless a new one is typed
        }
        $product->update($data);

        return back()->with('success', 'Product saved.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'key' => ['required', 'alpha_dash', 'max:30', Rule::unique('products')->ignore($product?->id)],
            'name' => ['required', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'url' => ['nullable', 'url:https,http', 'max:255'],
            'status' => ['required', Rule::in([Product::STATUS_LIVE, Product::STATUS_COMING_SOON, Product::STATUS_HIDDEN])],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'webhook_url' => ['nullable', 'url:https,http', 'max:255'],
            'webhook_secret' => ['nullable', 'string', 'min:32', 'max:255'],
        ]);
    }
}
