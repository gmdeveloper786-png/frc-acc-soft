<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->foreignId('issue_movement_id')
                ->nullable()
                ->after('type')
                ->constrained('inventory_movements')
                ->restrictOnDelete();

            $table->index(['issue_movement_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->dropForeign(['issue_movement_id']);
            $table->dropIndex(['issue_movement_id', 'status']);
            $table->dropColumn('issue_movement_id');
        });
    }
};
