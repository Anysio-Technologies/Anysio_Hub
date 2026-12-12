@props(['status'])

@php
    // Status colours follow the Anysio theme (docs/design/anysio-theme.md section 2.3).
    $classes = match (strtolower((string) $status)) {
        'active', 'paid', 'approved', 'live' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'pending', 'unpaid', 'coming_soon' => 'bg-amber-100 text-amber-800 border-amber-200',
        'inactive', 'rejected', 'cancelled', 'overdue' => 'bg-rose-100 text-rose-800 border-rose-200',
        'partial' => 'bg-blue-100 text-blue-800 border-blue-200',
        'void', 'hidden' => 'bg-gray-100 text-gray-800 border-gray-200 line-through',
        default => 'bg-slate-100 text-slate-800 border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold uppercase $classes"]) }}>
    {{ str_replace('_', ' ', (string) $status) }}
</span>
