<?php

declare(strict_types=1);

use App\Mail\ToyVerificationCode;
use App\Models\Toy;
use App\Models\User;
use App\Services\Auth\LoginService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;

it('rejects registration when toy code does not exist', function (): void {
    Mail::fake();
    $result = app(LoginService::class)->verify(
        'ZZ-999',
        'test@example.com',
        'secret-123',
    );

    expect($result['success'])->toBeFalse()
        ->and($result['status'])->toBe(404);

    Mail::assertNothingOutgoing();
});

it('rejects registration when toy is already activated', function (): void {
    Mail::fake();
    $user = User::factory()->create();

    $toy = Toy::factory()
        ->withSecretKey('secret-123')
        ->create([
            'user_id' => $user->id,
        ]);

    $result = app(LoginService::class)->verify(
        $toy->code,
        'another@example.com',
        'secret-123',
    );

    expect($result['success'])->toBeFalse()
        ->and($result['status'])->toBe(409);

    Mail::assertNothingOutgoing();
});

it('rejects registration when secret key is incorrect', function (): void {
    Mail::fake();
    $toy = Toy::factory()
        ->withSecretKey('correct-secret')
        ->create();

    $result = app(LoginService::class)->verify(
        $toy->code,
        'test@example.com',
        'wrong-secret',
    );

    expect($result['success'])->toBeFalse()
        ->and($result['status'])->toBe(422);

    Mail::assertNothingOutgoing();
});

it('sends a six digit verification code when secret key is correct', function (): void {
    Mail::fake();

    Redis::shouldReceive('setex')
        ->twice()
        ->andReturn(true);

    Redis::shouldReceive('del')
        ->once()
        ->andReturn(1);

    $toy = Toy::factory()
        ->withSecretKey('correct-secret')
        ->create();

    $email = 'test@example.com';

    $result = app(LoginService::class)->verify(
        $toy->code,
        $email,
        'correct-secret',
    );

    expect($result['success'])->toBeTrue();

    Mail::assertSent(
        ToyVerificationCode::class,
        fn (ToyVerificationCode $mail): bool =>
            $mail->hasTo($email)
            && preg_match('/^\d{6}$/', $mail->code) === 1,
    );
});
