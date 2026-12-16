<?php

namespace Tests\Feature;

use App\Gym\Gym;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_enrollment_payments_and_two_check_in_methods(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
        $owner = User::factory()->create(['role' => 'admin']);
        $this->actingAs($owner);
        $this->get(route('home'))->assertOk()->assertSee('Gym overview');
        $this->post(route('plans.store'), ['name' => 'Monthly', 'days' => 30, 'price' => 2500])->assertRedirect();
        $plan = DB::table('plans')->value('id');
        $day = Gym::today()->toDateString();
        $this->post(route('members.store'), [
            'name' => 'Example Member', 'email' => 'member@example.test', 'plan_id' => $plan,
            'starts_on' => $day, 'weight' => 75, 'waist' => 81,
        ])->assertRedirect(route('members'));
        $member = DB::table('members')->first();
        $this->assertDatabaseHas('measurements', ['member_id' => $member->id, 'weight' => 75]);
        $this->post(route('payments.store'), [
            'member_id' => $member->id, 'amount' => 2500, 'method' => 'Cash', 'paid_on' => $day,
        ])->assertRedirect();
        $this->assertDatabaseHas('ledger', ['amount' => 250000, 'kind' => 'income']);
        $this->postJson(route('kiosk.qr'), ['qr_payload' => 'GYM-CHECKIN:1:'.$member->code])
            ->assertOk()->assertJson(['ok' => true, 'message' => 'You’re checked in.']);
        $this->post(route('kiosk.id'), ['member_code' => Gym::displayCode($member->code)])
            ->assertSessionHas('notice', 'You’re already checked in today.');
        $this->assertDatabaseCount('visits', 1);
        $this->get(route('reports'))->assertOk()->assertSee('PKR 2,500.00');
    }

    public function test_members_see_their_statement_and_trainers_only_see_permitted_tools(): void
    {
        $day = Gym::today();
        $plan = DB::table('plans')->insertGetId(['name' => 'Monthly', 'days' => 30, 'price' => 0]);
        $member = DB::table('members')->insertGetId([
            'name' => 'Example Member', 'email' => 'member@example.test', 'plan_id' => $plan,
            'starts_on' => $day->toDateString(), 'ends_on' => $day->copy()->addDays(29)->toDateString(), 'code' => Gym::code(),
        ]);
        DB::table('measurements')->insert([
            'member_id' => $member, 'month' => $day->copy()->startOfMonth()->toDateString(),
            'measured_on' => $day->toDateString(), 'weight' => 75, 'waist' => 81,
        ]);
        $trainer = User::factory()->create(['role' => 'trainer', 'permissions' => ['training']]);
        $portal = User::factory()->create(['role' => 'member', 'member_id' => $member, 'permissions' => ['progress', 'schedule']]);

        $this->actingAs($portal);
        $this->get(route('home'))->assertOk()->assertSee('Monthly measurement trends');
        $this->get(route('members'))->assertForbidden();
        $this->get(route('member.progress', 'pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->post(route('training.store'), [
            'day' => $day->toDateString(), 'activity' => 'Badminton', 'trainer_id' => $trainer->id,
        ])->assertRedirect();

        $this->flushSession()->actingAs($trainer);
        $this->get(route('training'))->assertOk()->assertSee('Badminton');
        $this->get(route('accounts'))->assertForbidden();
        $this->get(route('member.progress', 'pdf'))->assertForbidden();
    }
}
