<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;

/**
 * Publishes the live site: builds the styles, exports the static copy for
 * amsanurtravel.com and pushes it to the "hostinger" branch. Hostinger's Git
 * Deploy feature (connected to GitHub, not the older Advanced > GIT menu) pulls that branch into
 * public_html, so a publish shows up on the site within seconds.
 *
 * The branch holds only the finished files, never the Laravel source: with a
 * composer.json in it, Hostinger would try to install the app.
 */
class PublishStaticSite extends Command
{
    protected $signature = 'site:publish
        {--url= : Alamat situs (bawaan: SITE_LIVE_URL)}
        {--remote= : Repositori GitHub tujuan (bawaan: SITE_PUBLISH_REMOTE)}
        {--branch=hostinger : Branch yang ditarik Hostinger}
        {--noindex : Terbitkan tanpa izin Google mengindeks}
        {--skip-build : Lewati npm run build}
        {--static-hosting : Konfirmasi bahwa situs live memang statis lagi}';

    protected $description = 'Bangun, ekspor, dan kirim situs statis ke branch yang dideploy Hostinger';

    public function handle(Filesystem $filesystem): int
    {
        // Since 4 December 2026 the live site runs Laravel; public_html links to laravel/public, and an
        // old Hostinger Git deployment of the "hostinger" branch would write static files into it.
        if (! $this->option('static-hosting')) {
            $this->error('Situs live sekarang Laravel di Hostinger Premium; cukup git push ke main (lihat README). Tambahkan --static-hosting hanya bila situs kembali ke salinan statis.');

            return self::FAILURE;
        }

        $url = (string) ($this->option('url') ?: config('site.live_url'));
        $remote = (string) ($this->option('remote') ?: config('site.publish_remote'));
        $branch = (string) $this->option('branch');

        if ($remote === '' || $branch === '' || $branch === 'main') {
            $this->error('Tujuan tidak valid. Isi SITE_PUBLISH_REMOTE dan jangan pakai branch main.');

            return self::FAILURE;
        }

        if (! $this->option('skip-build')) {
            $this->info('Membangun CSS (npm run build)...');
            $build = Process::path(base_path())->timeout(300)->run('npm run build');

            if ($build->failed()) {
                $this->error('npm run build gagal:');
                $this->line($build->errorOutput() ?: $build->output());

                return self::FAILURE;
            }
        }

        $folder = 'storage/framework/publish-site';
        $export = $this->call('site:export', array_filter([
            '--url' => $url,
            '--host' => 'apache',
            '--path' => $folder,
            '--indexable' => ! $this->option('noindex'),
        ]));

        if ($export !== self::SUCCESS) {
            $this->error('Ekspor gagal, tidak ada yang dikirim.');

            return self::FAILURE;
        }

        $repository = storage_path('framework/publish-repo');
        $this->removeRepository($filesystem, $repository);
        $filesystem->ensureDirectoryExists($repository);

        try {
            return $this->push($filesystem, base_path($folder), $repository, $remote, $branch);
        } finally {
            $this->removeRepository($filesystem, $repository);
        }
    }

    /**
     * Git marks its object files read-only, which stops a plain delete on Windows.
     */
    private function removeRepository(Filesystem $filesystem, string $repository): void
    {
        if (! $filesystem->isDirectory($repository)) {
            return;
        }

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($repository, \FilesystemIterator::SKIP_DOTS)) as $file) {
            @chmod($file->getPathname(), 0666);
        }

        $filesystem->deleteDirectory($repository);
    }

    private function push(Filesystem $filesystem, string $site, string $repository, string $remote, string $branch): int
    {
        $git = fn (array $arguments) => Process::path($repository)->timeout(180)->run(array_merge(['git'], $arguments));

        $git(['init', '-q']);
        $git(['remote', 'add', 'origin', $remote]);

        // Continue the branch when it already holds a static copy; otherwise start it over.
        $fetched = $git(['fetch', '-q', '--depth=1', 'origin', $branch])->successful();
        $isStatic = $fetched
            && $git(['cat-file', '-e', 'FETCH_HEAD:index.html'])->successful()
            && $git(['cat-file', '-e', 'FETCH_HEAD:composer.json'])->failed();

        if ($isStatic) {
            $git(['checkout', '-q', '-B', $branch, 'FETCH_HEAD']);
            $git(['rm', '-rq', '--ignore-unmatch', '.']);
        } else {
            $git(['checkout', '-q', '--orphan', $branch]);
        }

        foreach ($filesystem->allFiles($site, hidden: true) as $file) {
            if ($file->getFilename() === '.site-export') {
                continue;
            }

            $target = $repository.'/'.$file->getRelativePathname();
            $filesystem->ensureDirectoryExists(dirname($target));
            $filesystem->copy($file->getPathname(), $target);
        }

        $git(['add', '-A']);

        if ($git(['status', '--porcelain'])->output() === '' && $isStatic) {
            $this->info('Tidak ada perubahan sejak terbitan terakhir. Situs sudah yang terbaru.');

            return self::SUCCESS;
        }

        $source = trim(Process::path(base_path())->run(['git', 'rev-parse', '--short', 'HEAD'])->output()) ?: 'lokal';
        $commit = $git(['commit', '-q', '-m', 'Terbitkan situs '.now()->format('Y-m-d H:i')." (kode {$source})"]);

        if ($commit->failed()) {
            $this->error('Commit gagal: '.trim($commit->errorOutput() ?: $commit->output()));

            return self::FAILURE;
        }

        // The first publish replaces the copy of the source code that may sit on the branch.
        $push = $git(array_values(array_filter(['push', '-q', $isStatic ? null : '--force', 'origin', $branch])));

        if ($push->failed()) {
            $this->error('Push gagal: '.trim($push->errorOutput()));

            return self::FAILURE;
        }

        $this->info("Terkirim ke branch {$branch}. Hostinger menariknya otomatis dalam beberapa detik.");

        return self::SUCCESS;
    }
}
