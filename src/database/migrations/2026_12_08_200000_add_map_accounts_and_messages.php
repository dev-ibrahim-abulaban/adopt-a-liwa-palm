<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Liwa map and the dashboard: every farm and palm gets a place on the
 * map, a farm has an owner account, an adoption can belong to an adopter
 * account, and the owner and the adopter talk in messages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farms', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->decimal('lat', 10, 7)->nullable()->after('location');
            $table->decimal('lng', 10, 7)->nullable()->after('lat');
        });

        Schema::table('palms', function (Blueprint $table) {
            $table->decimal('lat', 10, 7)->nullable()->after('keeper_name');
            $table->decimal('lng', 10, 7)->nullable()->after('lat');
        });

        Schema::table('adoptions', function (Blueprint $table) {
            // Set when the adopter has an account; visitors without one still adopt by token.
            $table->foreignId('adopter_id')->nullable()->after('plan_id')->constrained('users')->nullOnDelete();
        });

        // One conversation per farm and adopter.
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('adopter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('palm_id')->nullable()->constrained()->nullOnDelete();
            // text, or status when the owner changes a palm's status
            $table->string('kind', 10)->default('text');
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['farm_id', 'adopter_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::table('adoptions', fn (Blueprint $table) => $table->dropConstrainedForeignId('adopter_id'));
        Schema::table('palms', fn (Blueprint $table) => $table->dropColumn(['lat', 'lng']));
        Schema::table('farms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropColumn(['lat', 'lng']);
        });
    }
};
