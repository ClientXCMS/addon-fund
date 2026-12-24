<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2026
 */

use App\Addons\Fund\FundServiceProvider;
use App\Extensions\ExtensionManager;
use App\Models\Admin\Setting;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FundAdminPermissionTest extends TestCase
{
    use RefreshDatabase;

    private const SETTINGS = [
        'fund_credit_min_amount' => 12,
        'fund_credit_max_amount' => 340,
        'fund_transfer_min_amount' => 7,
        'fund_transfer_max_amount' => 210,
        'fund_transfer_minutes_delay' => 9,
        'fund_transfer_min_invoice' => 3,
    ];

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

    // An earlier class of the same run may have refreshed the database without the table of the addon: migrate again.
    protected function beforeRefreshingDatabase(): void
    {
        RefreshDatabaseState::$migrated = RefreshDatabaseState::$migrated && Schema::hasTable('funds_transfers');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertArrayHasKey(FundServiceProvider::class, app()->getLoadedProviders());
    }

    protected function tearDown(): void
    {
        ExtensionManager::writeExtensionJson([]);
        parent::tearDown();
    }

    public function test_the_settings_are_saved_with_the_permission_of_the_extension_only(): void
    {
        $this->performAdminAction('PUT', '/admin/fund/settings', self::SETTINGS, ['admin.manage_invoices'])->assertForbidden();
        $this->assertSame(0, Setting::whereIn('name', array_keys(self::SETTINGS))->count());

        $this->performAdminAction('PUT', '/admin/fund/settings', self::SETTINGS, ['admin.manage_extensions'])->assertRedirect()->assertSessionHas('success');
        $this->assertEquals(self::SETTINGS, Setting::whereIn('name', array_keys(self::SETTINGS))->pluck('value', 'name')->all());
    }

    public static function pages(): array
    {
        return [
            'settings' => ['/admin/settings/store/fund'],
            'transfers' => ['/admin/settings/billing/fund_transfers'],
        ];
    }

    #[DataProvider('pages')]
    public function test_a_page_opens_with_the_permission_of_the_extension_only(string $url): void
    {
        $this->performAdminAction('GET', $url, [], ['admin.manage_invoices'])->assertForbidden();
        $this->performAdminAction('GET', $url, [], ['admin.manage_extensions'])->assertOk();
    }
}
