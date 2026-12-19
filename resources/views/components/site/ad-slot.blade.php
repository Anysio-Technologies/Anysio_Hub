@props(['name'])
{{--
    A fixed ad spot on the public site, e.g. <x-site.ad-slot name="site_footer" />.
    Shows nothing unless AdSense is on and config services.adsense.slots.{name} has an ad unit ID.
    The space is reserved up front so the page does not jump when the ad loads.
--}}
@php($adSlot = \App\Support\AdSense::slot($name))
@if ($adSlot)
<aside aria-label="{{ __('Advertisement') }}" style="background:#f3f4f6;border-top:1px solid #e5e7eb">
<div style="max-width:1200px;margin:0 auto;padding:16px clamp(16px,4vw,32px);box-sizing:border-box">
<p style="margin:0 0 6px;font-size:11px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#9ca3af;text-align:center">{{ __('Advertisement') }}</p>
<div style="min-height:100px;max-height:280px;overflow:hidden">
<ins class="adsbygoogle" style="display:block;min-height:100px" data-ad-client="{{ \App\Support\AdSense::client() }}" data-ad-slot="{{ $adSlot }}" data-ad-format="horizontal" data-full-width-responsive="true"></ins>
</div>
</div>
<script>(window.adsbygoogle = window.adsbygoogle || []).push({});</script>
</aside>
@endif
