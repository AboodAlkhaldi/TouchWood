<?php

declare(strict_types=1);

use Database\Seeders\PlatformSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Access\Application\Permission\AccessPermissions;
use Modules\Access\Domain\ValueObject\RoleLevel;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;

use function Pest\Laravel\seed;

/*
| The store address format editor, in a real browser (stage 2b, frontend.md §3.7).
|
| The feature tests beside it prove what the screen is handed and what the server does with what it
| sends. This proves a person can use it: that the fields draw, that adding one and moving it does
| what it says, and that saving really changes what the country asks for.
|
| No RefreshDatabase, for the reason written at the top of StaffScreensTest.
*/

const ADDRESS_FORMAT_PASSWORD = 'a long enough password';

beforeEach(function () {
    config(['session.driver' => 'database']);
    seed(PlatformSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
});

it('adds a field, names it, and the country asks for it afterwards', function () {
    $staffId = Fx::staffWith([AccessPermissions::ADDRESS_FORMAT_UPDATE], ['sa'], RoleLevel::Admin);
    $email = (string) DB::table('access.staff_users')->where('id', $staffId)->value('email');

    $page = visit('/admin/sign-in')
        ->type('#email', $email)
        ->type('#password', ADDRESS_FORMAT_PASSWORD)
        ->click('button[type="submit"]')
        ->assertPathIs('/admin/sign-in/code')
        ->type('input[autocomplete="one-time-code"]', RecordingSecurityMessages::installed()->lastCode())
        ->click('button[type="submit"]');

    expect(signedInToPanel($page))->toBeTrue();
    $page->navigate('/admin/address-formats');

    // What a field is called lives in an input's value, not in the page's text, so the screen is
    // read for its own words and the fields are read where they are actually kept (a first go
    // asserted "Region" as text and failed on a page that was drawing it perfectly, 2026-09-25).
    // The store is named in the screen's own store select - the panel's header no longer names a
    // store (access.md amendment 64); the select's button carries the chosen store's name.
    $page->assertSee('Address Forms')
        ->assertSee('Name in the System')
        ->assertSee('How It Is Printed');
    expect($page->script('document.querySelector("[data-test=\"store\"]").textContent'))->toBe('Saudi Arabia');

    expect($page->script('document.querySelector("#key-0").value'))->toBe('administrative_area')
        ->and($page->script('document.querySelector("#label-en-0").value'))->toBe('Region');

    // One more field, named in both languages, added at the end of the list.
    $page->click('[data-test="add-field"]');

    $last = DB::table('access.store_address_formats')->where('store_id', Fx::storeId('sa'))->value('fields');
    $count = is_string($last) ? count((array) json_decode($last, true)) : 0;

    // A key nobody has used before: nothing here is rolled back, and a format with the same field
    // twice is refused outright (found by running the whole suite, 2026-09-25).
    $key = 'extra_'.strtolower(Str::random(8));

    $page->type("#key-{$count}", $key)
        ->type("#label-ar-{$count}", 'ثلاث كلمات')
        ->type("#label-en-{$count}", 'What3words')
        ->click('[data-test="save"]')
        ->assertNoJavaScriptErrors();

    // Asserted where it is kept rather than in a message that fades after six seconds.
    expect((string) DB::table('access.store_address_formats')->where('store_id', Fx::storeId('sa'))->value('fields'))
        ->toContain($key);

    // A phone (frontend.md §2.1): the field rows fit, with nothing scrolling sideways.
    $page->resize(375, 812);
    $page->navigate('/admin/address-formats', BROWSER_PAGE_LOAD)->assertPresent('[data-test="add-field"]');
    expect(browserSoon($page, 'document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();
});

/*
| A box says nothing until Save is pressed (frontend.md §1.7): a letter in a field's longest allowed
| length stays in the box - not dropped - with no word under it and Save still pressable. Save then
| sends nothing, says the rule under the box and puts the focus there; from then on the box follows
| what is typed until it holds a number from 1 to 1,000 (AddressField::LENGTH_MAX), and Save sends.
| The store's form is shared by the other tests, so only its own value is saved back.
*/
it('says a letter typed in a field\'s longest length only when Save is pressed, sends nothing until it is right, then saves', function () {
    $staffId = Fx::staffWith([AccessPermissions::ADDRESS_FORMAT_UPDATE], ['sa'], RoleLevel::Admin);
    $email = (string) DB::table('access.staff_users')->where('id', $staffId)->value('email');

    $page = visit('/admin/sign-in')
        ->type('#email', $email)
        ->type('#password', ADDRESS_FORMAT_PASSWORD)
        ->click('button[type="submit"]')
        ->assertPathIs('/admin/sign-in/code')
        ->type('input[autocomplete="one-time-code"]', RecordingSecurityMessages::installed()->lastCode())
        ->click('button[type="submit"]');

    expect(signedInToPanel($page))->toBeTrue();
    $page->navigate('/admin/address-formats');

    $was = (string) $page->script('document.getElementById("length-0").value');
    expect($was)->toMatch('/^\d+$/');
    $savedAt = (string) DB::table('access.store_address_formats')->where('store_id', Fx::storeId('sa'))->value('updated_at');

    $page->clear('#length-0')->typeSlowly('#length-0', '8x', 20);
    $page->wait(0.3);

    expect($page->script('document.getElementById("length-0-error")'))->toBeNull()
        ->and($page->script('document.getElementById("length-0").value'))->toBe('8x')
        ->and($page->script('document.querySelector(\'[data-test="save"]\').getAttribute("aria-disabled")'))->toBeNull();

    $page->click('[data-test="save"]');

    expect(browserUntil($page, 'document.getElementById("length-0-error")?.textContent === "Longest allowed takes numbers only." && document.activeElement?.id === "length-0"'))->toBeTrue()
        ->and((string) DB::table('access.store_address_formats')->where('store_id', Fx::storeId('sa'))->value('updated_at'))->toBe($savedAt);

    $page->type('#length-0', '1001');
    expect(browserUntil($page, 'document.getElementById("length-0-error")?.textContent === "Longest allowed is from 1 to 1,000."'))->toBeTrue();

    $page->type('#length-0', $was);
    expect(browserUntil($page, 'document.getElementById("length-0-error") === null'))->toBeTrue();

    $page->click('[data-test="save"]');
    expect(addressFormatSavedSince('sa', $savedAt))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

/**
 * Whether the store's form is saved again within five seconds: the click only sends it.
 */
function addressFormatSavedSince(string $storeCode, string $savedAt): bool
{
    for ($tries = 0; $tries < 50; $tries++) {
        if ((string) DB::table('access.store_address_formats')->where('store_id', Fx::storeId($storeCode))->value('updated_at') !== $savedAt) {
            return true;
        }

        usleep(100_000);
    }

    return false;
}

/**
 * The keys of a store's address form, in the order it asks for them.
 *
 * @return list<string>
 */
function addressFormatKeys(string $storeCode): array
{
    $fields = json_decode((string) DB::table('access.store_address_formats')->where('store_id', Fx::storeId($storeCode))->value('fields'), true);

    return array_values(array_map(static fn (array $field): string => (string) $field['key'], is_array($fields) ? $fields : []));
}

/**
 * The form's keys once the save has landed: the click only sends it, so the order is read again
 * for up to five seconds rather than at once.
 *
 * @param  list<string>  $expected
 * @return list<string>
 */
function addressFormatKeysSoon(string $storeCode, array $expected): array
{
    for ($tries = 0; $tries < 50; $tries++) {
        if (addressFormatKeys($storeCode) === $expected) {
            break;
        }

        usleep(100_000);
    }

    return addressFormatKeys($storeCode);
}

/**
 * Keys pressed on an element one at a time, a moment apart.
 *
 * @param  list<string>  $keys
 */
function addressFormatKeysPressed(mixed $page, string $selector, array $keys): void
{
    foreach ($keys as $key) {
        $page->keys($selector, [$key]);
        $page->wait(0.3);
    }
}

it('moves a field by its handle from the keyboard, and the country asks for them in the new order', function () {
    // The UAE's form, which no other test changes, and which this test puts back as it found it.
    $staffId = Fx::staffWith([AccessPermissions::ADDRESS_FORMAT_UPDATE], ['ae'], RoleLevel::Admin);
    $email = (string) DB::table('access.staff_users')->where('id', $staffId)->value('email');
    $before = addressFormatKeys('ae');

    expect(count($before))->toBeGreaterThan(1);

    $page = visit('/admin/sign-in')
        ->type('#email', $email)
        ->type('#password', ADDRESS_FORMAT_PASSWORD)
        ->click('button[type="submit"]')
        ->assertPathIs('/admin/sign-in/code')
        ->type('input[autocomplete="one-time-code"]', RecordingSecurityMessages::installed()->lastCode())
        ->click('button[type="submit"]');

    expect(signedInToPanel($page))->toBeTrue();
    $page->navigate('/admin/address-formats?store=ae');

    // dnd-kit's keyboard drag, as shadcn's dashboard-01 sets it up: Space picks the first field up,
    // the down arrow moves it one place, Space puts it down (owner, 2026-10-03: drag handles).
    // A breath between keys, as a person leaves: dnd-kit measures the fields after each one, and
    // keys sent in the same instant arrive before it has (found by stepping through it).
    addressFormatKeysPressed($page, '[data-test="drag-0"]', ['Space', 'ArrowDown', 'Space']);
    $page->assertNoJavaScriptErrors();

    expect($page->script('document.querySelector("#key-0").value'))->toBe($before[1])
        ->and($page->script('document.querySelector("#key-1").value'))->toBe($before[0]);

    $page->click('[data-test="save"]')->assertNoJavaScriptErrors();

    $moved = [$before[1], $before[0], ...array_slice($before, 2)];

    expect(addressFormatKeysSoon('ae', $moved))->toBe($moved);

    // And back, the same way, so the form is as it was.
    addressFormatKeysPressed($page, '[data-test="drag-1"]', ['Space', 'ArrowUp', 'Space']);
    $page->click('[data-test="save"]')->assertNoJavaScriptErrors();

    expect(addressFormatKeysSoon('ae', $before))->toBe($before);
});
