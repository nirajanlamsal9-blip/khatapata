<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Recipes, batches and work orders.
 *
 * Money is integer paisa, quantity is integer thousandths, dates are AD text (YYYY-MM-DD), times are milliseconds.
 * Written as SQL because the schema leans on things the schema builder cannot say: STRICT tables,
 * composite foreign keys that keep companies apart, partial indexes and triggers.
 */
return new class extends Migration
{
    public function up(): void
    {
        \App\Support\Db::script(<<<'SQL'
            CREATE TABLE boms ( -- a recipe: what goes into making `qty` of one item
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), product_id INTEGER NOT NULL, qty INTEGER NOT NULL CHECK (qty > 0),
              notes TEXT, active INTEGER NOT NULL DEFAULT 1, labour INTEGER NOT NULL DEFAULT 0, UNIQUE (company_id, id), FOREIGN KEY (company_id, product_id) REFERENCES products(company_id, id)
            ) STRICT;

            CREATE TABLE bom_lines (
              id INTEGER PRIMARY KEY, bom_id INTEGER NOT NULL, company_id INTEGER NOT NULL, product_id INTEGER NOT NULL, qty INTEGER NOT NULL CHECK (qty > 0),
              FOREIGN KEY (company_id, bom_id) REFERENCES boms(company_id, id) ON DELETE CASCADE, FOREIGN KEY (company_id, product_id) REFERENCES products(company_id, id)
            ) STRICT;

            CREATE TABLE productions (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), number TEXT NOT NULL, date TEXT NOT NULL,
              product_id INTEGER NOT NULL, warehouse_id INTEGER NOT NULL, qty INTEGER NOT NULL CHECK (qty > 0), materials INTEGER NOT NULL, overhead INTEGER NOT NULL DEFAULT 0,
              journal_id INTEGER, notes TEXT, status TEXT NOT NULL DEFAULT 'approved' CHECK (status IN ('approved','void')), void_reason TEXT, created_by INTEGER NOT NULL, created_at INTEGER NOT NULL, rejected INTEGER NOT NULL DEFAULT 0, byproduct INTEGER NOT NULL DEFAULT 0, batch_no TEXT, expiry_date TEXT, standard INTEGER NOT NULL DEFAULT 0,
              UNIQUE (company_id, id), UNIQUE (company_id, number), FOREIGN KEY (company_id, product_id) REFERENCES products(company_id, id), FOREIGN KEY (company_id, warehouse_id) REFERENCES warehouses(company_id, id)
            ) STRICT;

            CREATE TABLE work_orders (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), number TEXT NOT NULL, bom_id INTEGER NOT NULL, product_id INTEGER NOT NULL, warehouse_id INTEGER NOT NULL,
              qty INTEGER NOT NULL CHECK (qty > 0), due_date TEXT, person TEXT, notes TEXT, status TEXT NOT NULL DEFAULT 'planned' CHECK (status IN ('planned','started','done','cancelled')),
              production_id INTEGER, created_by INTEGER NOT NULL, created_at INTEGER NOT NULL, UNIQUE (company_id, id), UNIQUE (company_id, number),
              FOREIGN KEY (company_id, bom_id) REFERENCES boms(company_id, id), FOREIGN KEY (company_id, product_id) REFERENCES products(company_id, id), FOREIGN KEY (company_id, warehouse_id) REFERENCES warehouses(company_id, id)
            ) STRICT;
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS work_orders');
        DB::statement('DROP TABLE IF EXISTS productions');
        DB::statement('DROP TABLE IF EXISTS bom_lines');
        DB::statement('DROP TABLE IF EXISTS boms');
    }
};
