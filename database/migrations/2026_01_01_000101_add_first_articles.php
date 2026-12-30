<?php

use App\Support\Clock;
use App\Support\Data;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The articles a new blog starts with. The super admin edits them later. */
return new class extends Migration
{
    public function up(): void
    {
        $now = Clock::ms();
        foreach (Data::get('posts') as $i => $post) {
            DB::table('posts')->insert($post + ['live' => 1, 'created_at' => $now - $i, 'updated_at' => $now - $i]);
        }
    }

    public function down(): void
    {
        DB::table('posts')->delete();
    }
};
