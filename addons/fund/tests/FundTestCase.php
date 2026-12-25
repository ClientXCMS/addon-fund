<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2026
 */

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

require_once __DIR__.'/Fixtures/LoadsFundAddon.php';

abstract class FundTestCase extends TestCase
{
    use LoadsFundAddon;
    use RefreshDatabase;

    // An earlier class of the same run may have refreshed the database without the table of the addon: migrate again.
    protected function beforeRefreshingDatabase(): void
    {
        RefreshDatabaseState::$migrated = RefreshDatabaseState::$migrated && Schema::hasTable('funds_transfers');
    }
}
