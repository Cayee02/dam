<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_paginated_lists_use_the_compact_translated_pagination(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(13)->for($category)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('catalog.products.index'))
            ->assertOk()
            ->assertSee('lr-pagination', false)
            ->assertSee('bi-chevron-left', false)
            ->assertSee('bi-chevron-right', false)
            ->assertSee(__('pagination.showing', ['first' => 1, 'last' => 12, 'total' => 13]))
            ->assertDontSee('w-5 h-5', false)
            ->assertDontSee('Showing 1 to 12 of 13 results', false);
    }
}
