<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_a_user_can_request_and_use_a_reset_code(): void
    {
        $user = User::factory()->create([
            'phone' => '+2290197000000',
            'email' => 'awa@exemple.bj',
        ]);
        $user->createToken('mobile');

        $this->postJson('/api/forgot-password', ['login' => 'awa@exemple.bj'])
            ->assertOk()
            ->assertJsonPath('message', 'Si ce compte existe, un code de réinitialisation a été envoyé.');

        Mail::assertSent(ResetPasswordCodeMail::class, 1);

        $mail = collect(Mail::sent(ResetPasswordCodeMail::class))->first();
        $code = $mail->code;

        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $code);
        $this->assertDatabaseCount('password_reset_codes', 1);

        $this->postJson('/api/reset-password', [
            'login' => 'awa@exemple.bj',
            'code' => $code === '000000' ? '111111' : '000000',
            'password' => 'NouveauMot!2026',
            'password_confirmation' => 'NouveauMot!2026',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->assertSame(1, $user->passwordResetCodes()->first()->attempts);

        $this->postJson('/api/reset-password', [
            'login' => 'awa@exemple.bj',
            'code' => $code,
            'password' => 'NouveauMot!2026',
            'password_confirmation' => 'NouveauMot!2026',
        ])->assertOk();

        $this->assertTrue(Hash::check('NouveauMot!2026', $user->fresh()->password));
        $this->assertNotNull($user->passwordResetCodes()->first()->used_at);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->postJson('/api/reset-password', [
            'login' => 'awa@exemple.bj',
            'code' => $code,
            'password' => 'EncoreUnAutre!2026',
            'password_confirmation' => 'EncoreUnAutre!2026',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_an_unknown_login_does_not_reveal_anything(): void
    {
        $this->postJson('/api/forgot-password', ['login' => 'inconnu@exemple.bj'])->assertOk();

        Mail::assertNothingSent();
        $this->assertDatabaseCount('password_reset_codes', 0);
    }

    public function test_an_expired_code_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'awa@exemple.bj']);
        $reset = $user->passwordResetCodes()->create([
            'code_hash' => Hash::make('123456'),
            'expires_at' => now()->subMinute(),
        ]);

        $this->assertFalse($reset->isValid());

        $this->postJson('/api/reset-password', [
            'login' => 'awa@exemple.bj',
            'code' => '123456',
            'password' => 'NouveauMot!2026',
            'password_confirmation' => 'NouveauMot!2026',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');
    }
}
