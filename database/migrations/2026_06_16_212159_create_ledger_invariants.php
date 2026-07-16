<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Database-level guarantees for the ledger — the last line of defence behind
 * the application Actions:
 *
 *  1. A dedicated sequence for human-readable transaction reference numbers.
 *  2. A DEFERRED constraint trigger asserting that every transaction's ledger
 *     lines net to zero *per currency* (checked at COMMIT, so both legs of a
 *     posting can be inserted before the check runs).
 *  3. A trigger that makes ledger_lines append-only by rejecting UPDATE/DELETE.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE IF NOT EXISTS transaction_reference_seq START WITH 1 INCREMENT BY 1');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION assert_transaction_balanced() RETURNS trigger AS $$
            DECLARE
                unbalanced integer;
            BEGIN
                SELECT COUNT(*) INTO unbalanced FROM (
                    SELECT currency
                    FROM ledger_lines
                    WHERE transaction_id = NEW.transaction_id
                    GROUP BY currency
                    HAVING SUM(CASE WHEN direction = 'credit' THEN amount_minor ELSE -amount_minor END) <> 0
                ) t;

                IF unbalanced > 0 THEN
                    RAISE EXCEPTION 'Transaction % is not balanced per currency', NEW.transaction_id;
                END IF;

                RETURN NULL;
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE CONSTRAINT TRIGGER ledger_lines_balanced
            AFTER INSERT ON ledger_lines
            DEFERRABLE INITIALLY DEFERRED
            FOR EACH ROW
            EXECUTE FUNCTION assert_transaction_balanced();
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION prevent_ledger_line_mutation() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'ledger_lines are immutable and cannot be updated or deleted';
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER ledger_lines_immutable
            BEFORE UPDATE OR DELETE ON ledger_lines
            FOR EACH ROW
            EXECUTE FUNCTION prevent_ledger_line_mutation();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS ledger_lines_immutable ON ledger_lines');
        DB::unprepared('DROP TRIGGER IF EXISTS ledger_lines_balanced ON ledger_lines');
        DB::unprepared('DROP FUNCTION IF EXISTS prevent_ledger_line_mutation()');
        DB::unprepared('DROP FUNCTION IF EXISTS assert_transaction_balanced()');
        DB::statement('DROP SEQUENCE IF EXISTS transaction_reference_seq');
    }
};
