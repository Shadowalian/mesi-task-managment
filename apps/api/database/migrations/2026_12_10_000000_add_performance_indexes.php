<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PostgreSQL (production) does NOT auto-index foreign key columns the way MySQL
 * does, so every relation lookup / eager load / whereHas on these columns was a
 * sequential scan. Also adds composite indexes for the hottest list filters.
 *
 * Idempotent: any index that already covers the same columns is skipped.
 */
return new class extends Migration
{
    /** @var array<string, array<int, array<int, string>>> */
    private array $indexes = [
        'orders' => [
            ['customer_id'],
            ['created_by'],
            ['assigned_receptionist_id'],
            ['status', 'due_date'],
            ['branch_id', 'created_at'],
        ],
        'order_items' => [['order_id']],
        'design_requests' => [['order_id'], ['order_item_id']],
        'design_versions' => [['created_by']],
        'revision_comments' => [['design_version_id']],
        'production_jobs' => [['order_id'], ['assigned_to', 'status']],
        'production_stage_events' => [['operator_id']],
        'deliveries' => [['order_id']],
        'invoices' => [['order_id'], ['customer_id']],
        'invoice_lines' => [['invoice_id']],
        'payments' => [['invoice_id']],
        'quotations' => [['customer_id'], ['order_id']],
        'quotation_items' => [['quotation_id']],
        'branch_user' => [['user_id']],
        'users' => [['branch_id']],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $columns) {
                if (! $this->columnsExist($table, $columns) || Schema::hasIndex($table, $columns)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($table, $columns): void {
                    $blueprint->index($columns, $this->name($table, $columns));
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $columns) {
                $name = $this->name($table, $columns);

                if (! Schema::hasIndex($table, $name)) {
                    continue;
                }

                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
            }
        }
    }

    /** @param  array<int, string>  $columns */
    private function columnsExist(string $table, array $columns): bool
    {
        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return false;
            }
        }

        return true;
    }

    /** @param  array<int, string>  $columns */
    private function name(string $table, array $columns): string
    {
        return 'perf_'.$table.'_'.implode('_', $columns).'_idx';
    }
};
