{{-- "What is it?" in plain words: what the product is, and what it is not. --}}
<section id="what" style="background:#fff;border-bottom:1px solid #e5e7eb">
<div style="max-width:1200px;margin:0 auto;box-sizing:border-box;padding:80px clamp(16px,4vw,32px);display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:40px;align-items:start">
<div class="rv" style="display:flex;flex-direction:column;gap:14px">
<p style="margin:0;font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#4338ca">In short</p>
<h2 style="margin:0;font-size:clamp(30px,3.6vw,42px);line-height:1.1;font-weight:800;letter-spacing:-.03em;color:#0f172a">{{ $explainer['title'] }}</h2>
<p style="margin:0;max-width:52ch;font-size:17px;line-height:28px;color:#4b5563">{{ $explainer['text'] }}</p>
</div>
<div class="rv" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px">
<div style="padding:24px;border-radius:16px;background:#eef2ff;border:1px solid #c7d2fe">
<p style="margin:0 0 12px;font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#3730a3">What you get</p>
<ul style="margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:10px">
@foreach ($explainer['is'] ?? [] as $point)
<li style="display:flex;gap:10px;align-items:flex-start;font-size:15px;line-height:23px;color:#1e293b"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:3px"><path d="M5 12l5 5 9-10"></path></svg><span>{{ $point }}</span></li>
@endforeach
</ul>
</div>
@if (! empty($explainer['is_not']))
<div style="padding:24px;border-radius:16px;background:#f8fafc;border:1px solid #e5e7eb">
<p style="margin:0 0 12px;font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#6b7280">What it is not</p>
<ul style="margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:10px">
@foreach ($explainer['is_not'] as $point)
<li style="display:flex;gap:10px;align-items:flex-start;font-size:15px;line-height:23px;color:#4b5563"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:3px"><path d="M6 6l12 12M18 6L6 18"></path></svg><span>{{ $point }}</span></li>
@endforeach
</ul>
</div>
@endif
</div>
</div>
</section>
