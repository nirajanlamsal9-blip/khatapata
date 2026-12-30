<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Country and customs document date of an imported bill or an exported invoice. The document number is customs_no. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE documents ADD COLUMN is_export INTEGER NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE documents ADD COLUMN trade_country TEXT');
        DB::statement('ALTER TABLE documents ADD COLUMN customs_date TEXT');
    }

    public function down(): void
    {
        foreach (['is_export', 'trade_country', 'customs_date'] as $column) {
            DB::statement("ALTER TABLE documents DROP COLUMN $column");
        }
    }
};
