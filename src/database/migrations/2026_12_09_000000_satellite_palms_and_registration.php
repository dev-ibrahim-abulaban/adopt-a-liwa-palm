<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Palms now come only from a satellite scan of the farm's boundary: each
 * detected crown gets a permanent code. Farm owners ask to join with a
 * request the super admin approves. A palm can hold only one live adoption.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 40)->nullable()->after('email');
        });

        Schema::table('farms', function (Blueprint $table) {
            // [[lat, lng], ...] drawn on the satellite map.
            $table->json('boundary')->nullable()->after('lng');
            $table->timestamp('scanned_at')->nullable()->after('boundary');
            $table->string('scan_source', 60)->nullable()->after('scanned_at');
        });

        Schema::table('palms', function (Blueprint $table) {
            // Permanent public id, e.g. LW-003-0042. Never reused.
            $table->string('code', 20)->nullable()->unique()->after('slug');
            $table->decimal('crown_m', 5, 2)->nullable()->after('lng');
            $table->timestamp('detected_at')->nullable()->after('crown_m');
        });

        Schema::create('farm_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 200);
            $table->string('phone', 40);
            $table->string('password');
            $table->string('farm_name', 120);
            $table->string('area', 120)->nullable();
            $table->json('boundary');
            $table->text('note')->nullable();
            // pending, approved or rejected
            $table->string('status', 10)->default('pending')->index();
            $table->foreignId('farm_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        // Belt and braces for "one palm, one family": the database itself refuses a
        // second pending or confirmed adoption of the same palm.
        DB::statement("CREATE UNIQUE INDEX adoptions_one_live_per_palm ON adoptions (palm_id) WHERE payment_status <> 'cancelled'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS adoptions_one_live_per_palm');
        Schema::dropIfExists('farm_requests');
        Schema::table('palms', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'crown_m', 'detected_at']);
        });
        Schema::table('farms', fn (Blueprint $table) => $table->dropColumn(['boundary', 'scanned_at', 'scan_source']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('phone'));
    }
};
