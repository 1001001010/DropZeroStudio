<?php

declare(strict_types=1);

use App\Mail\ToyVerificationCode;
use App\Models\Toy;
use App\Models\User;
use App\Services\Auth\LoginService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;

it('sends a login code to the owner of an activated toy', function (): void {
    Mail::fake();

    $user = User::factory()->create([
        'email' => 'owner@example.com',
    ]);

    $toy = Toy::factory()->create([
        'user_id' => $user->id,
        'code' => 'AB-123',
        'status' => 'sold',
    ]);

    Redis::shouldReceive('setex')
        ->once()
        ->with("toy_login:{$toy->id}", 300, Mockery::type('string'))
        ->andReturn(true);

    Redis::shouldReceive('del')
        ->once()
        ->with("toy_login_attempts:{$toy->id}")
        ->andReturn(1);

    $result = app(LoginService::class)->sendToyLoginCode($toy->code);

    expect($result['success'])->toBeTrue();

    Mail::assertSent(
        ToyVerificationCode::class,
        fn (ToyVerificationCode $mail): bool =>
            $mail->hasTo($user->email)
            && preg_match('/^\d{6}$/', $mail->code) === 1,
    );
});

it('authenticates the owner with a correct login code', function (): void {
    $user = User::factory()->create();

    $toy = Toy::factory()->create([
        'user_id' => $user->id,
        'code' => 'CD-456',
        'status' => 'sold',
    ]);

    Redis::shouldReceive('get')
        ->once()
        ->with("toy_login:{$toy->id}")
        ->andReturn('123456');

    Redis::shouldReceive('del')
        ->twice()
        ->andReturn(1);

    $result = app(LoginService::class)->confirmToyLogin(
        $toy->code,
        '123456',
    );

    expect($result['success'])->toBeTrue()
        ->and($result['toy']['code'])->toBe($toy->code)
        ->and(Auth::check())->toBeTrue()
        ->and(Auth::id())->toBe($user->id);
});

it('rejects an incorrect login code', function (): void {
    $user = User::factory()->create();

    $toy = Toy::factory()->create([
        'user_id' => $user->id,
    ]);

    Redis::shouldReceive('get')
        ->once()
        ->andReturn('123456');

    Redis::shouldReceive('incr')
        ->once()
        ->with("toy_login_attempts:{$toy->id}")
        ->andReturn(1);

    Redis::shouldReceive('expire')
        ->once()
        ->with("toy_login_attempts:{$toy->id}", 300)
        ->andReturn(true);

    Redis::shouldReceive('del')->never();

    $result = app(LoginService::class)->confirmToyLogin(
        $toy->code,
        '999999',
    );

    expect($result['success'])->toBeFalse()
        ->and($result['status'])->toBe(422)
        ->and(Auth::check())->toBeFalse();
});

it('blocks login after five incorrect attempts', function (): void {
    $user = User::factory()->create();

    $toy = Toy::factory()->create([
        'user_id' => $user->id,
    ]);

    Redis::shouldReceive('get')
        ->once()
        ->andReturn('123456');

    Redis::shouldReceive('incr')
        ->once()
        ->andReturn(5);

    Redis::shouldReceive('del')
        ->twice()
        ->andReturn(1);

    $result = app(LoginService::class)->confirmToyLogin(
        $toy->code,
        '999999',
    );

    expect($result['success'])->toBeFalse()
        ->and($result['status'])->toBe(429)
        ->and(Auth::check())->toBeFalse();
});

it('rejects an expired login code', function (): void {
    $user = User::factory()->create();

    $toy = Toy::factory()->create([
        'user_id' => $user->id,
    ]);

    Redis::shouldReceive('get')
        ->once()
        ->andReturn(null);

    Redis::shouldReceive('del')->never();

    $result = app(LoginService::class)->confirmToyLogin(
        $toy->code,
        '123456',
    );

    expect($result['success'])->toBeFalse()
        ->and($result['status'])->toBe(422)
        ->and(Auth::check())->toBeFalse();
});

it('does not send a login code for an unactivated toy', function (): void {
    Mail::fake();

    $toy = Toy::factory()->create([
        'user_id' => null,
    ]);

    Redis::shouldReceive('setex')->never();

    $result = app(LoginService::class)->sendToyLoginCode($toy->code);

    expect($result['success'])->toBeFalse()
        ->and($result['status'])->toBe(409);

    Mail::assertNothingOutgoing();
});
