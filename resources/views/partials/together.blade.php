{{--
    "Better together": how Anysio's own technology is reused across products,
    e.g. Smart Scan (AI document reading) inside Anysio PMS. Shown on the home page.
--}}
@php
    $scans = [
        ['from' => __('Photo of a meter'), 'to' => __('Reading filled in')],
        ['from' => __('Tenant\'s payment receipt'), 'to' => __('Payment filled in')],
        ['from' => __('SSM certificate'), 'to' => __('Company details filled in')],
    ];
@endphp
<section id="together" style="position:relative;overflow:hidden;background:#f8fafc;border-top:1px solid #e5e7eb">
<div class="blob b3" style="width:420px;height:420px;right:-160px;bottom:-200px;background:#c7d2fe;opacity:.55"></div>
<div style="position:relative;max-width:1200px;margin:0 auto;box-sizing:border-box;padding:100px clamp(16px,4vw,32px)">
<div class="rv" style="display:flex;flex-direction:column;gap:14px;max-width:760px">
<p style="margin:0;font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#4338ca">{{ __('Better together') }}</p>
<h2 style="margin:0;font-size:clamp(34px,4vw,48px);line-height:1.1;font-weight:800;letter-spacing:-.03em;color:#0f172a">{{ __('Our technology powers each other') }}</h2>
<p style="margin:0;font-size:18px;line-height:30px;color:#4b5563">{{ __('We don\'t build each product on its own. When we create a piece of technology for one solution, we plug it into the others, so every Anysio product gets smarter as the family grows.') }}</p>
</div>

<div class="rv" style="margin-top:48px;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:22px">
<article class="card" style="grid-column:1/-1;display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:32px;align-items:center;padding:clamp(24px,4vw,40px);border-radius:20px;background:#fff;border:1px solid #e5e7eb;box-shadow:0 4px 6px -1px rgba(0,0,0,.07)">
<div style="display:flex;flex-direction:column;gap:14px">
<span style="align-self:flex-start;padding:4px 12px;border-radius:999px;background:#ecfeff;color:#0e7490;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase">{{ __('Example') }}</span>
<h3 style="margin:0;font-size:26px;line-height:1.2;font-weight:800;letter-spacing:-.02em;color:#1e293b">{{ __('Smart Scan inside Anysio PMS') }}</h3>
<p style="margin:0;font-size:16px;line-height:27px;color:#4b5563">{{ __('Smart Scan is our own AI document reader (OCR). We built it once and connected it to Anysio PMS, so property owners and agents snap a photo instead of typing.') }}</p>
<div aria-hidden="true" style="display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:14px;margin-top:6px">
<span style="display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:12px;border:1.5px dashed #67e8f9;background:#ecfeff;color:#0e7490;font-weight:700;font-size:14px"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 12h10"></path></svg>Smart Scan</span>
<div class="flow"><i></i><i></i><i></i></div>
<span style="display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:12px;background:#4f46e5;color:#fff;font-weight:700;font-size:14px"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-7 9 7"></path><path d="M5 10v10h14V10"></path></svg>Anysio PMS</span>
</div>
</div>
<ul style="margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:12px">
@foreach ($scans as $scan)
<li style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:16px 18px;border-radius:14px;background:#f8fafc;border:1px solid #e5e7eb;font-size:15px">
<span style="font-weight:600;color:#1e293b">{{ $scan['from'] }}</span>
<svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
<span class="sr">{{ __('becomes') }}</span>
<span style="display:inline-flex;align-items:center;gap:6px;font-weight:700;color:#15803d"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"></path></svg>{{ $scan['to'] }}</span>
</li>
@endforeach
</ul>
</article>

<article class="card" style="display:flex;flex-direction:column;gap:12px;padding:32px;border-radius:16px;background:#fff;border:1px solid #e5e7eb;box-shadow:0 4px 6px -1px rgba(0,0,0,.07)">
<span style="display:inline-flex;width:48px;height:48px;align-items:center;justify-content:center;border-radius:12px;background:#eef2ff;color:#4338ca"><svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg></span>
<h3 style="margin:0;font-size:21px;font-weight:700;color:#1e293b">{{ __('One Anysio account, every product') }}</h3>
<p style="margin:0;font-size:16px;line-height:27px;color:#4b5563">{{ __('Sign in once and move between Anysio products. Your invoices and payments for all of them are kept in one place.') }}</p>
</article>

<article class="card" style="display:flex;flex-direction:column;gap:12px;padding:32px;border-radius:16px;background:#1e1b4b;border:1px solid #1e1b4b;color:#fff;box-shadow:0 10px 30px -12px rgba(30,27,75,.6)">
<span style="display:inline-flex;width:48px;height:48px;align-items:center;justify-content:center;border-radius:12px;border:1.5px dashed #67e8f9;background:rgba(34,211,238,.12);color:#67e8f9"><svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect><path d="M17.5 14v7M14 17.5h7"></path></svg></span>
<h3 style="margin:0;font-size:21px;font-weight:700">{{ __('Ready for your system too') }}</h3>
<p style="margin:0;font-size:16px;line-height:27px;color:#c7d2fe">{{ __('Building a customised system with us? It can use the same proven pieces, like Smart Scan and the Anysio account, so you get them faster and without paying to reinvent them.') }}</p>
</article>
</div>
</div>
</section>
