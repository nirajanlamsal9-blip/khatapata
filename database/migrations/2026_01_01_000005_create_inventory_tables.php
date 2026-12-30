<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Items, warehouses and the history of stock.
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
            CREATE TABLE categories (id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), name TEXT NOT NULL, UNIQUE (company_id, id), UNIQUE (company_id, name)) STRICT;

            CREATE TABLE units (id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), name TEXT NOT NULL, symbol TEXT NOT NULL, UNIQUE (company_id, id), UNIQUE (company_id, name)) STRICT;

            CREATE TABLE warehouses (id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), name TEXT NOT NULL, address TEXT, UNIQUE (company_id, id), UNIQUE (company_id, name)) STRICT;

            CREATE TABLE products (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id),
              sku TEXT NOT NULL, name TEXT NOT NULL, hs_code TEXT, track_stock INTEGER NOT NULL DEFAULT 1,
              category_id INTEGER, unit_id INTEGER, sale_rate INTEGER NOT NULL DEFAULT 0, purchase_rate INTEGER NOT NULL DEFAULT 0,
              tax TEXT NOT NULL DEFAULT 'V13' CHECK (tax IN ('V13','V5','Z0','EX')), reorder_level INTEGER NOT NULL DEFAULT 0,
              variant_group TEXT, active INTEGER NOT NULL DEFAULT 1, barcode TEXT,
              UNIQUE (company_id, id), UNIQUE (company_id, sku),
              FOREIGN KEY (company_id, category_id) REFERENCES categories(company_id, id),
              FOREIGN KEY (company_id, unit_id) REFERENCES units(company_id, id)
            ) STRICT;

            CREATE UNIQUE INDEX products_barcode ON products(company_id, barcode) WHERE barcode IS NOT NULL;

            CREATE TABLE stock_moves (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL, product_id INTEGER NOT NULL, warehouse_id INTEGER NOT NULL,
              date TEXT NOT NULL, qty INTEGER NOT NULL, value INTEGER NOT NULL, kind TEXT NOT NULL, source_id INTEGER NOT NULL, number TEXT NOT NULL, note TEXT,
              FOREIGN KEY (company_id, product_id) REFERENCES products(company_id, id),
              FOREIGN KEY (company_id, warehouse_id) REFERENCES warehouses(company_id, id)
            ) STRICT;

            CREATE INDEX stock_product ON stock_moves(company_id, product_id, date);

            CREATE TRIGGER stock_frozen BEFORE UPDATE ON stock_moves BEGIN SELECT RAISE(ABORT, 'Stock history cannot be changed'); END;

            CREATE TRIGGER stock_no_delete BEFORE DELETE ON stock_moves BEGIN SELECT RAISE(ABORT, 'Stock history cannot be deleted'); END;

            CREATE TABLE stock_vouchers (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), kind TEXT NOT NULL CHECK (kind IN ('opening','adjustment','transfer')),
              number TEXT NOT NULL, date TEXT NOT NULL, reason TEXT NOT NULL DEFAULT '', created_by INTEGER NOT NULL, created_at INTEGER NOT NULL
            ) STRICT;
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS stock_vouchers');
        DB::statement('DROP TABLE IF EXISTS stock_moves');
        DB::statement('DROP TABLE IF EXISTS products');
        DB::statement('DROP TABLE IF EXISTS warehouses');
        DB::statement('DROP TABLE IF EXISTS units');
        DB::statement('DROP TABLE IF EXISTS categories');
    }
};
