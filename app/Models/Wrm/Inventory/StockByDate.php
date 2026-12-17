<?php

namespace App\Models\Wrm\Inventory;

use App\Models\Wrm\Inventory\StockMovement;
use App\Models\Wrm\MasterBarangModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StockByDate extends Model
{
    use HasFactory;

    protected $table = 'wrm_stock_by_date';

    protected $fillable = [
        'barang_id',
        'tanggal',
        'qty',
        'qty_pallet',
    ];

    protected $casts = [
        'qty'        => 'float',
        'qty_pallet' => 'integer',
    ];

    public function barang()
    {
        return $this->belongsTo(MasterBarangModel::class, 'barang_id');
    }

    /**
     * Recalculates and saves the cumulative stock balance for a specific date (and propagates to any newer dates)
     * using the active StockOnHand (UNREST, QI, BLOCKED) as the anchor point.
     */
    public static function updateStockByDate($barangId, $date)
    {
        $dateStr = Carbon::parse($date)->toDateString();
        $endOfDay = $dateStr . ' 23:59:59';

        // Current active stock on hand (ground truth - UNREST, QI, BLOCKED only)
        $currentSohAgg = DB::table('wrm_stock_on_hand')
            ->where('barang_id', $barangId)
            ->whereNotIn('status', ['ISSUED', 'RESERVED', 'BA WAITING'])
            ->selectRaw('COALESCE(SUM(qty), 0) as total_qty, COUNT(pallet_id) as total_pallet')
            ->first();
        $currentSoh = (float) ($currentSohAgg->total_qty ?? 0);
        $currentSohPallet = (int) ($currentSohAgg->total_pallet ?? 0);

        // Sum of all outbound movements after this date
        $outAgg = StockMovement::where('barang_id', $barangId)
            ->where('jenis', 'out')
            ->where('tanggal', '>', $endOfDay)
            ->selectRaw('COALESCE(SUM(qty), 0) as total_qty, COUNT(*) as total_pallet')
            ->first();
        $outAfter = (float) ($outAgg->total_qty ?? 0);
        $outPalletAfter = (int) ($outAgg->total_pallet ?? 0);

        // Sum of all inbound movements after this date
        $inAgg = StockMovement::where('barang_id', $barangId)
            ->where('jenis', 'in')
            ->where('tanggal', '>', $endOfDay)
            ->selectRaw('COALESCE(SUM(qty), 0) as total_qty, COUNT(*) as total_pallet')
            ->first();
        $inAfter = (float) ($inAgg->total_qty ?? 0);
        $inPalletAfter = (int) ($inAgg->total_pallet ?? 0);

        $qty = $currentSoh + $outAfter - $inAfter;
        $qtyPallet = max(0, $currentSohPallet + $outPalletAfter - $inPalletAfter);

        self::updateOrCreate(
            ['barang_id' => $barangId, 'tanggal' => $dateStr],
            ['qty' => $qty, 'qty_pallet' => $qtyPallet]
        );

        // Update all subsequent dates that exist in the database for this item
        $subsequentDates = self::where('barang_id', $barangId)
            ->where('tanggal', '>', $dateStr)
            ->pluck('tanggal');

        foreach ($subsequentDates as $subDate) {
            $subDateStr = Carbon::parse($subDate)->toDateString();
            $subEndOfDay = $subDateStr . ' 23:59:59';

            $outSubAgg = StockMovement::where('barang_id', $barangId)
                ->where('jenis', 'out')
                ->where('tanggal', '>', $subEndOfDay)
                ->selectRaw('COALESCE(SUM(qty), 0) as total_qty, COUNT(*) as total_pallet')
                ->first();

            $inSubAgg = StockMovement::where('barang_id', $barangId)
                ->where('jenis', 'in')
                ->where('tanggal', '>', $subEndOfDay)
                ->selectRaw('COALESCE(SUM(qty), 0) as total_qty, COUNT(*) as total_pallet')
                ->first();

            self::where('barang_id', $barangId)
                ->where('tanggal', $subDateStr)
                ->update([
                    'qty'        => $currentSoh + (float) ($outSubAgg->total_qty ?? 0) - (float) ($inSubAgg->total_qty ?? 0),
                    'qty_pallet' => max(0, $currentSohPallet + (int) ($outSubAgg->total_pallet ?? 0) - (int) ($inSubAgg->total_pallet ?? 0)),
                ]);
        }
    }

    /**
     * Snapshots and records daily stock balance for all master items for a given date.
     * Default date is today.
     *
     * @param string|\Carbon\Carbon|null $date
     * @return int Count of records processed
     */
    public static function syncDailyStock($date = null)
    {
        $dateStr = $date ? Carbon::parse($date)->toDateString() : Carbon::today()->toDateString();
        $endOfDay = $dateStr . ' 23:59:59';

        // 1. Current active stock on hand (UNREST, QI, BLOCKED only) grouped by barang_id
        $activeSoh = DB::table('wrm_stock_on_hand')
            ->whereNotIn('status', ['ISSUED', 'RESERVED', 'BA WAITING'])
            ->select('barang_id', DB::raw('SUM(qty) as total_qty'), DB::raw('COUNT(pallet_id) as total_pallet'))
            ->groupBy('barang_id')
            ->get()
            ->keyBy('barang_id');

        // 2. Out movements after the specified date
        $outMovements = StockMovement::where('jenis', 'out')
            ->where('tanggal', '>', $endOfDay)
            ->select('barang_id', DB::raw('SUM(qty) as total_qty'), DB::raw('COUNT(*) as total_pallet'))
            ->groupBy('barang_id')
            ->get()
            ->keyBy('barang_id');

        // 3. In movements after the specified date
        $inMovements = StockMovement::where('jenis', 'in')
            ->where('tanggal', '>', $endOfDay)
            ->select('barang_id', DB::raw('SUM(qty) as total_qty'), DB::raw('COUNT(*) as total_pallet'))
            ->groupBy('barang_id')
            ->get()
            ->keyBy('barang_id');

        // 4. Get all master barang IDs
        $barangIds = MasterBarangModel::pluck('id');

        $now = now();
        $records = [];

        foreach ($barangIds as $barangId) {
            $sohRow = $activeSoh->get($barangId);
            $outRow = $outMovements->get($barangId);
            $inRow  = $inMovements->get($barangId);

            $soh = (float) ($sohRow->total_qty ?? 0);
            $outAfter = (float) ($outRow->total_qty ?? 0);
            $inAfter = (float) ($inRow->total_qty ?? 0);

            $sohPallet = (int) ($sohRow->total_pallet ?? 0);
            $outPalletAfter = (int) ($outRow->total_pallet ?? 0);
            $inPalletAfter = (int) ($inRow->total_pallet ?? 0);

            $qty = $soh + $outAfter - $inAfter;
            $qtyPallet = max(0, $sohPallet + $outPalletAfter - $inPalletAfter);

            $records[] = [
                'barang_id'  => $barangId,
                'tanggal'    => $dateStr,
                'qty'        => $qty,
                'qty_pallet' => $qtyPallet,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // Batch upsert into wrm_stock_by_date
        foreach (array_chunk($records, 500) as $chunk) {
            self::upsert($chunk, ['barang_id', 'tanggal'], ['qty', 'qty_pallet', 'updated_at']);
        }

        return count($records);
    }

    /**
     * Reconstructs all daily history records for all items from the movements table
     * using the active StockOnHand (UNREST, QI, BLOCKED) as the anchor point.
     */
    public static function syncAllHistory()
    {
        self::truncate();

        $barangIds = MasterBarangModel::pluck('id');
        foreach ($barangIds as $barangId) {
            // Current Active SOH (UNREST, QI, BLOCKED only)
            $currentSohAgg = DB::table('wrm_stock_on_hand')
                ->where('barang_id', $barangId)
                ->whereNotIn('status', ['ISSUED', 'RESERVED', 'BA WAITING'])
                ->selectRaw('COALESCE(SUM(qty), 0) as total_qty, COUNT(pallet_id) as total_pallet')
                ->first();
            $currentSoh = (float) ($currentSohAgg->total_qty ?? 0);
            $currentSohPallet = (int) ($currentSohAgg->total_pallet ?? 0);

            // Find all dates where movements occurred for this item
            $dates = StockMovement::where('barang_id', $barangId)
                ->selectRaw('DATE(tanggal) as date')
                ->distinct()
                ->pluck('date');

            foreach ($dates as $date) {
                $endOfDay = $date . ' 23:59:59';

                $outAgg = StockMovement::where('barang_id', $barangId)
                    ->where('jenis', 'out')
                    ->where('tanggal', '>', $endOfDay)
                    ->selectRaw('COALESCE(SUM(qty), 0) as total_qty, COUNT(*) as total_pallet')
                    ->first();

                $inAgg = StockMovement::where('barang_id', $barangId)
                    ->where('jenis', 'in')
                    ->where('tanggal', '>', $endOfDay)
                    ->selectRaw('COALESCE(SUM(qty), 0) as total_qty, COUNT(*) as total_pallet')
                    ->first();

                $qty = $currentSoh + (float) ($outAgg->total_qty ?? 0) - (float) ($inAgg->total_qty ?? 0);
                $qtyPallet = max(0, $currentSohPallet + (int) ($outAgg->total_pallet ?? 0) - (int) ($inAgg->total_pallet ?? 0));

                self::create([
                    'barang_id'  => $barangId,
                    'tanggal'    => $date,
                    'qty'        => $qty,
                    'qty_pallet' => $qtyPallet,
                ]);
            }
        }
    }
}
