<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the user_diplomatic_spots table for B-34 Codes Spotter.
 *
 * Tracks which OFM diplomatic plate codes each user has spotted.
 * Only valid for plate_id 10950 (Consul) and 10951 (Diplomat).
 *
 * Security requirements per @Audit B-34 (2026-12-02):
 * - BLOCK-1: Unique constraint on (user_id, plate_id, country_code) prevents duplicates
 * - R-3: Indexes on user_id and (user_id, plate_id) for query performance
 * - R-4: down() correctly reverses up() — dropIfExists
 * - R-5: This table is user data — it must NEVER be added to sync_to_prod.ps1
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_diplomatic_spots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('plate_id');   // 10950 (Consul) or 10951 (Diplomat)
            $table->string('country_code', 2);        // 2-letter OFM code — never an integer
            $table->timestamp('spotted_at');           // server-set only — never from client
            $table->timestamps();

            // BLOCK-1: Prevents duplicate spots from retries or race conditions
            $table->unique(['user_id', 'plate_id', 'country_code']);

            // R-3: Performance indexes
            $table->index('user_id');
            $table->index(['user_id', 'plate_id']);

            // R-3: Cascading foreign keys — spots are deleted with the user/plate
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('plate_id')->references('id')->on('plates')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        // R-4: Correctly reverses up()
        Schema::dropIfExists('user_diplomatic_spots');
    }
};
