@extends('layouts.site')

@section('title', $page['title'] ?? $product->name.' · Anysio Technologies')
@section('description', $page['description'] ?? ($product->tagline ?: $product->name))

@php
    // Stroke icons for the feature cards (24×24).
    $icons = [
        'building' => '<path d="M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16"></path><path d="M15 9h4a1 1 0 0 1 1 1v11"></path><path d="M8 8h3M8 12h3M8 16h3"></path><path d="M2 21h20"></path>',
        'users' => '<circle cx="9" cy="8" r="3"></circle><circle cx="17" cy="9" r="2.5"></circle><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"></path><path d="M15 14.5c2.8 0 5 2.2 5 5"></path>',
        'document' => '<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"></path><path d="M14 3v5h5"></path><path d="M9 13h6M9 17h4"></path>',
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"></path><path d="M9 8h6M9 12h6M9 16h3"></path>',
        'drop' => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"></path><path d="M9.5 15a2.5 2.5 0 0 0 2.5 2.5"></path>',
        'wrench' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"></path>',
        'door' => '<path d="M5 21V4a1 1 0 0 1 1-1h9v18"></path><path d="M15 6h3a1 1 0 0 1 1 1v14"></path><path d="M3 21h18"></path><path d="M11 12h.01"></path>',
        'portal' => '<rect x="3" y="4" width="18" height="14" rx="2"></rect><path d="M8 21h8M12 18v3"></path><circle cx="12" cy="10" r="2.5"></circle><path d="M8.5 15c.8-1.4 2-2 3.5-2s2.7.6 3.5 2"></path>',
        'shield' => '<path d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z"></path><path d="M9 12l2 2 4-4"></path>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M3 10h18M8 3v4M16 3v4"></path><path d="M8 14h2M12 14h2M8 17h2"></path>',
        'check' => '<circle cx="12" cy="12" r="9"></circle><path d="M8 12l3 3 5-6"></path>',
        'send' => '<path d="M21 3L10 14"></path><path d="M21 3l-7 18-4-7-7-4z"></path>',
        'chat' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"></path><path d="M8.5 12h.01M12 12h.01M15.5 12h.01"></path>',
        'chart' => '<path d="M3 21h18"></path><path d="M6 17v-5M11 17V8M16 17v-3M20 17V5"></path>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="2"></rect><circle cx="9" cy="10" r="2"></circle><path d="M21 16l-5-5-9 9"></path>',
        'bell' => '<path d="M6 16V11a6 6 0 1 1 12 0v5l2 2H4z"></path><path d="M10 21h4"></path>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect>',
    ];
    $label = 'font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#4338ca';
    $primary = 'display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;background:#4f46e5;color:#fff;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none';
    $ghost = 'display:inline-flex;align-items:center;justify-content:center;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;border:1px solid #c7d2fe;background:#fff;color:#3730a3;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none';
@endphp

@section('content')
{{-- Hero --}}
<section style="position:relative;overflow:hidden;background:#fff;border-bottom:1px solid #e5e7eb">
<div class="grid"></div>
<div class="blob b1" style="width:520px;height:520px;left:-180px;top:-160px;background:#c7d2fe;opacity:.7"></div>
<div class="blob b2" style="width:420px;height:420px;right:-120px;top:20px;background:#a5f3fc;opacity:.5"></div>
<div style="position:relative;max-width:1200px;margin:0 auto;box-sizing:border-box;padding:72px clamp(16px,4vw,32px) 88px;display:flex;flex-direction:column;gap:24px">
<nav aria-label="Breadcrumb" class="up d1" style="font-size:14px;color:#6b7280"><a href="{{ route('welcome') }}#products" style="color:#4f46e5;text-decoration:none;font-weight:600">Solutions</a> <span aria-hidden="true">/</span> {{ $product->name }}</nav>
<div class="up d1" style="display:flex;flex-wrap:wrap;align-items:center;gap:10px">
<p style="margin:0;display:inline-flex;align-items:center;gap:10px;padding:8px 14px;border-radius:999px;border:1px solid #c7d2fe;background:#eef2ff;{{ $label }};color:#3730a3">{{ $product->name }}</p>
@if ($product->isLive())
<span style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;background:#dcfce7;color:#166534;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase"><span style="width:7px;height:7px;border-radius:50%;background:#22c55e"></span>Live</span>
@else
<x-ui.badge status="coming_soon" />
@endif
</div>
<h1 class="up d2" style="margin:0;max-width:18ch;font-size:clamp(40px,5.2vw,66px);line-height:1.05;font-weight:800;letter-spacing:-.035em;color:#0f172a">{{ $page['headline'] ?? $product->name }}</h1>
<p class="up d3" style="margin:0;max-width:62ch;font-size:19px;line-height:31px;color:#4b5563">{{ $page['lead'] ?? $product->description }}</p>
<div class="up d4" style="display:flex;flex-wrap:wrap;gap:12px;margin-top:4px">
@if ($product->isLive())
@guest
<a class="btn" href="{{ route('register.product', $product->key) }}" style="{{ $primary }}">{{ $page['get_started_label'] ?? 'Get started with '.\Illuminate\Support\Str::after($product->name, 'Anysio ') }}</a>
@else
<a class="btn" href="{{ route('dashboard') }}" style="{{ $primary }}">Open my products</a>
@endguest
@endif
<a class="ghost" href="{{ route('demo.create', ['product' => $product->key]) }}" style="{{ $ghost }};gap:10px"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M3 10h18M8 3v4M16 3v4"></path></svg> Book a demo</a>
<a class="ghost" href="#features" style="{{ $ghost }}">See what it does</a>
</div>
@if (! empty($page['audience']))
<div class="up d4" style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:8px">
<span style="font-size:14px;color:#6b7280;margin-right:4px">Made for</span>
@foreach ($page['audience'] as $who)
<span style="padding:6px 12px;border-radius:999px;background:#f3f4f6;border:1px solid #e5e7eb;font-size:14px;font-weight:600;color:#374151">{{ $who }}</span>
@endforeach
</div>
@endif
</div>
<div style="position:relative;background:#4f46e5;overflow:hidden;padding:14px 0">
<div class="marq">
@foreach ([false, true] as $copy)
<p @if ($copy) aria-hidden="true" @endif style="margin:0;display:flex;gap:40px;padding-right:40px;font-size:14px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#fff;white-space:nowrap">@foreach ($page['features'] ?? [] as $feature)<span>{{ $feature['title'] }}</span><span style="color:#a5f3fc">✦</span>@endforeach @if (empty($page['features']))<span>{{ $product->name }}</span><span style="color:#a5f3fc">✦</span><span>One Anysio account</span><span style="color:#a5f3fc">✦</span>@endif</p>
@endforeach
</div>
</div>
</section>

@if (! empty($page['features']))
{{-- Features --}}
<section id="features" style="background:#f3f4f6">
<div style="max-width:1200px;margin:0 auto;box-sizing:border-box;padding:96px clamp(16px,4vw,32px)">
<div class="rv" style="display:flex;flex-direction:column;gap:14px;max-width:720px">
<p style="margin:0;{{ $label }}">What it does</p>
<h2 style="margin:0;font-size:clamp(32px,4vw,46px);line-height:1.1;font-weight:800;letter-spacing:-.03em;color:#0f172a">{{ $page['features_title'] }}</h2>
</div>
<div style="margin-top:48px;display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px">
@foreach ($page['features'] as $feature)
<article class="card rv" style="display:flex;flex-direction:column;gap:12px;padding:30px;border-radius:16px;background:#fff;border:1px solid #e5e7eb;box-shadow:0 4px 6px -1px rgba(0,0,0,.07)">
<span class="float" style="display:inline-flex;width:52px;height:52px;align-items:center;justify-content:center;border-radius:14px;background:{{ $loop->index % 3 === 1 ? '#0e7490' : '#4f46e5' }};color:#fff;animation-delay:{{ ($loop->index % 4) * 1.2 }}s"><svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$feature['icon']] ?? $icons['grid'] !!}</svg></span>
<h3 style="margin:6px 0 0;font-size:22px;font-weight:700;color:#1e293b">{{ $feature['title'] }}</h3>
<p style="margin:0;font-size:16px;line-height:26px;color:#4b5563">{{ $feature['text'] }}</p>
<ul style="margin:6px 0 0;padding:0;list-style:none;display:flex;flex-direction:column;gap:10px">
@foreach ($feature['points'] as $point)
<li style="display:flex;gap:10px;align-items:flex-start;font-size:15px;line-height:23px;color:#374151"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:3px"><path d="M5 12l5 5 9-10"></path></svg><span>{{ $point }}</span></li>
@endforeach
</ul>
</article>
@endforeach
</div>
</div>
</section>
@endif

@if (! empty($page['offer']))
{{-- Price and free period --}}
<section id="offer" style="background:#fff;border-top:1px solid #e5e7eb">
<div style="max-width:1200px;margin:0 auto;box-sizing:border-box;padding:80px clamp(16px,4vw,32px)">
<div class="rv" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:32px;align-items:center;padding:clamp(28px,4vw,48px);border-radius:20px;background:#eef2ff;border:1px solid #c7d2fe">
<div style="display:flex;flex-direction:column;gap:14px">
<p style="margin:0;{{ $label }}">Pricing</p>
<h2 style="margin:0;font-size:clamp(30px,3.6vw,42px);line-height:1.1;font-weight:800;letter-spacing:-.03em;color:#0f172a">{{ $page['offer']['title'] }}</h2>
<p style="margin:0;max-width:52ch;font-size:17px;line-height:28px;color:#4b5563">{{ $page['offer']['text'] }}</p>
</div>
<ul style="margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:12px">
@foreach ($page['offer']['points'] ?? [] as $point)
<li style="display:flex;gap:12px;align-items:flex-start;font-size:16px;line-height:25px;font-weight:600;color:#1e293b"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:3px"><path d="M5 12l5 5 9-10"></path></svg><span>{{ $point }}</span></li>
@endforeach
</ul>
</div>
</div>
</section>
@endif

@if (! empty($page['steps']))
{{-- How it works --}}
<section style="background:#fff;border-top:1px solid #e5e7eb;border-bottom:1px solid #e5e7eb">
<div style="max-width:1200px;margin:0 auto;box-sizing:border-box;padding:96px clamp(16px,4vw,32px)">
<div class="rv" style="display:flex;flex-direction:column;gap:14px;max-width:720px">
<p style="margin:0;{{ $label }}">How it works</p>
<h2 style="margin:0;font-size:clamp(32px,4vw,46px);line-height:1.1;font-weight:800;letter-spacing:-.03em;color:#0f172a">{{ $page['steps_title'] }}</h2>
</div>
<ol class="rv" style="margin:48px 0 0;padding:0;list-style:none;display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px">
@foreach ($page['steps'] as $step)
<li class="card" style="display:flex;flex-direction:column;gap:10px;padding:24px;border-radius:16px;{{ $loop->last ? 'background:#4f46e5;border:1px solid #4f46e5;color:#fff' : 'background:#f8fafc;border:1px solid #e5e7eb' }}">
<span style="display:flex;align-items:center;gap:10px;font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:{{ $loop->last ? '#a5f3fc' : '#0e7490' }}"><span style="display:inline-flex;width:28px;height:28px;align-items:center;justify-content:center;border-radius:8px;background:{{ $loop->last ? 'rgba(255,255,255,.18)' : '#e0e7ff' }};color:{{ $loop->last ? '#fff' : '#3730a3' }};letter-spacing:0">{{ $loop->iteration }}</span>{{ $step['label'] }}</span>
<span style="font-size:19px;font-weight:700;color:{{ $loop->last ? '#fff' : '#1e293b' }}">{{ $step['title'] }}</span>
<span style="font-size:15px;line-height:24px;color:{{ $loop->last ? '#e0e7ff' : '#4b5563' }}">{{ $step['text'] }}</span>
</li>
@endforeach
</ol>
<div class="flow" aria-hidden="true" style="margin-top:28px"><i></i><i></i><i></i></div>
</div>
</section>
@endif

@include('partials.customise', ['productName' => $product->name])

{{-- Call to action --}}
<section id="contact" style="background:#f3f4f6">
<div style="max-width:1200px;margin:0 auto;box-sizing:border-box;padding:96px clamp(16px,4vw,32px)">
<div class="rv" style="position:relative;overflow:hidden;display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:40px;align-items:center;padding:clamp(32px,5vw,64px);border-radius:24px;background:#1e1b4b;color:#fff;box-shadow:0 30px 60px -24px rgba(30,27,75,.65)">
<div class="grid gridw"></div>
<div class="blob b3" style="width:380px;height:380px;right:-90px;top:-130px;background:#22d3ee;opacity:.35"></div>
<div class="blob b1" style="width:420px;height:420px;left:-140px;bottom:-200px;background:#6366f1;opacity:.55"></div>
<div style="position:relative;display:flex;flex-direction:column;gap:18px">
<h2 style="margin:0;font-size:clamp(34px,4.2vw,50px);line-height:1.08;font-weight:800;letter-spacing:-.035em">
@if ($product->isLive())
Ready to try <span class="shinec">{{ $product->name }}</span>?
@else
<span class="shinec">{{ $product->name }}</span> is coming soon.
@endif
</h2>
<p style="margin:0;max-width:46ch;font-size:18px;line-height:30px;color:#c7d2fe">One Anysio account works for every Anysio product. Questions first? Talk to us and we'll show you how it fits your business.</p>
<div style="display:flex;flex-wrap:wrap;gap:12px">
@if ($product->isLive())
@guest
<a class="wbtn" href="{{ route('register.product', $product->key) }}" style="display:inline-flex;align-items:center;justify-content:center;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;background:#22d3ee;color:#0f172a;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">{{ $page['get_started_label'] ?? 'Get started' }}</a>
@else
<a class="wbtn" href="{{ route('dashboard') }}" style="display:inline-flex;align-items:center;justify-content:center;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;background:#22d3ee;color:#0f172a;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">My products</a>
@endguest
@endif
<a class="wbtn" href="{{ route('demo.create', ['product' => $product->key]) }}" style="display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;background:#fff;color:#3730a3;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;text-decoration:none"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M3 10h18M8 3v4M16 3v4"></path></svg> Book a demo</a>
<a class="wbtn" href="{{ route('welcome') }}#products" style="display:inline-flex;align-items:center;justify-content:center;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;border:1px solid rgba(255,255,255,.6);color:#fff;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">All solutions</a>
</div>
</div>
<div style="position:relative;display:flex;flex-direction:column;gap:14px">
<a class="ghostd" href="mailto:kaifengchoong@gmail.com?subject={{ rawurlencode($product->name) }}" style="display:block;padding:18px 22px;border-radius:14px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.25);color:#fff;text-decoration:none"><span style="display:block;font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#c7d2fe">Email</span><span style="display:block;margin-top:6px;font-size:18px;font-weight:600;overflow-wrap:anywhere">kaifengchoong@gmail.com</span></a>
<a class="ghostd" href="https://wa.me/601110880912" target="_blank" rel="noopener" style="display:block;padding:18px 22px;border-radius:14px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.25);color:#fff;text-decoration:none"><span style="display:block;font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#c7d2fe">Phone / WhatsApp</span><span style="display:block;margin-top:6px;font-size:18px;font-weight:600">+60 11-1088 0912</span></a>
</div>
</div>
</div>
</section>
@endsection
