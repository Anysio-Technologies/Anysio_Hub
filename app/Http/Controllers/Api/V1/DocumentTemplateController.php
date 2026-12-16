<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DocumentTemplate;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DocumentTemplateController extends Controller
{
    /**
     * The product sends the invoice and receipt layouts it uses for its own
     * subscription invoices, and who issues them. They become the layouts the
     * hub uses from now on; older versions stay for invoices already issued.
     */
    public function sync(Request $request): JsonResponse
    {
        /** @var Product $product */
        $product = $request->attributes->get('product');
        $data = $request->validate([
            'issuer' => ['present', 'array'],
            'issuer.name' => ['nullable', 'string', 'max:255'],
            'issuer.phone' => ['nullable', 'string', 'max:50'],
            'issuer.email' => ['nullable', 'string', 'max:255'],
            'issuer.address' => ['nullable', 'string', 'max:1000'],
            'issuer.registration_no' => ['nullable', 'string', 'max:100'],
            'templates' => ['present', 'array', 'max:2'],
            'templates.*.id' => ['required', 'ulid'],
            'templates.*.category' => ['required', Rule::in(DocumentTemplate::CATEGORIES), 'distinct'],
            'templates.*.title' => ['required', 'string', 'max:255'],
            'templates.*.version' => ['nullable', 'string', 'max:50'],
            'templates.*.html' => ['required', 'string', 'max:2000000'],
        ]);

        $taken = DocumentTemplate::whereIn('id', array_column($data['templates'], 'id'))->where('product_id', '!=', $product->id)->exists();
        if ($taken) {
            return response()->json(['message' => 'A template with this id belongs to another product.'], 422);
        }

        DB::transaction(function () use ($product, $data) {
            $product->forceFill(['document_issuer' => array_filter($data['issuer'], fn ($value) => $value !== null && $value !== '')])->save();
            foreach ($data['templates'] as $item) {
                DocumentTemplate::where('product_id', $product->id)->where('category', $item['category'])->where('id', '!=', $item['id'])->update(['is_active' => false]);
                $template = DocumentTemplate::findOrNew($item['id']);
                $template->id = $item['id'];
                $template->fill(['product_id' => $product->id, 'category' => $item['category'], 'title' => $item['title'],
                    'version' => $item['version'] ?? null, 'html' => $item['html'], 'is_active' => true])->save();
            }
        });

        return response()->json(['message' => 'Templates saved.', 'active' => DocumentTemplate::where('product_id', $product->id)->active()->pluck('id', 'category')]);
    }
}
