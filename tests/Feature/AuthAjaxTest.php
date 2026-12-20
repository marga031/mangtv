<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthAjaxTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('users');
        Schema::dropIfExists('customers');
        Schema::create('customers', function (Blueprint $table): void {
            $table->increments('customer_id');
            $table->string('full_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->increments('user_id');
            $table->string('full_name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('password');
            $table->string('role');
            $table->string('status')->default('active');
            $table->unsignedInteger('customer_id')->nullable();
            $table->timestamps();
        });
    }

    public function test_wrong_login_returns_generic_json_error_without_authenticating(): void
    {
        User::create(['full_name' => 'Customer User',            'email' => 'customer@example.test',            'password' => 'correct-password',            'role' => 'customer',            'status' => 'active']);
        $this->postJson(route('login.store'), ['email' => 'customer@example.test',            'password' => 'incorrect-password'])->assertUnprocessable()->assertJsonPath('message', 'These credentials do not match an active account.');
        $this->assertGuest();
    }

    public function test_successful_login_returns_role_dashboard_and_authenticates(): void
    {
        $owner = User::create(['full_name' => 'Owner User',            'email' => 'owner@example.test',            'password' => 'correct-password',            'role' => 'owner',            'status' => 'active']);
        $this->postJson(route('login.store'), ['email' => 'owner@example.test',            'password' => 'correct-password'])->assertOk()->assertJsonPath('redirect', route('owner.dashboard'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_legacy_plain_text_password_can_login_and_is_upgraded(): void
    {
        $userId = DB::table('users')->insertGetId(['full_name' => 'Legacy Customer',            'email' => 'legacy@example.test',            'password' => 'legacy-password',            'role' => 'customer',            'status' => 'active',            'created_at' => now(),            'updated_at' => now()]);
        $this->postJson(route('login.store'), ['email' => 'legacy@example.test',            'password' => 'legacy-password'])->assertOk()->assertJsonPath('redirect', route('customer.dashboard'));
        $this->assertAuthenticated();
        $this->assertTrue(Hash::check('legacy-password', DB::table('users')->where('user_id', $userId)->value('password')));
    }

    public function test_successful_staff_login_returns_staff_dashboard(): void
    {
        User::create(['full_name' => 'Staff User',            'email' => 'staff@example.test',            'password' => 'correct-password',            'role' => 'staff',            'status' => 'active']);
        $this->postJson(route('login.store'), ['email' => 'staff@example.test',            'password' => 'correct-password'])->assertOk()->assertJsonPath('redirect', route('staff.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_registration_returns_dashboard_and_duplicate_email_is_validation_error(): void
    {
        $registration = ['full_name' => 'New Customer',            'email' => 'new@example.test',            'phone' => '09170000000',            'password' => 'customer-password',            'password_confirmation' => 'customer-password',            'terms' => '1'];
        $this->postJson(route('register.store'), $registration)->assertCreated()->assertJsonPath('redirect', route('customer.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'new@example.test',            'role' => 'customer']);
        $this->assertTrue(Hash::check('customer-password', User::where('email', 'new@example.test')->firstOrFail()->password));
        auth()->logout();
        $this->postJson(route('register.store'), $registration)->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_registration_requires_terms_agreement(): void
    {
        $this->postJson(route('register.store'), [
            'full_name' => 'Terms Customer',
            'email' => 'terms@example.test',
            'phone' => '09170000001',
            'password' => 'customer-password',
            'password_confirmation' => 'customer-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('terms');

        $this->assertGuest();
    }

    public function test_terms_are_shown_in_registration_dialog_without_a_separate_page(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('termsDialog')
            ->assertSee('Terms and Conditions')
            ->assertSee('Reservations')
            ->assertSee('Customer responsibilities');

        $this->get('/terms')->assertNotFound();
    }

    public function test_protected_pages_and_ajax_endpoints_require_a_valid_session(): void
    {
        foreach ([
            route('customer.dashboard'),
            route('owner.dashboard'),
            route('staff.dashboard'),
            route('owner.payments.index'),
            route('staff.customers.index'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('home'));
        }

        $this->getJson(route('customer.reservations.availability', [
            'date' => today()->toDateString(),
        ]))->assertUnauthorized();

        $customer = User::create([
            'full_name' => 'Session Customer',
            'email' => 'session-customer@example.test',
            'password' => 'customer-password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $this->actingAs($customer);
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $this->get(route('customer.dashboard'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_deactivated_account_is_logged_out_on_its_next_request(): void
    {
        $user = User::create([
            'full_name' => 'Inactive Staff',
            'email' => 'inactive-staff@example.test',
            'password' => 'staff-password',
            'role' => 'staff',
            'status' => 'inactive',
        ]);

        $this->actingAs($user)
            ->get(route('staff.dashboard'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->get(route('staff.dashboard'))->assertRedirect(route('home'));
        $this->getJson(route('customer.reservations.availability', [
            'date' => today()->toDateString(),
        ]))->assertUnauthorized();
    }

    public function test_logout_invalidates_session_and_protected_pages_stay_unavailable(): void
    {
        $user = User::create([
            'full_name' => 'Logout Customer',
            'email' => 'logout-customer@example.test',
            'password' => 'customer-password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $this->actingAs($user)->withSession(['private_value' => 'sensitive']);
        $previousSessionId = session()->getId();
        $previousToken = session()->token();

        $this->post(route('logout'))
            ->assertRedirect(route('home'))
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private');

        $this->assertGuest();
        $this->assertNotSame($previousSessionId, session()->getId());
        $this->assertNotSame($previousToken, session()->token());
        $this->assertFalse(session()->has('private_value'));

        // A second tab making a new request with the logged-out cookie remains unauthenticated.
        $this->get(route('customer.dashboard'))->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
