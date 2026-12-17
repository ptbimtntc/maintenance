<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\EmailLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleName::Administrator->value);

        return $admin;
    }

    public function test_outgoing_email_is_recorded_as_sent(): void
    {
        Mail::html('<p>Halo dunia</p>', fn ($m) => $m->to('a@example.com')->cc('b@example.com')->subject('Tes subjek'));

        $log = EmailLog::sole();
        $this->assertSame('sent', $log->status);
        $this->assertSame('a@example.com', $log->to);
        $this->assertSame('b@example.com', $log->cc);
        $this->assertSame('Tes subjek', $log->subject);
        $this->assertStringContainsString('Halo dunia', $log->html_body);
        $this->assertNotNull($log->sent_at);
    }

    public function test_only_administrators_can_view_the_email_log(): void
    {
        Mail::raw('x', fn ($m) => $m->to('a@example.com')->subject('S'));
        $log = EmailLog::sole();

        $manager = User::factory()->create();
        $manager->assignRole(RoleName::MaintenanceManager->value);
        $this->actingAs($manager)->get(route('email-logs.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('email-logs.show', $log))->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('email-logs.index'))->assertOk()->assertSee('a@example.com');
        $this->actingAs($admin)->get(route('email-logs.show', $log))->assertOk()->assertSee('S');
        $this->actingAs($admin)->get(route('email-logs.body', $log))->assertOk();
    }

    public function test_index_filters_by_recipient_and_status(): void
    {
        Mail::raw('x', fn ($m) => $m->to('alpha@example.com')->subject('One'));
        Mail::raw('x', fn ($m) => $m->to('beta@example.com')->subject('Two'));
        EmailLog::where('to', 'beta@example.com')->update(['status' => 'failed']);

        $this->actingAs($this->admin())->get(route('email-logs.index', ['q' => 'alpha']))
            ->assertSee('alpha@example.com')->assertDontSee('beta@example.com');
        $this->actingAs($this->admin())->get(route('email-logs.index', ['status' => ['failed']]))
            ->assertSee('beta@example.com')->assertDontSee('alpha@example.com');
    }

    public function test_an_email_can_be_resent_to_a_corrected_address(): void
    {
        Mail::html('<p>Isi</p>', fn ($m) => $m->to('salah@example.com')->subject('Pengingat'));
        $original = EmailLog::sole();

        $this->actingAs($this->admin())
            ->post(route('email-logs.resend', $original), ['recipients' => 'benar@example.com'])
            ->assertRedirect()->assertSessionHas('success');

        $resent = EmailLog::where('resent_from_id', $original->id)->sole();
        $this->assertSame('benar@example.com', $resent->to);
        $this->assertSame('Pengingat', $resent->subject);
        $this->assertSame('sent', $resent->status);
    }

    public function test_resend_rejects_invalid_addresses(): void
    {
        Mail::raw('x', fn ($m) => $m->to('a@example.com')->subject('S'));

        $this->actingAs($this->admin())
            ->post(route('email-logs.resend', EmailLog::sole()), ['recipients' => 'bukan-email'])
            ->assertSessionHasErrors('recipients');
        $this->assertSame(1, EmailLog::count());
    }
}
