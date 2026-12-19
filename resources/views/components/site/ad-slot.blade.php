@props(['name'])
{{--
    A fixed ad spot on the public site, e.g. <x-site.ad-slot name="site_footer" />.
    Shows nothing unless AdSense is on and config services.adsense.slots.{name} has an ad unit ID.
    With ADSENSE_PREVIEW=true (not in production) it shows a grey placeholder instead.
    The space is reserved up front so the page does not jump when the ad loads.
--}}
@php($adSlot = \App\Support\AdSense::slot($name))
@php($preview = ! $adSlot && \App\Support\AdSense::preview())
@if ($adSlot || $preview)
<aside aria-label="{{ __('Advertisement') }}" style="background:#f3f4f6;border-top:1px solid #e5e7eb">
<div style="max-width:1200px;margin:0 auto;padding:16px clamp(16px,4vw,32px);box-sizing:border-box">
<p style="margin:0 0 6px;font-size:11px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#9ca3af;text-align:center">{{ __('Advertisement') }}</p>
<div style="min-height:100px;max-height:280px;overflow:hidden">
@if ($preview)
<div data-ad-preview="{{ $name }}" style="display:flex;align-items:center;justify-content:center;height:100px;border:1.5px dashed #cbd5e1;border-radius:8px;color:#94a3b8;font-size:13px;font-weight:600">Ad spot preview: {{ $name }}</div>
@else
<ins class="adsbygoogle" style="display:block;min-height:100px" data-ad-client="{{ \App\Support\AdSense::client() }}" data-ad-slot="{{ $adSlot }}" data-ad-format="horizontal" data-full-width-responsive="true"></ins>
@endif
</div>
</div>
@unless ($preview)
<script>(window.adsbygoogle = window.adsbygoogle || []).push({});</script>
@endunless
</aside>
@endif
