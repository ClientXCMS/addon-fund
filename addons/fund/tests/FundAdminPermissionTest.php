<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2026
 */

use App\Models\Admin\Setting;
use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__.'/FundTestCase.php';

class FundAdminPermissionTest extends FundTestCase
{
    private const SETTINGS = [
        'fund_credit_min_amount' => 12,
        'fund_credit_max_amount' => 340,
        'fund_transfer_min_amount' => 7,
        'fund_transfer_max_amount' => 210,
        'fund_transfer_minutes_delay' => 9,
        'fund_transfer_min_invoice' => 3,
    ];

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
