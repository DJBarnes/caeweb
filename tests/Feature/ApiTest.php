<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Models\Item;
use App\Models\Order;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

/**
 * The JSON APIs, against the demo data. admin1 can use everything;
 * attendant1 can't use User Admin or change staff schedules.
 */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function as(string $username): static
    {
        return $this->actingAs(User::where('username', $username)->firstOrFail());
    }

    private function nobody(): User
    {
        return User::forceCreate(['username' => 'nobody', 'fullname' => 'No Access', 'position_id' => 1,
            'email' => '', 'phone' => '', 'schedule_color' => '#000000', 'password' => 'irrelevant']);
    }

    // ---- Logins and permissions ---------------------------------------------

    public function test_guests_get_the_login_page_and_no_data(): void
    {
        $this->get('/')->assertRedirect('login');
        $this->getJson('inventory/api/items')->assertUnauthorized();
        $this->getJson('useradmin/api/users')->assertUnauthorized();
    }

    public function test_a_demo_user_can_log_in(): void
    {
        $this->post('login', ['username' => 'admin1', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_a_wrong_password_is_refused_and_rate_limited(): void
    {
        $this->post('login', ['username' => 'admin1', 'password' => 'nope'])->assertSessionHas('flash_error');
        foreach (range(1, 4) as $attempt) {
            $this->post('login', ['username' => 'admin1', 'password' => 'nope']);
        }
        $this->post('login', ['username' => 'admin1', 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_each_api_needs_its_permission(): void
    {
        $this->actingAs($this->nobody());

        foreach (['roomschedule/api/classroom', 'avlog/api/avlog?room=C-122', 'inventory/api/items',
            'employee/api/usershifts', 'useradmin/api/users'] as $url) {
            $this->getJson($url)->assertForbidden();
        }
    }

    public function test_attendants_cannot_use_user_admin_or_change_staff_schedules(): void
    {
        $this->as('attendant1');
        $this->getJson('useradmin/api/users')->assertForbidden();
        $this->getJson('employee/api/attendantschedule?start=2030-01-06&end=2030-01-13')->assertOk();
        $this->postJson('employee/api/attendantschedule', $this->staffShift(1))->assertForbidden();
    }

    // ---- Room schedule --------------------------------------------------------

    public function test_room_events_can_be_listed_added_changed_and_deleted(): void
    {
        $this->as('attendant1');
        $this->getJson('roomschedule/api/classroom/rooms')->assertOk()->assertJsonFragment(['name' => 'C-122']);
        // The demo data has a Monday, Wednesday and Friday lecture in C-122.
        $monday = Date::now()->startOfWeek()->addWeek()->toDateString();
        $this->getJson("roomschedule/api/classroom?start={$monday}&end={$monday}T23:59:59")->assertOk()->assertJsonFragment(['Title' => 'CS 1110 Lecture']);
        $this->getJson('roomschedule/api/classroom')->assertUnprocessable();

        $id = $this->postJson('roomschedule/api/classroom', [
            'RoomId' => 1, 'Title' => 'CS 1110 lab', 'Start' => '2026-12-14T09:00:00', 'End' => '2026-12-14T10:15:00',
            'RecurrenceRule' => 'FREQ=WEEKLY;BYDAY=MO,WE',
        ])->assertCreated()->json('id');

        $this->putJson("roomschedule/api/classroom/{$id}", [
            'RoomId' => 1, 'Title' => 'Renamed', 'Start' => '2026-12-14T09:30:00', 'End' => '2026-12-14T10:45:00',
        ])->assertOk()->assertJsonFragment(['Title' => 'Renamed', 'Start' => '2026-12-14 09:30:00', 'RecurrenceRule' => '']);

        $this->deleteJson("roomschedule/api/classroom/{$id}")->assertNoContent();
        $this->assertNull(CalendarEvent::in('classrooms')->find($id));
    }

    public function test_times_with_a_time_zone_are_stored_as_eastern_wall_clock_time(): void
    {
        $this->as('attendant1');

        // 14:00 UTC is 09:00 Eastern in winter (EST) and 10:00 in summer (EDT).
        $winter = $this->postJson('roomschedule/api/classroom', ['RoomId' => 1, 'Title' => 'W', 'Start' => '2026-12-14T14:00:00Z', 'End' => '2026-12-14T15:00:00Z']);
        $summer = $this->postJson('roomschedule/api/classroom', ['RoomId' => 1, 'Title' => 'S', 'Start' => '2026-07-13T14:00:00Z', 'End' => '2026-07-13T15:00:00Z']);

        $this->assertSame('2026-12-14 09:00:00', $winter->json('Start'));
        $this->assertSame('2026-07-13 10:00:00', $summer->json('Start'));
    }

    public function test_shifts_can_end_after_midnight_but_room_bookings_cannot(): void
    {
        $this->as('admin1');
        $this->postJson('employee/api/attendantschedule', ['Employee' => 1, 'Title' => '', 'Start' => '2030-01-07T22:00:00', 'End' => '2030-01-08T01:30:00'])
            ->assertCreated()->assertJsonFragment(['End' => '2030-01-08 01:30:00']);
        $this->postJson('employee/api/attendantschedule', ['Employee' => 1, 'Title' => '', 'Start' => '2030-01-07T22:00:00', 'End' => '2030-01-09T01:30:00'])
            ->assertUnprocessable();
        $this->postJson('roomschedule/api/classroom', ['RoomId' => 1, 'Title' => 'Late', 'Start' => '2030-01-07T22:00:00', 'End' => '2030-01-08T01:30:00'])
            ->assertUnprocessable();
    }

    /** The entries for one title in a calendar's listing. */
    private function listing(string $url, string $start, string $end, string $title): array
    {
        $entries = $this->getJson("{$url}?start={$start}&end={$end}")->assertOk()->json();

        return array_values(array_filter($entries, fn ($entry) => $entry['Title'] === $title));
    }

    public function test_the_listing_expands_repeating_events_into_occurrences(): void
    {
        $this->as('attendant1');
        $this->postJson('roomschedule/api/classroom', ['RoomId' => 2, 'Title' => 'Lab', 'Start' => '2030-01-07T09:00:00', 'End' => '2030-01-07T10:00:00',
            'RecurrenceRule' => 'FREQ=WEEKLY;BYDAY=MO,WE;COUNT=3'])->assertCreated();

        $lab = $this->listing('roomschedule/api/classroom', '2030-01-06', '2030-01-20', 'Lab');
        $this->assertSame(['2030-01-07 09:00:00', '2030-01-09 09:00:00', '2030-01-14 09:00:00'], array_column($lab, 'Start'));
        $this->assertSame(['20300107T090000', '20300109T090000', '20300114T090000'], array_column($lab, 'occurrence'));
        $this->assertSame('2030-01-07 09:00:00', $lab[2]['SeriesStart']);

        // A range given with a time zone, as the calendar sends it.
        $this->assertCount(1, $this->listing('roomschedule/api/classroom', '2030-01-09T00:00:00-05:00', '2030-01-10T00:00:00-05:00', 'Lab'));
        // At most two months at a time.
        $this->getJson('roomschedule/api/classroom?start=2030-01-01&end=2030-06-01')->assertUnprocessable();
    }

    public function test_one_occurrence_can_be_changed_or_deleted_on_its_own(): void
    {
        $this->as('attendant1');
        $id = $this->postJson('roomschedule/api/classroom', ['RoomId' => 2, 'Title' => 'Lab', 'Start' => '2030-01-07T09:00:00', 'End' => '2030-01-07T10:00:00',
            'RecurrenceRule' => 'FREQ=WEEKLY;BYDAY=MO'])->json('id');

        // Move Jan 14 to 11:00 in another room, and delete Jan 21.
        $this->postJson('roomschedule/api/classroom?occurrence=20300114T090000', ['RoomId' => 3, 'Title' => 'Lab', 'Start' => '2030-01-14T11:00:00',
            'End' => '2030-01-14T12:00:00', 'RecurrenceId' => (string) $id, 'RecurrenceRule' => 'FREQ=WEEKLY;BYDAY=MO'])
            ->assertCreated()->assertJsonFragment(['RecurrenceRule' => '', 'RecurrenceId' => (string) $id]);
        $this->deleteJson("roomschedule/api/classroom/{$id}?occurrence=2030-01-21T09:00:00")->assertNoContent();

        $lab = $this->listing('roomschedule/api/classroom', '2030-01-06', '2030-01-29', 'Lab');
        $this->assertSame(['2030-01-07 09:00:00', '2030-01-14 11:00:00', '2030-01-28 09:00:00'], array_column($lab, 'Start'));
        $this->assertSame([2, 3, 2], array_column($lab, 'RoomId'));

        // Moving the whole series to 10:00 keeps those two weeks skipped.
        $series = CalendarEvent::in('classrooms')->find($id);
        $this->putJson("roomschedule/api/classroom/{$id}", ['RoomId' => 2, 'Title' => 'Lab', 'Start' => '2030-01-07T10:00:00', 'End' => '2030-01-07T11:00:00',
            'RecurrenceRule' => 'FREQ=WEEKLY;BYDAY=MO', 'RecurrenceException' => $series->RecurrenceException])->assertOk();
        $lab = $this->listing('roomschedule/api/classroom', '2030-01-06', '2030-01-29', 'Lab');
        $this->assertSame(['2030-01-07 10:00:00', '2030-01-14 11:00:00', '2030-01-28 10:00:00'], array_column($lab, 'Start'));

        // Deleting the series deletes the moved occurrence too.
        $this->deleteJson("roomschedule/api/classroom/{$id}")->assertNoContent();
        $this->assertSame([], $this->listing('roomschedule/api/classroom', '2030-01-06', '2030-01-29', 'Lab'));
    }

    public function test_overnight_shifts_keep_their_times_across_daylight_saving(): void
    {
        $this->as('admin1');
        // Fridays 22:00-02:00. Daylight saving time ends on Sunday, November 3, 2030.
        $this->postJson('employee/api/programmerschedule', ['Employee' => 5, 'Title' => 'Night', 'Start' => '2030-10-25T22:00:00',
            'End' => '2030-10-26T02:00:00', 'RecurrenceRule' => 'FREQ=WEEKLY;BYDAY=FR'])->assertCreated();

        $night = $this->listing('employee/api/programmerschedule', '2030-10-21', '2030-11-12', 'Night');
        $this->assertSame(['2030-10-25 22:00:00', '2030-11-01 22:00:00', '2030-11-08 22:00:00'], array_column($night, 'Start'));
        $this->assertSame(['2030-10-26 02:00:00', '2030-11-02 02:00:00', '2030-11-09 02:00:00'], array_column($night, 'End'));

        // A shift that started the evening before still shows on the morning it ends.
        $this->assertCount(1, $this->listing('employee/api/programmerschedule', '2030-11-02T00:00:00', '2030-11-03T00:00:00', 'Night'));
    }

    public function test_bad_events_are_refused(): void
    {
        $this->as('attendant1');
        // Ends before it starts.
        $this->postJson('roomschedule/api/classroom', ['RoomId' => 1, 'Title' => 'X', 'Start' => '2026-12-14T10:00:00', 'End' => '2026-12-14T09:00:00'])->assertUnprocessable();
        // Room 23 is a breakout room, not a classroom.
        $this->postJson('roomschedule/api/classroom', ['RoomId' => 23, 'Title' => 'X', 'Start' => '2026-12-14T09:00:00', 'End' => '2026-12-14T10:00:00'])->assertUnprocessable();
        // Not a recurrence rule.
        $this->postJson('roomschedule/api/classroom', ['RoomId' => 1, 'Title' => 'X', 'Start' => '2026-12-14T09:00:00', 'End' => '2026-12-14T10:00:00', 'RecurrenceRule' => '<script>'])->assertUnprocessable();
    }

    // ---- Kiosk ------------------------------------------------------------------

    /** The kiosk feed's entries for one title (the demo data has other bookings in C-122). */
    private function kiosk(string $query, string $title): array
    {
        $events = $this->getJson("roomschedule/api/kiosk?{$query}")->assertOk()->json();

        return array_values(array_filter($events, fn ($event) => $event['title'] === $title));
    }

    public function test_the_kiosk_feed_is_public_and_expands_repeating_events(): void
    {
        CalendarEvent::in('classrooms')->create([
            'RoomId' => 1, 'Title' => 'Weekly lab', 'Start' => '2026-12-07 09:00:00', 'End' => '2026-12-07 10:00:00',
            // Every Monday, but not on Dec 14.
            'RecurrenceRule' => 'FREQ=WEEKLY;BYDAY=MO', 'RecurrenceException' => '20261214T140000Z',
        ]);

        $events = $this->kiosk('room=C-122&startdate=2026-12-07&enddate=2026-12-29', 'Weekly lab');

        $this->assertSame(['2026-12-07 09:00:00', '2026-12-21 09:00:00', '2026-12-28 09:00:00'], array_column($events, 'start'));
        $this->assertSame('C-122', $events[0]['room']);
    }

    public function test_repeating_events_keep_their_eastern_time_across_daylight_saving(): void
    {
        CalendarEvent::in('classrooms')->create([
            'RoomId' => 1, 'Title' => 'Weekly', 'Start' => '2026-10-26 09:00:00', 'End' => '2026-10-26 10:00:00',
            'RecurrenceRule' => 'FREQ=WEEKLY;BYDAY=MO',
        ]);

        // Daylight saving time ends on November 1, 2026.
        $events = $this->kiosk('room=C-122&startdate=2026-10-26&enddate=2026-11-03', 'Weekly');

        $this->assertSame(['2026-10-26 09:00:00', '2026-11-02 09:00:00'], array_column($events, 'start'));
    }

    // ---- Staff schedules and hours ------------------------------------------

    private function staffShift(int $employee): array
    {
        return ['Employee' => $employee, 'Title' => 'Front desk', 'Start' => '2026-12-14T08:00:00', 'End' => '2026-12-14T12:00:00'];
    }

    public function test_staff_schedules_can_be_changed_with_permission(): void
    {
        $this->as('admin1');
        $this->getJson('employee/api/attendantscheduleinfo')->assertOk()->assertJsonCount(2)->assertJsonMissingPath('0.password');

        $id = $this->postJson('employee/api/attendantschedule', $this->staffShift(1))->assertCreated()->json('id');
        $this->putJson("employee/api/attendantschedule/{$id}", ['Title' => 'Lab'] + $this->staffShift(2))->assertOk();
        $this->deleteJson("employee/api/attendantschedule/{$id}")->assertNoContent();

        // admin1 is not an attendant.
        $this->postJson('employee/api/attendantschedule', $this->staffShift(3))->assertUnprocessable();
    }

    public function test_clocking_in_and_out_records_a_shift(): void
    {
        Date::setTestNow('2026-12-14 08:00:00');
        $this->as('attendant1');

        $shift = $this->postJson('employee/api/usershift')->assertOk()->assertJsonFragment(['timeRec' => 'N/A'])->json();

        Date::setTestNow('2026-12-14 12:30:00');
        $this->putJson('employee/api/usershift', ['id' => $shift['id']])->assertOk()->assertJsonFragment(['timeRec' => '04:30']);

        $this->getJson('employee/api/usershifts?start=2026-12-14&end=2026-12-14')->assertJsonCount(1);
    }

    public function test_you_cannot_clock_out_someone_elses_shift(): void
    {
        $theirs = Shift::create(['eid' => 2, 'clockIn' => '2026-12-14 08:00:00']);
        $this->as('attendant1')->putJson('employee/api/usershift', ['id' => $theirs->id])->assertNotFound();
    }

    public function test_the_pay_period_is_two_weeks_from_an_even_week(): void
    {
        Date::setTestNow('2026-12-16'); // Wednesday of ISO week 51 (odd)
        $this->as('attendant1')->getJson('employee/api/payperiod')->assertExactJson(['start' => '12/07/2026', 'end' => '12/20/2026']);
    }

    public function test_the_timesheet_tab_is_not_offered(): void
    {
        $this->as('admin1')->getJson('employee/api/viewabletabs')->assertJsonMissing(['tab' => 'timesheet']);
    }

    // ---- A/V log, inventory, orders ------------------------------------------

    public function test_av_log_notes_are_saved_with_the_users_name(): void
    {
        $this->as('attendant1')->postJson('avlog/api/avlog', ['room_name' => 'C-122', 'message' => 'Projector bulb out'])
            ->assertCreated()->assertJsonFragment(['username' => 'Attendant1 Sample']);
        $this->getJson('avlog/api/avlog?room=C-122')->assertJsonFragment(['message' => 'Projector bulb out']);
    }

    public function test_inventory_items_can_be_added_adjusted_and_hidden(): void
    {
        $this->as('attendant1');
        $item = $this->postJson('inventory/api/items', ['name' => 'Toner', 'vendor_id' => 1, 'quantity' => 4, 'email_threshold' => 1])
            ->assertCreated()->assertJsonFragment(['vendor_name' => 'Office Depot'])->json();

        $this->putJson("inventory/api/items/{$item['id']}", ['name' => 'Toner', 'vendor_id' => 1, 'email_threshold' => 1, 'adjustmentQty' => -10])
            ->assertJsonFragment(['quantity' => 0]);

        $this->deleteJson("inventory/api/items/{$item['id']}")->assertOk();
        $this->getJson('inventory/api/items')->assertJsonMissing(['name' => 'Toner']);
        $this->assertFalse(Item::find($item['id'])->active);
    }

    public function test_orders_can_be_placed_and_closed(): void
    {
        $this->as('attendant1');
        $order = $this->postJson('inventory/api/orders', ['vendor_id' => 1, 'items' => [['item_id' => 1, 'order_qty' => 3], ['item_id' => 2, 'order_qty' => 1]]])
            ->assertCreated()->assertJsonFragment(['open' => 'yes', 'item_count' => 2])->json();

        $this->putJson("inventory/api/orders/{$order['id']}", ['status' => 0])->assertJsonFragment(['open' => 'no']);
        $this->assertSame(Order::CLOSED, Order::find($order['id'])->status);
        $this->getJson('inventory/api/orders')->assertJsonPath('0.id', $order['id']);
    }

    // ---- User admin -------------------------------------------------------------

    public function test_users_can_be_added_changed_and_deleted(): void
    {
        $this->as('admin1');
        $this->getJson('useradmin/api/users')->assertOk()->assertJsonCount(8)->assertJsonMissingPath('0.password');

        $id = $this->postJson('useradmin/api/users', ['username' => 'newbie', 'fullname' => 'New Person', 'position_id' => 1, 'password' => 'longenough', 'acc_room' => true])
            ->assertCreated()->json('id');
        $this->putJson("useradmin/api/users/{$id}", ['username' => 'newbie', 'fullname' => 'Renamed', 'position_id' => 3, 'acc_inv' => true])
            ->assertJsonFragment(['fullname' => 'Renamed', 'acc_inv' => true, 'acc_room' => false]);

        $this->post('logout');
        $this->post('login', ['username' => 'newbie', 'password' => 'longenough']);
        $this->assertAuthenticated();

        $this->as('admin1')->deleteJson("useradmin/api/users/{$id}")->assertNoContent();
    }

    public function test_admins_cannot_lock_themselves_out(): void
    {
        $this->as('admin1');
        $this->deleteJson('useradmin/api/users/3')->assertUnprocessable();
        $this->putJson('useradmin/api/users/3', ['username' => 'admin1', 'fullname' => 'A', 'position_id' => 2, 'acc_useradm' => false])->assertUnprocessable();
    }

    public function test_users_with_shifts_cannot_be_deleted(): void
    {
        // admin1 (id 3) has shifts in the demo data.
        $this->as('admin2')->deleteJson('useradmin/api/users/3')->assertUnprocessable();
    }
}
