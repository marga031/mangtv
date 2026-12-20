<?php

namespace Tests\Feature;

use App\Mail\PaymentReceipt;
use App\Mail\ReservationConfirmed;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwnerStaffDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $t): void {
            $t->increments('user_id');
            $t->string('full_name');
            $t->string('email')->unique();
            $t->string('phone')->nullable();
            $t->string('password');
            $t->string('role');
            $t->string('status')->default('active');
            $t->unsignedInteger('customer_id')->nullable();
            $t->timestamps();
        });
        Schema::create('customers', function (Blueprint $t): void {
            $t->increments('customer_id');
            $t->string('full_name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->text('address')->nullable();
            $t->string('profile_picture_path')->nullable();
            $t->timestamps();
        });
        Schema::create('reservation_slots', function (Blueprint $t): void {
            $t->increments('slot_id');
            $t->date('slot_date')->nullable();
            $t->time('start_time')->nullable();
            $t->time('end_time')->nullable();
            $t->integer('capacity')->default(5);
            $t->integer('reserved_count')->default(0);
            $t->string('status')->default('available');
            $t->timestamps();
        });
        Schema::create('reservations', function (Blueprint $t): void {
            $t->increments('reservation_id');
            $t->integer('customer_id')->nullable();
            $t->integer('slot_id')->nullable();
            $t->string('reservation_code');
            $t->dateTime('reservation_date')->nullable();
            $t->date('slot_date')->nullable();
            $t->unsignedTinyInteger('slot_number')->nullable();
            $t->unsignedBigInteger('service_id')->nullable();
            $t->string('service_name_snapshot')->nullable();
            $t->string('laundry_type')->nullable();
            $t->decimal('weight_kg', 8, 2)->nullable();
            $t->decimal('service_price', 10, 2)->nullable();
            $t->decimal('rush_charge', 10, 2)->default(0);
            $t->decimal('total_price', 10, 2)->nullable();
            $t->text('notes')->nullable();
            $t->string('status');
            $t->string('cancellation_reason')->nullable();
            $t->dateTime('cancelled_at')->nullable();
            $t->dateTime('completed_at')->nullable();
            $t->timestamps();
            $t->unique(['slot_date', 'slot_number']);
        });
        Schema::create('reservation_days', function (Blueprint $t): void {
            $t->date('reservation_date')->primary();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('record_archives', function (Blueprint $t): void {
            $t->bigIncrements('archive_id');
            $t->string('source_table', 64);
            $t->string('source_key_column', 64);
            $t->string('source_key', 128);
            $t->text('record_data');
            $t->unsignedBigInteger('archived_by')->nullable();
            $t->timestamp('archived_at')->nullable();
            $t->dateTime('expires_at');
        });
        Schema::create('payments', function (Blueprint $t): void {
            $t->increments('payment_id');
            $t->integer('reservation_id');
            $t->string('payment_reference')->nullable();
            $t->string('payment_type')->nullable();
            $t->string('payment_method')->nullable();
            $t->decimal('amount', 10, 2);
            $t->string('payment_status');
            $t->dateTime('paid_at')->nullable();
            $t->integer('received_by')->nullable();
            $t->text('notes')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('activity_logs', function (Blueprint $t): void {
            $t->increments('id');
            $t->integer('user_id')->nullable();
            $t->string('action');
            $t->text('details')->nullable();
            $t->string('ip_address')->nullable();
            $t->timestamps();
        });
        Schema::create('services', function (Blueprint $t): void {
            $t->increments('service_id');
            $t->string('service_name');
            $t->text('description')->nullable();
            $t->string('pricing_method');
            $t->decimal('price', 10, 2);
            $t->string('service_type')->default('other');
            $t->decimal('price_8_to_8_5', 10, 2)->nullable();
            $t->boolean('is_special_service')->default(false);
            $t->string('status');
            $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t): void {
            $t->increments('notification_id');
            $t->integer('customer_id');
            $t->integer('reservation_id')->nullable();
            $t->string('notification_type');
            $t->string('recipient_email')->nullable();
            $t->string('subject');
            $t->text('message');
            $t->string('status');
            $t->dateTime('sent_at')->nullable();
            $t->dateTime('read_at')->nullable();
            $t->timestamps();
        });
        Schema::create('expenses', function (Blueprint $t): void {
            $t->increments('expense_id');
            $t->date('expense_date');
            $t->string('category');
            $t->string('description');
            $t->decimal('amount', 10, 2);
            $t->integer('recorded_by');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('shop_settings', function (Blueprint $t): void {
            $t->increments('id');
            $t->string('shop_name');
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->text('address')->nullable();
            $t->text('operating_hours')->nullable();
            $t->integer('updated_by')->nullable();
            $t->timestamps();
        });
    }

    public function test_customer_profile_toolbar_is_visible_across_all_sections(): void
    {
        $customerId = DB::table('customers')->insertGetId([
            'full_name' => 'Marga Santos',
            'email' => 'profile-sections@example.test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = User::create([
            'full_name' => 'Marga Santos',
            'email' => 'profile-sections@example.test',
            'password' => 'password-123',
            'role' => 'customer',
            'status' => 'active',
            'customer_id' => $customerId,
        ]);
        DB::table('customers')->where('customer_id', $customerId)->update([
            'profile_picture_path' => 'customer-profiles/'.$customerId.'/avatar.jpg',
        ]);

        $this->actingAs($user);
        $sections = [
            route('customer.dashboard'),
            route('customer.reservations.index'),
            route('customer.reservations.create'),
            route('customer.payments.index'),
            route('customer.notifications.index'),
            route('customer.settings'),
        ];

        foreach ($sections as $section) {
            $this->get($section)
                ->assertOk()
                ->assertSee('class="toolbar-profile"', false)
                ->assertSee('class="toolbar-profile-picture"', false)
                ->assertSee(route('customer.profile-picture'), false)
                ->assertSee('Marga Santos');
        }

        DB::table('customers')->where('customer_id', $customerId)->update([
            'profile_picture_path' => null,
        ]);
        $user->unsetRelation('customer');
        $this->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('class="toolbar-profile-picture toolbar-profile-initials"', false)
            ->assertSee('MS');
    }

    public function test_owner_and_staff_have_separate_pages_and_server_enforced_permissions(): void
    {
        $owner = User::create(['full_name' => 'Owner User', 'email' => 'owner@example.test', 'password' => 'password-123', 'role' => 'owner', 'status' => 'active']);
        $staff = User::create(['full_name' => 'Staff User', 'email' => 'staff@example.test', 'password' => 'password-123', 'role' => 'staff', 'status' => 'active']);
        $customerUser = User::create(['full_name' => 'Customer User', 'email' => 'customer-user@example.test', 'password' => 'password-123', 'role' => 'customer', 'status' => 'active']);
        DB::table('customers')->insert(['customer_id' => 1, 'full_name' => 'Laundry Customer', 'email' => 'customer@example.test', 'phone' => '09170000000', 'created_at' => now(), 'updated_at' => now()]);
        $customerUser->customer_id = 1;
        $customerUser->save();
        DB::table('reservations')->insert(['customer_id' => 1, 'reservation_code' => 'RES-TEST', 'reservation_date' => today()->toDateString(), 'laundry_type' => 'Everyday clothes', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($customerUser)->get(route('customer.dashboard'))->assertOk()->assertSee('RES-TEST')->assertSee('Laundry Customer')->assertSee('LC')->assertSee('session-revalidation.js')->assertDontSee('My Orders')->assertDontSee('LND-TEST');
        $this->get(route('customer.reservations.index'))->assertOk()->assertSee('RES-TEST')->assertSee('id="reservation-modal-form"', false);
        $this->get('/customer/orders')->assertNotFound();
        Storage::fake('local');
        $picture = UploadedFile::fake()->createWithContent('customer.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII='));
        $this->post(route('customer.profile-picture.update'), ['profile_picture' => $picture])->assertRedirect();
        $picturePath = DB::table('customers')->where('customer_id', 1)->value('profile_picture_path');
        $this->assertNotEmpty($picturePath);
        Storage::disk('local')->assertExists($picturePath);
        $this->get(route('customer.profile-picture'))->assertOk();
        $this->actingAs($customerUser)->get(route('customer.dashboard'))->assertOk()->assertSee(route('customer.profile-picture'));
        DB::table('customers')->insert(['customer_id' => 2, 'full_name' => 'Other Customer', 'email' => 'other@example.test', 'created_at' => now(), 'updated_at' => now()]);
        $otherCustomerUser = User::create(['full_name' => 'Other Customer', 'email' => 'other-user@example.test', 'password' => 'password-123', 'role' => 'customer', 'status' => 'active', 'customer_id' => 2]);
        DB::table('customers')->where('customer_id', 2)->update(['profile_picture_path' => $picturePath]);
        $this->actingAs($otherCustomerUser)->get(route('customer.profile-picture'))->assertNotFound();
        $this->actingAs($customerUser);
        $replacementPicture = UploadedFile::fake()->createWithContent('replacement.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII='));
        $this->post(route('customer.profile-picture.update'), ['profile_picture' => $replacementPicture])->assertRedirect();
        $replacementPath = DB::table('customers')->where('customer_id', 1)->value('profile_picture_path');
        $this->assertNotSame($picturePath, $replacementPath);
        Storage::disk('local')->assertMissing($picturePath);
        Storage::disk('local')->assertExists($replacementPath);
        $invalidPicture = UploadedFile::fake()->createWithContent('notes.txt', 'not an image');
        $this->post(route('customer.profile-picture.update'), ['profile_picture' => $invalidPicture])->assertSessionHasErrors('profile_picture');
        $this->assertDatabaseHas('customers', ['customer_id' => 1, 'profile_picture_path' => $replacementPath]);
        $this->actingAs($owner)->get(route('owner.dashboard'))->assertOk()->assertSee('Owner Dashboard')->assertSee('session-revalidation.js');
        $this->get(route('owner.reservations.index'))->assertOk()->assertSee('RES-TEST')->assertSee('data-swal-form-target="#update-reservation-1"', false);
        $this->get('/owner/orders')->assertNotFound();
        $this->get(route('owner.payments.index'))->assertOk()->assertSee('Record Payments');
        $this->get(route('owner.customers.index'))->assertOk()->assertSee('Laundry Customer');
        $this->get(route('owner.customers.show', 1))->assertOk()->assertSee('Reservation history');
        $this->get(route('owner.services.index'))->assertOk()->assertDontSee('Add service')->assertDontSee('create-service-form');
        $this->get(route('owner.reports.index'))->assertOk()->assertSee('data-swal-form-target="#create-expense-form"', false);
        $this->get(route('owner.expenses.index'))->assertOk();
        $this->get(route('owner.settings.edit'))->assertOk()->assertSee('data-swal-form-target="#shop-settings-form"', false);
        $this->get(route('owner.team.index'))->assertOk()->assertSee('Create a staff account')->assertSee('data-swal-form-target="#create-staff-form"', false);
        $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk()->assertSee('Daily Operations')->assertSee('session-revalidation.js');
        $this->get(route('staff.reservations.index'))->assertOk();
        $this->get('/staff/orders')->assertNotFound();
        $this->get(route('staff.payments.index'))->assertOk()->assertSee('Record Payments');
        $this->get(route('staff.customers.index'))->assertOk();
        $this->get(route('staff.customers.show', 1))->assertOk();
        $this->get(route('owner.settings.edit'))->assertForbidden();
        $this->get(route('owner.services.index'))->assertForbidden();
        $this->get(route('owner.reports.index'))->assertForbidden();
        $this->get(route('owner.expenses.index'))->assertForbidden();
        $this->get(route('owner.team.index'))->assertForbidden();
        $this->post(route('owner.payments.store', 1), ['total_price' => 10, 'amount' => 1, 'method' => 'cash'])->assertForbidden();
        $this->actingAs($customerUser)->get(route('owner.dashboard'))->assertForbidden();
        $this->get(route('staff.dashboard'))->assertForbidden();
        $this->actingAs($staff);
        DB::table('reservation_slots')->insert(['slot_id' => 1, 'slot_date' => today()->addDay()->toDateString(), 'start_time' => '09:00:00', 'capacity' => 2, 'reserved_count' => 0, 'status' => 'available']);
        $this->patch(route('staff.reservations.update', 1), ['status' => 'confirmed', 'slot_id' => 1])->assertRedirect();
        $this->assertDatabaseHas('reservations', ['reservation_id' => 1, 'status' => 'confirmed', 'slot_id' => 1]);
        $this->assertDatabaseHas('reservation_slots', ['slot_id' => 1, 'reserved_count' => 1]);
        $this->patch(route('staff.reservations.update', 1), ['status' => 'cancelled', 'cancellation_reason' => 'Customer requested cancellation'])->assertRedirect();
        $this->assertDatabaseHas('reservations', ['reservation_id' => 1, 'status' => 'cancelled', 'cancellation_reason' => 'Customer requested cancellation']);
        $this->assertDatabaseHas('reservation_slots', ['slot_id' => 1, 'reserved_count' => 0, 'status' => 'available']);
        $this->patch(route('staff.reservations.update', 1), ['status' => 'completed'])->assertRedirect();
        $this->assertNotNull(DB::table('reservations')->where('reservation_id', 1)->value('completed_at'));
        $billingServiceId = DB::table('services')->insertGetId(['service_name' => 'Billing wash', 'pricing_method' => 'fixed', 'price' => 100,            'service_type' => 'other', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('reservations')->where('reservation_id', 1)->update(['service_id' => $billingServiceId,            'service_name_snapshot' => 'Billing wash']);
        $this->get(route('staff.payments.index'))->assertOk()->assertSee('Total price')->assertSee("Customer's laundry type", false)->assertSee('Everyday clothes')->assertSee('data-swal-ajax="true"', false);
        Mail::fake();
        $billingData = ['weight_kg' => 3, 'amount' => 101, 'method' => 'cash'];
        $this->post(route('staff.payments.store', 1), $billingData)->assertSessionHasErrors('amount');
        $billingData['amount'] = 50;
        $this->post(route('staff.payments.store', 1), $billingData)->assertRedirect();
        $this->assertDatabaseHas('payments', ['reservation_id' => 1, 'amount' => 50, 'payment_status' => 'paid', 'payment_type' => 'downpayment']);
        $this->post(route('staff.payments.store', 1), ['service_id' => $billingServiceId, 'weight_kg' => 4, 'amount' => 1, 'method' => 'cash'])->assertSessionHasErrors('service_id');
        $billingData['amount'] = 50;
        $billingData['method'] = 'gcash';
        $this->actingAs($owner)->post(route('owner.payments.store', 1), $billingData)->assertRedirect();
        $this->assertDatabaseHas('payments', ['reservation_id' => 1, 'amount' => 50, 'payment_status' => 'paid', 'payment_type' => 'full_payment', 'payment_method' => 'gcash']);
        Mail::assertSent(PaymentReceipt::class, 2);
        $this->actingAs($staff)->get(route('staff.payments.index'))->assertOk()->assertSee('Paid in full');
        $this->actingAs($owner)->get(route('owner.payments.index'))->assertOk()->assertSee('Paid in full');
        $this->get(route('owner.reports.index', ['from' => today()->toDateString(), 'to' => today()->toDateString()]))->assertOk()->assertSee('100.00');
        $this->get(route('owner.reports.index', ['from' => today()->toDateString(), 'to' => today()->toDateString(), 'export' => 'csv']))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->actingAs($owner)->post(route('owner.services.store'), ['service_name' => 'Wash and fold', 'description' => 'Standard wash', 'service_type' => 'other', 'pricing_method' => 'per_kg', 'price' => 50, 'status' => 'active'])->assertRedirect();
        $this->assertDatabaseHas('services', ['service_name' => 'Wash and fold', 'price' => 50]);
        $serviceId = DB::table('services')->where('service_name', 'Wash and fold')->value('service_id');
        $this->get(route('owner.services.index'))->assertOk()->assertSee('data-swal-form-target="#edit-service-'.$serviceId.'"', false)->assertSee('Base price for up to 7 kg')->assertDontSee('Per-load price')->assertDontSee('Kg per load');
        $this->put(route('owner.services.update', $serviceId), ['service_name' => 'Wash and fold Plus', 'description' => 'Updated service', 'service_type' => 'other', 'pricing_method' => 'fixed', 'price' => 75, 'status' => 'active'])->assertRedirect();
        $this->assertDatabaseHas('services', ['service_id' => $serviceId, 'service_name' => 'Wash and fold Plus', 'price' => 75]);
        $this->delete(route('owner.services.delete', $serviceId))->assertRedirect();
        $this->assertDatabaseHas('services', ['service_id' => $serviceId, 'status' => 'inactive']);
        $this->post(route('owner.expenses.store'), ['category' => 'Supplies', 'description' => 'Detergent stock', 'amount' => 300, 'expense_date' => today()->toDateString()])->assertRedirect();
        $this->assertDatabaseHas('expenses', ['category' => 'Supplies', 'amount' => 300]);
        $this->put(route('owner.settings.update'), ['shop_name' => 'Mang TV Updated', 'hours' => ['monday' => '8:00 AM to 6:00 PM']])->assertRedirect();
        $this->assertDatabaseHas('shop_settings', ['shop_name' => 'Mang TV Updated']);
        $this->actingAs($owner)->post(route('owner.team.store'), ['full_name' => 'New Operator', 'email' => 'operator@example.test', 'phone' => '09171112222', 'role' => 'owner', 'password' => 'a-strong-password-12', 'password_confirmation' => 'a-strong-password-12'])->assertRedirect();
        $operator = User::where('email', 'operator@example.test')->firstOrFail();
        $this->assertSame('staff', $operator->role);
        $this->assertNotSame('a-strong-password-12', $operator->password);
        $this->patch(route('owner.team.status', $operator->user_id), ['status' => 'inactive'])->assertRedirect();
        $this->assertDatabaseHas('users', ['user_id' => $operator->user_id, 'status' => 'inactive']);
        $operator->refresh();
        $this->actingAs($operator)->get(route('staff.dashboard'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get(route('staff.dashboard'))->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->get(route('staff.dashboard'))->assertRedirect(route('home'));
        $this->post(route('login.store'), ['email' => 'owner@example.test', 'password' => 'password-123'])->assertRedirect(route('owner.dashboard'));
        $this->get(route('owner.dashboard'))->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private');
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->get(route('owner.dashboard'))->assertRedirect(route('home'));
        $this->post(route('login.store'), ['email' => 'staff@example.test', 'password' => 'password-123'])->assertRedirect(route('staff.dashboard'));
        $this->get(route('staff.dashboard'))->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private');
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->get(route('staff.dashboard'))->assertRedirect(route('home'));
        $this->post(route('login.store'), ['email' => 'customer-user@example.test', 'password' => 'password-123'])->assertRedirect(route('customer.dashboard'));
        $this->get(route('customer.dashboard'))->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private');
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->get(route('customer.dashboard'))->assertRedirect(route('home'));
    }

    public function test_customer_quotes_pricing_rules_and_daily_slots_consistently(): void
    {
        DB::table('customers')->insert(['customer_id' => 1, 'full_name' => 'Booking Customer', 'email' => 'booking@example.test', 'phone' => '09170000000', 'created_at' => now(), 'updated_at' => now()]);
        $customer = User::create(['full_name' => 'Booking Customer', 'email' => 'booking@example.test', 'phone' => '09170000000', 'password' => 'password-123', 'role' => 'customer', 'status' => 'active', 'customer_id' => 1]);
        $full = DB::table('services')->insertGetId(['service_name' => 'Full Service (Wash, Dry, Fold)', 'description' => 'Wash, dry, fold', 'pricing_method' => 'fixed', 'price' => 200, 'service_type' => 'full_service', 'price_8_to_8_5' => 250, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $regular = DB::table('services')->insertGetId(['service_name' => 'Regular Wash', 'description' => 'Regular wash', 'pricing_method' => 'per_kg', 'price' => 200, 'service_type' => 'other', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $self = DB::table('services')->insertGetId(['service_name' => 'Self Service', 'description' => 'No detergent or fabcon', 'pricing_method' => 'fixed', 'price' => 80, 'service_type' => 'self_service', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $linen = DB::table('services')->insertGetId(['service_name' => 'Linen', 'description' => 'Configured rate', 'pricing_method' => 'fixed', 'price' => 120, 'service_type' => 'linen', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $comforter = DB::table('services')->insertGetId(['service_name' => 'Comforter', 'description' => 'Configured rate', 'pricing_method' => 'fixed', 'price' => 150, 'service_type' => 'comforter', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('services')->insert(['service_name' => 'Rush Service', 'description' => 'Rush extra', 'pricing_method' => 'fixed', 'price' => 40, 'service_type' => 'rush', 'is_special_service' => true, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($customer);
        $this->get(route('customer.reservations.create'))->assertOk()->assertSee('Type of laundry')->assertSee('Laundry service')->assertSee('Preferred date')->assertSee('Preferred time')->assertDontSee('Laundry weight')->assertDontSee('Rush Service')->assertDontSee('Pick-up or drop-off');
        $this->get(route('customer.reservations.book'))->assertOk()->assertSee('Laundry service');
        foreach ([[6.5, 200], [7, 200], [7.5, 225], [8.2, 260], [8.5, 275]] as [$weight, $expected]) {
            $this->postJson(route('customer.reservations.quote'), ['service_id' => $full, 'weight_kg' => $weight])->assertOk()->assertJsonPath('service_price', $expected);
        }        $this->postJson(route('customer.reservations.quote'), ['service_id' => $full, 'weight_kg' => 8.8])->assertOk()->assertJsonPath('service_price', 290);
        $this->postJson(route('customer.reservations.quote'), ['service_id' => $full, 'weight_kg' => 9])->assertOk()->assertJsonPath('service_price', 300);
        $this->postJson(route('customer.reservations.quote'), ['service_id' => $regular, 'weight_kg' => 7])->assertOk()->assertJsonPath('service_price', 200);
        $this->postJson(route('customer.reservations.quote'), ['service_id' => $regular, 'weight_kg' => 9])->assertOk()->assertJsonPath('service_price', 300);
        $this->postJson(route('customer.reservations.quote'), ['service_id' => $full, 'weight_kg' => 8.2, 'rush' => 1])->assertOk()->assertJsonPath('total_price', 300);
        $this->postJson(route('customer.reservations.quote'), ['service_id' => $self, 'weight_kg' => 2])->assertOk()->assertJsonPath('total_price', 80);
        $this->postJson(route('customer.reservations.quote'), ['service_id' => $linen, 'weight_kg' => 4])->assertOk()->assertJsonPath('total_price', 120);
        $this->postJson(route('customer.reservations.quote'), ['service_id' => $comforter, 'weight_kg' => 4])->assertOk()->assertJsonPath('total_price', 150);
        $date = today()->addDay()->toDateString();
        $times = ['08:00-10:00', '10:00-12:00', '13:00-15:00', '15:00-17:00'];
        $slotIds = [];
        foreach ($times as $time) {
            [$start, $end] = explode('-', $time);
            $slotIds[] = DB::table('reservation_slots')->insertGetId(['slot_date' => $date, 'start_time' => $start.':00', 'end_time' => $end.':00',                'capacity' => 5, 'reserved_count' => 0, 'status' => 'available',                'created_at' => now(), 'updated_at' => now()]);
        }        $firstReservation = null;
        for ($i = 0; $i < 20; $i++) {
            $response = $this->post(route('customer.reservations.store'), ['laundry_type' => 'Everyday clothes', 'service_id' => $full, 'date' => $date,                'slot_id' => $slotIds[intdiv($i, 5)]]);
            $response->assertRedirect(route('customer.reservations.index'));
            if ($i === 0) {
                $firstReservation = DB::table('reservations')->orderBy('reservation_id')->first();
            }
        }        $this->assertSame('confirmed', $firstReservation->status);
        $this->getJson(route('customer.reservations.availability', ['date' => $date]))->assertOk()->assertJsonPath('remaining', 0)->assertJsonPath('full', true);
        $this->post(route('customer.reservations.store'), ['laundry_type' => 'Everyday clothes', 'service_id' => $full, 'date' => $date, 'slot_id' => $slotIds[0]])->assertSessionHasErrors(['date']);
        $this->getJson(route('customer.reservations.availability', ['date' => today()->addDays(2)->toDateString()]))->assertJsonPath('remaining', 0)->assertJsonPath('timeSlots', []);
        $this->assertNull($firstReservation->total_price);
        $this->assertSame(1, (int) $firstReservation->slot_number);
        $this->patch(route('customer.reservations.cancel', $firstReservation->reservation_id))->assertRedirect();
        $this->getJson(route('customer.reservations.availability', ['date' => $date]))->assertJsonPath('remaining', 1);
        $this->post(route('customer.reservations.store'), ['laundry_type' => 'Everyday clothes', 'service_id' => $full, 'date' => $date, 'slot_id' => $slotIds[0]])->assertRedirect();
        $last = DB::table('reservations')->orderByDesc('reservation_id')->first();
        $this->assertSame(1, (int) $last->slot_number);
        $this->assertSame('confirmed', $last->status);
        $this->assertSame((int) $full, (int) $last->service_id);
        $this->assertSame('Full Service (Wash, Dry, Fold)', $last->service_name_snapshot);
        $this->get(route('customer.reservations.index'))->assertOk()->assertSee('Everyday clothes')->assertSee('Full Service (Wash, Dry, Fold)');
    }

    public function test_reservation_time_options_use_database_capacity_and_auto_confirm(): void
    {
        DB::table('customers')->insert(['customer_id' => 1, 'full_name' => 'Booking Customer', 'email' => 'booking@example.test',            'phone' => '09170000000', 'created_at' => now(), 'updated_at' => now()]);
        $customer = User::create(['full_name' => 'Booking Customer', 'email' => 'booking@example.test',            'password' => 'password-123', 'role' => 'customer', 'status' => 'active', 'customer_id' => 1]);
        $date = today()->addDay()->toDateString();
        $slotId = DB::table('reservation_slots')->insertGetId(['slot_date' => $date, 'start_time' => '09:30:00', 'end_time' => '11:15:00',            'capacity' => 2, 'reserved_count' => 0, 'status' => 'available',            'created_at' => now(), 'updated_at' => now()]);
        DB::table('reservation_slots')->insert(['slot_date' => $date, 'start_time' => '12:00:00', 'end_time' => '13:00:00',            'capacity' => 1, 'reserved_count' => 0, 'status' => 'available',            'created_at' => now(), 'updated_at' => now()]);
        $reservationServiceId = DB::table('services')->insertGetId(['service_name' => 'Reservation wash', 'pricing_method' => 'fixed', 'price' => 200,            'service_type' => 'full_service', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('reservations')->insert(['customer_id' => 999, 'slot_id' => $slotId, 'slot_date' => $date,            'reservation_code' => 'RSV-EXISTING', 'reservation_date' => $date.' 09:30:00',            'status' => 'confirmed', 'created_at' => now(), 'updated_at' => now()]);
        Mail::fake();
        $this->actingAs($customer);
        $this->getJson(route('customer.reservations.availability', ['date' => $date]))->assertOk()->assertJsonPath('capacity', 3)->assertJsonPath('remaining', 2)->assertJsonPath('timeSlots.0.id', $slotId)->assertJsonPath('timeSlots.0.label', '9:30 AM - 11:15 AM')->assertJsonPath('timeSlots.0.remaining', 1);
        $this->postJson(route('customer.reservations.store'), ['laundry_type' => 'Mixed laundry', 'service_id' => $reservationServiceId, 'date' => $date, 'slot_id' => $slotId])->assertCreated()->assertJsonPath('reservation.status', 'Confirmed')->assertJsonPath('reservation.laundry_type', 'Mixed laundry')->assertJsonPath('reservation.time', '9:30 AM - 11:15 AM');
        $reservation = DB::table('reservations')->where('customer_id', 1)->first();
        $this->assertSame('confirmed', $reservation->status);
        $this->assertSame($slotId, (int) $reservation->slot_id);
        $this->assertSame('Mixed laundry', $reservation->laundry_type);
        $this->assertSame($reservationServiceId, (int) $reservation->service_id);
        $this->assertSame('Reservation wash', $reservation->service_name_snapshot);
        $this->assertSame('Laundry type: Mixed laundry', $reservation->notes);
        $this->assertDatabaseHas('reservation_slots', ['slot_id' => $slotId, 'reserved_count' => 2, 'status' => 'full']);
        $this->getJson(route('customer.reservations.availability', ['date' => $date]))->assertJsonPath('remaining', 1)->assertJsonPath('full', false)->assertJsonPath('timeSlots.0.remaining', 0)->assertJsonPath('timeSlots.1.remaining', 1);
        $this->post(route('customer.reservations.store'), ['laundry_type' => 'Delicates', 'service_id' => $reservationServiceId, 'date' => $date, 'slot_id' => $slotId])->assertSessionHasErrors('slot_id');
        $this->assertDatabaseHas('notifications', ['reservation_id' => $reservation->reservation_id,            'subject' => 'Reservation confirmed',            'status' => 'sent']);
        Mail::assertSent(ReservationConfirmed::class);
        $this->get(route('customer.reservations.index'))->assertOk()->assertSee('Mixed laundry')->assertSee('Confirmed')->assertSee('Add a reservation')->assertDontSee('Book a Reservation');
        $owner = User::create(['full_name' => 'Owner User', 'email' => 'owner@example.test',            'password' => 'password-123', 'role' => 'owner', 'status' => 'active']);
        $this->actingAs($owner)->get(route('owner.reservations.index'))->assertOk()->assertSee('Mixed laundry')->assertSee('Confirmed');
    }

    public function test_owner_can_manage_daily_slots_and_customers_see_open_slots(): void
    {
        $owner = User::create(['full_name' => 'Owner User', 'email' => 'slots-owner@example.test',            'password' => 'password-123', 'role' => 'owner', 'status' => 'active']);
        $customer = User::create(['full_name' => 'Customer User', 'email' => 'slots-customer@example.test',            'password' => 'password-123', 'role' => 'customer', 'status' => 'active']);
        $date = today()->addDays(3)->toDateString();
        $this->actingAs($owner)->get(route('owner.slots.index', ['date' => $date]))->assertOk()->assertSee('Manage customer booking times')->assertSee('data-swal-form-target="#create-slot-form"', false);
        $this->post(route('owner.slots.store'), ['date' => $date, 'start_time' => '09:00', 'end_time' => '11:00', 'capacity' => 3])->assertRedirect(route('owner.slots.index', ['date' => $date]));
        $slot = DB::table('reservation_slots')->whereDate('slot_date', $date)->first();
        $this->assertNotNull($slot);
        $this->get(route('owner.slots.index', ['date' => $date]))->assertOk()->assertSee('data-swal-form-target="#edit-slot-'.$slot->slot_id.'"', false);
        $this->actingAs($customer)->getJson(route('customer.reservations.availability', ['date' => $date]))->assertOk()->assertJsonPath('timeSlots.0.id', (int) $slot->slot_id)->assertJsonPath('timeSlots.0.label', '9:00 AM - 11:00 AM')->assertJsonPath('timeSlots.0.remaining', 3);
        $this->actingAs($owner)->post(route('owner.slots.store'), ['date' => $date, 'start_time' => '10:00', 'end_time' => '12:00', 'capacity' => 2])->assertSessionHasErrors('start_time');
        $this->patch(route('owner.slots.update', $slot->slot_id), ['date' => $date, 'capacity' => 3, 'status' => 'closed'])->assertRedirect(route('owner.slots.index', ['date' => $date]));
        $this->actingAs($customer)->getJson(route('customer.reservations.availability', ['date' => $date]))->assertJsonPath('full', true)->assertJsonPath('timeSlots.0.closed', true);
        $this->actingAs($owner)->patch(route('owner.slots.update', $slot->slot_id), ['date' => $date, 'capacity' => 3, 'status' => 'available'])->assertRedirect(route('owner.slots.index', ['date' => $date]));
        DB::table('reservations')->insert(['customer_id' => 1, 'slot_id' => $slot->slot_id, 'slot_date' => $date, 'slot_number' => 1,            'reservation_code' => 'RSV-SLOT-TEST', 'reservation_date' => $date.' 09:00:00',            'status' => 'confirmed', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('reservations')->insert(['customer_id' => 2, 'slot_id' => $slot->slot_id, 'slot_date' => $date, 'slot_number' => 2,            'reservation_code' => 'RSV-SLOT-TEST-2', 'reservation_date' => $date.' 09:00:00',            'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        $this->patch(route('owner.slots.update', $slot->slot_id), ['date' => $date, 'capacity' => 1, 'status' => 'available'])->assertSessionHasErrors('capacity');
        $this->delete(route('owner.slots.destroy', $slot->slot_id), ['date' => $date])->assertSessionHasErrors('slot');
        $this->actingAs($customer)->get(route('owner.slots.index'))->assertForbidden();
    }

    public function test_owner_can_archive_an_unused_reservation_slot(): void
    {
        $owner = User::create(['full_name' => 'Owner User', 'email' => 'archive-slots-owner@example.test',
            'password' => 'password-123', 'role' => 'owner', 'status' => 'active']);
        $date = today()->addDays(3)->toDateString();
        $slotId = DB::table('reservation_slots')->insertGetId([
            'slot_date' => $date,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'capacity' => 3,
            'reserved_count' => 0,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($owner)
            ->delete(route('owner.slots.destroy', $slotId), ['date' => $date])
            ->assertRedirect(route('owner.slots.index', ['date' => $date]));

        $this->assertDatabaseMissing('reservation_slots', ['slot_id' => $slotId]);
        $this->assertDatabaseHas('record_archives', [
            'source_table' => 'reservation_slots',
            'source_key' => (string) $slotId,
            'archived_by' => $owner->user_id,
        ]);
    }

    public function test_completed_reservations_appear_in_analytics_without_changing_paid_sales_total(): void
    {
        $owner = User::create(['full_name' => 'Owner User', 'email' => 'analytics-owner@example.test',            'password' => 'password-123', 'role' => 'owner', 'status' => 'active']);
        DB::table('customers')->insert(['customer_id' => 1, 'full_name' => 'Analytics Customer', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('reservations')->insert(['customer_id' => 1, 'reservation_code' => 'RSV-PRICED', 'reservation_date' => today(),            'status' => 'completed', 'total_price' => 350, 'completed_at' => now(),            'created_at' => now(), 'updated_at' => now()]);
        $linkedReservationId = DB::table('reservations')->insertGetId(['customer_id' => 1, 'reservation_code' => 'RSV-LINKED', 'reservation_date' => today(),            'status' => 'completed', 'total_price' => null, 'completed_at' => now(),            'created_at' => now(), 'updated_at' => now()]);
        DB::table('payments')->insert(['reservation_id' => $linkedReservationId, 'payment_reference' => 'PAY-LINKED', 'payment_method' => 'cash',            'amount' => 100, 'payment_status' => 'paid', 'paid_at' => now(), 'created_at' => now()]);
        DB::table('reservations')->where('reservation_id', $linkedReservationId)->update(['total_price' => 450]);
        $this->actingAs($owner)->get(route('owner.reports.index', ['from' => today()->toDateString(), 'to' => today()->toDateString()]))->assertOk()->assertSee('RSV-PRICED')->assertSee('₱350.00')->assertSee('RSV-LINKED')->assertSee('₱450.00')->assertSee('₱100.00')->assertDontSee('₱550.00');
    }

    public function test_owner_sales_report_shows_linear_regression_forecast(): void
    {
        $owner = User::create(['full_name' => 'Owner User', 'email' => 'sales-forecast-owner@example.test',
            'password' => 'password-123', 'role' => 'owner', 'status' => 'active']);
        DB::table('customers')->insert(['customer_id' => 1, 'full_name' => 'Forecast Customer', 'created_at' => now(), 'updated_at' => now()]);

        for ($index = 0; $index < 24; $index++) {
            $date = today()->startOfMonth()->subMonths(24 - $index)->addDays(14);
            $amount = 1000 + ($index * 100);
            $reservationId = DB::table('reservations')->insertGetId([
                'customer_id' => 1,
                'reservation_code' => 'RSV-FORECAST-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'reservation_date' => $date->toDateTimeString(),
                'status' => 'completed',
                'total_price' => $amount,
                'completed_at' => $date->copy()->endOfDay(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('payments')->insert([
                'reservation_id' => $reservationId,
                'payment_reference' => 'PAY-FORECAST-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'payment_method' => 'cash',
                'payment_type' => 'full_payment',
                'amount' => $amount,
                'payment_status' => 'paid',
                'paid_at' => $date->copy()->setTime(15, 0),
                'created_at' => now(),
            ]);
        }

        $this->actingAs($owner)
            ->get(route('owner.reports.index'))
            ->assertOk()
            ->assertSee('Sales estimate for next month')
            ->assertSee('Based on paid sales from')
            ->assertSee('₱3,400.00')
            ->assertSee('Average monthly sales were ₱2,750.00')
            ->assertDontSee('Linear regression')
            ->assertDontSee('R² =')
            ->assertDontSee('Predicted revenue');

        $this->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Sales estimate for next month')
            ->assertSee('Average monthly sales were ₱2,750.00');
    }

    public function test_forecast_is_withheld_when_historical_sales_cover_less_than_12_months(): void
    {
        $owner = User::create(['full_name' => 'Owner User', 'email' => 'short-history-owner@example.test',
            'password' => 'password-123', 'role' => 'owner', 'status' => 'active']);
        DB::table('customers')->insert(['customer_id' => 1, 'full_name' => 'Forecast Customer', 'created_at' => now(), 'updated_at' => now()]);
        $reservationId = DB::table('reservations')->insertGetId([
            'customer_id' => 1,
            'reservation_code' => 'RSV-SHORT-HISTORY',
            'reservation_date' => today()->subMonth()->toDateTimeString(),
            'status' => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('payments')->insert([
            'reservation_id' => $reservationId,
            'payment_reference' => 'PAY-SHORT-HISTORY',
            'payment_method' => 'cash',
            'payment_type' => 'full_payment',
            'amount' => 100,
            'payment_status' => 'paid',
            'paid_at' => today()->subMonth()->setTime(12, 0),
            'created_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('owner.reports.index'))
            ->assertOk()
            ->assertSee('We need a full year of recorded sales')
            ->assertDontSee('R² =')
            ->assertDontSee('Linear regression');
    }

    public function test_legacy_orders_and_payments_are_archived_on_reservations_before_table_removal(): void
    {
        DB::table('customers')->insert(['customer_id' => 1, 'full_name' => 'Legacy Customer', 'created_at' => now(), 'updated_at' => now()]);
        Schema::create('laundry_orders', function (Blueprint $table): void {
            $table->increments('order_id');
            $table->integer('reservation_id')->nullable();
            $table->integer('customer_id');
            $table->integer('service_id')->nullable();
            $table->string('reference_number');
            $table->dateTime('received_at')->nullable();
            $table->decimal('weight_kg', 8, 2)->default(0);
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('rush_charge', 10, 2)->default(0);
            $table->decimal('late_charge', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('status');
            $table->integer('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('laundry_order_services', function (Blueprint $table): void {
            $table->increments('order_service_id');
            $table->integer('order_id');
            $table->integer('service_id');
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('amount', 10, 2);
            $table->text('notes')->nullable();
        });
        Schema::create('order_status_history', function (Blueprint $table): void {
            $table->increments('status_history_id');
            $table->integer('order_id');
            $table->string('old_status')->nullable();
            $table->string('new_status');
            $table->text('remarks')->nullable();
            $table->integer('changed_by')->nullable();
            $table->timestamp('changed_at')->nullable();
        });
        Schema::table('notifications', function (Blueprint $table): void {
            $table->integer('order_id')->nullable();
        });
        Schema::drop('payments');
        Schema::create('payments', function (Blueprint $table): void {
            $table->increments('payment_id');
            $table->integer('order_id');
            $table->decimal('amount', 10, 2);
            $table->string('method')->default('cash');
            $table->text('notes')->nullable();
            $table->integer('received_by')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        DB::table('laundry_orders')->insert(['order_id' => 1, 'customer_id' => 1, 'reference_number' => 'LND-ARCHIVE',            'received_at' => now()->subDay(), 'weight_kg' => 4, 'subtotal' => 160,            'rush_charge' => 20, 'late_charge' => 5, 'total_amount' => 185, 'status' => 'completed',            'notes' => 'Historic order notes', 'created_at' => now()->subDay(), 'updated_at' => now()]);
        DB::table('payments')->insert(['payment_id' => 1, 'order_id' => 1, 'amount' => 75, 'method' => 'gcash', 'created_at' => now()]);
        DB::table('laundry_order_services')->insert(['order_service_id' => 1, 'order_id' => 1, 'service_id' => 3, 'quantity' => 1,            'unit_price' => 160, 'amount' => 160, 'notes' => 'Historical service line']);
        DB::table('order_status_history')->insert(['status_history_id' => 1, 'order_id' => 1, 'old_status' => 'washing',            'new_status' => 'completed', 'remarks' => 'Historical status change', 'changed_at' => now()]);
        DB::table('notifications')->insert(['notification_id' => 1, 'customer_id' => 1, 'order_id' => 1,            'notification_type' => 'order_update', 'subject' => 'Order update',            'message' => 'Historical notification', 'status' => 'sent',            'created_at' => now(), 'updated_at' => now()]);
        $migration = require base_path('database/migrations/2026_11_22_000003_consolidate_laundry_orders_into_reservations.php');
        $migration->up();
        $this->assertFalse(Schema::hasTable('laundry_orders'));
        $reservation = DB::table('reservations')->where('reservation_code', 'LND-ARCHIVE')->first();
        $this->assertNotNull($reservation);
        $this->assertSame('completed', $reservation->status);
        $this->assertEquals(185, (float) $reservation->total_price);
        $this->assertNotNull($reservation->completed_at);
        $snapshot = json_decode($reservation->legacy_order_snapshots, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(5.0, (float) $snapshot[0]['late_charge']);
        $this->assertSame('Historical service line', $snapshot[0]['laundry_order_services'][0]['notes']);
        $this->assertSame('Historical status change', $snapshot[0]['order_status_history'][0]['remarks']);
        $this->assertFalse(Schema::hasTable('laundry_order_services'));
        $this->assertFalse(Schema::hasTable('order_status_history'));
        $this->assertDatabaseHas('notifications', ['notification_id' => 1,            'reservation_id' => $reservation->reservation_id]);
        $this->assertFalse(Schema::hasColumn('notifications', 'order_id'));
        $this->assertDatabaseHas('payments', ['payment_id' => 1,            'reservation_id' => $reservation->reservation_id,            'payment_reference' => 'PAY-LEGACY-1',            'payment_method' => 'gcash']);
        $this->assertFalse(Schema::hasColumn('payments', 'order_id'));
    }

    public function test_service_and_rush_price_are_billed_and_full_payment_completes_reservation(): void
    {
        $owner = User::create(['full_name' => 'Billing Owner', 'email' => 'billing-owner@example.test',            'password' => 'password-123', 'role' => 'owner', 'status' => 'active']);
        DB::table('customers')->insert(['customer_id' => 1, 'full_name' => 'Billing Customer', 'email' => 'billing@example.test',            'created_at' => now(), 'updated_at' => now()]);
        $reservationId = DB::table('reservations')->insertGetId(['customer_id' => 1, 'reservation_code' => 'RSV-BILLING',            'reservation_date' => today()->toDateString(), 'status' => 'confirmed',            'created_at' => now(), 'updated_at' => now()]);
        $serviceId = DB::table('services')->insertGetId(['service_name' => 'Full Service Billing', 'pricing_method' => 'fixed', 'price' => 200,            'service_type' => 'full_service', 'price_8_to_8_5' => 250, 'status' => 'active',            'created_at' => now(), 'updated_at' => now()]);
        DB::table('services')->insert(['service_name' => 'Rush Service', 'pricing_method' => 'fixed', 'price' => 40,            'service_type' => 'rush', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        Mail::fake();
        $this->actingAs($owner)->postJson(route('owner.payments.quote'), ['service_id' => $serviceId, 'weight_kg' => 8.2, 'rush' => 1])->assertOk()->assertJsonPath('service_price', 260)->assertJsonPath('rush_charge', 40)->assertJsonPath('total_price', 300);
        $billing = ['service_id' => $serviceId, 'weight_kg' => 8.2, 'rush' => 1, 'method' => 'cash'];
        $this->postJson(route('owner.payments.store', $reservationId), $billing + ['amount' => 100])->assertCreated()->assertJsonPath('reservation_completed', false)->assertJsonPath('email_status', 'sent');
        $this->assertDatabaseHas('reservations', ['reservation_id' => $reservationId, 'status' => 'confirmed',            'service_price' => 260, 'rush_charge' => 40, 'total_price' => 300]);
        $this->postJson(route('owner.payments.store', $reservationId), $billing + ['amount' => 200])->assertCreated()->assertJsonPath('reservation_completed', true)->assertJsonPath('title', 'Reservation completed');
        $this->assertDatabaseHas('reservations', ['reservation_id' => $reservationId, 'status' => 'completed']);
        $this->assertNotNull(DB::table('reservations')->where('reservation_id', $reservationId)->value('completed_at'));
        $this->assertDatabaseHas('payments', ['reservation_id' => $reservationId, 'amount' => 200, 'payment_type' => 'full_payment']);
        Mail::assertSent(PaymentReceipt::class, function (PaymentReceipt $mail): bool {
            $rendered = $mail->render();

            return str_contains($rendered, 'Rush service add-on') && str_contains($rendered, '₱260.00') && str_contains($rendered, '₱40.00');
        });
    }
}
