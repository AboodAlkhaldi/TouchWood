<?php

declare(strict_types=1);

use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Modules\Access\Public\Contracts\SecurityMessages;
use Modules\Ops\Domain\Exception\CodesUnavailable;

use function Pest\Laravel\seed;

/*
| The owner's emergency switch (config ops.codes_to_log, OPS_CODES_TO_LOG; 2026-12-02): while WhatsApp cannot send, a
| live server writes every security code to its log as a warning - which LOG_LEVEL=warning keeps - so a Super Admin can
| read it and hand it on, and staff can accept their invitations. Off, production keeps refusing to log codes.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    seed(PlatformSeeder::class);
    // Saudi Arabia's codes go by WhatsApp, which is not set up: the live server's state on 2026-12-02.
    DB::table('ops.sms_countries')->where('country_code', 'SA')->update(['provider' => 'whatsapp']);
    config(['services.whatsapp' => []]);
    Http::preventStrayRequests();
    Http::fake();
    app()->detectEnvironment(fn (): string => 'production');
});

afterEach(function () {
    app()->detectEnvironment(fn (): string => 'testing');
});

/** @return list<MessageLogged> */
function emergencyCodesLogged(callable $send): array
{
    $logged = [];
    Event::listen(MessageLogged::class, function (MessageLogged $line) use (&$logged): void {
        $logged[] = $line;
    });
    app()->forgetInstance(SecurityMessages::class);
    $send(app(SecurityMessages::class));

    return $logged;
}

it('writes the code to the log as a warning on a live server while the switch is on, sending nothing to Meta', function () {
    config(['ops.codes_to_log' => true]);

    $logged = emergencyCodesLogged(fn (SecurityMessages $messages) => $messages->phoneCode('+966501234567', 'en', '482913'));
    $codes = array_values(array_filter($logged, fn (MessageLogged $line): bool => str_contains((string) ($line->context['message'] ?? ''), '482913')));

    expect($codes)->toHaveCount(1)
        ->and($codes[0]->level)->toBe('warning')
        ->and($codes[0]->message)->toBe('SMS (log driver, emergency switch on)')
        ->and($codes[0]->context['to'] ?? null)->toBe('+966501234567')
        ->and(DB::table('ops.sent_messages')->pluck('status')->all())->toBe(['SENT']);
    Http::assertNothingSent();
});

it('gives a staff sign-in code the same way', function () {
    config(['ops.codes_to_log' => true]);

    $logged = emergencyCodesLogged(fn (SecurityMessages $messages) => $messages->staffSignInCode('+966501234567', 'ar', '551177'));

    expect(array_filter($logged, fn (MessageLogged $line): bool => $line->level === 'warning' && str_contains((string) ($line->context['message'] ?? ''), '551177')))->toHaveCount(1);
});

it('keeps refusing while the switch is off: the person reads that codes cannot go, and no code is written', function () {
    config(['ops.codes_to_log' => false]);
    $logged = [];

    expect(function () use (&$logged) {
        $logged = emergencyCodesLogged(fn (SecurityMessages $messages) => $messages->phoneCode('+966501234567', 'en', '482913'));
    })->toThrow(CodesUnavailable::class);

    expect(array_filter($logged, fn (MessageLogged $line): bool => str_contains((string) ($line->context['message'] ?? ''), '482913')))->toBe([]);
});
