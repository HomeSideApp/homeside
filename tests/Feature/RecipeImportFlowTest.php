<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Recipes\Import\SafeUrlFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fixtures\FakeSafeUrlFetcher;
use Tests\TestCase;

class RecipeImportFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private FakeSafeUrlFetcher $fetcher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->user = User::factory()->create();
        $this->fetcher = new FakeSafeUrlFetcher;
        $this->app->instance(SafeUrlFetcher::class, $this->fetcher);
    }

    public function test_import_page_renders_the_import_component(): void
    {
        $this->actingAs($this->user)
            ->get(route('recipes.import.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('recipes/Import', false));
    }

    public function test_json_ld_preview_returns_enriched_preview_payload_with_catalog_matches(): void
    {
        $flour = Product::factory()->create([
            'name' => 'harina',
            'slug' => 'harina',
            'is_active' => true,
            'is_personal' => false,
            'created_by' => $this->user->id,
        ]);

        $this->fetcher->whenUrl('https://example.com/galletas', $this->buildHtmlWithJsonLd([
            '@type' => 'Recipe',
            'name' => 'Galletas de avena',
            'description' => 'Crujientes y fáciles',
            'recipeIngredient' => ['200 g harina', '100 g mantequilla'],
            'recipeInstructions' => ['Mezclar ingredientes.', 'Hornear en el horno.'],
            'prepTime' => 'PT15M',
            'cookTime' => 'PT20M',
            'recipeYield' => 4,
        ]));

        $this->actingAs($this->user)
            ->postJson(route('recipes.import.json-ld'), ['url' => 'https://example.com/galletas'])
            ->assertOk()
            ->assertJsonPath('data.recipe.name', 'Galletas de avena')
            ->assertJsonPath('data.recipe.description', 'Crujientes y fáciles')
            ->assertJsonPath('data.recipe.servings', 4)
            ->assertJsonPath('data.recipe.prep_time_seconds', 900)
            ->assertJsonPath('data.recipe.cook_time_seconds', 1200)
            ->assertJsonPath('data.recipe.difficulty', null)
            ->assertJsonPath('data.recipe.ingredients.0.name', 'harina')
            ->assertJsonPath('data.recipe.ingredients.0.quantity', 200)
            ->assertJsonPath('data.recipe.ingredients.0.unit', 'g')
            ->assertJsonPath('data.recipe.ingredients.0.matched', true)
            ->assertJsonPath('data.recipe.ingredients.0.match_status', 'matched')
            ->assertJsonPath('data.recipe.ingredients.0.product_id', $flour->id)
            ->assertJsonPath('data.recipe.ingredients.0.product_name', 'harina')
            ->assertJsonPath('data.recipe.ingredients.1.name', 'mantequilla')
            ->assertJsonPath('data.recipe.ingredients.1.matched', false)
            ->assertJsonPath('data.recipe.ingredients.1.match_status', 'new')
            ->assertJsonPath('data.recipe.ingredients.1.product_id', null)
            ->assertJsonStructure(['data' => ['recipe' => [
                'cookware',
                'steps' => [['description', 'section_name', 'timers']],
                'step_groups',
            ]]]);
    }

    public function test_cooklang_preview_groups_steps_by_section_and_includes_timers(): void
    {
        $basil = Product::factory()->create([
            'name' => 'albahaca',
            'slug' => 'albahaca',
            'is_active' => true,
            'is_personal' => false,
            'created_by' => $this->user->id,
        ]);

        $cooklang = <<<'COOKLANG'
            ---
            title: Espaguetis al pesto
            servings: 2
            prep time: 10 minutes
            cook time: 15 minutes
            difficulty: easy
            ---

            > Pasta clásica.

            = Salsa

            Majear @albahaca{50%g} y @piñones{30%g}.

            = Cocción

            Cocer @espaguetis{200%g} durante ~cocer{9 minutes}.
            COOKLANG;

        $response = $this->actingAs($this->user)
            ->postJson(route('recipes.import.cooklang'), ['cooklang' => $cooklang])
            ->assertOk()
            ->assertJsonPath('data.recipe.name', 'Espaguetis al pesto')
            ->assertJsonPath('data.recipe.servings', 2)
            ->assertJsonPath('data.recipe.prep_time_seconds', 600)
            ->assertJsonPath('data.recipe.cook_time_seconds', 900)
            ->assertJsonPath('data.recipe.difficulty', 'easy')
            ->assertJsonPath('data.recipe.ingredients.0.name', 'albahaca')
            ->assertJsonPath('data.recipe.ingredients.0.matched', true)
            ->assertJsonPath('data.recipe.ingredients.0.product_id', $basil->id)
            ->assertJsonPath('data.recipe.ingredients.1.name', 'piñones')
            ->assertJsonPath('data.recipe.ingredients.1.matched', false)
            ->assertJsonPath('data.recipe.step_groups.0.name', 'Salsa')
            ->assertJsonPath('data.recipe.step_groups.0.steps.0.description', 'Majear @albahaca{50%g} y @piñones{30%g}.')
            ->assertJsonPath('data.recipe.step_groups.1.name', 'Cocción')
            ->assertJsonPath('data.recipe.step_groups.1.steps.0.timers.0.name', 'cocer')
            ->assertJsonPath('data.recipe.step_groups.1.steps.0.timers.0.duration_seconds', 540)
            ->assertJsonPath('data.recipe.steps.1.section_name', 'Cocción');

        $previewRecipe = $response->json('data.recipe');

        $this->actingAs($this->user)
            ->post(route('recipes.import.review'), ['recipe' => $previewRecipe])
            ->assertRedirect();

        $recipe = Recipe::query()->where('name', 'Espaguetis al pesto')->firstOrFail();
        $this->assertSame($this->user->id, $recipe->owner_id);
        $this->assertSame(2, $recipe->servings);
        $this->assertSame(600, $recipe->prep_time_seconds);
        $this->assertSame(900, $recipe->cook_time_seconds);
        $this->assertSame('easy', $recipe->difficulty);
        $this->assertSame(2, $recipe->sections()->count());
        $this->assertSame(2, $recipe->steps()->count());
        $this->assertSame('Salsa', $recipe->sections()->orderBy('order')->firstOrFail()->name);
        $firstStep = $recipe->steps()->orderBy('order')->firstOrFail();
        $this->assertSame($recipe->sections()->orderBy('order')->firstOrFail()->id, $firstStep->section_id);
        $secondStep = $recipe->steps()->orderBy('order')->skip(1)->firstOrFail();
        $timer = $secondStep->timers()->firstOrFail();
        $this->assertSame('cocer', $timer->name);
        $this->assertSame(540, $timer->duration_seconds);

        $basilIngredient = $recipe->ingredients()->where('name', 'albahaca')->firstOrFail();
        $this->assertSame($basil->id, $basilIngredient->product_id);
        $this->assertSame(50.0, (float) $basilIngredient->quantity);
    }

    private function buildHtmlWithJsonLd(array $recipe): string
    {
        $json = json_encode($recipe, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        return <<<HTML
            <html><head>
            <script type="application/ld+json">
            {$json}
            </script>
            </head><body></body></html>
            HTML;
    }
}
