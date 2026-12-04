<?php

namespace App\Http\Controllers;

use App\Models\GalleryPhoto;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;

class GalleryController extends Controller
{
    private const PER_PAGE = 24;

    public function __invoke(): View
    {
        $photos = GalleryPhoto::published()
            ->simplePaginate(self::PER_PAGE)
            ->withPath(route('gallery'));

        abort_if($photos->isEmpty(), 404);

        return view('pages.gallery', [
            'photos' => $photos,
            'canonical' => $photos->currentPage() > 1 ? $photos->url($photos->currentPage()) : route('gallery'),
            'schema' => [StructuredData::breadcrumbs([['Beranda', route('home')], ['Galeri', route('gallery')]])],
        ]);
    }
}
