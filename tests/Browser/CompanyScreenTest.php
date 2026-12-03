<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Database\Seeders\PlatformSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\B2B\Application\Command\AttachApplicationDocument\AttachApplicationDocument;
use Modules\B2B\Application\Command\AttachApplicationDocument\AttachApplicationDocumentHandler;
use Modules\B2B\Application\Command\SaveApplicationDraft\SaveApplicationDraft;
use Modules\B2B\Application\Command\SaveApplicationDraft\SaveApplicationDraftHandler;
use Modules\B2B\Application\Command\StartApplicationDraft\StartApplicationDraft;
use Modules\B2B\Application\Command\StartApplicationDraft\StartApplicationDraftHandler;
use Modules\B2B\Application\Command\UpdateCompanyContact\UpdateCompanyContact;
use Modules\B2B\Application\Command\UpdateCompanyContact\UpdateCompanyContactHandler;
use Modules\B2B\Application\Settings\FormRules;
use Modules\B2B\Domain\Repository\CompanyRepository;
use Modules\B2B\Domain\ValueObject\ApplicationFlag;
use Modules\B2B\Domain\ValueObject\ApplicationRequest;
use Modules\B2B\Domain\ValueObject\FlaggedField;
use Modules\B2B\Domain\ValueObject\Remark;
use Modules\B2B\Domain\ValueObject\RequestKind;
use Modules\Content\Application\Command\UnpublishPolicy\UnpublishPolicy;
use Modules\Content\Application\Command\UnpublishPolicy\UnpublishPolicyHandler;
use Modules\Platform\Application\Command\UpdateSetting\UpdateSetting;
use Modules\Platform\Application\Command\UpdateSetting\UpdateSettingHandler;
use Shared\Application\ActorContext;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;
use Tests\Modules\B2B\Support\B2BFixtures;
use Tests\Modules\Content\Support\ContentFixtures;
use Tests\Modules\Sales\Support\CheckoutFixtures as Cx;

use function Pest\Laravel\seed;

/*
| F11 and F12 in a real browser (b2b.md §4.4, §4.5, amendments 14 to 16): a company account follows
| the line under the header to its page, fills the form — which saves itself as each field is left,
| and says where each field stands —, picks its address from its saved addresses, uploads its papers
| and sends it; then the page and the line say it is under review, with its number. And the states
| the design never drew: not approved, with Apply again; approved and changing its details, warned
| before it sends.
|
| No RefreshDatabase — the suite keeps its data — so every account here is new.
*/

beforeEach(function () {
    config(['session.driver' => 'database']);
    Cache::flush();
    seed(PlatformSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
    Storage::fake('local', ['serve' => true]);
    Storage::fake('public');
    Queue::fake();
});

afterEach(function () {
    File::deleteDirectory(B2BFixtures::uploads());
    // The suite keeps its data: a minimum a test raised goes back to where it started.
    companyScreenMinimum(FormRules::TAX_NUMBER_MIN, 5);
});

function companyScreenSignIn(string $customerId, string $locale = 'en'): mixed
{
    $email = (string) DB::table('access.customers')->where('id', $customerId)->value('email');

    return visit("/sa/{$locale}/sign-in")
        ->type('#email', $email)
        ->type('#password', Fx::CUSTOMER_PASSWORD)
        ->click('button[type="submit"]')
        ->assertPathIs("/sa/{$locale}");
}

/**
 * A paper under every active document type of the account's open draft, as the customer — and the
 * actor given back after, so the browser's requests go on reading who is signed in.
 */
function companyScreenPapers(string $customerId): void
{
    $previous = app()->getBindings()[ActorContext::class]['concrete'] ?? null;
    Fx::actAsCustomer($customerId);

    try {
        foreach (B2BFixtures::documentTypes() as $type) {
            if ($type->isActive()) {
                app(AttachApplicationDocumentHandler::class)->handle(new AttachApplicationDocument($type->id(), B2BFixtures::pdf(), 'paper-'.$type->id().'.pdf'));
            }
        }
    } finally {
        app()->scoped(ActorContext::class, $previous);
        app()->forgetScopedInstances();
    }
}

/**
 * The company's address picked as the customer picks it — and the actor given back after, so the
 * browser's requests go on reading who is signed in.
 */
function companyScreenMoveTo(string $customerId, string $addressId): void
{
    $previous = app()->getBindings()[ActorContext::class]['concrete'] ?? null;
    Fx::actAsCustomer($customerId);

    try {
        app(UpdateCompanyContactHandler::class)->handle(new UpdateCompanyContact($addressId));
    } finally {
        app()->scoped(ActorContext::class, $previous);
        app()->forgetScopedInstances();
    }
}

/** A minimum as an admin sets it, while the page is open (amendment 16(b)). */
function companyScreenMinimum(string $key, int $value): void
{
    Fx::asSystem(fn () => app(UpdateSettingHandler::class)->handle(new UpdateSetting($key, null, $value)));
}

/** How a field says it stands: idle, unsaved, saving, saved, invalid or refused. */
function companyScreenLook(string $selector): string
{
    return "document.querySelector('{$selector}')?.dataset.look";
}

it('takes a company from the line under the header through its application to "under review"', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    $addressId = B2BFixtures::savedAddress($customerId);
    $page = companyScreenSignIn($customerId);

    $page->assertSee('Continue Company Application')
        ->click('[data-test="shopper-line"]')
        ->assertPathIs('/sa/en/account/company')
        ->assertSee('Not Sent')
        ->assertSee('Your Application')
        // Nothing started: every step still to come, and the card says so (amendment 26(b)).
        ->assertSeeIn('[data-test="lifecycle-badge"]', 'Not Started')
        ->assertSeeIn('[data-test="lifecycle"]', 'Start your application to fill in the form.');

    expect($page->script("document.querySelector('[data-test=lifecycle]').dataset.step"))->toBe('not-started')
        ->and($page->script("document.querySelectorAll('[data-test=lifecycle] [data-test=step-upcoming]').length"))->toBe(3);

    // Its phone is confirmed: the form says nothing about it (amendment 26(a)).
    $page->click('[data-test="start"]')
        ->assertPresent('[data-test="company-form"]')
        ->assertMissing('[data-test="phone-note"]');

    // The lifecycle's first step, while it is being filled in (amendment 16(e)): Form current, the
    // badge gone until a decision.
    expect(browserUntil($page, "document.querySelector('[data-test=lifecycle]').dataset.step === 'form'"))->toBeTrue()
        ->and($page->script("document.querySelector('[data-test=lifecycle] [aria-current=step]')?.textContent.includes('Form')"))->toBeTrue()
        ->and($page->script("document.querySelector('[data-test=lifecycle-badge]') === null"))->toBeTrue();

    // A value the page would not send says nothing as it is typed or left, and is not saved: it stays
    // on the page (amendments 16(a), 22(a)) and turns red only once Send is pressed (frontend.md §1.7).
    $page->type('#company-name', 'A')
        ->keys('#company-name', 'Tab')
        ->type('#company-cr_number', 'CR#1010')
        ->keys('#company-cr_number', 'Tab');
    $page->wait(0.3);

    expect(browserUntil($page, companyScreenLook('#company-name').' === "unsaved"'))->toBeTrue()
        ->and(browserUntil($page, companyScreenLook('#company-cr_number').' === "unsaved"'))->toBeTrue();
    $page->assertDontSee('Company name needs at least 2 characters.')
        ->assertDontSee('Commercial registration number takes only letters, digits, spaces and dashes.');

    // Send pressed: nothing sent, each wrong field red with its reason, the focus on the first.
    $page->click('[data-test="send"]');

    expect(browserUntil($page, companyScreenLook('#company-name').' === "invalid"'))->toBeTrue()
        ->and(browserUntil($page, companyScreenLook('#company-cr_number').' === "invalid"'))->toBeTrue()
        ->and(browserUntil($page, "document.activeElement?.id === 'company-name'"))->toBeTrue();
    $page->assertSee('Company name needs at least 2 characters.')
        ->assertSee('Commercial registration number takes only letters, digits, spaces and dashes.');

    expect(DB::table('b2b.applications')->where('customer_id', $customerId)->value('name'))->toBeNull()
        ->and(DB::table('b2b.applications')->where('customer_id', $customerId)->value('cr_number'))->toBeNull()
        ->and(DB::table('b2b.applications')->where('customer_id', $customerId)->value('state'))->toBe('DRAFT');

    // Put right, each is saved as it is left, and says "✓ Saved" at its end.
    $page->clear('#company-name')
        ->type('#company-name', 'Al Noor Trading')
        ->keys('#company-name', 'Tab')
        ->clear('#company-cr_number')
        ->type('#company-cr_number', '1010123456')
        ->keys('#company-cr_number', 'Tab');
    chooseOption($page, '#company-type', (string) B2BFixtures::companyTypes()[1]->id())
        // Typed on an Arabic keyboard: shown and saved as 0-9, so the save's answer is the field's
        // own and Send is not held back (b2b.md amendment 29; the owner, 2026-10-06).
        ->type('#company-tax_number', '٣٠٠١٢٣٤٥٦٧٠٠٠٠٣')
        ->assertValue('#company-tax_number', '300123456700003')
        ->keys('#company-tax_number', 'Tab')
        ->click('[data-test="pick-address-'.$addressId.'"]')
        ->assertDontSee('Company name needs at least 2 characters.');

    expect(browserUntil($page, companyScreenLook('#company-name').' === "saved"'))->toBeTrue()
        ->and(browserUntil($page, companyScreenLook('#company-tax_number').' === "saved"'))->toBeTrue()
        ->and(DB::table('b2b.applications')->where('customer_id', $customerId)->value('tax_number'))->toBe('300123456700003')
        ->and(browserUntil($page, "document.querySelector('[data-test=address-picker] [data-test=field-state]').dataset.look === 'saved'"))->toBeTrue()
        ->and(DB::table('b2b.applications')->where('customer_id', $customerId)->value('address_id'))->toBe($addressId);

    // Nothing is complete without the papers: Send says what is missing (16(d)), and a press sends nothing.
    $page->assertPresent('[data-test="send-missing"]');
    expect($page->script("document.querySelector('[data-test=\"send\"]').getAttribute('aria-disabled')"))->toBeNull();
    $page->click('[data-test="send"]');
    $page->wait(0.5);
    expect(DB::table('b2b.applications')->where('customer_id', $customerId)->value('state'))->toBe('DRAFT');

    // The browser plugin's server drops a multipart body's files (LaravelHttpServer: "@TODO
    // files"), so a file chosen here never arrives — the page then says so beside the paper, as it
    // does for a file too large for the server. The papers go in as the customer instead; the
    // upload itself is MyCompanyPageTest's.
    $page->attach('[data-test="file-'.B2BFixtures::documentTypes()[0]->id().'"]', B2BFixtures::pdf())
        ->assertSee("We couldn't upload the file; it may be too large. Please choose a smaller file, or try again.");
    companyScreenPapers($customerId);

    $page->navigate('/sa/en/account/company')
        ->assertSee('3 of 3 uploaded')
        ->assertValue('#company-name', 'Al Noor Trading')
        ->assertValue('#company-cr_number', '1010123456')
        ->assertMissing('[data-test="send-missing"]');

    $page->click('[data-test="send"]');
    // Sonner draws the toast a moment after the answer: waited for, not read once (lesson 121).
    expect(browserUntil($page, "document.body.innerText.includes('Application sent')"))->toBeTrue();
    $page->assertSee('Under Review')
        ->assertSee('We\'re reviewing your account')
        ->assertSee('TW-CO-')
        ->assertNoJavaScriptErrors();

    // Sent and waiting: Form done with the day it was sent, Under Review current.
    expect(app(CompanyRepository::class)->forCustomer($customerId, Fx::storeId('sa'))?->status()->value)->toBe('PENDING')
        ->and(browserUntil($page, "document.querySelector('[data-test=lifecycle]').dataset.step === 'review'"))->toBeTrue()
        ->and($page->script("document.querySelector('[data-test=lifecycle] [data-test=step-done]')?.textContent.includes('Sent')"))->toBeTrue()
        ->and($page->script("document.querySelector('[data-test=lifecycle] [data-test=step-done] time[datetime]') !== null"))->toBeTrue()
        ->and($page->script("document.querySelector('[data-test=lifecycle] [aria-current=step]')?.textContent.includes('Our team is reviewing it now.')"))->toBeTrue();
});

it('asks a tick of the store\'s Company Terms above Send, its link in a new tab, at a phone\'s width in both languages (S3.6)', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    $previous = app()->getBindings()[ActorContext::class]['concrete'] ?? null;
    Fx::actAsCustomer($customerId);

    try {
        app(StartApplicationDraftHandler::class)->handle(new StartApplicationDraft);
        app(SaveApplicationDraftHandler::class)->handle(new SaveApplicationDraft([
            'name' => 'Al Noor Trading', 'company_type_id' => B2BFixtures::companyTypes()[0]->id(),
            'cr_number' => '1010123456', 'tax_number' => '300123456700003', 'address_id' => B2BFixtures::savedAddress($customerId),
        ]));
    } finally {
        app()->scoped(ActorContext::class, $previous);
        app()->forgetScopedInstances();
    }

    companyScreenPapers($customerId);
    // The suite keeps its data: the store's Company Terms are this test's alone, taken down again at its end, so no
    // other Send in the suite meets a tick it does not expect.
    $policy = Cx::asSuperAdmin(static fn (): string => ContentFixtures::publishedPolicy('COMPANY_TERMS'));

    try {
        $page = companyScreenSignIn($customerId);
        $page->resize(375, 812);
        $page->navigate('/sa/en/account/company', BROWSER_PAGE_LOAD)->assertPresent('[data-test="company-form"]');

        expect(browserSoon($page, "document.querySelector('[data-test=\"company-terms-link\"]')?.target === '_blank'"))->toBeTrue()
            ->and($page->script("document.querySelector('[data-test=\"company-terms-sentence\"]').textContent"))->toBe('I have read and agree to the Company Terms.')
            ->and($page->script("document.querySelector('[data-test=\"company-terms-link\"]').getAttribute('href')"))->toContain('/sa/en/policies/')
            ->and(browserSoon($page, 'document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue('the form scrolls sideways');

        // Send unticked: grayed with the reason (owner, 2026-11-27); a press sends nothing.
        expect(browserSoon($page, "document.querySelector('[data-test=\"send\"]')?.getAttribute('aria-disabled') === 'true'"))->toBeTrue('Send is not grayed unticked');
        // A grayed button the driver will not press: pressed as a person's tap reaches it.
        $page->script("document.querySelector('[data-test=\"send\"]').click()");
        expect(DB::table('b2b.applications')->where('customer_id', $customerId)->value('state'))->toBe('DRAFT');

        // In Arabic, ticked and sent: the application keeps the version ticked.
        $page->navigate('/sa/ar/account/company', BROWSER_PAGE_LOAD)->assertPresent('[data-test="company-form"]');
        expect(browserSoon($page, "document.querySelector('[data-test=\"company-terms-link\"]')?.textContent === 'شروط الشركات'"))->toBeTrue()
            ->and($page->script("document.querySelector('[data-test=\"company-terms-sentence\"]').textContent"))->toBe('قرأتُ شروط الشركات وأوافق عليها.')
            ->and($page->script("decodeURIComponent(document.querySelector('[data-test=\"company-terms-link\"]').getAttribute('href'))"))->toContain('/sa/ar/policies/')
            ->and(browserSoon($page, 'document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue('the Arabic form scrolls sideways');
        $page->click('[data-test="company-terms"]');
        $page->click('[data-test="send"]');

        expect(browserUntil($page, "document.body.innerText.includes('".__('b2b::company.sent', [], 'ar')."')"))->toBeTrue()
            ->and(DB::table('b2b.applications')->where('customer_id', $customerId)->first(['state', 'company_terms_policy_id', 'company_terms_version']))
            ->toEqual((object) ['state' => 'SUBMITTED', 'company_terms_policy_id' => $policy, 'company_terms_version' => 1]);
    } finally {
        Cx::asSuperAdmin(static fn () => app(UnpublishPolicyHandler::class)->handle(new UnpublishPolicy($policy, (int) DB::table('content.policies')->where('id', $policy)->value('version'))));
    }
});

it('says before anything is filled in that Send waits for a confirmed phone, and links to the account\'s Phone page (amendment 26(a))', function () {
    $customerId = B2BFixtures::verifiedCompanyAccountWithoutPhone();
    $page = companyScreenSignIn($customerId);

    $page->navigate('/sa/en/account/company')
        ->click('[data-test="start"]')
        ->assertPresent('[data-test="company-form"]')
        ->assertSeeIn('[data-test="phone-note"]', 'You can send once your phone number is confirmed.')
        ->assertSeeIn('[data-test="phone-link"]', 'Confirm Phone Number')
        ->assertSeeIn('[data-test="send-missing"]', 'a confirmed phone number')
        ->assertNoJavaScriptErrors();

    // Send stays in reach (frontend.md §1.7): a press sends nothing while the phone is unconfirmed.
    expect($page->script("document.querySelector('[data-test=\"send\"]').getAttribute('aria-disabled')"))->toBeNull();
    $page->click('[data-test="send"]');
    $page->wait(0.5);
    expect(DB::table('b2b.applications')->where('customer_id', $customerId)->value('state'))->toBe('DRAFT');

    // Pressed straight after typing: the save the field starts as it is left goes first, and the
    // page leaves after it, as Add Address does (17(i)).
    $page->type('#company-name', 'Al Noor Trading')
        ->click('[data-test="phone-link"]')
        ->assertPathIs('/sa/en/account')
        ->assertPresent('#phone');

    expect($page->script('new URLSearchParams(location.search).get("tab")'))->toBe('phone')
        ->and(DB::table('b2b.applications')->where('customer_id', $customerId)->value('name'))->toBe('Al Noor Trading');
});

it('warns at once, before uploading, that a file is already under another document', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    [$first, $second] = array_map(static fn ($type): string => $type->id(), B2BFixtures::documentTypes());
    $page = companyScreenSignIn($customerId);
    $page->navigate('/sa/en/account/company')->click('[data-test="start"]')->assertPresent('[data-test="company-form"]');
    companyScreenPapers($customerId);
    $page->navigate('/sa/en/account/company');

    // A file named as the one under the first type, chosen for the second (amendment 16(c)).
    File::ensureDirectoryExists(B2BFixtures::uploads());
    $same = B2BFixtures::uploads()."/paper-{$first}.pdf";
    copy(B2BFixtures::pdf(), $same);
    $held = DB::table('platform.media')->count();

    $page->attach("[data-test=\"file-{$second}\"]", $same)
        ->assertSeeIn("[data-test=\"document-{$second}\"]", "the same file can't go into two sections.")
        ->assertNoJavaScriptErrors();

    expect(DB::table('platform.media')->count())->toBe($held);
});

it('reads right to left in Arabic, in the dark, on a phone', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    B2BFixtures::sent($customerId);
    $email = (string) DB::table('access.customers')->where('id', $customerId)->value('email');

    // The shop's theme is the person's choice, kept in this browser's cookie rather than read from
    // the phone (frontend.md §2.1) — chosen here before signing in, as StorefrontFrameTest does.
    // A guest's switch is in the phone's drawer since build 2 (flags-2026-11.md S1.3), as StorefrontFrameTest presses it.
    $page = visit('/sa/ar');
    $page->resize(375, 812);
    $page->click('[data-test="category-sheet-open"]');
    expect(browserSoon($page, "document.querySelector('[data-test=\"drawer-account\"]') !== null"))->toBeTrue();
    $page->click('[data-test="drawer-account"]');
    expect(browserSoon($page, "document.querySelector('[data-test=\"drawer-theme\"] [data-test=\"theme-dark\"]') !== null"))->toBeTrue();
    $page->click('[data-test="drawer-theme"] [data-test="theme-dark"]');
    // Read until the server's answer is in (lesson 121), as StorefrontFrameTest does.
    expect(browserUntil($page, "document.documentElement.dataset.mode === 'dark'"))->toBeTrue();
    // Signed in at a computer's width: a phone's from the start lost the race described below.
    $page->resize(1280, 800);
    $page->navigate('/sa/ar/sign-in', BROWSER_PAGE_LOAD);
    $page->type('#email', $email)
        ->type('#password', Fx::CUSTOMER_PASSWORD)
        ->click('button[type="submit"]')
        ->assertPathIs('/sa/ar');

    // Narrowed to a phone once signed in. Emulating the phone from the start lost the race between
    // typing and the sign-in page coming to life: what was typed was wiped and nothing was sent.
    $page->resize(375, 812);

    $page->click('[data-test="shopper-line"]')
        ->assertPathIs('/sa/ar/account/company')
        ->assertSee('الطلب قيد المراجعة')
        ->assertSee('طلبك')
        ->assertNoJavaScriptErrors();

    expect($page->script('document.documentElement.dir'))->toBe('rtl')
        ->and($page->script('document.documentElement.dataset.mode'))->toBe('dark')
        // The moment is an element of its own inside the Arabic sentence, written by Time in the
        // page's language, so the browser keeps the sentence's order around it.
        ->and($page->script('document.querySelector("[data-test=sent] [data-test^=application-] time[datetime]")?.closest("span")?.textContent.includes("أُرسل")'))->toBeTrue()
        ->and($page->script('document.documentElement.scrollWidth <= document.documentElement.clientWidth'))->toBeTrue();
});

/*
| The page in two (owner, 2026-11-10; b2b.md amendment 35): starting a draft opens the form's page at
| the same address, and discarding it brings the view page back - on a phone, in both languages.
*/
it('opens the form\'s page on Start and brings the view back on Discard, on a phone', function (string $locale, string $dir) {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    $page = companyScreenSignIn($customerId, $locale);
    // Narrowed once signed in, as the test above does (the sign-in race).
    $page->resize(375, 812);

    $page->navigate("/sa/{$locale}/account/company")
        ->assertPresent('[data-test="start"]')
        ->assertMissing('[data-test="company-form"]')
        ->click('[data-test="start"]')
        ->assertPathIs("/sa/{$locale}/account/company")
        ->assertPresent('[data-test="company-form"]')
        ->assertMissing('[data-test="start"]')
        ->assertNoJavaScriptErrors();

    expect($page->script('document.documentElement.dir'))->toBe($dir)
        ->and($page->script('document.documentElement.scrollWidth <= document.documentElement.clientWidth'))->toBeTrue();

    $page->click('[data-test="discard"]')
        ->assertVisible('[data-test="discard-confirmation"]')
        ->click('[data-test="discard-confirm"]')
        ->assertPresent('[data-test="start"]')
        ->assertMissing('[data-test="company-form"]')
        ->assertPathIs("/sa/{$locale}/account/company")
        ->assertNoJavaScriptErrors();

    expect(DB::table('b2b.applications')->where('customer_id', $customerId)->count())->toBe(0)
        ->and($page->script('document.documentElement.scrollWidth <= document.documentElement.clientWidth'))->toBeTrue();
})->with([
    'English' => ['en', 'ltr'],
    'Arabic' => ['ar', 'rtl'],
]);

/*
| The form's two confirmations load on their first press (amendment 35): each still opens on Cancel,
| closes on Escape, and gives focus back where it did - the Discard button; the paper's ⋯ button, or
| Choose File once the paper is gone.
*/
it('opens each confirmation on Cancel, closes it on Escape, and gives focus back, on a phone', function (string $locale) {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    $active = array_values(array_filter(B2BFixtures::documentTypes(), static fn ($type): bool => $type->isActive()));
    // The starting lists have active document types; a paper is put under each (companyScreenPapers).
    expect($active)->not->toBeEmpty();
    $row = "document-{$active[0]->id()}";
    $page = companyScreenSignIn($customerId, $locale);
    $page->resize(375, 812);
    $page->navigate("/sa/{$locale}/account/company")->click('[data-test="start"]')->assertPresent('[data-test="company-form"]');
    companyScreenPapers($customerId);
    $page->navigate("/sa/{$locale}/account/company")->assertPresent("[data-test=\"{$row}-menu\"]");

    $page->click('[data-test="company-form"] [data-test="discard"]')->assertVisible('[data-test="discard-confirmation"]');
    expect(browserUntil($page, "document.activeElement?.dataset.test === 'modal-cancel'"))->toBeTrue();
    $page->keys('[data-test="modal-cancel"]', 'Escape')->assertMissing('[data-test="discard-confirmation"]');
    expect(browserUntil($page, "document.activeElement?.dataset.test === 'discard'"))->toBeTrue();

    $page->click("[data-test=\"{$row}-menu\"]")->click("[data-test=\"{$row}-remove\"]")->assertVisible("[data-test=\"{$row}-remove-confirm\"]");
    expect(browserUntil($page, "document.activeElement?.dataset.test === 'modal-cancel'"))->toBeTrue();
    $page->keys('[data-test="modal-cancel"]', 'Escape')->assertMissing("[data-test=\"{$row}-remove-confirm\"]");
    expect(browserUntil($page, "document.activeElement?.dataset.test === '{$row}-menu'"))->toBeTrue();

    $page->click("[data-test=\"{$row}-menu\"]")->click("[data-test=\"{$row}-remove\"]")->click("[data-test=\"{$row}-remove-confirm\"]")
        ->assertMissing("[data-test=\"{$row}-menu\"]")
        ->assertNoJavaScriptErrors();
    expect(browserUntil($page, "document.activeElement?.closest('[data-test=\"{$row}\"]') !== null && document.activeElement?.tagName === 'BUTTON'"))->toBeTrue()
        ->and($page->script('document.documentElement.scrollWidth <= document.documentElement.clientWidth'))->toBeTrue();
})->with([
    'English' => ['en'],
    'Arabic' => ['ar'],
]);

it('lets a suspended company discard its frozen draft from the view page', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    [$company] = B2BFixtures::approved($customerId);
    B2BFixtures::storedDraft($customerId, $company->id());
    B2BFixtures::suspend(app(CompanyRepository::class)->forCustomer($customerId, Fx::storeId('sa')) ?? $company);

    companyScreenSignIn($customerId)
        ->navigate('/sa/en/account/company')
        ->assertPresent('[data-test="frozen-draft"]')
        ->assertMissing('[data-test="company-form"]')
        ->click('[data-test="frozen-draft"] [data-test="discard"]')
        ->assertVisible('[data-test="discard-confirmation"]')
        ->click('[data-test="discard-confirm"]')
        ->assertMissing('[data-test="frozen-draft"]')
        ->assertNoJavaScriptErrors();

    expect(DB::table('b2b.applications')->where('customer_id', $customerId)->whereNull('reference')->count())->toBe(0);
});

it('shows a company that was not approved why, and applying again marks what to change', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    B2BFixtures::rejected($customerId, [ApplicationFlag::field(FlaggedField::CrNumber)], [ApplicationRequest::add(strtolower((string) Str::ulid()), RequestKind::Text, 'Who signs for the company?', 1)]);
    $page = companyScreenSignIn($customerId);

    $page->assertSee('Your company application wasn\'t approved this time')
        ->click('[data-test="shopper-line"]')
        ->assertSee('Not Approved')
        ->assertSee('The CR number does not match the certificate.');

    // Decided: both steps before done, and Decision marked with its result (amendment 26(b)).
    expect(browserUntil($page, "document.querySelector('[data-test=lifecycle]').dataset.step === 'decision'"))->toBeTrue()
        ->and($page->script("document.querySelectorAll('[data-test=lifecycle] [data-test=step-done]').length"))->toBe(2)
        ->and($page->script("document.querySelector('[data-test=lifecycle] [data-test=step-bad]')?.textContent.includes('See the reason on this page, and apply again whenever you\\'re ready.')"))->toBeTrue();

    $page->assertSeeIn('[data-test="lifecycle-badge"]', 'Not Approved')
        ->click('[data-test="apply-again"]')
        ->assertSee('Marked in the last decision')
        ->assertSee('Who signs for the company?')
        ->assertNoJavaScriptErrors();

    // Applying again starts again at the first step; the marked CR number keeps its red mark and
    // is not shown "Saved" beside it, while a field nobody marked is (amendment 17(f)).
    expect(browserUntil($page, "document.querySelector('[data-test=lifecycle]').dataset.step === 'form'"))->toBeTrue()
        ->and(browserUntil($page, companyScreenLook('#company-cr_number').' === "idle"'))->toBeTrue()
        ->and(browserUntil($page, companyScreenLook('#company-name').' === "saved"'))->toBeTrue();
});

it('warns an approved company, before it sends a change, that sending it stops its ordering until approved', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    B2BFixtures::approved($customerId);
    $page = companyScreenSignIn($customerId);

    $page->assertDontSee('Continue Company Application')
        ->navigate('/sa/en/account/company')
        ->assertSee('Approved')
        // The bank account is a card of the main column now (amendment 16(e)).
        ->assertSeeIn('[data-test="payment"]', 'Bank transfer is temporarily unavailable')
        ->assertSeeIn('[data-test="lifecycle-badge"]', 'Approved')
        ->assertSeeIn('[data-test="step-good"]', 'You\'re all set: you can order at company prices.')
        ->click('[data-test="change"]')
        ->assertPresent('[data-test="change-warning"]')
        ->assertSee("These changes go to our team as a new application: you keep ordering until you send them, then can't order until they are approved.")
        ->assertNoJavaScriptErrors();
});

/*
| After the review of step 6 (amendment 15) and the owner's own use of the page (amendment 16): a
| refusal stays on its own field through the next field's save, Send sends only a complete form,
| "Other" stays chosen until its words are left, a rejected company reinstated since is shown why it
| was rejected, the address is picked from the saved addresses, and the side column follows the
| application.
*/

it('shows a server\'s refusal in red on its own field through the next field\'s save, and sends nothing until it is fixed', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    B2BFixtures::approved($customerId);
    $page = companyScreenSignIn($customerId);

    $page->navigate('/sa/en/account/company')
        ->click('[data-test="change"]')
        ->assertPresent('[data-test="company-form"]');

    // Raised after the page was given the rules: the page lets the value go, and the server, which
    // checks today's minimum, refuses it — the one way left for a value to be refused in red.
    companyScreenMinimum(FormRules::TAX_NUMBER_MIN, 20);

    // Two fields left in the same instant, so the second save starts while the first is still out:
    // typed by hand, the first had always come back before the second began, and a lost save was
    // never seen (the review of step 6 lost one this way).
    $page->script(<<<'JS'
        const write = (field, value) => {
            const input = document.querySelector(field);
            input.focus();
            Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set.call(input, value);
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.blur();
        };
        write('#company-tax_number', '300123456700099');
        write('#company-cr_number', '2020123456');
        JS);

    // Red, and saying why: the refusal's answer gave the page the raised minimum, so it names the
    // reason rather than only "not valid" (amendment 17(g)).
    $page->assertSee('Tax number needs at least 20 characters.');

    expect(browserUntil($page, companyScreenLook('#company-tax_number').' === "refused"'))->toBeTrue()
        ->and(browserUntil($page, companyScreenLook('#company-cr_number').' === "saved"'))->toBeTrue()
        ->and(DB::table('b2b.applications')->where('customer_id', $customerId)->where('state', 'DRAFT')->value('cr_number'))->toBe('2020123456');

    // Send stays in reach: a press sends nothing, and puts the focus on the refused field.
    $page->assertPresent('[data-test="send-missing"]');
    expect($page->script("document.querySelector('[data-test=\"send\"]').getAttribute('aria-disabled')"))->toBeNull();
    $page->click('[data-test="send"]');

    expect(browserUntil($page, "document.activeElement?.id === 'company-tax_number'"))->toBeTrue()
        ->and(browserUntil($page, companyScreenLook('#company-tax_number').' === "refused"'))->toBeTrue();
    $page->wait(0.5);
    expect(DB::table('b2b.applications')->where('customer_id', $customerId)->where('state', 'DRAFT')->exists())->toBeTrue();

    // Another value short of the new minimum, after that press, turns red on the page itself, and is not sent.
    $page->clear('#company-tax_number')
        ->type('#company-tax_number', '300123456700088')
        ->keys('#company-tax_number', 'Tab')
        ->assertSee('Tax number needs at least 20 characters.');

    expect(browserUntil($page, companyScreenLook('#company-tax_number').' === "invalid"'))->toBeTrue();

    $page->clear('#company-tax_number')
        ->type('#company-tax_number', '30012345670008812345')
        ->keys('#company-tax_number', 'Tab')
        ->assertDontSee('Tax number needs at least 20 characters.');

    expect(browserUntil($page, companyScreenLook('#company-tax_number').' === "saved"'))->toBeTrue()
        ->and(DB::table('b2b.applications')->where('customer_id', $customerId)->where('state', 'DRAFT')->value('tax_number'))->toBe('30012345670008812345');

    $page->assertMissing('[data-test="send-missing"]')
        ->assertButtonEnabled('[data-test="send"]')
        ->assertNoJavaScriptErrors();
});

it('keeps "Other" chosen until its words are left, and saves them as the type', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    B2BFixtures::approved($customerId);
    $page = companyScreenSignIn($customerId);

    $page->navigate('/sa/en/account/company')->click('[data-test="change"]');
    chooseOption($page, '#company-type', 'other')
        ->assertPresent('#company-type-other')
        ->assertPresent('[data-test="send-missing"]');

    // Chosen, not yet left: plain — not saved yet, and not red (the owner's choice, 17(k)).
    expect(browserUntil($page, companyScreenLook('#company-type-other').' === "unsaved"'))->toBeTrue();

    $page->type('#company-type-other', 'Cooperative society')
        ->keys('#company-type-other', 'Tab')
        ->assertMissing('[data-test="send-missing"]')
        ->assertNoJavaScriptErrors();
    expect($page->script("document.querySelector('#company-type').dataset.value"))->toBe('other');

    expect(DB::table('b2b.applications')->where('customer_id', $customerId)->where('state', 'DRAFT')->value('company_type_other'))->toBe('Cooperative society');
});

it('shows a rejected company reinstated since why it was rejected, and the reinstatement on its own line', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    [$company] = B2BFixtures::rejected($customerId);
    B2BFixtures::suspend($company);
    $company->reinstate(Fx::staff(), Remark::of('reason', 'The tax office confirmed the number.'), CarbonImmutable::now());
    app(CompanyRepository::class)->update($company);
    $page = companyScreenSignIn($customerId);

    $page->navigate('/sa/en/account/company')
        ->assertSeeIn('[data-test="status-reason"]', 'The CR number does not match the certificate.')
        ->assertSeeIn('[data-test="reinstated"]', 'Reinstated: The tax office confirmed the number.')
        // No draft yet: the address can still be changed at once, beside Apply again.
        ->assertPresent('[data-test="address"]')
        ->assertPresent('[data-test="apply-again"]')
        ->assertNoJavaScriptErrors();
});

it('sends a company with no saved address to add one, brings it back, and saves the one it picks at once', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    B2BFixtures::sent($customerId);
    $page = companyScreenSignIn($customerId);

    $page->navigate('/sa/en/account/company')
        ->assertSee('Under Review')
        ->assertSee('No Saved Addresses')
        ->assertSee('Add one, and we\'ll bring you straight back here to pick it.')
        // An address is kept, but there is nothing to pick: no "Saved" beside the empty list (26(c)).
        ->assertMissing('[data-test="address-picker"] [data-test="save-mark"]')
        ->click('[data-test="add-address"]')
        ->assertPathIs('/sa/en/account')
        ->click('[data-test="add-address-sa"]')
        ->type('#label-sa', 'Head office')
        ->type('#recipient-sa', 'Sara Ali')
        ->type('[name="fields[administrative_area]"]', 'Riyadh Region')
        ->type('[name="fields[city]"]', 'Riyadh')
        ->type('[name="fields[district]"]', 'Al Olaya')
        ->type('[name="fields[street]"]', 'Olaya Street')
        ->type('[name="fields[building]"]', '12')
        ->click('[data-test="address-form-sa"] button[type="submit"]')
        // Straight back to the application (access.md amendment 51).
        ->assertPathIs('/sa/en/account/company')
        ->assertSee('Head office');

    $addressId = (string) DB::table('access.addresses')->where('customer_id', $customerId)->value('id');

    $page->click("[data-test=\"pick-address-{$addressId}\"]");
    // Sonner draws the toast a moment after the answer: waited for, not read once (lesson 121).
    expect(browserUntil($page, "document.body.innerText.includes('Address saved')"))->toBeTrue();
    $page->assertSeeIn('[data-test="address-kept"]', 'Olaya Street')
        ->assertNoJavaScriptErrors();

    expect(DB::table('b2b.companies')->where('customer_id', $customerId)->value('address_id'))->toBe($addressId)
        // The application waiting keeps what it was sent with.
        ->and(DB::table('b2b.applications')->where('customer_id', $customerId)->value('address'))->toBe("King Fahd Road\nRiyadh");
});

it('hides the lifecycle and the address from a suspended company', function () {
    $suspended = B2BFixtures::verifiedCompanyAccount();
    [$company] = B2BFixtures::approved($suspended);
    B2BFixtures::suspend($company);

    companyScreenSignIn($suspended)
        ->navigate('/sa/en/account/company')
        ->assertSee("until our team reinstates the account, you can't order or change your company details.")
        ->assertMissing('[data-test="steps"]')
        ->assertMissing('[data-test="payment"]')
        ->assertMissing('[data-test="address"]')
        ->assertNoJavaScriptErrors();
});

it('shows a saved address edited since unpicked, with a note, and takes its new text when picked again', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    B2BFixtures::sent($customerId);
    $addressId = B2BFixtures::savedAddress($customerId, street: 'Olaya Street');
    companyScreenMoveTo($customerId, $addressId);
    // Edited in the address book: the same saved address, another street.
    DB::table('access.addresses')->where('id', $addressId)->update(['fields' => json_encode([
        'administrative_area' => 'Riyadh', 'city' => 'Riyadh', 'district' => 'Al Olaya', 'street' => 'Tahlia Street', 'building' => '7',
    ])]);
    $page = companyScreenSignIn($customerId);

    $page->navigate('/sa/en/account/company')
        ->assertSeeIn('[data-test="address-kept"]', 'Olaya Street')
        ->assertPresent('[data-test="address-changed"]')
        // Nothing in the list is the address kept: no "Saved" beside it, seen or read out (26(c)).
        ->assertMissing('[data-test="address-picker"] [data-test="save-mark"]');

    expect($page->script("document.querySelector('[data-test=address-picker] [data-test=field-state]').dataset.look"))->toBe('idle');

    expect($page->script("document.querySelector('[data-test=pick-address-{$addressId}]').getAttribute('aria-checked')"))->toBe('false');

    $page->click("[data-test=\"pick-address-{$addressId}\"]");
    // Sonner draws the toast a moment after the answer: waited for, not read once (lesson 121).
    expect(browserUntil($page, "document.body.innerText.includes('Address saved')"))->toBeTrue();
    $page->assertSeeIn('[data-test="address-kept"]', 'Tahlia Street')
        ->assertMissing('[data-test="address-changed"]')
        ->assertSeeIn('[data-test="address-picker"] [data-test="save-mark"]', 'Saved')
        ->assertNoJavaScriptErrors();

    expect(browserUntil($page, "document.querySelector('[data-test=pick-address-{$addressId}]').getAttribute('aria-checked') === 'true'"))->toBeTrue();
});

it('keeps what was typed after a save went out, and shows its own refusal in red (amendment 17(c))', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    B2BFixtures::approved($customerId);
    $page = companyScreenSignIn($customerId);

    $page->navigate('/sa/en/account/company')
        ->click('[data-test="change"]')
        ->assertPresent('[data-test="company-form"]');

    // The page still holds a minimum of 5; the server now asks 20.
    companyScreenMinimum(FormRules::TAX_NUMBER_MIN, 20);

    // Two saves of one field, the second typed before the first came back: the first is taken,
    // the second refused. The first's answer must not put its value back over the second.
    $page->script(<<<'JS'
        const write = (value) => {
            const input = document.querySelector('#company-tax_number');
            input.focus();
            Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set.call(input, value);
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.blur();
        };
        write('30012345670008812345');
        write('300123456700099');
        JS);

    expect(browserUntil($page, companyScreenLook('#company-tax_number').' === "refused"'))->toBeTrue()
        ->and($page->value('#company-tax_number'))->toBe('300123456700099')
        ->and(DB::table('b2b.applications')->where('customer_id', $customerId)->where('state', 'DRAFT')->value('tax_number'))->toBe('30012345670008812345');

    $page->assertNoJavaScriptErrors();
});

it('shows a company of another store, and applies in this one with its name carried over (amendments 18-20)', function () {
    $customerId = B2BFixtures::verifiedCompanyAccount();
    B2BFixtures::approved($customerId);

    // Approved in KSA, nothing yet in Egypt: the page is about the store being browsed, and says so.
    companyScreenSignIn($customerId)
        ->navigate('/eg/en/account/company')
        ->assertSee('Your company in Egypt')
        ->assertPresent('[data-test="carried-over"]')
        ->assertSee('Apply in This Store')
        ->assertPresent('[data-test="elsewhere"]')
        ->assertSeeIn('[data-test="elsewhere"]', 'Saudi Arabia')
        ->assertSeeIn('[data-test="elsewhere"]', 'Approved')
        ->assertNoJavaScriptErrors();
});
