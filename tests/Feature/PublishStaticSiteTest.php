<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

/**
 * php artisan site:publish: the live site goes to the branch Hostinger
 * deploys, as finished files only. A local bare repository stands in for GitHub.
 */
class PublishStaticSiteTest extends TestCase
{
    use RefreshDatabase;

    private string $remote;

    private string $checkout;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $base = storage_path('framework/testing/terbit-'.Str::lower(Str::random(8)));
        $this->remote = $base.'-remote.git';
        $this->checkout = $base.'-cek';
        Process::run(['git', 'init', '-q', '--bare', $this->remote])->throw();
    }

    protected function tearDown(): void
    {
        $this->forceDelete($this->remote);
        File::deleteDirectory($this->checkout);
        File::deleteDirectory(base_path('storage/framework/publish-site'));

        parent::tearDown();
    }

    public function test_the_branch_gets_only_the_finished_site(): void
    {
        $this->publish()->assertSuccessful();

        $files = $this->branchFiles();
        $this->assertContains('index.html', $files);
        $this->assertContains('.htaccess', $files);
        $this->assertContains('llms.txt', $files);
        $this->assertNotContains('composer.json', $files);
        $this->assertNotContains('.site-export', $files);

        // Indexable by default: this is the live site.
        $this->assertStringContainsString('Sitemap: https://situs.test/sitemap.xml', $this->branchFile('robots.txt'));
        $this->assertDirectoryDoesNotExist(storage_path('framework/publish-repo'));
    }

    public function test_a_copy_of_the_source_code_on_the_branch_is_replaced(): void
    {
        // What Hostinger failed on: the whole Laravel project on the branch.
        $seed = $this->remote.'-seed';
        Process::run(['git', 'init', '-q', $seed])->throw();
        File::put($seed.'/composer.json', '{}');
        Process::path($seed)->run(['git', 'add', '-A'])->throw();
        Process::path($seed)->run(['git', '-c', 'user.name=t', '-c', 'user.email=t@t', 'commit', '-qm', 'kode'])->throw();
        Process::path($seed)->run(['git', 'push', '-q', $this->remote, 'HEAD:hostinger'])->throw();
        $this->forceDelete($seed);

        $this->publish()->assertSuccessful();

        $this->assertNotContains('composer.json', $this->branchFiles());
        $this->assertContains('index.html', $this->branchFiles());
    }

    public function test_later_publishes_add_to_the_branch_and_skip_when_nothing_changed(): void
    {
        $this->publish()->assertSuccessful();
        $this->publish()->expectsOutputToContain('Tidak ada perubahan')->assertSuccessful();

        $this->publish(['--noindex' => true])->assertSuccessful();

        $log = Process::run(['git', '--git-dir', $this->remote, 'log', '--oneline', 'hostinger'])->output();
        $this->assertCount(2, array_filter(explode("\n", trim($log))));
        $this->assertStringContainsString('Disallow: /', $this->branchFile('robots.txt'));
    }

    public function test_main_is_never_a_target(): void
    {
        $this->publish(['--branch' => 'main'])->assertFailed();
    }

    public function test_it_refuses_while_the_live_site_runs_laravel(): void
    {
        $this->artisan('site:publish', ['--remote' => $this->remote, '--skip-build' => true])->assertFailed();

        $this->assertSame('', trim(Process::run(['git', '--git-dir', $this->remote, 'branch', '--list'])->output()));
    }

    private function forceDelete(string $folder): void
    {
        if (! is_dir($folder)) {
            return;
        }

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS)) as $file) {
            @chmod($file->getPathname(), 0666);
        }

        File::deleteDirectory($folder);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function publish(array $options = []): PendingCommand
    {
        return $this->artisan('site:publish', ['--url' => 'https://situs.test', '--remote' => $this->remote, '--skip-build' => true, '--static-hosting' => true] + $options);
    }

    /**
     * @return list<string>
     */
    private function branchFiles(): array
    {
        return explode("\n", trim(Process::run(['git', '--git-dir', $this->remote, 'ls-tree', '-r', '--name-only', 'hostinger'])->output()));
    }

    private function branchFile(string $path): string
    {
        return Process::run(['git', '--git-dir', $this->remote, 'show', "hostinger:{$path}"])->output();
    }
}
