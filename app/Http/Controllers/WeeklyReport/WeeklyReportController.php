<?php

namespace App\Http\Controllers\WeeklyReport;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Vehicle\VehicleAnalyticsController;
use App\Models\Vehicle\VehicleTransaction;
use App\Models\WeeklyReport\WarehouseCostRatioMonthly;
use App\Models\WeeklyReport\WeeklyImprovement;
use App\Models\WeeklyReport\WeeklyReportTarget;
use App\Models\WeeklyReport\WfgMb51Smu;
use App\Models\WeeklyReport\WfgOvertimeDaily;
use App\Models\WeeklyReport\WfgOvertimeMonthly;
use App\Models\WeeklyReport\WfgPlanActualDaily;
use App\Models\WeeklyReport\WfgThroughputDaily;
use App\Models\WeeklyReport\WfgThroughputMonthly;
use App\Models\Wfg\BarangWfgModel;
use App\Models\WeeklyReport\WpmInventoryWeekly;
use App\Models\WeeklyReport\WrmCapacityWeekly;
use App\Models\WeeklyReport\WrmGulaKelapaWeekly;
use App\Models\WeeklyReport\WrmIncomingDaily;
use App\Models\WeeklyReport\WrmSusutMonthly;
use App\Models\WeeklyReport\WrmTransferDaily;
use App\Models\WeeklyReport\WlqDaily;
use App\Models\WeeklyReport\WlqStockWeekly;
use App\Models\WeeklyReport\WspBatubaraDaily;
use App\Models\WeeklyReport\WspPoImport;
use App\Models\WeeklyReport\WspSolarDaily;
use App\Models\Wsp\BarangModel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class WeeklyReportController extends Controller
{
    private const MONTH_LABELS_ID = [
        1  => 'Jan',
        2  => 'Feb',
        3  => 'Mar',
        4  => 'Apr',
        5  => 'Mei',
        6  => 'Jun',
        7  => 'Jul',
        8  => 'Aug',
        9  => 'Spt',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    private const MONTH_FULL_ID = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Halaman Web Slideshow Presentasi (Fullscreen 16:9)
     */
    public function slideshow()
    {
        $years = $this->getAvailableYears();
        $defaultYear = $years[0] ?? (int) now()->year;

        return view('weekly_report.slideshow', compact('years', 'defaultYear'));
    }

    /**
     * Halaman Kelola Data Weekly (Daily, Monthly Override, Target Tahunan)
     */
    public function manage()
    {
        $years = $this->getAvailableYears();
        $defaultYear = $years[0] ?? (int) now()->year;

        return view('weekly_report.manage', compact('years', 'defaultYear'));
    }

    /**
     * API Data Lengkap untuk Slideshow (Slide 1 - Slide 3)
     */
    public function getSlideshowData(Request $request)
    {
        $year = (int) $request->input('year', 0);
        if ($year <= 0) {
            $years = $this->getAvailableYears();
            $year = $years[0] ?? (int) now()->year;
        }

        $target = WeeklyReportTarget::where('year', $year)->first();
        $targetOutboundBox = (float) ($target->target_outbound_box ?? 0);
        $targetNote        = $target->target_note ?? '';
        $coverTitle        = $target->cover_title ?? 'WAREHOUSE DEPT';
        $coverSubtitle     = $target->cover_subtitle ?? 'WFG, WRM, WPM, WCP, WSP & BATU BARA';
        $coverPresenter    = $target->cover_presenter ?? 'Warehouse Dept.';

        // === SLIDE 2: MONTHLY & YTD ===
        $monthlyCurrent = WfgThroughputMonthly::where('year', $year)
            ->orderByDesc('month')
            ->get();

        $monthlyPrev = WfgThroughputMonthly::where('year', $year - 1)->get();

        $actualYtd     = (float) $monthlyCurrent->sum('qty_outbound_box');
        $actualYtdPrev = ($target && $target->actual_ytd_prev_box !== null)
            ? (float) $target->actual_ytd_prev_box
            : (float) $monthlyPrev->sum('qty_outbound_box');
        $gapVsTarget   = $actualYtd - $targetOutboundBox;
        $versusPrev    = $actualYtd - $actualYtdPrev;
        $versusPrevPct = $actualYtdPrev > 0
            ? round((($actualYtd - $actualYtdPrev) / $actualYtdPrev) * 100, 2)
            : 0.0;

        $actualPct = $targetOutboundBox > 0
            ? round(min(100, max(0, ($actualYtd / $targetOutboundBox) * 100)), 1)
            : 0.0;
        $gapPct = $targetOutboundBox > 0
            ? round(max(0, 100 - $actualPct), 1)
            : 0.0;

        $shortYear = substr((string) $year, -2);
        $monthlyTable = $monthlyCurrent->map(function ($row) use ($shortYear) {
            $mLabel = (self::MONTH_LABELS_ID[$row->month] ?? $row->month) . ' ' . $shortYear;
            return [
                'month'                   => $row->month,
                'month_label'             => $mLabel,
                'period_code'             => $row->period_code,
                'qty_outbound_box'        => (float) $row->qty_outbound_box,
                'qty_outbound_pallet'     => (float) $row->qty_outbound_pallet,
                'qty_inbound_box'         => (float) $row->qty_inbound_box,
                'qty_inbound_pallet'      => (float) $row->qty_inbound_pallet,
                'total_throughput_box'    => (float) $row->total_throughput_box,
                'total_throughput_pallet' => (float) $row->total_throughput_pallet,
                'is_manual_override'      => (bool) $row->is_manual_override,
            ];
        })->values();

        // === SLIDE 3: DAILY & WEEKLY CUT-OFF SENIN - SABTU ===
        $availableWeeks = $this->buildAvailableWeeks($year);

        $selectedWeekStart = $request->input('week_start');
        if ($selectedWeekStart) {
            $weekMonday = Carbon::parse($selectedWeekStart)->startOfWeek(Carbon::MONDAY);
        } elseif (!empty($availableWeeks)) {
            $weekMonday = Carbon::parse($availableWeeks[0]['week_start'])->startOfWeek(Carbon::MONDAY);
        } else {
            $weekMonday = Carbon::createFromDate($year, (int) now()->month, (int) now()->day)->startOfWeek(Carbon::MONDAY);
        }
        $weekSaturday = $weekMonday->copy()->addDays(5);
        [$effectiveStart, $effectiveEnd] = $this->resolveMonthlyCutoffRange($weekMonday, $weekSaturday);

        // Tanggal update & label periode cover
        $updateDateInput = $request->input('update_date');
        if ($updateDateInput) {
            $updateCarbon = Carbon::parse($updateDateInput);
        } else {
            $latestDaily = WfgThroughputDaily::whereYear('tanggal', $year)->max('tanggal');
            $updateCarbon = $latestDaily ? Carbon::parse($latestDaily) : now();
        }

        // Chart kiri & tabel statistik kiri: Monthly existing dari tanggal 1 s/d data terbaru / tanggal aktif
        $monthStart = $effectiveEnd->copy()->startOfMonth();
        $monthEnd   = $effectiveEnd->copy();
        if (
            $updateDateInput
            && $updateCarbon->year === $monthStart->year
            && $updateCarbon->month === $monthStart->month
            && $updateCarbon->lt($monthEnd)
        ) {
            $monthEnd = $updateCarbon->copy();
        }

        $dailyMonthRows = WfgThroughputDaily::whereBetween('tanggal', [
            $monthStart->format('Y-m-d'),
            $monthEnd->format('Y-m-d'),
        ])
            ->orderBy('tanggal', 'asc')
            ->get();

        // Filter hari yang memiliki data > 0 untuk tampilan chart & min/max/avg yang akurat
        $activeDailyRows = $dailyMonthRows->filter(function ($r) {
            return (float) $r->qty_outbound_pallet > 0 || (float) $r->qty_inbound_pallet > 0;
        })->values();

        if ($activeDailyRows->isEmpty()) {
            $activeDailyRows = $dailyMonthRows;
        }

        $dailyChart = $activeDailyRows->map(function ($r) {
            return [
                'tanggal'        => $r->tanggal->format('d-m-Y'),
                'day_label'      => $r->tanggal->format('d'),
                'full_date'      => $r->tanggal->format('d-m-Y'),
                'outbound_pal'   => (float) $r->qty_outbound_pallet,
                'inbound_pal'    => (float) $r->qty_inbound_pallet,
            ];
        })->values();

        $outValues = $activeDailyRows->pluck('qty_outbound_pallet')->map(fn($v) => (float) $v)->all();
        $inValues  = $activeDailyRows->pluck('qty_inbound_pallet')->map(fn($v) => (float) $v)->all();

        $totalOutbound = array_sum($outValues);
        $totalInbound  = array_sum($inValues);
        $gapPallet     = $totalOutbound - $totalInbound;

        $maxOutbound = !empty($outValues) ? max($outValues) : 0;
        $minOutbound = !empty($outValues) ? min($outValues) : 0;
        $avgOutbound = !empty($outValues) ? round($totalOutbound / count($outValues)) : 0;

        $maxInbound = !empty($inValues) ? max($inValues) : 0;
        $minInbound = !empty($inValues) ? min($inValues) : 0;
        $avgInbound = !empty($inValues) ? round($totalInbound / count($inValues)) : 0;

        // Trend Mingguan (Last 4 Weeks terhitung dari Week Now = 5 data: weekNow-4 s/d weekNow)
        $trendStart = $weekMonday->copy()->subWeeks(4)->format('Y-m-d');
        $trendEnd   = $weekSaturday->format('Y-m-d');

        $weeklyBuckets = [];
        for ($w = 4; $w >= 0; $w--) {
            $mon = $weekMonday->copy()->subWeeks($w);
            $key = $mon->format('Y-m-d');
            $weeklyBuckets[$key] = [
                'week_number'     => $mon->isoWeek(),
                'week_start'      => $key,
                'week_end'        => $mon->copy()->addDays(5)->format('Y-m-d'),
                'outbound_pallet' => 0.0,
                'inbound_pallet'  => 0.0,
            ];
        }

        $trendDaily = WfgThroughputDaily::whereBetween('tanggal', [$trendStart, $trendEnd])
            ->whereRaw('DAYOFWEEK(tanggal) BETWEEN 2 AND 7') // Senin (2) s/d Sabtu (7)
            ->orderBy('tanggal', 'asc')
            ->get();

        foreach ($trendDaily as $d) {
            $mon = $d->tanggal->copy()->startOfWeek(Carbon::MONDAY);
            $key = $mon->format('Y-m-d');
            if (isset($weeklyBuckets[$key])) {
                $weeklyBuckets[$key]['outbound_pallet'] += (float) $d->qty_outbound_pallet;
                $weeklyBuckets[$key]['inbound_pallet']  += (float) $d->qty_inbound_pallet;
            }
        }
        ksort($weeklyBuckets);
        $weeklyTrend = array_values($weeklyBuckets);

        // Hitung linear trendline sederhana untuk chart kanan Slide 3
        $trendLine = $this->computeLinearTrend(array_column($weeklyTrend, 'outbound_pallet'));
        foreach ($weeklyTrend as $idx => &$wt) {
            $wt['trend'] = $trendLine[$idx] ?? $wt['outbound_pallet'];
        }
        unset($wt);

        // Last Week comparison (index 3 = Last Week, index 4 = Week Now)
        $lastWeekBucket    = $weeklyTrend[3] ?? ['outbound_pallet' => 0.0, 'inbound_pallet' => 0.0];
        $currentWeekBucket = $weeklyTrend[4] ?? ['outbound_pallet' => 0.0, 'inbound_pallet' => 0.0];

        $lastWeekOutbound = (float) $lastWeekBucket['outbound_pallet'];
        $lastWeekInbound  = (float) $lastWeekBucket['inbound_pallet'];
        $diffOutbound     = (float) $currentWeekBucket['outbound_pallet'] - $lastWeekOutbound;
        $diffInbound      = (float) $currentWeekBucket['inbound_pallet'] - $lastWeekInbound;

        $monthFullName   = self::MONTH_FULL_ID[(int) $updateCarbon->month] ?? $updateCarbon->format('F');
        $updateDateLabel = $updateCarbon->day . ' ' . $monthFullName . ' ' . $updateCarbon->year;
        $periodeLabel    = 'Periode ' . $monthFullName . ' ' . $year;

        // === SLIDE 4: PLAN VS ACTUAL & JAM LEMBUR ===
        $s4PrevMonday   = $weekMonday->copy()->subWeek();
        $s4PrevSaturday = $s4PrevMonday->copy()->addDays(5);
        [$s4PrevStart, $s4PrevEnd] = $this->resolveMonthlyCutoffRange($s4PrevMonday, $s4PrevSaturday);

        $s4PlanActualCurr = WfgPlanActualDaily::whereBetween('tanggal', [
            $effectiveStart->format('Y-m-d'),
            $effectiveEnd->format('Y-m-d'),
        ])->orderBy('tanggal', 'asc')->get()->keyBy(fn($r) => $r->tanggal->format('Y-m-d'));

        $s4PlanActualPrev = WfgPlanActualDaily::whereBetween('tanggal', [
            $s4PrevStart->format('Y-m-d'),
            $s4PrevEnd->format('Y-m-d'),
        ])->get();

        // Chart Slide 4: tampilkan seluruh data existing di bulan aktif ($monthStart .. $monthEnd) sama seperti Slide 3
        $s4PlanActualMonth = WfgPlanActualDaily::whereBetween('tanggal', [
            $monthStart->format('Y-m-d'),
            $monthEnd->format('Y-m-d'),
        ])->orderBy('tanggal', 'asc')->get()->keyBy(fn($r) => $r->tanggal->format('Y-m-d'));

        $s4OvertimeMonth = WfgOvertimeDaily::whereBetween('tanggal', [
            $monthStart->format('Y-m-d'),
            $monthEnd->format('Y-m-d'),
        ])->get()->keyBy(fn($r) => $r->tanggal->format('Y-m-d'));

        $autoTruckCounts = $this->getAutoWfgTruckCountsByDate($monthStart, $monthEnd);

        $s4Table = [];
        foreach ($s4PlanActualCurr as $dateKey => $row) {
            $plan = (float) $row->scm_plan_box;
            $actual = (float) $row->outbound_total_box;
            $pctActVsPlan = $plan > 0 ? round(($actual / $plan) * 100, 2) : 0.0;
            $pctGap = $actual > 0 ? round((($actual - $plan) / $actual) * 100, 2) : 0.0;

            $s4Table[] = [
                'tanggal'                => $dateKey,
                'date_label'             => $row->tanggal->format('d'),
                'full_date'              => $row->tanggal->format('d-m-Y'),
                'scm_plan_box'           => $plan,
                'outbound_bas_box'       => (float) $row->outbound_bas_box,
                'outbound_bas_pallet'    => (float) $row->outbound_bas_pallet,
                'outbound_smu_box'       => (float) $row->outbound_smu_box,
                'outbound_smu_pallet'    => (float) $row->outbound_smu_pallet,
                'outbound_total_box'     => $actual,
                'outbound_total_pallet'  => (float) $row->outbound_total_pallet,
                'pct_actual_vs_plan'     => $pctActVsPlan,
                'pct_gap_actual_vs_plan' => $pctGap,
            ];
        }

        $s4Chart = [];
        foreach ($s4PlanActualMonth as $dateKey => $paRow) {
            $otRow = $s4OvertimeMonth->get($dateKey);
            $cDate = Carbon::parse($dateKey);

            $qtyPal = (float) $paRow->outbound_total_pallet;
            $qtyMobil = $paRow->qty_mobil !== null
                ? (int) $paRow->qty_mobil
                : (int) ($autoTruckCounts[$dateKey] ?? 0);
            $jamLembur = $otRow ? (float) $otRow->total_jam : 0.0;

            $s4Chart[] = [
                'tanggal'    => $dateKey,
                'day_label'  => $cDate->format('d'),
                'full_date'  => $cDate->format('d-m-Y'),
                'qty_pal'    => $qtyPal,
                'qty_mobil'  => $qtyMobil,
                'jam_lembur' => $jamLembur,
            ];
        }

        $prevPlanSum   = (float) $s4PlanActualPrev->sum('scm_plan_box');
        $prevActualSum = (float) $s4PlanActualPrev->sum('outbound_total_box');
        $prevFulfill   = $prevPlanSum > 0 ? round(($prevActualSum / $prevPlanSum) * 100, 2) : 0.0;

        $currPlanSum   = (float) $s4PlanActualCurr->sum('scm_plan_box');
        $currActualSum = (float) $s4PlanActualCurr->sum('outbound_total_box');
        $currFulfill   = $currPlanSum > 0 ? round(($currActualSum / $currPlanSum) * 100, 2) : 0.0;

        $rowCountBas = count($s4Table);
        $avgOutBas   = $rowCountBas > 0 ? round(array_sum(array_column($s4Table, 'outbound_bas_box')) / $rowCountBas) : 0;
        $avgOutSmu   = $rowCountBas > 0 ? round(array_sum(array_column($s4Table, 'outbound_smu_box')) / $rowCountBas) : 0;

        $prevMonthShort = self::MONTH_LABELS_ID[(int) $s4PrevEnd->month] ?? $s4PrevEnd->format('M');
        $currMonthShort = self::MONTH_LABELS_ID[(int) $effectiveEnd->month] ?? $effectiveEnd->format('M');

        // === SLIDE 5 & 6: BOX / MANPOWER (ALL S.LOC & BAS ONLY) ===
        $mpBas             = (int) ($target->mp_bas ?? 19);
        $mpSmu             = (int) ($target->mp_smu ?? 8);
        $mpTotalDefault    = max(1, $mpBas + $mpSmu);
        $mpBasDefault      = max(1, $mpBas);
        $targetBoxPerMpBas = (float) ($target->target_box_per_mp_bas ?? 3600);
        $mpBasDetail       = ($target?->mp_bas_detail) ?: 'Checker = 6 | Admin = 2 | OP FL = 4 | Op PM = 6 | SC = 1';

        $s5DailyCategories = ['Avg'];
        $s5DailyInbound    = [0];
        $s5DailyOutbound   = [0];
        $s5DailyBoxPerMp   = [0];

        $sumInAll    = 0.0;
        $sumOutAll   = 0.0;
        $sumBoxPerMp = 0.0;
        $activeDays  = 0;

        foreach ($dailyMonthRows as $dRow) {
            $inAll  = (float) $dRow->qty_inbound_box + (float) $dRow->inbound_smu_box;
            $outAll = (float) $dRow->qty_outbound_box + (float) $dRow->outbound_smu_box;
            $totAll = $inAll + $outAll;

            $rowMpAll = (int) $dRow->jml_mp;
            if ($rowMpAll <= 0) {
                $rowMpSum = (int) $dRow->jml_mp_bas + (int) $dRow->jml_mp_smu;
                $rowMpAll = $rowMpSum > 0 ? $rowMpSum : $mpTotalDefault;
            }
            $dayBoxPerMp = $rowMpAll > 0 ? round($totAll / $rowMpAll) : 0;

            $s5DailyCategories[] = $dRow->tanggal->format('d');
            $s5DailyInbound[]    = round($inAll);
            $s5DailyOutbound[]   = round($outAll);
            $s5DailyBoxPerMp[]   = $dayBoxPerMp;

            $sumInAll    += $inAll;
            $sumOutAll   += $outAll;
            $sumBoxPerMp += $dayBoxPerMp;
            $activeDays++;
        }

        if ($activeDays > 0) {
            $s5DailyInbound[0]  = round($sumInAll / $activeDays);
            $s5DailyOutbound[0] = round($sumOutAll / $activeDays);
            $s5DailyBoxPerMp[0] = round($sumBoxPerMp / $activeDays);
        }

        $s5MonthlyCurr = $this->buildMonthlyBoxPerMpSeries($year, $mpTotalDefault, $mpBasDefault);
        $s5MonthlyPrev = $this->buildMonthlyBoxPerMpSeries($year - 1, $mpTotalDefault, $mpBasDefault);

        $s5ActiveCurr = array_filter(array_column($s5MonthlyCurr, 'box_per_mp_all'), fn ($v) => $v > 0);
        $s5ActivePrev = array_filter(array_column($s5MonthlyPrev, 'box_per_mp_all'), fn ($v) => $v > 0);
        $s5YtdCurr    = count($s5ActiveCurr) > 0 ? round(array_sum($s5ActiveCurr) / count($s5ActiveCurr)) : 0;
        $s5YtdPrev    = count($s5ActivePrev) > 0 ? round(array_sum($s5ActivePrev) / count($s5ActivePrev)) : 0;

        $s6ActiveCurr = array_filter(array_column($s5MonthlyCurr, 'box_per_mp_bas'), fn ($v) => $v > 0);
        $s6YtdCurr    = count($s6ActiveCurr) > 0 ? round(array_sum($s6ActiveCurr) / count($s6ActiveCurr)) : 0;

        // === SLIDE 7: % OVERTIME WAREHOUSE ===
        $s7Curr = $this->buildOvertimeMonthlySeries($year);
        $s7Prev = $this->buildOvertimeMonthlySeries($year - 1);
        $s7PctCurr = array_map(fn ($r) => (float) $r['pct_overtime'], $s7Curr['data']);
        $s7PctPrev = array_map(fn ($r) => (float) $r['pct_overtime'], $s7Prev['data']);
        $s7PctDiff = [];
        for ($i = 0; $i < 12; $i++) {
            $s7PctDiff[] = ($s7PctCurr[$i] == 0.0 && $s7PctPrev[$i] == 0.0)
                ? null
                : round($s7PctCurr[$i] - $s7PctPrev[$i], 2);
        }

        return response()->json([
            'status'          => true,
            'year'            => $year,
            'prev_year'       => $year - 1,
            'available_weeks' => $availableWeeks,
            'selected_week'   => [
                'week_number' => $weekMonday->isoWeek(),
                'week_start'  => $weekMonday->format('Y-m-d'),
                'week_end'    => $weekSaturday->format('Y-m-d'),
                'label'       => 'Week ' . $weekMonday->isoWeek() . ' (' . $effectiveStart->format('d-m-Y') . ' - ' . $effectiveEnd->format('d-m-Y') . ')',
            ],
            'slide1' => [
                'cover_title'       => $coverTitle,
                'cover_subtitle'    => $coverSubtitle,
                'cover_presenter'   => $coverPresenter,
                'periode_label'     => $periodeLabel,
                'update_date_label' => $updateDateLabel,
                'update_date_raw'   => $updateCarbon->format('Y-m-d'),
            ],
            'slide2' => [
                'target_ytd'      => $targetOutboundBox,
                'target_note'     => $targetNote,
                'actual_ytd'      => $actualYtd,
                'gap_vs_target'   => $gapVsTarget,
                'actual_ytd_prev' => $actualYtdPrev,
                'versus_prev'     => $versusPrev,
                'versus_prev_pct' => $versusPrevPct,
                'donut'           => [
                    'actual_pct' => $actualPct,
                    'gap_pct'    => $gapPct,
                ],
                'monthly_table'   => $monthlyTable,
            ],
            'slide3' => [
                'daily_chart'  => $dailyChart,
                'weekly_trend' => $weeklyTrend,
                'stats'        => [
                    'total_outbound' => $totalOutbound,
                    'total_inbound'  => $totalInbound,
                    'gap'            => $gapPallet,
                    'max_outbound'   => $maxOutbound,
                    'min_outbound'   => $minOutbound,
                    'avg_outbound'   => $avgOutbound,
                    'max_inbound'    => $maxInbound,
                    'min_inbound'    => $minInbound,
                    'avg_inbound'    => $avgInbound,
                ],
                'last_week'    => [
                    'outbound'      => $lastWeekOutbound,
                    'inbound'       => $lastWeekInbound,
                    'diff_outbound' => $diffOutbound,
                    'diff_inbound'  => $diffInbound,
                ],
            ],
            'slide4' => [
                'chart'   => $s4Chart,
                'table'   => $s4Table,
                'summary' => [
                    'prev_week' => [
                        'label'           => 'Week - ' . $s4PrevEnd->weekOfMonth . ' (' . $prevMonthShort . ') ' . $s4PrevEnd->year,
                        'plan'            => $prevPlanSum,
                        'actual'          => $prevActualSum,
                        'fulfillment_pct' => $prevFulfill,
                    ],
                    'current_week' => [
                        'label'           => 'Week - ' . $effectiveEnd->weekOfMonth . ' (' . $currMonthShort . ') ' . $effectiveEnd->year,
                        'plan'            => $currPlanSum,
                        'actual'          => $currActualSum,
                        'fulfillment_pct' => $currFulfill,
                    ],
                    'avg_outbound_bas' => $avgOutBas,
                    'avg_outbound_smu' => $avgOutSmu,
                ],
            ],
            'slide5' => [
                'chart' => [
                    'categories'  => $s5DailyCategories,
                    'qty_inbound' => $s5DailyInbound,
                    'qty_outbound'=> $s5DailyOutbound,
                    'box_per_mp'  => $s5DailyBoxPerMp,
                ],
                'kpi' => [
                    'ytd_current' => $s5YtdCurr,
                    'ytd_prev'    => $s5YtdPrev,
                    'diff'        => $s5YtdCurr - $s5YtdPrev,
                ],
                'mp_detail' => [
                    'smu'   => $mpSmu,
                    'bas'   => $mpBas,
                    'total' => $mpTotalDefault,
                ],
                'monthly_table' => array_map(fn ($r) => [
                    'month'       => $r['month'],
                    'month_short' => $r['month_short'],
                    'box_per_mp'  => $r['box_per_mp_all'],
                ], $s5MonthlyCurr),
            ],
            'slide6' => [
                'chart' => [
                    'categories' => array_column($s5MonthlyCurr, 'month_short'),
                    'box_per_mp' => array_column($s5MonthlyCurr, 'box_per_mp_bas'),
                ],
                'kpi' => [
                    'target'      => round($targetBoxPerMpBas),
                    'ytd_current' => $s6YtdCurr,
                    'diff'        => $s6YtdCurr - round($targetBoxPerMpBas),
                ],
                'mp_detail' => [
                    'detail_text' => $mpBasDetail,
                    'total'       => $mpBasDefault,
                ],
                'monthly_table' => array_map(fn ($r) => [
                    'month'       => $r['month'],
                    'month_short' => $r['month_short'],
                    'box_per_mp'  => $r['box_per_mp_bas'],
                ], $s5MonthlyCurr),
            ],
            'slide7' => [
                'categories'  => array_map(fn ($r) => $r['month_name'], $s7Curr['data']),
                'pct_current' => $s7PctCurr,
                'pct_prev'    => $s7PctPrev,
                'pct_diff'    => $s7PctDiff,
                'mtd_current' => $s7Curr['mtd_pct'],
                'mtd_prev'    => $s7Prev['mtd_pct'],
                'mtd_diff'    => round($s7Curr['mtd_pct'] - $s7Prev['mtd_pct'], 2),
                'kuota_awal'  => $s7Curr['kuota_awal'],
            ],
            'slide8' => $this->buildSlide8VehicleAnalytics($monthStart, $monthEnd),
            'slide9' => $this->buildSlide9WpmCapacity($weekMonday),
            'slide10' => $this->buildSlide10WrmCapacity($weekMonday, $effectiveEnd),
            'slide11' => $this->buildSlide11WrmIncoming($effectiveStart, $effectiveEnd),
            'slide12' => $this->buildSlide12WrmTransfer($effectiveStart, $effectiveEnd),
            'slide13' => $this->buildSlide13WrmGulaKelapa($year),
            'slide14' => $this->buildSlide14WrmSusut($year),
            'slide15' => $this->buildSlide15Wlq($weekMonday, $effectiveStart, $effectiveEnd),
            'slide16' => $this->buildSlide16WspBatubara($year, $effectiveStart, $effectiveEnd),
            'slide17' => $this->buildSlide17WspSolar($year, $effectiveStart, $effectiveEnd),
            'slide18' => $this->buildSlide18WspPoImport(),
            'slide19' => $this->buildSlide19Wcp(),
            'slide20' => $this->buildSlide20CostRatio($year),
            'slide21' => $this->buildSlide21Improvement(),
            'slide22' => [
                'presenter' => $coverPresenter ?: 'Warehouse Dept',
                'quote'     => 'Success is the result of perfection, hard work, learning from failure, loyalty, and persistence.',
            ],
        ]);
    }

    /* =========================================================================
     * CRUD TAB 1: DAILY THROUGHPUT (Manual & Upload Excel)
     * ========================================================================= */

    public function dailyList(Request $request)
    {
        $query = WfgThroughputDaily::query();

        if ($request->filled('date_from') || $request->filled('date_to')) {
            if ($request->filled('date_from')) {
                $query->whereDate('tanggal', '>=', $request->input('date_from'));
            }
            if ($request->filled('date_to')) {
                $query->whereDate('tanggal', '<=', $request->input('date_to'));
            }
        } elseif ($request->filled('date')) {
            $query->whereDate('tanggal', $request->input('date'));
        } else {
            $rawYears = $request->input('years');
            if (is_string($rawYears) && $rawYears !== '') {
                $rawYears = explode(',', $rawYears);
            }
            if (is_array($rawYears)) {
                $years = array_values(array_unique(array_filter(
                    array_map('intval', $rawYears),
                    fn($y) => $y >= 2020 && $y <= 2100
                )));
            } elseif ($request->filled('year')) {
                $years = [(int) $request->year];
            } else {
                $years = [];
            }

            $rawMonths = $request->input('months');
            if (is_string($rawMonths) && $rawMonths !== '') {
                $rawMonths = explode(',', $rawMonths);
            }
            if (is_array($rawMonths)) {
                $months = array_values(array_unique(array_filter(
                    array_map('intval', $rawMonths),
                    fn($m) => $m >= 1 && $m <= 12
                )));
            } elseif ($request->filled('month')) {
                $months = [(int) $request->month];
            } else {
                $months = [];
            }

            if (!empty($years)) {
                $query->whereIn(DB::raw('YEAR(tanggal)'), $years);
            }
            if (!empty($months)) {
                $query->whereIn(DB::raw('MONTH(tanggal)'), $months);
            }
        }

        $allowedSorts = [
            'tanggal',
            'qty_outbound_box',
            'qty_outbound_pallet',
            'qty_inbound_box',
            'qty_inbound_pallet',
            'total_throughput_box',
            'total_throughput_pallet',
            'outbound_smu_box',
            'inbound_smu_box',
            'jml_mp',
            'box_per_mp_all',
        ];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true)
            ? $request->input('sort_by')
            : 'tanggal';
        $sortDir = strtolower((string) $request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';

        if ($sortBy === 'box_per_mp_all') {
            $query->orderByRaw("CASE WHEN COALESCE(NULLIF(jml_mp, 0), jml_mp_bas + jml_mp_smu) > 0 THEN (total_throughput_box + outbound_smu_box + inbound_smu_box) / COALESCE(NULLIF(jml_mp, 0), jml_mp_bas + jml_mp_smu) ELSE 0 END {$sortDir}");
        } elseif ($sortBy === 'jml_mp') {
            $query->orderByRaw("COALESCE(NULLIF(jml_mp, 0), jml_mp_bas + jml_mp_smu) {$sortDir}");
        } else {
            $query->orderBy($sortBy, $sortDir);
        }
        if ($sortBy !== 'tanggal') {
            $query->orderByDesc('tanggal');
        }

        $perPage = (int) $request->input('per_page', 31);
        $perPage = in_array($perPage, [15, 31, 50, 100]) ? $perPage : 31;
        $paginator = $query->paginate($perPage);

        $targets = WeeklyReportTarget::all()->keyBy('year');
        $items = collect($paginator->items())->map(function ($r) use ($targets) {
            $yr = $r->tanggal ? (int) $r->tanggal->year : (int) date('Y');
            $t  = $targets->get($yr);
            $defBas = (int) ($t->mp_bas ?? 19);
            $defSmu = (int) ($t->mp_smu ?? 8);

            $effBas = (int) $r->jml_mp_bas > 0 ? (int) $r->jml_mp_bas : $defBas;
            $effSmu = (int) $r->jml_mp_smu > 0 ? (int) $r->jml_mp_smu : $defSmu;
            $effAll = (int) $r->jml_mp > 0 ? (int) $r->jml_mp : ($effBas + $effSmu);

            $r->effective_mp_bas = $effBas;
            $r->effective_mp_smu = $effSmu;
            $r->effective_mp_all = $effAll;

            return $r;
        })->all();

        return response()->json([
            'status'     => true,
            'data'       => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    public function dailyStore(Request $request)
    {
        $validated = $request->validate([
            'tanggal'             => 'required|date',
            'qty_outbound_box'    => 'required|numeric|min:0',
            'qty_outbound_pallet' => 'required|numeric|min:0',
            'qty_inbound_box'     => 'required|numeric|min:0',
            'qty_inbound_pallet'  => 'required|numeric|min:0',
            'outbound_smu_box'    => 'nullable|numeric|min:0',
            'inbound_smu_box'     => 'nullable|numeric|min:0',
            'jml_mp_bas'          => 'nullable|integer|min:0',
            'jml_mp_smu'          => 'nullable|integer|min:0',
        ]);

        $tanggal   = Carbon::parse($validated['tanggal']);
        $outBox    = (float) $validated['qty_outbound_box'];
        $outPal    = (float) $validated['qty_outbound_pallet'];
        $inBox     = (float) $validated['qty_inbound_box'];
        $inPal     = (float) $validated['qty_inbound_pallet'];
        $mpBas     = (int) ($validated['jml_mp_bas'] ?? 0);
        $mpSmu     = (int) ($validated['jml_mp_smu'] ?? 0);

        $existingDaily = WfgThroughputDaily::whereDate('tanggal', $tanggal->format('Y-m-d'))->first();
        $outSmuBox     = $request->filled('outbound_smu_box')
            ? (float) $validated['outbound_smu_box']
            : (float) ($existingDaily->outbound_smu_box ?? 0);
        $inSmuBox      = $request->filled('inbound_smu_box')
            ? (float) $validated['inbound_smu_box']
            : (float) ($existingDaily->inbound_smu_box ?? 0);

        WfgThroughputDaily::updateOrCreate(
            ['tanggal' => $tanggal->format('Y-m-d')],
            [
                'qty_outbound_box'        => $outBox,
                'qty_outbound_pallet'     => $outPal,
                'qty_inbound_box'         => $inBox,
                'qty_inbound_pallet'      => $inPal,
                'outbound_smu_box'        => $outSmuBox,
                'inbound_smu_box'         => $inSmuBox,
                'jml_mp_bas'              => $mpBas,
                'jml_mp_smu'              => $mpSmu,
                'jml_mp'                  => $mpBas + $mpSmu,
                'total_throughput_box'    => $outBox + $inBox,
                'total_throughput_pallet' => $outPal + $inPal,
                'created_by'              => Auth::id(),
            ]
        );

        $this->syncMonthlyFromDaily($tanggal->year, $tanggal->month, false);

        return response()->json([
            'status'  => true,
            'message' => 'Data Daily Throughput tanggal ' . $tanggal->format('d-m-Y') . ' berhasil disimpan & disinkronkan ke Monthly.',
        ]);
    }

    public function dailyUpdate(Request $request, $id)
    {
        $row = WfgThroughputDaily::findOrFail($id);

        $validated = $request->validate([
            'tanggal'             => 'required|date',
            'qty_outbound_box'    => 'required|numeric|min:0',
            'qty_outbound_pallet' => 'required|numeric|min:0',
            'qty_inbound_box'     => 'required|numeric|min:0',
            'qty_inbound_pallet'  => 'required|numeric|min:0',
            'outbound_smu_box'    => 'nullable|numeric|min:0',
            'inbound_smu_box'     => 'nullable|numeric|min:0',
            'jml_mp_bas'          => 'nullable|integer|min:0',
            'jml_mp_smu'          => 'nullable|integer|min:0',
        ]);

        $tanggal = Carbon::parse($validated['tanggal']);
        $exists  = WfgThroughputDaily::whereDate('tanggal', $tanggal->format('Y-m-d'))
            ->where('id', '!=', $row->id)
            ->exists();
        if ($exists) {
            return response()->json([
                'status'  => false,
                'message' => 'Data harian untuk tanggal ' . $tanggal->format('d-m-Y') . ' sudah ada.',
            ], 422);
        }

        $oldYear   = $row->tanggal->year;
        $oldMonth  = $row->tanggal->month;
        $outBox    = (float) $validated['qty_outbound_box'];
        $outPal    = (float) $validated['qty_outbound_pallet'];
        $inBox     = (float) $validated['qty_inbound_box'];
        $inPal     = (float) $validated['qty_inbound_pallet'];
        $outSmuBox = $request->filled('outbound_smu_box')
            ? (float) $validated['outbound_smu_box']
            : (float) ($row->outbound_smu_box ?? 0);
        $inSmuBox  = $request->filled('inbound_smu_box')
            ? (float) $validated['inbound_smu_box']
            : (float) ($row->inbound_smu_box ?? 0);
        $mpBas     = (int) ($validated['jml_mp_bas'] ?? 0);
        $mpSmu     = (int) ($validated['jml_mp_smu'] ?? 0);

        $row->update([
            'tanggal'                 => $tanggal->format('Y-m-d'),
            'qty_outbound_box'        => $outBox,
            'qty_outbound_pallet'     => $outPal,
            'qty_inbound_box'         => $inBox,
            'qty_inbound_pallet'      => $inPal,
            'outbound_smu_box'        => $outSmuBox,
            'inbound_smu_box'         => $inSmuBox,
            'jml_mp_bas'              => $mpBas,
            'jml_mp_smu'              => $mpSmu,
            'jml_mp'                  => $mpBas + $mpSmu,
            'total_throughput_box'    => $outBox + $inBox,
            'total_throughput_pallet' => $outPal + $inPal,
            'created_by'              => Auth::id(),
        ]);

        $this->syncMonthlyFromDaily($tanggal->year, $tanggal->month, false);
        if ($oldYear !== $tanggal->year || $oldMonth !== $tanggal->month) {
            $this->syncMonthlyFromDaily($oldYear, $oldMonth, false);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Data Daily Throughput tanggal ' . $tanggal->format('d-m-Y') . ' berhasil diperbarui.',
        ]);
    }

    public function dailyImportExcel(Request $request)
    {
        $request->validate([
            'file_daily' => 'required|file|mimes:xlsx,xls,csv|max:20480',
        ]);

        try {
            $filePath    = $request->file('file_daily')->getRealPath();
            $spreadsheet = IOFactory::load($filePath);
            $sheet       = $spreadsheet->getActiveSheet();
            $highestRow  = $sheet->getHighestDataRow();

            $importedCount  = 0;
            $affectedMonths = [];

            DB::beginTransaction();

            for ($r = 1; $r <= $highestRow; $r++) {
                $rawDate = $sheet->getCell("A{$r}")->getValue();
                $tanggal = $this->parseExcelDate($rawDate);
                if (!$tanggal) {
                    continue;
                }

                $outBox = $this->parseNumericValue($sheet->getCell("B{$r}")->getValue());
                $outPal = $this->parseNumericValue($sheet->getCell("C{$r}")->getValue());
                $inBox  = $this->parseNumericValue($sheet->getCell("D{$r}")->getValue());
                $inPal  = $this->parseNumericValue($sheet->getCell("E{$r}")->getValue());
                $mpBas  = (int) round($this->parseNumericValue($sheet->getCell("H{$r}")->getValue()));
                $mpSmu  = (int) round($this->parseNumericValue($sheet->getCell("I{$r}")->getValue()));

                $existingRow = WfgThroughputDaily::whereDate('tanggal', $tanggal->format('Y-m-d'))->first();

                WfgThroughputDaily::updateOrCreate(
                    ['tanggal' => $tanggal->format('Y-m-d')],
                    [
                        'qty_outbound_box'        => $outBox,
                        'qty_outbound_pallet'     => $outPal,
                        'qty_inbound_box'         => $inBox,
                        'qty_inbound_pallet'      => $inPal,
                        'outbound_smu_box'        => (float) ($existingRow->outbound_smu_box ?? 0),
                        'inbound_smu_box'         => (float) ($existingRow->inbound_smu_box ?? 0),
                        'jml_mp_bas'              => $mpBas,
                        'jml_mp_smu'              => $mpSmu,
                        'jml_mp'                  => $mpBas + $mpSmu,
                        'total_throughput_box'    => $outBox + $inBox,
                        'total_throughput_pallet' => $outPal + $inPal,
                        'created_by'              => Auth::id(),
                    ]
                );

                $ymKey = $tanggal->format('Y-m');
                $affectedMonths[$ymKey] = [$tanggal->year, $tanggal->month];
                $importedCount++;
            }

            foreach ($affectedMonths as [$yr, $mo]) {
                $this->syncMonthlyFromDaily($yr, $mo, false);
            }

            DB::commit();

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            return response()->json([
                'status'  => true,
                'message' => "Berhasil mengimpor {$importedCount} baris data Daily Throughput dan menyinkronkan " . count($affectedMonths) . " bulan ke Monthly.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WeeklyReport dailyImportExcel error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengimpor file Excel: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function dailyDownloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daily Throughput');

        $headers = [
            'A1' => 'Date',
            'B1' => 'Qty Outbound Box',
            'C1' => 'Qty Outbound Pallet',
            'D1' => 'Qty Inbound Box',
            'E1' => 'Qty Inbound Pallet',
            'F1' => 'Total Throughput (Box)',
            'G1' => 'Total Throughput (Pallet)',
            'H1' => 'Jml MP BAS',
            'I1' => 'Jml MP SMU',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        // Tambahkan comment/note hanya di header A1 (muncul saat di-hover)
        $comment = $sheet->getComment('A1');
        $comment->setAuthor('System');
        $comment->getText()->createTextRun("Format: DD-MM-YYYY\nContoh: 01-12-2026 (1 Des 2026)");
        $comment->setWidth('180pt');
        $comment->setHeight('45pt');

        // Styling header
        $sheet->getStyle('A1:I1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '990000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        // Contoh baris data
        $samples = [
            [Carbon::create(2026, 12, 1), 32752, 348, 27620, 296, 19, 8],
            [Carbon::create(2026, 12, 2), 37588, 406, 30506, 313, 19, 8],
            [Carbon::create(2026, 12, 3), 22333, 214, 38850, 344, 19, 8],
        ];

        $rowNum = 2;
        foreach ($samples as $s) {
            // Simpan sebagai STRING murni (DD-MM-YYYY)
            $sheet->setCellValueExplicit(
                "A{$rowNum}",
                $s[0]->format('d-m-Y'),
                DataType::TYPE_STRING
            );
            $sheet->setCellValue("B{$rowNum}", $s[1]);
            $sheet->setCellValue("C{$rowNum}", $s[2]);
            $sheet->setCellValue("D{$rowNum}", $s[3]);
            $sheet->setCellValue("E{$rowNum}", $s[4]);
            $sheet->setCellValue("F{$rowNum}", "=B{$rowNum}+D{$rowNum}");
            $sheet->setCellValue("G{$rowNum}", "=C{$rowNum}+E{$rowNum}");
            $sheet->setCellValue("H{$rowNum}", $s[5]);
            $sheet->setCellValue("I{$rowNum}", $s[6]);
            $rowNum++;
        }

        // Paksa kolom A2:A500 berformat TEXT (@) tanpa data validation tooltip di row
        $sheet->getStyle('A2:A500')
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_TEXT);

        $sheet->getStyle('B2:I500')->getNumberFormat()->setFormatCode('#,##0');

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'Template_Daily_Throughput_WFG.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /* =========================================================================
     * CRUD TAB 4: MB51 SMU (SAP Export Upload -> Summary ke WFG Throughput)
     * ========================================================================= */

    public function mb51SmuList(Request $request)
    {
        $query = WfgMb51Smu::query();

        if ($request->filled('date_from')) {
            $query->whereDate('posting_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('posting_date', '<=', $request->date_to);
        }
        if ($request->filled('direction') && in_array($request->direction, ['outbound', 'inbound'], true)) {
            $query->where('direction', $request->direction);
        }
        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('mid', 'like', "%{$s}%")
                    ->orWhere('material_desc', 'like', "%{$s}%")
                    ->orWhere('movement_type', 'like', "%{$s}%");
            });
        }

        $summaryQuery = WfgMb51Smu::query()
            ->whereRaw("UPPER(TRIM(uom)) = 'BOX'");
        if ($request->filled('date_from')) {
            $summaryQuery->whereDate('posting_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $summaryQuery->whereDate('posting_date', '<=', $request->date_to);
        }

        $dailySummary = $summaryQuery
            ->selectRaw("
                posting_date,
                SUM(CASE WHEN direction = 'outbound' THEN qty ELSE 0 END) as outbound_box,
                SUM(CASE WHEN direction = 'outbound' THEN qty_pallet ELSE 0 END) as outbound_pallet,
                SUM(CASE WHEN direction = 'inbound' THEN qty ELSE 0 END) as inbound_box,
                SUM(CASE WHEN direction = 'inbound' THEN qty_pallet ELSE 0 END) as inbound_pallet,
                COUNT(*) as row_count
            ")
            ->groupBy('posting_date')
            ->orderByDesc('posting_date')
            ->limit(60)
            ->get()
            ->map(function ($s) {
                return [
                    'posting_date'    => Carbon::parse($s->posting_date)->format('Y-m-d'),
                    'outbound_box'    => (float) $s->outbound_box,
                    'outbound_pallet' => (int) $s->outbound_pallet,
                    'inbound_box'     => (float) $s->inbound_box,
                    'inbound_pallet'  => (int) $s->inbound_pallet,
                    'row_count'       => (int) $s->row_count,
                ];
            });

        $paginated = $query->orderByDesc('posting_date')
            ->orderByDesc('id')
            ->paginate(25);

        $rows = collect($paginated->items())->map(function ($r) {
            return [
                'id'             => $r->id,
                'posting_date'   => $r->posting_date ? $r->posting_date->format('Y-m-d') : '',
                'mid'            => $r->mid,
                'material_desc'  => $r->material_desc ?? '-',
                'qty'            => (float) $r->qty,
                'uom'            => $r->uom ?: 'BOX',
                'movement_type'  => $r->movement_type ?? '-',
                'direction'      => $r->direction ?: 'outbound',
                'qty_per_pallet' => (float) $r->qty_per_pallet,
                'qty_pallet'     => (int) $r->qty_pallet,
            ];
        });

        return response()->json([
            'status'        => true,
            'data'          => $rows,
            'daily_summary' => $dailySummary,
            'pagination'    => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
                'from'         => $paginated->firstItem(),
                'to'           => $paginated->lastItem(),
            ],
        ]);
    }

    public function mb51SmuImportExcel(Request $request)
    {
        $request->validate([
            'file_mb51'              => 'required|file|mimes:xlsx,xls,csv|max:20480',
            'direction_mode'         => 'nullable|in:auto,outbound,inbound',
            'replace_existing_dates' => 'nullable|boolean',
        ]);

        $directionMode   = $request->input('direction_mode', 'auto');
        $replaceExisting = $request->has('replace_existing_dates')
            ? $request->boolean('replace_existing_dates')
            : true;

        try {
            $filePath    = $request->file('file_mb51')->getRealPath();
            $spreadsheet = IOFactory::load($filePath);
            $sheet       = $spreadsheet->getActiveSheet();
            $highestRow  = $sheet->getHighestDataRow();

            [$headerRow, $colMap] = $this->resolveMb51HeaderMap($sheet, $highestRow);
            $startRow             = $headerRow > 0 ? ($headerRow + 1) : 1;
            $masterMap            = $this->buildWfgMasterMap();

            $recordsToInsert = [];
            $affectedDates   = [];
            $replaceBuckets  = [];
            $skippedNonBox   = 0;
            $now             = now();
            $userId          = Auth::id();

            for ($r = $startRow; $r <= $highestRow; $r++) {
                $rawMid      = trim((string) ($sheet->getCell($colMap['mid'] . $r)->getValue() ?? ''));
                $rawDate     = $sheet->getCell($colMap['date'] . $r)->getValue();
                $postingDate = $this->parseExcelDate($rawDate);

                if ($rawMid === '' || !$postingDate) {
                    continue;
                }

                $desc   = trim((string) ($sheet->getCell($colMap['desc'] . $r)->getValue() ?? ''));
                $rawQty = $this->parseNumericValue($sheet->getCell($colMap['qty'] . $r)->getValue());
                $qty    = abs($rawQty);
                $uom    = strtoupper(trim((string) ($sheet->getCell($colMap['uom'] . $r)->getValue() ?? '')));
                if ($uom !== 'BOX') {
                    $skippedNonBox++;
                    continue;
                }
                $mvt    = trim((string) ($sheet->getCell($colMap['mvt'] . $r)->getValue() ?? ''));

                $dir = ($directionMode === 'outbound' || $directionMode === 'inbound')
                    ? $directionMode
                    : $this->detectMb51Direction($mvt);

                $midNorm   = ltrim($rawMid, '0') !== '' ? ltrim($rawMid, '0') : $rawMid;
                $master    = $masterMap[$rawMid] ?? ($masterMap[$midNorm] ?? null);
                $qtyPerPal = $master ? (float) ($master->qty_box ?? 0) : 0.0;
                $qtyPallet = ($qtyPerPal > 0 && $qty > 0) ? (int) ceil($qty / $qtyPerPal) : 0;

                if ($desc === '' && $master) {
                    $desc = (string) ($master->nama_barang ?? '');
                }

                $dateStr                         = $postingDate->format('Y-m-d');
                $affectedDates[$dateStr]         = true;
                $replaceBuckets["{$dateStr}|{$dir}"] = [$dateStr, $dir];

                $recordsToInsert[] = [
                    'posting_date'   => $dateStr,
                    'mid'            => $rawMid,
                    'material_desc'  => $desc ?: null,
                    'qty'            => $qty,
                    'uom'            => $uom,
                    'movement_type'  => $mvt !== '' ? $mvt : null,
                    'direction'      => $dir,
                    'qty_per_pallet' => $qtyPerPal,
                    'qty_pallet'     => $qtyPallet,
                    'created_by'     => $userId,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ];
            }

            if (empty($recordsToInsert)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Tidak ada baris data MB51 yang valid ditemukan (pastikan kolom Material & Posting Date valid).',
                ], 422);
            }

            DB::beginTransaction();

            if ($replaceExisting) {
                foreach ($replaceBuckets as [$dStr, $dir]) {
                    WfgMb51Smu::whereDate('posting_date', $dStr)
                        ->where('direction', $dir)
                        ->delete();
                }
            }

            foreach (array_chunk($recordsToInsert, 500) as $chunk) {
                WfgMb51Smu::insert($chunk);
            }

            $this->syncMb51SmuDatesToDaily(array_keys($affectedDates));

            DB::commit();

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            return response()->json([
                'status'  => true,
                'message' => 'Berhasil mengimpor ' . count($recordsToInsert) . ' baris MB51 SMU (UoM BOX) dan menyinkronkan ' . count($affectedDates) . ' tanggal ke WFG Throughput.'
                    . ($skippedNonBox > 0 ? " ({$skippedNonBox} baris non-BOX dilewati)" : ''),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WeeklyReport mb51SmuImportExcel error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengimpor MB51 SMU: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function mb51SmuSyncToDaily()
    {
        try {
            DB::beginTransaction();

            $masterMap = $this->buildWfgMasterMap();
            $allRows   = WfgMb51Smu::all();
            $dates     = [];

            foreach ($allRows as $r) {
                $midNorm   = ltrim((string) $r->mid, '0') !== '' ? ltrim((string) $r->mid, '0') : (string) $r->mid;
                $master    = $masterMap[(string) $r->mid] ?? ($masterMap[$midNorm] ?? null);
                $qtyPerPal = $master ? (float) ($master->qty_box ?? 0) : (float) $r->qty_per_pallet;
                $isBox     = strtoupper(trim((string) $r->uom)) === 'BOX';
                $qtyPallet = ($isBox && $qtyPerPal > 0 && $r->qty > 0) ? (int) ceil($r->qty / $qtyPerPal) : 0;

                if ((float) $r->qty_per_pallet !== $qtyPerPal || (int) $r->qty_pallet !== $qtyPallet) {
                    $r->update([
                        'qty_per_pallet' => $qtyPerPal,
                        'qty_pallet'     => $qtyPallet,
                    ]);
                }
                if ($r->posting_date) {
                    $dates[$r->posting_date->format('Y-m-d')] = true;
                }
            }

            $this->syncMb51SmuDatesToDaily(array_keys($dates));

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Berhasil menghitung ulang pallet dari Master WFG dan menyinkronkan ' . count($dates) . ' tanggal ke WFG Throughput.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Gagal sync MB51 SMU: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function mb51SmuDestroy($id)
    {
        $row     = WfgMb51Smu::findOrFail($id);
        $dateStr = $row->posting_date ? $row->posting_date->format('Y-m-d') : null;
        $row->delete();

        if ($dateStr) {
            $this->syncMb51SmuDatesToDaily([$dateStr]);
        }

        return response()->json(['status' => true, 'message' => 'Baris MB51 SMU berhasil dihapus & WFG Throughput diperbarui.']);
    }

    public function mb51SmuDestroyByDate(Request $request)
    {
        $request->validate(['posting_date' => 'required|date']);
        $dateStr = Carbon::parse($request->posting_date)->format('Y-m-d');
        WfgMb51Smu::whereDate('posting_date', $dateStr)->delete();
        $this->syncMb51SmuDatesToDaily([$dateStr]);

        return response()->json(['status' => true, 'message' => "Seluruh data MB51 SMU tanggal {$dateStr} berhasil dihapus & disinkronkan."]);
    }

    public function mb51SmuDownloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('MB51_SMU');

        $headers = [
            'A1' => 'Material',
            'B1' => 'Material Description',
            'C1' => 'Qty',
            'D1' => 'Unit of Entry',
            'E1' => 'Posting Date',
            'F1' => 'Movement Type',
        ];
        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $cDate = $sheet->getComment('E1');
        $cDate->setAuthor('System');
        $cDate->getText()->createTextRun("Format: DD/MM/YYYY\nContoh: 01/05/2025");
        $cDate->setWidth('160pt');
        $cDate->setHeight('40pt');

        $cMvt = $sheet->getComment('F1');
        $cMvt->setAuthor('System');
        $cMvt->getText()->createTextRun("601 = Outbound SMU\n101 = Inbound SMU");
        $cMvt->setWidth('150pt');
        $cMvt->setHeight('40pt');

        $sheet->getStyle('A1:F1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '15803D']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $samples = [
            ['20053', 'TEA JUS APEL SCT 8GR', 34, 'BOX', '01/05/2025', '601'],
            ['20152', 'KOPI TOP TORAJA MURNI PACK 24X158GR', 13, 'BOX', '01/05/2025', '601'],
            ['20152', 'KOPI TOP TORAJA MURNI PACK 24X158GR', 91, 'BOX', '01/05/2025', '601'],
            ['20181', 'SEDAAP MIE TASTY BAKMI AYAM BAG 129GR', 14, 'BOX', '01/05/2025', '601'],
        ];

        $rowNum = 2;
        foreach ($samples as $s) {
            $sheet->setCellValueExplicit("A{$rowNum}", $s[0], DataType::TYPE_STRING);
            $sheet->setCellValue("B{$rowNum}", $s[1]);
            $sheet->setCellValue("C{$rowNum}", $s[2]);
            $sheet->setCellValue("D{$rowNum}", $s[3]);
            $sheet->setCellValueExplicit("E{$rowNum}", $s[4], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$rowNum}", $s[5], DataType::TYPE_STRING);
            $rowNum++;
        }

        $sheet->getStyle('A2:A500')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('C2:C500')->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('E2:F500')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'Template_MB51_SMU.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function buildWfgMasterMap(): array
    {
        $map = [];
        foreach (BarangWfgModel::select('id', 'mid_barang', 'nama_barang', 'qty_box', 'uom')->get() as $m) {
            $key = trim((string) $m->mid_barang);
            if ($key === '') {
                continue;
            }
            $map[$key] = $m;
            $trimmed   = ltrim($key, '0');
            if ($trimmed !== '' && !isset($map[$trimmed])) {
                $map[$trimmed] = $m;
            }
        }
        return $map;
    }

    private function resolveMb51HeaderMap($sheet, int $highestRow): array
    {
        $default = ['mid' => 'A', 'desc' => 'B', 'qty' => 'C', 'uom' => 'D', 'date' => 'E', 'mvt' => 'F'];
        $maxScan = min(10, $highestRow);

        for ($r = 1; $r <= $maxScan; $r++) {
            $rowVals = [];
            foreach (range('A', 'L') as $col) {
                $v = strtolower(trim((string) ($sheet->getCell($col . $r)->getValue() ?? '')));
                if ($v !== '') {
                    $rowVals[$col] = $v;
                }
            }
            if (empty($rowVals)) {
                continue;
            }

            $found = [];
            foreach ($rowVals as $col => $text) {
                if (!isset($found['mid']) && ($text === 'material' || $text === 'mid')) {
                    $found['mid'] = $col;
                } elseif (!isset($found['desc']) && str_contains($text, 'description')) {
                    $found['desc'] = $col;
                } elseif (!isset($found['qty']) && ($text === 'qty' || str_contains($text, 'quantity'))) {
                    $found['qty'] = $col;
                } elseif (!isset($found['uom']) && (str_contains($text, 'unit of entry') || $text === 'uom')) {
                    $found['uom'] = $col;
                } elseif (!isset($found['date']) && (str_contains($text, 'posting date') || $text === 'date')) {
                    $found['date'] = $col;
                } elseif (!isset($found['mvt']) && (str_contains($text, 'movement type') || $text === 'mvt')) {
                    $found['mvt'] = $col;
                }
            }

            if (isset($found['mid']) && isset($found['date'])) {
                return [$r, array_merge($default, $found)];
            }
        }

        return [0, $default];
    }

    private function detectMb51Direction(string $movementType): string
    {
        $mvt = trim($movementType);
        if ($mvt === '') {
            return 'outbound';
        }
        $first = substr($mvt, 0, 1);
        if ($first === '1' || $first === '5') {
            return 'inbound';
        }
        return 'outbound';
    }

    private function syncMb51SmuDatesToDaily(array $dates): void
    {
        $dates = array_values(array_unique(array_filter($dates)));
        if (empty($dates)) {
            return;
        }

        $aggregates = WfgMb51Smu::whereIn('posting_date', $dates)
            ->whereRaw("UPPER(TRIM(uom)) = 'BOX'")
            ->selectRaw("
                posting_date,
                SUM(CASE WHEN direction = 'outbound' THEN qty ELSE 0 END) as out_box,
                SUM(CASE WHEN direction = 'outbound' THEN qty_pallet ELSE 0 END) as out_pallet,
                SUM(CASE WHEN direction = 'inbound' THEN qty ELSE 0 END) as in_box,
                SUM(CASE WHEN direction = 'inbound' THEN qty_pallet ELSE 0 END) as in_pallet
            ")
            ->groupBy('posting_date')
            ->get()
            ->keyBy(fn ($r) => Carbon::parse($r->posting_date)->format('Y-m-d'));

        $affectedMonths = [];
        foreach ($dates as $dateStr) {
            $agg       = $aggregates->get($dateStr);
            $outBox    = $agg ? (float) $agg->out_box : 0.0;
            $outPallet = $agg ? (float) $agg->out_pallet : 0.0;
            $inBox     = $agg ? (float) $agg->in_box : 0.0;
            $inPallet  = $agg ? (float) $agg->in_pallet : 0.0;

            $daily = WfgThroughputDaily::whereDate('tanggal', $dateStr)->first();
            if ($daily) {
                $daily->update([
                    'outbound_smu_box'    => $outBox,
                    'outbound_smu_pallet' => $outPallet,
                    'inbound_smu_box'     => $inBox,
                    'inbound_smu_pallet'  => $inPallet,
                ]);
            } elseif ($outBox > 0 || $inBox > 0 || $outPallet > 0 || $inPallet > 0) {
                WfgThroughputDaily::create([
                    'tanggal'                 => $dateStr,
                    'qty_outbound_box'        => 0,
                    'qty_outbound_pallet'     => 0,
                    'qty_inbound_box'         => 0,
                    'qty_inbound_pallet'      => 0,
                    'outbound_smu_box'        => $outBox,
                    'outbound_smu_pallet'     => $outPallet,
                    'inbound_smu_box'         => $inBox,
                    'inbound_smu_pallet'      => $inPallet,
                    'jml_mp_bas'              => 0,
                    'jml_mp_smu'              => 0,
                    'jml_mp'                  => 0,
                    'total_throughput_box'    => 0,
                    'total_throughput_pallet' => 0,
                    'created_by'              => Auth::id(),
                ]);
            }

            $c = Carbon::parse($dateStr);
            $affectedMonths[$c->format('Y-m')] = [$c->year, $c->month];
        }

        foreach ($affectedMonths as [$yr, $mo]) {
            $this->syncMonthlyFromDaily($yr, $mo, false);
        }
    }

    public function dailyDestroy($id)
    {
        $row = WfgThroughputDaily::findOrFail($id);
        $yr  = $row->tanggal->year;
        $mo  = $row->tanggal->month;
        $row->delete();

        $this->syncMonthlyFromDaily($yr, $mo, false);

        return response()->json([
            'status'  => true,
            'message' => 'Data harian berhasil dihapus.',
        ]);
    }

    /* =========================================================================
     * CRUD TAB 2: MONTHLY THROUGHPUT & MANUAL OVERRIDE
     * ========================================================================= */

    public function monthlyList(Request $request)
    {
        $rawYears = $request->input('years');
        if (is_string($rawYears) && $rawYears !== '') {
            $rawYears = explode(',', $rawYears);
        }

        if (is_array($rawYears)) {
            $years = array_values(array_unique(array_filter(
                array_map('intval', $rawYears),
                fn($y) => $y >= 2020 && $y <= 2100
            )));
        } elseif ($request->filled('year')) {
            $years = [(int) $request->input('year')];
        } else {
            $years = [];
        }

        $query = WfgThroughputMonthly::query();

        if (!empty($years)) {
            $query->whereIn('year', $years);
        }

        $allowedSorts = [
            'period_code',
            'qty_outbound_box',
            'qty_outbound_pallet',
            'qty_inbound_box',
            'qty_inbound_pallet',
            'total_throughput_box',
            'total_throughput_pallet',
            'outbound_smu_box',
            'inbound_smu_box',
            'box_per_mp_all',
            'box_per_mp_bas',
        ];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true)
            ? $request->input('sort_by')
            : 'period_code';
        $sortDir = strtolower((string) $request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';

        if ($sortBy === 'period_code') {
            $query->orderBy('year', $sortDir)->orderBy('month', $sortDir);
        } else {
            $query->orderBy($sortBy, $sortDir)
                ->orderByDesc('year')
                ->orderByDesc('month');
        }

        $perPage = (int) $request->input('per_page', 12);
        $perPage = in_array($perPage, [12, 24, 50]) ? $perPage : 12;
        $paginator = $query->paginate($perPage);

        $targets = WeeklyReportTarget::all()->keyBy('year');
        $items = collect($paginator->items())->map(function ($m) use ($targets) {
            if ($m->box_per_mp_all === null || $m->box_per_mp_bas === null) {
                $t = $targets->get((int) $m->year);
                $defBas = (int) ($t->mp_bas ?? 19);
                $defSmu = (int) ($t->mp_smu ?? 8);
                $dailyRows = WfgThroughputDaily::whereYear('tanggal', (int) $m->year)
                    ->whereMonth('tanggal', (int) $m->month)
                    ->get();

                if ($dailyRows->isNotEmpty()) {
                    $allVals = [];
                    $basVals = [];
                    foreach ($dailyRows as $dr) {
                        $basBox = (float) $dr->total_throughput_box;
                        $allBox = $basBox + (float) ($dr->outbound_smu_box ?? 0) + (float) ($dr->inbound_smu_box ?? 0);
                        $mpBas  = (int) ($dr->jml_mp_bas ?? 0) > 0 ? (int) $dr->jml_mp_bas : $defBas;
                        $mpSmu  = (int) ($dr->jml_mp_smu ?? 0) > 0 ? (int) $dr->jml_mp_smu : $defSmu;
                        $mpAll  = (int) ($dr->jml_mp ?? 0) > 0 ? (int) $dr->jml_mp : ($mpBas + $mpSmu);

                        if ($allBox > 0 && $mpAll > 0) {
                            $allVals[] = $allBox / $mpAll;
                        }
                        if ($basBox > 0 && $mpBas > 0) {
                            $basVals[] = $basBox / $mpBas;
                        }
                    }
                    if ($m->box_per_mp_all === null && !empty($allVals)) {
                        $m->box_per_mp_all = round(array_sum($allVals) / count($allVals), 2);
                    }
                    if ($m->box_per_mp_bas === null && !empty($basVals)) {
                        $m->box_per_mp_bas = round(array_sum($basVals) / count($basVals), 2);
                    }
                }
            }
            return $m;
        })->all();

        return response()->json([
            'status'     => true,
            'years'      => $years,
            'data'       => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    public function monthlyStore(Request $request)
    {
        $validated = $request->validate([
            'year'                => 'required|integer|min:2020|max:2100',
            'month'               => 'required|integer|min:1|max:12',
            'qty_outbound_box'    => 'required|numeric|min:0',
            'qty_outbound_pallet' => 'required|numeric|min:0',
            'qty_inbound_box'     => 'required|numeric|min:0',
            'qty_inbound_pallet'  => 'required|numeric|min:0',
            'outbound_smu_box'    => 'nullable|numeric|min:0',
            'inbound_smu_box'     => 'nullable|numeric|min:0',
            'box_per_mp_all'      => 'nullable|numeric|min:0',
            'box_per_mp_bas'      => 'nullable|numeric|min:0',
        ]);

        $yr        = (int) $validated['year'];
        $mo        = (int) $validated['month'];
        $outBox    = (float) $validated['qty_outbound_box'];
        $outPal    = (float) $validated['qty_outbound_pallet'];
        $inBox     = (float) $validated['qty_inbound_box'];
        $inPal     = (float) $validated['qty_inbound_pallet'];
        $outSmuBox = (float) ($validated['outbound_smu_box'] ?? 0);
        $inSmuBox  = (float) ($validated['inbound_smu_box'] ?? 0);

        WfgThroughputMonthly::updateOrCreate(
            ['year' => $yr, 'month' => $mo],
            [
                'period_code'             => sprintf('%04d%02d', $yr, $mo),
                'qty_outbound_box'        => $outBox,
                'qty_outbound_pallet'     => $outPal,
                'qty_inbound_box'         => $inBox,
                'qty_inbound_pallet'      => $inPal,
                'outbound_smu_box'        => $outSmuBox,
                'inbound_smu_box'         => $inSmuBox,
                'total_throughput_box'    => $outBox + $inBox,
                'total_throughput_pallet' => $outPal + $inPal,
                'box_per_mp_all'          => $request->filled('box_per_mp_all') ? (float) $validated['box_per_mp_all'] : null,
                'box_per_mp_bas'          => $request->filled('box_per_mp_bas') ? (float) $validated['box_per_mp_bas'] : null,
                'is_manual_override'      => true,
                'updated_by'              => Auth::id(),
            ]
        );

        return response()->json([
            'status'  => true,
            'message' => 'Data Monthly ' . sprintf('%04d-%02d', $yr, $mo) . ' berhasil disimpan (Mode Manual Override aktif).',
        ]);
    }

    public function monthlyUpdate(Request $request, $id)
    {
        $row = WfgThroughputMonthly::findOrFail($id);

        $validated = $request->validate([
            'year'                => 'required|integer|min:2020|max:2100',
            'month'               => 'required|integer|min:1|max:12',
            'qty_outbound_box'    => 'required|numeric|min:0',
            'qty_outbound_pallet' => 'required|numeric|min:0',
            'qty_inbound_box'     => 'required|numeric|min:0',
            'qty_inbound_pallet'  => 'required|numeric|min:0',
            'outbound_smu_box'    => 'nullable|numeric|min:0',
            'inbound_smu_box'     => 'nullable|numeric|min:0',
            'box_per_mp_all'      => 'nullable|numeric|min:0',
            'box_per_mp_bas'      => 'nullable|numeric|min:0',
        ]);

        $yr     = (int) $validated['year'];
        $mo     = (int) $validated['month'];
        $exists = WfgThroughputMonthly::where('year', $yr)
            ->where('month', $mo)
            ->where('id', '!=', $row->id)
            ->exists();
        if ($exists) {
            return response()->json([
                'status'  => false,
                'message' => 'Data Monthly periode ' . sprintf('%04d-%02d', $yr, $mo) . ' sudah ada.',
            ], 422);
        }

        $outBox    = (float) $validated['qty_outbound_box'];
        $outPal    = (float) $validated['qty_outbound_pallet'];
        $inBox     = (float) $validated['qty_inbound_box'];
        $inPal     = (float) $validated['qty_inbound_pallet'];
        $outSmuBox = (float) ($validated['outbound_smu_box'] ?? 0);
        $inSmuBox  = (float) ($validated['inbound_smu_box'] ?? 0);

        $row->update([
            'year'                    => $yr,
            'month'                   => $mo,
            'period_code'             => sprintf('%04d%02d', $yr, $mo),
            'qty_outbound_box'        => $outBox,
            'qty_outbound_pallet'     => $outPal,
            'qty_inbound_box'         => $inBox,
            'qty_inbound_pallet'      => $inPal,
            'outbound_smu_box'        => $outSmuBox,
            'inbound_smu_box'         => $inSmuBox,
            'total_throughput_box'    => $outBox + $inBox,
            'total_throughput_pallet' => $outPal + $inPal,
            'box_per_mp_all'          => $request->filled('box_per_mp_all') ? (float) $validated['box_per_mp_all'] : null,
            'box_per_mp_bas'          => $request->filled('box_per_mp_bas') ? (float) $validated['box_per_mp_bas'] : null,
            'is_manual_override'      => true,
            'updated_by'              => Auth::id(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Data Monthly ' . sprintf('%04d-%02d', $yr, $mo) . ' berhasil diperbarui (Mode Manual Override aktif).',
        ]);
    }

    public function monthlySync(Request $request)
    {
        $validated = $request->validate([
            'year'    => 'nullable|integer|min:2020|max:2100',
            'years'   => 'nullable|array',
            'years.*' => 'integer|min:2020|max:2100',
            'month'   => 'nullable|integer|min:1|max:12',
        ]);

        if (!empty($validated['year']) && !empty($validated['month'])) {
            $yr = (int) $validated['year'];
            $this->syncMonthlyFromDaily($yr, (int) $validated['month'], true);
            $msg = 'Data Monthly ' . sprintf('%04d-%02d', $yr, (int) $validated['month']) . ' berhasil disinkronkan ulang dari Daily.';
        } else {
            $targetYears = !empty($validated['years'])
                ? array_values(array_unique(array_map('intval', $validated['years'])))
                : (!empty($validated['year']) ? [(int) $validated['year']] : []);

            if (empty($targetYears)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Pilih minimal satu tahun untuk disinkronkan.',
                ], 422);
            }

            foreach ($targetYears as $yr) {
                $months = WfgThroughputDaily::whereYear('tanggal', $yr)
                    ->selectRaw('DISTINCT MONTH(tanggal) as mo')
                    ->pluck('mo');
                foreach ($months as $mo) {
                    $this->syncMonthlyFromDaily($yr, (int) $mo, true);
                }
            }
            $yearList = implode(', ', $targetYears);
            $msg = "Seluruh bulan tahun {$yearList} yang ada di Daily berhasil disinkronkan ulang ke Monthly.";
        }

        return response()->json([
            'status'  => true,
            'message' => $msg,
        ]);
    }

    public function monthlyImportExcel(Request $request)
    {
        $request->validate([
            'file_monthly' => 'required|file|mimes:xlsx,xls,csv|max:20480',
        ]);

        try {
            $filePath    = $request->file('file_monthly')->getRealPath();
            $spreadsheet = IOFactory::load($filePath);
            $sheet       = $spreadsheet->getActiveSheet();
            $highestRow  = $sheet->getHighestDataRow();

            $importedCount = 0;

            DB::beginTransaction();

            for ($r = 1; $r <= $highestRow; $r++) {
                $colA = trim((string) $sheet->getCell("A{$r}")->getValue());
                $colB = trim((string) $sheet->getCell("B{$r}")->getValue());

                $parsed = $this->parsePeriodCode($colA);
                if ($parsed !== null) {
                    $outBox    = $this->parseNumericValue($sheet->getCell("B{$r}")->getValue());
                    $outPal    = $this->parseNumericValue($sheet->getCell("C{$r}")->getValue());
                    $inBox     = $this->parseNumericValue($sheet->getCell("D{$r}")->getValue());
                    $inPal     = $this->parseNumericValue($sheet->getCell("E{$r}")->getValue());
                    $outSmuBox = $this->parseNumericValue($sheet->getCell("H{$r}")->getValue());
                    $inSmuBox  = $this->parseNumericValue($sheet->getCell("I{$r}")->getValue());
                    $rawBoxMpAll = $sheet->getCell("J{$r}")->getValue();
                    $rawBoxMpBas = $sheet->getCell("K{$r}")->getValue();
                    $boxMpAll = ($rawBoxMpAll !== null && $rawBoxMpAll !== '') ? $this->parseNumericValue($rawBoxMpAll) : null;
                    $boxMpBas = ($rawBoxMpBas !== null && $rawBoxMpBas !== '') ? $this->parseNumericValue($rawBoxMpBas) : null;
                } else {
                    $parsed = $this->parsePeriodCode($colB);
                    if ($parsed === null) {
                        continue;
                    }
                    $outBox    = $this->parseNumericValue($sheet->getCell("C{$r}")->getValue());
                    $outPal    = $this->parseNumericValue($sheet->getCell("D{$r}")->getValue());
                    $inBox     = $this->parseNumericValue($sheet->getCell("E{$r}")->getValue());
                    $inPal     = $this->parseNumericValue($sheet->getCell("F{$r}")->getValue());
                    $outSmuBox = 0.0;
                    $inSmuBox  = 0.0;
                    $boxMpAll  = null;
                    $boxMpBas  = null;
                }

                [$yr, $mo] = $parsed;

                WfgThroughputMonthly::updateOrCreate(
                    ['year' => $yr, 'month' => $mo],
                    [
                        'period_code'             => sprintf('%04d%02d', $yr, $mo),
                        'qty_outbound_box'        => $outBox,
                        'qty_outbound_pallet'     => $outPal,
                        'qty_inbound_box'         => $inBox,
                        'qty_inbound_pallet'      => $inPal,
                        'outbound_smu_box'        => $outSmuBox,
                        'inbound_smu_box'         => $inSmuBox,
                        'total_throughput_box'    => $outBox + $inBox,
                        'total_throughput_pallet' => $outPal + $inPal,
                        'box_per_mp_all'          => $boxMpAll,
                        'box_per_mp_bas'          => $boxMpBas,
                        'is_manual_override'      => true,
                        'updated_by'              => Auth::id(),
                    ]
                );

                $importedCount++;
            }

            DB::commit();

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            if ($importedCount === 0) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Tidak ada baris periode valid (format YYYYMM, contoh: 202612) yang ditemukan pada file.',
                ], 422);
            }

            return response()->json([
                'status'  => true,
                'message' => "Berhasil mengimpor {$importedCount} bulan Data Monthly (Mode Manual Override aktif).",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WeeklyReport monthlyImportExcel error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengimpor file Excel Monthly: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function monthlyDownloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Monthly Throughput');

        $headers = [
            'A1' => 'Period (YYYYMM)',
            'B1' => 'Qty Outbound Box',
            'C1' => 'Qty Outbound Pallet',
            'D1' => 'Qty Inbound Box',
            'E1' => 'Qty Inbound Pallet',
            'F1' => 'Total Throughput (Box)',
            'G1' => 'Total Throughput (Pallet)',
            'H1' => 'Outbound SMU Box',
            'I1' => 'Inbound SMU Box',
            'J1' => 'Box/MP All (Opt)',
            'K1' => 'Box/MP BAS (Opt)',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle('A1:K1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '990000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $samples = [
            ['202612', 228773, 2238, 210509, 4097, 0, 0, '', ''],
            ['202611', 996257, 9277, 869850, 16950, 0, 0, 2766, 3844],
            ['202610', 913017, 9037, 922800, 18005, 0, 0, 2475, 3579],
        ];

        $rowNum = 2;
        foreach ($samples as $s) {
            $sheet->setCellValueExplicit("A{$rowNum}", $s[0], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("B{$rowNum}", $s[1]);
            $sheet->setCellValue("C{$rowNum}", $s[2]);
            $sheet->setCellValue("D{$rowNum}", $s[3]);
            $sheet->setCellValue("E{$rowNum}", $s[4]);
            $sheet->setCellValue("F{$rowNum}", "=B{$rowNum}+D{$rowNum}");
            $sheet->setCellValue("G{$rowNum}", "=C{$rowNum}+E{$rowNum}");
            $sheet->setCellValue("H{$rowNum}", $s[5]);
            $sheet->setCellValue("I{$rowNum}", $s[6]);
            if ($s[7] !== '') {
                $sheet->setCellValue("J{$rowNum}", $s[7]);
            }
            if ($s[8] !== '') {
                $sheet->setCellValue("K{$rowNum}", $s[8]);
            }
            $rowNum++;
        }

        $sheet->getStyle('B2:K4')->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'Template_Monthly_Throughput_WFG.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function parsePeriodCode(string $raw): ?array
    {
        $clean = preg_replace('/\.0+$/', '', trim($raw));
        if (preg_match('/^(20\d{2})(0[1-9]|1[0-2])$/', $clean, $m)) {
            return [(int) $m[1], (int) $m[2]];
        }
        if (preg_match('/^(20\d{2})[\-\/](0?[1-9]|1[0-2])$/', $clean, $m)) {
            return [(int) $m[1], (int) $m[2]];
        }
        return null;
    }

    public function monthlyDestroy($id)
    {
        WfgThroughputMonthly::findOrFail($id)->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Data bulanan berhasil dihapus.',
        ]);
    }

    /* =========================================================================
     * CRUD TAB 3: TARGET TAHUNAN & COVER
     * ========================================================================= */

    public function targetList()
    {
        $rows = WeeklyReportTarget::orderByDesc('year')->get();

        return response()->json([
            'status' => true,
            'data'   => $rows,
        ]);
    }

    public function targetStore(Request $request)
    {
        $validated = $request->validate([
            'year'                  => 'required|integer|min:2020|max:2100',
            'target_outbound_box'   => 'required|numeric|min:0',
            'actual_ytd_prev_box'   => 'nullable|numeric|min:0',
            'target_box_per_mp_bas' => 'nullable|numeric|min:0',
            'mp_bas'                => 'nullable|integer|min:1',
            'mp_smu'                => 'nullable|integer|min:0',
            'mp_bas_detail'         => 'nullable|string|max:255',
            'target_note'           => 'nullable|string|max:255',
            'cover_title'           => 'required|string|max:150',
            'cover_subtitle'        => 'required|string|max:255',
            'cover_presenter'       => 'required|string|max:150',
        ]);

        WeeklyReportTarget::updateOrCreate(
            ['year' => (int) $validated['year']],
            [
                'target_outbound_box'   => (float) $validated['target_outbound_box'],
                'actual_ytd_prev_box'   => $request->filled('actual_ytd_prev_box') ? (float) $validated['actual_ytd_prev_box'] : null,
                'target_box_per_mp_bas' => (float) ($validated['target_box_per_mp_bas'] ?? 3600),
                'mp_bas'                => (int) ($validated['mp_bas'] ?? 19),
                'mp_smu'                => (int) ($validated['mp_smu'] ?? 8),
                'mp_bas_detail'         => $validated['mp_bas_detail'] ?? 'Checker = 6 | Admin = 2 | OP FL = 4 | Op PM = 6 | SC = 1',
                'target_note'           => $validated['target_note'] ?? null,
                'cover_title'           => $validated['cover_title'],
                'cover_subtitle'        => $validated['cover_subtitle'],
                'cover_presenter'       => $validated['cover_presenter'],
                'updated_by'            => Auth::id(),
            ]
        );

        return response()->json([
            'status'  => true,
            'message' => 'Target & Info Cover tahun ' . $validated['year'] . ' berhasil disimpan.',
        ]);
    }

    public function targetUpdate(Request $request, $id)
    {
        $row = WeeklyReportTarget::findOrFail($id);

        $validated = $request->validate([
            'year'                  => 'required|integer|min:2020|max:2100',
            'target_outbound_box'   => 'required|numeric|min:0',
            'actual_ytd_prev_box'   => 'nullable|numeric|min:0',
            'target_box_per_mp_bas' => 'nullable|numeric|min:0',
            'mp_bas'                => 'nullable|integer|min:1',
            'mp_smu'                => 'nullable|integer|min:0',
            'mp_bas_detail'         => 'nullable|string|max:255',
            'target_note'           => 'nullable|string|max:255',
            'cover_title'           => 'required|string|max:150',
            'cover_subtitle'        => 'required|string|max:255',
            'cover_presenter'       => 'required|string|max:150',
        ]);

        $yr = (int) $validated['year'];
        $exists = WeeklyReportTarget::where('year', $yr)
            ->where('id', '!=', $row->id)
            ->exists();
        if ($exists) {
            return response()->json([
                'status'  => false,
                'message' => "Target untuk tahun {$yr} sudah ada.",
            ], 422);
        }

        $row->update([
            'year'                  => $yr,
            'target_outbound_box'   => (float) $validated['target_outbound_box'],
            'actual_ytd_prev_box'   => $request->filled('actual_ytd_prev_box') ? (float) $validated['actual_ytd_prev_box'] : null,
            'target_box_per_mp_bas' => (float) ($validated['target_box_per_mp_bas'] ?? $row->target_box_per_mp_bas ?? 3600),
            'mp_bas'                => (int) ($validated['mp_bas'] ?? $row->mp_bas ?? 19),
            'mp_smu'                => (int) ($validated['mp_smu'] ?? $row->mp_smu ?? 8),
            'mp_bas_detail'         => $validated['mp_bas_detail'] ?? $row->mp_bas_detail ?? 'Checker = 6 | Admin = 2 | OP FL = 4 | Op PM = 6 | SC = 1',
            'target_note'           => $validated['target_note'] ?? null,
            'cover_title'           => $validated['cover_title'],
            'cover_subtitle'        => $validated['cover_subtitle'],
            'cover_presenter'       => $validated['cover_presenter'],
            'updated_by'            => Auth::id(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => "Target & Info Cover tahun {$yr} berhasil diperbarui.",
        ]);
    }

    /* =========================================================================
     * SLIDE 4 MANAGEMENT: PLAN VS ACTUAL, OUTBOUND PALLET/MOBIL & JAM LEMBUR
     * ========================================================================= */

    public function planActualManage()
    {
        $years = $this->getAvailableYears();
        $defaultYear = $years[0] ?? (int) now()->year;
        if (!in_array($defaultYear - 1, $years, true)) {
            $years[] = $defaultYear - 1;
            rsort($years);
        }

        return view('weekly_report.plan_actual', compact('years', 'defaultYear'));
    }

    public function planActualAutoTrucks(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
        ]);

        $dt = Carbon::parse($validated['date']);
        $counts = $this->getAutoWfgTruckCountsByDate($dt, $dt);
        $key = $dt->format('Y-m-d');

        return response()->json([
            'status'      => true,
            'date'        => $key,
            'auto_trucks' => (int) ($counts[$key] ?? 0),
        ]);
    }

    public function planActualList(Request $request)
    {
        $query = WfgPlanActualDaily::query();
        $this->applyDailyDateFilters($query, $request);

        $allowedSorts = [
            'tanggal',
            'scm_plan_box',
            'outbound_bas_box',
            'outbound_bas_pallet',
            'outbound_smu_box',
            'outbound_smu_pallet',
            'outbound_total_box',
            'outbound_total_pallet',
            'qty_mobil',
        ];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true) ? $request->input('sort_by') : 'tanggal';
        $sortDir = strtolower((string) $request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortBy, $sortDir);
        if ($sortBy !== 'tanggal') {
            $query->orderByDesc('tanggal');
        }

        $perPage = (int) $request->input('per_page', 31);
        $perPage = in_array($perPage, [15, 31, 50, 100]) ? $perPage : 31;
        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items());
        $autoCounts = [];
        if ($items->isNotEmpty()) {
            $minDate = $items->min(fn($r) => $r->tanggal->format('Y-m-d'));
            $maxDate = $items->max(fn($r) => $r->tanggal->format('Y-m-d'));
            $autoCounts = $this->getAutoWfgTruckCountsByDate(Carbon::parse($minDate), Carbon::parse($maxDate));
        }

        $mapped = $items->map(function ($r) use ($autoCounts) {
            $dKey = $r->tanggal->format('Y-m-d');
            $arr = $r->toArray();
            $arr['auto_qty_mobil'] = (int) ($autoCounts[$dKey] ?? 0);
            return $arr;
        })->values();

        return response()->json([
            'status'     => true,
            'data'       => $mapped,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    public function planActualStore(Request $request)
    {
        $validated = $request->validate([
            'tanggal'             => 'required|date',
            'scm_plan_box'        => 'required|numeric|min:0',
            'outbound_bas_box'    => 'required|numeric|min:0',
            'outbound_bas_pallet' => 'required|numeric|min:0',
            'outbound_smu_box'    => 'required|numeric|min:0',
            'outbound_smu_pallet' => 'required|numeric|min:0',
            'qty_mobil'           => 'nullable|integer|min:0',
        ]);

        $tanggal = Carbon::parse($validated['tanggal']);
        $basBox  = (float) $validated['outbound_bas_box'];
        $basPal  = (float) $validated['outbound_bas_pallet'];
        $smuBox  = (float) $validated['outbound_smu_box'];
        $smuPal  = (float) $validated['outbound_smu_pallet'];

        WfgPlanActualDaily::updateOrCreate(
            ['tanggal' => $tanggal->format('Y-m-d')],
            [
                'scm_plan_box'          => (float) $validated['scm_plan_box'],
                'outbound_bas_box'      => $basBox,
                'outbound_bas_pallet'   => $basPal,
                'outbound_smu_box'      => $smuBox,
                'outbound_smu_pallet'   => $smuPal,
                'outbound_total_box'    => $basBox + $smuBox,
                'outbound_total_pallet' => $basPal + $smuPal,
                'qty_mobil'             => $request->filled('qty_mobil') ? (int) $validated['qty_mobil'] : null,
                'created_by'            => Auth::id(),
            ]
        );

        return response()->json([
            'status'  => true,
            'message' => 'Data Plan Vs Actual tanggal ' . $tanggal->format('d-m-Y') . ' berhasil disimpan.',
        ]);
    }

    public function planActualUpdate(Request $request, $id)
    {
        $row = WfgPlanActualDaily::findOrFail($id);

        $validated = $request->validate([
            'tanggal'             => 'required|date',
            'scm_plan_box'        => 'required|numeric|min:0',
            'outbound_bas_box'    => 'required|numeric|min:0',
            'outbound_bas_pallet' => 'required|numeric|min:0',
            'outbound_smu_box'    => 'required|numeric|min:0',
            'outbound_smu_pallet' => 'required|numeric|min:0',
            'qty_mobil'           => 'nullable|integer|min:0',
        ]);

        $tanggal = Carbon::parse($validated['tanggal']);
        $exists = WfgPlanActualDaily::whereDate('tanggal', $tanggal->format('Y-m-d'))
            ->where('id', '!=', $row->id)
            ->exists();
        if ($exists) {
            return response()->json([
                'status'  => false,
                'message' => 'Data Plan Vs Actual untuk tanggal ' . $tanggal->format('d-m-Y') . ' sudah ada.',
            ], 422);
        }

        $basBox = (float) $validated['outbound_bas_box'];
        $basPal = (float) $validated['outbound_bas_pallet'];
        $smuBox = (float) $validated['outbound_smu_box'];
        $smuPal = (float) $validated['outbound_smu_pallet'];

        $row->update([
            'tanggal'               => $tanggal->format('Y-m-d'),
            'scm_plan_box'          => (float) $validated['scm_plan_box'],
            'outbound_bas_box'      => $basBox,
            'outbound_bas_pallet'   => $basPal,
            'outbound_smu_box'      => $smuBox,
            'outbound_smu_pallet'   => $smuPal,
            'outbound_total_box'    => $basBox + $smuBox,
            'outbound_total_pallet' => $basPal + $smuPal,
            'qty_mobil'             => $request->filled('qty_mobil') ? (int) $validated['qty_mobil'] : null,
            'created_by'            => Auth::id(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Data Plan Vs Actual tanggal ' . $tanggal->format('d-m-Y') . ' berhasil diperbarui.',
        ]);
    }

    public function planActualDestroy($id)
    {
        WfgPlanActualDaily::findOrFail($id)->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Data Plan Vs Actual berhasil dihapus.',
        ]);
    }

    public function overtimeList(Request $request)
    {
        $query = WfgOvertimeDaily::query();
        $this->applyDailyDateFilters($query, $request);

        $allowedSorts = ['tanggal', 'total_man_power', 'total_jam'];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true) ? $request->input('sort_by') : 'tanggal';
        $sortDir = strtolower((string) $request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortBy, $sortDir);
        if ($sortBy !== 'tanggal') {
            $query->orderByDesc('tanggal');
        }

        $perPage = (int) $request->input('per_page', 31);
        $perPage = in_array($perPage, [15, 31, 50, 100]) ? $perPage : 31;
        $paginator = $query->paginate($perPage);

        $targets = WeeklyReportTarget::all()->keyBy('year');
        $items = collect($paginator->items())->map(function ($r) use ($targets) {
            $yr = $r->tanggal ? (int) $r->tanggal->year : (int) date('Y');
            $t  = $targets->get($yr);
            $defBas = (int) ($t->mp_bas ?? 19);
            $defSmu = (int) ($t->mp_smu ?? 8);

            $effBas = (int) $r->jml_mp_bas > 0 ? (int) $r->jml_mp_bas : $defBas;
            $effSmu = (int) $r->jml_mp_smu > 0 ? (int) $r->jml_mp_smu : $defSmu;
            $effAll = (int) $r->jml_mp > 0 ? (int) $r->jml_mp : ($effBas + $effSmu);

            $r->effective_mp_bas = $effBas;
            $r->effective_mp_smu = $effSmu;
            $r->effective_mp_all = $effAll;

            return $r;
        })->all();

        return response()->json([
            'status'     => true,
            'data'       => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    public function overtimeMonthlySummary(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $series = $this->buildOvertimeMonthlySeries($year);

        return response()->json([
            'status'     => true,
            'year'       => $year,
            'kuota_awal' => $series['kuota_awal'],
            'jam_kerja'  => $series['jam_kerja'],
            'mtd_pct'    => $series['mtd_pct'],
            'data'       => $series['data'],
        ]);
    }

    public function overtimeQuotaSave(Request $request)
    {
        $validated = $request->validate([
            'year'                => 'required|integer|min:2020|max:2100',
            'overtime_kuota_awal' => 'required|numeric|min:0',
            'overtime_jam_kerja'  => 'required|numeric|min:1',
        ]);

        $yr = (int) $validated['year'];
        $existing = WeeklyReportTarget::where('year', $yr)->first();

        if ($existing) {
            $existing->update([
                'overtime_kuota_awal' => (float) $validated['overtime_kuota_awal'],
                'overtime_jam_kerja'  => (float) $validated['overtime_jam_kerja'],
                'updated_by'          => Auth::id(),
            ]);
        } else {
            WeeklyReportTarget::create([
                'year'                  => $yr,
                'target_outbound_box'   => 10800000,
                'target_box_per_mp_bas' => 3600,
                'mp_bas'                => 19,
                'mp_smu'                => 8,
                'mp_bas_detail'         => 'Checker = 6 | Admin = 2 | OP FL = 4 | Op PM = 6 | SC = 1',
                'overtime_kuota_awal'   => (float) $validated['overtime_kuota_awal'],
                'overtime_jam_kerja'    => (float) $validated['overtime_jam_kerja'],
                'cover_title'           => 'WAREHOUSE DEPT',
                'cover_subtitle'        => 'WFG, WRM, WPM, WCP, WSP & BATU BARA',
                'cover_presenter'       => 'Warehouse Dept.',
                'updated_by'            => Auth::id(),
            ]);
        }

        return response()->json([
            'status'  => true,
            'message' => "Kuota Awal & Jam Kerja Overtime tahun {$yr} berhasil disimpan.",
        ]);
    }

    public function overtimeMonthlyStore(Request $request)
    {
        $validated = $request->validate([
            'year'         => 'required|integer|min:2020|max:2100',
            'month'        => 'required|integer|min:1|max:12',
            'total_jam'    => 'nullable|numeric|min:0',
            'total_index'  => 'nullable|numeric|min:0',
            'pct_overtime' => 'nullable|numeric|min:0',
        ]);

        if (!$request->filled('total_jam') && !$request->filled('pct_overtime')) {
            return response()->json([
                'status'  => false,
                'message' => 'Isi minimal Total Jam atau % Overtime.',
            ], 422);
        }

        $yr       = (int) $validated['year'];
        $mo       = (int) $validated['month'];
        $target   = WeeklyReportTarget::where('year', $yr)->first();
        $kuota    = (float) ($target->overtime_kuota_awal ?? 2243);
        $jamKerja = (float) ($target->overtime_jam_kerja ?? 4480);

        if ($request->filled('pct_overtime') && !$request->filled('total_jam')) {
            $pctOt    = round((float) $validated['pct_overtime'], 2);
            $totalJam = round(($pctOt / 100) * $jamKerja, 2);
        } elseif ($request->filled('total_jam') && !$request->filled('pct_overtime')) {
            $totalJam = round((float) $validated['total_jam'], 2);
            $pctOt    = $jamKerja > 0 ? round(($totalJam / $jamKerja) * 100, 2) : 0.0;
        } else {
            $totalJam = round((float) $validated['total_jam'], 2);
            $pctOt    = round((float) $validated['pct_overtime'], 2);
        }

        $totalIdx  = $request->filled('total_index')
            ? round((float) $validated['total_index'], 2)
            : round($totalJam * 2, 2);
        $sisaKuota = round($kuota - $totalIdx, 2);

        WfgOvertimeMonthly::updateOrCreate(
            ['year' => $yr, 'month' => $mo],
            [
                'total_jam'          => $totalJam,
                'total_index'        => $totalIdx,
                'sisa_kuota'         => $sisaKuota,
                'pct_overtime'       => $pctOt,
                'is_manual_override' => true,
                'updated_by'         => Auth::id(),
            ]
        );

        return response()->json([
            'status'  => true,
            'message' => 'Rekap Overtime ' . (self::MONTH_FULL_ID[$mo] ?? $mo) . " {$yr} berhasil disimpan (Override).",
        ]);
    }

    public function overtimeMonthlySync(Request $request)
    {
        $validated = $request->validate([
            'year'  => 'required|integer|min:2020|max:2100',
            'month' => 'required|integer|min:1|max:12',
        ]);

        WfgOvertimeMonthly::where('year', (int) $validated['year'])
            ->where('month', (int) $validated['month'])
            ->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Override bulanan dihapus; nilai kembali dihitung otomatis dari data Daily.',
        ]);
    }

    public function overtimeStore(Request $request)
    {
        $validated = $request->validate([
            'tanggal'         => 'required|date',
            'total_man_power' => 'required|integer|min:0',
            'total_jam'       => 'required|numeric|min:0',
            'total_index'     => 'nullable|numeric|min:0',
        ]);

        $tanggal  = Carbon::parse($validated['tanggal']);
        $totalJam = (float) $validated['total_jam'];
        $totalIdx = $request->filled('total_index')
            ? (float) $validated['total_index']
            : round($totalJam * 2, 2);

        WfgOvertimeDaily::updateOrCreate(
            ['tanggal' => $tanggal->format('Y-m-d')],
            [
                'total_man_power' => (int) $validated['total_man_power'],
                'total_jam'       => $totalJam,
                'total_index'     => $totalIdx,
                'created_by'      => Auth::id(),
            ]
        );

        return response()->json([
            'status'  => true,
            'message' => 'Data Jam Lembur tanggal ' . $tanggal->format('d-m-Y') . ' berhasil disimpan.',
        ]);
    }

    public function overtimeUpdate(Request $request, $id)
    {
        $row = WfgOvertimeDaily::findOrFail($id);

        $validated = $request->validate([
            'tanggal'         => 'required|date',
            'total_man_power' => 'required|integer|min:0',
            'total_jam'       => 'required|numeric|min:0',
            'total_index'     => 'nullable|numeric|min:0',
        ]);

        $tanggal = Carbon::parse($validated['tanggal']);
        $exists = WfgOvertimeDaily::whereDate('tanggal', $tanggal->format('Y-m-d'))
            ->where('id', '!=', $row->id)
            ->exists();
        if ($exists) {
            return response()->json([
                'status'  => false,
                'message' => 'Data Jam Lembur untuk tanggal ' . $tanggal->format('d-m-Y') . ' sudah ada.',
            ], 422);
        }

        $totalJam = (float) $validated['total_jam'];
        $totalIdx = $request->filled('total_index')
            ? (float) $validated['total_index']
            : round($totalJam * 2, 2);

        $row->update([
            'tanggal'         => $tanggal->format('Y-m-d'),
            'total_man_power' => (int) $validated['total_man_power'],
            'total_jam'       => $totalJam,
            'total_index'     => $totalIdx,
            'created_by'      => Auth::id(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Data Jam Lembur tanggal ' . $tanggal->format('d-m-Y') . ' berhasil diperbarui.',
        ]);
    }

    public function overtimeDestroy($id)
    {
        WfgOvertimeDaily::findOrFail($id)->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Data Jam Lembur berhasil dihapus.',
        ]);
    }

    public function planActualImportExcel(Request $request)
    {
        $request->validate([
            'file_plan_actual' => 'required|file|mimes:xlsx,xls,csv|max:20480',
        ]);

        try {
            $spreadsheet = IOFactory::load($request->file('file_plan_actual')->getRealPath());
            $sheet       = $spreadsheet->getActiveSheet();
            $highestRow  = $sheet->getHighestDataRow();
            $imported    = 0;

            DB::beginTransaction();
            for ($r = 1; $r <= $highestRow; $r++) {
                $tanggal = $this->parseExcelDate($sheet->getCell("A{$r}")->getValue());
                if (!$tanggal) {
                    continue;
                }

                $scmPlan = $this->parseNumericValue($sheet->getCell("B{$r}")->getValue());
                $basBox  = $this->parseNumericValue($sheet->getCell("C{$r}")->getValue());
                $basPal  = $this->parseNumericValue($sheet->getCell("D{$r}")->getValue());
                $smuBox  = $this->parseNumericValue($sheet->getCell("E{$r}")->getValue());
                $smuPal  = $this->parseNumericValue($sheet->getCell("F{$r}")->getValue());
                $rawMobil = trim((string) $sheet->getCell("G{$r}")->getValue());
                $qtyMobil = ($rawMobil !== '' && is_numeric($rawMobil)) ? max(0, (int) $rawMobil) : null;

                WfgPlanActualDaily::updateOrCreate(
                    ['tanggal' => $tanggal->format('Y-m-d')],
                    [
                        'scm_plan_box'          => $scmPlan,
                        'outbound_bas_box'      => $basBox,
                        'outbound_bas_pallet'   => $basPal,
                        'outbound_smu_box'      => $smuBox,
                        'outbound_smu_pallet'   => $smuPal,
                        'outbound_total_box'    => $basBox + $smuBox,
                        'outbound_total_pallet' => $basPal + $smuPal,
                        'qty_mobil'             => $qtyMobil,
                        'created_by'            => Auth::id(),
                    ]
                );
                $imported++;
            }
            DB::commit();

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            if ($imported === 0) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Tidak ada baris tanggal valid yang ditemukan pada file.',
                ], 422);
            }

            return response()->json([
                'status'  => true,
                'message' => "Berhasil mengimpor {$imported} hari data Plan Vs Actual.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WeeklyReport planActualImportExcel error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengimpor file Excel: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function planActualDownloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Plan Vs Actual');

        $headers = [
            'A1' => 'Date (dd-mm-yyyy)',
            'B1' => 'SCM Plan (Box)',
            'C1' => 'Outbound BAS Box',
            'D1' => 'Outbound BAS Pallet',
            'E1' => 'Outbound SMU Box',
            'F1' => 'Outbound SMU Pallet',
            'G1' => 'Qty Mobil (Opsional)',
            'H1' => 'Outbound Total Box',
            'I1' => 'Outbound Total Pallet',
        ];
        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }
        $sheet->getStyle('A1:I1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '990000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $samples = [
            [now()->subDays(2), 52708, 41394, 407, 8544, 133, ''],
            [now()->subDay(), 45904, 45700, 480, 9602, 170, 20],
            [now(), 60190, 26088, 268, 10035, 147, ''],
        ];
        $rowNum = 2;
        foreach ($samples as $s) {
            $sheet->setCellValueExplicit("A{$rowNum}", $s[0]->format('d-m-Y'), DataType::TYPE_STRING);
            $sheet->setCellValue("B{$rowNum}", $s[1]);
            $sheet->setCellValue("C{$rowNum}", $s[2]);
            $sheet->setCellValue("D{$rowNum}", $s[3]);
            $sheet->setCellValue("E{$rowNum}", $s[4]);
            $sheet->setCellValue("F{$rowNum}", $s[5]);
            $sheet->setCellValue("G{$rowNum}", $s[6]);
            $sheet->setCellValue("H{$rowNum}", "=C{$rowNum}+E{$rowNum}");
            $sheet->setCellValue("I{$rowNum}", "=D{$rowNum}+F{$rowNum}");
            $rowNum++;
        }

        $sheet->getStyle('A2:A500')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('B2:I500')->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'Template_Plan_Vs_Actual_WFG.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function overtimeImportExcel(Request $request)
    {
        $request->validate([
            'file_overtime' => 'required|file|mimes:xlsx,xls,csv|max:20480',
        ]);

        try {
            $spreadsheet = IOFactory::load($request->file('file_overtime')->getRealPath());
            $sheet       = $spreadsheet->getActiveSheet();
            $highestRow  = $sheet->getHighestDataRow();
            $imported    = 0;

            DB::beginTransaction();
            for ($r = 1; $r <= $highestRow; $r++) {
                $tanggal = $this->parseExcelDate($sheet->getCell("A{$r}")->getValue());
                if (!$tanggal) {
                    continue;
                }

                $manPower = max(0, (int) round($this->parseNumericValue($sheet->getCell("B{$r}")->getValue())));
                $totalJam = max(0, $this->parseNumericValue($sheet->getCell("C{$r}")->getValue()));
                $rawIdx   = $sheet->getCell("D{$r}")->getValue();
                $totalIdx = ($rawIdx !== null && $rawIdx !== '')
                    ? max(0, $this->parseNumericValue($rawIdx))
                    : round($totalJam * 2, 2);

                WfgOvertimeDaily::updateOrCreate(
                    ['tanggal' => $tanggal->format('Y-m-d')],
                    [
                        'total_man_power' => $manPower,
                        'total_jam'       => $totalJam,
                        'total_index'     => $totalIdx,
                        'created_by'      => Auth::id(),
                    ]
                );
                $imported++;
            }
            DB::commit();

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            if ($imported === 0) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Tidak ada baris tanggal valid yang ditemukan pada file.',
                ], 422);
            }

            return response()->json([
                'status'  => true,
                'message' => "Berhasil mengimpor {$imported} hari data Jam Lembur.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WeeklyReport overtimeImportExcel error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengimpor file Excel: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function overtimeDownloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Jam Lembur');

        $headers = [
            'A1' => 'Date (dd-mm-yyyy)',
            'B1' => 'Total Man Power',
            'C1' => 'Total Jam',
            'D1' => 'Total Index (Opsional)',
        ];
        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '990000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $samples = [
            [now()->subDays(2), 12, 24, 48],
            [now()->subDay(), 8, 16.5, 33],
            [now(), 10, 20, 40],
        ];
        $rowNum = 2;
        foreach ($samples as $s) {
            $sheet->setCellValueExplicit("A{$rowNum}", $s[0]->format('d-m-Y'), DataType::TYPE_STRING);
            $sheet->setCellValue("B{$rowNum}", $s[1]);
            $sheet->setCellValue("C{$rowNum}", $s[2]);
            $sheet->setCellValue("D{$rowNum}", $s[3]);
            $rowNum++;
        }

        $sheet->getStyle('A2:A500')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('B2:B500')->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('C2:D500')->getNumberFormat()->setFormatCode('#,##0.##');
        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'Template_Jam_Lembur_WFG.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /* =========================================================================
     * INTERNAL HELPERS
     * ========================================================================= */

    private function syncMonthlyFromDaily(int $year, int $month, bool $forceOverride): void
    {
        $existing = WfgThroughputMonthly::where('year', $year)->where('month', $month)->first();
        if ($existing && $existing->is_manual_override && !$forceOverride) {
            return;
        }

        $agg = WfgThroughputDaily::whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->selectRaw('
                COALESCE(SUM(qty_outbound_box), 0) as out_box,
                COALESCE(SUM(qty_outbound_pallet), 0) as out_pal,
                COALESCE(SUM(qty_inbound_box), 0) as in_box,
                COALESCE(SUM(qty_inbound_pallet), 0) as in_pal,
                COALESCE(SUM(outbound_smu_box), 0) as out_smu_box,
                COALESCE(SUM(inbound_smu_box), 0) as in_smu_box
            ')
            ->first();

        $outBox    = (float) ($agg->out_box ?? 0);
        $outPal    = (float) ($agg->out_pal ?? 0);
        $inBox     = (float) ($agg->in_box ?? 0);
        $inPal     = (float) ($agg->in_pal ?? 0);
        $outSmuBox = (float) ($agg->out_smu_box ?? 0);
        $inSmuBox  = (float) ($agg->in_smu_box ?? 0);

        $target    = WeeklyReportTarget::where('year', $year)->first();
        $defBas    = (int) ($target->mp_bas ?? 19);
        $defSmu    = (int) ($target->mp_smu ?? 8);
        $dailyRows = WfgThroughputDaily::whereYear('tanggal', $year)->whereMonth('tanggal', $month)->get();

        $allVals = [];
        $basVals = [];
        foreach ($dailyRows as $dr) {
            $basBox = (float) $dr->total_throughput_box;
            $allBox = $basBox + (float) ($dr->outbound_smu_box ?? 0) + (float) ($dr->inbound_smu_box ?? 0);
            $mpBas  = (int) ($dr->jml_mp_bas ?? 0) > 0 ? (int) $dr->jml_mp_bas : $defBas;
            $mpSmu  = (int) ($dr->jml_mp_smu ?? 0) > 0 ? (int) $dr->jml_mp_smu : $defSmu;
            $mpAll  = (int) ($dr->jml_mp ?? 0) > 0 ? (int) $dr->jml_mp : ($mpBas + $mpSmu);

            if ($allBox > 0 && $mpAll > 0) {
                $allVals[] = $allBox / $mpAll;
            }
            if ($basBox > 0 && $mpBas > 0) {
                $basVals[] = $basBox / $mpBas;
            }
        }
        $avgBoxPerMpAll = !empty($allVals) ? round(array_sum($allVals) / count($allVals), 2) : null;
        $avgBoxPerMpBas = !empty($basVals) ? round(array_sum($basVals) / count($basVals), 2) : null;

        WfgThroughputMonthly::updateOrCreate(
            ['year' => $year, 'month' => $month],
            [
                'period_code'             => sprintf('%04d%02d', $year, $month),
                'qty_outbound_box'        => $outBox,
                'qty_outbound_pallet'     => $outPal,
                'qty_inbound_box'         => $inBox,
                'qty_inbound_pallet'      => $inPal,
                'outbound_smu_box'        => $outSmuBox,
                'inbound_smu_box'         => $inSmuBox,
                'total_throughput_box'    => $outBox + $inBox,
                'total_throughput_pallet' => $outPal + $inPal,
                'box_per_mp_all'          => $avgBoxPerMpAll,
                'box_per_mp_bas'          => $avgBoxPerMpBas,
                'is_manual_override'      => false,
                'updated_by'              => Auth::id(),
            ]
        );
    }

    private function applyDailyDateFilters($query, Request $request): void
    {
        if ($request->filled('date_from') || $request->filled('date_to')) {
            if ($request->filled('date_from')) {
                $query->whereDate('tanggal', '>=', $request->input('date_from'));
            }
            if ($request->filled('date_to')) {
                $query->whereDate('tanggal', '<=', $request->input('date_to'));
            }
        } elseif ($request->filled('date')) {
            $query->whereDate('tanggal', $request->input('date'));
        } else {
            $rawYears = $request->input('years');
            if (is_string($rawYears) && $rawYears !== '') {
                $rawYears = explode(',', $rawYears);
            }
            if (is_array($rawYears)) {
                $years = array_values(array_unique(array_filter(
                    array_map('intval', $rawYears),
                    fn($y) => $y >= 2020 && $y <= 2100
                )));
            } elseif ($request->filled('year')) {
                $years = [(int) $request->year];
            } else {
                $years = [];
            }

            $rawMonths = $request->input('months');
            if (is_string($rawMonths) && $rawMonths !== '') {
                $rawMonths = explode(',', $rawMonths);
            }
            if (is_array($rawMonths)) {
                $months = array_values(array_unique(array_filter(
                    array_map('intval', $rawMonths),
                    fn($m) => $m >= 1 && $m <= 12
                )));
            } elseif ($request->filled('month')) {
                $months = [(int) $request->month];
            } else {
                $months = [];
            }

            if (!empty($years)) {
                $query->whereIn(DB::raw('YEAR(tanggal)'), $years);
            }
            if (!empty($months)) {
                $query->whereIn(DB::raw('MONTH(tanggal)'), $months);
            }
        }
    }

    private function getAutoWfgTruckCountsByDate(Carbon $start, Carbon $end): array
    {
        $rows = VehicleTransaction::whereBetween('check_in_time', [
            $start->copy()->startOfDay(),
            $end->copy()->endOfDay(),
        ])
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'cancelled');
            })
            ->where(function ($q) {
                $q->whereNull('unloading_status')->orWhere('unloading_status', '!=', 'cancelled');
            })
            ->where(function ($q) {
                $q->where('status', 'wfg')
                    ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
            })
            ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU', 'B006', 'C001']))
            ->whereIn('jenis', ['curah', 'slipsheet'])
            ->selectRaw('DATE(check_in_time) as tgl, COUNT(*) as cnt')
            ->groupByRaw('DATE(check_in_time)')
            ->get();

        $map = [];
        foreach ($rows as $r) {
            $map[(string) $r->tgl] = (int) $r->cnt;
        }
        return $map;
    }

    private function getAvailableYears(): array
    {
        $yTarget      = WeeklyReportTarget::pluck('year')->all();
        $yMonthly     = WfgThroughputMonthly::selectRaw('DISTINCT year')->pluck('year')->all();
        $yDaily       = WfgThroughputDaily::selectRaw('DISTINCT YEAR(tanggal) as yr')->pluck('yr')->all();
        $yPlanActual  = WfgPlanActualDaily::selectRaw('DISTINCT YEAR(tanggal) as yr')->pluck('yr')->all();
        $yOvertime    = WfgOvertimeDaily::selectRaw('DISTINCT YEAR(tanggal) as yr')->pluck('yr')->all();

        $all = array_unique(array_merge([(int) now()->year], $yTarget, $yMonthly, $yDaily, $yPlanActual, $yOvertime));
        $all = array_map('intval', array_filter($all));
        rsort($all);

        return array_values($all);
    }

    private function resolveMonthlyCutoffRange(Carbon $weekMonday, Carbon $weekSaturday): array
    {
        if ($weekMonday->month === $weekSaturday->month) {
            return [$weekMonday->copy(), $weekSaturday->copy()];
        }

        $newMonthStart = $weekSaturday->copy()->startOfMonth();
        $hasNewMonthData = WfgThroughputDaily::whereBetween('tanggal', [
            $newMonthStart->format('Y-m-d'),
            $weekSaturday->format('Y-m-d'),
        ])->exists()
            || WfgPlanActualDaily::whereBetween('tanggal', [
                $newMonthStart->format('Y-m-d'),
                $weekSaturday->format('Y-m-d'),
            ])->exists();

        if ($hasNewMonthData) {
            return [$newMonthStart, $weekSaturday->copy()];
        }

        return [$weekMonday->copy(), $weekMonday->copy()->endOfMonth()];
    }

    private function buildAvailableWeeks(int $year): array
    {
        $dThroughput = WfgThroughputDaily::whereYear('tanggal', $year)->pluck('tanggal');
        $dPlanActual = WfgPlanActualDaily::whereYear('tanggal', $year)->pluck('tanggal');
        $dOvertime   = WfgOvertimeDaily::whereYear('tanggal', $year)->pluck('tanggal');

        $dates = $dThroughput
            ->merge($dPlanActual)
            ->merge($dOvertime)
            ->sortByDesc(fn($d) => $d->format('Y-m-d'))
            ->values();

        $weeks = [];
        $hasNewMonth = [];
        foreach ($dates as $d) {
            $mon = $d->copy()->startOfWeek(Carbon::MONDAY);
            $sat = $mon->copy()->addDays(5);
            $key = $mon->format('Y-m-d');
            if ($mon->month !== $sat->month && $d->month === $sat->month) {
                $hasNewMonth[$key] = true;
            }
            if (!isset($weeks[$key])) {
                $weeks[$key] = [
                    'week_number' => $mon->isoWeek(),
                    'week_start'  => $key,
                    'week_end'    => $sat->format('Y-m-d'),
                    'mon'         => $mon,
                    'sat'         => $sat,
                ];
            }
        }

        return array_values(array_map(function ($w) use ($hasNewMonth) {
            $mon = $w['mon'];
            $sat = $w['sat'];
            $key = $w['week_start'];
            if ($mon->month === $sat->month) {
                $lblStart = $mon;
                $lblEnd   = $sat;
            } elseif (!empty($hasNewMonth[$key])) {
                $lblStart = $sat->copy()->startOfMonth();
                $lblEnd   = $sat;
            } else {
                $lblStart = $mon;
                $lblEnd   = $mon->copy()->endOfMonth();
            }

            return [
                'week_number' => $w['week_number'],
                'week_start'  => $key,
                'week_end'    => $w['week_end'],
                'label'       => 'W' . $w['week_number'] . ' (' . $lblStart->format('d-m-Y') . ' - ' . $lblEnd->format('d-m-Y') . ')',
            ];
        }, $weeks));
    }

    private function computeLinearTrend(array $values): array
    {
        $n = count($values);
        if ($n <= 1) {
            return $values;
        }
        $sumX = 0;
        $sumY = 0;
        $sumXY = 0;
        $sumXX = 0;
        for ($i = 0; $i < $n; $i++) {
            $x = $i + 1;
            $y = (float) $values[$i];
            $sumX += $x;
            $sumY += $y;
            $sumXY += $x * $y;
            $sumXX += $x * $x;
        }
        $denom = ($n * $sumXX) - ($sumX * $sumX);
        if ($denom == 0) {
            return $values;
        }
        $slope     = (($n * $sumXY) - ($sumX * $sumY)) / $denom;
        $intercept = ($sumY - ($slope * $sumX)) / $n;

        $trend = [];
        for ($i = 0; $i < $n; $i++) {
            $trend[] = round($intercept + ($slope * ($i + 1)), 1);
        }
        return $trend;
    }

    private function parseExcelDate($value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->startOfDay();
            } catch (\Throwable $e) {
                return null;
            }
        }
        $str = trim((string) $value);
        if (str_contains(strtolower($str), 'date') || str_contains(strtolower($str), 'tanggal')) {
            return null;
        }
        if (preg_match('/^(\d{4})[\/\-\.](\d{1,2})[\/\-\.](\d{1,2})(?:\s.*)?$/', $str, $m)) {
            $year  = (int) $m[1];
            $month = (int) $m[2];
            $day   = (int) $m[3];
            if (checkdate($month, $day, $year)) {
                return Carbon::createFromDate($year, $month, $day)->startOfDay();
            }
            return null;
        }
        if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{2}|\d{4})(?:\s.*)?$/', $str, $m)) {
            $year  = strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3];
            $day   = (int) $m[1];
            $month = (int) $m[2];
            if ($month > 12 && $day >= 1 && $day <= 12) {
                $month = (int) $m[1];
                $day   = (int) $m[2];
            }
            if (checkdate($month, $day, $year)) {
                return Carbon::createFromDate($year, $month, $day)->startOfDay();
            }
            return null;
        }
        $normalized = str_ireplace(
            ['Januari', 'Februari', 'Maret', 'Mei', 'Juni', 'Juli', 'Agustus', 'Agt', 'Agu', 'Oktober', 'Okt', 'Nop', 'Desember', 'Des'],
            ['January', 'February', 'March', 'May', 'June', 'July', 'August', 'August', 'August', 'October', 'October', 'Nov', 'December', 'December'],
            $str
        );
        try {
            return Carbon::parse($normalized)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function parseNumericValue($val): float
    {
        if ($val === null || $val === '') {
            return 0.0;
        }
        if (is_int($val) || is_float($val)) {
            return (float) $val;
        }
        $str = preg_replace('/[^\d.,\-]/', '', trim((string) $val));
        if ($str === '' || $str === '-') {
            return 0.0;
        }
        if (str_contains($str, ',') && str_contains($str, '.')) {
            if (strrpos($str, ',') > strrpos($str, '.')) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif (str_contains($str, ',')) {
            if (preg_match('/^\-?\d{1,3}(,\d{3})+$/', $str)) {
                $str = str_replace(',', '', $str);
            } else {
                $str = str_replace(',', '.', $str);
            }
        } elseif (str_contains($str, '.')) {
            if (preg_match('/^\-?\d{1,3}(\.\d{3})+$/', $str)) {
                $str = str_replace('.', '', $str);
            }
        }

        return is_numeric($str) ? (float) $str : 0.0;
    }

    /**
     * Bangun series 12 bulan (Jan..Des) untuk Box/MP All S.Loc (Slide 5) & BAS Only (Slide 6).
     */
    private function buildMonthlyBoxPerMpSeries(int $year, int $defaultTotalMp, int $defaultBasMp): array
    {
        $monthlyMap = WfgThroughputMonthly::where('year', $year)
            ->get()
            ->keyBy('month');

        $dailiesByMonth = WfgThroughputDaily::whereYear('tanggal', $year)
            ->get()
            ->groupBy(fn ($row) => (int) $row->tanggal->month);

        $series = [];
        for ($m = 1; $m <= 12; $m++) {
            $mRow = $monthlyMap->get($m);
            $dRows = $dailiesByMonth->get($m, collect());

            $boxPerMpAll = null;
            if ($mRow && $mRow->box_per_mp_all !== null) {
                $boxPerMpAll = round((float) $mRow->box_per_mp_all);
            } elseif ($dRows->isNotEmpty()) {
                $sumBoxPerMp = 0.0;
                foreach ($dRows as $d) {
                    $totAll = (float) $d->qty_outbound_box + (float) $d->qty_inbound_box
                        + (float) $d->outbound_smu_box + (float) $d->inbound_smu_box;
                    $mpAll = (int) $d->jml_mp;
                    if ($mpAll <= 0) {
                        $mpSum = (int) $d->jml_mp_bas + (int) $d->jml_mp_smu;
                        $mpAll = $mpSum > 0 ? $mpSum : $defaultTotalMp;
                    }
                    $sumBoxPerMp += $mpAll > 0 ? ($totAll / $mpAll) : 0;
                }
                $boxPerMpAll = round($sumBoxPerMp / $dRows->count());
            }

            $boxPerMpBas = null;
            if ($mRow && $mRow->box_per_mp_bas !== null) {
                $boxPerMpBas = round((float) $mRow->box_per_mp_bas);
            } elseif ($dRows->isNotEmpty()) {
                $sumBoxPerMpBas = 0.0;
                foreach ($dRows as $d) {
                    $totBas = (float) $d->qty_outbound_box + (float) $d->qty_inbound_box;
                    $mpBas  = (int) $d->jml_mp_bas > 0 ? (int) $d->jml_mp_bas : $defaultBasMp;
                    $sumBoxPerMpBas += $mpBas > 0 ? ($totBas / $mpBas) : 0;
                }
                $boxPerMpBas = round($sumBoxPerMpBas / $dRows->count());
            }

            $series[] = [
                'month'          => $m,
                'month_short'    => self::MONTH_LABELS_ID[$m] ?? (string) $m,
                'box_per_mp_all' => $boxPerMpAll ?? 0,
                'box_per_mp_bas' => $boxPerMpBas ?? 0,
            ];
        }

        return $series;
    }

    /**
     * Bangun rekap 12 bulan Overtime (Total Jam, Total Index, Sisa Kuota, % Overtime) untuk Tab 2 & Slide 7.
     */
    private function buildOvertimeMonthlySeries(int $year): array
    {
        $target   = WeeklyReportTarget::where('year', $year)->first();
        $kuota    = (float) ($target->overtime_kuota_awal ?? 2243);
        $jamKerja = (float) ($target->overtime_jam_kerja ?? 4480);

        $dailyRows = WfgOvertimeDaily::whereYear('tanggal', $year)
            ->selectRaw('MONTH(tanggal) as mo, COUNT(*) as total_days, COALESCE(SUM(total_man_power), 0) as total_man_power, COALESCE(SUM(total_jam), 0) as total_jam, COALESCE(SUM(total_index), 0) as total_index')
            ->groupByRaw('MONTH(tanggal)')
            ->get()
            ->keyBy('mo');

        $overrides = WfgOvertimeMonthly::where('year', $year)
            ->get()
            ->keyBy('month');

        $data       = [];
        $activePcts = [];

        for ($m = 1; $m <= 12; $m++) {
            $d = $dailyRows->get($m);
            $o = $overrides->get($m);

            $isOverride = $o && (bool) $o->is_manual_override;
            $totalDays  = (int) ($d->total_days ?? 0);
            $totalMp    = (int) ($d->total_man_power ?? 0);

            if ($isOverride) {
                $totalJam = round((float) $o->total_jam, 2);
                $totalIdx = round((float) $o->total_index, 2);
                if ($totalIdx == 0.0 && $totalJam > 0) {
                    $totalIdx = round($totalJam * 2, 2);
                }
            } else {
                $totalJam = round((float) ($d->total_jam ?? 0), 2);
                $totalIdx = round((float) ($d->total_index ?? 0), 2);
                if ($totalIdx == 0.0 && $totalJam > 0) {
                    $totalIdx = round($totalJam * 2, 2);
                }
            }

            $sisaKuota = round($kuota - $totalIdx, 2);

            if ($isOverride && $o->pct_overtime !== null) {
                $pctOt = round((float) $o->pct_overtime, 2);
            } else {
                $pctOt = $jamKerja > 0 ? round(($totalJam / $jamKerja) * 100, 2) : 0.0;
            }

            if ($pctOt > 0 || $totalJam > 0) {
                $activePcts[] = $pctOt;
            }

            $data[] = [
                'month'              => $m,
                'month_name'         => self::MONTH_FULL_ID[$m] ?? (string) $m,
                'total_days'         => $totalDays,
                'total_man_power'    => $totalMp,
                'total_jam'          => $totalJam,
                'total_index'        => $totalIdx,
                'sisa_kuota'         => $sisaKuota,
                'pct_overtime'       => $pctOt,
                'is_manual_override' => $isOverride,
            ];
        }

        $mtdPct = count($activePcts) > 0 ? round(array_sum($activePcts) / count($activePcts), 2) : 0.0;

        return [
            'kuota_awal' => $kuota,
            'jam_kerja'  => $jamKerja,
            'mtd_pct'    => $mtdPct,
            'data'       => $data,
        ];
    }

    /**
     * Ambil data Factory Stay Duration (Slide 8) dari VehicleAnalyticsController.
     */
    private function buildSlide8VehicleAnalytics(Carbon $monthStart, Carbon $monthEnd): array
    {
        $vaCtrl = app(VehicleAnalyticsController::class);
        $baseParams = [
            'start_date' => $monthStart->format('Y-m-d'),
            'end_date'   => $monthEnd->format('Y-m-d'),
            'sla_limit'  => 450,
        ];

        $kpiRes = $vaCtrl->data(new Request(array_merge($baseParams, ['section' => 'kpi_trends'])))->getData(true);
        $opsRes = $vaCtrl->data(new Request(array_merge($baseParams, ['section' => 'operations'])))->getData(true);
        $vcRes  = $vaCtrl->data(new Request(array_merge($baseParams, ['section' => 'vendor_capacity'])))->getData(true);

        $kpi = $kpiRes['kpi'] ?? [];

        return [
            'period_label'       => $monthStart->format('d M Y') . ' – ' . $monthEnd->format('d M Y'),
            'kpi' => [
                'total_vehicles'    => (int) ($kpi['total_vehicles'] ?? 0),
                'avg_daily_checkin' => (float) ($kpi['avg_daily_checkin'] ?? 0),
                'avg_tat_min'       => (int) ($kpi['avg_tat_min'] ?? 0),
                'avg_tat_formatted' => $kpi['avg_tat_formatted'] ?? '0 mnt',
                'over_sla_count'    => (int) ($kpi['over_sla_count'] ?? 0),
                'over_sla_rate'     => (float) ($kpi['over_sla_rate'] ?? 0),
            ],
            'stages'             => array_values($opsRes['stages'] ?? []),
            'primary_bottleneck' => $opsRes['primary_bottleneck'] ?? 'N/A',
            'daily_checkin'      => $kpiRes['daily_checkin_timbangan'] ?? ['series' => [], 'avg_per_day' => 0, 'total_checkins' => 0],
            'hourly_checkin'     => $kpiRes['daily_checkin_pos1'] ?? ['series' => [], 'peak_hour' => '-', 'peak_count' => 0],
            'weekly_duration'    => $vcRes['weekly_duration'] ?? [],
        ];
    }

    /* =========================================================================
     * SLIDE 9 MANAGEMENT: WPM INVENTORY (WEEKLY CUTOFF SENIN - SABTU)
     * ========================================================================= */

    public function wpmInventoryManage()
    {
        $years = $this->getAvailableYears();
        $wpmYears = WpmInventoryWeekly::selectRaw('DISTINCT year')->pluck('year')->map(fn ($y) => (int) $y)->toArray();
        $years = array_values(array_unique(array_merge($years, $wpmYears)));
        rsort($years);
        $defaultYear = $years[0] ?? (int) now()->year;

        return view('weekly_report.wpm_inventory', compact('years', 'defaultYear'));
    }

    public function wpmInventoryList(Request $request)
    {
        $query = WpmInventoryWeekly::query();
        if ($request->filled('year') && (int) $request->year > 0) {
            $query->where('year', (int) $request->year);
        }

        $allowedSorts = ['week_start', 'total_kapasitas', 'total_actual', 'pct_kapasitas'];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true) ? $request->input('sort_by') : 'week_start';
        $sortDir = strtolower((string) $request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortDir);

        $perPage = (int) $request->input('per_page', 25);
        $perPage = in_array($perPage, [15, 25, 50, 100]) ? $perPage : 25;
        $paginator = $query->paginate($perPage);

        return response()->json([
            'status'     => true,
            'data'       => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    public function wpmInventoryStore(Request $request)
    {
        $validated = $this->validateWpmInventory($request);
        $payload = $this->prepareWpmInventoryPayload($validated);

        WpmInventoryWeekly::updateOrCreate(
            ['week_start' => $payload['week_start']],
            $payload
        );

        return response()->json([
            'status'  => true,
            'message' => "Data WPM Inventory {$payload['week_label']} ({$payload['week_start']} s/d {$payload['week_end']}) berhasil disimpan.",
        ]);
    }

    public function wpmInventoryUpdate(Request $request, $id)
    {
        $row = WpmInventoryWeekly::findOrFail($id);
        $validated = $this->validateWpmInventory($request);
        $payload = $this->prepareWpmInventoryPayload($validated);

        $exists = WpmInventoryWeekly::whereDate('week_start', $payload['week_start'])
            ->where('id', '!=', $row->id)
            ->exists();
        if ($exists) {
            return response()->json([
                'status'  => false,
                'message' => "Data WPM Inventory untuk week {$payload['week_start']} sudah ada.",
            ], 422);
        }

        $row->update($payload);

        return response()->json([
            'status'  => true,
            'message' => "Data WPM Inventory {$payload['week_label']} berhasil diperbarui.",
        ]);
    }

    public function wpmInventoryDestroy($id)
    {
        WpmInventoryWeekly::findOrFail($id)->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Data WPM Inventory berhasil dihapus.',
        ]);
    }

    public function wpmInventoryImportExcel(Request $request)
    {
        $request->validate([
            'file_wpm' => 'required|file|mimes:xlsx,xls,csv|max:20480',
        ]);

        try {
            $spreadsheet = IOFactory::load($request->file('file_wpm')->getRealPath());
            $sheet       = $spreadsheet->getActiveSheet();
            $highestRow  = $sheet->getHighestDataRow();
            $imported    = 0;

            DB::beginTransaction();
            for ($r = 1; $r <= $highestRow; $r++) {
                $tanggal = $this->parseExcelDate($sheet->getCell("A{$r}")->getValue());
                if (!$tanggal) {
                    continue;
                }

                $rawKapKardus = $sheet->getCell("B{$r}")->getValue();
                $rawKapPouch  = $sheet->getCell("D{$r}")->getValue();
                $rawKapLain   = $sheet->getCell("F{$r}")->getValue();

                $payload = $this->prepareWpmInventoryPayload([
                    'week_start'       => $tanggal->format('Y-m-d'),
                    'kapasitas_kardus' => ($rawKapKardus !== null && $rawKapKardus !== '') ? (int) round($this->parseNumericValue($rawKapKardus)) : 1040,
                    'actual_kardus'    => (int) round($this->parseNumericValue($sheet->getCell("C{$r}")->getValue())),
                    'kapasitas_pouch'  => ($rawKapPouch !== null && $rawKapPouch !== '') ? (int) round($this->parseNumericValue($rawKapPouch)) : 200,
                    'actual_pouch'     => (int) round($this->parseNumericValue($sheet->getCell("E{$r}")->getValue())),
                    'kapasitas_lain'   => ($rawKapLain !== null && $rawKapLain !== '') ? (int) round($this->parseNumericValue($rawKapLain)) : 560,
                    'actual_lain'      => (int) round($this->parseNumericValue($sheet->getCell("G{$r}")->getValue())),
                    'note'             => trim((string) ($sheet->getCell("H{$r}")->getValue() ?? '')) ?: null,
                ]);

                WpmInventoryWeekly::updateOrCreate(
                    ['week_start' => $payload['week_start']],
                    $payload
                );
                $imported++;
            }
            DB::commit();

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            if ($imported === 0) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Tidak ada baris tanggal valid yang ditemukan pada file.',
                ], 422);
            }

            return response()->json([
                'status'  => true,
                'message' => "Berhasil mengimpor {$imported} week data WPM Inventory.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WeeklyReport wpmInventoryImportExcel error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengimpor file Excel: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function wpmInventoryDownloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('WPM Inventory');

        $headers = [
            'A1' => 'Week Date (dd-mm-yyyy)',
            'B1' => 'Kapasitas Kardus',
            'C1' => 'Actual Kardus',
            'D1' => 'Kapasitas Pouch',
            'E1' => 'Actual Pouch',
            'F1' => 'Kapasitas Lain-lain',
            'G1' => 'Actual Lain-lain',
            'H1' => 'Catatan (Opsional)',
        ];
        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }
        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '990000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $baseMon = now()->startOfWeek(Carbon::MONDAY);
        $samples = [
            [$baseMon->copy()->subWeeks(2), 1040, 420, 200, 180, 560, 343, ''],
            [$baseMon->copy()->subWeek(), 1040, 510, 200, 150, 560, 301, ''],
            [$baseMon, 1040, 584, 200, 158, 560, 403, '*SOH WPM naik 10%'],
        ];
        $rowNum = 2;
        foreach ($samples as $s) {
            $sheet->setCellValueExplicit("A{$rowNum}", $s[0]->format('d-m-Y'), DataType::TYPE_STRING);
            $sheet->setCellValue("B{$rowNum}", $s[1]);
            $sheet->setCellValue("C{$rowNum}", $s[2]);
            $sheet->setCellValue("D{$rowNum}", $s[3]);
            $sheet->setCellValue("E{$rowNum}", $s[4]);
            $sheet->setCellValue("F{$rowNum}", $s[5]);
            $sheet->setCellValue("G{$rowNum}", $s[6]);
            $sheet->setCellValue("H{$rowNum}", $s[7]);
            $rowNum++;
        }

        $sheet->getStyle('A2:A500')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('B2:G500')->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'Template_WPM_Inventory_Weekly.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function validateWpmInventory(Request $request): array
    {
        return $request->validate([
            'week_start'       => 'required|date',
            'kapasitas_kardus' => 'required|integer|min:0',
            'actual_kardus'    => 'required|integer|min:0',
            'kapasitas_pouch'  => 'required|integer|min:0',
            'actual_pouch'     => 'required|integer|min:0',
            'kapasitas_lain'   => 'required|integer|min:0',
            'actual_lain'      => 'required|integer|min:0',
            'note'             => 'nullable|string|max:255',
        ]);
    }

    private function prepareWpmInventoryPayload(array $validated): array
    {
        $monday   = Carbon::parse($validated['week_start'])->startOfWeek(Carbon::MONDAY);
        $saturday = $monday->copy()->addDays(5);

        $kapKardus = (int) $validated['kapasitas_kardus'];
        $actKardus = (int) $validated['actual_kardus'];
        $kapPouch  = (int) $validated['kapasitas_pouch'];
        $actPouch  = (int) $validated['actual_pouch'];
        $kapLain   = (int) $validated['kapasitas_lain'];
        $actLain   = (int) $validated['actual_lain'];

        $totalKap = $kapKardus + $kapPouch + $kapLain;
        $totalAct = $actKardus + $actPouch + $actLain;
        $pctKap   = $totalKap > 0 ? round(($totalAct / $totalKap) * 100, 2) : 0.0;

        $monthFullUpper = strtoupper(self::MONTH_FULL_ID[(int) $saturday->month] ?? $saturday->format('F'));
        $weekLabel = 'W' . $saturday->weekOfMonth . ' ' . $monthFullUpper;

        return [
            'week_start'       => $monday->format('Y-m-d'),
            'week_end'         => $saturday->format('Y-m-d'),
            'year'             => (int) $saturday->year,
            'month'            => (int) $saturday->month,
            'week_of_month'    => (int) $saturday->weekOfMonth,
            'week_label'       => $weekLabel,
            'kapasitas_kardus' => $kapKardus,
            'actual_kardus'    => $actKardus,
            'kapasitas_pouch'  => $kapPouch,
            'actual_pouch'     => $actPouch,
            'kapasitas_lain'   => $kapLain,
            'actual_lain'      => $actLain,
            'total_kapasitas'  => $totalKap,
            'total_actual'     => $totalAct,
            'pct_kapasitas'    => $pctKap,
            'note'             => $validated['note'] ?? null,
            'created_by'       => Auth::id(),
        ];
    }

    private function buildSlide9WpmCapacity(Carbon $weekMonday): array
    {
        $active = WpmInventoryWeekly::whereDate('week_start', '<=', $weekMonday->format('Y-m-d'))
            ->orderByDesc('week_start')
            ->first();
        if (!$active) {
            $active = WpmInventoryWeekly::orderByDesc('week_start')->first();
        }

        $kapKardus = $active ? (int) $active->kapasitas_kardus : 1040;
        $actKardus = $active ? (int) $active->actual_kardus : 0;
        $kapPouch  = $active ? (int) $active->kapasitas_pouch : 200;
        $actPouch  = $active ? (int) $active->actual_pouch : 0;
        $kapLain   = $active ? (int) $active->kapasitas_lain : 560;
        $actLain   = $active ? (int) $active->actual_lain : 0;

        $totKap = $kapKardus + $kapPouch + $kapLain;
        $totAct = $actKardus + $actPouch + $actLain;

        $zones = [
            [
                'name'      => 'Zona Kardus',
                'kapasitas' => $kapKardus,
                'actual'    => $actKardus,
                'diff'      => $kapKardus - $actKardus,
                'pct'       => $kapKardus > 0 ? round(($actKardus / $kapKardus) * 100) : 0,
            ],
            [
                'name'      => 'Zona Pouch',
                'kapasitas' => $kapPouch,
                'actual'    => $actPouch,
                'diff'      => $kapPouch - $actPouch,
                'pct'       => $kapPouch > 0 ? round(($actPouch / $kapPouch) * 100) : 0,
            ],
            [
                'name'      => 'Zona Lain-lain',
                'kapasitas' => $kapLain,
                'actual'    => $actLain,
                'diff'      => $kapLain - $actLain,
                'pct'       => $kapLain > 0 ? round(($actLain / $kapLain) * 100) : 0,
            ],
        ];

        $totalRow = [
            'name'      => 'Total',
            'kapasitas' => $totKap,
            'actual'    => $totAct,
            'diff'      => $totKap - $totAct,
            'pct'       => $totKap > 0 ? round(($totAct / $totKap) * 100) : 0,
        ];

        $sohHistory = [];
        if ($active) {
            $historyRows = WpmInventoryWeekly::whereDate('week_start', '<=', $active->week_start->format('Y-m-d'))
                ->orderByDesc('week_start')
                ->limit(4)
                ->get()
                ->reverse()
                ->values();

            foreach ($historyRows as $h) {
                $sohHistory[] = [
                    'week_label'    => $h->week_label,
                    'total_actual'  => (int) $h->total_actual,
                    'pct_kapasitas' => round((float) $h->pct_kapasitas),
                ];
            }

            $note = trim((string) ($active->note ?? ''));
            if ($note === '') {
                $prevRow = $historyRows->count() >= 2 ? $historyRows->get($historyRows->count() - 2) : null;
                if ($prevRow) {
                    $diffPct = round((float) $active->pct_kapasitas - (float) $prevRow->pct_kapasitas);
                    $dirWord = $diffPct >= 0 ? 'naik' : 'turun';
                    $note = '*SOH WPM ' . ucwords(strtolower($active->week_label))
                        . ', ' . $dirWord . ' sebanyak ' . abs($diffPct) . ' % dibanding '
                        . ucwords(strtolower($prevRow->week_label));
                } else {
                    $note = '*SOH WPM ' . ucwords(strtolower($active->week_label)) . ' terisi ' . $totalRow['pct'] . '% dari kapasitas';
                }
            }
        } else {
            $note = '*Belum ada data WPM Inventory mingguan.';
        }

        return [
            'week_label'  => $active ? $active->week_label : '-',
            'zones'       => $zones,
            'total'       => $totalRow,
            'soh_history' => $sohHistory,
            'note'        => $note,
        ];
    }

    /* =========================================================================
     * SLIDES 10-13 MANAGEMENT: WRM CAPACITY, INCOMING, TRANSFER & GULA KELAPA
     * ========================================================================= */

    public function wrmManage()
    {
        $years = $this->getAvailableYears();
        $gkYears = WrmGulaKelapaWeekly::selectRaw('DISTINCT year')->pluck('year')->map(fn ($y) => (int) $y)->toArray();
        $years = array_values(array_unique(array_merge($years, $gkYears)));
        rsort($years);
        $defaultYear = $years[0] ?? (int) now()->year;

        return view('weekly_report.wrm_manage', compact('years', 'defaultYear'));
    }

    // --- TAB 1: WRM CAPACITY (SLIDE 10) ---
    public function wrmCapacityList(Request $request)
    {
        $query = WrmCapacityWeekly::query();
        if ($request->filled('week_start')) {
            $mon = Carbon::parse($request->week_start)->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
            $query->whereDate('week_start', $mon);
        } elseif ($request->filled('year') && (int) $request->year > 0) {
            $query->whereYear('week_start', (int) $request->year);
        }

        $rows = $query->orderByDesc('week_start')->orderBy('sort_order')->orderBy('id')->get();
        return response()->json(['status' => true, 'data' => $rows]);
    }

    public function wrmCapacitySeedDefault(Request $request)
    {
        $request->validate(['week_start' => 'required|date']);
        $monday = Carbon::parse($request->week_start)->startOfWeek(Carbon::MONDAY)->format('Y-m-d');

        if (WrmCapacityWeekly::whereDate('week_start', $monday)->exists()) {
            return response()->json([
                'status'  => false,
                'message' => "Data WRM Capacity untuk week {$monday} sudah ada.",
            ], 422);
        }

        $defaults = [
            ['mid' => '20000156', 'description' => 'GARAM HALUS', 'row_type' => 'item', 'wrm3' => 0, 'wrm5' => 0, 'wrm6' => 1363, 'whu_max_ppic' => 670],
            ['mid' => '20000054', 'description' => 'GULA PASIR', 'row_type' => 'item', 'wrm3' => 0, 'wrm5' => 0, 'wrm6' => 1175, 'whu_max_ppic' => 1955],
            ['mid' => '20001351', 'description' => 'LIQUID CARAMEL COLOR CLASS III', 'row_type' => 'item', 'wrm3' => 93, 'wrm5' => 0, 'wrm6' => 0, 'whu_max_ppic' => 360],
            ['mid' => '20001400', 'description' => 'LIQUID CARAMEL COLOR CLASS IV', 'row_type' => 'item', 'wrm3' => 2, 'wrm5' => 0, 'wrm6' => 0, 'whu_max_ppic' => 5],
            ['mid' => '20000057', 'description' => 'MSG', 'row_type' => 'item', 'wrm3' => 0, 'wrm5' => 0, 'wrm6' => 57, 'whu_max_ppic' => 74],
            ['mid' => '20000097', 'description' => 'ND 08505', 'row_type' => 'item', 'wrm3' => 0, 'wrm5' => 0, 'wrm6' => 13, 'whu_max_ppic' => 1],
            ['mid' => '20000311', 'description' => 'ND 17103', 'row_type' => 'item', 'wrm3' => 0, 'wrm5' => 0, 'wrm6' => 21, 'whu_max_ppic' => 1],
            ['mid' => '20001730', 'description' => 'PREMIUM BLACK BEAN SOY SAUCE', 'row_type' => 'item', 'wrm3' => 348, 'wrm5' => 0, 'wrm6' => 0, 'whu_max_ppic' => 163],
            ['mid' => '20001731', 'description' => 'PREMIUM YELLOW BEAN SOY SAUCE', 'row_type' => 'item', 'wrm3' => 1717, 'wrm5' => 0, 'wrm6' => 0, 'whu_max_ppic' => 1385],
            ['mid' => '20001270', 'description' => 'GULA KELAPA GRADE B', 'row_type' => 'item', 'wrm3' => 0, 'wrm5' => 88, 'wrm6' => 0, 'whu_max_ppic' => 190],
            ['mid' => '20000812', 'description' => 'GULA KELAPA', 'row_type' => 'item', 'wrm3' => 0, 'wrm5' => 1591, 'wrm6' => 0, 'whu_max_ppic' => 1603],
            ['mid' => '20000860', 'description' => 'GULA TEBU', 'row_type' => 'item', 'wrm3' => 0, 'wrm5' => 1268, 'wrm6' => 0, 'whu_max_ppic' => 7903],
            ['mid' => null, 'description' => 'KAPASITAS TIDAK DAPAT DIISI', 'row_type' => 'unusable', 'wrm3' => 0, 'wrm5' => 1198, 'wrm6' => 0, 'whu_max_ppic' => 0],
            ['mid' => null, 'description' => 'PACKAGING MATERIAL (WPM)', 'row_type' => 'wpm', 'wrm3' => 0, 'wrm5' => 0, 'wrm6' => 2300, 'whu_max_ppic' => 2300],
            ['mid' => null, 'description' => 'MSG (PAS)', 'row_type' => 'pas', 'wrm3' => 0, 'wrm5' => 0, 'wrm6' => 479, 'whu_max_ppic' => null],
            ['mid' => null, 'description' => 'UN USE LOCATION', 'row_type' => 'unused', 'wrm3' => 2065, 'wrm5' => 0, 'wrm6' => 0, 'whu_max_ppic' => 0],
        ];

        $now = now();
        $rows = [];
        foreach ($defaults as $idx => $d) {
            $rows[] = array_merge($d, [
                'week_start' => $monday,
                'sort_order' => $idx + 1,
                'created_by' => Auth::id(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        WrmCapacityWeekly::insert($rows);

        return response()->json([
            'status'  => true,
            'message' => "16 baris template WRM Capacity untuk week {$monday} berhasil dimuat.",
        ]);
    }

    public function wrmCapacitySyncStockByDate(Request $request)
    {
        $v = $request->validate([
            'week_start' => 'required|date',
        ]);

        $weekMonday = Carbon::parse($v['week_start'])->startOfWeek(Carbon::MONDAY);
        $weekEnd    = $weekMonday->copy()->addDays(5);
        $mondayStr  = $weekMonday->format('Y-m-d');

        $synced = $this->fetchWrmCapacityItemsFromStockByDate($weekMonday, $weekEnd);
        if (empty($synced['items'])) {
            return response()->json([
                'status'  => false,
                'message' => 'Data Stock By Date belum tersedia untuk disinkronkan.',
            ], 422);
        }

        DB::transaction(function () use ($synced, $mondayStr) {
            foreach ($synced['items'] as $idx => $item) {
                WrmCapacityWeekly::updateOrCreate(
                    [
                        'week_start'  => $mondayStr,
                        'row_type'    => 'item',
                        'description' => $item['description'],
                    ],
                    [
                        'mid'        => $item['mid'],
                        'wrm3'       => $item['wrm3'],
                        'wrm5'       => $item['wrm5'],
                        'wrm6'       => $item['wrm6'],
                        'sort_order' => $idx + 1,
                        'created_by' => Auth::id(),
                    ]
                );
            }

            $specialDefaults = [
                ['row_type' => 'unusable', 'description' => 'KAPASITAS TIDAK DAPAT DIISI', 'sort_order' => 101],
                ['row_type' => 'wpm',      'description' => 'PACKAGING MATERIAL (WPM)',    'sort_order' => 102],
                ['row_type' => 'pas',      'description' => 'MSG (PAS)',                   'sort_order' => 103],
                ['row_type' => 'unused',   'description' => 'UN USE LOCATION',             'sort_order' => 104],
            ];
            foreach ($specialDefaults as $sd) {
                WrmCapacityWeekly::firstOrCreate(
                    [
                        'week_start'  => $mondayStr,
                        'row_type'    => $sd['row_type'],
                        'description' => $sd['description'],
                    ],
                    [
                        'mid'        => null,
                        'wrm3'       => 0,
                        'wrm5'       => 0,
                        'wrm6'       => 0,
                        'sort_order' => $sd['sort_order'],
                        'created_by' => Auth::id(),
                    ]
                );
            }
        });

        $sbdLabel = $synced['sbd_date'] ? Carbon::parse($synced['sbd_date'])->format('d-m-Y') : '-';

        return response()->json([
            'status'  => true,
            'message' => count($synced['items']) . " item berhasil di-sync dari Stock By Date (snapshot {$sbdLabel}) untuk week {$mondayStr}.",
        ]);
    }

    public function wrmCapacityStore(Request $request)
    {
        $v = $request->validate([
            'week_start'   => 'required|date',
            'mid'          => 'nullable|string|max:30',
            'description'  => 'required|string|max:150',
            'row_type'     => 'required|in:item,unusable,wpm,pas,unused',
            'wrm3'         => 'required|integer|min:0',
            'wrm5'         => 'required|integer|min:0',
            'wrm6'         => 'required|integer|min:0',
            'whu_max_ppic' => 'nullable|integer|min:0',
            'sort_order'   => 'nullable|integer|min:0',
        ]);

        $monday = Carbon::parse($v['week_start'])->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
        WrmCapacityWeekly::create([
            'week_start'   => $monday,
            'mid'          => $v['mid'] ?? null,
            'description'  => strtoupper(trim($v['description'])),
            'row_type'     => $v['row_type'],
            'wrm3'         => (int) $v['wrm3'],
            'wrm5'         => (int) $v['wrm5'],
            'wrm6'         => (int) $v['wrm6'],
            'whu_max_ppic' => $request->filled('whu_max_ppic') ? (int) $v['whu_max_ppic'] : null,
            'sort_order'   => (int) ($v['sort_order'] ?? 0),
            'created_by'   => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => 'Baris WRM Capacity berhasil ditambahkan.']);
    }

    public function wrmCapacityUpdate(Request $request, $id)
    {
        $row = WrmCapacityWeekly::findOrFail($id);
        $v = $request->validate([
            'week_start'   => 'required|date',
            'mid'          => 'nullable|string|max:30',
            'description'  => 'required|string|max:150',
            'row_type'     => 'required|in:item,unusable,wpm,pas,unused',
            'wrm3'         => 'required|integer|min:0',
            'wrm5'         => 'required|integer|min:0',
            'wrm6'         => 'required|integer|min:0',
            'whu_max_ppic' => 'nullable|integer|min:0',
            'sort_order'   => 'nullable|integer|min:0',
        ]);

        $monday = Carbon::parse($v['week_start'])->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
        $row->update([
            'week_start'   => $monday,
            'mid'          => $v['mid'] ?? null,
            'description'  => strtoupper(trim($v['description'])),
            'row_type'     => $v['row_type'],
            'wrm3'         => (int) $v['wrm3'],
            'wrm5'         => (int) $v['wrm5'],
            'wrm6'         => (int) $v['wrm6'],
            'whu_max_ppic' => $request->filled('whu_max_ppic') ? (int) $v['whu_max_ppic'] : null,
            'sort_order'   => (int) ($v['sort_order'] ?? $row->sort_order),
            'created_by'   => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => 'Baris WRM Capacity berhasil diperbarui.']);
    }

    public function wrmCapacityDestroy($id)
    {
        WrmCapacityWeekly::findOrFail($id)->delete();
        return response()->json(['status' => true, 'message' => 'Baris WRM Capacity berhasil dihapus.']);
    }

    // --- TAB 2: WRM INCOMING UPDATES (SLIDE 11) ---
    public function wrmIncomingList(Request $request)
    {
        $query = WrmIncomingDaily::query();
        $this->applyDailyDateFilters($query, $request);
        $paginator = $query->orderByDesc('tanggal')->orderBy('item_name')->paginate(30);

        return response()->json([
            'status' => true,
            'data'   => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    public function wrmIncomingStore(Request $request)
    {
        $v = $request->validate([
            'tanggal'   => 'required|date',
            'item_name' => 'required|string|max:120',
            'qty_kg'    => 'required|numeric|min:0',
        ]);

        $dt = Carbon::parse($v['tanggal'])->format('Y-m-d');
        $item = strtoupper(trim($v['item_name']));

        WrmIncomingDaily::updateOrCreate(
            ['tanggal' => $dt, 'item_name' => $item],
            ['qty_kg' => (float) $v['qty_kg'], 'created_by' => Auth::id()]
        );

        return response()->json(['status' => true, 'message' => "Incoming {$item} ({$dt}) berhasil disimpan."]);
    }

    public function wrmIncomingUpdate(Request $request, $id)
    {
        $row = WrmIncomingDaily::findOrFail($id);
        $v = $request->validate([
            'tanggal'   => 'required|date',
            'item_name' => 'required|string|max:120',
            'qty_kg'    => 'required|numeric|min:0',
        ]);

        $dt = Carbon::parse($v['tanggal'])->format('Y-m-d');
        $item = strtoupper(trim($v['item_name']));

        $row->update([
            'tanggal'    => $dt,
            'item_name'  => $item,
            'qty_kg'     => (float) $v['qty_kg'],
            'created_by' => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => "Incoming {$item} berhasil diperbarui."]);
    }

    public function wrmIncomingDestroy($id)
    {
        WrmIncomingDaily::findOrFail($id)->delete();
        return response()->json(['status' => true, 'message' => 'Data Incoming WRM berhasil dihapus.']);
    }

    // --- TAB 3: WRM TRANSFER / RESERVASI PRODUKSI (SLIDE 12) ---
    public function wrmTransferList(Request $request)
    {
        $query = WrmTransferDaily::query();
        $this->applyDailyDateFilters($query, $request);
        $paginator = $query->orderByDesc('tanggal')->orderBy('item_name')->paginate(30);

        return response()->json([
            'status' => true,
            'data'   => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    public function wrmTransferStore(Request $request)
    {
        $v = $request->validate([
            'tanggal'    => 'required|date',
            'item_name'  => 'required|string|max:150',
            'qty_pallet' => 'required|integer|min:0',
        ]);

        $dt = Carbon::parse($v['tanggal'])->format('Y-m-d');
        $item = strtoupper(trim($v['item_name']));

        WrmTransferDaily::updateOrCreate(
            ['tanggal' => $dt, 'item_name' => $item],
            ['qty_pallet' => (int) $v['qty_pallet'], 'created_by' => Auth::id()]
        );

        return response()->json(['status' => true, 'message' => "Transfer {$item} ({$dt}) berhasil disimpan."]);
    }

    public function wrmTransferUpdate(Request $request, $id)
    {
        $row = WrmTransferDaily::findOrFail($id);
        $v = $request->validate([
            'tanggal'    => 'required|date',
            'item_name'  => 'required|string|max:150',
            'qty_pallet' => 'required|integer|min:0',
        ]);

        $dt = Carbon::parse($v['tanggal'])->format('Y-m-d');
        $item = strtoupper(trim($v['item_name']));

        $row->update([
            'tanggal'    => $dt,
            'item_name'  => $item,
            'qty_pallet' => (int) $v['qty_pallet'],
            'created_by' => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => "Transfer {$item} berhasil diperbarui."]);
    }

    public function wrmTransferDestroy($id)
    {
        WrmTransferDaily::findOrFail($id)->delete();
        return response()->json(['status' => true, 'message' => 'Data Transfer WRM berhasil dihapus.']);
    }

    // --- TAB 4: WRM HISTORY TRANSFER GULA KELAPA (SLIDE 13) ---
    public function wrmGulaKelapaList(Request $request)
    {
        $query = WrmGulaKelapaWeekly::query();
        if ($request->filled('year') && (int) $request->year > 0) {
            $query->where('year', (int) $request->year);
        }

        $rows = $query->orderByDesc('year')->orderByDesc('week_number')->get();
        return response()->json(['status' => true, 'data' => $rows]);
    }

    public function wrmGulaKelapaStore(Request $request)
    {
        $v = $request->validate([
            'year'             => 'required|integer|min:2020|max:2100',
            'week_number'      => 'required|integer|min:1|max:53',
            'gula_kelapa_b_kg' => 'required|numeric|min:0',
            'gula_kelapa_kg'   => 'required|numeric|min:0',
            'working_days'     => 'nullable|integer|min:1|max:7',
            'avg_per_day_kg'   => 'nullable|numeric|min:0',
        ]);

        $gkB  = (float) $v['gula_kelapa_b_kg'];
        $gk   = (float) $v['gula_kelapa_kg'];
        $tot  = round($gkB + $gk, 2);
        $days = (int) ($v['working_days'] ?? 6);
        $avg  = $request->filled('avg_per_day_kg')
            ? round((float) $v['avg_per_day_kg'], 2)
            : ($days > 0 ? round($tot / $days, 2) : $tot);

        WrmGulaKelapaWeekly::updateOrCreate(
            ['year' => (int) $v['year'], 'week_number' => (int) $v['week_number']],
            [
                'gula_kelapa_b_kg'  => $gkB,
                'gula_kelapa_kg'    => $gk,
                'total_transfer_kg' => $tot,
                'working_days'      => $days,
                'avg_per_day_kg'    => $avg,
                'created_by'        => Auth::id(),
            ]
        );

        return response()->json(['status' => true, 'message' => "History Gula Kelapa W{$v['week_number']} ({$v['year']}) berhasil disimpan."]);
    }

    public function wrmGulaKelapaUpdate(Request $request, $id)
    {
        $row = WrmGulaKelapaWeekly::findOrFail($id);
        $v = $request->validate([
            'year'             => 'required|integer|min:2020|max:2100',
            'week_number'      => 'required|integer|min:1|max:53',
            'gula_kelapa_b_kg' => 'required|numeric|min:0',
            'gula_kelapa_kg'   => 'required|numeric|min:0',
            'working_days'     => 'nullable|integer|min:1|max:7',
            'avg_per_day_kg'   => 'nullable|numeric|min:0',
        ]);

        $gkB  = (float) $v['gula_kelapa_b_kg'];
        $gk   = (float) $v['gula_kelapa_kg'];
        $tot  = round($gkB + $gk, 2);
        $days = (int) ($v['working_days'] ?? 6);
        $avg  = $request->filled('avg_per_day_kg')
            ? round((float) $v['avg_per_day_kg'], 2)
            : ($days > 0 ? round($tot / $days, 2) : $tot);

        $row->update([
            'year'              => (int) $v['year'],
            'week_number'       => (int) $v['week_number'],
            'gula_kelapa_b_kg'  => $gkB,
            'gula_kelapa_kg'    => $gk,
            'total_transfer_kg' => $tot,
            'working_days'      => $days,
            'avg_per_day_kg'    => $avg,
            'created_by'        => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => "History Gula Kelapa W{$v['week_number']} berhasil diperbarui."]);
    }

    public function wrmGulaKelapaDestroy($id)
    {
        WrmGulaKelapaWeekly::findOrFail($id)->delete();
        return response()->json(['status' => true, 'message' => 'Data History Gula Kelapa berhasil dihapus.']);
    }

    private function fetchWrmCapacityItemsFromStockByDate(Carbon $weekMonday, ?Carbon $weekEnd = null): array
    {
        $cutoffDate = ($weekEnd ?? $weekMonday->copy()->addDays(5))->format('Y-m-d');
        $sbdDate = DB::table('wrm_stock_by_date')
            ->whereDate('tanggal', '<=', $cutoffDate)
            ->max('tanggal');
        if (!$sbdDate) {
            $sbdDate = DB::table('wrm_stock_by_date')->max('tanggal');
        }

        $sbdRows = $sbdDate
            ? DB::table('wrm_stock_by_date as sbd')
                ->join('wrm_master_barang as br', 'sbd.barang_id', '=', 'br.id')
                ->whereDate('sbd.tanggal', $sbdDate)
                ->where(function ($q) {
                    $q->where('sbd.qty', '>', 0)->orWhere('sbd.qty_pallet', '>', 0);
                })
                ->select('br.id as barang_id', 'br.mid', 'br.nama_barang', 'br.qty_kg', 'sbd.qty', 'sbd.qty_pallet')
                ->orderBy('br.mid')
                ->orderBy('br.nama_barang')
                ->get()
            : collect();

        if ($sbdRows->isEmpty()) {
            return ['sbd_date' => $sbdDate, 'items' => []];
        }

        $liveSohGudang = DB::table('wrm_stock_on_hand as s')
            ->leftJoin('wrm_master_bin as bin', 's.loc_id', '=', 'bin.id')
            ->leftJoin('wrm_master_location as loc', 'bin.loc_id', '=', 'loc.id')
            ->whereNotIn('s.status', ['ISSUED', 'RESERVED', 'BA WAITING'])
            ->select('s.barang_id', 'loc.gudang', DB::raw('COUNT(*) as pallet_cnt'))
            ->groupBy('s.barang_id', 'loc.gudang')
            ->get();

        $sohDist = [];
        foreach ($liveSohGudang as $g) {
            $gNorm = strtoupper(str_replace(' ', '', (string) ($g->gudang ?? '')));
            if (!in_array($gNorm, ['WRM3', 'WRM5', 'WRM6'], true)) {
                continue;
            }
            $bid = (int) $g->barang_id;
            if (!isset($sohDist[$bid])) {
                $sohDist[$bid] = ['wrm3' => 0, 'wrm5' => 0, 'wrm6' => 0];
            }
            $sohDist[$bid][strtolower($gNorm)] += (int) $g->pallet_cnt;
        }

        $items = [];
        foreach ($sbdRows as $r) {
            $totalPallets = (int) ($r->qty_pallet ?? 0);
            if ($totalPallets <= 0) {
                $perPallet = (float) ($r->qty_kg ?? 0);
                $qty       = (float) ($r->qty ?? 0);
                $totalPallets = ($perPallet > 0 && $qty > 0) ? (int) round($qty / $perPallet) : 0;
            }
            if ($totalPallets <= 0) {
                continue;
            }

            $bid     = (int) $r->barang_id;
            $midKey  = trim((string) ($r->mid ?? ''));
            $descKey = strtoupper(trim((string) $r->nama_barang));

            $w3 = 0;
            $w5 = 0;
            $w6 = 0;

            if (isset($sohDist[$bid])) {
                $d = $sohDist[$bid];
                $sohSum = $d['wrm3'] + $d['wrm5'] + $d['wrm6'];
                if ($sohSum === $totalPallets) {
                    $w3 = $d['wrm3'];
                    $w5 = $d['wrm5'];
                    $w6 = $d['wrm6'];
                } elseif ($sohSum > 0) {
                    $w3 = (int) floor($totalPallets * ($d['wrm3'] / $sohSum));
                    $w5 = (int) floor($totalPallets * ($d['wrm5'] / $sohSum));
                    $w6 = (int) floor($totalPallets * ($d['wrm6'] / $sohSum));
                    $rem = $totalPallets - ($w3 + $w5 + $w6);
                    if ($rem > 0) {
                        if ($d['wrm3'] >= $d['wrm5'] && $d['wrm3'] >= $d['wrm6']) {
                            $w3 += $rem;
                        } elseif ($d['wrm5'] >= $d['wrm6']) {
                            $w5 += $rem;
                        } else {
                            $w6 += $rem;
                        }
                    }
                }
            } else {
                $histGudang = DB::table('wrm_stock_on_hand as s')
                    ->join('wrm_master_bin as bin', 's.loc_id', '=', 'bin.id')
                    ->join('wrm_master_location as loc', 'bin.loc_id', '=', 'loc.id')
                    ->where('s.barang_id', $bid)
                    ->orderByDesc('s.id')
                    ->value('loc.gudang');
                $gNorm = strtoupper(str_replace(' ', '', (string) ($histGudang ?? '')));
                if ($gNorm === 'WRM3' || in_array($midKey, ['20001351', '20001400', '20001730', '20001731'], true)) {
                    $w3 = $totalPallets;
                } elseif ($gNorm === 'WRM5' || in_array($midKey, ['20000812', '20001270', '20000860'], true)) {
                    $w5 = $totalPallets;
                } else {
                    $w6 = $totalPallets;
                }
            }

            $items[] = [
                'mid'         => $midKey,
                'description' => $descKey,
                'wrm3'        => $w3,
                'wrm5'        => $w5,
                'wrm6'        => $w6,
            ];
        }

        return ['sbd_date' => $sbdDate, 'items' => $items];
    }

    // --- SLIDESHOW BUILDERS FOR SLIDES 10-13 (CONNECTED TO LIVE WRM INVENTORY + MANUAL SUPPLEMENT) ---
    private function buildSlide10WrmCapacity(Carbon $weekMonday, ?Carbon $weekEnd = null): array
    {
        $synced = $this->fetchWrmCapacityItemsFromStockByDate($weekMonday, $weekEnd);

        $targetDate = WrmCapacityWeekly::whereDate('week_start', '<=', $weekMonday->format('Y-m-d'))->max('week_start');
        if (!$targetDate) {
            $targetDate = WrmCapacityWeekly::max('week_start');
        }

        $manualRows = $targetDate
            ? WrmCapacityWeekly::whereDate('week_start', $targetDate)->orderBy('sort_order')->orderBy('id')->get()
            : collect();

        $manualPpicByMid   = [];
        $manualPpicByDesc  = [];
        $manualSpecialRows = [];

        foreach ($manualRows as $mr) {
            if ($mr->row_type === 'item') {
                if ($mr->whu_max_ppic !== null) {
                    if (!empty($mr->mid)) {
                        $manualPpicByMid[trim((string) $mr->mid)] = (int) $mr->whu_max_ppic;
                    }
                    $manualPpicByDesc[strtoupper(trim((string) $mr->description))] = (int) $mr->whu_max_ppic;
                }
            } else {
                $manualSpecialRows[] = $mr;
            }
        }

        $formattedRows    = [];
        $sumWrm3NoUnused  = 0;
        $sumWrm5          = 0;
        $sumWrm6          = 0;
        $sumUnusedWrm3    = 0;
        $sumPpic          = 0;

        if (!empty($synced['items'])) {
            foreach ($synced['items'] as $item) {
                $w3     = $item['wrm3'];
                $w5     = $item['wrm5'];
                $w6     = $item['wrm6'];
                $aktWhu = $w3 + $w5 + $w6;
                $ppic   = $manualPpicByMid[$item['mid']] ?? $manualPpicByDesc[$item['description']] ?? null;

                $sumWrm3NoUnused += $w3;
                $sumWrm5         += $w5;
                $sumWrm6         += $w6;
                if ($ppic !== null) {
                    $sumPpic += $ppic;
                }

                $formattedRows[] = [
                    'mid'          => $item['mid'],
                    'description'  => $item['description'],
                    'row_type'     => 'item',
                    'wrm3'         => $w3,
                    'wrm5'         => $w5,
                    'wrm6'         => $w6,
                    'aktual_whu'   => $aktWhu,
                    'whu_max_ppic' => $ppic,
                ];
            }

            foreach ($manualSpecialRows as $r) {
                $w3     = (int) $r->wrm3;
                $w5     = (int) $r->wrm5;
                $w6     = (int) $r->wrm6;
                $aktWhu = $w3 + $w5 + $w6;

                if ($r->row_type === 'unused') {
                    $sumUnusedWrm3 += $w3;
                } else {
                    $sumWrm3NoUnused += $w3;
                    $sumWrm5         += $w5;
                    $sumWrm6         += $w6;
                }
                if ($r->whu_max_ppic !== null) {
                    $sumPpic += (int) $r->whu_max_ppic;
                }

                $formattedRows[] = [
                    'mid'          => $r->mid ?? '',
                    'description'  => $r->description,
                    'row_type'     => $r->row_type,
                    'wrm3'         => $w3,
                    'wrm5'         => $w5,
                    'wrm6'         => $w6,
                    'aktual_whu'   => $aktWhu,
                    'whu_max_ppic' => $r->whu_max_ppic,
                ];
            }
        } else {
            foreach ($manualRows as $r) {
                $w3     = (int) $r->wrm3;
                $w5     = (int) $r->wrm5;
                $w6     = (int) $r->wrm6;
                $aktWhu = $w3 + $w5 + $w6;

                if ($r->row_type === 'unused') {
                    $sumUnusedWrm3 += $w3;
                } else {
                    $sumWrm3NoUnused += $w3;
                    $sumWrm5         += $w5;
                    $sumWrm6         += $w6;
                }
                if ($r->whu_max_ppic !== null) {
                    $sumPpic += (int) $r->whu_max_ppic;
                }

                $formattedRows[] = [
                    'mid'          => $r->mid ?? '',
                    'description'  => $r->description,
                    'row_type'     => $r->row_type,
                    'wrm3'         => $w3,
                    'wrm5'         => $w5,
                    'wrm6'         => $w6,
                    'aktual_whu'   => $aktWhu,
                    'whu_max_ppic' => $r->whu_max_ppic,
                ];
            }
        }

        $aktualTotal = $sumWrm3NoUnused + $sumWrm5 + $sumWrm6;
        $maxCap = ['wrm3' => 5412, 'wrm5' => 9600, 'wrm6' => 6570, 'total' => 21582, 'ppic' => $sumPpic];

        return [
            'rows' => $formattedRows,
            'summary' => [
                'aktual_stock' => ['wrm3' => $sumWrm3NoUnused, 'wrm5' => $sumWrm5, 'wrm6' => $sumWrm6, 'total' => $aktualTotal],
                'max_capacity' => $maxCap,
                'pct_whu' => [
                    'wrm3'  => $maxCap['wrm3'] > 0 ? round((($sumWrm3NoUnused + $sumUnusedWrm3) / $maxCap['wrm3']) * 100, 2) : 0,
                    'wrm5'  => $maxCap['wrm5'] > 0 ? round(($sumWrm5 / $maxCap['wrm5']) * 100, 2) : 0,
                    'wrm6'  => $maxCap['wrm6'] > 0 ? round(($sumWrm6 / $maxCap['wrm6']) * 100, 2) : 0,
                    'total' => $maxCap['total'] > 0 ? round(($aktualTotal / $maxCap['total']) * 100, 2) : 0,
                    'ppic'  => $sumPpic > 0 ? round(($aktualTotal / $sumPpic) * 100, 2) : 0,
                ],
            ],
        ];
    }

    private function fetchLiveWrmIncoming(Carbon $start, Carbon $end): array
    {
        $startStr = $start->format('Y-m-d');
        $endStr   = $end->format('Y-m-d');

        $sohRows = DB::table('wrm_stock_on_hand as s')
            ->join('wrm_master_barang as br', 's.barang_id', '=', 'br.id')
            ->whereRaw('DATE(s.incoming_date) BETWEEN ? AND ?', [$startStr, $endStr])
            ->selectRaw('DATE(s.incoming_date) as dt, br.nama_barang, SUM(s.qty) as qty_kg')
            ->groupByRaw('DATE(s.incoming_date), br.nama_barang')
            ->get();

        $sohSpbs = DB::table('wrm_stock_on_hand')
            ->whereRaw('DATE(incoming_date) BETWEEN ? AND ?', [$startStr, $endStr])
            ->whereNotNull('no_spb')
            ->distinct()
            ->pluck('no_spb')
            ->all();

        $inboundQuery = DB::table('wrm_stock_inbound as i')
            ->join('wrm_stock_inbound_details as d', 'd.inbound_id', '=', 'i.id')
            ->join('wrm_master_barang as br', 'd.barang_id', '=', 'br.id')
            ->whereRaw('DATE(i.incoming_date) BETWEEN ? AND ?', [$startStr, $endStr]);

        if (!empty($sohSpbs)) {
            $inboundQuery->where(function ($q) use ($sohSpbs) {
                $q->whereNull('i.no_spb')->orWhereNotIn('i.no_spb', $sohSpbs);
            });
        }

        $inboundRows = $inboundQuery
            ->selectRaw('DATE(i.incoming_date) as dt, br.nama_barang, SUM(d.qty) as qty_kg')
            ->groupByRaw('DATE(i.incoming_date), br.nama_barang')
            ->get();

        $merged = [];
        foreach ([$sohRows, $inboundRows] as $dataset) {
            foreach ($dataset as $r) {
                $dt   = (string) $r->dt;
                $item = strtoupper(trim((string) $r->nama_barang));
                $key  = $dt . '|' . $item;
                if (!isset($merged[$key])) {
                    $merged[$key] = ['tanggal' => $dt, 'item_name' => $item, 'qty_kg' => 0.0];
                }
                $merged[$key]['qty_kg'] += (float) $r->qty_kg;
            }
        }

        $result = array_values($merged);
        usort($result, function ($a, $b) {
            $cmp = strcmp($a['tanggal'], $b['tanggal']);
            return $cmp !== 0 ? $cmp : strcmp($a['item_name'], $b['item_name']);
        });

        return $result;
    }

    private function buildSlide11WrmIncoming(Carbon $start, Carbon $end): array
    {
        $rows = $this->fetchLiveWrmIncoming($start, $end);

        if (empty($rows)) {
            $manual = WrmIncomingDaily::whereBetween('tanggal', [$start->format('Y-m-d'), $end->format('Y-m-d')])
                ->orderBy('tanggal')
                ->get();
            $rows = $manual->map(fn ($r) => [
                'tanggal'   => $r->tanggal->format('Y-m-d'),
                'item_name' => strtoupper(trim((string) $r->item_name)),
                'qty_kg'    => (float) $r->qty_kg,
            ])->all();
        }

        if (empty($rows)) {
            $candidates = array_filter([
                DB::table('wrm_stock_on_hand')
                    ->whereRaw('YEAR(incoming_date) BETWEEN 2020 AND 2100')
                    ->selectRaw('MAX(DATE(incoming_date)) as dt')->value('dt'),
                DB::table('wrm_stock_inbound as i')
                    ->join('wrm_stock_inbound_details as d', 'd.inbound_id', '=', 'i.id')
                    ->whereRaw('YEAR(i.incoming_date) BETWEEN 2020 AND 2100')
                    ->selectRaw('MAX(DATE(i.incoming_date)) as dt')->value('dt'),
                WrmIncomingDaily::whereRaw('YEAR(tanggal) BETWEEN 2020 AND 2100')
                    ->selectRaw('MAX(DATE(tanggal)) as dt')->value('dt'),
            ]);

            if (!empty($candidates)) {
                $latestDate = max($candidates);
                $lMon = Carbon::parse($latestDate)->startOfWeek(Carbon::MONDAY);
                $lSat = $lMon->copy()->addDays(5);
                $start = $lMon;

                $rows = $this->fetchLiveWrmIncoming($lMon, $lSat);
                if (empty($rows)) {
                    $manual = WrmIncomingDaily::whereBetween('tanggal', [$lMon->format('Y-m-d'), $lSat->format('Y-m-d')])
                        ->orderBy('tanggal')
                        ->get();
                    $rows = $manual->map(fn ($r) => [
                        'tanggal'   => $r->tanggal->format('Y-m-d'),
                        'item_name' => strtoupper(trim((string) $r->item_name)),
                        'qty_kg'    => (float) $r->qty_kg,
                    ])->all();
                }
            }
        }

        $rowColl    = collect($rows);
        $dates      = $rowColl->pluck('tanggal')->unique()->values()->all();
        $dateLabels = array_map(fn ($d) => Carbon::parse($d)->format('j/M/y'), $dates);
        $items      = $rowColl->pluck('item_name')->unique()->values()->all();

        $dailyTotals = [];
        foreach ($dates as $dt) {
            $dailyTotals[] = round((float) $rowColl->where('tanggal', $dt)->sum('qty_kg'));
        }

        $stackedSeries = [];
        $itemTotalsMap = [];
        foreach ($items as $item) {
            $data = [];
            $sumItem = 0;
            foreach ($dates as $dt) {
                $val = round((float) $rowColl->where('tanggal', $dt)->where('item_name', $item)->sum('qty_kg'));
                $data[] = $val;
                $sumItem += $val;
            }
            $stackedSeries[] = ['name' => $item, 'data' => $data];
            $itemTotalsMap[$item] = $sumItem;
        }
        asort($itemTotalsMap);

        $grandKg     = array_sum($dailyTotals);
        $grandTon    = round($grandKg / 1000);
        $avgTon      = round(($grandKg / 6) / 1000);
        $topItemName = !empty($itemTotalsMap) ? array_key_last($itemTotalsMap) : '-';
        $topItemTon  = !empty($itemTotalsMap) ? round(end($itemTotalsMap) / 1000) : 0;
        $mName       = self::MONTH_FULL_ID[(int) $start->month] ?? $start->format('F');

        return [
            'date_labels'    => $dateLabels,
            'daily_totals'   => $dailyTotals,
            'stacked_series' => $stackedSeries,
            'item_labels'    => array_keys($itemTotalsMap),
            'item_totals'    => array_values($itemTotalsMap),
            'highlights'     => [
                "Total Incoming di W{$start->weekOfMonth} {$mName} Mencapai " . number_format($grandTon, 0, ',', '.') . " Ton dalam 6 Hari Kerja, dengan rata-rata " . number_format($avgTon, 0, ',', '.') . " Ton per hari.",
                "Item Tertinggi ada pada bongkaran " . ucwords(strtolower($topItemName)) . " sebanyak " . number_format($topItemTon, 0, ',', '.') . " Ton.",
            ],
        ];
    }

    private function fetchLiveWrmTransfers(Carbon $start, Carbon $end): array
    {
        $rows = DB::table('wrm_stock_transfers as t')
            ->join('wrm_stock_transfer_details as d', 'd.transfer_id', '=', 't.id')
            ->join('wrm_master_barang as br', 'd.barang_id', '=', 'br.id')
            ->whereRaw('DATE(COALESCE(t.tgl_gi, t.tgl_reservasi)) BETWEEN ? AND ?', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->selectRaw('DATE(COALESCE(t.tgl_gi, t.tgl_reservasi)) as dt, br.nama_barang, COUNT(*) as qty_pallet')
            ->groupByRaw('DATE(COALESCE(t.tgl_gi, t.tgl_reservasi)), br.nama_barang')
            ->orderBy('dt')
            ->orderBy('br.nama_barang')
            ->get();

        return $rows->map(fn ($r) => [
            'tanggal'    => (string) $r->dt,
            'item_name'  => strtoupper(trim((string) $r->nama_barang)),
            'qty_pallet' => (int) $r->qty_pallet,
        ])->all();
    }

    private function buildSlide12WrmTransfer(Carbon $start, Carbon $end): array
    {
        $rows = $this->fetchLiveWrmTransfers($start, $end);

        if (empty($rows)) {
            $manual = WrmTransferDaily::whereBetween('tanggal', [$start->format('Y-m-d'), $end->format('Y-m-d')])
                ->orderBy('tanggal')
                ->get();
            $rows = $manual->map(fn ($r) => [
                'tanggal'    => $r->tanggal->format('Y-m-d'),
                'item_name'  => strtoupper(trim((string) $r->item_name)),
                'qty_pallet' => (int) $r->qty_pallet,
            ])->all();
        }

        if (empty($rows)) {
            $candidates = array_filter([
                DB::table('wrm_stock_transfers')
                    ->whereRaw('YEAR(COALESCE(tgl_gi, tgl_reservasi)) BETWEEN 2020 AND 2100')
                    ->selectRaw('MAX(DATE(COALESCE(tgl_gi, tgl_reservasi))) as dt')->value('dt'),
                WrmTransferDaily::whereRaw('YEAR(tanggal) BETWEEN 2020 AND 2100')
                    ->selectRaw('MAX(DATE(tanggal)) as dt')->value('dt'),
            ]);

            if (!empty($candidates)) {
                $latestDate = max($candidates);
                $lMon = Carbon::parse($latestDate)->startOfWeek(Carbon::MONDAY);
                $lSat = $lMon->copy()->addDays(5);
                $start = $lMon;

                $rows = $this->fetchLiveWrmTransfers($lMon, $lSat);
                if (empty($rows)) {
                    $manual = WrmTransferDaily::whereBetween('tanggal', [$lMon->format('Y-m-d'), $lSat->format('Y-m-d')])
                        ->orderBy('tanggal')
                        ->get();
                    $rows = $manual->map(fn ($r) => [
                        'tanggal'    => $r->tanggal->format('Y-m-d'),
                        'item_name'  => strtoupper(trim((string) $r->item_name)),
                        'qty_pallet' => (int) $r->qty_pallet,
                    ])->all();
                }
            }
        }

        $rowColl    = collect($rows);
        $dates      = $rowColl->pluck('tanggal')->unique()->values()->all();
        $dateLabels = array_map(fn ($d) => Carbon::parse($d)->format('j/M/Y'), $dates);
        $items      = $rowColl->pluck('item_name')->unique()->values()->all();

        $dailyTotals = [];
        foreach ($dates as $dt) {
            $dailyTotals[] = (int) $rowColl->where('tanggal', $dt)->sum('qty_pallet');
        }

        $stackedSeries = [];
        $itemTotalsMap = [];
        foreach ($items as $item) {
            $data = [];
            $sumItem = 0;
            foreach ($dates as $dt) {
                $val = (int) $rowColl->where('tanggal', $dt)->where('item_name', $item)->sum('qty_pallet');
                $data[] = $val;
                $sumItem += $val;
            }
            $stackedSeries[] = ['name' => $item, 'data' => $data];
            $itemTotalsMap[$item] = $sumItem;
        }
        asort($itemTotalsMap);

        $grandPallet = array_sum($dailyTotals);
        $dayCount    = max(1, count($dates));
        $avgPallet   = round($grandPallet / $dayCount);
        $topItemName = !empty($itemTotalsMap) ? array_key_last($itemTotalsMap) : '-';
        $topItemVal  = !empty($itemTotalsMap) ? (int) end($itemTotalsMap) : 0;
        $mName       = self::MONTH_FULL_ID[(int) $start->month] ?? $start->format('F');

        $detailLabels = array_merge(array_keys($itemTotalsMap), ['Grand Total']);
        $detailTotals = array_merge(array_values($itemTotalsMap), [$grandPallet]);

        return [
            'date_labels'    => $dateLabels,
            'daily_totals'   => $dailyTotals,
            'stacked_series' => $stackedSeries,
            'detail_labels'  => $detailLabels,
            'detail_totals'  => $detailTotals,
            'highlights'     => [
                "Total transfer W{$start->weekOfMonth} {$mName} dengan {$dayCount} Hari transfer sebanyak " . number_format($grandPallet, 0, ',', '.') . " pallet dengan rata-rata " . number_format($avgPallet, 0, ',', '.') . " pallet per hari.",
                "Item tertinggi reservasi Produksi ada pada " . ucwords(strtolower($topItemName)) . " sebanyak " . number_format($topItemVal, 0, ',', '.') . " Pallet.",
            ],
        ];
    }

    private function buildSlide13WrmGulaKelapa(int $year): array
    {
        $liveWeeks = DB::table('wrm_stock_transfers as t')
            ->join('wrm_stock_transfer_details as d', 'd.transfer_id', '=', 't.id')
            ->join('wrm_master_barang as br', 'd.barang_id', '=', 'br.id')
            ->where(function ($q) {
                $q->whereIn('br.mid', ['20000812', '20001270'])
                  ->orWhereRaw('UPPER(br.nama_barang) LIKE ?', ['%GULA KELAPA%']);
            })
            ->whereNotNull(DB::raw('COALESCE(t.tgl_gi, t.tgl_reservasi)'))
            ->selectRaw("
                YEARWEEK(COALESCE(t.tgl_gi, t.tgl_reservasi), 3) as yw,
                SUM(CASE WHEN br.mid = '20001270' OR UPPER(br.nama_barang) LIKE '%GRADE B%' THEN COALESCE(d.qty_actual, d.qty_barcode, 0) ELSE 0 END) as gk_b,
                SUM(CASE WHEN br.mid = '20001270' OR UPPER(br.nama_barang) LIKE '%GRADE B%' THEN 0 ELSE COALESCE(d.qty_actual, d.qty_barcode, 0) END) as gk,
                COUNT(DISTINCT DATE(COALESCE(t.tgl_gi, t.tgl_reservasi))) as working_days
            ")
            ->groupByRaw('yw')
            ->get();

        $merged = [];
        foreach (WrmGulaKelapaWeekly::all() as $mr) {
            $k = "{$mr->year}-{$mr->week_number}";
            $merged[$k] = [
                'year'             => (int) $mr->year,
                'week_number'      => (int) $mr->week_number,
                'gula_kelapa_b_kg' => (float) $mr->gula_kelapa_b_kg,
                'gula_kelapa_kg'   => (float) $mr->gula_kelapa_kg,
                'working_days'     => max(1, (int) $mr->working_days),
                'avg_per_day_kg'   => $mr->avg_per_day_kg !== null ? (float) $mr->avg_per_day_kg : null,
            ];
        }

        foreach ($liveWeeks as $lw) {
            $yw = (int) $lw->yw;
            if ($yw <= 0) {
                continue;
            }
            $isoYear = (int) floor($yw / 100);
            $isoWeek = (int) ($yw % 100);
            $k = "{$isoYear}-{$isoWeek}";
            $merged[$k] = [
                'year'             => $isoYear,
                'week_number'      => $isoWeek,
                'gula_kelapa_b_kg' => (float) $lw->gk_b,
                'gula_kelapa_kg'   => (float) $lw->gk,
                'working_days'     => max(1, (int) $lw->working_days),
                'avg_per_day_kg'   => null,
            ];
        }

        $yearFiltered = array_values(array_filter($merged, fn ($r) => $r['year'] === $year));
        $finalList    = !empty($yearFiltered) ? $yearFiltered : array_values($merged);

        usort($finalList, function ($a, $b) {
            return $a['year'] !== $b['year']
                ? ($a['year'] <=> $b['year'])
                : ($a['week_number'] <=> $b['week_number']);
        });

        $finalList = array_slice($finalList, -26);

        $weeks    = [];
        $gkB      = [];
        $gk       = [];
        $total    = [];
        $avgDaily = [];

        foreach ($finalList as $r) {
            $b   = round($r['gula_kelapa_b_kg']);
            $g   = round($r['gula_kelapa_kg']);
            $tot = $b + $g;
            $avg = $r['avg_per_day_kg'] !== null
                ? round($r['avg_per_day_kg'])
                : round($tot / max(1, $r['working_days']));

            $weeks[]    = (string) $r['week_number'];
            $gkB[]      = $b;
            $gk[]       = $g;
            $total[]    = $tot;
            $avgDaily[] = $avg;
        }

        $overallAvg = count($avgDaily) > 0 ? round(array_sum($avgDaily) / count($avgDaily), 2) : 0.0;

        return [
            'weeks'             => $weeks,
            'gula_kelapa_b'     => $gkB,
            'gula_kelapa'       => $gk,
            'total_transfer'    => $total,
            'avg_per_day'       => $avgDaily,
            'avg_last_26_weeks' => $overallAvg,
        ];
    }

    // --- TAB 5: WRM DATA SUSUT GULA (SLIDE 14) ---
    public function wrmSusutList(Request $request)
    {
        $query = WrmSusutMonthly::query();
        if ($request->filled('year') && (int) $request->year > 0) {
            $query->where('year', (int) $request->year);
        }

        $rows = $query->orderByDesc('year')->orderByDesc('month')->orderBy('material_name')->get();

        return response()->json(['status' => true, 'data' => $rows]);
    }

    public function wrmSusutStore(Request $request)
    {
        $v = $request->validate([
            'year'          => 'required|integer|min:2020|max:2100',
            'month'         => 'required|integer|min:1|max:12',
            'material_name' => 'required|string|max:80',
            'qty_susut'     => 'required|numeric|min:0',
            'qty_transfer'  => 'required|numeric|min:0',
        ]);

        $mat = strtoupper(trim($v['material_name']));
        WrmSusutMonthly::updateOrCreate(
            ['year' => (int) $v['year'], 'month' => (int) $v['month'], 'material_name' => $mat],
            [
                'qty_susut'    => (float) $v['qty_susut'],
                'qty_transfer' => (float) $v['qty_transfer'],
                'created_by'   => Auth::id(),
            ]
        );

        return response()->json(['status' => true, 'message' => "Data Susut {$mat} berhasil disimpan."]);
    }

    public function wrmSusutUpdate(Request $request, $id)
    {
        $row = WrmSusutMonthly::findOrFail($id);
        $v = $request->validate([
            'year'          => 'required|integer|min:2020|max:2100',
            'month'         => 'required|integer|min:1|max:12',
            'material_name' => 'required|string|max:80',
            'qty_susut'     => 'required|numeric|min:0',
            'qty_transfer'  => 'required|numeric|min:0',
        ]);

        $row->update([
            'year'          => (int) $v['year'],
            'month'         => (int) $v['month'],
            'material_name' => strtoupper(trim($v['material_name'])),
            'qty_susut'     => (float) $v['qty_susut'],
            'qty_transfer'  => (float) $v['qty_transfer'],
            'created_by'    => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => 'Data Susut berhasil diperbarui.']);
    }

    public function wrmSusutDestroy($id)
    {
        WrmSusutMonthly::findOrFail($id)->delete();

        return response()->json(['status' => true, 'message' => 'Data Susut berhasil dihapus.']);
    }

    private function buildSlide14WrmSusut(int $year): array
    {
        $materials = [
            'GULA KELAPA',
            'GULA KELAPA GRADE B',
            'GULA TEBU',
            'GULA TEBU MALANG',
            'GLUKOSA',
            'FRUKTOSA',
        ];

        $liveRows = DB::table('wrm_stock_transfers as t')
            ->join('wrm_stock_transfer_details as d', 'd.transfer_id', '=', 't.id')
            ->join('wrm_master_barang as br', 'd.barang_id', '=', 'br.id')
            ->whereRaw('YEAR(COALESCE(t.tgl_gi, t.tgl_reservasi)) = ?', [$year])
            ->where(function ($q) use ($materials) {
                $q->whereIn(DB::raw('UPPER(br.nama_barang)'), $materials)
                  ->orWhereIn('br.mid', ['20000812', '20001270', '20000860']);
            })
            ->selectRaw('MONTH(COALESCE(t.tgl_gi, t.tgl_reservasi)) as mo, UPPER(br.nama_barang) as mat, SUM(COALESCE(d.qty_susut_simpan, 0)) as qty_susut, SUM(COALESCE(d.qty_actual, d.qty_barcode, 0)) as qty_transfer')
            ->groupByRaw('mo, mat')
            ->get();

        $liveMap = [];
        foreach ($liveRows as $lr) {
            $mo  = (int) $lr->mo;
            $mat = strtoupper(trim((string) $lr->mat));
            if ($mo >= 1 && $mo <= 12) {
                $liveMap[$mo][$mat] = [
                    'susut'    => (float) $lr->qty_susut,
                    'transfer' => (float) $lr->qty_transfer,
                ];
            }
        }

        // Default Glukosa & Fruktosa transfer from wlq_dailies if not manually overridden
        $wlqMonthly = WlqDaily::whereYear('tanggal', $year)
            ->selectRaw('MONTH(tanggal) as mo, SUM(transfer_glukosa_kg) as tr_gluk, SUM(transfer_hfcs_kg) as tr_fruk')
            ->groupByRaw('mo')
            ->get();

        foreach ($wlqMonthly as $wm) {
            $mo = (int) $wm->mo;
            if ($mo >= 1 && $mo <= 12) {
                if (!isset($liveMap[$mo]['GLUKOSA']) && (float) $wm->tr_gluk > 0) {
                    $liveMap[$mo]['GLUKOSA'] = ['susut' => 0.0, 'transfer' => (float) $wm->tr_gluk];
                }
                if (!isset($liveMap[$mo]['FRUKTOSA']) && (float) $wm->tr_fruk > 0) {
                    $liveMap[$mo]['FRUKTOSA'] = ['susut' => 0.0, 'transfer' => (float) $wm->tr_fruk];
                }
            }
        }

        $manualRows = WrmSusutMonthly::where('year', $year)->get();
        $manualMap  = [];
        $susutWcp   = 0.0;

        foreach ($manualRows as $mr) {
            $mat = strtoupper(trim((string) $mr->material_name));
            if ($mat === 'SUSUT WCP') {
                $susutWcp += (float) $mr->qty_susut;
                continue;
            }
            $manualMap[(int) $mr->month][$mat] = [
                'susut'    => (float) $mr->qty_susut,
                'transfer' => (float) $mr->qty_transfer,
            ];
        }

        $matTotals     = [];
        foreach ($materials as $m) {
            $matTotals[$m] = ['susut' => 0.0, 'transfer' => 0.0];
        }
        $monthTotals   = [];
        for ($mo = 1; $mo <= 12; $mo++) {
            $monthTotals[$mo] = ['susut' => 0.0, 'transfer' => 0.0];
            foreach ($materials as $m) {
                $entry = $manualMap[$mo][$m] ?? $liveMap[$mo][$m] ?? ['susut' => 0.0, 'transfer' => 0.0];
                $matTotals[$m]['susut']       += $entry['susut'];
                $matTotals[$m]['transfer']    += $entry['transfer'];
                $monthTotals[$mo]['susut']    += $entry['susut'];
                $monthTotals[$mo]['transfer'] += $entry['transfer'];
            }
        }

        $tableRows = [];
        $ytdSusut  = 0.0;
        $ytdTrf    = 0.0;
        foreach ($materials as $m) {
            $s   = round($matTotals[$m]['susut']);
            $t   = round($matTotals[$m]['transfer']);
            $pct = $t > 0 ? round(($s / $t) * 100, 3) : 0.0;
            $tableRows[] = [
                'material'     => $m,
                'qty_susut'    => $s,
                'qty_transfer' => $t,
                'pct_susut'    => $pct,
            ];
            $ytdSusut += $s;
            $ytdTrf   += $t;
        }

        $ytdPct       = $ytdTrf > 0 ? round(($ytdSusut / $ytdTrf) * 100, 3) : 0.0;
        $wcpRounded   = round($susutWcp);
        $incWasteS    = $ytdSusut + $wcpRounded;
        $incWastePct  = $ytdTrf > 0 ? round(($incWasteS / $ytdTrf) * 100, 3) : 0.0;
        $selisihPct   = round($incWastePct - $ytdPct, 3);

        $monthlyLabels = [];
        $monthlySusut  = [];
        $monthlyPct    = [];
        for ($mo = 1; $mo <= 12; $mo++) {
            $monthlyLabels[] = str_pad((string) $mo, 2, '0', STR_PAD_LEFT);
            $ms = round($monthTotals[$mo]['susut']);
            $mt = round($monthTotals[$mo]['transfer']);
            $monthlySusut[] = $mt > 0 || $ms > 0 ? $ms : 0;
            $monthlyPct[]   = $mt > 0 ? round(($ms / $mt) * 100, 3) : null;
        }
        $monthlyLabels[] = 'YTD';
        $monthlySusut[]  = $ytdSusut;
        $monthlyPct[]    = $ytdPct;

        $detailLabels = array_merge($materials, ["YTD {$year}"]);
        $detailSusut  = array_merge(array_column($tableRows, 'qty_susut'), [$ytdSusut]);
        $detailPct    = array_merge(array_column($tableRows, 'pct_susut'), [$ytdPct]);

        return [
            'year'       => $year,
            'table_rows' => $tableRows,
            'ytd'        => ['qty_susut' => $ytdSusut, 'qty_transfer' => $ytdTrf, 'pct_susut' => $ytdPct],
            'susut_wcp'  => $wcpRounded,
            'inc_waste'  => ['qty_susut' => $incWasteS, 'qty_transfer' => $ytdTrf, 'pct_susut' => $incWastePct],
            'selisih_pct' => $selisihPct,
            'monthly_chart' => [
                'labels'    => $monthlyLabels,
                'qty_susut' => $monthlySusut,
                'pct_susut' => $monthlyPct,
            ],
            'detail_chart' => [
                'labels'    => $detailLabels,
                'qty_susut' => $detailSusut,
                'pct_susut' => $detailPct,
            ],
        ];
    }

    /* =========================================================================
     * WLQ REPORT MANAGEMENT (SLIDE 15: GLUKOSA & FRUKTOSA)
     * ========================================================================= */
    public function wlqManage()
    {
        $defaultYear = (int) date('Y');
        $defaultWeek = Carbon::now()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');

        return view('weekly_report.wlq_manage', compact('defaultYear', 'defaultWeek'));
    }

    public function wlqStockList()
    {
        $rows = WlqStockWeekly::orderByDesc('week_start')->get();

        return response()->json(['status' => true, 'data' => $rows]);
    }

    public function wlqStockStore(Request $request)
    {
        $v = $request->validate([
            'week_start'         => 'required|date',
            'glukosa_max_ton'    => 'required|numeric|min:1',
            'glukosa_aktual_kg'  => 'required|numeric|min:0',
            'glukosa_sap_kg'     => 'required|numeric|min:0',
            'glukosa_hmi_kg'     => 'required|numeric|min:0',
            'fruktosa_max_ton'   => 'required|numeric|min:1',
            'fruktosa_aktual_kg' => 'required|numeric|min:0',
            'fruktosa_sap_kg'    => 'required|numeric|min:0',
            'fruktosa_hmi_kg'    => 'required|numeric|min:0',
            'note'               => 'nullable|string',
        ]);

        $monday = Carbon::parse($v['week_start'])->startOfWeek(Carbon::MONDAY)->format('Y-m-d');

        WlqStockWeekly::updateOrCreate(
            ['week_start' => $monday],
            [
                'glukosa_max_ton'    => (float) $v['glukosa_max_ton'],
                'glukosa_aktual_kg'  => (float) $v['glukosa_aktual_kg'],
                'glukosa_sap_kg'     => (float) $v['glukosa_sap_kg'],
                'glukosa_hmi_kg'     => (float) $v['glukosa_hmi_kg'],
                'fruktosa_max_ton'   => (float) $v['fruktosa_max_ton'],
                'fruktosa_aktual_kg' => (float) $v['fruktosa_aktual_kg'],
                'fruktosa_sap_kg'    => (float) $v['fruktosa_sap_kg'],
                'fruktosa_hmi_kg'    => (float) $v['fruktosa_hmi_kg'],
                'note'               => $v['note'] ?? null,
                'created_by'         => Auth::id(),
            ]
        );

        return response()->json(['status' => true, 'message' => "Stock Tanki WLQ week {$monday} berhasil disimpan."]);
    }

    public function wlqStockUpdate(Request $request, $id)
    {
        $row = WlqStockWeekly::findOrFail($id);
        $v = $request->validate([
            'week_start'         => 'required|date',
            'glukosa_max_ton'    => 'required|numeric|min:1',
            'glukosa_aktual_kg'  => 'required|numeric|min:0',
            'glukosa_sap_kg'     => 'required|numeric|min:0',
            'glukosa_hmi_kg'     => 'required|numeric|min:0',
            'fruktosa_max_ton'   => 'required|numeric|min:1',
            'fruktosa_aktual_kg' => 'required|numeric|min:0',
            'fruktosa_sap_kg'    => 'required|numeric|min:0',
            'fruktosa_hmi_kg'    => 'required|numeric|min:0',
            'note'               => 'nullable|string',
        ]);

        $monday = Carbon::parse($v['week_start'])->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
        $row->update([
            'week_start'         => $monday,
            'glukosa_max_ton'    => (float) $v['glukosa_max_ton'],
            'glukosa_aktual_kg'  => (float) $v['glukosa_aktual_kg'],
            'glukosa_sap_kg'     => (float) $v['glukosa_sap_kg'],
            'glukosa_hmi_kg'     => (float) $v['glukosa_hmi_kg'],
            'fruktosa_max_ton'   => (float) $v['fruktosa_max_ton'],
            'fruktosa_aktual_kg' => (float) $v['fruktosa_aktual_kg'],
            'fruktosa_sap_kg'    => (float) $v['fruktosa_sap_kg'],
            'fruktosa_hmi_kg'    => (float) $v['fruktosa_hmi_kg'],
            'note'               => $v['note'] ?? null,
            'created_by'         => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => 'Stock Tanki WLQ berhasil diperbarui.']);
    }

    public function wlqStockDestroy($id)
    {
        WlqStockWeekly::findOrFail($id)->delete();

        return response()->json(['status' => true, 'message' => 'Stock Tanki WLQ berhasil dihapus.']);
    }

    public function wlqDailyList(Request $request)
    {
        $query = WlqDaily::query();
        $this->applyDailyDateFilters($query, $request);
        $paginator = $query->orderByDesc('tanggal')->paginate(30);

        return response()->json([
            'status' => true,
            'data'   => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    public function wlqDailyStore(Request $request)
    {
        $v = $request->validate([
            'tanggal'             => 'required|date',
            'transfer_glukosa_kg' => 'required|numeric|min:0',
            'transfer_hfcs_kg'    => 'required|numeric|min:0',
            'incoming_glukosa_kg' => 'required|numeric|min:0',
            'incoming_hfcs_kg'    => 'required|numeric|min:0',
        ]);

        $dt = Carbon::parse($v['tanggal'])->format('Y-m-d');
        WlqDaily::updateOrCreate(
            ['tanggal' => $dt],
            [
                'transfer_glukosa_kg' => (float) $v['transfer_glukosa_kg'],
                'transfer_hfcs_kg'    => (float) $v['transfer_hfcs_kg'],
                'incoming_glukosa_kg' => (float) $v['incoming_glukosa_kg'],
                'incoming_hfcs_kg'    => (float) $v['incoming_hfcs_kg'],
                'created_by'          => Auth::id(),
            ]
        );

        return response()->json(['status' => true, 'message' => "Data Harian WLQ ({$dt}) berhasil disimpan."]);
    }

    public function wlqDailyUpdate(Request $request, $id)
    {
        $row = WlqDaily::findOrFail($id);
        $v = $request->validate([
            'tanggal'             => 'required|date',
            'transfer_glukosa_kg' => 'required|numeric|min:0',
            'transfer_hfcs_kg'    => 'required|numeric|min:0',
            'incoming_glukosa_kg' => 'required|numeric|min:0',
            'incoming_hfcs_kg'    => 'required|numeric|min:0',
        ]);

        $row->update([
            'tanggal'             => Carbon::parse($v['tanggal'])->format('Y-m-d'),
            'transfer_glukosa_kg' => (float) $v['transfer_glukosa_kg'],
            'transfer_hfcs_kg'    => (float) $v['transfer_hfcs_kg'],
            'incoming_glukosa_kg' => (float) $v['incoming_glukosa_kg'],
            'incoming_hfcs_kg'    => (float) $v['incoming_hfcs_kg'],
            'created_by'          => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => 'Data Harian WLQ berhasil diperbarui.']);
    }

    public function wlqDailyDestroy($id)
    {
        WlqDaily::findOrFail($id)->delete();

        return response()->json(['status' => true, 'message' => 'Data Harian WLQ berhasil dihapus.']);
    }

    private function buildSlide15Wlq(Carbon $weekMonday, Carbon $start, Carbon $end): array
    {
        $stock = WlqStockWeekly::whereDate('week_start', '<=', $weekMonday->format('Y-m-d'))
            ->orderByDesc('week_start')
            ->first();
        if (!$stock) {
            $stock = WlqStockWeekly::orderByDesc('week_start')->first();
        }

        $calcTank = function (float $maxTon, float $aktualKg, float $sapKg, float $hmiKg): array {
            $isiTon   = round($aktualKg / 1000, 1);
            $spaceTon = max(0, round($maxTon - $isiTon, 1));
            $isiPct   = $maxTon > 0 ? round(($isiTon / $maxTon) * 100, 1) : 0.0;
            $spacePct = $maxTon > 0 ? round(max(0, 100 - $isiPct), 1) : 0.0;
            $diffSap  = round($aktualKg - $sapKg);
            $pctDiff  = $sapKg > 0 ? round((($aktualKg - $sapKg) / $sapKg) * 100, 2) : 0.0;

            return [
                'max_ton'      => $maxTon,
                'aktual_kg'    => round($aktualKg),
                'sap_kg'       => round($sapKg),
                'hmi_kg'       => round($hmiKg),
                'isi_ton'      => $isiTon,
                'space_ton'    => $spaceTon,
                'isi_pct'      => $isiPct,
                'space_pct'    => $spacePct,
                'diff_sap'     => $diffSap,
                'pct_diff_sap' => $pctDiff,
            ];
        };

        $glukosa = $calcTank(
            (float) ($stock->glukosa_max_ton ?? 540),
            (float) ($stock->glukosa_aktual_kg ?? 0),
            (float) ($stock->glukosa_sap_kg ?? 0),
            (float) ($stock->glukosa_hmi_kg ?? 0)
        );
        $fruktosa = $calcTank(
            (float) ($stock->fruktosa_max_ton ?? 1200),
            (float) ($stock->fruktosa_aktual_kg ?? 0),
            (float) ($stock->fruktosa_sap_kg ?? 0),
            (float) ($stock->fruktosa_hmi_kg ?? 0)
        );

        $dailyRows = WlqDaily::whereBetween('tanggal', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->orderBy('tanggal')
            ->get();

        if ($dailyRows->isEmpty()) {
            $latestDaily = WlqDaily::max('tanggal');
            if ($latestDaily) {
                $lMon = Carbon::parse($latestDaily)->startOfWeek(Carbon::MONDAY);
                $lSat = $lMon->copy()->addDays(5);
                $dailyRows = WlqDaily::whereBetween('tanggal', [$lMon->format('Y-m-d'), $lSat->format('Y-m-d')])
                    ->orderBy('tanggal')
                    ->get();
            }
        }

        $dateLabels = [];
        $trGluk     = [];
        $trHfcs     = [];
        $inGluk     = [];
        $inHfcs     = [];
        foreach ($dailyRows as $dr) {
            $dateLabels[] = $dr->tanggal->format('j-M-Y');
            $trGluk[]     = round((float) $dr->transfer_glukosa_kg);
            $trHfcs[]     = round((float) $dr->transfer_hfcs_kg);
            $inGluk[]     = round((float) $dr->incoming_glukosa_kg);
            $inHfcs[]     = round((float) $dr->incoming_hfcs_kg);
        }

        $notes = [];
        if ($stock && !empty($stock->note)) {
            foreach (preg_split('/\r\n|\r|\n/', trim((string) $stock->note)) as $line) {
                $clean = ltrim(trim($line), "-•* \t");
                if ($clean !== '') {
                    $notes[] = $clean;
                }
            }
        }

        return [
            'glukosa'          => $glukosa,
            'fruktosa'         => $fruktosa,
            'date_labels'      => $dateLabels,
            'transfer_glukosa' => $trGluk,
            'transfer_hfcs'    => $trHfcs,
            'incoming_glukosa' => $inGluk,
            'incoming_hfcs'    => $inHfcs,
            'notes'            => $notes,
        ];
    }

    /* =========================================================================
     * WSP STOCK BATUBARA REPORT (SLIDE 16)
     * ========================================================================= */
    private function getLiveWspBatubaraSoh(): array
    {
        $row = DB::table('wsp_stock_on_hand as s')
            ->join('wsp_barang as b', 's.barang_id', '=', 'b.id')
            ->where('b.mid_barang', '80000013')
            ->select('s.qty_soh', 's.last_update')
            ->orderByDesc('s.id')
            ->first();

        return [
            'qty_soh'     => (float) ($row->qty_soh ?? 0),
            'last_update' => $row->last_update ?? null,
        ];
    }

    public function wspBatubaraManage()
    {
        $defaultYear = (int) date('Y');
        $wspSoh      = $this->getLiveWspBatubaraSoh();

        return view('weekly_report.wsp_batubara_manage', compact('defaultYear', 'wspSoh'));
    }

    public function wspBatubaraList(Request $request)
    {
        $query = WspBatubaraDaily::query();
        $this->applyDailyDateFilters($query, $request);
        $paginator = $query->orderByDesc('tanggal')->paginate(30);

        return response()->json([
            'status' => true,
            'data'   => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    public function wspBatubaraStore(Request $request)
    {
        $v = $request->validate([
            'tanggal'         => 'required|date',
            'qty'             => 'required|numeric|min:0',
            'cancel_qty'      => 'required|numeric|min:0',
            'total_reservasi' => 'nullable|numeric|min:0',
            'stock_on_hand'   => 'nullable|numeric|min:0',
        ]);

        $dt     = Carbon::parse($v['tanggal'])->format('Y-m-d');
        $qty    = (float) $v['qty'];
        $cancel = (float) $v['cancel_qty'];
        $tot    = $request->filled('total_reservasi')
            ? (float) $v['total_reservasi']
            : max(0.0, $qty - $cancel);

        $soh = $request->filled('stock_on_hand') ? (float) $v['stock_on_hand'] : null;
        if ($soh === null && $dt === now()->toDateString()) {
            $live = $this->getLiveWspBatubaraSoh();
            $soh  = $live['qty_soh'] > 0 ? $live['qty_soh'] : null;
        }

        WspBatubaraDaily::updateOrCreate(
            ['tanggal' => $dt],
            [
                'qty'             => $qty,
                'cancel_qty'      => $cancel,
                'total_reservasi' => $tot,
                'stock_on_hand'   => $soh,
                'created_by'      => Auth::id(),
            ]
        );

        return response()->json(['status' => true, 'message' => "Data Batubara tanggal {$dt} berhasil disimpan."]);
    }

    public function wspBatubaraUpdate(Request $request, $id)
    {
        $row = WspBatubaraDaily::findOrFail($id);
        $v = $request->validate([
            'tanggal'         => 'required|date',
            'qty'             => 'required|numeric|min:0',
            'cancel_qty'      => 'required|numeric|min:0',
            'total_reservasi' => 'nullable|numeric|min:0',
            'stock_on_hand'   => 'nullable|numeric|min:0',
        ]);

        $qty    = (float) $v['qty'];
        $cancel = (float) $v['cancel_qty'];
        $tot    = $request->filled('total_reservasi')
            ? (float) $v['total_reservasi']
            : max(0.0, $qty - $cancel);

        $row->update([
            'tanggal'         => Carbon::parse($v['tanggal'])->format('Y-m-d'),
            'qty'             => $qty,
            'cancel_qty'      => $cancel,
            'total_reservasi' => $tot,
            'stock_on_hand'   => $request->filled('stock_on_hand') ? (float) $v['stock_on_hand'] : null,
            'created_by'      => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => 'Data Batubara berhasil diperbarui.']);
    }

    public function wspBatubaraDestroy($id)
    {
        WspBatubaraDaily::findOrFail($id)->delete();

        return response()->json(['status' => true, 'message' => 'Data Batubara berhasil dihapus.']);
    }

    public function wspBatubaraSyncSoh()
    {
        $live  = $this->getLiveWspBatubaraSoh();
        $today = now()->toDateString();

        $existing = WspBatubaraDaily::whereDate('tanggal', $today)->first();
        if ($existing) {
            $existing->update([
                'stock_on_hand' => $live['qty_soh'],
                'created_by'    => Auth::id(),
            ]);
        } else {
            WspBatubaraDaily::create([
                'tanggal'         => $today,
                'qty'             => 0,
                'cancel_qty'      => 0,
                'total_reservasi' => 0,
                'stock_on_hand'   => $live['qty_soh'],
                'created_by'      => Auth::id(),
            ]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'SOH Batubara hari ini (' . number_format($live['qty_soh'], 0, ',', '.') . ' Ton) berhasil direkam dari WSP.',
        ]);
    }

    private function buildSlide16WspBatubara(int $year, Carbon $start, Carbon $end): array
    {
        $monthlyAgg = WspBatubaraDaily::whereYear('tanggal', $year)
            ->selectRaw('MONTH(tanggal) as mo, SUM(total_reservasi) as total_res')
            ->groupByRaw('mo')
            ->pluck('total_res', 'mo')
            ->all();

        $monthlyLabels = [];
        $monthlyValues = [];
        for ($mo = 1; $mo <= 12; $mo++) {
            $monthlyLabels[] = self::MONTH_LABELS_ID[$mo] ?? (string) $mo;
            $val = isset($monthlyAgg[$mo]) ? round((float) $monthlyAgg[$mo]) : 0;
            $monthlyValues[] = $val > 0 ? $val : null;
        }

        $dailyRows = WspBatubaraDaily::whereBetween('tanggal', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->where('total_reservasi', '>', 0)
            ->orderBy('tanggal')
            ->get();

        if ($dailyRows->isEmpty()) {
            $latestDate = WspBatubaraDaily::where('total_reservasi', '>', 0)->max('tanggal');
            if ($latestDate) {
                $lMon = Carbon::parse($latestDate)->startOfWeek(Carbon::MONDAY);
                $lSat = $lMon->copy()->addDays(5);
                $dailyRows = WspBatubaraDaily::whereBetween('tanggal', [$lMon->format('Y-m-d'), $lSat->format('Y-m-d')])
                    ->where('total_reservasi', '>', 0)
                    ->orderBy('tanggal')
                    ->get();
            }
        }

        $dailyLabels = [];
        $dailyValues = [];
        foreach ($dailyRows as $dr) {
            $dailyLabels[] = $dr->tanggal->format('d');
            $dailyValues[] = round((float) $dr->total_reservasi);
        }

        $latestSohRow = WspBatubaraDaily::whereNotNull('stock_on_hand')
            ->whereDate('tanggal', '<=', $end->format('Y-m-d'))
            ->orderByDesc('tanggal')
            ->first();
        if (!$latestSohRow) {
            $latestSohRow = WspBatubaraDaily::whereNotNull('stock_on_hand')->orderByDesc('tanggal')->first();
        }

        if ($latestSohRow) {
            $stockOnHand = round((float) $latestSohRow->stock_on_hand);
            $stockDate   = Carbon::parse($latestSohRow->tanggal);
        } else {
            $live        = $this->getLiveWspBatubaraSoh();
            $stockOnHand = round($live['qty_soh']);
            $stockDate   = !empty($live['last_update']) ? Carbon::parse($live['last_update']) : now();
        }

        $avgReservasi = !empty($dailyValues) ? (int) round(array_sum($dailyValues) / count($dailyValues)) : 0;
        $xdays        = $avgReservasi > 0 ? (int) round($stockOnHand / $avgReservasi) : 0;

        $fmtDateId = function (Carbon $dt): string {
            $m = self::MONTH_FULL_ID[(int) $dt->month] ?? $dt->format('F');
            return $dt->format('d') . ' ' . $m . ' ' . $dt->year;
        };

        $stockDateLabel = $fmtDateId($stockDate);
        $cukupSampai    = $xdays > 0 ? $fmtDateId($stockDate->copy()->addDays($xdays)) : '-';

        return [
            'monthly_labels'   => $monthlyLabels,
            'monthly_values'   => $monthlyValues,
            'daily_labels'     => $dailyLabels,
            'daily_values'     => $dailyValues,
            'stock_on_hand'    => $stockOnHand,
            'stock_date_label' => $stockDateLabel,
            'avg_reservasi'    => $avgReservasi,
            'xdays'            => $xdays,
            'cukup_sampai'     => $cukupSampai,
        ];
    }

    /* =========================================================================
     * WSP STOCK SOLAR REPORT (SLIDE 17)
     * ========================================================================= */
    public function wspSolarList(Request $request)
    {
        $query = WspSolarDaily::query();
        $this->applyDailyDateFilters($query, $request);
        $paginator = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate(30);

        return response()->json([
            'status' => true,
            'data'   => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    public function wspSolarStore(Request $request)
    {
        $v = $request->validate([
            'tanggal'       => 'required|date',
            'unit_name'     => 'required|string|max:80',
            'qty_liter'     => 'required|numeric|min:0',
            'stock_on_hand' => 'nullable|numeric|min:0',
            'catatan'       => 'nullable|string|max:255',
        ]);

        $dt   = Carbon::parse($v['tanggal'])->format('Y-m-d');
        $unit = strtoupper(trim($v['unit_name'])) ?: 'LOADER';

        WspSolarDaily::create([
            'tanggal'       => $dt,
            'unit_name'     => $unit,
            'qty_liter'     => (float) $v['qty_liter'],
            'stock_on_hand' => $request->filled('stock_on_hand') ? (float) $v['stock_on_hand'] : null,
            'catatan'       => $v['catatan'] ?? null,
            'created_by'    => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => "Pemakaian Solar {$unit} ({$dt}) berhasil disimpan."]);
    }

    public function wspSolarUpdate(Request $request, $id)
    {
        $row = WspSolarDaily::findOrFail($id);
        $v = $request->validate([
            'tanggal'       => 'required|date',
            'unit_name'     => 'required|string|max:80',
            'qty_liter'     => 'required|numeric|min:0',
            'stock_on_hand' => 'nullable|numeric|min:0',
            'catatan'       => 'nullable|string|max:255',
        ]);

        $row->update([
            'tanggal'       => Carbon::parse($v['tanggal'])->format('Y-m-d'),
            'unit_name'     => strtoupper(trim($v['unit_name'])) ?: 'LOADER',
            'qty_liter'     => (float) $v['qty_liter'],
            'stock_on_hand' => $request->filled('stock_on_hand') ? (float) $v['stock_on_hand'] : null,
            'catatan'       => $v['catatan'] ?? null,
            'created_by'    => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => 'Data pemakaian Solar berhasil diperbarui.']);
    }

    public function wspSolarDestroy($id)
    {
        WspSolarDaily::findOrFail($id)->delete();

        return response()->json(['status' => true, 'message' => 'Data pemakaian Solar berhasil dihapus.']);
    }

    private function buildSlide17WspSolar(int $year, Carbon $start, Carbon $end): array
    {
        $allYearRows = WspSolarDaily::whereYear('tanggal', $year)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        if ($allYearRows->isEmpty()) {
            $allYearRows = WspSolarDaily::orderBy('tanggal')->orderBy('id')->get();
        }

        $weekBuckets = [];
        foreach ($allYearRows as $r) {
            $mon = $r->tanggal->copy()->startOfWeek(Carbon::MONDAY);
            $k   = $mon->format('Y-m-d');
            if (!isset($weekBuckets[$k])) {
                $mShort = strtoupper(self::MONTH_LABELS_ID[(int) $mon->month] ?? $mon->format('M'));
                $weekBuckets[$k] = [
                    'monday'    => $mon,
                    'label'     => "W{$mon->weekOfMonth} ({$mShort})",
                    'qty_liter' => 0.0,
                    'tx_count'  => 0,
                ];
            }
            $weekBuckets[$k]['qty_liter'] += (float) $r->qty_liter;
            $weekBuckets[$k]['tx_count']++;
        }

        ksort($weekBuckets);
        $recentWeeks = array_slice(array_values($weekBuckets), -18);

        $weeklyLabels  = [];
        $weeklyLiters  = [];
        $weeklyTxCount = [];
        foreach ($recentWeeks as $wb) {
            $weeklyLabels[]  = $wb['label'];
            $weeklyLiters[]  = round($wb['qty_liter']);
            $weeklyTxCount[] = (int) $wb['tx_count'];
        }

        // Usage MHE pie chart: active week, fallback to latest week with data
        $activeRows = WspSolarDaily::whereBetween('tanggal', [$start->format('Y-m-d'), $end->format('Y-m-d')])->get();
        $usageRefStart = $start->copy();
        if ($activeRows->isEmpty()) {
            $latestSolarDate = WspSolarDaily::where('qty_liter', '>', 0)->max('tanggal');
            if ($latestSolarDate) {
                $lMon = Carbon::parse($latestSolarDate)->startOfWeek(Carbon::MONDAY);
                $lSat = $lMon->copy()->addDays(5);
                $activeRows    = WspSolarDaily::whereBetween('tanggal', [$lMon->format('Y-m-d'), $lSat->format('Y-m-d')])->get();
                $usageRefStart = $lMon;
            }
        }

        $usageMap = [];
        foreach ($activeRows as $ar) {
            $u = strtoupper(trim((string) $ar->unit_name)) ?: 'LOADER';
            $usageMap[$u] = ($usageMap[$u] ?? 0.0) + (float) $ar->qty_liter;
        }
        arsort($usageMap);

        $usageLabels = array_keys($usageMap);
        $usageValues = array_map(fn ($v) => round((float) $v), array_values($usageMap));

        // Highlights
        $latestSohRow = WspSolarDaily::whereNotNull('stock_on_hand')
            ->whereDate('tanggal', '<=', $end->format('Y-m-d'))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();
        if (!$latestSohRow) {
            $latestSohRow = WspSolarDaily::whereNotNull('stock_on_hand')->orderByDesc('tanggal')->orderByDesc('id')->first();
        }

        $sohVal       = $latestSohRow ? round((float) $latestSohRow->stock_on_hand) : 0;
        $sohDate      = $latestSohRow ? Carbon::parse($latestSohRow->tanggal) : null;
        $sohDateStr   = $sohDate ? $sohDate->format('d.m.Y') : '-';

        $prevSohRow = WspSolarDaily::whereNotNull('stock_on_hand')
            ->whereDate('tanggal', '<', $start->format('Y-m-d'))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();
        $prevSohVal = $prevSohRow ? round((float) $prevSohRow->stock_on_hand) : null;

        $h1 = "SOH Solar " . number_format($sohVal, 0, ',', '.') . " liter per {$sohDateStr}"
            . ($prevSohVal !== null ? " (Last week = " . number_format($prevSohVal, 0, ',', '.') . " L)" : '');

        $activeLiter = round((float) $activeRows->sum('qty_liter'));
        $activeMonth = self::MONTH_FULL_ID[(int) $usageRefStart->month] ?? $usageRefStart->format('F');
        $unitListStr = !empty($usageLabels) ? strtolower(implode(', ', $usageLabels)) : 'loader';
        $h2 = "Pemakaian solar di W{$usageRefStart->weekOfMonth} {$activeMonth} " . number_format($activeLiter, 0, ',', '.') . " liter untuk keperluan {$unitListStr}";

        $totalRecentLiter = array_sum($weeklyLiters);
        $avgPerDay        = count($weeklyLiters) > 0 ? ($totalRecentLiter / (count($weeklyLiters) * 6)) : 0.0;
        $daysLeft         = ($sohVal > 0 && $avgPerDay > 0) ? (int) round($sohVal / $avgPerDay) : 0;
        if ($sohDate && $daysLeft > 0) {
            $estDate = $sohDate->copy()->addDays($daysLeft);
            $estM    = self::MONTH_FULL_ID[(int) $estDate->month] ?? $estDate->format('F');
            $h3      = "Stock solar cukup sampai {$estDate->day} {$estM} {$estDate->year}";
        } else {
            $h3 = "Stock solar cukup sampai -";
        }

        return [
            'weekly_labels'   => $weeklyLabels,
            'weekly_liter'    => $weeklyLiters,
            'weekly_tx_count' => $weeklyTxCount,
            'usage_labels'    => $usageLabels,
            'usage_values'    => $usageValues,
            'soh_liter'       => $sohVal,
            'highlights'      => [$h1, $h2, $h3],
        ];
    }

    /* =========================================================================
     * CRUD WSP OUTSTANDING PO IMPORT (Slide 18)
     * ========================================================================= */

    public function wspPoImportList(Request $request)
    {
        $query = WspPoImport::query();
        $status = $request->input('status');
        if (in_array($status, ['open', 'closed'], true)) {
            $query->where('status', $status);
        }

        $rows = $query->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function ($r) {
                return [
                    'id'                => $r->id,
                    'no_po'             => $r->no_po,
                    'mid'               => $r->mid,
                    'deskripsi'         => $r->deskripsi,
                    'qty'               => (float) $r->qty,
                    'uom'               => $r->uom ?: 'PCS',
                    'no_pr'             => $r->no_pr,
                    'pr_date_ymd'       => $r->pr_date ? $r->pr_date->format('Y-m-d') : '',
                    'pr_date_formatted' => $r->pr_date ? $r->pr_date->format('d.m.Y') : '-',
                    'penjelasan'        => $r->penjelasan ?? '',
                    'image_path'        => $r->image_path,
                    'image_url'         => $r->image_path ? asset($r->image_path) : null,
                    'status'            => $r->status ?: 'open',
                    'sort_order'        => (int) $r->sort_order,
                ];
            });

        return response()->json(['status' => true, 'data' => $rows]);
    }

    private function findWspBarangByMid(string $mid): ?BarangModel
    {
        $cleanMid = trim($mid);
        if ($cleanMid === '') {
            return null;
        }
        $barang = BarangModel::where('mid_barang', $cleanMid)->first();
        if (!$barang) {
            $barang = BarangModel::withTrashed()->where('mid_barang', $cleanMid)->first();
        }
        return $barang;
    }

    public function wspPoImportLookupMid(Request $request)
    {
        $mid = trim((string) $request->input('mid', ''));
        if ($mid === '') {
            return response()->json(['status' => true, 'found' => false, 'data' => null]);
        }

        $barang = $this->findWspBarangByMid($mid);
        if (!$barang) {
            return response()->json(['status' => true, 'found' => false, 'data' => null]);
        }

        return response()->json([
            'status' => true,
            'found'  => true,
            'data'   => [
                'mid_barang'  => $barang->mid_barang,
                'nama_barang' => $barang->nama_barang,
                'uom'         => $barang->uom ?: 'PCS',
            ],
        ]);
    }

    public function wspPoImportStore(Request $request)
    {
        $request->validate([
            'no_po'      => 'required|string|max:60',
            'mid'        => 'required|string|max:40',
            'deskripsi'  => 'nullable|string|max:255',
            'qty'        => 'required|numeric|min:0',
            'uom'        => 'nullable|string|max:20',
            'no_pr'      => 'nullable|string|max:60',
            'pr_date'    => 'nullable|date',
            'penjelasan' => 'nullable|string|max:4000',
            'status'     => 'nullable|in:open,closed',
            'sort_order' => 'nullable|integer|min:0',
            'image'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $cleanMid = trim($request->mid);
        $barang   = $this->findWspBarangByMid($cleanMid);
        if ($barang) {
            $deskripsi = trim((string) $barang->nama_barang);
            $uom       = strtoupper(trim((string) ($barang->uom ?: 'PCS')));
        } else {
            $deskripsi = trim((string) $request->deskripsi);
            if ($deskripsi === '') {
                return response()->json([
                    'status'  => false,
                    'message' => 'MID tidak ditemukan di Master Barang WSP. Mohon isi Deskripsi secara manual.',
                ], 422);
            }
            $uom = strtoupper(trim((string) ($request->uom ?: 'PCS')));
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $this->savePoImportImage($request->file('image'));
        }

        WspPoImport::create([
            'no_po'      => trim($request->no_po),
            'mid'        => $cleanMid,
            'deskripsi'  => $deskripsi,
            'qty'        => (float) $request->qty,
            'uom'        => $uom,
            'no_pr'      => $request->filled('no_pr') ? trim($request->no_pr) : null,
            'pr_date'    => $request->filled('pr_date') ? $request->pr_date : null,
            'penjelasan' => $request->penjelasan,
            'image_path' => $imagePath,
            'status'     => $request->input('status', 'open'),
            'sort_order' => (int) $request->input('sort_order', 0),
            'created_by' => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => 'Data Outstanding PO Import berhasil ditambahkan.']);
    }

    public function wspPoImportUpdate(Request $request, $id)
    {
        $row = WspPoImport::findOrFail($id);

        $request->validate([
            'no_po'        => 'required|string|max:60',
            'mid'          => 'required|string|max:40',
            'deskripsi'    => 'nullable|string|max:255',
            'qty'          => 'required|numeric|min:0',
            'uom'          => 'nullable|string|max:20',
            'no_pr'        => 'nullable|string|max:60',
            'pr_date'      => 'nullable|date',
            'penjelasan'   => 'nullable|string|max:4000',
            'status'       => 'nullable|in:open,closed',
            'sort_order'   => 'nullable|integer|min:0',
            'image'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_image' => 'nullable|boolean',
        ]);

        $cleanMid = trim($request->mid);
        $barang   = $this->findWspBarangByMid($cleanMid);
        if ($barang) {
            $deskripsi = trim((string) $barang->nama_barang);
            $uom       = strtoupper(trim((string) ($barang->uom ?: 'PCS')));
        } else {
            $deskripsi = trim((string) $request->deskripsi);
            if ($deskripsi === '') {
                return response()->json([
                    'status'  => false,
                    'message' => 'MID tidak ditemukan di Master Barang WSP. Mohon isi Deskripsi secara manual.',
                ], 422);
            }
            $uom = strtoupper(trim((string) ($request->uom ?: 'PCS')));
        }

        $imagePath = $row->image_path;
        if ($request->boolean('remove_image') && $imagePath) {
            $this->deletePoImportImage($imagePath);
            $imagePath = null;
        }
        if ($request->hasFile('image')) {
            if ($imagePath) {
                $this->deletePoImportImage($imagePath);
            }
            $imagePath = $this->savePoImportImage($request->file('image'));
        }

        $row->update([
            'no_po'      => trim($request->no_po),
            'mid'        => $cleanMid,
            'deskripsi'  => $deskripsi,
            'qty'        => (float) $request->qty,
            'uom'        => $uom,
            'no_pr'      => $request->filled('no_pr') ? trim($request->no_pr) : null,
            'pr_date'    => $request->filled('pr_date') ? $request->pr_date : null,
            'penjelasan' => $request->penjelasan,
            'image_path' => $imagePath,
            'status'     => $request->input('status', $row->status ?: 'open'),
            'sort_order' => (int) $request->input('sort_order', 0),
            'created_by' => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => 'Data Outstanding PO Import berhasil diperbarui.']);
    }

    public function wspPoImportDestroy($id)
    {
        $row = WspPoImport::findOrFail($id);
        if ($row->image_path) {
            $this->deletePoImportImage($row->image_path);
        }
        $row->delete();

        return response()->json(['status' => true, 'message' => 'Data Outstanding PO Import berhasil dihapus.']);
    }

    private function savePoImportImage($file): string
    {
        $dir = public_path('uploads/weekly-report/po-import');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = 'po_' . time() . '_' . Str::random(6) . '.' . $ext;
        $file->move($dir, $filename);

        return 'uploads/weekly-report/po-import/' . $filename;
    }

    private function deletePoImportImage(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        $fullPath = public_path($relativePath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function buildSlide18WspPoImport(): array
    {
        $rows = WspPoImport::where('status', 'open')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return [
            'total_open' => $rows->count(),
            'items'      => $rows->values()->map(function ($r, $idx) {
                return [
                    'id'                => $r->id,
                    'no'                => $idx + 1,
                    'no_po'             => $r->no_po,
                    'mid'               => $r->mid,
                    'deskripsi'         => $r->deskripsi,
                    'qty'               => (float) $r->qty,
                    'uom'               => $r->uom ?: 'PCS',
                    'no_pr'             => $r->no_pr ?: '-',
                    'pr_date'           => $r->pr_date ? $r->pr_date->format('Y-m-d') : null,
                    'pr_date_formatted' => $r->pr_date ? $r->pr_date->format('d.m.Y') : '-',
                    'penjelasan'        => $r->penjelasan ?? '',
                    'image_url'         => $r->image_path ? asset($r->image_path) : null,
                ];
            })->toArray(),
        ];
    }

    /* =========================================================================
     * CRUD WCP, COST RATIO & IMPROVEMENT (Slides 19-21)
     * ========================================================================= */

    public function wcpCostManage()
    {
        return view('weekly_report.wcp_cost_manage');
    }

    public function improvementList(Request $request)
    {
        $category = $request->input('category');
        $query    = WeeklyImprovement::query();
        if (in_array($category, ['wcp', 'general'], true)) {
            $query->where('category', $category);
        }

        $rows = $query->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(function ($r) {
                return [
                    'id'               => $r->id,
                    'category'         => $r->category,
                    'title'            => $r->title,
                    'before_image_url' => $r->before_image_path ? asset($r->before_image_path) : null,
                    'after_image_url'  => $r->after_image_path ? asset($r->after_image_path) : null,
                    'before_text'      => $r->before_text ?? '',
                    'after_text'       => $r->after_text ?? '',
                    'is_active'        => (bool) $r->is_active,
                    'sort_order'       => (int) $r->sort_order,
                ];
            });

        return response()->json(['status' => true, 'data' => $rows]);
    }

    public function improvementStore(Request $request)
    {
        $request->validate([
            'category'     => 'required|in:wcp,general',
            'title'        => 'required|string|max:255',
            'before_text'  => 'nullable|string|max:6000',
            'after_text'   => 'nullable|string|max:6000',
            'is_active'    => 'nullable|boolean',
            'sort_order'   => 'nullable|integer|min:0',
            'before_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'after_image'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $beforePath = $request->hasFile('before_image')
            ? $this->saveImprovementImage($request->file('before_image'), 'before')
            : null;
        $afterPath = $request->hasFile('after_image')
            ? $this->saveImprovementImage($request->file('after_image'), 'after')
            : null;

        WeeklyImprovement::create([
            'category'          => $request->category,
            'title'             => trim($request->title),
            'before_image_path' => $beforePath,
            'after_image_path'  => $afterPath,
            'before_text'       => $request->before_text,
            'after_text'        => $request->after_text,
            'is_active'         => $request->has('is_active') ? $request->boolean('is_active') : true,
            'sort_order'        => (int) $request->input('sort_order', 0),
            'created_by'        => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => 'Data berhasil disimpan.']);
    }

    public function improvementUpdate(Request $request, $id)
    {
        $row = WeeklyImprovement::findOrFail($id);

        $request->validate([
            'category'            => 'required|in:wcp,general',
            'title'               => 'required|string|max:255',
            'before_text'         => 'nullable|string|max:6000',
            'after_text'          => 'nullable|string|max:6000',
            'is_active'           => 'nullable|boolean',
            'sort_order'          => 'nullable|integer|min:0',
            'before_image'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'after_image'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_before_image' => 'nullable|boolean',
            'remove_after_image'  => 'nullable|boolean',
        ]);

        $beforePath = $row->before_image_path;
        if ($request->boolean('remove_before_image') && $beforePath) {
            $this->deletePoImportImage($beforePath);
            $beforePath = null;
        }
        if ($request->hasFile('before_image')) {
            if ($beforePath) {
                $this->deletePoImportImage($beforePath);
            }
            $beforePath = $this->saveImprovementImage($request->file('before_image'), 'before');
        }

        $afterPath = $row->after_image_path;
        if ($request->boolean('remove_after_image') && $afterPath) {
            $this->deletePoImportImage($afterPath);
            $afterPath = null;
        }
        if ($request->hasFile('after_image')) {
            if ($afterPath) {
                $this->deletePoImportImage($afterPath);
            }
            $afterPath = $this->saveImprovementImage($request->file('after_image'), 'after');
        }

        $row->update([
            'category'          => $request->category,
            'title'             => trim($request->title),
            'before_image_path' => $beforePath,
            'after_image_path'  => $afterPath,
            'before_text'       => $request->before_text,
            'after_text'        => $request->after_text,
            'is_active'         => $request->has('is_active') ? $request->boolean('is_active') : $row->is_active,
            'sort_order'        => (int) $request->input('sort_order', 0),
            'created_by'        => Auth::id(),
        ]);

        return response()->json(['status' => true, 'message' => 'Data berhasil diperbarui.']);
    }

    public function improvementDestroy($id)
    {
        $row = WeeklyImprovement::findOrFail($id);
        if ($row->before_image_path) {
            $this->deletePoImportImage($row->before_image_path);
        }
        if ($row->after_image_path) {
            $this->deletePoImportImage($row->after_image_path);
        }
        $row->delete();

        return response()->json(['status' => true, 'message' => 'Data berhasil dihapus.']);
    }

    private function saveImprovementImage($file, string $prefix): string
    {
        $dir = public_path('uploads/weekly-report/improvements');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $ext      = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = $prefix . '_' . time() . '_' . Str::random(6) . '.' . $ext;
        $file->move($dir, $filename);

        return 'uploads/weekly-report/improvements/' . $filename;
    }

    public function costRatioList(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));
        return response()->json([
            'status' => true,
            'data'   => $this->buildSlide20CostRatio($year),
        ]);
    }

    public function costRatioSave(Request $request)
    {
        $request->validate([
            'year'               => 'required|integer|min:2020|max:2099',
            'rows'               => 'required|array|min:1|max:12',
            'rows.*.month'       => 'required|integer|min:1|max:12',
            'rows.*.total_cost'  => 'nullable|numeric|min:0',
            'rows.*.cost_pareto' => 'nullable|numeric|min:0',
            'rows.*.pgi_value'   => 'nullable|numeric|min:0',
        ]);

        $year = (int) $request->year;
        foreach ($request->rows as $item) {
            WarehouseCostRatioMonthly::updateOrCreate(
                ['year' => $year, 'month' => (int) $item['month']],
                [
                    'total_cost'  => (float) ($item['total_cost'] ?? 0),
                    'cost_pareto' => (float) ($item['cost_pareto'] ?? 0),
                    'pgi_value'   => (float) ($item['pgi_value'] ?? 0),
                    'created_by'  => Auth::id(),
                ]
            );
        }

        return response()->json(['status' => true, 'message' => "Data Cost Ratio tahun {$year} berhasil disimpan."]);
    }

    private function buildSlide19Wcp(): array
    {
        $items = WeeklyImprovement::where('category', 'wcp')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->values()
            ->map(function ($r, $idx) {
                return [
                    'id'               => $r->id,
                    'no'               => $idx + 1,
                    'title'            => $r->title,
                    'before_image_url' => $r->before_image_path ? asset($r->before_image_path) : null,
                    'after_image_url'  => $r->after_image_path ? asset($r->after_image_path) : null,
                    'after_text'       => $r->after_text ?? '',
                ];
            })->toArray();

        return ['items' => $items];
    }

    private function buildSlide20CostRatio(int $year): array
    {
        $existing = WarehouseCostRatioMonthly::where('year', $year)
            ->get()
            ->keyBy('month');

        $yr2          = substr((string) $year, -2);
        $rows         = [];
        $sumTotalCost = 0.0;
        $sumPgiValue  = 0.0;

        for ($m = 1; $m <= 12; $m++) {
            $rec       = $existing->get($m);
            $totalCost = $rec ? (float) $rec->total_cost : 0.0;
            $pareto    = $rec ? (float) $rec->cost_pareto : 0.0;
            $pgi       = $rec ? (float) $rec->pgi_value : 0.0;
            $excPareto = max(0.0, $totalCost - $pareto);
            $pctPareto = ($totalCost > 0 && $pareto > 0) ? round(($pareto / $totalCost) * 100, 2) : null;
            $pctRatio  = $pgi > 0 ? round(($totalCost / $pgi) * 100, 2) : null;

            $sumTotalCost += $totalCost;
            $sumPgiValue  += $pgi;

            $rows[] = [
                'month'          => $m,
                'month_name'     => self::MONTH_LABELS_ID[$m] ?? (string) $m,
                'period_code'    => ($totalCost > 0 || $pareto > 0 || $pgi > 0) ? ($yr2 . str_pad((string) $m, 2, '0', STR_PAD_LEFT)) : '',
                'default_code'   => $yr2 . str_pad((string) $m, 2, '0', STR_PAD_LEFT),
                'total_cost'     => $totalCost,
                'cost_pareto'    => $pareto,
                'exc_pareto'     => $excPareto,
                'pct_pareto'     => $pctPareto,
                'pgi_value'      => $pgi,
                'pct_cost_ratio' => $pctRatio,
            ];
        }

        $totalRatio = $sumPgiValue > 0 ? round(($sumTotalCost / $sumPgiValue) * 100, 2) : 0.0;

        return [
            'year'   => $year,
            'rows'   => $rows,
            'totals' => [
                'total_cost'     => $sumTotalCost,
                'pgi_value'      => $sumPgiValue,
                'pct_cost_ratio' => $totalRatio,
            ],
        ];
    }

    private function buildSlide21Improvement(): array
    {
        $items = WeeklyImprovement::where('category', 'general')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->values()
            ->map(function ($r, $idx) {
                return [
                    'id'               => $r->id,
                    'no'               => $idx + 1,
                    'title'            => $r->title,
                    'before_image_url' => $r->before_image_path ? asset($r->before_image_path) : null,
                    'after_image_url'  => $r->after_image_path ? asset($r->after_image_path) : null,
                    'before_text'      => $r->before_text ?? '',
                    'after_text'       => $r->after_text ?? '',
                ];
            })->toArray();

        return ['items' => $items];
    }
}
