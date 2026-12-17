@extends('layouts.site')

@section('title', 'Book a demo · Anysio Technologies')
@section('description', 'Book a free demo of an Anysio product or a customised solution. Try Anysio PMS yourself on the demo site, or message us on WhatsApp.')

@php
    $btn = 'display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:52px;box-sizing:border-box;padding:0 26px;border:0;border-radius:8px;background:#4f46e5;color:#fff;font:600 13px Figtree,sans-serif;letter-spacing:.08em;text-transform:uppercase;text-decoration:none;cursor:pointer';
    $lab = 'margin:0;font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#4338ca';
@endphp

@section('content')
<section style="position:relative;overflow:hidden;background:#fff;min-height:calc(100vh - 160px)">
<div class="grid"></div>
<div class="blob b1" style="width:520px;height:520px;left:-200px;top:-160px;background:#c7d2fe;opacity:.7"></div>
<div class="blob b2" style="width:420px;height:420px;right:-140px;bottom:-120px;background:#a5f3fc;opacity:.5"></div>
<div style="position:relative;max-width:1200px;margin:0 auto;box-sizing:border-box;padding:72px clamp(16px,4vw,32px) 96px;display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:56px;align-items:start">

<div style="display:flex;flex-direction:column;gap:22px">
<p class="up d1" style="margin:0;align-self:flex-start;display:inline-flex;align-items:center;gap:10px;padding:8px 14px;border-radius:999px;border:1px solid #c7d2fe;background:#eef2ff;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#3730a3"><span style="width:8px;height:8px;border-radius:50%;background:#4f46e5;box-shadow:0 0 0 4px rgba(79,70,229,.18)"></span>Free · No commitment</p>
<h1 class="up d2" style="margin:0;font-size:clamp(40px,5vw,62px);line-height:1.05;font-weight:800;letter-spacing:-.035em;color:#0f172a">Book a <span class="shine">demo</span></h1>
<p class="up d3" style="margin:0;max-width:46ch;font-size:19px;line-height:31px;color:#4b5563">Pick what you'd like to see. Some products you can try yourself straight away on our demo site; for the rest, send us a WhatsApp message and we'll arrange a time with you.</p>
<ol class="up d4" style="margin:8px 0 0;padding:0;list-style:none;display:flex;flex-direction:column;gap:14px">
@foreach ([
    ['Choose a product', 'Or a customised solution, if none of them fits yet.'],
    ['Book your demo', 'Try it yourself on the demo site, or message us on WhatsApp.'],
    ['See it fit', 'We answer your questions and show how it works for your business.'],
] as [$title, $text])
<li style="display:flex;gap:14px;align-items:flex-start"><span style="flex:none;display:inline-flex;width:36px;height:36px;align-items:center;justify-content:center;border-radius:10px;background:{{ $loop->last ? '#4f46e5' : '#eef2ff' }};color:{{ $loop->last ? '#fff' : '#4338ca' }};font-size:14px;font-weight:800">{{ $loop->iteration }}</span><span style="display:flex;flex-direction:column;gap:2px"><span style="font-size:17px;font-weight:700;color:#1e293b">{{ $title }}</span><span style="font-size:15px;line-height:24px;color:#4b5563">{{ $text }}</span></span></li>
@endforeach
</ol>
</div>

<div class="up d3" x-data="{ product: @js(old('product', $selected)) }" style="position:relative;display:flex;flex-direction:column;gap:22px;padding:clamp(24px,4vw,40px);border-radius:20px;background:#fff;border:1px solid #e5e7eb;box-shadow:0 30px 60px -30px rgba(79,70,229,.45)">
<fieldset style="margin:0;padding:0;border:0;display:flex;flex-direction:column;gap:12px">
<legend style="{{ $lab }};margin-bottom:12px">1 · Choose a product</legend>
@foreach ($options as $option)
<label class="card" x-bind:style="product === @js($option['key']) ? 'border-color:#4f46e5;background:#eef2ff;box-shadow:0 0 0 1px #4f46e5' : ''" style="display:flex;align-items:center;gap:14px;min-height:56px;box-sizing:border-box;padding:14px 16px;border:1px solid #d1d5db;border-radius:12px;background:#fff;cursor:pointer">
<input type="radio" name="product_choice" value="{{ $option['key'] }}" x-model="product" style="width:18px;height:18px;margin:0;flex:none;accent-color:#4f46e5">
<span style="display:flex;flex-direction:column;gap:2px;flex:1">
<span style="font-size:17px;font-weight:700;color:#1e293b">{{ $option['name'] }}</span>
@if ($option['tagline'])<span style="font-size:14px;color:#4b5563">{{ $option['tagline'] }}</span>@endif
</span>
@if ($option['demo'] && $option['live'])
<span style="flex:none;padding:4px 10px;border-radius:999px;background:#dcfce7;color:#166534;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase">Try it yourself</span>
@elseif (! $option['live'])
<x-ui.badge status="coming_soon" />
@endif
</label>
@endforeach
</fieldset>

<div style="height:1px;background:#e5e7eb"></div>

@foreach ($options as $option)
<div x-show="product === @js($option['key'])" @if ($option['key'] !== old('product', $selected)) style="display:none" @endif>
@if ($option['demo'] && $option['live'])
{{-- Self-service: register on the demo site. --}}
<form method="POST" action="{{ route('demo.start') }}" x-data="{ sending: false }" x-on:submit="sending = true" style="display:flex;flex-direction:column;gap:14px">
@csrf
<input type="hidden" name="product" value="{{ $option['key'] }}">
<fieldset style="margin:0;padding:0;border:0;display:flex;flex-direction:column;gap:10px">
<legend style="{{ $lab }};margin-bottom:4px">2 · {{ $option['demo']['question'] }}</legend>
<p style="margin:0 0 4px;font-size:15px;line-height:24px;color:#4b5563">Choose the option that best describes you. It will be picked for you on the demo registration form; you can change it there.</p>
@foreach ($option['demo']['roles'] as $value => $role)
<label style="display:flex;align-items:flex-start;gap:12px;padding:14px 16px;border:1px solid #d1d5db;border-radius:12px;cursor:pointer">
<input type="radio" name="role" value="{{ $value }}" required @checked(old('role') === $value) style="width:18px;height:18px;margin:2px 0 0;flex:none;accent-color:#4f46e5">
<span style="display:flex;flex-direction:column;gap:2px"><span style="font-size:16px;font-weight:700;color:#1e293b">{{ $role['label'] }}</span><span style="font-size:14px;line-height:22px;color:#4b5563">{{ $role['text'] }}</span></span>
</label>
@endforeach
@error('role')<p role="alert" style="margin:0;font-size:14px;color:#b91c1c">{{ $message }}</p>@enderror
</fieldset>
<button type="submit" class="btn" x-bind:disabled="sending" style="{{ $btn }}">
<svg x-show="sending" x-cloak aria-hidden="true" class="spin" style="animation-duration:1s" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M12 3a9 9 0 1 0 9 9" stroke-linecap="round"></path></svg>
Continue to demo registration
</button>
<p style="margin:0;font-size:14px;line-height:22px;color:#6b7280">You'll create your own demo account on the {{ $option['name'] }} demo site and can try everything right away.</p>
</form>
@elseif ($option['whatsapp'])
{{-- Everything else: a WhatsApp chat with the team. --}}
<div style="display:flex;flex-direction:column;gap:14px">
<p style="{{ $lab }}">2 · Book your demo</p>
<p style="margin:0;font-size:16px;line-height:26px;color:#4b5563">
@if ($option['key'] === 'custom')
Tell us about your business on WhatsApp and we'll set up a time to talk through a solution made for you.
@else
The {{ $option['name'] }} demo is arranged with our team. Send us a WhatsApp message and we'll pick a time that suits you.
@endif
</p>
<a class="btn" href="{{ $option['whatsapp'] }}" target="_blank" rel="noopener" style="{{ $btn }}">
<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2c-1.5 0-3-.4-4.3-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.9 11.9 0 0 0 4.6 4c1.7.7 2.3.8 3.2.7.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.2-.3-.2-.5-.3z"></path></svg>
Book a demo on WhatsApp
</a>
<p style="margin:0;font-size:14px;line-height:22px;color:#6b7280">Opens WhatsApp with a message ready to send to Anysio.</p>
</div>
@endif
</div>
@endforeach
</div>
</div>
</section>
@endsection
