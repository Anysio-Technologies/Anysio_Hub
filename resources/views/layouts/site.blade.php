<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Anysio Technologies · Any Solution IO')</title>
<meta name="description" content="@yield('description', __('Anysio Technologies (Any Solution IO) uses technology to build simple, dependable solutions for every person and business that needs one, starting with Anysio PMS and Anysio Social.'))">
@hasSection('translated')
{{-- This page exists in every language: tell search engines where each one is. --}}
@foreach (config('hub.locales') as $code => $name)
<link rel="alternate" hreflang="{{ $code === 'zh_CN' ? 'zh-Hans' : $code }}" href="{{ $code === 'en' ? url()->current() : url()->current().'?lang='.$code }}">
@endforeach
<link rel="alternate" hreflang="x-default" href="{{ url()->current() }}">
@endif
@hasSection('ads')
@if (\App\Support\AdSense::enabled())
{{-- Only pages that ask for ads load AdSense. --}}
<meta name="google-adsense-account" content="{{ \App\Support\AdSense::client() }}">
<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ \App\Support\AdSense::client() }}" crossorigin="anonymous"></script>
@endif
@endif
<link rel="icon" type="image/png" href="{{ asset('image/anysio_logo.png') }}">
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />
@if (app()->getLocale() === 'zh_CN')
<link href="https://fonts.bunny.net/css?family=noto-sans-sc:400,500,700,800&display=swap" rel="stylesheet" />
@endif
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
body{margin:0;background:#f3f4f6;font-family:Figtree,'Noto Sans SC',ui-sans-serif,system-ui,sans-serif}
a{color:#4f46e5}a:hover{color:#312e81}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
@@media (max-width:900px){.hn{display:none!important}}
@@media (max-width:560px){.hn2{display:none!important}}
.lang{position:relative}
.lang summary{list-style:none;display:inline-flex;align-items:center;gap:6px;min-height:44px;padding:0 10px;border-radius:6px;cursor:pointer;color:#374151;font-size:14px;font-weight:600;transition:background .2s,color .2s}
.lang summary::-webkit-details-marker{display:none}
.lang summary:hover,.lang[open] summary{background:#eef2ff;color:#3730a3}
.lang summary:focus-visible{outline:2px solid #6366f1;outline-offset:3px}
.lang ul{position:absolute;right:0;top:calc(100% + 6px);z-index:30;min-width:190px;margin:0;padding:6px;list-style:none;background:#fff;border:1px solid #e5e7eb;border-radius:12px;box-shadow:0 20px 40px -16px rgba(15,23,42,.35);animation:pop .18s ease-out}
.lang a{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:40px;padding:0 12px;border-radius:8px;color:#1e293b;font-size:15px;font-weight:500;text-decoration:none}
.lang a:hover{background:#eef2ff;color:#3730a3}
.lang a[aria-current]{color:#4338ca;font-weight:700}
@@keyframes pop{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:none}}
.nav{color:#374151;text-decoration:none;transition:color .2s}.nav:hover{color:#4f46e5}
.btn{transition:transform .2s,box-shadow .2s,background .2s}.btn:hover{background:#4338ca!important;color:#fff!important;transform:translateY(-2px);box-shadow:0 12px 28px -10px rgba(79,70,229,.6)}
.ghost{transition:background .2s,border-color .2s}.ghost:hover{background:#eef2ff!important;border-color:#818cf8!important}
.ghostd{transition:background .2s,border-color .2s}.ghostd:hover{background:rgba(255,255,255,.2)!important;border-color:rgba(255,255,255,.5)!important;color:#fff!important}
.wbtn{transition:transform .2s,box-shadow .2s}.wbtn:hover{transform:translateY(-2px);box-shadow:0 12px 28px -10px rgba(15,23,42,.45)}
.btn:focus-visible,.ghost:focus-visible,.wbtn:focus-visible,.nav:focus-visible{outline:2px solid #6366f1;outline-offset:3px}

[x-cloak]{display:none!important}
.svc{position:relative}
.svc-btn{display:inline-flex;align-items:center;gap:6px;min-height:44px;padding:0;border:0;background:none;font:inherit;cursor:pointer}
.svc-btn[aria-expanded=true]{color:#4f46e5}
.svc-panel{position:absolute;left:50%;top:100%;z-index:30;width:min(380px,calc(100vw - 32px));padding-top:8px;transform:translateX(-50%)}
@@media (max-width:640px){.svc{position:static}.svc-panel{left:16px;right:16px;width:auto;transform:none}}
.svc-box{padding:10px;background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 24px 48px -18px rgba(15,23,42,.35)}
.svc-label{margin:6px 10px 4px;font-size:11px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#6b7280}
.svc-list{margin:0;padding:0;list-style:none}
.svc-item{display:flex;gap:12px;align-items:flex-start;padding:10px;border-radius:10px;color:#1e293b;text-decoration:none;transition:background .15s}
.svc-item:hover,.svc-item:focus-visible{background:#eef2ff;color:#1e293b}
.svc-item:focus-visible{outline:2px solid #6366f1;outline-offset:1px}
.svc-icon{flex:none;display:inline-flex;width:36px;height:36px;align-items:center;justify-content:center;border-radius:10px;background:#4f46e5;color:#fff;font-weight:800;font-size:15px}
.svc-icon-alt{background:#ecfeff;color:#0e7490;border:1px dashed #67e8f9}
.svc-text{display:flex;flex-direction:column;gap:2px;min-width:0}
.svc-name{display:flex;flex-wrap:wrap;align-items:center;gap:8px;font-size:15px;font-weight:700}
.svc-desc{font-size:13px;line-height:19px;font-weight:400;color:#4b5563}
.svc-soon{padding:1px 8px;border-radius:999px;background:#fef3c7;color:#92400e;font-size:10px;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
.svc-wa{margin-top:2px;font-size:12px;font-weight:600;color:#15803d}
.svc-sep{height:1px;margin:8px 10px;background:#e5e7eb}
.svc-note{display:flex;gap:8px;margin:6px 4px 8px;padding:10px 12px;border-radius:10px;background:#fffbeb;border:1px solid #fde68a;font-size:12.5px;line-height:19px;color:#78350f}
.svc-note svg{flex:none;margin-top:1px}
.svc-all{display:flex;align-items:center;justify-content:center;gap:6px;min-height:40px;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none}
.svc-all:hover{background:#eef2ff}

.blob{position:absolute;border-radius:50%;filter:blur(80px);pointer-events:none}
.b1{animation:drift1 18s ease-in-out infinite}
.b2{animation:drift2 22s ease-in-out infinite}
.b3{animation:drift3 26s ease-in-out infinite}
@@keyframes drift1{0%,100%{transform:translate(0,0) scale(1)}50%{transform:translate(120px,80px) scale(1.15)}}
@@keyframes drift2{0%,100%{transform:translate(0,0) scale(1)}50%{transform:translate(-140px,60px) scale(.9)}}
@@keyframes drift3{0%,100%{transform:translate(0,0)}50%{transform:translate(60px,-90px)}}

.grid{position:absolute;inset:0;pointer-events:none;background-image:linear-gradient(rgba(79,70,229,.07) 1px,transparent 1px),linear-gradient(90deg,rgba(79,70,229,.07) 1px,transparent 1px);background-size:56px 56px;animation:pan 30s linear infinite;-webkit-mask-image:radial-gradient(ellipse at 50% 40%,#000 30%,transparent 75%);mask-image:radial-gradient(ellipse at 50% 40%,#000 30%,transparent 75%)}
.gridw{background-image:linear-gradient(rgba(255,255,255,.1) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.1) 1px,transparent 1px)}
@@keyframes pan{to{background-position:56px 56px}}

.up{opacity:0;animation:up .9s cubic-bezier(.2,.7,.2,1) forwards}
.d1{animation-delay:.1s}.d2{animation-delay:.25s}.d3{animation-delay:.4s}.d4{animation-delay:.55s}
@@keyframes up{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:none}}

.words{display:inline-block;height:1.1em;overflow:hidden;vertical-align:bottom}
.words span{display:block;height:1.1em;animation:words 12s cubic-bezier(.7,0,.3,1) infinite}
@@keyframes words{0%,16%{transform:translateY(0)}20%,36%{transform:translateY(-100%)}40%,56%{transform:translateY(-200%)}60%,76%{transform:translateY(-300%)}80%,96%{transform:translateY(-400%)}100%{transform:translateY(-500%)}}

.shine{background:linear-gradient(90deg,#4f46e5,#0e7490,#7c3aed,#4f46e5);background-size:300% 100%;-webkit-background-clip:text;background-clip:text;color:transparent;animation:shine 6s linear infinite}
.shinew{background:linear-gradient(90deg,#ffffff,#a5f3fc,#c7d2fe,#ffffff);background-size:300% 100%;-webkit-background-clip:text;background-clip:text;color:transparent;animation:shine 6s linear infinite}
.shinec{background:linear-gradient(90deg,#67e8f9,#a5b4fc,#22d3ee,#67e8f9);background-size:300% 100%;-webkit-background-clip:text;background-clip:text;color:transparent;animation:shine 6s linear infinite}
@@keyframes shine{to{background-position:300% 0}}

.ring{position:absolute;border-radius:50%;border:1.5px solid #c7d2fe}
.spin{animation:spin 24s linear infinite}.spinr{animation:spin 34s linear infinite reverse}
.counter{animation:spin 24s linear infinite reverse}.counterr{animation:spin 34s linear infinite}
@@keyframes spin{to{transform:rotate(360deg)}}
.core{animation:pulse 3.2s ease-in-out infinite}
@@keyframes pulse{0%,100%{box-shadow:0 0 0 0 rgba(79,70,229,.4),0 16px 40px -8px rgba(79,70,229,.55)}50%{box-shadow:0 0 0 22px rgba(79,70,229,0),0 16px 50px -8px rgba(8,145,178,.5)}}

.marq{display:flex;width:max-content;animation:marq 32s linear infinite}
@@keyframes marq{to{transform:translateX(-50%)}}

.card{transition:transform .3s cubic-bezier(.2,.7,.2,1),box-shadow .3s,border-color .3s}
.card:hover{transform:translateY(-6px);box-shadow:0 24px 48px -20px rgba(79,70,229,.4);border-color:#a5b4fc!important}
.letter{transition:transform .35s cubic-bezier(.2,.7,.2,1)}
.card:hover .letter{transform:scale(1.08) rotate(-3deg)}

.flow{position:relative;height:2px;background:linear-gradient(90deg,#e0e7ff,#a5b4fc,#e0e7ff)}
.flow i{position:absolute;top:-5px;left:0;width:12px;height:12px;border-radius:50%;background:#4f46e5;box-shadow:0 0 14px rgba(79,70,229,.7);animation:travel 3.6s ease-in-out infinite}
.flow i:nth-child(2){animation-delay:1.2s}.flow i:nth-child(3){animation-delay:2.4s}
@@keyframes travel{0%{left:0;opacity:0}10%{opacity:1}90%{opacity:1}100%{left:calc(100% - 12px);opacity:0}}

.float{animation:float 6s ease-in-out infinite}
@@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}

@@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}.up{opacity:1}}

/* Scroll reveal (real browsers only; content stays visible without JS) */
.js .rv{opacity:0;transform:translateY(40px);transition:opacity .8s cubic-bezier(.2,.7,.2,1),transform .8s cubic-bezier(.2,.7,.2,1)}
.js .rv.in{opacity:1;transform:none}
@@media (prefers-reduced-motion:reduce){.js .rv{opacity:1;transform:none}}
html{scroll-behavior:smooth}
section[id]{scroll-margin-top:84px}
</style>
<script>
document.documentElement.classList.add('js');
document.addEventListener('DOMContentLoaded', function () {
  var els = document.querySelectorAll('.rv');
  if (!('IntersectionObserver' in window)) { els.forEach(function (e) { e.classList.add('in'); }); return; }
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
  }, { threshold: 0.12 });
  els.forEach(function (e) { io.observe(e); });
});
</script>
</head>
<body class="antialiased">
@php($home = request()->routeIs('welcome') ? '' : route('welcome'))
<div style="min-height:100vh;background:#f3f4f6;font-family:Figtree,'Noto Sans SC',sans-serif;color:#111827;overflow-x:hidden">

<header style="position:sticky;top:0;z-index:20;background:rgba(255,255,255,.85);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border-bottom:1px solid #e5e7eb">
<div style="max-width:1200px;margin:0 auto;padding:10px clamp(16px,4vw,32px);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px">
<a href="{{ route('welcome') }}" aria-label="{{ __('Anysio Technologies home') }}" style="display:block;width:100px"><img src="{{ asset('image/anysio_logo.png') }}" alt="Anysio" style="display:block;width:100px;height:60px;object-fit:cover"></a>
<nav aria-label="{{ __('Main') }}" style="display:flex;flex-wrap:wrap;align-items:center;gap:clamp(12px,2.6vw,28px);font-size:15px;font-weight:500">
<a class="nav hn" href="{{ $home }}#name" style="display:inline-flex;align-items:center;min-height:44px">{{ __('Our name') }}</a>
<a class="nav hn" href="{{ $home }}#vision" style="display:inline-flex;align-items:center;min-height:44px">{{ __('Vision & mission') }}</a>
<a class="nav hn" href="{{ $home }}#approach" style="display:inline-flex;align-items:center;min-height:44px">{{ __('How we work') }}</a>
<x-site.services-menu />
<a class="ghost hn2" href="{{ route('demo.create') }}" style="display:inline-flex;align-items:center;gap:8px;min-height:44px;box-sizing:border-box;padding:0 16px;border-radius:6px;border:1px solid #c7d2fe;background:#fff;color:#3730a3;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none;white-space:nowrap">{{ __('Book a demo') }}</a>
@auth
<a class="btn" href="{{ route('dashboard') }}" style="display:inline-flex;align-items:center;min-height:44px;box-sizing:border-box;padding:0 18px;border-radius:6px;background:#4f46e5;color:#fff;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">{{ __('My products') }}</a>
@else
<a href="{{ route('login') }}" style="display:inline-flex;align-items:center;min-height:44px;font-weight:600;text-decoration:none">{{ __('Sign in') }}</a>
<a class="btn" href="{{ route('register') }}" style="display:inline-flex;align-items:center;min-height:44px;box-sizing:border-box;padding:0 18px;border-radius:6px;background:#4f46e5;color:#fff;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none;white-space:nowrap">{{ __('Create account') }}</a>
@endauth
@php($short = ['en' => 'EN', 'ms' => 'BM', 'zh_CN' => '中文'])
<details class="lang" x-data x-on:click.outside="$el.removeAttribute('open')" x-on:keydown.escape="$el.removeAttribute('open')">
<summary aria-label="{{ __('Language') }}: {{ config('hub.locales')[app()->getLocale()] }}"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"></path></svg>{{ $short[app()->getLocale()] ?? strtoupper(app()->getLocale()) }}<svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"></path></svg></summary>
<ul>
@foreach (config('hub.locales') as $code => $name)
<li><a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" lang="{{ str_replace('_', '-', $code) }}" @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $name }}@if (app()->getLocale() === $code)<svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"></path></svg>@endif</a></li>
@endforeach
</ul>
</details>
</nav>
</div>
</header>

<main>
@yield('content')
</main>

@hasSection('ads')
<x-site.ad-slot name="site_footer" />
@endif

<footer style="background:#fff;border-top:1px solid #e5e7eb">
<div style="max-width:1200px;margin:0 auto;padding:24px clamp(16px,4vw,32px);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;font-size:14px;color:#4b5563">
<span>&copy; {{ date('Y') }} Anysio Technologies · Any Solution IO</span>
<span style="display:flex;gap:22px"><a class="nav" href="{{ $home }}#products" style="display:inline-flex;align-items:center;min-height:44px">{{ __('Products') }}</a>@guest<a class="nav" href="{{ route('login') }}" style="display:inline-flex;align-items:center;min-height:44px">{{ __('Sign in') }}</a>@endguest</span>
</div>
</footer>
</div>
</body>
</html>
