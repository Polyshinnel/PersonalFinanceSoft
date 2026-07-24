<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operations', function (Blueprint $table): void {
            // The default makes the migration safe for operations that already exist.
            $table->string('type', 16)->default('expense')->after('operation_date');
        });

        // SQLite cannot add named constraints after CREATE TABLE. Its application
        // validation still enforces these rules in the test environment.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE operations ADD CONSTRAINT operations_type_check CHECK (type IN ('income', 'expense'))");
            DB::statement("ALTER TABLE operations ADD CONSTRAINT operations_expense_category_check CHECK (type = 'income' OR expense_category_id IS NOT NULL)");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE operations DROP CHECK operations_expense_category_check');
            DB::statement('ALTER TABLE operations DROP CHECK operations_type_check');
        }

        Schema::table('operations', function (Blueprint $table): void {
            $table->dropColumn('type');
        });
    }
};
