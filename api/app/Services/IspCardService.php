<?php

namespace App\Services;

use App\Helpers\DateHelper as D;
use App\Services\CardStockService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class IspCardService
{
    public function __construct(private CardStockService $stock) {}

    /**
     * Apply a card template's rules to a single value:
     *   1. Filter characters by type
     *   2. Truncate to length (0 = keep all)
     *   3. Wrap with prefix / suffix
     */
    public function applyTpl(string $val, string $chars, int $length, string $prefix, string $suffix): string
    {
        $filtered = match ($chars) {
            'digits' => preg_replace('/[^0-9]/', '', $val),
            'lower'  => preg_replace('/[^a-z]/', '', $val),
            'upper'  => preg_replace('/[^A-Z]/', '', $val),
            'mixed'  => preg_replace('/[^a-zA-Z0-9]/', '', $val),
            default  => $val,
        };

        if ($length > 0) {
            $filtered = mb_substr($filtered, 0, $length);
        }

        return $prefix . $filtered . $suffix;
    }

    /**
     * Import cards from an Excel / CSV file into a new batch.
     *
     * Returns ['batch_id' => int|null, 'batch_name' => string, 'imported' => int, 'skipped' => int]
     */
    public function importBatch(UploadedFile $file, ?int $catId, ?object $tpl, string $batchName, int $userId, ?string $destination = null): array
    {
        $path        = $file->getRealPath();
        $reader      = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $rawRows     = $reader->load($path)->getActiveSheet()->toArray(null, true, true, false);

        if (empty($rawRows)) {
            return ['batch_id' => null, 'batch_name' => $batchName, 'imported' => 0, 'skipped' => 0];
        }

        // Skip header row if first cell is 'username'
        $start = 0;
        if (isset($rawRows[0][0]) && strtolower(trim((string) $rawRows[0][0])) === 'username') {
            $start = 1;
        }

        $now              = D::now();
        $providerSharePct = (float) (DB::table('settings')->where('key', 'provider_share_pct')->value('value') ?? 40);

        $batchId = DB::table('card_batches')->insertGetId([
            'file_name'          => $batchName,
            'category_id'        => $catId,
            'imported_by'        => $userId,
            'card_count'         => 0,
            'provider_share_pct' => $providerSharePct,
            'note'               => '',
            'destination'        => $destination,
            'created_at'         => $now,
        ]);

        $imported = 0;
        $n        = 0;
        $limit    = 10000;

        for ($i = $start; $i < count($rawRows) && $n < $limit; $i++) {
            $user = trim((string) ($rawRows[$i][0] ?? ''));
            $pass = trim((string) ($rawRows[$i][1] ?? ''));
            if ($user === '') continue;
            // Skip repeated header rows anywhere in the file
            if (strtolower($user) === 'username') continue;
            $n++;

            $alias    = null;
            $aliasPwd = null;
            if ($tpl) {
                $alias    = mb_substr($this->applyTpl($user, $tpl->u_chars, (int) $tpl->u_length, $tpl->u_prefix, $tpl->u_suffix), 0, 200);
                $aliasPwd = mb_substr($this->applyTpl($pass, $tpl->p_chars, (int) $tpl->p_length, $tpl->p_prefix, $tpl->p_suffix), 0, 200);
            }

            $imported += DB::table('isp_cards')->insertOrIgnore([
                'batch_id'       => $batchId,
                'category_id'    => $catId,
                'username'       => mb_substr($user, 0, 100),
                'password'       => mb_substr($pass, 0, 100),
                'alias'          => $alias ?: null,
                'alias_password' => $aliasPwd ?: null,
                'status'         => 'available',
                'note'           => '',
                'created_at'     => $now,
            ]);
        }

        if ($imported === 0) {
            DB::table('card_batches')->where('id', $batchId)->delete();
            return ['batch_id' => null, 'batch_name' => $batchName, 'imported' => 0, 'skipped' => $n];
        }

        DB::table('card_batches')->where('id', $batchId)->update(['card_count' => $imported]);

        // Add imported cards to card stock, grouped by category
        if ($catId) {
            $this->stock->addStock($catId, $imported);
            $this->stock->addMovement($catId, 'in', $imported, 'isp_import', $batchId, "استيراد: {$batchName}");
        } else {
            // No category — group by whatever category each card has (all same batch)
            $groups = DB::table('isp_cards')
                ->where('batch_id', $batchId)
                ->whereNotNull('category_id')
                ->selectRaw('category_id, count(*) as qty')
                ->groupBy('category_id')
                ->get();
            foreach ($groups as $g) {
                $this->stock->addStock($g->category_id, $g->qty);
                $this->stock->addMovement($g->category_id, 'in', $g->qty, 'isp_import', $batchId, "استيراد: {$batchName}");
            }
        }

        return [
            'batch_id'   => $batchId,
            'batch_name' => $batchName,
            'imported'   => $imported,
            'skipped'    => $n - $imported,
        ];
    }

    /**
     * Delete a batch and all its cards, reversing their stock contribution.
     */
    public function destroyBatch(int $batchId): void
    {
        // Reverse stock: sum cards per category before deleting
        $groups = DB::table('isp_cards')
            ->where('batch_id', $batchId)
            ->whereNotNull('category_id')
            ->selectRaw('category_id, count(*) as qty')
            ->groupBy('category_id')
            ->get();

        foreach ($groups as $g) {
            $this->stock->deductStock($g->category_id, $g->qty);
            DB::table('card_stock_movements')
                ->where('ref_type', 'isp_import')
                ->where('ref_id', $batchId)
                ->where('category_id', $g->category_id)
                ->delete();
        }

        DB::table('isp_cards')->where('batch_id', $batchId)->delete();
        DB::table('card_batches')->where('id', $batchId)->delete();
    }

    /**
     * Re-apply a template to every card in a batch.
     * Returns the number of cards updated.
     */
    public function applyBatchTemplate(int $batchId, object $tpl): int
    {
        $cards = DB::table('isp_cards')->where('batch_id', $batchId)->get();

        foreach ($cards as $c) {
            DB::table('isp_cards')->where('id', $c->id)->update([
                'alias'          => mb_substr($this->applyTpl($c->username, $tpl->u_chars, (int) $tpl->u_length, $tpl->u_prefix, $tpl->u_suffix), 0, 200),
                'alias_password' => mb_substr($this->applyTpl($c->password, $tpl->p_chars, (int) $tpl->p_length, $tpl->p_prefix, $tpl->p_suffix), 0, 200),
            ]);
        }

        return $cards->count();
    }
}
