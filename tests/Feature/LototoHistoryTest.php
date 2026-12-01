<?php

namespace Tests\Feature;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\BusinessUnit;
use App\Models\Employee;
use App\Models\LototoActivity;
use App\Models\LototoBoard;
use App\Models\LototoTool;
use App\Models\LototoToolActivity;
use App\Models\SpareLock;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** LOTOTO History lists stored activities read only, by plant (WIB) day, within the viewer's boards. */
class LototoHistoryTest extends TestCase
{
    use RefreshDatabase;

    private LototoBoard $board;
    private User $admin;
    private Employee $technician;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));
        $this->board = $this->board('history-a', 'Half Product');
        $this->admin = User::factory()->create();
        $this->admin->assignRole(RoleName::Administrator->value);
        $this->technician = Employee::factory()->create([
            'business_unit_id' => $this->board->business_unit_id, 'full_name' => 'Budi Teknisi', 'employee_number' => 'NIK-7788', 'lototo_number' => '07',
        ]);
    }

    public function test_it_lists_stored_activities_newest_first_with_local_time_and_changes_nothing(): void
    {
        $this->activity('Mesin Lama', '2026-11-20 08:00', '2026-11-20 09:30');
        $this->activity('Mesin Baru', '2026-11-30 07:15', null);
        $before = LototoActivity::query()->orderBy('id')->get()->toArray();

        $this->actingAs($this->admin)->get(route('safety.lototo.history'))->assertOk()
            ->assertSeeInOrder(['Mesin Baru', 'Mesin Lama'])
            ->assertSee('Budi Teknisi')->assertSee('NIK-7788')->assertSee('Half Product')
            ->assertSee('20 Nov 2026 08:00')->assertSee('20 Nov 2026 09:30')->assertSee('1 j 30 m');

        $this->assertSame($before, LototoActivity::query()->orderBy('id')->get()->toArray());
    }

    public function test_date_filter_uses_plant_days_even_though_times_are_stored_in_utc(): void
    {
        // 00:30 WIB on the 30th is still the 29th in UTC.
        $this->activity('Dini Hari Tiga Puluh', '2026-11-30 00:30', '2026-11-30 01:00');
        $this->activity('Malam Dua Sembilan', '2026-11-29 22:00', '2026-11-29 23:00');

        $this->history(['from' => '2026-11-30', 'to' => '2026-11-30'])
            ->assertSee('Dini Hari Tiga Puluh')->assertDontSee('Malam Dua Sembilan');
        $this->history(['from' => '2026-11-29', 'to' => '2026-11-29'])
            ->assertSee('Malam Dua Sembilan')->assertDontSee('Dini Hari Tiga Puluh');
        // A reversed range is read the right way round; a broken date is ignored.
        $this->history(['from' => '2026-11-30', 'to' => '2026-11-29'])->assertSee('Dini Hari Tiga Puluh')->assertSee('Malam Dua Sembilan');
        $this->history(['from' => '2026-13-45'])->assertSee('Malam Dua Sembilan');
    }

    public function test_a_day_includes_work_that_started_earlier_and_was_still_running(): void
    {
        $this->activity('Masih Jalan', '2026-11-25 08:00', null);
        $this->activity('Lewat Malam', '2026-11-29 23:00', '2026-11-30 02:00');
        $this->activity('Sudah Selesai Lama', '2026-11-25 08:00', '2026-11-25 10:00');

        $this->history(['from' => '2026-11-30', 'to' => '2026-11-30'])
            ->assertSee('Masih Jalan')->assertSee('Lewat Malam')->assertDontSee('Sudah Selesai Lama');
    }

    public function test_search_status_and_type_filters(): void
    {
        $lock = SpareLock::query()->create(['board_id' => $this->board->id, 'code' => 'SP-HP-09', 'is_active' => true]);
        $this->activity('Extruder 100%', '2026-11-28 08:00', '2026-11-28 09:00');
        $this->activity('Conveyor', '2026-11-28 10:00', null, ['spare_lock_id' => $lock->id, 'activity' => 'Ganti sabuk']);

        foreach (['Extruder', '100%'] as $term) {
            $this->history(['search' => $term])->assertSee('Extruder 100%')->assertDontSee('Conveyor');
        }
        foreach (['SP-HP-09', 'sabuk'] as $term) {
            $this->history(['search' => $term])->assertSee('Conveyor')->assertDontSee('Extruder 100%');
        }
        foreach (['Budi', 'NIK-7788', '07'] as $term) {
            $this->history(['search' => $term])->assertSee('Conveyor')->assertSee('Extruder 100%');
        }
        // A wildcard is searched as text, not as "match everything".
        $this->history(['search' => '_'])->assertSee('Tidak ada aktivitas LOTOTO');

        $this->history(['status' => 'in'])->assertSee('Conveyor')->assertDontSee('Extruder 100%');
        $this->history(['status' => 'closed'])->assertSee('Extruder 100%')->assertDontSee('Conveyor');
        $this->history(['type' => 'personal'])->assertSee('Extruder 100%')->assertDontSee('Conveyor');
        $this->history(['type' => 'spare'])->assertSee('Conveyor')->assertDontSee('Extruder 100%');
    }

    public function test_it_paginates_and_keeps_the_filters_in_the_links(): void
    {
        foreach (range(1, 17) as $number) {
            $this->activity(sprintf('Titik-%02d', $number), sprintf('2026-11-28 %02d:00', $number), sprintf('2026-11-28 %02d:30', $number));
        }

        $this->history(['search' => 'Titik'])->assertSee('Titik-17')->assertSee('Titik-03')->assertDontSee('Titik-02')
            ->assertSee('search=Titik&amp;page=2', false);
        $this->history(['search' => 'Titik', 'page' => 2])->assertSee('Titik-02')->assertSee('Titik-01')->assertDontSee('Titik-03');
        $this->actingAs($this->admin)->get(route('safety.lototo.history', ['page' => 99]))->assertRedirect();
    }

    public function test_tool_activities_have_their_own_list(): void
    {
        $tool = LototoTool::query()->create(['board_id' => $this->board->id, 'code' => 'T-01', 'name' => 'Kunci Torsi', 'is_active' => true]);
        LototoToolActivity::query()->create([
            'tool_id' => $tool->id, 'board_id' => $this->board->id, 'location' => 'Bay 4', 'status' => 'in_progress',
            'started_by' => $this->admin->id, 'started_at' => now('UTC'),
        ]);

        $this->history(['type' => 'tools'])->assertSee('Kunci Torsi')->assertSee('Bay 4')->assertSee($this->admin->name);
        $this->history(['type' => 'tools', 'search' => 'tidak-ada'])->assertDontSee('Bay 4');
        $this->history([])->assertDontSee('Bay 4');
    }

    public function test_detail_is_read_only_and_history_of_a_departed_employee_or_closed_board_stays(): void
    {
        $activity = $this->activity('Boiler', '2026-11-27 08:00', '2026-11-27 11:00', ['supervisor_feedback' => 'Mohon cek katup']);
        $this->technician->delete();
        $this->board->update(['is_active' => false]);

        $this->history([])->assertSee('Boiler')->assertSee('Budi Teknisi')->assertSee('(nonaktif)');
        $this->actingAs($this->admin)->get(route('safety.lototo.history.show', $activity))->assertOk()
            ->assertSee('Boiler')->assertSee('Mohon cek katup')->assertSee('Jawaban checklist teknisi')->assertSee('27 Nov 2026 11:00')
            ->assertDontSee('<form method="POST" action="'.url('safety'), false);
    }

    public function test_viewers_without_manage_safety_only_see_boards_of_business_units_they_can_see(): void
    {
        $other = $this->board('history-b', 'Dramix');
        $hidden = Employee::factory()->create(['business_unit_id' => $other->business_unit_id, 'full_name' => 'Orang Lain', 'lototo_number' => '08']);
        $secret = $this->activity('Area Tersembunyi', '2026-11-28 08:00', null, ['employee_id' => $hidden->id, 'board' => $other->code]);

        // A viewer with only "view safety" and no employee record sees no Business Unit at all.
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(PermissionName::ViewSafety->value);

        $this->actingAs($viewer)->get(route('safety.lototo.history'))->assertOk()->assertDontSee('Area Tersembunyi');
        $this->actingAs($viewer)->get(route('safety.lototo.history', ['board' => $other->id]))->assertOk()->assertDontSee('Area Tersembunyi');
        $this->actingAs($viewer)->get(route('safety.lototo.history.show', $secret))->assertNotFound();

        $this->actingAs($this->admin)->get(route('safety.lototo.history.show', $secret))->assertOk();
    }

    public function test_it_needs_a_login_and_the_view_safety_permission(): void
    {
        $this->get(route('safety.lototo.history'))->assertRedirect();
        $this->actingAs(User::factory()->create())->get(route('safety.lototo.history'))->assertForbidden();
    }

    public function test_the_board_links_to_its_history(): void
    {
        $this->actingAs($this->admin)->get(route('safety.lototo.boards.show', $this->board))->assertOk()
            ->assertSee(route('safety.lototo.history', ['board' => $this->board->id]));
    }

    private function history(array $query)
    {
        return $this->actingAs($this->admin)->get(route('safety.lototo.history', $query))->assertOk();
    }

    private function board(string $code, string $unitName): LototoBoard
    {
        return LototoBoard::query()->create([
            'business_unit_id' => BusinessUnit::factory()->create(['name' => $unitName])->id, 'division_name' => 'Maintenance', 'code' => $code,
            'title' => $unitName, 'subtitle' => 'Test', 'layout' => ['board_columns' => 20],
            'component_settings' => ['technician' => true, 'supervisor' => true, 'other' => true, 'spare' => true], 'is_active' => true,
        ]);
    }

    /** Times are given in WIB and stored in UTC, as the LOTOTO form does. */
    private function activity(string $location, string $startWib, ?string $endWib, array $extra = []): LototoActivity
    {
        $utc = fn (string $time) => Carbon::parse($time, 'Asia/Jakarta')->setTimezone('UTC');

        return LototoActivity::query()->create(array_merge([
            'employee_id' => $this->technician->id, 'board' => $this->board->code, 'location' => $location, 'activity' => 'Perbaikan rutin',
            'risks' => ['terjepit'], 'risk_controls' => 'Hati-hati', 'knows_procedure' => true, 'follows_lototo' => true,
            'uses_ppe' => true, 'safe_tools' => true, 'safe_hands' => true,
            'status' => $endWib ? 'completed' : 'in_progress', 'outcome' => $endWib ? 'finish' : null,
            'started_at' => $utc($startWib), 'ended_at' => $endWib ? $utc($endWib) : null,
        ], $extra));
    }
}
