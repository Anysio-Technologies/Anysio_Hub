@php use App\Support\Money; @endphp
<x-app-layout>
    <x-ui.page-header :title="$subscription->product->name.' · '.$subscription->user->name" :subtitle="$subscription->user->email">
        <x-slot name="actions">
            @if ($url = $subscription->productAdminUrl())
                <x-form.secondary-button href="{{ $url }}" target="_blank" rel="noopener">Manage in {{ $subscription->product->name }}</x-form.secondary-button>
            @endif
            <a href="{{ route('admin.subscriptions.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-900">Back to subscriptions</a>
        </x-slot>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Subscription" subtitle="Changes are sent to the product straight away.">
            <x-form.form method="PUT" :action="route('admin.subscriptions.update', $subscription)" :autofocus="false" class="space-y-4">
                <div>
                    <x-form.input-label for="plan_id" value="Plan" />
                    <select id="plan_id" name="plan_id" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">No plan</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" @selected(old('plan_id', $subscription->plan_id) === $plan->id)>{{ $plan->name }} ({{ Money::format($plan->price) }} {{ $plan->price_mode }})</option>
                        @endforeach
                    </select>
                </div>
                @if ($roles)
                    <div>
                        <x-form.input-label for="account_role" value="Account type" />
                        <select id="account_role" name="account_role" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($roles as $value => $label)
                                <option value="{{ $value }}" @selected(old('account_role', $subscription->account_role) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-form.input-label for="status" value="Status" />
                        <select id="status" name="status" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (\App\Models\Subscription::STATUSES as $status)
                                <option value="{{ $status }}" @selected(old('status', $subscription->status) === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-form.input-label for="discount_rate" value="Discount (%)" />
                        <x-form.text-input id="discount_rate" name="discount_rate" type="number" min="0" max="100" class="mt-1" :value="old('discount_rate', $subscription->discount_rate)" />
                        <x-form.input-error :messages="$errors->get('discount_rate')" class="mt-2" />
                    </div>
                    <div>
                        <x-form.input-label for="start_date" value="Start date" />
                        <x-form.text-input id="start_date" name="start_date" type="date" class="mt-1" :value="old('start_date', $subscription->start_date?->toDateString())" />
                    </div>
                    <div>
                        <x-form.input-label for="end_date" value="Paid until" />
                        <x-form.text-input id="end_date" name="end_date" type="date" class="mt-1" :value="old('end_date', $subscription->end_date?->toDateString())" />
                        <x-form.input-error :messages="$errors->get('end_date')" class="mt-2" />
                    </div>
                    <div>
                        <x-form.input-label for="extra_quantity" value="Extra leases" info="Added on top of the plan's included leases." />
                        <x-form.text-input id="extra_quantity" name="extra_quantity" type="number" min="0" class="mt-1" :value="old('extra_quantity', $subscription->extra_quantity)" />
                        <x-form.input-error :messages="$errors->get('extra_quantity')" class="mt-2" />
                    </div>
                </div>
                @if ($subscription->trial_ends_at)
                    <div class="space-y-2">
                        <x-form.input-label value="Free month" />
                        @if ($subscription->isTrialRefused())
                            <p class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">Stopped going live: another account already used this website address, phone number or email.</p>
                        @endif
                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <x-form.checkbox name="trial_allowed" value="1" :checked="(bool) old('trial_allowed', $subscription->trial_check === \App\Models\Subscription::TRIAL_ALLOWED)" />
                            Allow the free month even if another account used the same business details
                        </label>
                    </div>
                @endif
                @if ($features)
                    <div class="space-y-2">
                        <x-form.input-label value="Add-ons" />
                        @foreach ($features as $key => $label)
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <x-form.checkbox name="features[]" :value="$key" :checked="in_array($key, old('features', $subscription->features ?? []), true)" />
                                {{ $label }}
                            </label>
                        @endforeach
                        <x-form.input-error :messages="$errors->get('features.*')" class="mt-2" />
                    </div>
                @endif
                <div class="flex justify-end">
                    <x-form.primary-button loading="loading">Save subscription</x-form.primary-button>
                </div>
            </x-form.form>
        </x-ui.card>

        <div class="space-y-6">
        @if ($canStartTrial)
            <x-ui.card title="Free trial" subtitle="Anysio prepared this for the customer. The free trial has not started, so nothing runs out yet.">
                <p class="text-sm text-gray-600">Before handing it over, set the customer's real email under <a href="{{ route('admin.users.show', $subscription->user) }}" class="font-semibold text-indigo-600 hover:text-indigo-900">Users</a>.</p>
                <x-form.form method="POST" :action="route('admin.subscriptions.trial', $subscription)" :autofocus="false" class="mt-4">
                    <x-form.primary-button loading="loading">Start free trial today</x-form.primary-button>
                </x-form.form>
                <x-form.input-error :messages="$errors->get('trial')" class="mt-2" />
            </x-ui.card>
        @endif
        <x-ui.card title="Invoices">
            <form method="POST" action="{{ route('admin.subscriptions.invoice', $subscription) }}" class="mb-4 flex justify-end">
                @csrf
                <x-form.secondary-button type="submit">Issue invoice</x-form.secondary-button>
            </form>
            <ul class="divide-y divide-gray-100 text-sm">
                @forelse ($subscription->invoices->sortByDesc('created_at') as $invoice)
                    <li class="py-3" x-data="{ open: false }">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <a href="{{ route('admin.invoices.index', ['search' => $invoice->invoice_no]) }}" class="font-medium text-indigo-600 hover:text-indigo-900">{{ $invoice->invoice_no }}</a>
                            <span class="text-gray-700">{{ Money::format($invoice->total_amount, $invoice->currency) }} · balance {{ Money::format($invoice->amount_balance, $invoice->currency) }}</span>
                            <x-ui.badge :status="$invoice->status" />
                        </div>
                        @if ($invoice->isOpen())
                            <div class="mt-2 flex gap-3">
                                <button type="button" class="text-xs font-semibold uppercase text-indigo-600 hover:text-indigo-900" @click="open = !open">Record payment</button>
                                @if ($invoice->amount_paid === 0)
                                    <form method="POST" action="{{ route('admin.invoices.void', $invoice) }}">
                                        @csrf
                                        <button type="submit" class="text-xs font-semibold uppercase text-red-600 hover:text-red-800">Void</button>
                                    </form>
                                @endif
                            </div>
                            <x-form.form x-show="open" x-cloak method="POST" :action="route('admin.invoices.payments.store', $invoice)" :autofocus="false" class="mt-3 grid gap-3 rounded-lg border border-gray-200 p-3 sm:grid-cols-3">
                                <div>
                                    <x-form.input-label value="Amount (RM)" />
                                    <x-form.text-input name="amount" type="number" step="0.01" min="0.01" class="mt-1" :value="Money::toUnits($invoice->amount_balance, $invoice->currency)" required />
                                </div>
                                <div>
                                    <x-form.input-label value="Method" />
                                    <select name="method" class="mt-1 h-[38px] w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        @foreach (['bank_transfer' => 'Bank transfer', 'cash' => 'Cash', 'cheque' => 'Cheque', 'online' => 'Online', 'other' => 'Other'] as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <x-form.input-label value="Reference" />
                                    <x-form.text-input name="reference" class="mt-1" />
                                </div>
                                <div class="sm:col-span-3 flex justify-end">
                                    <x-form.primary-button size="sm" loading="loading">Save payment</x-form.primary-button>
                                </div>
                            </x-form.form>
                        @endif
                    </li>
                @empty
                    <li class="py-3 text-gray-500">No invoices yet.</li>
                @endforelse
            </ul>
        </x-ui.card>
        </div>
    </div>
</x-app-layout>
