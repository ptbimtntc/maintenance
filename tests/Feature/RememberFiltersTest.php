<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RememberFiltersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole(RoleName::Administrator->value);
    }

    public function test_a_first_visit_without_saved_filters_is_not_redirected(): void
    {
        $this->actingAs($this->admin)->get(route('employees.index'))->assertOk();
    }

    public function test_coming_back_without_a_query_restores_the_last_filters(): void
    {
        $this->actingAs($this->admin)
            ->get(route('employees.index', ['search' => 'budi', 'applied' => 1, 'view' => 'table']))
            ->assertOk();

        $this->get(route('employees.index'))
            ->assertRedirect(route('employees.index', ['search' => 'budi', 'applied' => 1, 'view' => 'table']));
    }

    public function test_export_is_not_remembered(): void
    {
        $this->actingAs($this->admin)->get(route('employees.index', ['search' => 'budi', 'export' => 'xlsx']));

        $this->get(route('employees.index'))
            ->assertRedirect(route('employees.index', ['search' => 'budi']));
    }

    public function test_reset_forgets_the_filters_and_keeps_the_view(): void
    {
        $this->actingAs($this->admin)->get(route('employees.index', ['search' => 'budi', 'view' => 'table']));

        $this->get(route('employees.index', ['reset' => 1, 'view' => 'table']))
            ->assertRedirect(route('employees.index', ['view' => 'table']));

        $this->get(route('employees.index', ['view' => 'table']))->assertOk();
    }

    public function test_reset_without_other_keys_lands_on_the_clean_page(): void
    {
        $this->actingAs($this->admin)->get(route('employees.index', ['search' => 'budi']));

        $this->get(route('employees.index', ['reset' => 1]))->assertRedirect(route('employees.index'));
        $this->get(route('employees.index'))->assertOk();
    }

    public function test_flash_messages_survive_the_restore_redirect(): void
    {
        Route::middleware(['web', 'remember.filters:always'])->get('/_remember-filters-probe', fn () => 'flash:'.session('status'))->name('probe');
        Route::middleware('web')->get('/_remember-filters-flash', fn () => redirect('/_remember-filters-probe')->with('status', 'Employee removed.'));

        $this->get('/_remember-filters-probe?search=budi')->assertSee('flash:');

        $this->followingRedirects()->get('/_remember-filters-flash')->assertSee('flash:Employee removed.');
    }

    public function test_every_listed_route_exists(): void
    {
        foreach (\App\Http\Middleware\RememberFilters::ROUTES as $name) {
            $this->assertTrue(Route::has($name), "Route [$name] does not exist.");
        }
    }

    public function test_pages_not_listed_are_left_alone(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard', ['year' => 2026]));

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_clearing_every_filter_is_remembered_too(): void
    {
        $this->actingAs($this->admin)->get(route('audit-logs.index', ['filtered' => 1, 'action' => ['created']]));
        $this->get(route('audit-logs.index', ['filtered' => 1]))->assertOk();

        $this->get(route('audit-logs.index'))->assertRedirect(route('audit-logs.index', ['filtered' => 1]));
    }
}
