<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2024
 */

namespace App\Addons\Fund;

use App\Addons\Fund\Http\Controllers\FundAdminController;
use App\Addons\Fund\Listeners\AddFundInvoiceCompletedListener;
use App\Events\Core\Invoice\InvoiceCompleted;
use App\Extensions\BaseAddonServiceProvider;
use App\Models\Admin\Permission;
use App\Services\Store\GatewayService;
use Illuminate\Console\Scheduling\Schedule;

class FundServiceProvider extends BaseAddonServiceProvider
{
    protected string $uuid = 'fund';

    public function register()
    {
        \Event::listen(InvoiceCompleted::class, AddFundInvoiceCompletedListener::class);
        $this->registerSchedule();
        $this->commands([
            \App\Addons\Fund\Commands\FundCommand::class,
        ]);
    }

    protected function adminPermission(): string
    {
        return Permission::MANAGE_EXTENSIONS;
    }

    public function schedule(Schedule $schedule): void
    {
        if ($this->app->runningInConsole()) {
            $schedule->command('fund:transfer')->everyMinute()
                ->name('fund:transfer')
                ->withoutOverlapping(10)
                ->sendOutputTo(storage_path('logs/fund_transfer.log'))
                ->evenInMaintenanceMode();
        }
    }

    public function boot()
    {
        $this->loadViews();
        // The page of ClientXCMS lists its gateways whatever the currency; before 2.18 its list is kept.
        if (method_exists(GatewayService::class, 'getAvailableFor')) {
            \View::composer('fund::card', fn ($view) => $view->with('gatewaysOptions', GatewayService::getAvailableFor(currency())->where('uuid', '!=', 'balance')->pluck('name', 'uuid')));
        }
        $this->loadTranslations();
        $this->loadMigrations();
        \Route::middleware(['web', 'admin'])->prefix(admin_prefix('fund'))->name('admin.fund.')->group(function () {
            require addon_path('fund', 'routes/admin.php');
        });
        \Route::middleware(['web', 'auth:web'])->prefix('fund')->name('fund.')->group(function () {
            require addon_path('fund', 'routes/web.php');
        });
        $settings = $this->app->make('settings');
        $settings->setDefaultValue('fund_credit_min_amount', 5);
        $settings->setDefaultValue('fund_credit_max_amount', 1000);
        $settings->setDefaultValue('fund_transfer_min_amount', 5);
        $settings->setDefaultValue('fund_transfer_max_amount', 1000);
        $settings->setDefaultValue('fund_transfer_minutes_delay', 5);
        $settings->setDefaultValue('fund_transfer_min_invoice', 5);
        $settings->addCardItem('store', 'fund', 'fund::messages.admin.settings.title', 'fund::messages.admin.settings.subtitle', 'bi bi-cash-coin', [FundAdminController::class, 'settings'], Permission::MANAGE_EXTENSIONS);
        $settings->addCardItem('billing', 'fund_transfers', 'fund::messages.admin.transfers.title', 'fund::messages.admin.transfers.subtitle', 'bi bi-cash-coin', [FundAdminController::class, 'transfers'], Permission::MANAGE_EXTENSIONS);
    }
}
