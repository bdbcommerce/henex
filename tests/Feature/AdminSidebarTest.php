<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminSidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_links_to_seo_files_when_the_route_exists(): void
    {
        $this->actingAs($this->superAdmin())->get('/admin/settings')
            ->assertOk()
            ->assertSee('/admin/seo-files');
    }

    public function test_settings_page_still_loads_when_a_sidebar_route_is_missing(): void
    {
        // Same state as a stale route cache after a deploy.
        $routes = new RouteCollection();
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if ($route->getName() !== 'admin.seo-files') {
                $routes->add($route);
            }
        }
        Route::setRoutes($routes);

        $this->actingAs($this->superAdmin())->get('/admin/settings')
            ->assertOk()
            ->assertDontSee('/admin/seo-files');
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super_admin'));

        return $user;
    }
}
