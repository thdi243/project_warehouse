<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Wfg\BongkarMuat;
use App\Models\Wfg\BongkarMuatDetail;
use App\Models\Wpm\WpmBongkarMuat;
use App\Models\Wpm\WpmBongkarMuatDetail;
use App\Models\Wrm\WrmBongkarMuat;
use App\Models\Wrm\WrmBongkarMuatDetail;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BongkarMuatDashboardController extends Controller
{
    public function index()
    {
        return view('dashboard.bongkar_muat_dashboard');
    }

    /**
     * Resolve which sections are included from request (?section=all|wfg|wrm|wpm).
     */
    private function resolveSections(Request $request): array
    {
        $section = strtolower((string) $request->input('section', 'all'));
        if (in_array($section, ['wfg', 'wrm', 'wpm'], true)) {
            return [$section];
        }

        return ['wfg', 'wrm', 'wpm'];
    }

    /**
     * Exclude empty untouched drafts (created automatically when user opens form without filling anything).
     */
    private function scopeMeaningfulOrder(Builder $query, string $section): Builder
    {
        return $query->where(function ($q) use ($section) {
            $q->where('status', '!=', 'draft')
                ->orWhere(function ($dq) use ($section) {
                    $dq->where('status', 'draft')
                        ->where(function ($inner) use ($section) {
                            $inner->whereNotNull('jam_muat')
                                ->orWhere(function ($x) {
                                    $x->whereNotNull('no_mobil')->where('no_mobil', '!=', '');
                                })
                                ->orWhere(function ($x) {
                                    $x->whereNotNull('gate')->where('gate', '!=', '');
                                })
                                ->orWhere(function ($x) {
                                    $x->whereNotNull('no_ecp')->where('no_ecp', '!=', '');
                                })
                                ->orWhere(function ($x) {
                                    $x->whereNotNull('no_spkb')->where('no_spkb', '!=', '');
                                })
                                ->orWhereHas('details');

                            if ($section === 'wfg') {
                                $inner->orWhere(function ($x) {
                                    $x->whereNotNull('wavepick_smu')->where('wavepick_smu', '!=', '');
                                })->orWhere(function ($x) {
                                    $x->whereNotNull('wavepick_bas')->where('wavepick_bas', '!=', '');
                                });
                            }
                        });
                });
        });
    }

    /**
     * Apply optional start_date / end_date filters to a query.
     */
    private function applyDateRange(Builder $query, Request $request, string $column = 'tanggal'): Builder
    {
        if ($request->filled('start_date')) {
            $query->whereDate($column, '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate($column, '<=', $request->end_date);
        }

        return $query;
    }

    /**
     * Calculate duration in minutes between jam_muat and jam_selesai (if valid & reasonable).
     */
    private function computeDurationMinutes($tanggal, ?string $jamMuat, ?string $jamSelesai): ?int
    {
        if (!$jamMuat || !$jamSelesai) {
            return null;
        }

        try {
            $dateStr = $tanggal instanceof \DateTimeInterface
                ? $tanggal->format('Y-m-d')
                : (string) ($tanggal ?: Carbon::today()->format('Y-m-d'));

            $start = Carbon::parse($dateStr . ' ' . $jamMuat);
            $end   = Carbon::parse($dateStr . ' ' . $jamSelesai);

            // Handle cross-midnight shift
            if ($end->lt($start)) {
                $end->addDay();
            }

            $minutes = (int) $start->diffInMinutes($end);

            // Guard against corrupted timestamps (> 24h)
            if ($minutes < 0 || $minutes > 1440) {
                return null;
            }

            return $minutes;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Format duration minutes into human-readable Indonesian short format.
     */
    private function formatDuration(?int $minutes): string
    {
        if ($minutes === null) {
            return '-';
        }
        if ($minutes < 60) {
            return $minutes . ' mnt';
        }
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $h . 'j ' . $m . 'm';
    }

    /**
     * Build start_time (Y-m-d H:i:s) for live timer calculations.
     */
    private function resolveStartTime($order): ?string
    {
        try {
            if ($order->tanggal && $order->jam_muat) {
                $dateStr = $order->tanggal instanceof \DateTimeInterface
                    ? $order->tanggal->format('Y-m-d')
                    : (string) $order->tanggal;

                return Carbon::parse($dateStr . ' ' . $order->jam_muat)->format('Y-m-d H:i:s');
            }
            if ($order->created_at) {
                return Carbon::parse($order->created_at)->format('Y-m-d H:i:s');
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    /**
     * Build canonical direct URLs (action URL & show URL) for a record.
     */
    private function buildUrls(string $section, $order): array
    {
        $tipe = strtolower((string) ($order->tipe ?: ($section === 'wfg' ? 'muat' : 'bongkar')));
        $showUrl = "/{$section}/bongkar-muat/show/{$order->id}";

        if ($order->status === 'draft') {
            if ($section === 'wfg') {
                $formUrl = $tipe === 'bongkar'
                    ? "/wfg/bongkar-muat/form-bongkar?draft_id={$order->id}"
                    : "/wfg/bongkar-muat/form?draft_id={$order->id}";
            } else {
                $formUrl = "/{$section}/bongkar-muat/form?draft_id={$order->id}";
            }

            return ['url' => $formUrl, 'show_url' => $showUrl];
        }

        return ['url' => $showUrl, 'show_url' => $showUrl];
    }

    /**
     * Map any section's order model into a unified live/table representation.
     */
    private function mapUnifiedOrder(string $section, $o, bool $includeItems = false): array
    {
        $secUpper = strtoupper($section);
        $tipe = strtolower((string) ($o->tipe ?: ($section === 'wfg' ? 'muat' : 'bongkar')));
        $urls = $this->buildUrls($section, $o);

        // Partner (Destinasi for WFG Muat, Supplier/Vendor for Bongkar)
        if ($section === 'wfg' && $tipe !== 'bongkar') {
            $partner = $o->destinasi?->destinasi ?: ($o->tujuan_bongkar ?: '-');
            $partnerLabel = 'Destinasi';
        } else {
            $partner = $o->supplier_vendor ?: ($o->destinasi?->destinasi ?? '-');
            $partnerLabel = 'Supplier / Vendor';
        }

        // Document Identifier
        if ($section === 'wfg' && $tipe !== 'bongkar') {
            $docCode = $o->wavepick_smu ?: ($o->wavepick_bas ?: ($o->no_dokumen ?: '-'));
            $docLabel = $o->wavepick_smu ? 'WP SMU' : ($o->wavepick_bas ? 'WP BAS' : 'Dokumen');
        } else {
            $docCode = $o->no_spkb ?: ($o->no_dokumen ?: '-');
            $docLabel = $o->no_spkb ? 'SPKB' : 'Dokumen';
        }

        $details = $o->relationLoaded('details') ? $o->details : collect();
        $totalItems = $o->relationLoaded('details')
            ? $details->count()
            : (int) ($o->details_count ?? 0);

        $totalQty = $o->relationLoaded('details')
            ? (float) $details->sum('qty')
            : (float) ($o->total_qty_sum ?? 0);

        $totalFull = $o->relationLoaded('details')
            ? (float) $details->whereIn('jenis', ['P', 'H'])->sum('qty')
            : (float) ($o->total_qty_full ?? 0);

        $totalReceh = $o->relationLoaded('details')
            ? (float) $details->where('jenis', 'R')->sum('qty')
            : (float) ($o->total_qty_receh ?? 0);

        // Primary UoM
        $uomSummary = 'UNIT';
        if ($section === 'wfg') {
            $uoms = $details->pluck('uom')->filter()->unique()->values();
            $uomSummary = $uoms->count() === 1 ? strtoupper($uoms->first()) : ($uoms->isNotEmpty() ? strtoupper($uoms->first()) : 'BOX');
        } else {
            $uoms = $details->pluck('uom')->filter()->unique()->values();
            $uomSummary = $uoms->count() === 1 ? strtoupper($uoms->first()) : ($uoms->isNotEmpty() ? strtoupper($uoms->first()) : 'QTY');
        }

        $durationMinutes = $this->computeDurationMinutes($o->tanggal, $o->jam_muat, $o->jam_selesai);
        $startTime = $this->resolveStartTime($o);

        $stageStepMap = [
            'draft'     => 1,
            'submitted' => 2,
            'approved'  => 3,
            'loaded'    => 3,
            'finished'  => 4,
            'verified'  => 5,
            'rejected'  => 0,
        ];

        $hasQc = $section !== 'wfg';
        $qcApproved = $hasQc ? !empty($o->qc_approved_at) : null;

        $payload = [
            'uid'              => "{$section}-{$o->id}",
            'id'               => $o->id,
            'section'          => $secUpper,
            'section_key'      => $section,
            'tipe'             => $tipe,
            'status'           => $o->status,
            'stage_step'       => $stageStepMap[$o->status] ?? 1,
            'tanggal'          => $o->tanggal ? Carbon::parse($o->tanggal)->format('d M Y') : '-',
            'tanggal_raw'      => $o->tanggal ? Carbon::parse($o->tanggal)->format('Y-m-d') : null,
            'dokumen'          => $docCode,
            'doc_label'        => $docLabel,
            'no_dokumen'       => $o->no_dokumen ?: '-',
            'no_spkb'          => $o->no_spkb ?: '-',
            'no_ecp'           => $o->no_ecp ?: '-',
            'wavepick_smu'     => $section === 'wfg' ? ($o->wavepick_smu ?: '-') : '-',
            'wavepick_bas'     => $section === 'wfg' ? ($o->wavepick_bas ?: '-') : '-',
            'partner'          => $partner,
            'partner_label'    => $partnerLabel,
            'no_mobil'         => $o->no_mobil ?: '-',
            'driver_name'      => $o->driver_name ?: '-',
            'gate'             => $o->gate ?: '-',
            'sloc'             => $o->sloc ?: ($section === 'wfg' ? 'WFG' : '-'),
            'checker'          => $o->checker?->nama_lengkap ?? $o->checker?->username ?? '-',
            'forklift_driver'  => $o->forkliftDriver?->nama_lengkap ?? $o->forkliftDriver?->username ?? '-',
            'qc_approved'      => $qcApproved,
            'jam_muat'         => $o->jam_muat ? substr((string) $o->jam_muat, 0, 5) : null,
            'jam_selesai'      => $o->jam_selesai ? substr((string) $o->jam_selesai, 0, 5) : null,
            'jam_muat_full'    => $o->jam_muat,
            'start_time'       => $startTime,
            'has_jam_muat'     => !empty($o->jam_muat),
            'is_timer_running' => ($o->status === 'draft' && !empty($o->jam_muat) && empty($o->jam_selesai)),
            'duration_minutes' => $durationMinutes,
            'duration_text'    => $this->formatDuration($durationMinutes),
            'total_items'      => $totalItems,
            'total_qty'        => round($totalQty, 2),
            'total_full'       => round($totalFull, 2),
            'total_receh'      => round($totalReceh, 2),
            'uom'              => $uomSummary,
            'updated_at'       => $o->updated_at ? Carbon::parse($o->updated_at)->diffForHumans() : '-',
            'updated_ts'       => $o->updated_at ? Carbon::parse($o->updated_at)->timestamp : 0,
            'url'              => $urls['url'],
            'show_url'         => $urls['show_url'],
        ];

        if ($includeItems) {
            $payload['items'] = $details
                ->sortByDesc('id')
                ->take(4)
                ->map(function ($d) use ($section) {
                    if ($section === 'wfg') {
                        $mid  = $d->material?->mid_barang ?? '-';
                        $name = $d->material?->nama_barang ?? '-';
                    } else {
                        $mid  = $d->mid ?: ($d->material?->mid_barang ?? $d->material?->mid ?? '-');
                        $name = $d->nama_barang ?: ($d->material?->nama_barang ?? '-');
                    }

                    return [
                        'mid'   => $mid,
                        'name'  => $name,
                        'qty'   => (float) $d->qty,
                        'uom'   => strtoupper((string) ($d->uom ?: ($section === 'wfg' ? 'BOX' : 'PCS'))),
                        'jenis' => $d->jenis ?: '-',
                    ];
                })
                ->values()
                ->toArray();
        }

        return $payload;
    }

    /**
     * Get model class & table name for a section key.
     */
    private function sectionMeta(string $section): array
    {
        return match ($section) {
            'wfg' => [
                'model'        => BongkarMuat::class,
                'detail_model' => BongkarMuatDetail::class,
                'table'        => 'wfg_bongkar_muats',
                'detail_table' => 'wfg_bongkar_muat_details',
                'fk'           => 'bongkar_muat_id',
                'label'        => 'WFG',
            ],
            'wrm' => [
                'model'        => WrmBongkarMuat::class,
                'detail_model' => WrmBongkarMuatDetail::class,
                'table'        => 'wrm_bongkar_muats',
                'detail_table' => 'wrm_bongkar_muat_details',
                'fk'           => 'wrm_bongkar_muat_id',
                'label'        => 'WRM',
            ],
            'wpm' => [
                'model'        => WpmBongkarMuat::class,
                'detail_model' => WpmBongkarMuatDetail::class,
                'table'        => 'wpm_bongkar_muats',
                'detail_table' => 'wpm_bongkar_muat_details',
                'fk'           => 'wpm_bongkar_muat_id',
                'label'        => 'WPM',
            ],
        };
    }

    // =========================================================================
    // 1. LIVE MONITOR (Real-Time Active Dock & Pipeline across ALL Sections)
    // =========================================================================
    public function getLoadingVisual(Request $request)
    {
        $sections = $this->resolveSections($request);
        $stageFilter = strtolower((string) $request->input('stage', 'all')); // all | proses | ttd | verifikasi

        $allActive = collect();
        $countsBySection = ['WFG' => 0, 'WRM' => 0, 'WPM' => 0];
        $liveNowBySection = ['WFG' => 0, 'WRM' => 0, 'WPM' => 0];

        foreach ($sections as $sec) {
            $meta = $this->sectionMeta($sec);
            $modelClass = $meta['model'];

            $with = [
                'checker:id,nama_lengkap,username',
                'forkliftDriver:id,nama_lengkap,username',
                'details',
            ];
            if ($sec === 'wfg') {
                $with[] = 'destinasi:id,destinasi';
                $with[] = 'details.material:id,mid_barang,nama_barang';
            }

            $q = $modelClass::with($with)
                ->whereIn('status', ['draft', 'submitted', 'approved', 'loaded', 'finished']);

            // Filter out empty untouched drafts
            $this->scopeMeaningfulOrder($q, $sec);

            // Also avoid pulling very old abandoned non-verified records from > 60 days ago unless draft with jam_muat
            $records = $q->orderByRaw("FIELD(status, 'draft', 'submitted', 'approved', 'loaded', 'finished')")
                ->latest('updated_at')
                ->limit(40)
                ->get();

            foreach ($records as $rec) {
                $mapped = $this->mapUnifiedOrder($sec, $rec, true);
                $countsBySection[$meta['label']]++;
                if ($rec->status === 'draft') {
                    $liveNowBySection[$meta['label']]++;
                }
                $allActive->push($mapped);
            }
        }

        // Priority sort: draft with jam_muat first -> draft -> submitted -> approved -> finished, then newest updated
        $sorted = $allActive->sort(function ($a, $b) {
            $prio = function ($item) {
                if ($item['status'] === 'draft' && $item['has_jam_muat']) {
                    return 1;
                }
                if ($item['status'] === 'draft') {
                    return 2;
                }
                if ($item['status'] === 'submitted') {
                    return 3;
                }
                if (in_array($item['status'], ['approved', 'loaded'], true)) {
                    return 4;
                }

                return 5; // finished
            };
            $pa = $prio($a);
            $pb = $prio($b);
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            return ($b['updated_ts'] ?? 0) <=> ($a['updated_ts'] ?? 0);
        })->values();

        $counts = [
            'all_active'        => $sorted->count(),
            'sedang_proses'     => $sorted->where('status', 'draft')->count(),
            'tunggu_ttd'        => $sorted->whereIn('status', ['submitted', 'approved', 'loaded'])->count(),
            'tunggu_verifikasi' => $sorted->where('status', 'finished')->count(),
            'by_section'        => $countsBySection,
            'live_by_section'   => $liveNowBySection,
        ];

        // Optional stage filter
        $filtered = $sorted;
        if ($stageFilter === 'proses') {
            $filtered = $sorted->where('status', 'draft')->values();
        } elseif ($stageFilter === 'ttd') {
            $filtered = $sorted->whereIn('status', ['submitted', 'approved', 'loaded'])->values();
        } elseif ($stageFilter === 'verifikasi') {
            $filtered = $sorted->where('status', 'finished')->values();
        }

        return response()->json([
            'status'       => true,
            'server_time'  => Carbon::now()->format('Y-m-d H:i:s'),
            'counts'       => $counts,
            'data'         => $filtered,
        ]);
    }

    // =========================================================================
    // 2. KPI & PER-SECTION SUMMARY CARDS
    // =========================================================================
    public function getKpi(Request $request)
    {
        $selectedSections = $this->resolveSections($request);
        $today = Carbon::today();

        $sectionStats = [];
        $globalStatusCounts = [
            'draft'     => 0,
            'submitted' => 0,
            'approved'  => 0,
            'finished'  => 0,
            'verified'  => 0,
            'rejected'  => 0,
        ];

        $totalOrdersPeriod = 0;
        $totalVerifiedPeriod = 0;
        $totalMuatPeriod = 0;
        $totalBongkarPeriod = 0;
        $totalTodayOrders = 0;
        $totalTodayVerified = 0;
        $totalLiveActive = 0;
        $totalWaitingTtd = 0;
        $totalWaitingVerification = 0;
        $totalItemsLines = 0;
        $totalQtyAll = 0;
        $allDurations = [];

        // Always compute per-section pulse cards for WFG, WRM, WPM
        foreach (['wfg', 'wrm', 'wpm'] as $sec) {
            $meta = $this->sectionMeta($sec);
            $modelClass = $meta['model'];
            $detailClass = $meta['detail_model'];
            $table = $meta['table'];
            $detailTable = $meta['detail_table'];
            $fk = $meta['fk'];

            // Live current counts (independent of date filter so pulse cards are always LIVE)
            $liveDraftQuery = $this->scopeMeaningfulOrder($modelClass::query()->where('status', 'draft'), $sec);
            $secLiveActive = (clone $liveDraftQuery)->count();
            $secOccupiedGates = (clone $liveDraftQuery)
                ->whereNotNull('gate')
                ->where('gate', '!=', '')
                ->pluck('gate')
                ->unique()
                ->values()
                ->toArray();

            $secWaitTtd = $modelClass::whereIn('status', ['submitted', 'approved', 'loaded'])->count();
            $secWaitVerif = $modelClass::where('status', 'finished')->count();

            // Today counts
            $todayQuery = $this->scopeMeaningfulOrder($modelClass::whereDate('tanggal', $today), $sec);
            $secTodayTotal = (clone $todayQuery)->count();
            $secTodayVerified = (clone $todayQuery)->where('status', 'verified')->count();

            // Period counts (respects date filter)
            $periodQuery = $this->scopeMeaningfulOrder($modelClass::query(), $sec);
            $this->applyDateRange($periodQuery, $request);

            $statusRows = (clone $periodQuery)
                ->select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status')
                ->toArray();

            $secPeriodTotal = array_sum($statusRows);
            $secVerifiedPeriod = (int) ($statusRows['verified'] ?? 0);

            if ($sec === 'wfg') {
                $secMuat = (clone $periodQuery)->where(function ($q) {
                    $q->where('tipe', 'muat')->orWhereNull('tipe')->orWhere('tipe', '');
                })->count();
                $secBongkar = (clone $periodQuery)->where('tipe', 'bongkar')->count();
            } else {
                $secMuat = 0;
                $secBongkar = $secPeriodTotal;
            }

            // Duration calculation in period
            $durationRows = (clone $periodQuery)
                ->whereNotNull('jam_muat')
                ->whereNotNull('jam_selesai')
                ->get(['tanggal', 'jam_muat', 'jam_selesai']);

            $secDurations = [];
            foreach ($durationRows as $dr) {
                $mins = $this->computeDurationMinutes($dr->tanggal, $dr->jam_muat, $dr->jam_selesai);
                if ($mins !== null && $mins > 0) {
                    $secDurations[] = $mins;
                }
            }
            $secAvgDur = count($secDurations) > 0 ? (int) round(array_sum($secDurations) / count($secDurations)) : null;

            // Detail lines & qty in period (non-draft or all meaningful)
            $detailQuery = $detailClass::join($table, "{$detailTable}.{$fk}", '=', "{$table}.id");
            if ($request->filled('start_date')) {
                $detailQuery->whereDate("{$table}.tanggal", '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $detailQuery->whereDate("{$table}.tanggal", '<=', $request->end_date);
            }
            $secLines = (clone $detailQuery)->count();
            $secQty   = (float) (clone $detailQuery)->sum("{$detailTable}.qty");

            $sectionStats[$sec] = [
                'section'              => $meta['label'],
                'live_active'          => $secLiveActive,
                'waiting_ttd'          => $secWaitTtd,
                'waiting_verification' => $secWaitVerif,
                'waiting_action'       => $secWaitTtd + $secWaitVerif,
                'today_total'          => $secTodayTotal,
                'today_verified'       => $secTodayVerified,
                'period_total'         => $secPeriodTotal,
                'verified_total'       => $secVerifiedPeriod,
                'muat_count'           => $secMuat,
                'bongkar_count'        => $secBongkar,
                'total_lines'          => $secLines,
                'total_qty'            => round($secQty, 2),
                'avg_duration_minutes' => $secAvgDur,
                'avg_duration_text'    => $this->formatDuration($secAvgDur),
                'occupied_gates'       => $secOccupiedGates,
            ];

            // Aggregate into global metrics only if section is selected
            if (in_array($sec, $selectedSections, true)) {
                $totalLiveActive += $secLiveActive;
                $totalWaitingTtd += $secWaitTtd;
                $totalWaitingVerification += $secWaitVerif;
                $totalTodayOrders += $secTodayTotal;
                $totalTodayVerified += $secTodayVerified;
                $totalOrdersPeriod += $secPeriodTotal;
                $totalVerifiedPeriod += $secVerifiedPeriod;
                $totalMuatPeriod += $secMuat;
                $totalBongkarPeriod += $secBongkar;
                $totalItemsLines += $secLines;
                $totalQtyAll += $secQty;
                $allDurations = array_merge($allDurations, $secDurations);

                foreach ($globalStatusCounts as $stKey => $_) {
                    $globalStatusCounts[$stKey] += (int) ($statusRows[$stKey] ?? 0);
                }
                if (isset($statusRows['loaded'])) {
                    $globalStatusCounts['approved'] += (int) $statusRows['loaded'];
                }
            }
        }

        // WFG-specific outbound & truck breakdown (helpful when viewing All or WFG)
        $wfgExtra = [
            'total_qty_full'  => 0,
            'total_qty_receh' => 0,
            'total_qty_box'   => 0,
            'truck_slipsheet' => 0,
            'truck_curah'     => 0,
            'truck_finish'    => 0,
            'outbound_bas'    => 0,
            'outbound_smu'    => 0,
            'total_outbound'  => 0,
        ];

        if (in_array('wfg', $selectedSections, true)) {
            $wfgDetailQ = BongkarMuatDetail::join('wfg_bongkar_muats', 'wfg_bongkar_muat_details.bongkar_muat_id', '=', 'wfg_bongkar_muats.id')
                ->whereNotIn('wfg_bongkar_muats.status', ['draft', 'rejected']);
            if ($request->filled('start_date')) {
                $wfgDetailQ->whereDate('wfg_bongkar_muats.tanggal', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $wfgDetailQ->whereDate('wfg_bongkar_muats.tanggal', '<=', $request->end_date);
            }

            $qtyFull  = (int) (clone $wfgDetailQ)->where('wfg_bongkar_muat_details.jenis', 'P')->sum('wfg_bongkar_muat_details.qty');
            $qtyReceh = (int) (clone $wfgDetailQ)->where('wfg_bongkar_muat_details.jenis', 'R')->sum('wfg_bongkar_muat_details.qty');

            $outboundQ = (clone $wfgDetailQ)->join('wfg_barang', 'wfg_bongkar_muat_details.material_id', '=', 'wfg_barang.id');
            $outBas = (clone $outboundQ)->where('wfg_barang.principal', 'BAS')->count();
            $outSmu = (clone $outboundQ)->where('wfg_barang.principal', '!=', 'BAS')->count();

            $truckQ = BongkarMuat::whereNotIn('status', ['draft', 'rejected'])
                ->where(function ($q) {
                    $q->where('tipe', 'muat')->orWhereNull('tipe')->orWhere('tipe', '');
                });
            $this->applyDateRange($truckQ, $request);

            $slipsheet = (clone $truckQ)->where('jumlah_slipsheet', '>', 0)->count();
            $curah     = (clone $truckQ)->where(function ($q) {
                $q->whereNull('jumlah_slipsheet')->orWhere('jumlah_slipsheet', 0);
            })->count();

            $wfgExtra = [
                'total_qty_full'  => $qtyFull,
                'total_qty_receh' => $qtyReceh,
                'total_qty_box'   => $qtyFull + $qtyReceh,
                'truck_slipsheet' => $slipsheet,
                'truck_curah'     => $curah,
                'truck_finish'    => $slipsheet + $curah,
                'outbound_bas'    => $outBas,
                'outbound_smu'    => $outSmu,
                'total_outbound'  => $outBas + $outSmu,
            ];
        }

        $avgDurationGlobal = count($allDurations) > 0
            ? (int) round(array_sum($allDurations) / count($allDurations))
            : null;

        $verifiedRate = $totalOrdersPeriod > 0
            ? round(($totalVerifiedPeriod / $totalOrdersPeriod) * 100, 1)
            : 0;

        return response()->json([
            'status' => true,
            'data'   => [
                'active_live'          => $totalLiveActive,
                'waiting_ttd'          => $totalWaitingTtd,
                'waiting_verification' => $totalWaitingVerification,
                'waiting_total'        => $totalWaitingTtd + $totalWaitingVerification,
                'verified_period'      => $totalVerifiedPeriod,
                'verified_rate'        => $verifiedRate,
                'total_orders_period'  => $totalOrdersPeriod,
                'today_count'          => $totalTodayOrders,
                'today_verified'       => $totalTodayVerified,
                'total_muat'           => $totalMuatPeriod,
                'total_bongkar'        => $totalBongkarPeriod,
                'total_items_lines'    => $totalItemsLines,
                'total_qty'            => round($totalQtyAll, 2),
                'avg_duration_minutes' => $avgDurationGlobal,
                'avg_duration_text'    => $this->formatDuration($avgDurationGlobal),
                'status_counts'        => $globalStatusCounts,
                'sections'             => $sectionStats,
                'wfg_extra'            => $wfgExtra,
            ],
        ]);
    }

    // =========================================================================
    // 3. UNIFIED MONITORING TABLE (All Sections, Filterable by Status/Tipe/Search)
    // =========================================================================
    public function getWavepickByStatus(Request $request)
    {
        $sections = $this->resolveSections($request);
        $status   = strtolower((string) $request->input('status', 'pending')); // pending | all | draft | submitted | approved | finished | verified
        $tipe     = strtolower((string) $request->input('tipe', 'all'));       // all | muat | bongkar
        $search   = trim(strtolower((string) $request->input('search', '')));

        $rows = collect();

        foreach ($sections as $sec) {
            if ($tipe === 'muat' && $sec !== 'wfg') {
                continue;
            }

            $meta = $this->sectionMeta($sec);
            $modelClass = $meta['model'];

            $with = [
                'forkliftDriver:id,nama_lengkap,username',
                'checker:id,nama_lengkap,username',
                'details',
            ];
            if ($sec === 'wfg') {
                $with[] = 'destinasi:id,destinasi';
            }

            $q = $modelClass::with($with);
            $this->scopeMeaningfulOrder($q, $sec);

            // Status filter
            if ($status === 'pending') {
                $q->whereIn('status', ['draft', 'submitted', 'approved', 'loaded', 'finished']);
            } elseif ($status !== 'all') {
                if ($status === 'approved') {
                    $q->whereIn('status', ['approved', 'loaded']);
                } else {
                    $q->where('status', $status);
                }
            }

            // Tipe filter (for WFG)
            if ($sec === 'wfg' && $tipe !== 'all') {
                if ($tipe === 'muat') {
                    $q->where(function ($tq) {
                        $tq->where('tipe', 'muat')->orWhereNull('tipe')->orWhere('tipe', '');
                    });
                } elseif ($tipe === 'bongkar') {
                    $q->where('tipe', 'bongkar');
                }
            }

            // Apply date filter only when not viewing strictly live pending queue, OR if dates explicitly passed & status != pending
            if ($status !== 'pending') {
                $this->applyDateRange($q, $request);
            } else {
                // For pending queue, apply date range only if user explicitly narrowed it, still keeping active drafts visible
                if ($request->filled('start_date') || $request->filled('end_date')) {
                    $q->where(function ($dq) use ($request) {
                        $dq->where('status', 'draft')
                            ->orWhere(function ($sub) use ($request) {
                                if ($request->filled('start_date')) {
                                    $sub->whereDate('tanggal', '>=', $request->start_date);
                                }
                                if ($request->filled('end_date')) {
                                    $sub->whereDate('tanggal', '<=', $request->end_date);
                                }
                            });
                    });
                }
            }

            $items = $q->latest('tanggal')->latest('id')->limit(100)->get();
            foreach ($items as $item) {
                $mapped = $this->mapUnifiedOrder($sec, $item, false);

                if ($search !== '') {
                    $haystack = strtolower(implode(' ', [
                        $mapped['section'],
                        $mapped['tipe'],
                        $mapped['dokumen'],
                        $mapped['no_ecp'],
                        $mapped['no_spkb'],
                        $mapped['no_mobil'],
                        $mapped['gate'],
                        $mapped['partner'],
                        $mapped['checker'],
                        $mapped['forklift_driver'],
                        $mapped['driver_name'],
                    ]));
                    if (!str_contains($haystack, $search)) {
                        continue;
                    }
                }

                $rows->push($mapped);
            }
        }

        $sorted = $rows->sort(function ($a, $b) {
            $dateCmp = strcmp((string) ($b['tanggal_raw'] ?? ''), (string) ($a['tanggal_raw'] ?? ''));
            if ($dateCmp !== 0) {
                return $dateCmp;
            }

            return ($b['updated_ts'] ?? 0) <=> ($a['updated_ts'] ?? 0);
        })->take(150)->values();

        return response()->json([
            'status' => true,
            'data'   => $sorted,
        ]);
    }

    // =========================================================================
    // 4. CHART TREND: Daily Activity by Section (WFG Muat, WFG Bongkar, WRM, WPM)
    // =========================================================================
    public function getChartTrend(Request $request)
    {
        $sections  = $this->resolveSections($request);
        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->start_date)->startOfDay()
            : Carbon::now()->subDays(13)->startOfDay();
        $endDate   = $request->filled('end_date')
            ? Carbon::parse($request->end_date)->endOfDay()
            : Carbon::now()->endOfDay();

        // Guard max 90 days range for chart readability
        if ($startDate->diffInDays($endDate) > 90) {
            $startDate = (clone $endDate)->subDays(89)->startOfDay();
        }

        $wfgMuatDaily = collect();
        $wfgBongkarDaily = collect();
        $wrmDaily = collect();
        $wpmDaily = collect();

        if (in_array('wfg', $sections, true)) {
            $wfgBase = $this->scopeMeaningfulOrder(
                BongkarMuat::whereBetween('tanggal', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]),
                'wfg'
            );

            $wfgMuatDaily = (clone $wfgBase)
                ->where(function ($q) {
                    $q->where('tipe', 'muat')->orWhereNull('tipe')->orWhere('tipe', '');
                })
                ->selectRaw('DATE(tanggal) as date, COUNT(*) as total')
                ->groupBy('date')
                ->pluck('total', 'date');

            $wfgBongkarDaily = (clone $wfgBase)
                ->where('tipe', 'bongkar')
                ->selectRaw('DATE(tanggal) as date, COUNT(*) as total')
                ->groupBy('date')
                ->pluck('total', 'date');
        }

        if (in_array('wrm', $sections, true)) {
            $wrmDaily = $this->scopeMeaningfulOrder(
                WrmBongkarMuat::whereBetween('tanggal', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]),
                'wrm'
            )
                ->selectRaw('DATE(tanggal) as date, COUNT(*) as total')
                ->groupBy('date')
                ->pluck('total', 'date');
        }

        if (in_array('wpm', $sections, true)) {
            $wpmDaily = $this->scopeMeaningfulOrder(
                WpmBongkarMuat::whereBetween('tanggal', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]),
                'wpm'
            )
                ->selectRaw('DATE(tanggal) as date, COUNT(*) as total')
                ->groupBy('date')
                ->pluck('total', 'date');
        }

        $categories = [];
        $sWfgMuat = [];
        $sWfgBongkar = [];
        $sWrm = [];
        $sWpm = [];
        $sTotal = [];

        foreach (CarbonPeriod::create($startDate, $endDate) as $date) {
            $d = $date->format('Y-m-d');
            $categories[] = $date->format('d M');

            $v1 = (int) ($wfgMuatDaily[$d] ?? 0);
            $v2 = (int) ($wfgBongkarDaily[$d] ?? 0);
            $v3 = (int) ($wrmDaily[$d] ?? 0);
            $v4 = (int) ($wpmDaily[$d] ?? 0);

            $sWfgMuat[]    = $v1;
            $sWfgBongkar[] = $v2;
            $sWrm[]        = $v3;
            $sWpm[]        = $v4;
            $sTotal[]      = $v1 + $v2 + $v3 + $v4;
        }

        $series = [];
        if (in_array('wfg', $sections, true)) {
            $series[] = ['name' => 'WFG Muat',    'data' => $sWfgMuat,    'color' => '#4f46e5', 'type' => 'column'];
            $series[] = ['name' => 'WFG Bongkar', 'data' => $sWfgBongkar, 'color' => '#0ea5e9', 'type' => 'column'];
        }
        if (in_array('wrm', $sections, true)) {
            $series[] = ['name' => 'WRM Bongkar', 'data' => $sWrm, 'color' => '#f59e0b', 'type' => 'column'];
        }
        if (in_array('wpm', $sections, true)) {
            $series[] = ['name' => 'WPM Bongkar', 'data' => $sWpm, 'color' => '#10b981', 'type' => 'column'];
        }
        $series[] = ['name' => 'Total Truk', 'data' => $sTotal, 'color' => '#0f172a', 'type' => 'spline'];

        return response()->json([
            'status' => true,
            'data'   => [
                'categories' => $categories,
                'series'     => $series,
            ],
        ]);
    }

    // =========================================================================
    // 5. DONUT CHART: Status Distribution across Selected Section(s)
    // =========================================================================
    public function getChartStatus(Request $request)
    {
        $sections = $this->resolveSections($request);
        $counts = [
            'draft'     => 0,
            'submitted' => 0,
            'approved'  => 0,
            'finished'  => 0,
            'verified'  => 0,
            'rejected'  => 0,
        ];

        foreach ($sections as $sec) {
            $meta = $this->sectionMeta($sec);
            $q = $this->scopeMeaningfulOrder($meta['model']::query(), $sec);
            $this->applyDateRange($q, $request);

            $rows = $q->select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status')
                ->toArray();

            foreach ($rows as $st => $cnt) {
                $mappedKey = $st === 'loaded' ? 'approved' : $st;
                if (isset($counts[$mappedKey])) {
                    $counts[$mappedKey] += (int) $cnt;
                }
            }
        }

        $metaMap = [
            'draft'     => ['name' => 'Sedang Proses (Draft)', 'color' => '#64748b'],
            'submitted' => ['name' => 'Tunggu TTD Pengawas',   'color' => '#3b82f6'],
            'approved'  => ['name' => 'Tunggu TTD Sopir',      'color' => '#8b5cf6'],
            'finished'  => ['name' => 'Menunggu Verifikasi',   'color' => '#f59e0b'],
            'verified'  => ['name' => 'Terverifikasi',         'color' => '#10b981'],
            'rejected'  => ['name' => 'Ditolak',               'color' => '#ef4444'],
        ];

        $chartData = [];
        foreach ($metaMap as $key => $info) {
            if ($counts[$key] > 0) {
                $chartData[] = [
                    'name'  => $info['name'],
                    'y'     => $counts[$key],
                    'color' => $info['color'],
                ];
            }
        }

        return response()->json([
            'status' => true,
            'data'   => $chartData,
        ]);
    }

    // =========================================================================
    // 6. BAR CHART: Top Destinasi & Supplier/Vendor across Selected Section(s)
    // =========================================================================
    public function getChartDestination(Request $request)
    {
        $sections = $this->resolveSections($request);
        $partners = collect();

        if (in_array('wfg', $sections, true)) {
            // WFG Muat Destinations
            $destQ = BongkarMuat::join('wfg_master_destinasi', 'wfg_bongkar_muats.destinasi_id', '=', 'wfg_master_destinasi.id')
                ->where('wfg_bongkar_muats.status', '!=', 'rejected');
            if ($request->filled('start_date')) {
                $destQ->whereDate('wfg_bongkar_muats.tanggal', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $destQ->whereDate('wfg_bongkar_muats.tanggal', '<=', $request->end_date);
            }
            $destRows = $destQ->select('wfg_master_destinasi.destinasi as label', DB::raw('COUNT(*) as total'))
                ->groupBy('wfg_master_destinasi.id', 'wfg_master_destinasi.destinasi')
                ->get();

            foreach ($destRows as $r) {
                $partners->push(['label' => $r->label . ' (WFG)', 'total' => (int) $r->total, 'color' => '#4f46e5']);
            }

            // WFG Bongkar Vendors
            $wfgVenQ = BongkarMuat::where('tipe', 'bongkar')
                ->whereNotNull('supplier_vendor')
                ->where('supplier_vendor', '!=', '')
                ->where('status', '!=', 'rejected');
            $this->applyDateRange($wfgVenQ, $request);
            foreach ($wfgVenQ->select('supplier_vendor as label', DB::raw('COUNT(*) as total'))->groupBy('supplier_vendor')->get() as $r) {
                $partners->push(['label' => $r->label . ' (WFG)', 'total' => (int) $r->total, 'color' => '#0ea5e9']);
            }
        }

        if (in_array('wrm', $sections, true)) {
            $wrmVenQ = WrmBongkarMuat::whereNotNull('supplier_vendor')
                ->where('supplier_vendor', '!=', '')
                ->where('status', '!=', 'rejected');
            $this->applyDateRange($wrmVenQ, $request);
            foreach ($wrmVenQ->select('supplier_vendor as label', DB::raw('COUNT(*) as total'))->groupBy('supplier_vendor')->get() as $r) {
                $partners->push(['label' => $r->label . ' (WRM)', 'total' => (int) $r->total, 'color' => '#f59e0b']);
            }
        }

        if (in_array('wpm', $sections, true)) {
            $wpmVenQ = WpmBongkarMuat::whereNotNull('supplier_vendor')
                ->where('supplier_vendor', '!=', '')
                ->where('status', '!=', 'rejected');
            $this->applyDateRange($wpmVenQ, $request);
            foreach ($wpmVenQ->select('supplier_vendor as label', DB::raw('COUNT(*) as total'))->groupBy('supplier_vendor')->get() as $r) {
                $partners->push(['label' => $r->label . ' (WPM)', 'total' => (int) $r->total, 'color' => '#10b981']);
            }
        }

        $top = $partners->sortByDesc('total')->take(8)->values();

        return response()->json([
            'status' => true,
            'data'   => [
                'categories' => $top->pluck('label')->toArray(),
                'series'     => [
                    [
                        'name'         => 'Jumlah Aktivitas',
                        'colorByPoint' => true,
                        'data'         => $top->map(fn($p) => ['y' => $p['total'], 'color' => $p['color']])->toArray(),
                        'type'         => 'bar',
                    ],
                ],
            ],
        ]);
    }
}
