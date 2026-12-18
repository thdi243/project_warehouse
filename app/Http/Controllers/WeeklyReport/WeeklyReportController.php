<?php

namespace App\Http\Controllers\WeeklyReport;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Vehicle\VehicleAnalyticsController;
use App\Models\Vehicle\VehicleTransaction;
use App\Models\WeeklyReport\WeeklyReportTarget;
use App\Models\WeeklyReport\WfgOvertimeDaily;
use App\Models\WeeklyReport\WfgOvertimeMonthly;
use App\Models\WeeklyReport\WfgPlanActualDaily;
use App\Models\WeeklyReport\WfgThroughputDaily;
use App\Models\WeeklyReport\WfgThroughputMonthly;
use App\Models\WeeklyReport\WpmInventoryWeekly;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
        $actualYtdPrev = (float) $monthlyPrev->sum('qty_outbound_box');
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
        $outSmuBox = (float) ($validated['outbound_smu_box'] ?? 0);
        $inSmuBox  = (float) ($validated['inbound_smu_box'] ?? 0);
        $mpBas     = (int) ($validated['jml_mp_bas'] ?? 0);
        $mpSmu     = (int) ($validated['jml_mp_smu'] ?? 0);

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
        $outSmuBox = (float) ($validated['outbound_smu_box'] ?? 0);
        $inSmuBox  = (float) ($validated['inbound_smu_box'] ?? 0);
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

                $outBox    = $this->parseNumericValue($sheet->getCell("B{$r}")->getValue());
                $outPal    = $this->parseNumericValue($sheet->getCell("C{$r}")->getValue());
                $inBox     = $this->parseNumericValue($sheet->getCell("D{$r}")->getValue());
                $inPal     = $this->parseNumericValue($sheet->getCell("E{$r}")->getValue());
                $outSmuBox = $this->parseNumericValue($sheet->getCell("H{$r}")->getValue());
                $inSmuBox  = $this->parseNumericValue($sheet->getCell("I{$r}")->getValue());
                $mpBas     = (int) round($this->parseNumericValue($sheet->getCell("J{$r}")->getValue()));
                $mpSmu     = (int) round($this->parseNumericValue($sheet->getCell("K{$r}")->getValue()));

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
            'H1' => 'Outbound SMU Box',
            'I1' => 'Inbound SMU Box',
            'J1' => 'Jml MP BAS',
            'K1' => 'Jml MP SMU',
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
        $sheet->getStyle('A1:K1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '990000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        // Contoh baris data
        $samples = [
            [Carbon::create(2026, 12, 1), 32752, 348, 27620, 296, 8544, 0, 19, 8],
            [Carbon::create(2026, 12, 2), 37588, 406, 30506, 313, 9602, 0, 19, 8],
            [Carbon::create(2026, 12, 3), 22333, 214, 38850, 344, 10035, 0, 19, 8],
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
            $sheet->setCellValue("J{$rowNum}", $s[7]);
            $sheet->setCellValue("K{$rowNum}", $s[8]);
            $rowNum++;
        }

        // Paksa kolom A2:A500 berformat TEXT (@) tanpa data validation tooltip di row
        $sheet->getStyle('A2:A500')
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_TEXT);

        $sheet->getStyle('B2:K500')->getNumberFormat()->setFormatCode('#,##0');

        foreach (range('A', 'K') as $col) {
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

        return response()->json([
            'status'     => true,
            'years'      => $years,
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
}
