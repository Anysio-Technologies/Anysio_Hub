@extends('layouts.site')

@section('translated', true)
{{-- One ad band above the footer, never between sections. --}}
@section('ads', true)

@section('content')
<section style="position:relative;overflow:hidden;background:#fff;border-bottom:1px solid #e5e7eb">
<div class="grid"></div>
<div class="blob b1" style="width:520px;height:520px;left:-160px;top:-140px;background:#c7d2fe;opacity:.7"></div>
<div class="blob b2" style="width:440px;height:440px;right:-120px;top:40px;background:#a5f3fc;opacity:.55"></div>
<div class="blob b3" style="width:380px;height:380px;left:38%;bottom:-220px;background:#ddd6fe;opacity:.7"></div>
<div style="position:relative;max-width:1200px;margin:0 auto;box-sizing:border-box;padding:100px clamp(16px,4vw,32px) 110px;display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:64px;align-items:center">
<div style="display:flex;flex-direction:column;gap:26px">
<p class="up d1" style="margin:0;align-self:flex-start;display:inline-flex;align-items:center;gap:10px;padding:8px 14px;border-radius:999px;border:1px solid #c7d2fe;background:#eef2ff;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#3730a3"><span style="width:8px;height:8px;border-radius:50%;background:#4f46e5;box-shadow:0 0 0 4px rgba(79,70,229,.18)"></span>Any · Solution · IO</p>
<h1 class="up d2" style="margin:0;font-size:clamp(44px,5.6vw,72px);line-height:1.05;font-weight:800;letter-spacing:-.035em;color:#0f172a">@php($hero = __('site.hero'))
@php($gap = app()->getLocale() === 'zh_CN' ? '' : ' ')
{{ $hero['before'] }}{{ $gap }}<span class="sr">{{ $hero['words'][0] }}</span><span aria-hidden="true" class="words shine">@foreach ([...$hero['words'], $hero['words'][0]] as $word)<span>{{ $word }}</span>@endforeach</span>@if ($hero['after'] !== ''){{ $gap }}<span style="white-space:nowrap">{{ $hero['after'] }}</span>@endif</h1>
<p class="up d3" style="margin:0;max-width:52ch;font-size:19px;line-height:31px;color:#4b5563">{{ __('Anysio Technologies turns real-world problems into simple, working software. Whatever you need solved, we build the solution, for anyone who needs it.') }}</p>
<div class="up d4" style="display:flex;flex-wrap:wrap;gap:12px;margin-top:6px">
<a class="btn" href="#products" style="display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;background:#4f46e5;color:#fff;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">{{ __('Explore solutions') }} <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
<a class="ghost" href="{{ route('demo.create') }}" style="display:inline-flex;align-items:center;justify-content:center;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;border:1px solid #c7d2fe;background:#fff;color:#3730a3;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none;gap:10px"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M3 10h18M8 3v4M16 3v4"></path></svg> {{ __('Book a demo') }}</a>
</div>
</div>

<div class="up d3" aria-hidden="true" style="position:relative;justify-self:center;width:min(440px,100%);aspect-ratio:1/1">
<div class="ring" style="inset:0"></div>
<div class="ring" style="inset:16%;border-style:dashed"></div>
<div class="ring" style="inset:32%;border-color:#a5f3fc"></div>
<div class="spin" style="position:absolute;inset:0">
@foreach ($products as $product)
@php($angle = $products->count() ? round(360 / $products->count() * $loop->index, 2) : 0)
<div style="position:absolute;inset:0;transform:rotate({{ $angle }}deg)">
<div style="position:absolute;left:50%;top:0;width:132px;height:60px;margin:-30px 0 0 -66px;transform:rotate(-{{ $angle }}deg)">
<div class="counter" style="width:100%;height:100%;box-sizing:border-box;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;border-radius:12px;background:#fff;border:{{ $product->isLive() ? '1px solid #c7d2fe' : '1.5px dashed #fbbf24' }};box-shadow:0 8px 20px -10px rgba(79,70,229,.45)">
<span style="font-weight:700;font-size:15px;color:#1e293b">{{ \Illuminate\Support\Str::after($product->name, 'Anysio ') }}</span>
@if ($product->isLive())
<span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#15803d"><span style="width:6px;height:6px;border-radius:50%;background:#22c55e"></span>{{ __('Live') }}</span>
@else
<span style="font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#92400e">{{ __('Coming soon') }}</span>
@endif
</div>
</div>
</div>
@endforeach
</div>
<div class="spinr" style="position:absolute;inset:16%">
<div class="counterr" style="position:absolute;top:50%;left:0;margin:-24px 0 0 -54px;width:108px;height:48px;display:flex;align-items:center;justify-content:center;border-radius:12px;background:#f8fafc;border:1.5px dashed #67e8f9;font-weight:600;font-size:14px;color:#0e7490">{{ __('Your idea') }}</div>
<div class="counterr" style="position:absolute;top:50%;right:0;margin:-24px -54px 0 0;width:108px;height:48px;display:flex;align-items:center;justify-content:center;border-radius:12px;background:#f8fafc;border:1.5px dashed #67e8f9;font-weight:600;font-size:14px;color:#0e7490">{{ __('Next') }}</div>
</div>
<div class="core" style="position:absolute;inset:38%;border-radius:50%;background:#4f46e5;color:#fff;display:flex;align-items:center;justify-content:center">
<span style="font-size:clamp(26px,3vw,36px);font-weight:800;letter-spacing:-.02em">IO</span>
</div>
</div>
</div>

<div style="position:relative;background:#4f46e5;overflow:hidden;padding:16px 0">
<div class="marq">
@php($stripItems = $products->map(fn ($p) => $p->name.' · '.($p->isLive() ? __('Live now') : __('Coming soon')))->push(__('Custom software'), __('One account')))
@foreach ([false, true] as $copy)
<p @if ($copy) aria-hidden="true" @endif style="margin:0;display:flex;gap:44px;padding-right:44px;font-size:14px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#fff;white-space:nowrap">@foreach ($stripItems as $item)<span>{{ $item }}</span><span style="color:#a5f3fc">✦</span>@endforeach</p>
@endforeach
</div>
</div>
</section>

<section id="name" style="background:#f3f4f6;color:#0f172a">
<div style="max-width:1200px;margin:0 auto;box-sizing:border-box;padding:100px clamp(16px,4vw,32px)">
<div class="rv" style="display:flex;flex-direction:column;gap:14px;max-width:720px">
<p style="margin:0;font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#4338ca">{{ __('Our name') }}</p>
<h2 style="margin:0;font-size:clamp(34px,4vw,48px);line-height:1.1;font-weight:800;letter-spacing:-.03em">Anysio = <span style="color:#4f46e5">Any</span> <span style="color:#4f46e5">S</span>olution <span style="color:#4f46e5">IO</span></h2>
<p style="margin:0;font-size:18px;line-height:30px;color:#4b5563">{{ __('Our name is our promise. Three parts, one idea: whatever the problem, there is a solution, and technology is how we deliver it.') }}</p>
</div>
<div style="margin-top:52px;display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:22px">
<article class="card rv" style="display:flex;flex-direction:column;gap:14px;padding:34px;border-radius:16px;background:#fff;border:1px solid #e5e7eb;box-shadow:0 4px 6px -1px rgba(0,0,0,.07)">
<span class="letter" style="display:block;font-size:80px;line-height:1;font-weight:900;letter-spacing:-.05em;color:#4f46e5">Any</span>
<h3 style="margin:0;font-size:22px;font-weight:700;color:#1e293b">{{ __('For anyone, any need') }}</h3>
<p style="margin:0;font-size:16px;line-height:27px;color:#4b5563">{{ __('A landlord, a brand, a growing company or one person with an idea. No problem is too small or too specific.') }}</p>
</article>
<article class="card rv" style="display:flex;flex-direction:column;gap:14px;padding:34px;border-radius:16px;background:#fff;border:1px solid #e5e7eb;box-shadow:0 4px 6px -1px rgba(0,0,0,.07)">
<span class="letter" style="display:block;font-size:80px;line-height:1;font-weight:900;letter-spacing:-.05em;color:#0e7490">S</span>
<h3 style="margin:0;font-size:22px;font-weight:700;color:#1e293b">{{ __('Solution, not just software') }}</h3>
<p style="margin:0;font-size:16px;line-height:27px;color:#4b5563">{{ __('We don\'t stop at features. We measure ourselves by whether the problem is actually solved.') }}</p>
</article>
<article class="card rv" style="display:flex;flex-direction:column;gap:14px;padding:34px;border-radius:16px;background:#4f46e5;border:1px solid #4f46e5;color:#fff;box-shadow:0 4px 6px -1px rgba(0,0,0,.07)">
<span class="letter" style="display:block;font-size:80px;line-height:1;font-weight:900;letter-spacing:-.04em;color:#a5f3fc">IO</span>
<h3 style="margin:0;font-size:22px;font-weight:700">{{ __('Input → Output') }}</h3>
<p style="margin:0;font-size:16px;line-height:27px;color:#e0e7ff">{{ __('The language of technology. You bring the problem as input; we return a working solution as output.') }}</p>
</article>
</div>
</div>
</section>

<section id="vision" style="position:relative;overflow:hidden;background:#fff;border-top:1px solid #e5e7eb;border-bottom:1px solid #e5e7eb">
<div class="blob b2" style="width:420px;height:420px;left:-160px;bottom:-180px;background:#c7d2fe;opacity:.6"></div>
<div class="blob b1" style="width:360px;height:360px;right:-120px;top:-140px;background:#a5f3fc;opacity:.5"></div>
<div style="position:relative;max-width:1200px;margin:0 auto;box-sizing:border-box;padding:100px clamp(16px,4vw,32px);display:flex;flex-direction:column;gap:24px">
<div class="rv" style="position:relative;overflow:hidden;padding:clamp(32px,5vw,56px);border-radius:20px;background:#4f46e5;color:#fff">
<div class="grid gridw"></div>
<p style="position:relative;margin:0 0 18px;font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#c7d2fe">{{ __('Our vision') }}</p>
<p style="position:relative;margin:0;max-width:24ch;font-size:clamp(32px,4.2vw,52px);line-height:1.12;font-weight:800;letter-spacing:-.03em">{!! __('A world where :anyone can turn a problem into a working solution.', ['anyone' => '<span class="shinew">'.e(__('anyone')).'</span>']) !!}</p>
</div>
<div class="rv" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:28px;padding:clamp(32px,5vw,56px);border-radius:20px;background:#f8fafc;border:1px solid #e5e7eb;color:#0f172a">
<div style="display:flex;flex-direction:column;gap:16px">
<p style="margin:0;font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#4338ca">{{ __('Our mission') }}</p>
<p style="margin:0;font-size:26px;line-height:36px;font-weight:700;letter-spacing:-.015em">{{ __('To use technology to build simple, dependable solutions for every person and business that needs one.') }}</p>
</div>
<ol style="margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:14px">
<li style="display:flex;gap:16px;align-items:flex-start"><span style="flex:none;display:inline-flex;width:36px;height:36px;align-items:center;justify-content:center;border-radius:10px;background:#eef2ff;color:#4338ca;font-size:14px;font-weight:800">01</span><span style="font-size:16px;line-height:26px;color:#374151"><b style="color:#0f172a">{{ __('Listen first.') }}</b> {{ __('Understand the real problem before writing a line of code.') }}</span></li>
<li style="display:flex;gap:16px;align-items:flex-start"><span style="flex:none;display:inline-flex;width:36px;height:36px;align-items:center;justify-content:center;border-radius:10px;background:#eef2ff;color:#4338ca;font-size:14px;font-weight:800">02</span><span style="font-size:16px;line-height:26px;color:#374151"><b style="color:#0f172a">{{ __('Build for everyone.') }}</b> {{ __('Make tools affordable and easy, whatever your size or skill.') }}</span></li>
<li style="display:flex;gap:16px;align-items:flex-start"><span style="flex:none;display:inline-flex;width:36px;height:36px;align-items:center;justify-content:center;border-radius:10px;background:#eef2ff;color:#4338ca;font-size:14px;font-weight:800">03</span><span style="font-size:16px;line-height:26px;color:#374151"><b style="color:#0f172a">{{ __('Keep it connected.') }}</b> {{ __('Every Anysio solution works under one account.') }}</span></li>
<li style="display:flex;gap:16px;align-items:flex-start"><span style="flex:none;display:inline-flex;width:36px;height:36px;align-items:center;justify-content:center;border-radius:10px;background:#eef2ff;color:#4338ca;font-size:14px;font-weight:800">04</span><span style="font-size:16px;line-height:26px;color:#374151"><b style="color:#0f172a">{{ __('Grow together.') }}</b> {{ __('Improve with our customers, one release at a time.') }}</span></li>
</ol>
</div>
</div>
</section>

<section id="approach" style="background:#f3f4f6">
<div style="max-width:1200px;margin:0 auto;box-sizing:border-box;padding:100px clamp(16px,4vw,32px)">
<div class="rv" style="display:flex;flex-direction:column;gap:14px;max-width:700px">
<p style="margin:0;font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#4338ca">{{ __('How we work') }}</p>
<h2 style="margin:0;font-size:clamp(34px,4vw,48px);line-height:1.1;font-weight:800;letter-spacing:-.03em;color:#0f172a">{{ __('From your input to a solution you can use') }}</h2>
</div>
<div class="rv" style="margin-top:52px;display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:20px">
<div class="card" style="display:flex;flex-direction:column;gap:12px;padding:28px;border-radius:16px;background:#fff;border:1px solid #e5e7eb"><span style="font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#0e7490">{{ __('Input') }}</span><h3 style="margin:0;font-size:21px;font-weight:700;color:#1e293b">{{ __('Tell us the problem') }}</h3><p style="margin:0;font-size:15px;line-height:25px;color:#4b5563">{{ __('What slows you down, costs you money or keeps you up at night.') }}</p></div>
<div class="card" style="display:flex;flex-direction:column;gap:12px;padding:28px;border-radius:16px;background:#fff;border:1px solid #e5e7eb"><span style="font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#4338ca">{{ __('Design') }}</span><h3 style="margin:0;font-size:21px;font-weight:700;color:#1e293b">{{ __('Shape the solution') }}</h3><p style="margin:0;font-size:15px;line-height:25px;color:#4b5563">{{ __('We map the flow with you and keep only what matters.') }}</p></div>
<div class="card" style="display:flex;flex-direction:column;gap:12px;padding:28px;border-radius:16px;background:#fff;border:1px solid #e5e7eb"><span style="font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#4338ca">{{ __('Build') }}</span><h3 style="margin:0;font-size:21px;font-weight:700;color:#1e293b">{{ __('Make it real') }}</h3><p style="margin:0;font-size:15px;line-height:25px;color:#4b5563">{{ __('Secure, tested software that fits the way you already work.') }}</p></div>
<div class="card" style="display:flex;flex-direction:column;gap:12px;padding:28px;border-radius:16px;background:#4f46e5;border:1px solid #4f46e5;color:#fff"><span style="font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#a5f3fc">{{ __('Output') }}</span><h3 style="margin:0;font-size:21px;font-weight:700">{{ __('Problem solved') }}</h3><p style="margin:0;font-size:15px;line-height:25px;color:#e0e7ff">{{ __('A working solution, and a team that keeps improving it.') }}</p></div>
</div>
<div class="flow" aria-hidden="true" style="margin-top:32px"><i></i><i></i><i></i></div>
</div>
</section>

<section id="products" style="background:#fff;border-top:1px solid #e5e7eb">
<div style="max-width:1200px;margin:0 auto;box-sizing:border-box;padding:100px clamp(16px,4vw,32px)">
<div class="rv" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:24px">
<div style="display:flex;flex-direction:column;gap:14px;max-width:640px">
<p style="margin:0;font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#4338ca">{{ __('Our solutions') }}</p>
<h2 style="margin:0;font-size:clamp(34px,4vw,48px);line-height:1.1;font-weight:800;letter-spacing:-.03em;color:#0f172a">{{ __('Solutions we\'ve already built') }}</h2>
</div>
<p style="margin:0;max-width:40ch;font-size:16px;line-height:27px;color:#4b5563">{{ __('All of them share one Anysio account. Sign up once, add more any time.') }}</p>
</div>
<div style="margin-top:48px;display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:22px">
@foreach ($products as $product)
<article class="card rv" style="display:flex;flex-direction:column;gap:14px;padding:32px;border-radius:16px;background:#fff;border:1px solid #e5e7eb;box-shadow:0 4px 6px -1px rgba(0,0,0,.07)">
<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px">
<span class="float" style="display:inline-flex;width:56px;height:56px;align-items:center;justify-content:center;border-radius:14px;background:#4f46e5;color:#fff;animation-delay:{{ $loop->index * 1.5 }}s">
@if ($product->key === 'pms')
<svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-7 9 7"></path><path d="M5 10v10h14V10"></path><path d="M10 20v-6h4v6"></path></svg>
@elseif ($product->key === 'social')
<svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"></path><path d="M8.5 12h.01M12 12h.01M15.5 12h.01"></path></svg>
@else
<svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect></svg>
@endif
</span>
@unless ($product->isLive())
<x-ui.badge status="coming_soon" />
@endunless
</div>
<h3 style="margin:6px 0 0;font-size:24px;font-weight:700;color:#1e293b">{{ $product->name }}</h3>
@if ($product->tagline)
<p style="margin:0;font-size:16px;font-weight:500;color:#4338ca">{{ $product->tagline }}</p>
@endif
<p style="flex:1;margin:0;font-size:16px;line-height:27px;color:#4b5563">{{ $product->description }}</p>
<div style="display:flex;flex-wrap:wrap;gap:10px">
@if ($product->isLive())
<a class="btn" href="{{ route('register.product', $product->key) }}" style="display:inline-flex;align-items:center;justify-content:center;min-height:44px;box-sizing:border-box;padding:0 20px;border-radius:6px;background:#4f46e5;color:#fff;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">{{ __('Get started') }}</a>
@endif
<a class="ghost" href="{{ route('products.show', $product) }}" style="display:inline-flex;align-items:center;justify-content:center;min-height:44px;box-sizing:border-box;padding:0 20px;border-radius:6px;border:1px solid #c7d2fe;background:#fff;color:#3730a3;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">{{ __('Learn more') }}</a>
</div>
</article>
@endforeach
<article class="card rv" style="position:relative;overflow:hidden;display:flex;flex-direction:column;gap:14px;padding:32px;border-radius:16px;background:#1e1b4b;border:1px solid #1e1b4b;color:#fff;box-shadow:0 10px 30px -12px rgba(30,27,75,.6)">
<div class="blob b2" style="width:220px;height:220px;right:-80px;top:-90px;background:#22d3ee;opacity:.35"></div>
<span class="float" style="position:relative;display:inline-flex;width:56px;height:56px;align-items:center;justify-content:center;border-radius:14px;border:1.5px dashed #67e8f9;background:rgba(34,211,238,.12);color:#67e8f9;animation-delay:3s"><svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"></path></svg></span>
<h3 style="position:relative;margin:6px 0 0;font-size:24px;font-weight:700;color:#fff">{{ __('Your solution') }}</h3>
<p style="position:relative;margin:0;font-size:16px;font-weight:600;color:#67e8f9">{{ __('Custom-built for your need') }}</p>
<p style="position:relative;flex:1;margin:0;font-size:16px;line-height:27px;color:#c7d2fe">{{ __('Have a problem no product solves yet? Bring it to us. That is exactly what Anysio is for.') }}</p>
<div style="position:relative"><a class="wbtn" href="#contact" style="display:inline-flex;align-items:center;justify-content:center;min-height:44px;box-sizing:border-box;padding:0 20px;border-radius:6px;background:#fff;color:#3730a3;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">{{ __('Start a conversation') }}</a></div>
</article>
</div>
</div>
</section>

@include('partials.together')

@include('partials.customise')

<section id="contact" style="background:#f3f4f6">
<div style="max-width:1200px;margin:0 auto;box-sizing:border-box;padding:100px clamp(16px,4vw,32px)">
<div class="rv" style="position:relative;overflow:hidden;display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:48px;align-items:center;padding:clamp(32px,5vw,64px);border-radius:24px;background:#1e1b4b;color:#fff;box-shadow:0 30px 60px -24px rgba(30,27,75,.65)">
<div class="grid gridw"></div>
<div class="blob b3" style="width:380px;height:380px;right:-90px;top:-130px;background:#22d3ee;opacity:.35"></div>
<div class="blob b1" style="width:420px;height:420px;left:-140px;bottom:-200px;background:#6366f1;opacity:.55"></div>
<div style="position:relative;display:flex;flex-direction:column;gap:20px">
<h2 style="margin:0;font-size:clamp(38px,4.6vw,56px);line-height:1.05;font-weight:800;letter-spacing:-.035em">{{ __('Got a problem?') }}<br><span class="shinec">{{ __('Let\'s solve it.') }}</span></h2>
<p style="margin:0;max-width:44ch;font-size:18px;line-height:30px;color:#c7d2fe">{{ __('Tell us what you need. Whether it\'s one of our products or something new, we\'ll find the solution together.') }}</p>
<div style="display:flex;flex-wrap:wrap;gap:12px">
@guest
<a class="wbtn" href="{{ route('demo.create') }}" style="display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;background:#fff;color:#3730a3;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;text-decoration:none"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M3 10h18M8 3v4M16 3v4"></path></svg> {{ __('Book a demo') }}</a>
<a class="wbtn" href="{{ route('register') }}" style="display:inline-flex;align-items:center;justify-content:center;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;background:#22d3ee;color:#0f172a;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">{{ __('Create an account') }}</a>
<a class="wbtn" href="{{ route('login') }}" style="display:inline-flex;align-items:center;justify-content:center;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;border:1px solid rgba(255,255,255,.6);color:#fff;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">{{ __('Sign in') }}</a>
@else
<a class="wbtn" href="{{ route('dashboard') }}" style="display:inline-flex;align-items:center;justify-content:center;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;background:#22d3ee;color:#0f172a;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">{{ __('My products') }}</a>
@endguest
</div>
</div>
<dl style="position:relative;margin:0;display:flex;flex-direction:column;gap:14px">
<div><dt class="sr">{{ __('Email') }}</dt><dd style="margin:0"><a class="ghostd" href="mailto:kaifengchoong@gmail.com" style="display:block;padding:18px 22px;border-radius:14px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.25);color:#fff;text-decoration:none"><span style="display:block;font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#c7d2fe">{{ __('Email') }}</span><span style="display:block;margin-top:6px;font-size:18px;font-weight:600;overflow-wrap:anywhere">kaifengchoong@gmail.com</span></a></dd></div>
<div><dt class="sr">{{ __('Phone / WhatsApp') }}</dt><dd style="margin:0"><a class="ghostd" href="https://wa.me/601110880912" target="_blank" rel="noopener" style="display:block;padding:18px 22px;border-radius:14px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.25);color:#fff;text-decoration:none"><span style="display:block;font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#c7d2fe">{{ __('Phone / WhatsApp') }}</span><span style="display:block;margin-top:6px;font-size:18px;font-weight:600">+60 11-1088 0912</span></a></dd></div>
</dl>
</div>
</div>
</section>
@endsection
