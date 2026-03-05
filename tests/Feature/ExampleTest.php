<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_sections(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Gallery Updates');
        $response->assertSee('Recent Uploads');
    }

    public function test_galleries_index_is_a_separate_page(): void
    {
        $response = $this->get(route('galleries.index'));

        $response->assertOk();
        $response->assertSee('Galleries');
    }
}
