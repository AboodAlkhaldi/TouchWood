<?php

declare(strict_types=1);

namespace Modules\Sales\Infrastructure;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Access\Public\Contracts\CustomerAccountPages;
use Modules\Access\Public\Contracts\CustomerPageSections;
use Modules\Access\Public\Contracts\PermissionCatalog;
use Modules\Access\Public\Dto\CustomerAccountPageDto;
use Modules\Access\Public\Dto\CustomerPageSectionDto;
use Modules\Access\Public\Events\CustomerAnonymized;
use Modules\Access\Public\Events\GuestBecameCustomer;
use Modules\Catalog\Public\Contracts\ShopProductSections;
use Modules\Inventory\Public\Events\HoldsShort;
use Modules\Payments\Public\Contracts\PaymentOrderNumbers;
use Modules\Payments\Public\Events\PaymentFailed;
use Modules\Payments\Public\Events\PaymentNotAccepted;
use Modules\Payments\Public\Events\PaymentNotTaken;
use Modules\Payments\Public\Events\PaymentSucceeded;
use Modules\Platform\Public\Contracts\AdminMenu;
use Modules\Platform\Public\Contracts\HomeCards;
use Modules\Platform\Public\Contracts\HomeMoneyChoice;
use Modules\Platform\Public\Contracts\MediaUsages;
use Modules\Platform\Public\Contracts\SettingsRegistry;
use Modules\Platform\Public\Contracts\ShopFrameParts;
use Modules\Platform\Public\Dto\HomeCardDto;
use Modules\Platform\Public\Dto\MenuEntryDto;
use Modules\Platform\Public\Enums\HomeBand;
use Modules\Platform\Public\Events\StoreCreated;
use Modules\Sales\Application\Query\Dealerships\SalesDealershipMoney;
use Modules\Sales\Application\Query\Home\SalesHomeReads;
use Modules\Sales\Application\Query\OrderPdf\OrderPdfRenderer;
use Modules\Sales\Application\Query\OrderPdf\SalesOrderDocuments;
use Modules\Sales\Application\Query\Own\OwnReads;
use Modules\Sales\Application\Query\Staff\CartReads;
use Modules\Sales\Application\Query\Staff\StaffReads;
use Modules\Sales\Application\Query\Staff\StaffReturnReads;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Application\SalesSettings;
use Modules\Sales\Domain\Repository\Carts;
use Modules\Sales\Domain\Repository\CheckoutTries;
use Modules\Sales\Domain\Repository\MoneyRecords;
use Modules\Sales\Domain\Repository\OrderNumbers;
use Modules\Sales\Domain\Repository\Orders;
use Modules\Sales\Domain\Repository\Quotes;
use Modules\Sales\Domain\Repository\Returns;
use Modules\Sales\Infrastructure\Eloquent\DatabaseCartReads;
use Modules\Sales\Infrastructure\Eloquent\DatabaseCarts;
use Modules\Sales\Infrastructure\Eloquent\DatabaseCheckoutTries;
use Modules\Sales\Infrastructure\Eloquent\DatabaseMoneyRecords;
use Modules\Sales\Infrastructure\Eloquent\DatabaseOrders;
use Modules\Sales\Infrastructure\Eloquent\DatabaseOwnReads;
use Modules\Sales\Infrastructure\Eloquent\DatabasePaymentOrderNumbers;
use Modules\Sales\Infrastructure\Eloquent\DatabaseQuotes;
use Modules\Sales\Infrastructure\Eloquent\DatabaseReturns;
use Modules\Sales\Infrastructure\Eloquent\DatabaseSalesApi;
use Modules\Sales\Infrastructure\Eloquent\DatabaseSalesHomeReads;
use Modules\Sales\Infrastructure\Eloquent\DatabaseSalesReports;
use Modules\Sales\Infrastructure\Eloquent\DatabaseStaffReads;
use Modules\Sales\Infrastructure\Eloquent\DatabaseStaffReturnReads;
use Modules\Sales\Infrastructure\Eloquent\OrderNumberSequences;
use Modules\Sales\Infrastructure\Listener\CompleteTryWhenPaid;
use Modules\Sales\Infrastructure\Listener\CreateOrderSequence;
use Modules\Sales\Infrastructure\Listener\FlagShortOrders;
use Modules\Sales\Infrastructure\Listener\ForgetCustomer;
use Modules\Sales\Infrastructure\Listener\MoveGuestCart;
use Modules\Sales\Infrastructure\Listener\RecordRequestPayment;
use Modules\Sales\Infrastructure\Listener\ReleaseTryWhenNotAccepted;
use Modules\Sales\Infrastructure\Listener\ReleaseTryWhenNotPaid;
use Modules\Sales\Infrastructure\Listener\WithdrawRequestWhenCancelled;
use Modules\Sales\Infrastructure\Media\SalesFilesUsage;
use Modules\Sales\Infrastructure\Pdf\MpdfOrderPdfRenderer;
use Modules\Sales\Infrastructure\Queue\DeleteExpiredQuotesJob;
use Modules\Sales\Infrastructure\Queue\EmptyOldCartsJob;
use Modules\Sales\Infrastructure\Queue\PushSalesRanksJob;
use Modules\Sales\Infrastructure\Queue\ReviewCheckoutTriesJob;
use Modules\Sales\Infrastructure\Queue\TellOverdueTransfersJob;
use Modules\Sales\Presentation\Home\AudienceCard;
use Modules\Sales\Presentation\Home\AverageOrderCard;
use Modules\Sales\Presentation\Home\BestSellersCard;
use Modules\Sales\Presentation\Home\DealershipsMoneyChoice;
use Modules\Sales\Presentation\Home\DistributionCard;
use Modules\Sales\Presentation\Home\NewCustomersCard;
use Modules\Sales\Presentation\Home\OrdersFigureCard;
use Modules\Sales\Presentation\Home\OrdersNowCard;
use Modules\Sales\Presentation\Home\RecentOrdersCard;
use Modules\Sales\Presentation\Home\ReturnsWaitingCard;
use Modules\Sales\Presentation\Home\SalesByDayCard;
use Modules\Sales\Presentation\Home\SalesFigureCard;
use Modules\Sales\Presentation\Home\SalesHome;
use Modules\Sales\Presentation\Home\TermsMissingCard;
use Modules\Sales\Presentation\Home\TransfersOverdueCard;
use Modules\Sales\Presentation\Http\Resource\CartsCustomerSection;
use Modules\Sales\Presentation\Http\Resource\OrdersCustomerSection;
use Modules\Sales\Presentation\Storefront\CartSection;
use Modules\Sales\Presentation\Storefront\SalesFramePart;
use Modules\Sales\Public\Contracts\OrderDocuments;
use Modules\Sales\Public\Contracts\SalesApi;
use Modules\Sales\Public\Contracts\SalesReports;
use Modules\Sales\Public\Events\OrderCancelled;
use Modules\Shipping\Public\Contracts\DealershipMoney;

/**
 * Sales (sales.md). Registered after Access and Platform: it declares its permissions through
 * Access's public catalog and its settings through Platform. Its public contract (§2.1) reads its own
 * deliveries and completed returns.
 */
final class SalesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SalesApi::class, DatabaseSalesApi::class);
        // Ops' reads (§2.3).
        $this->app->bind(SalesReports::class, DatabaseSalesReports::class);
        $this->app->bind(PaymentOrderNumbers::class, DatabasePaymentOrderNumbers::class);
        $this->app->bind(Carts::class, DatabaseCarts::class);
        $this->app->bind(Quotes::class, DatabaseQuotes::class);
        $this->app->bind(CheckoutTries::class, DatabaseCheckoutTries::class);
        $this->app->bind(OrderNumbers::class, OrderNumberSequences::class);
        $this->app->bind(Orders::class, DatabaseOrders::class);
        $this->app->bind(Returns::class, DatabaseReturns::class);
        $this->app->bind(MoneyRecords::class, DatabaseMoneyRecords::class);
        $this->app->bind(OwnReads::class, DatabaseOwnReads::class);
        $this->app->bind(StaffReads::class, DatabaseStaffReads::class);
        $this->app->bind(CartReads::class, DatabaseCartReads::class);
        $this->app->bind(StaffReturnReads::class, DatabaseStaffReturnReads::class);
        // An order's PDF through mPDF (changes-2026-12.md §6).
        $this->app->bind(OrderPdfRenderer::class, MpdfOrderPdfRenderer::class);
        // The same PDF for another module: Ops attaches it to a dealership's email (changes-2026-12.md §3.5 #3, P11).
        $this->app->bind(OrderDocuments::class, SalesOrderDocuments::class);
        // Home's own reads, and its sections' shared figures, kept for the request answering (dashboard.md §6.2).
        $this->app->bind(SalesHomeReads::class, DatabaseSalesHomeReads::class);
        $this->app->scoped(SalesHome::class);
        // The home's All / Site / Dealerships, offered with a dealerships store (changes-2026-12.md §3.8 #3, P15).
        $this->app->bind(HomeMoneyChoice::class, DealershipsMoneyChoice::class);
        // A dealership's money on Shipping's page for it (changes-2026-12.md §3.8 #1).
        $this->app->bind(DealershipMoney::class, SalesDealershipMoney::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Persistence/Migrations');
        $this->loadTranslationsFrom(dirname(__DIR__).'/Presentation/lang', 'sales');
        $this->loadViewsFrom(dirname(__DIR__).'/Presentation/views', 'sales');

        $this->app->make(PermissionCatalog::class)->declare('sales', ...SalesPermissions::definitions());
        // The flat shipping fee, free shipping from and the return window (§1.10), on Platform's settings page.
        $this->app->make(SettingsRegistry::class)->define('sales', ...SalesSettings::definitions());
        // A bank-transfer document an order holds, and a photo a return holds, are never deleted (§1.8, §1.9, §5).
        $this->app->make(MediaUsages::class)->register('sales', SalesFilesUsage::class);
        // A customer's latest orders on the staff customer page (§3.2; access.md amendment 72(a)).
        $this->app->make(CustomerPageSections::class)->register(new CustomerPageSectionDto('sales', 'orders', OrdersCustomerSection::class, ['sales::admin_orders'], 30));
        // A customer's carts on the staff customer page, a block per store the reader covers (changes-2026-12.md §4.2).
        $this->app->make(CustomerPageSections::class)->register(new CustomerPageSectionDto('sales', 'carts', CartsCustomerSection::class, ['sales::admin_carts'], 40));
        // The header's cart on every shop page (§4.1 S3).
        $this->app->make(ShopFrameParts::class)->register('sales', SalesFramePart::class);
        // Add to Cart on a product's page (§4.1 S2, §4.2 B15; catalog.md amendment 36): not on a "Not available now" page.
        $this->app->make(ShopProductSections::class)->register('sales.cart', CartSection::class, ['sales::shop_add']);
        // My Orders beside the account's own tabs, always offered (§4.1 S7).
        $this->app->make(CustomerAccountPages::class)->register(new CustomerAccountPageDto('sales', 'orders', 'storefront.sales.orders', position: 5));

        // A guest signed in or registered: their carts move or merge, what the account may not buy leaving (§1.1).
        Event::listen(GuestBecameCustomer::class, [MoveGuestCart::class, 'handle']);
        // An anonymized account's carts deleted (§1.12).
        Event::listen(CustomerAnonymized::class, [ForgetCustomer::class, 'handle']);
        // A store opened later gets its own order numbers from 1, shown SA-0001 (§1.3).
        Event::listen(StoreCreated::class, [CreateOrderSequence::class, 'handle']);
        // Stock removed under placed orders: those still open and unshipped flagged "stock was reduced" (§1.11).
        Event::listen(HoldsShort::class, [FlagShortOrders::class, 'handle']);
        // What came of a checkout's online payment (§9.5 #4): the order, or everything given back.
        Event::listen(PaymentSucceeded::class, [CompleteTryWhenPaid::class, 'handle']);
        Event::listen(PaymentSucceeded::class, [RecordRequestPayment::class, 'handle']);
        Event::listen(PaymentFailed::class, [ReleaseTryWhenNotPaid::class, 'handle']);
        Event::listen(PaymentNotTaken::class, [ReleaseTryWhenNotPaid::class, 'handle']);
        Event::listen(PaymentNotAccepted::class, [ReleaseTryWhenNotAccepted::class, 'handle']);
        Event::listen(OrderCancelled::class, [WithdrawRequestWhenCancelled::class, 'handle']);

        // Carts no one touched for 90 days, emptied each night (§1.1). Scheduled work is queued as a
        // job, never command() or call() (owner's decision, 2026-09-18).
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->job(EmptyOldCartsJob::class)->timezone('Asia/Riyadh')->dailyAt('03:15')->onOneServer();
            // Quotes past their expiry (§5).
            $schedule->job(DeleteExpiredQuotesJob::class)->timezone('Asia/Riyadh')->dailyAt('03:30')->onOneServer();
            // The shop's Best-Selling ranks (§1.13).
            $schedule->job(PushSalesRanksJob::class)->timezone('Asia/Riyadh')->dailyAt('03:45')->onOneServer();
            // The tries past their window that the events did not settle (§9.5 #4).
            $schedule->job(ReviewCheckoutTriesJob::class)->hourly()->onOneServer();
            // Transfers past their check time, each told once (§9.5 #16).
            $schedule->job(TellOverdueTransfersJob::class)->hourly()->onOneServer();
        });

        // The screens (§4.1): the Sales group's Orders and Returns, for staff who view the store's orders. What is offered
        // is never what is allowed: every handler behind it asks again (handoff §19).
        $this->app->make(AdminMenu::class)->register(
            new MenuEntryDto('sales', 'orders', 'orders', 'sales.admin.orders', SalesPermissions::ORDER_VIEW, 10, icon: 'orders'),
            new MenuEntryDto('sales', 'returns', 'orders', 'sales.admin.returns', SalesPermissions::ORDER_VIEW, 20, icon: 'returns'),
            // The Dealerships report, in Ops' Reports section (changes-2026-12.md §3.8 #2).
            new MenuEntryDto('sales', 'dealerships_report', 'reports', 'sales.admin.dealerships-report', SalesPermissions::ORDER_VIEW, 30, icon: 'reports'),
            // Customers' carts, read only (changes-2026-12.md §4.2): for whoever holds `sales.cart.view` in a store.
            new MenuEntryDto('sales', 'carts', 'customers', 'sales.admin.carts', SalesPermissions::CART_VIEW, 40, icon: 'carts'),
        );

        // Its sections of the admin home (dashboard.md §2 B-I, J; §5, §6.2; flags-2026-11.md S3.3 F17): the period's
        // figures for whoever views the store's orders, New Customers with them (D10); Needs Attention's cards each
        // with its own permission.
        $this->app->make(HomeCards::class)->register(
            new HomeCardDto('sales', 'sales', SalesPermissions::ORDER_VIEW, SalesFigureCard::class, 10, band: HomeBand::Overview),
            new HomeCardDto('sales', 'orders', SalesPermissions::ORDER_VIEW, OrdersFigureCard::class, 11, band: HomeBand::Overview),
            new HomeCardDto('sales', 'average_order', SalesPermissions::ORDER_VIEW, AverageOrderCard::class, 12, band: HomeBand::Overview),
            new HomeCardDto('sales', 'new_customers', SalesPermissions::ORDER_VIEW, NewCustomersCard::class, 13, band: HomeBand::Overview),
            new HomeCardDto('sales', 'by_day', SalesPermissions::ORDER_VIEW, SalesByDayCard::class, 20, band: HomeBand::Overview),
            new HomeCardDto('sales', 'audience', SalesPermissions::ORDER_VIEW, AudienceCard::class, 21, band: HomeBand::Overview),
            new HomeCardDto('sales', 'orders_now', SalesPermissions::ORDER_VIEW, OrdersNowCard::class, 30, band: HomeBand::Overview),
            new HomeCardDto('sales', 'recent_orders', SalesPermissions::ORDER_VIEW, RecentOrdersCard::class, 40, band: HomeBand::Overview),
            new HomeCardDto('sales', 'best_sellers', SalesPermissions::ORDER_VIEW, BestSellersCard::class, 50, band: HomeBand::Overview),
            new HomeCardDto('sales', 'distribution', SalesPermissions::ORDER_VIEW, DistributionCard::class, 60, band: HomeBand::Overview),
            new HomeCardDto('sales', 'transfers_overdue', SalesPermissions::PAYMENT_RECORD, TransfersOverdueCard::class, 40),
            new HomeCardDto('sales', 'returns_waiting', SalesPermissions::RETURN_MANAGE, ReturnsWaitingCard::class, 70),
            new HomeCardDto('sales', 'terms_missing', SalesPermissions::ORDER_VIEW, TermsMissingCard::class, 80),
        );

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(dirname(__DIR__).'/Presentation/shop-routes.php');
            // The panel's own file: the admin session cookie must be set before "web" opens a session.
            $this->loadRoutesFrom(dirname(__DIR__).'/Presentation/admin-routes.php');
        }
    }
}
