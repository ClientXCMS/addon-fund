<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2026
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('funds_transfers', 'recipient_email')) {
            return;
        }
        Schema::table('funds_transfers', function (Blueprint $table) {
            $table->unsignedBigInteger('recipient_id')->nullable()->change();
            $table->string('recipient_email')->nullable()->after('recipient_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('funds_transfers', 'recipient_email')) {
            return;
        }
        // A transfer without account never moves money, and the former table cannot hold it.
        DB::table('funds_transfers')->whereNull('recipient_id')->delete();
        Schema::table('funds_transfers', function (Blueprint $table) {
            $table->dropColumn('recipient_email');
            $table->unsignedBigInteger('recipient_id')->nullable(false)->change();
        });
    }
};
