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

<style>
.pick{display:grid;grid-template-rows:1fr;opacity:1;transition:grid-template-rows .5s cubic-bezier(.4,0,.2,1),opacity .3s ease,margin .5s cubic-bezier(.4,0,.2,1),transform .5s cubic-bezier(.4,0,.2,1)}
.pick>div{overflow:hidden;min-height:0;padding:6px;margin:-6px}
.pick.gone{grid-template-rows:0fr;opacity:0;margin-top:-12px;transform:translateY(-6px) scale(.97);pointer-events:none}
.opt{position:relative;display:flex;align-items:center;gap:14px;min-height:68px;box-sizing:border-box;padding:14px 18px;border:1px solid #e5e7eb;border-radius:14px;background:#fff;cursor:pointer;transition:border-color .25s,background .25s,box-shadow .25s,transform .25s}
.opt:hover{border-color:#c7d2fe;transform:translateY(-2px);box-shadow:0 14px 28px -18px rgba(79,70,229,.45)}
.opt.on{border-color:transparent;background:linear-gradient(#fff,#fff) padding-box,linear-gradient(135deg,#6366f1,#22d3ee) border-box;border:1.5px solid transparent;box-shadow:0 18px 36px -22px rgba(79,70,229,.55);cursor:default;transform:none}
.opt.on:hover{transform:none}
.opt input{position:absolute;opacity:0;width:1px;height:1px}
.opt:has(input:focus-visible){outline:2px solid #4f46e5;outline-offset:3px}
.tick{flex:none;display:inline-flex;width:26px;height:26px;align-items:center;justify-content:center;border-radius:50%;border:2px solid #d1d5db;color:transparent;transition:all .3s cubic-bezier(.34,1.56,.64,1)}
.opt:hover .tick{border-color:#a5b4fc}
.opt.on .tick{border-color:transparent;background:linear-gradient(135deg,#6366f1,#4f46e5);color:#fff;transform:scale(1.08);box-shadow:0 6px 14px -6px rgba(79,70,229,.8)}
.chg{display:inline-flex;align-items:center;gap:4px;min-height:32px;padding:0 4px 0 2px;border:0;background:none;color:#4f46e5;font:700 12px Figtree,sans-serif;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;cursor:pointer;border-radius:6px}
.chg svg{transition:transform .2s}
.chg:hover{color:#3730a3}.chg:hover svg{transform:translateX(-3px)}
.chg:focus-visible{outline:2px solid #4f46e5;outline-offset:2px}
.step-a{transition:opacity .4s ease .25s,transform .4s ease .25s}.step-s{opacity:0;transform:translateY(12px)}.step-e{opacity:1;transform:none}
@@media (prefers-reduced-motion:reduce){.pick,.opt,.tick,.step-a{transition:none}}
</style>
<div class="up d3" x-data="{ product: @js(old('product', $selected)) }" style="position:relative;display:flex;flex-direction:column;gap:22px;padding:clamp(24px,4vw,40px);border-radius:20px;background:#fff;border:1px solid #e5e7eb;box-shadow:0 30px 60px -30px rgba(79,70,229,.45)">
<fieldset style="margin:0;padding:0;border:0;display:flex;flex-direction:column;gap:12px;min-width:0">
<legend class="sr-only" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)">Choose a product</legend>
<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:32px;margin-bottom:2px">
<p style="{{ $lab }}" x-text="product ? '1 · Your choice' : '1 · Choose a product'">1 · Choose a product</p>
<span x-show="product" x-transition.opacity.duration.300ms @if (! old('product', $selected)) style="display:none" @endif><button type="button" class="chg" x-on:click="product = null"><svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"></path></svg>Choose another product</button></span>
</div>
@foreach ($options as $option)
<div x-bind:class="{ gone: product && product !== @js($option['key']) }" @class(['pick', 'gone' => old('product', $selected) && old('product', $selected) !== $option['key']])>
<div>
<label x-bind:class="{ on: product === @js($option['key']) }" @class(['opt', 'on' => old('product', $selected) === $option['key']])>
<input type="radio" name="product_choice" value="{{ $option['key'] }}" x-model="product">
<span class="tick"><svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"></path></svg></span>
<span style="display:flex;flex-direction:column;gap:2px;flex:1;min-width:0">
<span style="font-size:17px;font-weight:700;color:#1e293b">{{ $option['name'] }}</span>
@if ($option['tagline'])<span style="font-size:14px;color:#4b5563">{{ $option['tagline'] }}</span>@endif
</span>
@if ($option['demo'] && $option['live'])
<span style="flex:none;padding:4px 10px;border-radius:999px;background:#eef2ff;border:1px solid #c7d2fe;color:#3730a3;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;white-space:nowrap">Try it yourself</span>
@elseif (! $option['live'])
<x-ui.badge status="coming_soon" />
@endif
</label>
</div>
</div>
@endforeach
</fieldset>

<p x-show="! product" style="@if (old('product', $selected))display:none;@endif margin:0;font-size:14px;color:#6b7280">Pick one above to see how to book your demo.</p>

@foreach ($options as $option)
<div x-show="product === @js($option['key'])" x-transition:enter="step-a" x-transition:enter-start="step-s" x-transition:enter-end="step-e" style="border-top:1px solid #e5e7eb;padding-top:22px;@if ($option['key'] !== old('product', $selected))display:none @endif">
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
