<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BackupController extends BaseApiController
{
    // Tables in dependency order (parents before children)
    private const TABLES = [
        'departments',
        'roles',
        'settings',
        'card_categories',
        'inventory_items',
        'router_credentials',
        'network_devices',
        'distributors',
        'payment_accounts',
        'card_templates',
        'users',
        'card_stock',
        'card_purchases',
        'card_batches',
        'isp_cards',
        'subscribers',
        'bb_subscribers',
        'employee_shifts',
        'tasks',
        'notifications',
        'store_orders',
        'leaves',
        'attendance',
        'exits',
        'overtime',
        'salaries',
        'money_requests',
        'distributor_entries',
        'distributor_payments',
        'card_stock_movements',
        'card_sales',
        'inventory_withdrawals',
        'subscriber_payments',
        'bb_payments',
        'store_order_items',
        'store_order_cards',
        'general_sales',
        'general_purchases',
        'expenses',
    ];

    public function export()
    {
        $this->requireAdmin();

        $data = [
            'version'    => 1,
            'exported_at' => now()->toISOString(),
            'tables'     => [],
        ];

        foreach (self::TABLES as $table) {
            if (!$this->tableExists($table)) continue;
            $rows = DB::table($table)->get()->map(fn($r) => (array)$r)->all();
            $data['tables'][$table] = $rows;
        }

        $json     = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $filename = 'backup-' . date('Y-m-d-His') . '.json';

        return response($json, 200, [
            'Content-Type'        => 'application/json; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function import(Request $request)
    {
        $this->requireAdmin();

        if (!$request->hasFile('file')) {
            return response()->json(['error' => 'لم يتم إرسال ملف.'], 422);
        }

        $file    = $request->file('file');
        $content = file_get_contents($file->getRealPath());
        $data    = json_decode($content, true);

        if (!$data || !isset($data['tables'])) {
            return response()->json(['error' => 'ملف النسخة الاحتياطية غير صالح.'], 422);
        }

        $driver  = DB::getDriverName();
        $counts  = [];
        $errors  = [];

        DB::transaction(function () use ($data, $driver, &$counts, &$errors) {
            // Disable FK checks for the duration of the import
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=0');
            } elseif ($driver === 'pgsql') {
                DB::statement('SET session_replication_role = replica');
            }

            foreach (self::TABLES as $table) {
                if (!isset($data['tables'][$table])) continue;
                if (!$this->tableExists($table)) continue;

                $rows = $data['tables'][$table];
                if (empty($rows)) {
                    $counts[$table] = 0;
                    continue;
                }

                try {
                    DB::table($table)->truncate();
                    foreach (array_chunk($rows, 500) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                    // Reset auto-increment for MySQL
                    if ($driver === 'mysql') {
                        $maxId = collect($rows)->max('id');
                        if ($maxId) {
                            DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = " . ($maxId + 1));
                        }
                    }
                    $counts[$table] = count($rows);
                } catch (\Throwable $e) {
                    $errors[$table] = $e->getMessage();
                }
            }

            // Re-enable FK checks
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            } elseif ($driver === 'pgsql') {
                DB::statement('SET session_replication_role = DEFAULT');
            }
        });

        return response()->json([
            'ok'     => empty($errors),
            'counts' => $counts,
            'errors' => $errors,
        ]);
    }

    private function tableExists(string $table): bool
    {
        try {
            DB::table($table)->limit(1)->get();
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
