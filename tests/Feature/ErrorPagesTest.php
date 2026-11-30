<?php

namespace Tests\Feature;

use App\Models\RestaurantProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_403_shows_a_branded_page_instead_of_the_default_message(): void
    {
        $this->actingAs(User::factory()->waiter()->create())
            ->get(route('settings.edit'))
            ->assertForbidden()
            ->assertSee(__('errors.403.title'))
            ->assertSee(__('errors.403.message'))
            ->assertSee(__('errors.actions.dashboard'))
            ->assertSee(__('errors.actions.logout'))
            ->assertSee(RestaurantProfile::current()->commercial_name)
            ->assertDontSee('This action is unauthorized.', false);
    }

    public function test_404_shows_a_branded_page_with_a_login_action_for_guests(): void
    {
        $this->get('/pagina-que-no-existe')
            ->assertNotFound()
            ->assertSee(__('errors.404.title'))
            ->assertSee(__('errors.404.message'))
            ->assertSee(__('errors.actions.login'))
            ->assertDontSee('Sorry, the page you are looking for could not be found.', false);
    }

    public function test_portal_404_explains_the_invalid_qr_without_technical_details(): void
    {
        $this->get(route('portal.table', 'token-invalido'))
            ->assertNotFound()
            ->assertSee(__('errors.portal_404.title'))
            ->assertSee(__('errors.portal_404.message'))
            ->assertSee(__('errors.portal.hint'))
            ->assertDontSee(__('errors.404.title'));
    }

    public function test_error_copy_follows_the_session_locale(): void
    {
        foreach (['en', 'ko'] as $locale) {
            $this->withSession(['locale' => $locale])
                ->get('/pagina-que-no-existe')
                ->assertNotFound()
                ->assertSee(__('errors.404.title'));
        }
    }

    public function test_error_page_uses_the_restaurant_branding(): void
    {
        RestaurantProfile::current()->update([
            'commercial_name' => 'Leo Coreano',
            'primary_color' => '#123456',
        ]);

        $this->get('/pagina-que-no-existe')
            ->assertNotFound()
            ->assertSee('Leo Coreano')
            ->assertSee('#123456', false)
            ->assertSee('https://leo-systems-py.com', false);
    }

    public function test_json_requests_still_receive_json_errors(): void
    {
        $this->getJson('/pagina-que-no-existe')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_session_rate_limit_and_server_error_pages_render(): void
    {
        foreach (['419', '429', '500', '503'] as $code) {
            $html = view('errors.'.$code)->render();

            $this->assertStringContainsString(__('errors.'.$code.'.title'), $html);
            $this->assertStringContainsString(__('errors.code', ['code' => $code]), $html);
            $this->assertStringNotContainsString('This action is unauthorized.', $html);
        }
    }

    public function test_error_actions_are_touch_friendly_and_responsive(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        foreach (['.lr-error', '.lr-error--portal', '.lr-error__card', '.lr-error__button', '.lr-error__footer'] as $selector) {
            $this->assertStringContainsString($selector, $css);
        }

        $this->assertStringContainsString('min-height: 48px', $css);
        $this->assertStringContainsString('@media (min-width: 768px)', $css);
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $css);
    }
}
