<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtp as PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('password_reset_otps');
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
            $table->string('remember_token')->nullable();
            $table->timestamps();
        });
        Schema::create('password_reset_otps', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('user_id')->unique();
            $table->string('email');
            $table->string('otp_hash')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('reset_expires_at')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->index('email');
        });
    }

    public function test_otp_reset_flow_updates_password_and_prevents_reuse(): void
    {
        $user = User::create(['full_name' => 'Reset Customer',            'email' => 'reset@example.test',            'password' => 'old-password',            'role' => 'customer',            'status' => 'active']);
        Mail::fake();
        $this->postJson(route('password.otp.request'), ['email' => $user->email])->assertAccepted()->assertJsonPath('message', 'If an account exists for that email, a reset code has been sent.');
        $this->assertEquals(now()->addMinutes(10)->timestamp, PasswordResetOtp::where('user_id', $user->user_id)->firstOrFail()->expires_at->timestamp);
        $otp = null;
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$otp, $user): bool {
            $otp = $mail->otp;

            return $mail->hasTo($user->email);
        });
        $this->assertNotNull($otp);
        $this->assertNotSame($otp, PasswordResetOtp::where('user_id', $user->user_id)->value('otp_hash'));
        $this->postJson(route('password.otp.verify'), ['email' => $user->email, 'otp' => '000000'])->assertUnprocessable();
        $csrfToken = csrf_token();
        $this->postJson(route('password.otp.verify'), ['email' => $user->email, 'otp' => $otp])->assertOk();
        $this->assertSame($csrfToken, csrf_token(), 'OTP verification must not rotate the token embedded in the password form.');
        $this->postJson(route('password.update'), ['password' => 'new-password-123',            'password_confirmation' => 'new-password-123'])->assertOk()->assertJsonPath('redirect', route('login'));
        $user->refresh();
        $this->assertTrue(Hash::check('new-password-123', $user->password));
        $this->assertFalse(Hash::check('old-password', $user->password));
        $this->assertNotNull(PasswordResetOtp::where('user_id', $user->user_id)->value('consumed_at'));
        $this->postJson(route('password.otp.verify'), ['email' => $user->email, 'otp' => $otp])->assertUnprocessable();
        $this->postJson(route('password.update'), ['password' => 'another-password',            'password_confirmation' => 'another-password'])->assertForbidden();
    }

    public function test_expired_otp_is_rejected_and_unknown_email_gets_same_request_response(): void
    {
        $user = User::create(['full_name' => 'Reset Customer',            'email' => 'expired@example.test',            'password' => 'old-password',            'role' => 'customer',            'status' => 'active']);
        Mail::fake();
        $registered = $this->postJson(route('password.otp.request'), ['email' => $user->email]);
        $registered->assertAccepted();
        $otp = null;
        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return true;
        });
        PasswordResetOtp::where('user_id', $user->user_id)->update(['expires_at' => now()->subMinute()]);
        $this->postJson(route('password.otp.verify'), ['email' => $user->email, 'otp' => $otp])->assertUnprocessable();
        $this->postJson(route('password.otp.request'), ['email' => 'missing@example.test'])->assertAccepted()->assertExactJson($registered->json());
    }

    public function test_password_update_cannot_be_called_before_otp_verification(): void
    {
        $this->postJson(route('password.update'), ['password' => 'new-password-123',            'password_confirmation' => 'new-password-123'])->assertForbidden();
    }
}
