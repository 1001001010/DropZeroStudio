<?php

declare(strict_types=1);

use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use App\Models\Toy;
use App\Models\User;
use App\Models\UserConsent;
use App\Services\Auth\LoginService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;

/**
 * Создаёт опубликованную текущую редакцию юридического документа.
 */
function createPublishedLegalDocument(string $slug): LegalDocument
{
    $document = LegalDocument::create([
        'title' => $slug,
        'slug' => $slug,
        'route' => '/legal/'.$slug,
        'is_active' => true,
    ]);

    $version = LegalDocumentVersion::create([
        'document_id' => $document->id,
        'version' => '1.0',
        'content' => 'Test document content',
        'content_hash' => hash('sha256', 'Test document content'),
        'status' => 'published',
        'published_at' => now(),
    ]);

    $document->update([
        'current_version_id' => $version->id,
    ]);

    return $document;
}

/**
 * Создаёт обе обязательные опубликованные редакции.
 */
function createRequiredLegalDocuments(): void
{
    createPublishedLegalDocument('personal-data-consent');
    createPublishedLegalDocument('terms');
}

it('activates a toy and saves both legal consents', function (): void {
    createRequiredLegalDocuments();

    $toy = Toy::factory()->create([
        'code' => 'AB-123',
    ]);

    $email = 'activation@example.com';

    Redis::shouldReceive('get')
        ->twice()
        ->andReturn(
            '123456',
            json_encode(['toy_code' => $toy->code]),
        );

    Redis::shouldReceive('del')
        ->times(3)
        ->andReturn(1);

    $result = app(LoginService::class)->confirm(
        $email,
        '123456',
        true,
        true,
        '127.0.0.1',
        'DropZeroStudio Test',
    );

    $toy->refresh();

    $user = User::where('email', $email)->first();

    expect($result['success'])->toBeTrue()
        ->and($result['toy']['code'])->toBe($toy->code)
        ->and($user)->not->toBeNull()
        ->and($toy->user_id)->toBe($user->id)
        ->and($toy->status)->toBe('sold')
        ->and($toy->claimed_at)->not->toBeNull()
        ->and(UserConsent::where('user_id', $user->id)->count())->toBe(2)
        ->and(Auth::check())->toBeTrue();

    $consents = UserConsent::where('user_id', $user->id)->get();

    expect($consents->pluck('source')->unique()->all())
        ->toBe(['registration']);

    expect($consents->every(
        fn (UserConsent $consent): bool =>
            $consent->ip_address === '127.0.0.1'
            && $consent->user_agent === 'DropZeroStudio Test'
            && $consent->accepted_at !== null
    ))->toBeTrue();
});

it('rejects activation when a required consent is missing', function (): void {
    $toy = Toy::factory()->create([
        'code' => 'CD-456',
    ]);

    Redis::shouldReceive('get')
        ->once()
        ->andReturn('123456');

    Redis::shouldReceive('del')->never();

    $result = app(LoginService::class)->confirm(
        'no-consent@example.com',
        '123456',
        true,
        false,
    );

    $toy->refresh();

    expect($result['success'])->toBeFalse()
        ->and($result['status'])->toBe(422)
        ->and($toy->user_id)->toBeNull()
        ->and($toy->status)->toBe('produced')
        ->and(User::where('email', 'no-consent@example.com')->exists())->toBeFalse()
        ->and(UserConsent::count())->toBe(0)
        ->and(Auth::check())->toBeFalse();
});

it('rejects activation when registration data has expired', function (): void {
    $toy = Toy::factory()->create([
        'code' => 'EF-789',
    ]);

    Redis::shouldReceive('get')
        ->twice()
        ->andReturn(
            '123456',
            null,
        );

    Redis::shouldReceive('del')->never();

    $result = app(LoginService::class)->confirm(
        'expired@example.com',
        '123456',
        true,
        true,
    );

    $toy->refresh();

    expect($result['success'])->toBeFalse()
        ->and($result['status'])->toBe(422)
        ->and($toy->user_id)->toBeNull()
        ->and(User::where('email', 'expired@example.com')->exists())->toBeFalse()
        ->and(UserConsent::count())->toBe(0)
        ->and(Auth::check())->toBeFalse();
});

it('rolls back activation when required legal documents are unavailable', function (): void {
    createPublishedLegalDocument('personal-data-consent');

    $toy = Toy::factory()->create([
        'code' => 'GH-321',
    ]);

    Redis::shouldReceive('get')
        ->twice()
        ->andReturn(
            '123456',
            json_encode(['toy_code' => $toy->code]),
        );

    Redis::shouldReceive('del')->never();

    $result = app(LoginService::class)->confirm(
        'missing-docs@example.com',
        '123456',
        true,
        true,
    );

    $toy->refresh();

    expect($result['success'])->toBeFalse()
        ->and($result['status'])->toBe(422)
        ->and($toy->user_id)->toBeNull()
        ->and($toy->status)->toBe('produced')
        ->and(User::where('email', 'missing-docs@example.com')->exists())->toBeFalse()
        ->and(UserConsent::count())->toBe(0)
        ->and(Auth::check())->toBeFalse();
});
