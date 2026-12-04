<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Mentor;
use App\Models\Package;
use App\Models\Representative;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every page below the home page shows a breadcrumb and describes it to Google as BreadcrumbList.
 */
class BreadcrumbTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_every_inner_page_has_a_visible_breadcrumb_and_structured_data(): void
    {
        $article = Article::factory()->for(Category::factory())->create();
        $package = Package::factory()->create();
        Mentor::factory()->create();
        Representative::factory()->create();

        $pages = [
            route('umrah.index'), route('haji.index'), route('packages.show', $package),
            route('legal'), route('about'), route('representatives'), route('mentors'), route('privacy'),
            route('articles.index'), route('articles.category', $article->category), route('articles.show', $article),
        ];

        foreach ($pages as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('aria-label="Breadcrumb"', false)
                ->assertSee('"@type":"BreadcrumbList"', false);
        }
    }

    public function test_a_category_page_leads_back_through_the_article_list(): void
    {
        $article = Article::factory()->for(Category::factory())->create();
        $category = $article->category;

        $this->get(route('articles.category', $category))
            ->assertSeeInOrder(['aria-label="Breadcrumb"', route('home'), route('articles.index'), '<h1'], false)
            ->assertSee('"name":"'.$category->name.'"', false);
    }
}
