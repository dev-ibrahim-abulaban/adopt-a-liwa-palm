<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plot claims: a farm owner with an account picks their plot in the
 * dashboard and uploads proof of ownership; the super admin approves or
 * rejects it with a reason.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farm_requests', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            // Kept on the private disk, never under public/.
            $table->string('proof_path')->nullable()->after('note');
            $table->string('proof_name', 200)->nullable()->after('proof_path');
            $table->text('reject_reason')->nullable()->after('status');
            // Requests from an account need no password of their own.
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('farm_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['proof_path', 'proof_name', 'reject_reason']);
        });
    }
};
