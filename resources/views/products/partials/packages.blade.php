{{--
    Packages for this product at the normal price, in the currency of the country the visitor's IP
    address is in (App\Services\ProductPricing, App\Services\Geo\IpCountry). There is no country
    picker on purpose: the price shown is the price the account is billed at.
--}}
<section id="pricing" style="background:#fff;border-top:1px solid #e5e7eb">
<div style="max-width:1200px;margin:0 auto;box-sizing:border-box;padding:96px clamp(16px,4vw,32px)">
<div class="rv" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:24px">
<div style="display:flex;flex-direction:column;gap:14px;max-width:640px">
<p style="margin:0;font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#4338ca">Packages</p>
<h2 style="margin:0;font-size:clamp(32px,4vw,46px);line-height:1.1;font-weight:800;letter-spacing:-.03em;color:#0f172a">Simple monthly pricing</h2>
<p style="margin:0;font-size:17px;line-height:28px;color:#4b5563">@if ($pricing['fallback'])Our standard price. We couldn't match your location to a country with its own price.@else Prices in your local currency for <strong style="color:#1e293b">{{ $pricing['country_name'] }}</strong>, based on where you are visiting from.@endif</p>
</div>
</div>

<div style="margin-top:40px;display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,420px));gap:20px">
@foreach ($pricing['packages'] as $package)
<article class="card rv" style="display:flex;flex-direction:column;gap:16px;padding:32px;border-radius:20px;background:#fff;border:1.5px solid #c7d2fe;box-shadow:0 18px 36px -22px rgba(79,70,229,.45)">
<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px">
<h3 style="margin:0;font-size:22px;font-weight:700;color:#1e293b">{{ $package['name'] }}</h3>
@if ($package['trial'])
<span style="padding:6px 12px;border-radius:999px;background:#dcfce7;color:#166534;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase">{{ $package['trial'] }}</span>
@endif
</div>
@if ($package['text'])
<p style="margin:0;font-size:15px;line-height:24px;color:#4b5563">{{ $package['text'] }}</p>
@endif
<p style="margin:0;display:flex;align-items:baseline;flex-wrap:wrap;gap:6px"><span data-price style="font-size:40px;font-weight:800;letter-spacing:-.03em;color:#0f172a">{{ $package['price'] }}</span><span style="font-size:15px;color:#6b7280">/ {{ $package['interval'] }}</span></p>
@if ($package['trial'])
<p style="margin:-8px 0 0;font-size:14px;color:#6b7280">{{ $package['trial'] }}, then {{ $package['price'] }} a {{ $package['interval'] }}.</p>
@endif
<ul style="margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:10px">
@foreach ($package['features'] as $feature)
<li style="display:flex;gap:10px;align-items:flex-start;font-size:15px;line-height:23px;color:#374151"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:3px"><path d="M5 12l5 5 9-10"></path></svg><span>{{ $feature }}</span></li>
@endforeach
</ul>
@if ($product->isLive())
@php($packageLink = $package['code'] ? ['product' => $product->key, 'plan' => $package['code']] : ['product' => $product->key])
@guest
<a class="btn" data-package="{{ $package['code'] }}" href="{{ route('register.product', $packageLink) }}" style="margin-top:auto;display:inline-flex;align-items:center;justify-content:center;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;background:#4f46e5;color:#fff;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">{{ $page['get_started_label'] ?? 'Get started' }}</a>
@else
@if ($package['code'] && $product->url)
<a class="btn" data-package="{{ $package['code'] }}" href="{{ route('products.add', $packageLink) }}" style="margin-top:auto;display:inline-flex;align-items:center;justify-content:center;min-height:48px;box-sizing:border-box;padding:0 24px;border-radius:8px;background:#4f46e5;color:#fff;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;text-decoration:none">Add to my account</a>
@endif
@endguest
@endif
</article>
@endforeach
</div>
@if (filled(config('hub.geoip.attribution')) && is_file((string) config('hub.geoip.database')))
<p style="margin:24px 0 0;font-size:12px;color:#9ca3af">Location from your IP address by <a href="{{ config('hub.geoip.attribution_url') }}" rel="noopener" style="color:inherit">{{ config('hub.geoip.attribution') }}</a>.</p>
@endif
</div>
</section>
