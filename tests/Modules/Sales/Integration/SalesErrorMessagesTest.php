<?php

declare(strict_types=1);

use App\Http\FormErrors;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Lang;
use Modules\Sales\Domain\Exception\AddressInOtherStore;
use Modules\Sales\Domain\Exception\AddressNotUsable;
use Modules\Sales\Domain\Exception\BlockerNotPassed;
use Modules\Sales\Domain\Exception\CheckoutTryNotFound;
use Modules\Sales\Domain\Exception\DealershipHasMoney;
use Modules\Sales\Domain\Exception\InvalidOrderChange;
use Modules\Sales\Domain\Exception\InvalidSalesAttribute;
use Modules\Sales\Domain\Exception\MayNotOrder;
use Modules\Sales\Domain\Exception\MoneyComesToStore;
use Modules\Sales\Domain\Exception\MoneyGoesToDealership;
use Modules\Sales\Domain\Exception\NoDealership;
use Modules\Sales\Domain\Exception\NotCancellable;
use Modules\Sales\Domain\Exception\NotEditable;
use Modules\Sales\Domain\Exception\NotForYourAccount;
use Modules\Sales\Domain\Exception\NotOrderable;
use Modules\Sales\Domain\Exception\NotShippable;
use Modules\Sales\Domain\Exception\OnlinePaymentNotVoidable;
use Modules\Sales\Domain\Exception\OrderNotFound;
use Modules\Sales\Domain\Exception\PaymentBeingConfirmed;
use Modules\Sales\Domain\Exception\PaymentInProgress;
use Modules\Sales\Domain\Exception\PaymentLinkEnded;
use Modules\Sales\Domain\Exception\PaymentRequestNotAllowed;
use Modules\Sales\Domain\Exception\QuoteChanged;
use Modules\Sales\Domain\Exception\QuoteExpired;
use Modules\Sales\Domain\Exception\QuoteNotFound;
use Modules\Sales\Domain\Exception\RefundTooLarge;
use Modules\Sales\Domain\Exception\ReturnNotAllowed;
use Modules\Sales\Domain\Exception\ReturnNotFound;
use Modules\Sales\Domain\Exception\SalesError;
use Modules\Sales\Domain\Exception\ShippingFeeNotSet;
use Modules\Sales\Domain\Exception\SignInToUseCoupon;
use Modules\Sales\Domain\Exception\TermsChanged;
use Modules\Sales\Domain\Exception\TermsMissing;
use Modules\Sales\Domain\Exception\TermsNotAccepted;
use Modules\Sales\Domain\Exception\TestOrderNotShippable;
use Modules\Sales\Domain\Exception\TooManyCouponTries;
use Modules\Sales\Domain\Exception\TooManyFiles;
use Modules\Sales\Domain\Exception\TooManyPaymentTries;
use Modules\Sales\Domain\Exception\TooManyWaitingOrders;
use Modules\Sales\Domain\Exception\WayToPayNotOffered;
use Shared\Domain\Error\ErrorCategory;

/*
| What a person reads when Sales refuses something (sales.md §7): each error in their language,
| through the same FormErrors every screen uses, never the English written for the log — and each
| with the type and the status the spec gives it.
*/

/**
 * @return array<string, array{0: SalesError, 1: string, 2: ErrorCategory}>
 */
function salesErrors(): array
{
    return [
        'MayNotOrder' => [new MayNotOrder, 'sales.may_not_order', ErrorCategory::Forbidden],
        'NotForYourAccount' => [new NotForYourAccount, 'sales.not_for_your_account', ErrorCategory::Forbidden],
        'NotOrderable' => [new NotOrderable, 'sales.not_orderable', ErrorCategory::Invalid],
        'AddressNotUsable' => [new AddressNotUsable, 'sales.address_not_usable', ErrorCategory::Invalid],
        'AddressInOtherStore' => [new AddressInOtherStore('01J9STORE000000000000000AE', 'ae', 'المتجر', 'The UAE Store'), 'sales.address_in_other_store', ErrorCategory::Invalid],
        'ShippingFeeNotSet' => [new ShippingFeeNotSet, 'sales.shipping_fee_not_set', ErrorCategory::Conflict],
        'NoDealership' => [new NoDealership, 'sales.no_dealership', ErrorCategory::Conflict],
        'MoneyGoesToDealership' => [new MoneyGoesToDealership, 'sales.money_goes_to_dealership', ErrorCategory::Conflict],
        'MoneyComesToStore' => [new MoneyComesToStore, 'sales.money_comes_to_store', ErrorCategory::Conflict],
        'DealershipHasMoney' => [new DealershipHasMoney, 'sales.dealership_has_money', ErrorCategory::Conflict],
        'WayToPayNotOffered' => [new WayToPayNotOffered, 'sales.way_to_pay_not_offered', ErrorCategory::Invalid],
        'SignInToUseCoupon' => [new SignInToUseCoupon, 'sales.sign_in_to_use_coupon', ErrorCategory::Invalid],
        'TooManyCouponTries' => [new TooManyCouponTries(360), 'sales.too_many_coupon_tries', ErrorCategory::Forbidden],
        'TooManyPaymentTries' => [new TooManyPaymentTries(360), 'sales.too_many_payment_tries', ErrorCategory::TooMany],
        'PaymentInProgress' => [new PaymentInProgress, 'sales.payment_in_progress', ErrorCategory::Conflict],
        'PaymentBeingConfirmed' => [new PaymentBeingConfirmed, 'sales.payment_being_confirmed', ErrorCategory::Conflict],
        'PaymentLinkEnded' => [new PaymentLinkEnded, 'sales.payment_link_ended', ErrorCategory::Conflict],
        'PaymentRequestNotAllowed' => [new PaymentRequestNotAllowed, 'sales.payment_request_not_allowed', ErrorCategory::Conflict],
        'CheckoutTryNotFound' => [new CheckoutTryNotFound, 'sales.checkout_try_not_found', ErrorCategory::NotFound],
        'TermsNotAccepted' => [new TermsNotAccepted, 'sales.terms_not_accepted', ErrorCategory::Invalid],
        'TermsMissing' => [new TermsMissing, 'sales.terms_missing', ErrorCategory::Forbidden],
        'TermsChanged' => [new TermsChanged, 'sales.terms_changed', ErrorCategory::Conflict],
        'TestOrderNotShippable' => [new TestOrderNotShippable, 'sales.test_order_not_shippable', ErrorCategory::Invalid],
        'OnlinePaymentNotVoidable' => [new OnlinePaymentNotVoidable, 'sales.online_payment_not_voidable', ErrorCategory::Invalid],
        'TooManyWaitingOrders' => [new TooManyWaitingOrders(3), 'sales.too_many_waiting_orders', ErrorCategory::Conflict],
        'BlockerNotPassed' => [new BlockerNotPassed('EMAIL_NOT_VERIFIED'), 'sales.blocker_not_passed', ErrorCategory::Invalid],
        'QuoteNotFound' => [new QuoteNotFound, 'sales.quote_not_found', ErrorCategory::NotFound],
        'QuoteExpired' => [new QuoteExpired, 'sales.quote_expired', ErrorCategory::Conflict],
        'QuoteChanged' => [new QuoteChanged, 'sales.quote_changed', ErrorCategory::Conflict],
        'NotCancellable' => [new NotCancellable, 'sales.not_cancellable', ErrorCategory::Conflict],
        'NotEditable' => [new NotEditable, 'sales.not_editable', ErrorCategory::Conflict],
        'NotShippable' => [new NotShippable, 'sales.not_shippable', ErrorCategory::Conflict],
        'ReturnNotAllowed' => [new ReturnNotAllowed, 'sales.return_not_allowed', ErrorCategory::Conflict],
        'TooManyFiles' => [new TooManyFiles, 'sales.too_many_files', ErrorCategory::Conflict],
        'RefundTooLarge' => [new RefundTooLarge, 'sales.refund_too_large', ErrorCategory::Conflict],
        'InvalidOrderChange' => [new InvalidOrderChange, 'sales.invalid_order_change', ErrorCategory::Conflict],
        'OrderNotFound' => [new OrderNotFound, 'sales.order_not_found', ErrorCategory::NotFound],
        'ReturnNotFound' => [new ReturnNotFound, 'sales.return_not_found', ErrorCategory::NotFound],
        'InvalidSalesAttribute' => [new InvalidSalesAttribute('quantity', 'above the maximum'), 'sales.invalid_sales_attribute', ErrorCategory::Invalid],
    ];
}

/**
 * @return list<class-string<SalesError>>
 */
function salesErrorClassesInFolder(): array
{
    $classes = [];

    foreach (glob(dirname(__DIR__, 4).'/src/Modules/Sales/Domain/Exception/*.php') ?: [] as $file) {
        /** @var class-string<SalesError> $class */
        $class = 'Modules\\Sales\\Domain\\Exception\\'.basename($file, '.php');

        if (! (new ReflectionClass($class))->isAbstract()) {
            $classes[] = $class;
        }
    }

    sort($classes);

    return $classes;
}

it('checks every error in the module\'s folder, and the folder holds them all', function () {
    $listed = array_map(static fn (array $row): string => $row[0]::class, array_values(salesErrors()));
    sort($listed);

    expect(salesErrorClassesInFolder())->toHaveCount(39)
        ->and(salesErrorClassesInFolder())->toBe($listed);
});

it('gives each error its own type, its status, and a title and a message in both languages', function (SalesError $error, string $type, ErrorCategory $category) {
    expect($error->type())->toBe($type)
        ->and($error->category())->toBe($category);

    $name = substr($type, strlen('sales.'));

    foreach (['ar', 'en'] as $locale) {
        foreach (['title', 'detail'] as $part) {
            expect(Lang::hasForLocale("sales::errors.{$name}.{$part}", $locale))->toBeTrue("sales::errors.{$name}.{$part} has no {$locale} text");
        }
    }
})->with(salesErrors());

it('gives no two errors one type', function () {
    $types = array_map(static fn (array $row): string => $row[0]->type(), array_values(salesErrors()));

    expect($types)->toBe(array_values(array_unique($types)));
});

it('names a refused value as a word, never as its key', function () {
    App::setLocale('en');
    expect(FormErrors::message(new InvalidSalesAttribute('way_to_pay', 'not offered')))->toBe('The way to pay isn\'t valid. Check it and try again.');
});

it('has a word in both languages for every value a refusal can name', function (string $field) {
    foreach (['ar', 'en'] as $locale) {
        expect(Lang::hasForLocale("sales::errors.fields.{$field}", $locale))->toBeTrue("no {$locale} word for {$field}");
    }
})->with(function (): array {
    // Every name a refusal is thrown with in Sales's code, and the two its money input passes by variable.
    $names = ['reference', 'note'];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 4).'/src/Modules/Sales', FilesystemIterator::SKIP_DOTS)) as $file) {
        preg_match_all("/InvalidSalesAttribute\\('([a-z_]+)'/", (string) file_get_contents((string) $file), $found);
        $names = [...$names, ...$found[1]];
    }

    return array_values(array_unique($names));
});

it('never shows the English written for the log', function (SalesError $error) {
    App::setLocale('ar');

    expect(FormErrors::message($error))->not->toBe($error->getMessage());
})->with(salesErrors());
