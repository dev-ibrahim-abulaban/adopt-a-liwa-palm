<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The farm, its palms and plans, visitor adoption requests, keeper updates
 * and July harvest sign-ups. Visitors never get an account: only the
 * family, the palm keeper and the team sign in (users.role).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // team, family or keeper. Accounts are created by hand.
            $table->string('role', 20)->default('team')->after('email');
        });

        Schema::create('farms', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_en');
            $table->string('name_ar');
            $table->text('story_en')->nullable();
            $table->text('story_ar')->nullable();
            $table->string('location')->nullable();
            // The family's own payment link. The team never handles money.
            $table->string('payment_link')->nullable();
            $table->boolean('is_sample')->default(true);
            $table->timestamps();
        });

        Schema::create('palms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->unsignedInteger('number');
            $table->string('variety_en');
            $table->string('variety_ar');
            $table->text('story_en')->nullable();
            $table->text('story_ar')->nullable();
            $table->unsignedInteger('age_years')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('keeper_name')->nullable();
            // available, reserved or adopted
            $table->string('status', 20)->default('available')->index();
            $table->timestamps();
            $table->unique(['farm_id', 'number']);
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_ar');
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->decimal('price_aed', 10, 2);
            $table->decimal('dates_kg', 8, 2)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('adoptions', function (Blueprint $table) {
            $table->id();
            // Random token for the visitor's own status and certificate page.
            $table->string('public_token', 64)->unique();
            $table->foreignId('palm_id')->constrained()->restrictOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('visitor_name', 120);
            $table->string('visitor_email', 200)->nullable();
            $table->string('visitor_phone', 40)->nullable();
            $table->string('gift_for', 120)->nullable();
            $table->string('locale', 2)->default('en');
            // link or cash
            $table->string('payment_method', 10);
            // pending, confirmed or cancelled
            $table->string('payment_status', 20)->default('pending')->index();
            $table->decimal('amount_aed', 10, 2)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('palm_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            // Empty palm_id means an update about the whole farm.
            $table->foreignId('palm_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('text_en')->nullable();
            $table->text('text_ar')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->index(['palm_id', 'created_at']);
        });

        Schema::create('harvest_signups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('adoption_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('email', 200)->nullable();
            $table->string('phone', 40)->nullable();
            $table->unsignedTinyInteger('guests')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('harvest_signups');
        Schema::dropIfExists('palm_updates');
        Schema::dropIfExists('adoptions');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('palms');
        Schema::dropIfExists('farms');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
