<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Packages\PackageResource;
use App\Models\Article;
use App\Models\Category;
use App\Models\Package;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Packages, articles and categories use their slug in public URLs. The admin
 * links must still point at the id, or "Ubah" opens a 404.
 */
class AdminEditLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_links_open_the_form_for_slugged_records(): void
    {
        $this->withoutVite();
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->create());

        $article = Article::factory()->for(Category::factory())->create();

        $records = [
            [PackageResource::class, Package::factory()->create()],
            [PackageResource::class, Package::factory()->create(['published_at' => null])],
            [ArticleResource::class, $article],
            [CategoryResource::class, $article->category],
        ];

        foreach ($records as [$resource, $record]) {
            $url = $resource::getUrl('edit', ['record' => $record]);

            $this->assertStringEndsWith('/'.$record->getKey().'/edit', $url);
            $this->get($url)->assertOk();
            $this->get($resource::getUrl('index'))->assertOk()->assertSee($url, false);
        }
    }
}
