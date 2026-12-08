<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The owner checks the satellite dots on their plot: a wrong dot is hidden
 * (and stays hidden on a rescan), a missed palm is added by hand, and the
 * plot's palms open for adoption once the owner confirms them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('palms', function (Blueprint $table) {
            // scan: found on the satellite image; owner: added by hand during the review.
            $table->string('source', 10)->default('scan')->after('detected_at');
            $table->timestamp('hidden_at')->nullable()->after('source');
        });
        Schema::table('farms', function (Blueprint $table) {
            $table->timestamp('palms_reviewed_at')->nullable()->after('claimed_at');
        });
    }

    public function down(): void
    {
        Schema::table('palms', fn (Blueprint $table) => $table->dropColumn(['source', 'hidden_at']));
        Schema::table('farms', fn (Blueprint $table) => $table->dropColumn('palms_reviewed_at'));
    }
};
