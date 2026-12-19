{{--
    "Our services" in the public site header. Opens on hover with a mouse, and on click or tap.
    Products go to their details page; built-to-order services open a WhatsApp chat.
--}}
<div class="svc" x-data="{ open: false }"
    x-on:pointerenter="if ($event.pointerType === 'mouse') open = true"
    x-on:pointerleave="if ($event.pointerType === 'mouse') open = false"
    x-on:keydown.escape="open = false; $refs.button.focus()"
    x-on:click.outside="open = false"
    x-on:focusout="if (! $el.contains($event.relatedTarget)) open = false">
<button type="button" class="nav svc-btn" x-ref="button" x-on:click="open = $event.pointerType === 'mouse' ? true : ! open" x-bind:aria-expanded="open.toString()" aria-expanded="false" aria-controls="services-menu">
{{ __('Our services') }}
<svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" x-bind:style="open && 'transform:rotate(180deg)'" style="transition:transform .2s"><path d="M6 9l6 6 6-6"></path></svg>
</button>
<div id="services-menu" class="svc-panel" x-show="open" x-cloak x-transition.opacity.duration.150ms>
<div class="svc-box">
<p class="svc-label">{{ __('Our products') }}</p>
<ul class="svc-list">
@foreach ($products as $product)
<li><a class="svc-item" href="{{ route('products.show', $product) }}">
<span class="svc-icon">{{ \Illuminate\Support\Str::of($product->name)->after('Anysio ')->substr(0, 1)->upper() }}</span>
<span class="svc-text"><span class="svc-name">{{ $product->name }}@unless ($product->isLive())<span class="svc-soon">{{ __('Coming soon') }}</span>@endunless</span>@if ($product->tagline)<span class="svc-desc">{{ $product->tagline }}</span>@endif</span>
</a></li>
@endforeach
</ul>

<div class="svc-sep"></div>
<p class="svc-label">{{ __('Built for you') }}</p>
<ul class="svc-list">
@foreach ($services as $service)
@if ($service['href'])
<li><a class="svc-item" href="{{ $service['href'] }}" target="_blank" rel="noopener">
<span class="svc-icon svc-icon-alt" aria-hidden="true">
@if ($service['key'] === 'website')
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"></path></svg>
@else
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"></path></svg>
@endif
</span>
<span class="svc-text"><span class="svc-name">{{ $service['name'] }}</span><span class="svc-desc">{{ $service['text'] }}</span><span class="svc-wa">{{ __('Chat with us on WhatsApp') }}<span class="sr"> ({{ __('opens in a new tab') }})</span></span></span>
</a></li>
@endif
@endforeach
</ul>
<p class="svc-note"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 8h.01M11 12h1v5h1"></path></svg><span>{{ __('Customised systems and websites are an Anysio subscription service. We build, host and look after them for you, for a monthly fee, and they stay on the Anysio platform.') }}</span></p>

<a class="svc-all" href="{{ request()->routeIs('welcome') ? '' : route('welcome') }}#products">{{ __('See all solutions') }} <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></a>
</div>
</div>
</div>
