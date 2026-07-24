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
        Schema::create('operations', function (Blueprint $table): void {
            $table->id();
            $table->dateTime('operation_date')->index();
            $table->decimal('amount', 15, 2);
            $table->string('description', 255);
            $table->foreignId('expense_category_id')
                ->nullable()
                ->constrained('expense_categories')
                ->restrictOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['expense_category_id', 'operation_date'], 'operations_category_date_index');
        });

        // SQLite cannot add named constraints after CREATE TABLE. Its foreign keys
        // still protect the relationship in tests; MySQL 8.4 receives all checks.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE operations ADD CONSTRAINT operations_amount_check CHECK (amount > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('operations');
    }
};
