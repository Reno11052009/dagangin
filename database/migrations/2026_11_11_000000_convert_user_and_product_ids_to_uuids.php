<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            if (! Schema::hasTable('users') || in_array(strtolower(Schema::getColumnType('users', 'id')), ['uuid', 'varchar', 'string', 'char', 'text'], true)) {
                return;
            }

            throw new RuntimeException('UUID conversion of existing user/product records currently requires PostgreSQL.');
        }

        $idTypes = DB::selectOne("SELECT data_type FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = 'users' AND column_name = 'id'");
        if (! $idTypes || $idTypes->data_type === 'uuid') {
            return;
        }

        DB::statement('CREATE TEMPORARY TABLE codex_user_uuid_map (old_id bigint PRIMARY KEY, new_id uuid NOT NULL) ON COMMIT DROP');
        DB::statement('INSERT INTO codex_user_uuid_map (old_id, new_id) SELECT id, gen_random_uuid() FROM users');
        DB::statement('CREATE TEMPORARY TABLE codex_product_uuid_map (old_id bigint PRIMARY KEY, new_id uuid NOT NULL) ON COMMIT DROP');
        DB::statement('INSERT INTO codex_product_uuid_map (old_id, new_id) SELECT id, gen_random_uuid() FROM products');
        DB::statement('ALTER TABLE notifications ALTER COLUMN notifiable_id TYPE varchar(255) USING notifiable_id::varchar');
        DB::statement('ALTER TABLE personal_access_tokens ALTER COLUMN tokenable_id TYPE varchar(255) USING tokenable_id::varchar');

        // Drop all foreign keys that point at either primary key before replacing it.
        DB::statement(<<<'SQL'
            DO $$ DECLARE fk record; BEGIN
                FOR fk IN
                    SELECT conrelid::regclass AS table_name, conname
                    FROM pg_constraint
                    WHERE contype = 'f' AND confrelid IN ('users'::regclass, 'products'::regclass)
                LOOP
                    EXECUTE format('ALTER TABLE %s DROP CONSTRAINT %I', fk.table_name, fk.conname);
                END LOOP;
            END $$;
        SQL);

        foreach ([
            ['sessions', 'user_id', 'user', true],
            ['sellers', 'user_id', 'user', false],
            ['addresses', 'user_id', 'user', false],
            ['reviews', 'user_id', 'user', false],
            ['wishlists', 'user_id', 'user', false],
            ['payments', 'user_id', 'user', true],
            ['cart_items', 'user_id', 'user', false],
            ['order_returns', 'user_id', 'user', false],
            ['messages', 'sender_id', 'user', false],
            ['messages', 'receiver_id', 'user', false],
            ['product_images', 'product_id', 'product', false],
            ['messages', 'product_id', 'product', true],
            ['reviews', 'product_id', 'product', false],
            ['wishlists', 'product_id', 'product', false],
            ['product_variants', 'product_id', 'product', false],
            ['cart_items', 'product_id', 'product', false],
        ] as [$table, $column, $kind, $nullable]) {
            $this->replaceReferenceColumn($table, $column, $kind, $nullable);
        }

        // Preserve polymorphic records while changing user references to UUID strings.
        DB::statement(<<<'SQL'
            UPDATE notifications n
            SET notifiable_id = m.new_id::text
            FROM codex_user_uuid_map m
            WHERE n.notifiable_type = 'App\Models\User' AND n.notifiable_id = m.old_id::text
        SQL);
        DB::statement(<<<'SQL'
            UPDATE personal_access_tokens t
            SET tokenable_id = m.new_id::text
            FROM codex_user_uuid_map m
            WHERE t.tokenable_type = 'App\Models\User' AND t.tokenable_id = m.old_id::text
        SQL);

        // Historical order lines also carry product ids outside foreign-key columns.
        DB::statement(<<<'SQL'
            UPDATE payments p
            SET items = COALESCE((
                SELECT jsonb_agg(
                    CASE WHEN m.new_id IS NOT NULL
                        THEN jsonb_set(item, '{id}', to_jsonb(m.new_id::text), false)
                        ELSE item
                    END
                )
                FROM jsonb_array_elements(p.items::jsonb) AS rows(item)
                LEFT JOIN codex_product_uuid_map m ON item->>'id' = m.old_id::text
            ), '[]'::jsonb)::json
            WHERE jsonb_typeof(p.items::jsonb) = 'array'
        SQL);

        DB::statement('ALTER TABLE users ADD COLUMN id_uuid uuid');
        DB::statement('UPDATE users u SET id_uuid = m.new_id FROM codex_user_uuid_map m WHERE u.id = m.old_id');
        DB::statement('ALTER TABLE products ADD COLUMN id_uuid uuid');
        DB::statement('UPDATE products p SET id_uuid = m.new_id FROM codex_product_uuid_map m WHERE p.id = m.old_id');

        DB::statement(<<<'SQL'
            DO $$ DECLARE pk record; BEGIN
                FOR pk IN
                    SELECT conrelid::regclass AS table_name, conname
                    FROM pg_constraint
                    WHERE contype = 'p' AND conrelid IN ('users'::regclass, 'products'::regclass)
                LOOP
                    EXECUTE format('ALTER TABLE %s DROP CONSTRAINT %I', pk.table_name, pk.conname);
                END LOOP;
            END $$;
        SQL);

        DB::statement('ALTER TABLE users DROP COLUMN id CASCADE');
        DB::statement('ALTER TABLE users RENAME COLUMN id_uuid TO id');
        DB::statement('ALTER TABLE users ALTER COLUMN id SET NOT NULL');
        DB::statement('ALTER TABLE users ADD PRIMARY KEY (id)');
        DB::statement('ALTER TABLE products DROP COLUMN id CASCADE');
        DB::statement('ALTER TABLE products RENAME COLUMN id_uuid TO id');
        DB::statement('ALTER TABLE products ALTER COLUMN id SET NOT NULL');
        DB::statement('ALTER TABLE products ADD PRIMARY KEY (id)');

        $this->addForeignKeysAndIndexes();

    }

    private function replaceReferenceColumn(string $table, string $column, string $kind, bool $nullable): void
    {
        $mapping = $kind === 'user' ? 'codex_user_uuid_map' : 'codex_product_uuid_map';
        $temporary = $column.'_uuid';

        DB::statement("ALTER TABLE {$table} ADD COLUMN {$temporary} uuid");
        DB::statement("UPDATE {$table} target SET {$temporary} = mapping.new_id FROM {$mapping} mapping WHERE target.{$column} = mapping.old_id");
        DB::statement("ALTER TABLE {$table} DROP COLUMN {$column} CASCADE");
        DB::statement("ALTER TABLE {$table} RENAME COLUMN {$temporary} TO {$column}");
        if (! $nullable) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} SET NOT NULL");
        }
    }

    private function addForeignKeysAndIndexes(): void
    {
        foreach ([
            "ALTER TABLE sellers ADD CONSTRAINT sellers_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE",
            "ALTER TABLE addresses ADD CONSTRAINT addresses_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE",
            "ALTER TABLE reviews ADD CONSTRAINT reviews_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE",
            "ALTER TABLE reviews ADD CONSTRAINT reviews_product_id_foreign FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE",
            "ALTER TABLE wishlists ADD CONSTRAINT wishlists_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE",
            "ALTER TABLE wishlists ADD CONSTRAINT wishlists_product_id_foreign FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE",
            "ALTER TABLE payments ADD CONSTRAINT payments_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL",
            "ALTER TABLE cart_items ADD CONSTRAINT cart_items_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE",
            "ALTER TABLE cart_items ADD CONSTRAINT cart_items_product_id_foreign FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE",
            "ALTER TABLE order_returns ADD CONSTRAINT order_returns_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE",
            "ALTER TABLE messages ADD CONSTRAINT messages_sender_id_foreign FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE",
            "ALTER TABLE messages ADD CONSTRAINT messages_receiver_id_foreign FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE",
            "ALTER TABLE messages ADD CONSTRAINT messages_product_id_foreign FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL",
            "ALTER TABLE product_images ADD CONSTRAINT product_images_product_id_foreign FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE",
            "ALTER TABLE product_variants ADD CONSTRAINT product_variants_product_id_foreign FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE",
        ] as $sql) {
            DB::statement($sql);
        }

        foreach ([
            'CREATE INDEX sessions_user_id_index ON sessions(user_id)',
            'CREATE INDEX addresses_user_id_is_default_index ON addresses(user_id, is_default)',
            'CREATE UNIQUE INDEX reviews_user_id_product_id_unique ON reviews(user_id, product_id)',
            'CREATE INDEX reviews_product_id_index ON reviews(product_id)',
            'CREATE UNIQUE INDEX wishlists_user_id_product_id_unique ON wishlists(user_id, product_id)',
        ] as $sql) {
            DB::statement($sql);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Converting UUID primary keys back to sequential IDs requires a separate data migration.');
    }
};
