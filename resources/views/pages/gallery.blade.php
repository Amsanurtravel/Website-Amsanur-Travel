<x-layouts.site
    title="Galeri Dokumentasi Jemaah"
    :description="'Foto dokumentasi perjalanan umroh dan haji jemaah '.config('site.brand').': manasik, ibadah di Makkah dan Madinah, dan ziarah.'"
    :canonical="$canonical"
    :schema="$schema"
>
    <div class="bg-cream">
        <div class="mx-auto max-w-6xl px-4 py-8 md:py-12">
            <x-breadcrumbs :trail="[['Beranda', route('home')]]" />
            <h1 class="mt-3 font-serif text-4xl font-bold text-brand-dark">Galeri dokumentasi jemaah</h1>
            <p class="mt-3 max-w-2xl leading-relaxed text-slate-700">Rombongan jemaah {{ config('site.brand') }} dari manasik di Jakarta sampai ibadah dan ziarah di Tanah Suci. Ketuk foto untuk melihat ukuran besarnya.</p>
        </div>
    </div>

    <div class="mx-auto max-w-6xl px-4 py-10">
        <x-jemaah-gallery :photos="$photos->getCollection()" class="md:grid-cols-3 lg:grid-cols-4" />
        <x-pager :paginator="$photos" />

        <div class="mt-12 rounded-2xl bg-cream p-6 text-center">
            <p class="font-serif text-xl font-bold text-brand-dark">Ingin berangkat bersama rombongan berikutnya?</p>
            <x-whatsapp-link class="mt-4 inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-wa px-6 font-semibold text-white hover:bg-wa-dark">
                <x-site-icon name="whatsapp" /> Tanya jadwal lewat WhatsApp
            </x-whatsapp-link>
        </div>
    </div>
</x-layouts.site>
