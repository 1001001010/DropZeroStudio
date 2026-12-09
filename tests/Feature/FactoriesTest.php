<?php

declare(strict_types=1);

use App\Models\Drop;
use App\Models\Skin;
use App\Models\Toy;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('creates a toy with valid code and related models', function (): void {
    $toy = Toy::factory()
        ->withSecretKey('secret-123')
        ->create();

    expect($toy->code)->toMatch('/^[A-Z]{2}-\d{3}$/');
    expect($toy->drop)->toBeInstanceOf(Drop::class);
    expect($toy->drop->skin)->toBeInstanceOf(Skin::class);
    expect(Hash::check('secret-123', $toy->secret_hash))->toBeTrue();
    expect($toy->user_id)->toBeNull();
    expect($toy->status)->toBe('produced');
});

it('creates regular users and administrators', function (): void {
    $user = User::factory()->create();
    $admin = User::factory()->admin()->create();

    expect($user->is_admin)->toBeFalse();
    expect($admin->is_admin)->toBeTrue();
    expect($user->email)->toBeString();
    expect($admin->email)->toBeString();
});
