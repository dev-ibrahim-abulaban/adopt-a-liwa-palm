<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every farm plot in Liwa, found on the satellite image (plots:detect). A
 * plot has its own number from day one; the municipality's plot number is
 * added later. A plot without an owner is "unclaimed": it shows on the map,
 * but its palms can't be adopted until an owner's request for it is approved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farms', function (Blueprint $table) {
            // Our number for the plot: 1, 2, 3 ... never reused.
            $table->unsignedInteger('plot_number')->nullable()->unique()->after('slug');
            // The municipality's own plot number, once we have it.
            $table->string('municipal_number', 40)->nullable()->index()->after('plot_number');
            // Set when an owner's request for the plot is approved.
            $table->timestamp('claimed_at')->nullable()->after('owner_id');
        });

        Schema::table('farm_requests', function (Blueprint $table) {
            // The plot the owner says is theirs, when they pick one instead of drawing.
            $table->foreignId('plot_id')->nullable()->after('area')->constrained('farms')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('farm_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plot_id');
        });
        Schema::table('farms', function (Blueprint $table) {
            $table->dropUnique(['plot_number']);
            $table->dropIndex(['municipal_number']);
            $table->dropColumn(['plot_number', 'municipal_number', 'claimed_at']);
        });
    }
};
