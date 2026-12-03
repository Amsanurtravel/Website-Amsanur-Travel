<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Mentor;
use App\Models\Package;
use App\Models\Representative;
use App\Support\StructuredData;
use Illuminate\Http\Response;

/**
 * /llms.txt: a plain summary of the company for AI assistants and answer
 * engines (https://llmstxt.org). Built from the same config and models as
 * the pages, so it never says more than the site does.
 */
class LlmsController extends Controller
{
    public function __invoke(): Response
    {
        $site = config('site');
        $lines = ['# '.$site['brand'], '', '> '.StructuredData::summary(), ''];

        $lines[] = '## Izin resmi';
        foreach ($site['permits'] as $permit) {
            $lines[] = "- {$permit['code']} ({$permit['name']}): Nomor {$permit['number']}, {$permit['date']}. Akreditasi {$permit['accreditation']}.";
        }
        $lines[] = '- Diawasi oleh '.$site['permit_supervisor'].'. Status dicek di SISKOPATUH pada '.$site['permits_checked_at'].'.';
        $lines[] = '- Pembayaran hanya ke rekening atas nama '.$site['legal_name'].'.';
        $lines[] = '';

        $lines[] = '## Kontak resmi';
        $lines[] = '- WhatsApp: '.$site['phone'];
        if ($site['office']['phone']) {
            $lines[] = '- Telepon kantor: '.$site['office']['phone'];
        }
        if ($site['email']) {
            $lines[] = '- Email: '.$site['email'];
        }
        if ($site['office']['address']) {
            $lines[] = '- '.$site['office']['name'].': '.$site['office']['address'].($site['office']['maps_url'] ? " ([Google Maps]({$site['office']['maps_url']}))" : '');
        }
        $lines[] = '';

        $lines[] = '## Halaman utama';
        foreach ([
            ['Jadwal umroh', route('umrah.index'), 'jadwal keberangkatan dan harga per tipe kamar'],
            ['Haji khusus', route('haji.index'), 'program haji khusus (PIHK)'],
            ['Legalitas', route('legal'), 'nomor izin, akreditasi, dokumen perusahaan, rekening resmi'],
            ['Tentang kami', route('about'), 'profil perusahaan dan kantor'],
            // Pages that only exist once the admin has entries for them.
            Representative::active()->exists() ? ['Perwakilan daerah', route('representatives'), 'perwakilan resmi di daerah'] : null,
            Mentor::active()->exists() ? ['Pembimbing', route('mentors'), 'pembimbing ibadah'] : null,
        ] as $page) {
            if ($page === null) {
                continue;
            }

            [$name, $url, $what] = $page;
            $lines[] = "- [{$name}]({$url}): {$what}";
        }
        $lines[] = '';

        $packages = Package::published()->upcoming()->inDepartureOrder()->get();

        if ($packages->isNotEmpty()) {
            $lines[] = '## Paket yang akan berangkat';
            foreach ($packages as $package) {
                $price = $package->lowestPrice();
                $lines[] = sprintf(
                    '- [%s](%s): %s%s',
                    $package->name,
                    route('packages.show', $package),
                    $package->departure_date ? 'berangkat '.$package->departure_date->translatedFormat('j F Y') : 'jadwal keberangkatan menyusul',
                    $price ? ', mulai '.$package->money($price).' per orang' : '',
                );
            }
            $lines[] = '';
        }

        $articles = Article::published()->latest('published_at')->get();

        if ($articles->isNotEmpty()) {
            $lines[] = '## Panduan';
            foreach ($articles as $article) {
                $lines[] = "- [{$article->title}](".route('articles.show', $article).'): '.$article->metaDescription();
            }
            $lines[] = '';
        }

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
