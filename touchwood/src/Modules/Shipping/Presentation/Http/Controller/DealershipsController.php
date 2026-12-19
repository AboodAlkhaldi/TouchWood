<?php

declare(strict_types=1);

namespace Modules\Shipping\Presentation\Http\Controller;

use App\Http\FormErrors;
use App\Http\Page;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Modules\Platform\Public\Contracts\StoreChoices;
use Modules\Platform\Public\Dto\StoreDto;
use Modules\Shipping\Application\Command\SaveDealership\SaveDealership;
use Modules\Shipping\Application\Command\SaveDealership\SaveDealershipHandler;
use Modules\Shipping\Application\Command\SetDeliveryMode\SetDeliveryMode;
use Modules\Shipping\Application\Command\SetDeliveryMode\SetDeliveryModeHandler;
use Modules\Shipping\Application\Command\SetStaffContactOnly\SetStaffContactOnly;
use Modules\Shipping\Application\Command\SetStaffContactOnly\SetStaffContactOnlyHandler;
use Modules\Shipping\Application\Query\ListDealerships\ListDealershipsHandler;
use Modules\Shipping\Application\Query\ViewDealership\ViewDealershipHandler;
use Modules\Shipping\Domain\Exception\AreaTaken;
use Modules\Shipping\Domain\Exception\InvalidShippingInput;
use Modules\Shipping\Presentation\Http\Resource\DealershipPages;
use Shared\Application\Unauthorized;
use Shared\Domain\Error\DomainError;
use Shared\Domain\Text\LatinDigits;
use Shared\Domain\ValueObject\Money;
use Shared\Domain\ValueObject\MoneyException;

/*
| Shipping › Dealerships (changes-2026-12.md §3.2 #3, §3.3, §3.6; P8, P9): the list with the store's mode and its
| staff-contact switch at the top, and each dealership's Orders tab - its order side, saved whole - with the area picker,
| one level at a time. Every post names its store (`store`, its code) and asks the handlers, which authorize again: the
| mode and the switch a Super Admin's (`shipping.mode.manage`), the order side the carriers' manager's (P9).
*/
final readonly class DealershipsController
{
    /** @var list<string> */
    private const array WORDS = ['shipping::admin_dealerships', 'shipping::admin_prices', 'shipping::errors', 'admin'];

    /** The form's own boxes, where a refusal naming one is said. */
    private const array FIELDS = ['emails', 'email_locale', 'notes', 'areas'];

    public function __construct(
        private Page $page,
    ) {}

    public function index(Request $request, DealershipPages $pages, ListDealershipsHandler $dealerships): Response
    {
        return $this->page->render('Shipping/Admin/Dealerships/Index', $pages->list(self::query($request, 'store'), $dealerships)->toArray(), self::WORDS);
    }

    public function show(Request $request, string $partner, DealershipPages $pages, ViewDealershipHandler $view): Response
    {
        return $this->page->render('Shipping/Admin/Dealerships/Show', $pages->dealership(self::query($request, 'store'), $partner, $view, self::query($request, 'from'), self::query($request, 'to'))->toArray(), self::WORDS);
    }

    /** The area picker: a country's regions (`?country=`), or a region's cities (`&region=`). */
    public function places(Request $request, DealershipPages $pages): JsonResponse
    {
        return response()->json($pages->pick(self::query($request, 'store'), self::query($request, 'country'), self::query($request, 'region')));
    }

    /** Carriers ↔ Dealerships: a Super Admin's only; dealerships turn staff contact only On with them (R3-3). */
    public function mode(Request $request, StoreChoices $choices, SetDeliveryModeHandler $handler): RedirectResponse
    {
        return self::act($request, function () use ($request, $choices, $handler): void {
            $handler->handle(new SetDeliveryMode(self::storeOf($request, $choices)->id, self::text($request, 'mode') ?? ''));
        }, 'shipping::admin_dealerships.toast.mode');
    }

    /** "Dealership orders: staff contact only": a Super Admin's only, saved when it flips. */
    public function staffContact(Request $request, StoreChoices $choices, SetStaffContactOnlyHandler $handler): RedirectResponse
    {
        // Said outright, true or false: a missing or garbled value is refused, never read as Off.
        $request->validate(['on' => ['required', 'boolean']]);
        $on = $request->boolean('on');

        return self::act($request, function () use ($request, $choices, $handler, $on): void {
            $handler->handle(new SetStaffContactOnly(self::storeOf($request, $choices)->id, $on));
        }, $on ? 'shipping::admin_dealerships.toast.staff_on' : 'shipping::admin_dealerships.toast.staff_off');
    }

    /** Save on the Orders tab: the order side whole, at the version the page read. "Receives orders" said outright too. */
    public function save(Request $request, string $partner, StoreChoices $choices, SaveDealershipHandler $handler): RedirectResponse
    {
        $request->validate(['active' => ['required', 'boolean']]);

        return self::act($request, function () use ($request, $partner, $choices, $handler): void {
            $store = self::storeOf($request, $choices);
            $groups = [];
            $posted = $request->input('groups');

            foreach (is_array($posted) ? $posted : [] as $group) {
                $places = is_array($group) && is_array($group['places'] ?? null) ? array_values(array_filter($group['places'], 'is_string')) : [];
                $fee = is_array($group) && is_string($group['fee'] ?? null) && trim($group['fee']) !== '' ? self::amount($group['fee'], $store) : null;
                $groups[] = ['fee' => $fee, 'places' => $places];
            }

            $emails = $request->input('emails');
            $version = $request->input('version');

            $handler->handle(new SaveDealership(
                $store->id,
                strtolower($partner),
                is_numeric($version) ? (int) $version : -1,
                is_array($emails) ? array_values(array_filter($emails, 'is_string')) : [],
                self::text($request, 'email_locale') ?? '',
                $request->boolean('active'),
                is_string($request->input('notes')) ? (string) $request->input('notes') : null,
                $groups,
            ));
        }, 'shipping::admin_dealerships.toast.saved');
    }

    /**
     * The store the form names, where the reader may see the screens; the handler asks for its own permission there.
     *
     * @throws Unauthorized
     */
    private static function storeOf(Request $request, StoreChoices $choices): StoreDto
    {
        $code = self::text($request, 'store') ?? throw new Unauthorized(DealershipPages::JOBS[0]);

        return $choices->chosen($code, ...DealershipPages::JOBS) ?? throw new Unauthorized(DealershipPages::JOBS[0]);
    }

    /**
     * A fee typed in the store's currency and decimals, Latin digits made, in its smallest unit.
     *
     * @throws InvalidShippingInput
     */
    private static function amount(string $typed, StoreDto $store): int
    {
        try {
            return Money::fromDecimal(LatinDigits::of(trim($typed)), $store->currencyCode, $store->currencyExponent)->minorUnits;
        } catch (MoneyException) {
            throw new InvalidShippingInput('areas', 'amount');
        }
    }

    /**
     * Does the work and answers with the toast, or with the refusal - beside its own box when it names one; otherwise at
     * the top. An area another dealership serves is said beside the areas.
     *
     * @param  Closure(): mixed  $work
     */
    private static function act(Request $request, Closure $work, string $done): RedirectResponse
    {
        try {
            $work();
        } catch (InvalidShippingInput $error) {
            if (in_array($error->field, self::FIELDS, true) && ! $request->expectsJson()) {
                return back()->withInput()->withErrors([$error->field => FormErrors::message($error)]);
            }

            return FormErrors::back($request, $error);
        } catch (AreaTaken $error) {
            return back()->withInput()->withErrors(['areas' => FormErrors::message($error)]);
        } catch (DomainError $error) {
            return FormErrors::back($request, $error);
        }

        return back()->with('status', __($done));
    }

    private static function text(Request $request, string $key): ?string
    {
        $value = $request->input($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private static function query(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
