<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2026
 */

use App\Addons\Fund\FundServiceProvider;
use App\Addons\Fund\Models\FundsTransfer;
use App\Extensions\ExtensionManager;
use App\Models\Account\Customer;
use Illuminate\Foundation\Application;

trait LoadsFundAddon
{
    // Loaded before the database is refreshed, so that the table of the addon is migrated with the others.
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        ExtensionManager::writeExtensionJson([
            'addons' => [[
                'uuid' => 'fund',
                'version' => '1.0',
                'type' => 'addon',
                'installed' => true,
                'enabled' => true,
                'api' => ['providers' => [['provider' => FundServiceProvider::class]]],
            ]],
        ]);
        // The core creates the settings cards outside of tests only.
        $app['settings']->addCard('store', 'admin.settings.store.title', 'admin.settings.store.description', 2);
        $app['settings']->addCard('billing', 'billing.admin.title', 'billing.admin.subheading', 4);
        $app['extension']->autoload($app);
        $app['router']->getRoutes()->refreshNameLookups();
        $app->afterResolving('migrator', fn ($migrator) => $migrator->path(addon_path('fund', 'database/migrations')));

        return $app;
    }

    protected function setUpLoadsFundAddon(): void
    {
        $this->assertArrayHasKey(FundServiceProvider::class, app()->getLoadedProviders());
    }

    protected function tearDownLoadsFundAddon(): void
    {
        ExtensionManager::writeExtensionJson([]);
    }

    protected function pendingTransfer(Customer $sender, Customer $recipient, float $amount = 20, array $attributes = []): FundsTransfer
    {
        return FundsTransfer::create($attributes + [
            'customer_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'amount' => $amount,
            'currency' => 'EUR',
            'status' => 'pending',
            'transferable_at' => now()->subMinute(),
        ]);
    }

    protected function assertBalance(float $expected, Customer $customer): void
    {
        $this->assertEqualsWithDelta($expected, (float) $customer->fresh()->balance, 0.001);
    }
}
