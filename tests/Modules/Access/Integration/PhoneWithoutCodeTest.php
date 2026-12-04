<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Database\Seeders\PlatformSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Access\Application\Command\RequestCustomerPhoneCode\RequestCustomerPhoneCode;
use Modules\Access\Application\Command\RequestCustomerPhoneCode\RequestCustomerPhoneCodeHandler;
use Modules\Access\Domain\Exception\PhoneAlreadyInUse;
use Modules\Access\Public\Contracts\AccessApi;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;

use function Pest\Laravel\seed;

/*
| The owner's temporary switch while codes cannot be sent (2026-12-03, access.md amendment 103): a number is saved
| without a code, marked not confirmed, and lets its customer order; switched off, the same number no longer does.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    seed(PlatformSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
});

afterEach(function () {
    config(['access.storefront.phone_without_code' => false]);
});

/** A customer with a confirmed email and no phone, acting. */
function withoutCodeCustomer(string $email = 'sara@example.test'): string
{
    $customerId = Fx::customer($email);
    DB::table('access.customers')->where('id', $customerId)->update(['email_verified_at' => CarbonImmutable::now()]);
    Fx::actAsCustomer($customerId);

    return $customerId;
}

function withoutCodeAsk(string $phone): bool
{
    return Fx::inStoreCode('sa', fn (): bool => app(RequestCustomerPhoneCodeHandler::class)->handle(new RequestCustomerPhoneCode($phone)));
}

/** @return array{phone: ?string, phone_verified_at: ?string} */
function withoutCodeRow(string $customerId): array
{
    $row = DB::table('access.customers')->where('id', $customerId)->first(['phone', 'phone_verified_at']);

    return [
        'phone' => $row?->phone === null ? null : (string) $row->phone,
        'phone_verified_at' => $row?->phone_verified_at === null ? null : (string) $row->phone_verified_at,
    ];
}

it('saves the number without a code while the switch is on, not confirmed, and lets the customer order', function () {
    config(['access.storefront.phone_without_code' => true]);
    $customerId = withoutCodeCustomer();

    expect(app(AccessApi::class)->customerMayOrder($customerId))->toBeFalse();

    $saved = withoutCodeAsk('+966 50 123 4567');
    $customer = app(AccessApi::class)->customer($customerId);

    expect($saved)->toBeTrue()
        ->and(RecordingSecurityMessages::installed()->codes)->toBe([])
        ->and(withoutCodeRow($customerId))->toBe(['phone' => '+966501234567', 'phone_verified_at' => null])
        ->and($customer?->phoneVerified)->toBeFalse()
        ->and($customer?->phoneAccepted)->toBeTrue()
        ->and(app(AccessApi::class)->customerMayOrder($customerId))->toBeTrue();
});

it('no longer lets that number order once the switch is off, and sends a code again', function () {
    config(['access.storefront.phone_without_code' => true]);
    $customerId = withoutCodeCustomer();
    withoutCodeAsk('+966501234567');

    config(['access.storefront.phone_without_code' => false]);

    expect(app(AccessApi::class)->customerMayOrder($customerId))->toBeFalse()
        ->and(app(AccessApi::class)->customer($customerId)?->phoneAccepted)->toBeFalse()
        ->and(withoutCodeAsk('+966501234567'))->toBeFalse()
        ->and(RecordingSecurityMessages::installed()->codes)->toHaveCount(1);
});

it('changes a confirmed number by code, as before, even while the switch is on', function () {
    $customerId = withoutCodeCustomer();
    DB::table('access.customers')->where('id', $customerId)->update(['phone' => '+966501111111', 'phone_verified_at' => CarbonImmutable::now()]);
    config(['access.storefront.phone_without_code' => true]);

    expect(withoutCodeAsk('+966502222222'))->toBeFalse()
        ->and(RecordingSecurityMessages::installed()->codes)->toHaveCount(1)
        ->and(withoutCodeRow($customerId)['phone'])->toBe('+966501111111');
});

it('lets a number typed but never confirmed hold nobody back, and refuses one somebody confirmed', function () {
    config(['access.storefront.phone_without_code' => true]);
    $first = withoutCodeCustomer('first@example.test');
    withoutCodeAsk('+966501234567');
    $second = withoutCodeCustomer('second@example.test');

    expect(withoutCodeAsk('+966501234567'))->toBeTrue();

    DB::table('access.customers')->where('id', $first)->update(['phone_verified_at' => CarbonImmutable::now()]);
    $third = withoutCodeCustomer('third@example.test');

    expect(fn () => withoutCodeAsk('+966501234567'))->toThrow(PhoneAlreadyInUse::class)
        ->and(withoutCodeRow($second)['phone'])->toBe('+966501234567')
        ->and(withoutCodeRow($third)['phone'])->toBeNull();
});

it('keeps a confirmed date tied to a phone in the database', function () {
    $customerId = withoutCodeCustomer();

    expect(fn () => DB::table('access.customers')->where('id', $customerId)->update(['phone_verified_at' => CarbonImmutable::now()]))
        ->toThrow(QueryException::class);
});
