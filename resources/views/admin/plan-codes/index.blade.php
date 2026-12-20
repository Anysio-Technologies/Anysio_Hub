@php use App\Models\PlanCode; use App\Support\Money; @endphp
<x-app-layout>
    <x-ui.page-header :title="'Package codes · '.$product->name">
        <x-slot name="actions">
            <a href="{{ route('admin.products.edit', $product) }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-900">Back to {{ $product->name }}</a>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card title="Make codes" class="lg:col-span-1">
            <p class="mb-4 text-xs text-gray-500">Random codes such as AW-7KQ4-M9XD for one customer or a campaign. A plan's own code still works for everyone; untick "Anyone can use the plan code" on a plan to only allow these.</p>
            <x-form.form method="POST" :action="route('admin.plan-codes.store', $product)" :autofocus="false" class="space-y-4">
                <div>
                    <x-form.input-label for="plan_id" value="Package" :required="true" />
                    <select id="plan_id" name="plan_id" required class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" @selected(old('plan_id') === $plan->id)>{{ $plan->name }} ({{ $plan->ref_code }})</option>
                        @endforeach
                    </select>
                    <x-form.input-error :messages="$errors->get('plan_id')" class="mt-2" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-form.input-label for="quantity" value="How many codes" :required="true" />
                        <x-form.text-input id="quantity" name="quantity" type="number" min="1" max="200" class="mt-1" :value="old('quantity', 1)" required />
                        <x-form.input-error :messages="$errors->get('quantity')" class="mt-2" />
                    </div>
                    <div>
                        <x-form.input-label for="max_uses" value="Uses per code" info="Empty = 1. Each account can use a limited code once." />
                        <x-form.text-input id="max_uses" name="max_uses" type="number" min="1" class="mt-1" :value="old('max_uses')" />
                        <x-form.input-error :messages="$errors->get('max_uses')" class="mt-2" />
                    </div>
                </div>
                <div>
                    <x-form.input-label for="email" value="Only for this email" />
                    <x-form.text-input id="email" name="email" type="email" class="mt-1" :value="old('email')" />
                    <x-form.input-error :messages="$errors->get('email')" class="mt-2" />
                </div>
                <div>
                    <x-form.input-label for="country" value="Only for accounts in" info="The account's country comes from its sign-up IP address." />
                    <select id="country" name="country" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Any country</option>
                        @foreach ($countries as $code => $name)
                            <option value="{{ $code }}" @selected(old('country') === $code)>{{ $name }}</option>
                        @endforeach
                    </select>
                    <x-form.input-error :messages="$errors->get('country')" class="mt-2" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-form.input-label for="price" value="Special price" info="Each period, in that country's currency, e.g. the ANYSIO offer price. Needs a country." />
                        <x-form.text-input id="price" name="price" type="number" step="0.01" min="0" class="mt-1" :value="old('price')" />
                        <x-form.input-error :messages="$errors->get('price')" class="mt-2" />
                    </div>
                    <div>
                        <x-form.input-label for="discount_rate" value="Or discount (%)" />
                        <x-form.text-input id="discount_rate" name="discount_rate" type="number" min="1" max="100" class="mt-1" :value="old('discount_rate')" />
                        <x-form.input-error :messages="$errors->get('discount_rate')" class="mt-2" />
                    </div>
                    <div>
                        <x-form.input-label for="trial_days" value="Free days" info="Empty = the package's own free days." />
                        <x-form.text-input id="trial_days" name="trial_days" type="number" min="0" max="365" class="mt-1" :value="old('trial_days')" />
                        <x-form.input-error :messages="$errors->get('trial_days')" class="mt-2" />
                    </div>
                    <div>
                        <x-form.input-label for="expires_at" value="Last day it works" />
                        <x-form.date-input id="expires_at" name="expires_at" class="mt-1" :value="old('expires_at')" />
                        <x-form.input-error :messages="$errors->get('expires_at')" class="mt-2" />
                    </div>
                </div>
                <div>
                    <x-form.input-label for="note" value="Note" info="For you, e.g. who the code is for." />
                    <x-form.text-input id="note" name="note" class="mt-1" :value="old('note')" />
                </div>
                <div class="flex justify-end">
                    <x-form.primary-button loading="loading">Make codes</x-form.primary-button>
                </div>
            </x-form.form>
        </x-ui.card>

        <div class="space-y-4 lg:col-span-2">
            <form method="GET" class="flex gap-2">
                <x-form.text-input name="q" :value="request('q')" placeholder="Search code, email or note" aria-label="Search codes" />
                <x-form.secondary-button type="submit">Search</x-form.secondary-button>
            </form>
            <x-ui.table :headers="['Code', 'Package', 'For', 'Price', 'Used', 'Expires', 'Status', '']">
                @forelse ($codes as $code)
                    <tr>
                        <td class="px-4 py-3 font-mono text-sm text-slate-900">{{ $code->code }}@if ($code->note)<p class="font-sans text-xs text-gray-500">{{ $code->note }}</p>@endif</td>
                        <td class="px-4 py-3 text-gray-700">{{ $code->plan->name }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $code->email ?? '' }}{{ $code->email && $code->country ? ' · ' : '' }}{{ $code->country ?? '' }}@if (! $code->email && ! $code->country)Anyone @endif</td>
                        <td class="px-4 py-3 text-gray-700">
                            @if ($code->price !== null){{ Money::format($code->price, $code->plan->priceFor($code->country)['currency']) }}@elseif ($code->discount_rate){{ $code->discount_rate }}% off @else Normal @endif
                            @if ($code->trial_days !== null)<p class="text-xs text-gray-500">{{ $code->trial_days }} days free</p>@endif
                        </td>
                        <td class="px-4 py-3 text-gray-700">{{ $code->uses }} / {{ $code->max_uses ?? '∞' }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $code->expires_at?->format('d/m/Y') ?? 'Never' }}</td>
                        <td class="px-4 py-3"><x-ui.badge :status="$code->isUsable() ? 'active' : ($code->status === PlanCode::STATUS_DISABLED ? 'inactive' : 'used up or expired')" /></td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.plan-codes.update', $code) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $code->status === PlanCode::STATUS_ACTIVE ? PlanCode::STATUS_DISABLED : PlanCode::STATUS_ACTIVE }}">
                                <button type="submit" class="text-xs font-semibold uppercase tracking-widest text-indigo-600 hover:text-indigo-900">{{ $code->status === PlanCode::STATUS_ACTIVE ? 'Turn off' : 'Turn on' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <x-ui.empty-row colspan="8" message="No codes yet." />
                @endforelse
            </x-ui.table>
            {{ $codes->links() }}
        </div>
    </div>
</x-app-layout>
