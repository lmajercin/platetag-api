<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Updates distance badge descriptions to first-person explanatory text.
 * These descriptions now appear in the badge earned popup as well as
 * the Badges screen, so they need to explain what the user actually did.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('badges')->where('slug', 'distance_500')->update([
            'description' => 'You found a plate 500+ miles from its home region.',
        ]);
        DB::table('badges')->where('slug', 'distance_1000')->update([
            'description' => 'You found a plate 1,000+ miles from its home region.',
        ]);
        DB::table('badges')->where('slug', 'distance_2000')->update([
            'description' => 'You found a plate 2,000+ miles from its home region.',
        ]);
        DB::table('badges')->where('slug', 'distance_3000')->update([
            'description' => 'You found a plate 3,000+ miles from its home region.',
        ]);
    }

    public function down(): void
    {
        DB::table('badges')->where('slug', 'distance_500')->update([
            'description' => 'Discovered a plate 500+ miles from its home region.',
        ]);
        DB::table('badges')->where('slug', 'distance_1000')->update([
            'description' => 'Discovered a plate 1,000+ miles from its home region.',
        ]);
        DB::table('badges')->where('slug', 'distance_2000')->update([
            'description' => 'Discovered a plate 2,000+ miles from its home region.',
        ]);
        DB::table('badges')->where('slug', 'distance_3000')->update([
            'description' => 'Discovered a plate 3,000+ miles from its home region.',
        ]);
    }
};
