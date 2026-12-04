{{-- Pilgrim photos uploaded in the admin panel ("Galeri"); below the fold, so lazy-loaded. Each opens the large version. --}}
@props(['photos', 'sizes' => '(min-width: 1152px) 280px, (min-width: 768px) 25vw, 50vw'])

@if ($photos->isNotEmpty())
    <ul {{ $attributes->class('grid grid-cols-2 gap-3 md:gap-4') }}>
        @foreach ($photos as $photo)
            <li>
                <figure>
                    <a href="{{ $photo->url(1600) }}" class="block rounded-xl">
                        <img
                            src="{{ $photo->url(480) }}"
                            srcset="{{ $photo->srcset() }}"
                            sizes="{{ $sizes }}"
                            width="{{ $photo->width ?: 960 }}"
                            height="{{ $photo->height ?: 640 }}"
                            alt="{{ $photo->altText() }}"
                            loading="lazy"
                            decoding="async"
                            class="aspect-[3/2] w-full rounded-xl bg-slate-100 object-cover"
                        >
                        <span class="sr-only">(buka foto ukuran besar)</span>
                    </a>
                    @if ($photo->caption)
                        <figcaption class="mt-1.5 text-sm leading-snug text-slate-600">{{ $photo->caption }}</figcaption>
                    @endif
                </figure>
            </li>
        @endforeach
    </ul>
@endif
