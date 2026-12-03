{{-- The head office on Google Maps. Loads only when scrolled near, so it never slows the first screen. --}}
@php($office = config('site.office'))

@if ($office['maps_embed_url'])
    <figure {{ $attributes->class('overflow-hidden rounded-2xl border border-slate-200 bg-white text-slate-700') }}>
        <iframe
            src="{{ $office['maps_embed_url'] }}"
            title="Peta lokasi {{ $office['name'] }} {{ config('site.legal_name') }}"
            class="block aspect-[4/3] w-full bg-slate-100 sm:aspect-video"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
        ></iframe>
        <figcaption class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3 text-sm">
            <span class="flex gap-2"><x-site-icon name="map-pin" class="mt-0.5 size-4 shrink-0 text-brand" /> <span><strong class="text-brand-dark">{{ $office['name'] }}</strong>@if ($office['address']), {{ $office['address'] }}@endif</span></span>
            @if ($office['maps_url'])
                <a href="{{ $office['maps_url'] }}" class="inline-flex min-h-11 items-center gap-1 font-semibold text-brand underline underline-offset-2" rel="noopener" target="_blank">Petunjuk arah <x-site-icon name="external" class="size-4" /><span class="sr-only">(membuka Google Maps)</span></a>
            @endif
        </figcaption>
    </figure>
@endif
