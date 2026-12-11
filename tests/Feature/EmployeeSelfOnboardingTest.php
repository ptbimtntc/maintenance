<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Employee;
use App\Models\EmploymentType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeSelfOnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_shared_link_requires_login(): void
    {
        $this->get(route('onboarding.self'))->assertRedirect();
        $this->assertGuest();
    }

    public function test_logged_in_user_edits_only_their_own_employee_record(): void
    {
        $user = User::factory()->create();
        $mine = Employee::factory()->forUser($user)->create(['phone' => null]);
        $other = Employee::factory()->create(['phone' => '0811']);

        $this->actingAs($user)->get(route('onboarding.self'))
            ->assertOk()
            ->assertSee($mine->full_name);

        $this->actingAs($user)->post(route('onboarding.self.update'), [
            'email' => 'me@example.com',
            'phone' => '081234567890',
        ])->assertRedirect(route('onboarding.self'));

        $mine->refresh();
        $this->assertSame('081234567890', $mine->phone);
        $this->assertSame('me@example.com', $mine->email);
        $this->assertNotNull($mine->profile_completed_at);
        $this->assertSame('0811', $other->fresh()->phone);

        // Can come back later to update again.
        $this->actingAs($user)->post(route('onboarding.self.update'), [
            'email' => 'me@example.com',
            'phone' => '089999',
        ])->assertRedirect();
        $this->assertSame('089999', $mine->fresh()->phone);
    }

    public function test_email_and_phone_are_required(): void
    {
        $user = User::factory()->create();
        Employee::factory()->forUser($user)->create();

        $this->actingAs($user)->post(route('onboarding.self.update'), [
            'email' => '',
            'phone' => '',
        ])->assertSessionHasErrors(['email', 'phone']);
    }

    public function test_token_link_also_requires_email_and_phone(): void
    {
        $employee = Employee::factory()->create();
        $token = $employee->generateOnboardingToken();

        $this->post(route('onboarding.update', $token), ['email' => '', 'phone' => ''])
            ->assertSessionHasErrors(['email', 'phone']);
        $this->assertNull($employee->fresh()->profile_completed_at);
    }

    public function test_account_without_employee_record_sees_message_and_cannot_submit(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('onboarding.self'))
            ->assertOk()
            ->assertSee('No employee record linked');

        $this->actingAs($user)->post(route('onboarding.self.update'), [
            'email' => 'x@example.com',
            'phone' => '0812',
        ])->assertForbidden();
    }

    public function test_guest_account_cannot_use_shared_link(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleName::Guest->value);
        Employee::factory()->forUser($user)->create();

        $this->actingAs($user)->post(route('onboarding.self.update'), [
            'email' => 'x@example.com',
            'phone' => '0812',
        ])->assertForbidden();
    }

    public function test_technical_background_must_be_electric_or_mechanic(): void
    {
        $user = User::factory()->create();
        $employee = Employee::factory()->forUser($user)->create();
        $base = ['email' => 'me@example.com', 'phone' => '0812'];

        $this->actingAs($user)->post(route('onboarding.self.update'), $base + ['technical_background' => 'Welding'])
            ->assertSessionHasErrors('technical_background');

        $this->actingAs($user)->post(route('onboarding.self.update'), $base + ['technical_background' => 'MECHANIC'])
            ->assertSessionHasNoErrors();
        $this->assertSame('MECHANIC', $employee->fresh()->technical_background);

        $this->flushSession();
        $this->actingAs($user)->get(route('onboarding.self'))
            ->assertSee('<option value="MECHANIC" selected', false);
    }

    public function test_existing_photo_is_shown(): void
    {
        $user = User::factory()->create();
        Employee::factory()->forUser($user)->create(['photo_path' => null]);

        $this->actingAs($user)->get(route('onboarding.self'))
            ->assertDontSee('This is your current photo');

        $user->employee->update(['photo_path' => 'employee-photos/x.jpg']);

        $this->actingAs($user)->get(route('onboarding.self'))
            ->assertSee('This is your current photo')
            ->assertSee('/employee-photos/'.$user->employee->id, false);
    }

    public function test_removed_fields_are_hidden_and_ignored_and_date_joined_is_saved(): void
    {
        $user = User::factory()->create();
        $employee = Employee::factory()->forUser($user)->create([
            'employment_type_id' => EmploymentType::factory()->create(['code' => 'PERM', 'name' => 'Permanent'])->id,
            'preferred_name' => 'Old', 'education' => 'S1', 'years_of_experience' => 3,
        ]);

        $this->actingAs($user)->get(route('onboarding.self'))
            ->assertSee('name="date_joined"', false)
            ->assertDontSee('name="preferred_name"', false)
            ->assertDontSee('name="education"', false)
            ->assertDontSee('name="years_of_experience"', false);

        $this->actingAs($user)->post(route('onboarding.self.update'), [
            'email' => 'me@example.com', 'phone' => '0812', 'date_joined' => '2024-03-01',
            'preferred_name' => 'Hacked', 'education' => 'Hacked', 'years_of_experience' => 50,
        ])->assertSessionHasNoErrors();

        $employee->refresh();
        $this->assertSame('2024-03-01', $employee->date_joined->format('Y-m-d'));
        $this->assertSame('Old', $employee->preferred_name);
        $this->assertSame('S1', $employee->education);
        $this->assertSame(3, $employee->years_of_experience);
    }

    public function test_apprentice_can_fill_education(): void
    {
        $user = User::factory()->create();
        $employee = Employee::factory()->forUser($user)->create([
            'employment_type_id' => EmploymentType::factory()->create(['code' => 'APPR', 'name' => 'Apprentice'])->id,
        ]);

        $this->actingAs($user)->get(route('onboarding.self'))
            ->assertSee('name="education"', false);

        $this->actingAs($user)->post(route('onboarding.self.update'), [
            'email' => 'me@example.com', 'phone' => '0812', 'education' => 'SMK Teknik Mesin',
        ])->assertSessionHasNoErrors();

        $this->assertSame('SMK Teknik Mesin', $employee->fresh()->education);
    }

    public function test_guest_session_is_sent_to_login_and_back(): void
    {
        $guest = User::factory()->create();
        $guest->assignRole(RoleName::Guest->value);

        $this->actingAs($guest)->get(route('onboarding.self'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame(route('onboarding.self'), session('url.intended'));
    }
}
