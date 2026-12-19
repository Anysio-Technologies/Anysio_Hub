{{--
    "Doesn't fit? We'll customise it." Shown on the home page and every product page.
    Optional: $productName, to speak about one product.
--}}
@php
    $subject = isset($productName) ? $productName : __('our business');
    $waText = rawurlencode(__('Hi Anysio, I would like a solution customised for :subject.', ['subject' => $subject]));
@endphp
<section id="customise" style="position:relative;overflow:hidden;background:#eef2ff;border-top:1px solid #e0e7ff;border-bottom:1px solid #e0e7ff">
<div class="grid"></div>
<div class="blob b2" style="width:380px;height:380px;right:-120px;top:-120px;background:#a5f3fc;opacity:.5"></div>
<div style="position:relative;max-width:1200px;margin:0 auto;box-sizing:border-box;padding:96px clamp(16px,4vw,32px);display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:56px;align-items:center">
<div class="rv" style="display:flex;flex-direction:column;gap:18px">
<p style="margin:0;font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#4338ca">{{ __('Made to fit you') }}</p>
<h2 style="margin:0;font-size:clamp(32px,4vw,48px);line-height:1.1;font-weight:800;letter-spacing:-.03em;color:#0f172a">
@isset($productName)
{{ __(':product not quite right for you?', ['product' => $productName]) }} <span class="shine">{{ __('Don\'t worry.') }}</span>
@else
{{ __('Not a perfect fit?') }} <span class="shine">{{ __('Don\'t worry.') }}</span>
@endisset
</h2>
<p style="margin:0;max-width:52ch;font-size:18px;line-height:30px;color:#4b5563">{!! __('Every business works a little differently. If our products don\'t match the way you work, we\'ll customise them to fit yours, or build a new solution from scratch. That\'s what :any means.', ['any' => '<b style="color:#0f172a">Any Solution</b>']) !!}</p>
<div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:4px">
<a class="btn" href="https://wa.me/601110880912?text={{ $waText }}" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;background:#4f46e5;color:#fff;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">{{ __('Tell us what you need') }} <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
<a class="ghost" href="{{ route('demo.create', ['product' => 'custom']) }}" style="display:inline-flex;align-items:center;justify-content:center;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;border:1px solid #c7d2fe;background:#fff;color:#3730a3;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none;gap:10px"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M3 10h18M8 3v4M16 3v4"></path></svg> {{ __('Book a demo') }}</a>
</div>
</div>
<div class="rv" style="position:relative;display:flex;flex-direction:column;gap:14px">
<svg class="spin" aria-hidden="true" width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="#c7d2fe" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" style="position:absolute;right:-30px;top:-50px;animation-duration:40s"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"></path></svg>
@foreach ([
    ['n' => '01', 'title' => __('Tell us how you work'), 'text' => __('Your steps, your forms, your documents, and what isn\'t working today.')],
    ['n' => '02', 'title' => __('We shape the fit'), 'text' => __('We suggest changes to an Anysio product, or a new solution, and agree on it with you.')],
    ['n' => '03', 'title' => __('Built for you'), 'text' => __('We build it, set it up with you, and keep improving it as your business grows.')],
] as $step)
<div class="card" style="position:relative;display:flex;gap:16px;align-items:flex-start;padding:22px 24px;border-radius:16px;background:#fff;border:1px solid #e0e7ff;box-shadow:0 4px 6px -1px rgba(0,0,0,.05)">
<span style="flex:none;display:inline-flex;width:40px;height:40px;align-items:center;justify-content:center;border-radius:12px;background:{{ $loop->last ? '#4f46e5' : '#eef2ff' }};color:{{ $loop->last ? '#fff' : '#4338ca' }};font-size:14px;font-weight:800">{{ $step['n'] }}</span>
<span style="display:flex;flex-direction:column;gap:4px"><span style="font-size:18px;font-weight:700;color:#1e293b">{{ $step['title'] }}</span><span style="font-size:15px;line-height:24px;color:#4b5563">{{ $step['text'] }}</span></span>
</div>
@endforeach
</div>
</div>
</section>
