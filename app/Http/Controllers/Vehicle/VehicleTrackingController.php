<?php

namespace App\Http\Controllers\Vehicle;

use App\Events\VehicleStatusUpdated;
use App\Http\Controllers\Controller;
use App\Models\Vehicle\Location;
use App\Models\Vehicle\Vehicle;
use App\Models\Vehicle\VehicleItem;
use App\Models\Vehicle\VehicleTracking;
use App\Models\Vehicle\VehicleTransaction;
use App\Models\Vehicle\VehicleVendor;
use App\Models\User;
use App\Models\Wrm\MasterSupplierModel;
use App\Jobs\SendWhatsAppNotificationJob;
use App\Services\FonnteService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VehicleTrackingController extends Controller
{
    /**
     * Display the Real-time Monitoring Dashboard.
     */
    public function dashboard()
    {
        return view('dashboard.vehicle_dashboard');
    }

    /**
     * Display the Animated Visual Map Dashboard.
     */
    public function visualDashboard()
    {
        return view('dashboard.vehicle_visual');
    }

    /**
     * Display the Dedicated Kantong Parkir Dashboard.
     */
    public function parkirDashboard()
    {
        return view('dashboard.vehicle_parkir');
    }

    /**
     * Get real-time data for the dashboard via AJAX.
     */
    public function dashboardData()
    {
        // Catatan: Pengecekan SLA Overdue ditangani secara terpusat oleh Scheduler (routes/console.php)
        // agar tidak memicu notifikasi ganda akibat polling/refresh dashboard web.

        $locations = Location::all();

        // Get raw collection of active transactions
        $txCollection = VehicleTransaction::with(['vehicle', 'item', 'currentLocation', 'targetLocation', 'activeTracking'])
            ->where('status', '!=', 'completed')
            ->get();

        // Map active transactions for rendering
        $activeTransactions = $txCollection->map(function ($tx) {
            // Calculate current duration
            $currentTracking = $tx->activeTracking;

            $durationSeconds = 0;
            $isBottleneck = false;
            $limitMinutes = 0;

            if ($currentTracking) {
                $durationSeconds = abs(Carbon::now()->diffInSeconds($currentTracking->arrival_time, false));
            }

            return [
                'id' => $tx->id,
                'no_transaction' => $tx->no_transaction,
                'no_pol' => $tx->vehicle->no_pol,
                'vendor' => $tx->vendor,
                'nama_driver' => $tx->nama_driver,
                'no_hp_driver' => $tx->no_hp_driver,
                'jenis' => $tx->jenis,
                'item' => $tx->item ? $tx->item->name : 'N/A',
                'sku' => $tx->item ? $tx->item->sku : 'N/A',
                'no_spb' => $tx->no_spb,
                'qty_spb' => $tx->qty_spb,
                'current_location_code' => $tx->currentLocation->s_loc,
                'current_location_name' => $tx->currentLocation->name,
                'target_location_code' => $tx->targetLocation->s_loc,
                'target_location_name' => $tx->targetLocation->name,
                'status' => $tx->status,
                'qc_status' => $tx->qc_status,
                'unloading_status' => $tx->unloading_status,
                'no_antrian' => $tx->no_antrian,
                'queue_taken_time' => $tx->queue_taken_time ? $tx->queue_taken_time->format('Y-m-d H:i:s') : null,
                'start_sampling_time' => $tx->start_sampling_time ? $tx->start_sampling_time->format('Y-m-d H:i:s') : null,
                'finish_sampling_time' => $tx->finish_sampling_time ? $tx->finish_sampling_time->format('Y-m-d H:i:s') : null,
                'start_loading_time' => $tx->start_loading_time ? $tx->start_loading_time->format('Y-m-d H:i:s') : null,
                'finish_loading_time' => $tx->finish_loading_time ? $tx->finish_loading_time->format('Y-m-d H:i:s') : null,
                'timbangan_out_time' => $tx->timbangan_out_time ? $tx->timbangan_out_time->format('Y-m-d H:i:s') : null,
                'follow_up_time' => $tx->follow_up_time ? $tx->follow_up_time->format('Y-m-d H:i:s') : null,
                'check_in_time' => $tx->check_in_time ? $tx->check_in_time->format('Y-m-d H:i:s') : null,
                'arrival_time' => $currentTracking ? $currentTracking->arrival_time->format('Y-m-d H:i:s') : ($tx->check_in_time ? $tx->check_in_time->format('Y-m-d H:i:s') : null),
                'duration_seconds' => $durationSeconds,
                'limit_minutes' => $limitMinutes,
                'is_bottleneck' => $isBottleneck,
            ];
        });

        // Split into queues for the dashboard tables (exclude already completed & timbangan_out)
        $queues = [
            'WPM' => $activeTransactions->filter(function ($tx) {
                return ($tx['status'] === 'wpm' || $tx['target_location_code'] === 'C001')
                    && !in_array($tx['status'], ['timbangan_out', 'completed']);
            })->values(),
            'WRM' => $activeTransactions->filter(function ($tx) {
                return ($tx['status'] === 'wrm_bongkar' || $tx['target_location_code'] === 'B006')
                    && !in_array($tx['status'], ['timbangan_out', 'completed']);
            })->values(),
            'WFG' => $activeTransactions->filter(function ($tx) {
                return ($tx['status'] === 'wfg' || $tx['target_location_code'] === 'A001')
                    && !in_array($tx['status'], ['timbangan_out', 'completed']);
            })->values(),
            'SMU' => $activeTransactions->filter(function ($tx) {
                return ($tx['status'] === 'smu' || in_array($tx['target_location_code'], ['A002', 'SMU']))
                    && !in_array($tx['status'], ['timbangan_out', 'completed']);
            })->values(),
        ];

        // New KPIs Calculations for Gula & Import (Active transactions only)
        $itemKPIs = [
            'gula_tebu' => ['ton' => 0, 'truck' => 0],
            'gula_kelapa' => ['ton' => 0, 'truck' => 0],
            'gula_kelapa_grade_b' => ['ton' => 0, 'truck' => 0],
            'gula_pasir' => ['ton' => 0, 'truck' => 0],
            'import' => ['ton' => 0, 'truck' => 0],
        ];

        foreach ($txCollection as $tx) {
            if ($tx->status === 'completed' || $tx->check_out_time) {
                continue;
            }

            if ($tx->item) {
                $itemName = strtoupper(trim($tx->item->name));
                $rawQty = floatval($tx->qty_spb);
                // Konversi KG ke TON jika nilai >= 100 (misal 10000 kg -> 10 ton)
                $tonValue = $rawQty >= 100 ? ($rawQty / 1000) : $rawQty;

                if (str_contains($itemName, 'GULA KELAPA') && (str_contains($itemName, 'GRADE B') || str_ends_with($itemName, ' B'))) {
                    $itemKPIs['gula_kelapa_grade_b']['ton'] += $tonValue;
                    $itemKPIs['gula_kelapa_grade_b']['truck']++;
                } elseif (str_contains($itemName, 'GULA KELAPA')) {
                    $itemKPIs['gula_kelapa']['ton'] += $tonValue;
                    $itemKPIs['gula_kelapa']['truck']++;
                } elseif (str_contains($itemName, 'GULA TEBU')) {
                    $itemKPIs['gula_tebu']['ton'] += $tonValue;
                    $itemKPIs['gula_tebu']['truck']++;
                } elseif (str_contains($itemName, 'GULA PASIR')) {
                    $itemKPIs['gula_pasir']['ton'] += $tonValue;
                    $itemKPIs['gula_pasir']['truck']++;
                } elseif (str_contains($itemName, 'IMPORT')) {
                    $itemKPIs['import']['ton'] += $tonValue;
                    $itemKPIs['import']['truck']++;
                }
            }
        }

        // Completed transactions today (for "Out" counters)
        $todayCompletedTransactions = VehicleTransaction::with(['targetLocation', 'vehicle', 'item'])
            ->where(function ($q) {
                $q->where('status', 'completed')
                    ->orWhereNotNull('check_out_time');
            })
            ->where(function ($q) {
                $q->whereDate('check_out_time', Carbon::today())
                    ->orWhere(function ($sub) {
                        $sub->whereNull('check_out_time')
                            ->whereDate('updated_at', Carbon::today());
                    });
            })
            ->get();

        $slipsheetIn = $activeTransactions->filter(function ($tx) {
            return strtolower(trim($tx['jenis'] ?? '')) === 'slipsheet'
                && !in_array($tx['status'], ['completed', 'timbangan_out']);
        })->count();
        $slipsheetOut = $todayCompletedTransactions->filter(function ($tx) {
            return strtolower(trim($tx->jenis ?? '')) === 'slipsheet';
        })->count();

        $curahIn = $activeTransactions->filter(function ($tx) {
            return strtolower(trim($tx['jenis'] ?? '')) === 'curah'
                && !in_array($tx['status'], ['completed', 'timbangan_out']);
        })->count();
        $curahOut = $todayCompletedTransactions->filter(function ($tx) {
            return strtolower(trim($tx->jenis ?? '')) === 'curah';
        })->count();

        $smuIn = $queues['SMU']->count();
        $smuOut = $todayCompletedTransactions->filter(function ($tx) {
            $sLoc = $tx->targetLocation->s_loc ?? '';
            $name = strtoupper($tx->targetLocation->name ?? '');
            return in_array($sLoc, ['A002', 'SMU']) || str_contains($name, 'SMU');
        })->count();

        $wpmIn = $queues['WPM']->count();
        $wpmOut = $todayCompletedTransactions->filter(function ($tx) {
            $sLoc = $tx->targetLocation->s_loc ?? '';
            $name = strtoupper($tx->targetLocation->name ?? '');
            return $sLoc === 'C001' || str_contains($name, 'WPM');
        })->count();

        $wrmIn = $queues['WRM']->count();
        $wrmOut = $todayCompletedTransactions->filter(function ($tx) {
            $sLoc = $tx->targetLocation->s_loc ?? '';
            $name = strtoupper($tx->targetLocation->name ?? '');
            return $sLoc === 'B006' || str_contains($name, 'WRM');
        })->count();

        // Area counts
        $counts = [
            'total' => $activeTransactions->count(),
            'wpm' => $queues['WPM']->count(),
            'wrm' => $queues['WRM']->count(),
            'wfg' => $queues['WFG']->count(),
            'smu' => $queues['SMU']->count(),
            'bottlenecks' => 0,

            // New granular counters
            'item_kpis' => $itemKPIs,
            'slipsheet' => ['in' => $slipsheetIn, 'out' => $slipsheetOut],
            'curah' => ['in' => $curahIn, 'out' => $curahOut],
            'smu_details' => ['in' => $smuIn, 'out' => $smuOut],
            'wpm_details' => ['in' => $wpmIn, 'out' => $wpmOut],
            'wrm_details' => ['in' => $wrmIn, 'out' => $wrmOut],
        ];

        // Recent activity feed (last 10 movements)
        $recentActivities = VehicleTracking::with(['transaction.vehicle', 'location'])
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($track) {
                return [
                    'id' => $track->id,
                    'no_pol' => $track->transaction->vehicle->no_pol,
                    'location_name' => $track->location->name,
                    'location_code' => $track->location->s_loc,
                    'arrival_time' => $track->arrival_time->format('H:i:s'),
                    'departure_time' => $track->departure_time ? $track->departure_time->format('H:i:s') : null,
                    'duration_seconds' => $track->duration_seconds,
                    'status_notes' => $track->status_notes,
                    'time_ago' => $track->arrival_time->diffForHumans(),
                ];
            });

        $recentCheckouts = $todayCompletedTransactions->sortByDesc('check_out_time')->take(5)->map(function ($tx) {
            return [
                'id' => $tx->id,
                'no_pol' => $tx->vehicle ? $tx->vehicle->no_pol : '-',
                'nama_driver' => $tx->nama_driver,
                'vendor' => $tx->vendor,
                'item' => $tx->item ? $tx->item->name : '-',
                'status' => 'completed',
                'check_out_time' => $tx->check_out_time ? $tx->check_out_time->format('Y-m-d H:i:s') : null,
            ];
        })->values();

        return response()->json([
            'queues' => $queues,
            'counts' => $counts,
            'activities' => $recentActivities,
            'transactions' => $activeTransactions,
            'recent_checkouts' => $recentCheckouts
        ]);
    }

    /**
     * Get real-time Parking Pocket (Kantong Parkir) and slot data directly from API.
     */
    public function kantongParkirData(Request $request)
    {
        try {
            $baseUrl = env('MYBAS_API_URL', 'http://127.0.0.1:8081');
            $response = Http::timeout(4)->get(rtrim($baseUrl, '/') . '/api/kantong-parkir');

            if ($response->successful()) {
                $payload = $response->json();
                if (!empty($payload['data']) && count($payload['data']) > 0) {
                    // Normalize slots so nomor_slot, no_pol, and status are consistently accessible
                    $occupiedPlates = [];
                    foreach ($payload['data'] as &$zone) {
                        if (!empty($zone['slots']) && is_array($zone['slots'])) {
                            foreach ($zone['slots'] as $idx => &$slot) {
                                if (!isset($slot['nomor_slot'])) {
                                    $slot['nomor_slot'] = $idx + 1;
                                }
                                if (!empty($slot['active_vehicle'])) {
                                    if (empty($slot['active_vehicle']['no_pol'])) {
                                        $slot['active_vehicle']['no_pol'] = $slot['active_vehicle']['no_polisi'] ?? null;
                                    }
                                    if (empty($slot['active_vehicle']['no_polisi'])) {
                                        $slot['active_vehicle']['no_polisi'] = $slot['active_vehicle']['no_pol'] ?? null;
                                    }
                                    if (!empty($slot['active_vehicle']['no_pol'])) {
                                        $occupiedPlates[] = strtoupper(str_replace(' ', '', $slot['active_vehicle']['no_pol']));
                                    }
                                }
                            }
                        }
                    }
                    unset($zone); // break reference

                    // Sinkronisasi: Pastikan truk di DB Warehouse yang sedang antri/menunggu bongkar-muat
                    // (start_loading_time masih NULL) TETAP muncul di slot parkir meskipun sudah ambil nomor antrian.
                    $waitingVehicles = VehicleTransaction::with(['vehicle', 'item', 'currentLocation', 'targetLocation'])
                        ->where('status', '!=', 'completed')
                        ->where(function ($q) {
                            $q->whereIn('status', ['check_in', 'antri_sampling', 'parkir', 'timbangan_in', 'sampling'])
                                ->orWhere(function ($sub) {
                                    $sub->whereIn('status', ['wfg', 'smu', 'wpm', 'wrm'])
                                        ->whereNull('start_loading_time');
                                });
                        })
                        ->orderBy('id', 'desc')
                        ->get();

                    foreach ($waitingVehicles as $tx) {
                        $plateRaw = $tx->vehicle ? $tx->vehicle->no_pol : null;
                        if (!$plateRaw) continue;
                        $plateClean = strtoupper(str_replace(' ', '', $plateRaw));
                        if (in_array($plateClean, $occupiedPlates)) continue;

                        $st = strtolower($tx->status ?? '');
                        $prefZone = 'BAS01';
                        if ($st === 'wfg' || $st === 'smu') $prefZone = 'BAS04';
                        elseif ($st === 'wrm') $prefZone = 'BAS02';
                        elseif ($st === 'wpm') $prefZone = 'BAS05';

                        $assigned = false;
                        // Coba tempatkan di zona preferensi
                        foreach ($payload['data'] as &$zone) {
                            if (($zone['kode_zona'] ?? '') === $prefZone && !empty($zone['slots'])) {
                                foreach ($zone['slots'] as &$slot) {
                                    if (empty($slot['active_vehicle']) && ($slot['status_slot'] ?? '') !== 'terisi') {
                                        $slot['status_slot'] = 'terisi';
                                        $slot['is_tersedia'] = false;
                                        $slot['active_vehicle'] = [
                                            'id' => $tx->id,
                                            'no_polisi' => $plateRaw,
                                            'no_pol' => $plateRaw,
                                            'nama_driver' => $tx->vehicle->nama_driver ?? 'Driver Logistik',
                                            'no_hp_driver' => $tx->vehicle->no_hp_driver ?? '-',
                                            'jenis_kendaraan' => $tx->vehicle->jenis_truk ?? 'Truk',
                                            'waktu_masuk' => $tx->created_at ? $tx->created_at->format('d-m-Y H:i:s') : Carbon::now()->format('d-m-Y H:i:s'),
                                            'durasi_parkir' => $tx->created_at ? $tx->created_at->diffForHumans() : 'Standby Parkir',
                                            'catatan' => 'Antrian ' . ($tx->no_antrian ?? '-') . ' - Menunggu Panggilan Dock'
                                        ];
                                        $occupiedPlates[] = $plateClean;
                                        $assigned = true;
                                        break;
                                    }
                                }
                            }
                            if ($assigned) break;
                        }
                        unset($zone);

                        // Fallback ke slot kosong manapun jika zona preferensi penuh
                        if (!$assigned) {
                            foreach ($payload['data'] as &$zone) {
                                if (!empty($zone['slots'])) {
                                    foreach ($zone['slots'] as &$slot) {
                                        if (empty($slot['active_vehicle']) && ($slot['status_slot'] ?? '') !== 'terisi') {
                                            $slot['status_slot'] = 'terisi';
                                            $slot['is_tersedia'] = false;
                                            $slot['active_vehicle'] = [
                                                'id' => $tx->id,
                                                'no_polisi' => $plateRaw,
                                                'no_pol' => $plateRaw,
                                                'nama_driver' => $tx->vehicle->nama_driver ?? 'Driver Logistik',
                                                'no_hp_driver' => $tx->vehicle->no_hp_driver ?? '-',
                                                'jenis_kendaraan' => $tx->vehicle->jenis_truk ?? 'Truk',
                                                'waktu_masuk' => $tx->created_at ? $tx->created_at->format('d-m-Y H:i:s') : Carbon::now()->format('d-m-Y H:i:s'),
                                                'durasi_parkir' => $tx->created_at ? $tx->created_at->diffForHumans() : 'Standby Parkir',
                                                'catatan' => 'Antrian ' . ($tx->no_antrian ?? '-') . ' - Menunggu Panggilan Dock'
                                            ];
                                            $occupiedPlates[] = $plateClean;
                                            $assigned = true;
                                            break;
                                        }
                                    }
                                }
                                if ($assigned) break;
                            }
                            unset($zone);
                        }
                    }

                    // Hitung ulang summary zona dan summary_all
                    $totalSlotsAll = 0;
                    $totalTerisiAll = 0;
                    foreach ($payload['data'] as &$zone) {
                        $cap = $zone['summary']['kapasitas_total'] ?? count($zone['slots'] ?? []);
                        $terisi = 0;
                        if (!empty($zone['slots'])) {
                            foreach ($zone['slots'] as $s) {
                                if (!empty($s['active_vehicle']) || ($s['status_slot'] ?? '') === 'terisi') {
                                    $terisi++;
                                }
                            }
                        }
                        $kosong = max(0, $cap - $terisi);
                        $zone['summary']['kapasitas_total'] = $cap;
                        $zone['summary']['slot_terisi'] = $terisi;
                        $zone['summary']['slot_kosong'] = $kosong;
                        $zone['summary']['occupancy_percentage'] = $cap > 0 ? round(($terisi / $cap) * 100, 1) : 0;
                        $totalSlotsAll += $cap;
                        $totalTerisiAll += $terisi;
                    }
                    unset($zone);

                    $payload['summary_all'] = [
                        'total_zona' => count($payload['data']),
                        'total_slot' => $totalSlotsAll,
                        'total_terisi' => $totalTerisiAll,
                        'total_kosong' => max(0, $totalSlotsAll - $totalTerisiAll),
                        'global_occupancy_percentage' => $totalSlotsAll > 0 ? round(($totalTerisiAll / $totalSlotsAll) * 100, 1) : 0
                    ];

                    return response()->json($payload);
                }
            }
        } catch (\Throwable $th) {
            // Log or pass down to fallback
        }

        // Fallback: Generate the 8 internal company parking zones as specified by user
        $fallback = $this->getDefaultKantongParkirData();
        return response()->json($fallback);
    }

    /**
     * Generate standard internal 8-zone parking layout with active vehicle mapping.
     */
    private function getDefaultKantongParkirData()
    {
        $zoneSpecs = [
            ['nama_zona' => 'zona bas01', 'code' => 'BAS01', 'capacity' => 17],
            ['nama_zona' => 'zona bas02', 'code' => 'BAS02', 'capacity' => 7],
            ['nama_zona' => 'zona bas03', 'code' => 'BAS03', 'capacity' => 4],
            ['nama_zona' => 'zona bas04', 'code' => 'BAS04', 'capacity' => 16],
            ['nama_zona' => 'zona bas05', 'code' => 'BAS05', 'capacity' => 5],
            ['nama_zona' => 'zona bas06', 'code' => 'BAS06', 'capacity' => 2],
            ['nama_zona' => 'zona bas07', 'code' => 'BAS07', 'capacity' => 6],
            ['nama_zona' => 'zona bas08', 'code' => 'BAS08', 'capacity' => 3],
        ];

        // Fetch active waiting/checking-in transactions to populate realistic occupied slots
        $waitingVehicles = VehicleTransaction::with(['vehicle', 'item', 'currentLocation', 'targetLocation'])
            ->where('status', '!=', 'completed')
            ->where(function ($q) {
                $q->whereIn('status', ['check_in', 'antri_sampling', 'parkir', 'timbangan_in', 'sampling'])
                    ->orWhere(function ($sub) {
                        $sub->whereIn('status', ['wfg', 'smu', 'wpm', 'wrm'])
                            ->whereNull('start_loading_time');
                    });
            })
            ->orderBy('id', 'desc')
            ->get();

        $vehicleIndex = 0;
        $totalVehicles = $waitingVehicles->count();
        $totalSlots = 0;
        $totalTerisi = 0;

        $zonesData = [];
        $slotGlobalId = 1;

        foreach ($zoneSpecs as $spec) {
            $slots = [];
            $zoneCapacity = $spec['capacity'];
            $totalSlots += $zoneCapacity;
            $zoneTerisi = 0;

            for ($i = 1; $i <= $zoneCapacity; $i++) {
                $slotCode = sprintf('%s-%02d', $spec['code'], $i);
                $isOccupied = false;
                $activeVehicle = null;

                // Assign waiting vehicle if available
                if ($vehicleIndex < $totalVehicles) {
                    $vTx = $waitingVehicles[$vehicleIndex];
                    $isOccupied = true;
                    $activeVehicle = [
                        'id' => $vTx->id,
                        'no_polisi' => $vTx->vehicle ? $vTx->vehicle->no_pol : 'B ' . rand(1000, 9999) . ' BAS',
                        'vendor' => $vTx->vendor ?? 'PT Mitra Logistik',
                        'nama_driver' => $vTx->nama_driver ?? 'Driver ' . $vTx->id,
                        'no_hp_driver' => $vTx->no_hp_driver ?? '-',
                        'item' => $vTx->item ? $vTx->item->name : 'Material Produksi',
                        'no_spb' => $vTx->no_spb ?? '-',
                        'status' => $vTx->status,
                        'target_location' => $vTx->targetLocation ? $vTx->targetLocation->name : 'Gedung Pabrik',
                        'waktu_masuk' => $vTx->check_in_time ? $vTx->check_in_time->format('Y-m-d H:i:s') : Carbon::now()->subMinutes(rand(10, 120))->format('Y-m-d H:i:s'),
                    ];
                    $vehicleIndex++;
                    $zoneTerisi++;
                    $totalTerisi++;
                }

                $slots[] = [
                    'id' => $slotGlobalId++,
                    'kode_slot' => $slotCode,
                    'nomor_slot' => $i,
                    'status_slot' => $isOccupied ? 'terisi' : 'kosong',
                    'active_vehicle' => $activeVehicle,
                ];
            }

            $zonesData[] = [
                'id' => $spec['code'],
                'nama_zona' => $spec['nama_zona'],
                'kode_zona' => $spec['code'],
                'kapasitas' => $zoneCapacity,
                'total_terisi' => $zoneTerisi,
                'total_kosong' => $zoneCapacity - $zoneTerisi,
                'slots' => $slots,
            ];
        }

        $totalKosong = $totalSlots - $totalTerisi;
        $occupancyPct = $totalSlots > 0 ? round(($totalTerisi / $totalSlots) * 100) : 0;

        return [
            'success' => true,
            'source' => 'internal_live_sync',
            'data' => $zonesData,
            'summary_all' => [
                'total_zona' => count($zonesData),
                'total_slot' => $totalSlots,
                'total_terisi' => $totalTerisi,
                'total_kosong' => $totalKosong,
                'global_occupancy_percentage' => $occupancyPct,
            ]
        ];
    }

    /**
     * Release a slot in Kantong Parkir via API proxy to MyBAS.
     */
    public function kantongParkirRelease(Request $request)
    {
        try {
            $baseUrl = env('MYBAS_API_URL', 'http://127.0.0.1:8081');
            $response = Http::timeout(5)->post(rtrim($baseUrl, '/') . '/api/kantong-parkir/release', [
                'no_polisi' => $request->input('no_polisi'),
                'slot_id' => $request->input('slot_id'),
                'keterangan' => $request->input('keterangan') ?? 'Release manual dari warehouse dashboard'
            ]);

            return response()->json($response->json(), $response->status());
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal terhubung ke API MyBAS: ' . $th->getMessage()
            ], 500);
        }
    }

    /**
     * Internal helper to release vehicle from external Kantong Parkir slot in MyBAS.
     */
    public function releaseKantongParkirSlot($noPol, $keterangan = null)
    {
        try {
            if (!$noPol) return;
            $baseUrl = env('MYBAS_API_URL', 'http://127.0.0.1:8081');
            $url = rtrim($baseUrl, '/') . '/api/kantong-parkir/release';

            Http::timeout(3)->post($url, [
                'no_polisi' => $noPol,
                'keterangan' => $keterangan ?? 'Dipanggil ke dock / antrian warehouse'
            ]);
        } catch (\Throwable $th) {
            Log::warning("Gagal mengirim release parkir ke MyBAS untuk {$noPol}: " . $th->getMessage());
        }
    }

    public function timbanganIndex(Request $request)
    {
        $items = VehicleItem::orderBy('name')->get();
        $targetLocations = Location::where('s_loc', '!=', 'TMB')->get();
        $vendors = VehicleVendor::orderBy('name')->get();

        $todayTransactions = VehicleTransaction::with(['vehicle', 'item', 'targetLocation'])
            ->whereNull('check_out_time')
            ->latest()
            ->get();

        return view('vehicle.monitoring.timbangan', compact('items', 'targetLocations', 'vendors', 'todayTransactions'));
    }

    /**
     * Get Timbangan active transaction data via AJAX (not checked out).
     */
    public function timbanganData(Request $request)
    {
        // Self-heal: pastikan transaksi yang sudah memiliki check_out_time berstatus completed
        VehicleTransaction::whereNotNull('check_out_time')
            ->where('status', 'timbangan_out')
            ->update(['status' => 'completed']);

        $transactions = VehicleTransaction::with(['vehicle', 'item', 'targetLocation', 'currentLocation'])
            ->whereNull('check_out_time')
            ->latest()
            ->get()
            ->map(function ($tx) {
                return [
                    'id' => $tx->id,
                    'no_transaction' => $tx->no_transaction,
                    'no_pol' => $tx->vehicle ? $tx->vehicle->no_pol : 'N/A',
                    'jenis' => ucfirst($tx->jenis),
                    'jenis_raw' => strtolower($tx->jenis),
                    'item_id' => $tx->item_id,
                    'item_name' => $tx->item ? $tx->item->name : '-',
                    'vendor' => $tx->vendor,
                    'nama_driver' => $tx->nama_driver,
                    'no_hp_driver' => $tx->no_hp_driver,
                    'trnvisitorid' => $tx->trnvisitorid ?? '-',
                    'checkin_pos1' => $tx->checkin_pos1 ? $tx->checkin_pos1->format('d-m-Y H:i') : '-',
                    'checkin_pos1_date' => $tx->checkin_pos1 ? $tx->checkin_pos1->format('d-m-Y') : '-',
                    'checkin_pos1_clock' => $tx->checkin_pos1 ? $tx->checkin_pos1->format('H:i') : '-',
                    'no_spb' => $tx->no_spb ?? '-',
                    'qty_spb' => $tx->qty_spb ? number_format($tx->qty_spb, 2) : '-',
                    'target_loc' => $tx->target_location_id,
                    'target_sloc' => $tx->targetLocation ? $tx->targetLocation->s_loc : '-',
                    'target_name' => $tx->targetLocation ? $tx->targetLocation->name : '-',
                    'current_loc_code' => $tx->currentLocation ? $tx->currentLocation->s_loc : '-',
                    'current_loc_name' => $tx->currentLocation ? $tx->currentLocation->name : '-',
                    'status' => $tx->status,
                    'qc_status' => $tx->qc_status,
                    'unloading_status' => $tx->unloading_status ?? 'pending',
                    'no_antrian' => $tx->no_antrian,
                    'check_in_time' => $tx->check_in_time ? $tx->check_in_time->format('d-m-Y H:i') : '-',
                    'check_out_time' => $tx->check_out_time ? $tx->check_out_time->format('d-m-Y H:i') : '-',
                    'check_in_date' => $tx->check_in_time ? $tx->check_in_time->format('d-m-Y') : '-',
                    'check_in_clock' => $tx->check_in_time ? $tx->check_in_time->format('H:i') : '-',
                    'check_out_date' => $tx->check_out_time ? $tx->check_out_time->format('d-m-Y') : '-',
                    'check_out_clock' => $tx->check_out_time ? $tx->check_out_time->format('H:i') : '-',
                    'start_loading_time' => $tx->start_loading_time ? $tx->start_loading_time->format('H:i') : null,
                    'finish_loading_time' => $tx->finish_loading_time ? $tx->finish_loading_time->format('H:i') : null,
                    'timbangan_out_time' => $tx->timbangan_out_time ? $tx->timbangan_out_time->format('d-m-Y H:i') : '-',
                    'timbangan_out_date' => $tx->timbangan_out_time ? $tx->timbangan_out_time->format('d-m-Y') : '-',
                    'timbangan_out_clock' => $tx->timbangan_out_time ? $tx->timbangan_out_time->format('H:i') : '-',
                    'start_sampling_time' => $tx->start_sampling_time ? $tx->start_sampling_time->format('H:i') : null,
                    'finish_sampling_time' => $tx->finish_sampling_time ? $tx->finish_sampling_time->format('H:i') : null,
                    'follow_up_time' => $tx->follow_up_time ? $tx->follow_up_time->format('H:i') : null,
                    'follow_up_timestamp' => $tx->follow_up_time ? $tx->follow_up_time->timestamp : null,
                    'follow_up_target' => $tx->follow_up_target,
                    'follow_up_notes' => $tx->follow_up_notes,
                    'wa_driver_cooldown_until' => (($waCd = Cache::get("timbangan_wa_driver_cooldown_{$tx->id}")) && (int) $waCd > time()) ? (int) $waCd : null,
                ];
            });

        $pendingFollowups = Cache::get('unregistered_vehicle_followups', []);

        return response()->json([
            'transactions' => $transactions,
            'pending_followups' => array_values($pendingFollowups)
        ]);
    }

    /**
     * Show details of a single transaction for editing.
     */
    public function timbanganShow($id)
    {
        try {
            $transaction = VehicleTransaction::with(['vehicle', 'item', 'targetLocation'])->findOrFail($id);
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $transaction->id,
                    'no_pol' => $transaction->vehicle->no_pol,
                    'jenis' => $transaction->jenis,
                    'target_loc' => $transaction->target_location_id,
                    'item_id' => $transaction->item_id,
                    'vendor' => $transaction->vendor,
                    'nama_driver' => $transaction->nama_driver,
                    'no_hp_driver' => $transaction->no_hp_driver,
                    'trnvisitorid' => $transaction->trnvisitorid,
                    'checkin_pos1' => $transaction->checkin_pos1 ? $transaction->checkin_pos1->format('Y-m-d H:i:s') : null,
                    'no_spb' => $transaction->no_spb,
                    'qty_spb' => $transaction->qty_spb,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data transaksi tidak ditemukan: ' . $e->getMessage()
            ], 404);
        }
    }

    /**
     * Autocomplete for vehicle search.
     */
    public function autocompleteVehicle(Request $request)
    {
        $search = $request->get('term');
        $vehicles = Vehicle::where('no_pol', 'LIKE', '%' . $search . '%')
            ->take(10)
            ->get()
            ->map(function ($v) {
                return [
                    'id' => $v->id,
                    'value' => $v->no_pol,
                    'vendor' => $v->vendor,
                ];
            });

        return response()->json($vehicles);
    }

    /**
     * Lookup driver info from previous transactions for a given plate number.
     */
    public function driverLookup(Request $request)
    {
        $nopol = strtoupper(str_replace(' ', '', $request->get('no_pol', '')));
        if (empty($nopol)) {
            return response()->json(['found' => false]);
        }

        $lastTx = VehicleTransaction::whereHas('vehicle', function ($q) use ($nopol) {
            $q->where(DB::raw("REPLACE(UPPER(no_pol), ' ', '')"), $nopol);
        })
            ->whereNotNull('nama_driver')
            ->where('nama_driver', '!=', '')
            ->latest('id')
            ->first();

        if ($lastTx) {
            return response()->json([
                'found' => true,
                'nama_driver' => $lastTx->nama_driver,
                'no_hp_driver' => $lastTx->no_hp_driver,
                'vendor' => $lastTx->vendor
            ]);
        }

        return response()->json(['found' => false]);
    }

    /**
     * Get supplier data from external API.
     */
    public function getSupplierData(Request $request)
    {
        try {
            $response = Http::connectTimeout(5)
                ->timeout(10)
                ->get(env('MYBAS_API_URL') . '/api/supplier-data');

            if ($response->successful()) {
                $payload = $response->json();

                if (isset($payload['success']) && $payload['success'] && isset($payload['data']) && is_array($payload['data'])) {
                    // Fetch plate numbers of vehicles currently in the yard (not completed)
                    $activeNopols = VehicleTransaction::where('status', '!=', 'completed')
                        ->with('vehicle')
                        ->get()
                        ->map(function ($tx) {
                            return $tx->vehicle ? strtoupper(str_replace(' ', '', $tx->vehicle->no_pol)) : null;
                        })
                        ->filter()
                        ->toArray();

                    // Filter out vehicles that are already active in the local tracking system
                    $filteredData = array_values(array_filter($payload['data'], function ($item) use ($activeNopols) {
                        if (!isset($item['nopol'])) {
                            return true;
                        }
                        $cleanNopol = strtoupper(str_replace(' ', '', $item['nopol']));
                        return !in_array($cleanNopol, $activeNopols);
                    }));

                    $payload['data'] = $filteredData;
                    if (isset($payload['count'])) {
                        $payload['count'] = count($filteredData);
                    }
                }

                return response()->json($payload);
            }

            return response()->json([
                'success' => false,
                'message' => 'API returned status code ' . $response->status(),
                'data' => []
            ], $response->status());
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to connect to supplier API: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    /**
     * Find supplier data by vehicle plate number from external API.
     */
    private function findSupplierByNopol(string $noPol): ?array
    {
        try {
            $cleanNoPol = preg_replace('/[^A-Z0-9]/', '', strtoupper($noPol));
            if (empty($cleanNoPol)) {
                return null;
            }

            $apiUrl = env('MYBAS_API_URL');
            if (!$apiUrl) {
                return null;
            }

            $response = Http::connectTimeout(5)
                ->timeout(10)
                ->get($apiUrl . '/api/supplier-data');

            if ($response->successful()) {
                $payload = $response->json();
                if (isset($payload['data']) && is_array($payload['data'])) {
                    $matches = [];
                    foreach ($payload['data'] as $item) {
                        if (isset($item['nopol'])) {
                            $itemNopol = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $item['nopol']));
                            if ($itemNopol === $cleanNoPol) {
                                $matches[] = $item;
                            }
                        }
                    }

                    if (!empty($matches)) {
                        usort($matches, function ($a, $b) {
                            $tA = !empty($a['checkin_pos1']) ? strtotime((string) $a['checkin_pos1']) : 0;
                            $tB = !empty($b['checkin_pos1']) ? strtotime((string) $b['checkin_pos1']) : 0;
                            return $tB <=> $tA;
                        });
                        return $matches[0];
                    }
                }
            }
        } catch (\Exception $e) {
            Log::warning('Failed to find supplier data by nopol from API: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Store Vehicle Check-In at scales.
     */
    public function timbanganCheckIn(Request $request)
    {
        $request->validate([
            'no_pol' => 'required|string|max:20',
            'vendor' => 'nullable|string|max:100',
            'nama_driver' => 'nullable|string|max:255',
            'no_hp_driver' => 'nullable|string|max:50',
            'checkin_pos1' => 'nullable|date',
            'trnvisitorid' => 'nullable|string|max:100',
            'jenis' => 'required|string|in:bongkaran,slipsheet,curah,retur',
            'item_id' => 'required|exists:vehicle_items,id',
            'no_spb' => 'nullable|string|max:50',
            'qty_spb' => 'nullable|numeric|min:0',
            'target_location_id' => 'required|exists:locations,id',
        ]);

        $noPol = strtoupper(preg_replace('/\s+/', '', trim((string) $request->no_pol)));
        $namaDriver = $request->nama_driver;
        $noHpDriver = $request->no_hp_driver;
        $checkinPos1 = $request->checkin_pos1;
        $trnvisitorid = $request->trnvisitorid;
        $vendor = $request->vendor;
        $matchedSupplier = null;

        // Selalu cek API MyBAS ketika trnvisitorid/checkin_pos1/driver belum lengkap agar data Pos 1 & driver akurat
        if (empty($trnvisitorid) || empty($checkinPos1) || empty($namaDriver) || empty($noHpDriver)) {
            $matchedSupplier = $this->findSupplierByNopol($noPol);
            if ($matchedSupplier) {
                if (!empty($matchedSupplier['nama_driver'])) {
                    $namaDriver = $matchedSupplier['nama_driver'];
                }
                if (!empty($matchedSupplier['no_hp_driver'])) {
                    $noHpDriver = $matchedSupplier['no_hp_driver'];
                }
                if (!empty($matchedSupplier['trnvisitorid'])) {
                    $trnvisitorid = $matchedSupplier['trnvisitorid'];
                }
                if (!empty($matchedSupplier['checkin_pos1'])) {
                    $checkinPos1 = $matchedSupplier['checkin_pos1'];
                }
                if (empty($vendor) && !empty($matchedSupplier['nama_perusahaan'])) {
                    $cleanedVendor = trim($matchedSupplier['nama_perusahaan']);
                    if (str_starts_with($cleanedVendor, '- ')) {
                        $cleanedVendor = trim(substr($cleanedVendor, 2));
                    } elseif (str_starts_with($cleanedVendor, '-')) {
                        $cleanedVendor = trim(substr($cleanedVendor, 1));
                    }
                    $vendor = $cleanedVendor;
                }

                Log::info("Timbangan Check-In MyBAS auto-sync untuk {$noPol}", [
                    'trnvisitorid' => $trnvisitorid,
                    'checkin_pos1' => $checkinPos1,
                    'nama_driver'  => $namaDriver,
                ]);
            }
        }

        // Fallback: cek riwayat transaksi lokal hanya jika tidak ditemukan di MyBAS dan masih ada field kosong
        if (!$matchedSupplier && (empty($namaDriver) || empty($noHpDriver))) {
            $lastTx = VehicleTransaction::whereHas('vehicle', function ($q) use ($noPol) {
                $q->where(DB::raw("REPLACE(UPPER(no_pol), ' ', '')"), $noPol);
            })
                ->whereNotNull('nama_driver')
                ->where('nama_driver', '!=', '')
                ->latest('id')
                ->first();

            if ($lastTx) {
                if (empty($namaDriver)) $namaDriver = $lastTx->nama_driver;
                if (empty($noHpDriver)) $noHpDriver = $lastTx->no_hp_driver;
                if (empty($vendor)) $vendor = $lastTx->vendor;
            }
        }

        try {
            DB::beginTransaction();

            // Validasi truk tidak boleh duplikasi jika masih ada transaksi aktif
            // $activeTransaction = VehicleTransaction::whereHas('vehicle', function ($q) use ($noPol) {
            //     $q->where(DB::raw("REPLACE(UPPER(no_pol), ' ', '')"), $noPol);
            // })
            //     ->where(function ($q) {
            //         $q->whereNull('check_out_time')
            //             ->orWhere('status', '!=', 'completed');
            //     })
            //     ->with(['currentLocation', 'targetLocation'])
            //     ->latest()
            //     ->first();

            // if ($activeTransaction) {
            //     $currentLocName = $activeTransaction->currentLocation ? $activeTransaction->currentLocation->name : ($activeTransaction->targetLocation ? $activeTransaction->targetLocation->name : 'Warehouse');
            //     throw new \Exception("Kendaraan dengan No. Polisi {$request->no_pol} masih aktif dalam sistem (No. Transaksi: {$activeTransaction->no_transaction}, Posisi: {$currentLocName}, Status: {$activeTransaction->status}). Harap selesaikan transaksi sebelumnya terlebih dahulu.");
            // }

            // Validate target area based on jenis
            $targetLoc = Location::findOrFail($request->target_location_id);
            $jenis = $request->jenis;
            if (in_array($jenis, ['slipsheet', 'curah'])) {
                if (!in_array($targetLoc->s_loc, ['A001', 'A002', 'B006'])) {
                    throw new \Exception('Untuk jenis slipsheet atau curah, hanya boleh memilih tujuan area WFG (A001), SMU, atau WRM (B006).');
                }
            } elseif ($jenis === 'retur') {
                if (!in_array($targetLoc->s_loc, ['B006', 'C001'])) {
                    throw new \Exception('Untuk jenis retur, hanya boleh memilih tujuan area WRM (B006) atau WPM (C001).');
                }
            }

            $vendorName = trim($vendor ?? '');
            if ($vendorName) {
                VehicleVendor::firstOrCreate(['name' => $vendorName]);
            }

            // Find or create vehicle
            $vehicle = Vehicle::updateOrCreate(
                ['no_pol' => $noPol],
                [
                    'vendor' => $vendorName ?: $vendor
                ]
            );

            // Generate transaction number: TRX-YYYYMMDD-XXXX
            $datePrefix = Carbon::now()->format('Ymd');
            $maxTransaction = VehicleTransaction::where('no_transaction', 'LIKE', 'VHC-' . $datePrefix . '-%')
                ->orderBy('no_transaction', 'desc')
                ->first();

            if ($maxTransaction) {
                $parts = explode('-', $maxTransaction->no_transaction);
                $lastSequence = intval(end($parts));
                $sequenceNum = $lastSequence + 1;
            } else {
                $sequenceNum = 1;
            }

            $sequence = str_pad($sequenceNum, 4, '0', STR_PAD_LEFT);
            $noTransaction = 'VHC-' . $datePrefix . '-' . $sequence;

            $timbanganLoc = Location::where('s_loc', 'TMB')->first();
            if (!$timbanganLoc) {
                throw new \Exception('Lokasi TIMBANGAN tidak ditemukan di database.');
            }

            // 1. Create Transaction at TIMBANGAN
            $namaDriver = trim((string) ($namaDriver ?? '')) !== '' ? strtoupper(trim((string) $namaDriver)) : null;
            $noSpb = trim((string) ($request->no_spb ?? '')) !== '' ? strtoupper(trim((string) $request->no_spb)) : null;

            $transaction = VehicleTransaction::create([
                'no_transaction' => $noTransaction,
                'trnvisitorid' => $trnvisitorid,
                'vehicle_id' => $vehicle->id,
                'jenis' => $request->jenis,
                'vendor' => $vendorName ?: ($vendor ?? $vehicle->vendor),
                'nama_driver' => $namaDriver,
                'no_hp_driver' => $noHpDriver,
                'checkin_pos1' => $checkinPos1,
                'item_id' => $request->item_id,
                'no_spb' => $noSpb,
                'qty_spb' => $request->qty_spb,
                'target_location_id' => $request->target_location_id,
                'current_location_id' => $timbanganLoc->id,
                'status' => 'timbangan_in',
                'check_in_time' => Carbon::now(),
                'created_by' => Auth::id(),
            ]);

            // 2. Create Initial Tracking Log for Timbangan
            $timbanganTrack = VehicleTracking::create([
                'vehicle_transaction_id' => $transaction->id,
                'location_id' => $timbanganLoc->id,
                'arrival_time' => Carbon::now(),
                'created_by' => Auth::id(),
            ]);

            // Broadcast check-in
            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => 'TIMBANGAN',
                'status' => 'timbangan_in',
                'message' => "Truk {$noPol} telah Check-In di Timbangan.",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            // 3. Immediately dispatch vehicle to target queue (departure from Timbangan)

            // Conclude Timbangan tracking
            $timbanganTrack->update([
                'departure_time' => Carbon::now(),
                'duration_seconds' => abs(Carbon::now()->diffInSeconds($timbanganTrack->arrival_time, false)),
                'status_notes' => 'Timbangan Masuk Selesai. Menuju ' . $targetLoc->name
            ]);

            // Map target location to transaction status
            $newStatus = 'smu';
            $initialQcStatus = 'not_required';
            $currentLocId = $targetLoc->id;

            if ($targetLoc->s_loc === 'C001') {
                $newStatus = 'wpm';
                $initialQcStatus = ($jenis === 'retur') ? 'not_required' : 'waiting_dokumen';
            } elseif ($targetLoc->s_loc === 'B006') {
                $newStatus = 'wrm_bongkar';
                $initialQcStatus = ($jenis === 'retur') ? 'not_required' : 'waiting_dokumen';
            } elseif ($targetLoc->s_loc === 'A001') {
                $newStatus = 'wfg';
                $initialQcStatus = 'not_required';
            }

            // Update transaction to target location
            $transaction->update([
                'current_location_id' => $currentLocId,
                'status' => $newStatus,
                'qc_status' => $initialQcStatus,
                'unloading_status' => 'pending'
            ]);

            // Create new tracking log for target location
            VehicleTracking::create([
                'vehicle_transaction_id' => $transaction->id,
                'location_id' => $currentLocId,
                'arrival_time' => Carbon::now(),
                'created_by' => Auth::id(),
            ]);

            $targetMsg = ($jenis !== 'retur' && in_array($targetLoc->s_loc, ['B006', 'C001']))
                ? "QC (" . $targetLoc->name . ")"
                : $targetLoc->name;

            // Broadcast movement
            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => $targetLoc->s_loc,
                'status' => $newStatus,
                'message' => "Truk {$noPol} diarahkan dari Timbangan menuju {$targetMsg}.",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            // Clear from pending follow up cache if exists
            $followUpList = Cache::get('unregistered_vehicle_followups', []);
            if (!empty($followUpList)) {
                $filteredFollowUps = array_values(array_filter($followUpList, function ($item) use ($noPol) {
                    return strtoupper(str_replace(' ', '', $item['no_pol'] ?? '')) !== $noPol;
                }));
                Cache::put('unregistered_vehicle_followups', $filteredFollowUps, 86400);
            }

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'mybas_synced' => (bool) $matchedSupplier,
                    'message' => 'Truk berhasil Check-In dan diarahkan ke ' . $targetLoc->name,
                    'vendors' => VehicleVendor::orderBy('name')->get()
                ]);
            }
            return redirect()->route('vehicle.monitoring.timbangan')->with('success', 'Truk berhasil Check-In dan diarahkan ke ' . $targetLoc->name);
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal Check-In: ' . $e->getMessage()
                ], 422);
            }
            return redirect()->back()->withInput()->with('error', 'Gagal Check-In: ' . $e->getMessage());
        }
    }

    public function wpmIndex()
    {
        $wpmLoc = Location::where('s_loc', 'C001')->first();
        $items = VehicleItem::where(function ($q) use ($wpmLoc) {
            if ($wpmLoc) {
                $q->where('location_id', $wpmLoc->id);
            }
        })->orWhereNull('location_id')->orderBy('name')->get();

        $vendors = VehicleVendor::orderBy('name')->get();
        $targetLocations = Location::where('s_loc', '!=', 'TMB')->get();
        $allItems = VehicleItem::orderBy('name')->get();
        return view('vehicle.monitoring.wpm', compact('vendors', 'items', 'targetLocations', 'allItems'));
    }

    /**
     * Helper: Bangun peta No. ECP aktif dari form Bongkar/Muat dikelompokkan per tanggal & No. Polisi
     * (menghindari N+1 query sekaligus memastikan No. ECP dicocokkan sesuai tanggal hari kendaraan).
     */
    private function buildActiveEcpMap(string $modelClass): array
    {
        try {
            $cutoffDate = Carbon::today()->subDays(7)->toDateString();

            $forms = $modelClass::query()
                ->select('id', 'no_mobil', 'no_ecp', 'no_spkb', 'status', 'tanggal')
                ->whereNotNull('tanggal')
                ->whereDate('tanggal', '>=', $cutoffDate)
                ->whereNotNull('no_mobil')
                ->where('no_mobil', '!=', '')
                ->whereNotNull('no_ecp')
                ->where('no_ecp', '!=', '')
                ->orderByDesc('id')
                ->get();

            $spbMap = [];
            $exactMap = [];
            $suffixMap = [];

            foreach ($forms as $form) {
                $formDate = $form->tanggal instanceof \DateTimeInterface
                    ? $form->tanggal->format('Y-m-d')
                    : Carbon::parse($form->tanggal)->toDateString();

                $clean = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) $form->no_mobil));
                $ecp = trim((string) $form->no_ecp);
                if ($clean === '' || $ecp === '') continue;

                $cleanSpb = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) ($form->no_spkb ?? '')));
                if ($cleanSpb !== '' && !isset($spbMap[$formDate][$cleanSpb])) {
                    $spbMap[$formDate][$cleanSpb] = $ecp;
                }

                if (!isset($exactMap[$formDate][$clean])) {
                    $exactMap[$formDate][$clean] = $ecp;
                }

                $suffix = preg_replace('/^[A-Z]{1,2}/', '', $clean);
                if (strlen($suffix) >= 3 && !isset($suffixMap[$formDate][$suffix])) {
                    $suffixMap[$formDate][$suffix] = $ecp;
                }
            }

            return ['spb' => $spbMap, 'exact' => $exactMap, 'suffix' => $suffixMap];
        } catch (\Throwable $th) {
            Log::warning("[VehicleTracking] Gagal memuat peta No. ECP dari {$modelClass}: " . $th->getMessage());
            return ['spb' => [], 'exact' => [], 'suffix' => []];
        }
    }

    /**
     * Helper: Resolusi No. ECP untuk sebuah No. Polisi dengan crosscheck tanggal hari transaksi kendaraan.
     * Tidak pernah mengambil No. ECP dari tanggal sebelum hari kedatangan kendaraan.
     */
    private function resolveEcpFromMap(
        ?string $noPol,
        array $ecpMap,
        $txDate = null,
        $loadingDate = null,
        ?string $noSpb = null
    ): ?string {
        if (empty($noPol)) return null;
        $clean = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $noPol));
        if ($clean === '') return null;

        $todayStr = Carbon::today()->toDateString();

        $toDateStr = function ($dt): ?string {
            if (empty($dt)) return null;
            if ($dt instanceof \DateTimeInterface) {
                return $dt->format('Y-m-d');
            }
            try {
                return Carbon::parse($dt)->toDateString();
            } catch (\Throwable $e) {
                return null;
            }
        };

        $txDateStr = $toDateStr($txDate) ?? $todayStr;
        $loadingDateStr = $toDateStr($loadingDate);

        // Bangun daftar tanggal yang sah (tidak pernah lebih lama dari tanggal kedatangan mobil)
        $candidateDates = [];
        if ($loadingDateStr && $loadingDateStr >= $txDateStr) {
            $candidateDates[] = $loadingDateStr;
        }
        // Jika kendaraan menginap (datang sebelum hari ini), form bongkar bisa dibuat hari ini atau di hari kedatangan
        if ($txDateStr < $todayStr && !in_array($todayStr, $candidateDates, true)) {
            $candidateDates[] = $todayStr;
        }
        if (!in_array($txDateStr, $candidateDates, true)) {
            $candidateDates[] = $txDateStr;
        }

        $cleanSpb = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) ($noSpb ?? '')));
        $suffix = preg_replace('/^[A-Z]{1,2}/', '', $clean);

        foreach ($candidateDates as $dateKey) {
            if ($cleanSpb !== '' && isset($ecpMap['spb'][$dateKey][$cleanSpb])) {
                return $ecpMap['spb'][$dateKey][$cleanSpb];
            }

            if (isset($ecpMap['exact'][$dateKey][$clean])) {
                return $ecpMap['exact'][$dateKey][$clean];
            }

            if (strlen($suffix) >= 3 && isset($ecpMap['suffix'][$dateKey][$suffix])) {
                return $ecpMap['suffix'][$dateKey][$suffix];
            }
        }

        return null;
    }

    /**
     * Get JSON data for WPM Unloading Area.
     */
    public function wpmData()
    {
        $ecpMap = $this->buildActiveEcpMap(\App\Models\Wpm\WpmBongkarMuat::class);

        $queue = VehicleTransaction::with(['vehicle', 'item', 'activeTracking', 'targetLocation'])
            ->where(function ($q) {
                $q->where('status', 'wpm')
                    ->orWhereHas('targetLocation', function ($tl) {
                        $tl->where('s_loc', 'C001');
                    });
            })
            ->whereNotIn('status', ['completed', 'timbangan_out'])
            ->orderBy('check_in_time', 'asc')
            ->get()
            ->map(function ($tx) use ($ecpMap) {
                $tracking = $tx->activeTracking;
                $arrivalTime = $tracking ? $tracking->arrival_time : $tx->check_in_time;
                $actionName = $tx->jenis === 'bongkaran' ? 'Bongkar' : 'Muat';
                $isOvernight = $tx->check_in_time ? $tx->check_in_time->lt(Carbon::today()) : false;
                $noPol = $tx->vehicle ? $tx->vehicle->no_pol : 'N/A';
                $txDate = $arrivalTime ?? $tx->check_in_time ?? $tx->created_at;

                return [
                    'id' => $tx->id,
                    'is_overnight' => $isOvernight,
                    'no_pol' => $noPol,
                    'no_ecp' => $this->resolveEcpFromMap($noPol, $ecpMap, $txDate, $tx->start_loading_time, $tx->no_spb),
                    'vendor' => $tx->vendor,
                    'nama_driver' => $tx->nama_driver,
                    'no_hp_driver' => $tx->no_hp_driver,
                    'jenis' => $tx->jenis,
                    'action_label' => $actionName,
                    'item_name' => $tx->item ? $tx->item->name : 'N/A',
                    'no_spb' => $tx->no_spb ?? '-',
                    'qty_spb' => $tx->qty_spb ? number_format($tx->qty_spb, 2) : '-',
                    'qc_status' => $tx->qc_status,
                    'unloading_status' => $tx->unloading_status ?? 'pending',
                    'arrival_time' => $arrivalTime ? $arrivalTime->format('d-m-Y H:i') : '-',
                    'arrival_timestamp' => $arrivalTime ? $arrivalTime->timestamp : null,
                    'start_loading_time' => $tx->start_loading_time ? $tx->start_loading_time->format('H:i') : null,
                    'start_loading_timestamp' => $tx->start_loading_time ? $tx->start_loading_time->timestamp : null,
                    'finish_loading_time' => $tx->finish_loading_time ? $tx->finish_loading_time->format('H:i') : null,
                    'finish_loading_timestamp' => $tx->finish_loading_time ? $tx->finish_loading_time->timestamp : null,
                    'follow_up_time' => $tx->follow_up_time ? $tx->follow_up_time->format('H:i') : null,
                    'follow_up_timestamp' => $tx->follow_up_time ? $tx->follow_up_time->timestamp : null,
                    'follow_up_target' => $tx->follow_up_target,
                    'follow_up_notes' => $tx->follow_up_notes,
                    'target_sloc' => $tx->targetLocation ? $tx->targetLocation->s_loc : null,
                    'sloc' => $tx->targetLocation ? $tx->targetLocation->s_loc : null,
                ];
            });

        return response()->json([
            'queue' => $queue
        ]);
    }

    /**
     * Start WPM unloading/loading process.
     */
    public function wpmStartLoading(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));
            $actionName = $transaction->jenis === 'bongkaran' ? 'Bongkar' : 'Muat';
            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

            $transaction->update([
                'unloading_status' => 'process',
                'start_loading_time' => $transaction->start_loading_time ?? Carbon::now(),
                'start_loading_by' => $transaction->start_loading_by ?? Auth::id(),
                'status' => 'wpm',
                'updated_by' => Auth::id()
            ]);

            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            if ($activeTrack) {
                $activeTrack->update([
                    'status_notes' => "Mulai Proses {$actionName} di WPM."
                ]);
            }

            // Pastikan ter-release dari slot parkir
            $this->releaseKantongParkirSlot($noPol, "Mulai proses {$actionName} di WPM");

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => 'C001',
                'status' => 'wpm',
                'message' => "Truk {$noPol} mulai proses {$actionName} di WPM.",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => "Proses {$actionName} untuk truk {$noPol} berhasil dimulai."
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal memulai proses: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Complete WPM unloading/loading activity.
     */
    public function wpmComplete(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));
            $actionName = $transaction->jenis === 'bongkaran' ? 'Bongkar' : 'Muat';

            // Conclude WPM tracking
            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            $now = Carbon::now();
            $duration = $activeTrack ? abs($now->diffInSeconds($activeTrack->arrival_time, false)) : 0;

            if ($activeTrack) {
                $activeTrack->update([
                    'departure_time' => $now,
                    'duration_seconds' => $duration,
                    'status_notes' => "Aktivitas {$actionName} WPM Selesai. Truk kembali ke Timbangan.",
                    'created_by' => Auth::id(),
                ]);
            }

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

            $timbanganLoc = Location::where('s_loc', 'TMB')->first();
            if (!$timbanganLoc) {
                throw new \Exception('Lokasi TIMBANGAN tidak ditemukan di database.');
            }

            // Update transaction to timbangan_out (hanya jika belum checkout/completed)
            $isAlreadyCompleted = ($transaction->status === 'completed' || !empty($transaction->check_out_time));

            $updateData = [
                'unloading_status' => 'completed',
                'finish_loading_time' => $transaction->finish_loading_time ?? $now,
                'finish_loading_by' => $transaction->finish_loading_by ?? Auth::id(),
                'updated_by' => Auth::id()
            ];

            if (!$isAlreadyCompleted) {
                $updateData['timbangan_out_time'] = $transaction->timbangan_out_time ?? $now;
                $updateData['current_location_id'] = $timbanganLoc->id;
                $updateData['status'] = 'timbangan_out';
            }

            $transaction->update($updateData);

            if (!$isAlreadyCompleted) {
                // Create new tracking log for Timbangan
                VehicleTracking::create([
                    'vehicle_transaction_id' => $transaction->id,
                    'location_id' => $timbanganLoc->id,
                    'arrival_time' => $now,
                    'created_by' => Auth::id(),
                ]);
            }

            $broadcastStatus = $isAlreadyCompleted ? 'completed' : 'timbangan_out';
            $broadcastLoc = $isAlreadyCompleted ? ($transaction->currentLocation ? $transaction->currentLocation->s_loc : 'TIMBANGAN') : 'TIMBANGAN';
            $broadcastMsg = $isAlreadyCompleted
                ? "Proses {$actionName} Truk {$noPol} di WPM telah selesai."
                : "Proses {$actionName} Truk {$noPol} di WPM telah selesai. Truk kembali ke Timbangan untuk Check-Out.";

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => $broadcastLoc,
                'status' => $broadcastStatus,
                'message' => $broadcastMsg,
                'time' => $now->format('H:i:s')
            ]));

            DB::commit();

            // Notifikasi ke supir bahwa proses di WPM telah selesai
            $this->notifyDriverCompleted($transaction, 'WPM');

            // Pemanggilan otomatis truk antrian berikutnya ke dock WPM
            $this->notifyNextDriverToEnterDock($transaction, 'WPM');

            return response()->json(['success' => true, 'message' => 'Truk ' . $noPol . ' selesai di WPM. Diarahkan kembali ke Timbangan untuk Check-Out.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal menyelesaikan proses di WPM: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Cancel WPM loading/unloading process.
     */
    public function wpmCancelLoading(Request $request, $id)
    {
        return $this->processCancelLoading($request, $id, 'C001', 'WPM');
    }

    /**
     * Helper to reorder and compact QC queue numbers (Deprecated: kini menggunakan model tiket tetap).
     */
    private function reorderQcQueue()
    {
        // No-op: Nomor antrian kini permanen (Model Tiket RS)
    }

    /**
     * QC Area View.
     */
    public function qcIndex()
    {
        $vendors = VehicleVendor::orderBy('name')->get();
        $items = VehicleItem::orderBy('name')->get();
        $targetLocations = Location::where('s_loc', '!=', 'TMB')->get();
        $allItems = $items;

        return view('vehicle.monitoring.qc', compact('vendors', 'items', 'targetLocations', 'allItems'));
    }

    /**
     * Get JSON data for QC Area.
     */
    public function qcData()
    {
        // Auto-sync harian dijalankan oleh scheduler pukul 07:30 WIB (atau via tombol Sync Antrian manual)

        $queue = VehicleTransaction::with(['vehicle', 'item', 'targetLocation', 'activeTracking'])
            ->whereIn('qc_status', ['waiting_dokumen', 'waiting_sampling', 'on_check'])
            ->orderByRaw('CASE WHEN no_antrian IS NULL THEN 1 ELSE 0 END, COALESCE(DATE(check_in_time), DATE(queue_taken_time), DATE(created_at)) ASC, CAST(no_antrian AS UNSIGNED) ASC, COALESCE(queue_taken_time, check_in_time, created_at) ASC, check_in_time ASC')
            ->get()
            ->map(function ($tx) {
                $tracking = $tx->activeTracking;
                $arrivalTime = $tracking ? $tracking->arrival_time : $tx->check_in_time;

                $statusLabel = match ($tx->status) {
                    'completed' => 'Selesai / Check-Out',
                    'timbangan_out' => 'Timbangan Out',
                    'wrm_bongkar' => 'WRM (Bongkar)',
                    'wpm' => 'WPM',
                    'wfg' => 'WFG',
                    'smu' => 'SMU',
                    'sampling' => 'Proses Sampling',
                    'antri_sampling' => 'Antri Sampling',
                    default => ucfirst(str_replace('_', ' ', $tx->status ?? '-'))
                };

                $isOvernight = $tx->check_in_time
                    ? $tx->check_in_time->lt(Carbon::today())
                    : ($tx->created_at ? $tx->created_at->lt(Carbon::today()) : false);

                return [
                    'id' => $tx->id,
                    'no_antrian' => $tx->no_antrian,
                    'is_overnight' => $isOvernight,
                    'no_pol' => $tx->vehicle ? $tx->vehicle->no_pol : 'N/A',
                    'vendor' => $tx->vendor,
                    'nama_driver' => $tx->nama_driver,
                    'no_hp_driver' => $tx->no_hp_driver,
                    'lokasi_tujuan' => $tx->targetLocation ? $tx->targetLocation->s_loc : 'N/A',
                    'lokasi_tujuan_name' => $tx->targetLocation ? $tx->targetLocation->name : 'N/A',
                    'no_spb' => $tx->no_spb ?? '-',
                    'qty_spb' => $tx->qty_spb ? number_format($tx->qty_spb, 2) : '-',
                    'item_name' => $tx->item ? $tx->item->name : 'N/A',
                    'jenis' => $tx->jenis,
                    'qc_status' => $tx->qc_status,
                    'status' => $tx->status,
                    'status_label' => $statusLabel,
                    'unloading_status' => $tx->unloading_status ?? 'pending',
                    'start_loading_time' => $tx->start_loading_time ? $tx->start_loading_time->format('H:i') : null,
                    'finish_loading_time' => $tx->finish_loading_time ? $tx->finish_loading_time->format('H:i') : null,
                    'arrival_time' => $arrivalTime ? $arrivalTime->format('d-m-Y H:i') : '-',
                    'arrival_timestamp' => $arrivalTime ? $arrivalTime->timestamp : null,
                    'queue_taken_time' => $tx->queue_taken_time ? $tx->queue_taken_time->format('H:i') : null,
                    'queue_taken_timestamp' => $tx->queue_taken_time ? $tx->queue_taken_time->timestamp : null,
                    'start_sampling_time' => $tx->start_sampling_time ? $tx->start_sampling_time->format('H:i') : null,
                    'start_sampling_timestamp' => $tx->start_sampling_time ? $tx->start_sampling_time->timestamp : null,
                    'finish_sampling_time' => $tx->finish_sampling_time ? $tx->finish_sampling_time->format('H:i') : null,
                    'finish_sampling_timestamp' => $tx->finish_sampling_time ? $tx->finish_sampling_time->timestamp : null,
                    'follow_up_time' => $tx->follow_up_time ? $tx->follow_up_time->format('H:i') : null,
                    'follow_up_timestamp' => $tx->follow_up_time ? $tx->follow_up_time->timestamp : null,
                    'follow_up_target' => $tx->follow_up_target,
                    'follow_up_notes' => $tx->follow_up_notes,
                    'target_sloc' => $tx->targetLocation ? $tx->targetLocation->s_loc : null,
                    'sloc' => $tx->targetLocation ? $tx->targetLocation->s_loc : null,
                ];
            });

        return response()->json([
            'queue' => $queue,
            'antriSampling' => $queue->whereNull('no_antrian')->values(),
            'prosesSample' => $queue->whereNotNull('no_antrian')->values()
        ]);
    }

    /**
     * Update Queue Number for QC Area (Ambil Antrian).
     */
    public function qcUpdateQueueNumber(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));

            // Cut-off operasional harian 07:30 WIB (atau sync manual terakhir dalam periode aktif)
            $windowStart = $this->getQueueOperationalWindowStart();
            $lastQcSyncAt = $this->getManualQueueSyncTimestamp('qc', $windowStart);
            $effectiveStart = ($lastQcSyncAt && $lastQcSyncAt->gt($windowStart)) ? $lastQcSyncAt : $windowStart;

            $qcQueueQuery = VehicleTransaction::whereNotNull('no_antrian')
                ->whereNotNull('qc_status')
                ->where('qc_status', '!=', 'not_required')
                ->where('id', '!=', $transaction->id)
                ->where(function ($syncQ) use ($effectiveStart) {
                    $syncQ->where(function ($activeQ) {
                        $activeQ->whereIn('qc_status', ['waiting_dokumen', 'waiting_sampling', 'on_check'])
                            ->whereNull('finish_sampling_time');
                    })->orWhereRaw('COALESCE(queue_taken_time, created_at) >= ?', [$effectiveStart])
                        ->orWhere('finish_sampling_time', '>=', $effectiveStart);
                });

            $maxAntrian = $qcQueueQuery->get()
                ->map(function ($tx) {
                    return (int)$tx->no_antrian;
                })
                ->max();

            $nextAntrian = $maxAntrian ? $maxAntrian + 1 : 1;
            $formattedAntrian = str_pad($nextAntrian, 2, '0', STR_PAD_LEFT);

            // Update transaction to waiting sampling status
            $transaction->update([
                'no_antrian' => $formattedAntrian,
                'queue_taken_time' => $transaction->queue_taken_time ?? Carbon::now(),
                'queue_taken_by' => $transaction->queue_taken_by ?? Auth::id(),
                'qc_status' => 'waiting_sampling',
                'updated_by' => Auth::id()
            ]);

            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            if ($activeTrack) {
                $activeTrack->update([
                    'status_notes' => 'Dokumen diterima. No Antrian QC: ' . $formattedAntrian . '. Menunggu Mulai Sampling.'
                ]);
            }

            // Broadcast movement/update
            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';
            $targetLoc = $transaction->targetLocation;
            $sLoc = $targetLoc ? $targetLoc->s_loc : 'QC';

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => $sLoc,
                'status' => $transaction->status,
                'message' => "Truk {$noPol} dokumen telah diterima. No Antrian: {$formattedAntrian}. Menunggu Sampling QC.",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            DB::commit();

            // Poin 4: Notifikasi untuk barang pengecualian ('Packaging', 'Import') langsung ke area dock terkait (sementara di-comment)
            // $this->notifyDriverDirectToDockIfException($transaction);

            return response()->json(['success' => true, 'message' => "No Antrian {$formattedAntrian} berhasil diset otomatis. Kendaraan masuk antrian sampling."]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal mengupdate No Antrian: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Cancel Queue Number for QC Area.
     */
    public function qcCancelQueueNumber(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));

            // Validasi: jika proses sampling sudah dimulai, antrian tidak dapat dibatalkan
            if ($transaction->qc_status === 'on_check' || !empty($transaction->start_sampling_time)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Antrian tidak dapat dibatalkan karena proses sampling QC sudah berjalan.'
                ], 422);
            }

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';
            $oldAntrian = $transaction->no_antrian;

            // Reset antrian dan kembalikan qc_status ke waiting_dokumen
            $transaction->update([
                'no_antrian' => null,
                'queue_taken_time' => null,
                'queue_taken_by' => null,
                'qc_status' => 'waiting_dokumen',
                'updated_by' => Auth::id()
            ]);

            // Update status log catatan
            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            if ($activeTrack) {
                $activeTrack->update([
                    'status_notes' => 'Nomor antrian QC (#' . $oldAntrian . ') dibatalkan. Menunggu antrian.'
                ]);
            }

            $targetLoc = $transaction->targetLocation;
            $sLoc = $targetLoc ? $targetLoc->s_loc : 'QC';

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => $sLoc,
                'status' => $transaction->status,
                'message' => "Nomor antrian QC untuk Truk {$noPol} telah dibatalkan.",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Nomor antrian QC untuk Truk {$noPol} berhasil dibatalkan."
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal membatalkan nomor antrian QC: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Start QC Sampling (Mulai Sampling).
     */
    public function qcStartSampling(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));
            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

            // QC hanya mengubah qc_status, tidak merubah status kendaraan
            $updateData = [
                'qc_status' => 'on_check',
                'start_sampling_time' => $transaction->start_sampling_time ?? Carbon::now(),
                'start_sampling_by' => $transaction->start_sampling_by ?? Auth::id(),
                'updated_by' => Auth::id()
            ];

            $transaction->update($updateData);

            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            if ($activeTrack) {
                $activeTrack->update([
                    'status_notes' => "Mulai Proses Sampling QC."
                ]);
            }

            // Rilis dari slot kantong parkir
            $this->releaseKantongParkirSlot($noPol, "Mulai proses sampling QC");

            $targetLoc = $transaction->targetLocation;
            $sLoc = $targetLoc ? $targetLoc->s_loc : 'QC';

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => $sLoc,
                'status' => $transaction->status,
                'qc_status' => 'on_check',
                'message' => "Truk {$noPol} mulai proses sampling QC.",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => "Proses sampling untuk truk {$noPol} berhasil dimulai."
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal memulai sampling: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update QC Sample Status in QC Area (Release / Reject).
     */
    public function qcUpdateQC(Request $request, $id)
    {
        $request->validate([
            'qc_status' => 'required|in:released,rejected',
            'notes' => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));
            $now = Carbon::now();

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

            // Release kantong parkir slot if any
            $actionLabel = $request->qc_status === 'released' ? 'QC Lolos (Released)' : 'QC Ditolak (Rejected)';
            $this->releaseKantongParkirSlot($noPol, $actionLabel);

            $qcNotes = $request->filled('notes') ? trim($request->notes) : null;

            // Update QC lifecycle data only (tidak merubah status pergerakan fisik kendaraan)
            $updateData = [
                'qc_status' => $request->qc_status,
                'qc_notes' => $qcNotes,
                'start_sampling_time' => $transaction->start_sampling_time ?? $now,
                'start_sampling_by' => $transaction->start_sampling_by ?? Auth::id(),
                'finish_sampling_time' => $transaction->finish_sampling_time ?? $now,
                'finish_sampling_by' => Auth::id(),
                'updated_by' => Auth::id()
            ];

            if ($qcNotes) {
                $updateData['follow_up_notes'] = $qcNotes;
            }

            $transaction->update($updateData);

            // Update status note in active tracking log if exists
            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            $qcResultLabel = strtoupper($request->qc_status);
            $noteText = "QC Hasil: {$qcResultLabel}." . ($qcNotes ? " Catatan: {$qcNotes}" : '');

            if ($activeTrack) {
                $activeTrack->update([
                    'status_notes' => $noteText
                ]);
            }

            $currentLocCode = $transaction->currentLocation ? $transaction->currentLocation->s_loc : 'QC';
            $msgLabel = ($request->qc_status === 'released') ? 'RELEASED' : 'REJECTED';

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => $currentLocCode,
                'status' => $transaction->status,
                'qc_status' => $request->qc_status,
                'message' => "Hasil QC Truk {$noPol}: {$msgLabel}." . ($request->notes ? " Catatan: {$request->notes}" : ''),
                'time' => $now->format('H:i:s')
            ]));

            $msg = 'Status QC Truk ' . $noPol . ' diperbarui ke ' . $msgLabel . '.';

            DB::commit();

            // Notifikasi Supir atas hasil sampling QC (Released / Rejected)
            // Berlaku untuk semua item termasuk Packaging & Import; hanya di-skip jika truk sudah mulai bongkar/checkout
            if ($request->qc_status === 'released') {
                $this->notifyDriverQcReleased($transaction);
            } elseif ($request->qc_status === 'rejected') {
                $this->notifyDriverQcRejected($transaction, $qcNotes);
            }

            return response()->json(['success' => true, 'message' => $msg]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal memperbarui QC: ' . $e->getMessage()], 500);
        }
    }

    /**
     * WRM Unloading View.
     */
    public function wrmIndex()
    {
        $wrmLoc = Location::where('s_loc', 'B006')->first();
        $items = VehicleItem::where(function ($q) use ($wrmLoc) {
            if ($wrmLoc) {
                $q->where('location_id', $wrmLoc->id);
            }
        })->orWhereNull('location_id')->orderBy('name')->get();

        $vendors = VehicleVendor::orderBy('name')->get();
        $targetLocations = Location::where('s_loc', '!=', 'TMB')->get();
        $allItems = VehicleItem::orderBy('name')->get();
        return view('vehicle.monitoring.wrm', compact('vendors', 'items', 'targetLocations', 'allItems'));
    }

    /**
     * Get JSON data for WRM Unloading Area.
     */
    public function wrmData()
    {
        $ecpMap = $this->buildActiveEcpMap(\App\Models\Wrm\WrmBongkarMuat::class);

        $queue = VehicleTransaction::with(['vehicle', 'item', 'activeTracking', 'targetLocation'])
            ->where(function ($q) {
                $q->where('status', 'wrm_bongkar')
                    ->orWhereHas('targetLocation', function ($tl) {
                        $tl->where('s_loc', 'B006');
                    });
            })
            ->whereNotIn('status', ['completed', 'timbangan_out'])
            ->orderBy('check_in_time', 'asc')
            ->get()
            ->map(function ($tx) use ($ecpMap) {
                $tracking = $tx->activeTracking;
                $arrivalTime = $tracking ? $tracking->arrival_time : $tx->check_in_time;
                $actionName = $tx->jenis === 'bongkaran' ? 'Bongkar' : 'Muat';
                $isOvernight = $tx->check_in_time ? $tx->check_in_time->lt(Carbon::today()) : false;
                $noPol = $tx->vehicle ? $tx->vehicle->no_pol : 'N/A';
                $txDate = $arrivalTime ?? $tx->check_in_time ?? $tx->created_at;

                return [
                    'id' => $tx->id,
                    'is_overnight' => $isOvernight,
                    'no_pol' => $noPol,
                    'no_ecp' => $this->resolveEcpFromMap($noPol, $ecpMap, $txDate, $tx->start_loading_time, $tx->no_spb),
                    'vendor' => $tx->vendor,
                    'nama_driver' => $tx->nama_driver,
                    'no_hp_driver' => $tx->no_hp_driver,
                    'jenis' => $tx->jenis,
                    'action_label' => $actionName,
                    'item_name' => $tx->item ? $tx->item->name : 'N/A',
                    'no_spb' => $tx->no_spb ?? '-',
                    'qty_spb' => $tx->qty_spb ? number_format($tx->qty_spb, 2) : '-',
                    'qc_status' => $tx->qc_status,
                    'unloading_status' => $tx->unloading_status ?? 'pending',
                    'arrival_time' => $arrivalTime ? $arrivalTime->format('d-m-Y H:i') : '-',
                    'arrival_timestamp' => $arrivalTime ? $arrivalTime->timestamp : null,
                    'start_loading_time' => $tx->start_loading_time ? $tx->start_loading_time->format('H:i') : null,
                    'start_loading_timestamp' => $tx->start_loading_time ? $tx->start_loading_time->timestamp : null,
                    'finish_loading_time' => $tx->finish_loading_time ? $tx->finish_loading_time->format('H:i') : null,
                    'finish_loading_timestamp' => $tx->finish_loading_time ? $tx->finish_loading_time->timestamp : null,
                    'follow_up_time' => $tx->follow_up_time ? $tx->follow_up_time->format('H:i') : null,
                    'follow_up_timestamp' => $tx->follow_up_time ? $tx->follow_up_time->timestamp : null,
                    'follow_up_target' => $tx->follow_up_target,
                    'follow_up_notes' => $tx->follow_up_notes,
                    'target_sloc' => $tx->targetLocation ? $tx->targetLocation->s_loc : null,
                    'sloc' => $tx->targetLocation ? $tx->targetLocation->s_loc : null,
                ];
            });

        return response()->json([
            'queue' => $queue
        ]);
    }

    /**
     * Start WRM loading/unloading process.
     */
    public function wrmStartLoading(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));
            $actionName = $transaction->jenis === 'bongkaran' ? 'Bongkar' : 'Muat';
            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

            $transaction->update([
                'unloading_status' => 'process',
                'start_loading_time' => $transaction->start_loading_time ?? Carbon::now(),
                'start_loading_by' => $transaction->start_loading_by ?? Auth::id(),
                'status' => 'wrm_bongkar',
                'updated_by' => Auth::id()
            ]);

            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            if ($activeTrack) {
                $activeTrack->update([
                    'status_notes' => "Mulai Proses {$actionName} di WRM."
                ]);
            }

            // Pastikan ter-release dari slot parkir
            $this->releaseKantongParkirSlot($noPol, "Mulai proses {$actionName} di WRM");

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => 'B006',
                'status' => 'wrm_bongkar',
                'message' => "Truk {$noPol} mulai proses {$actionName} di WRM.",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => "Proses {$actionName} untuk truk {$noPol} berhasil dimulai."
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal memulai proses: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Finish WRM Unloading/Loading.
     */
    public function wrmUpdateUnloading(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));
            $actionName = $transaction->jenis === 'bongkaran' ? 'Bongkar' : 'Muat';
            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

            // Conclude WRM tracking
            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            $now = Carbon::now();
            $duration = $activeTrack ? abs($now->diffInSeconds($activeTrack->arrival_time, false)) : 0;

            if ($activeTrack) {
                $activeTrack->update([
                    'departure_time' => $now,
                    'duration_seconds' => $duration,
                    'status_notes' => "Proses {$actionName} Selesai. Truk kembali ke Timbangan.",
                    'created_by' => Auth::id(),
                ]);
            }

            $timbanganLoc = Location::where('s_loc', 'TMB')->first();
            if (!$timbanganLoc) {
                throw new \Exception('Lokasi TIMBANGAN tidak ditemukan di database.');
            }

            // Update transaction to timbangan_out (hanya jika belum checkout/completed)
            $isAlreadyCompleted = ($transaction->status === 'completed' || !empty($transaction->check_out_time));

            $updateData = [
                'unloading_status' => 'completed',
                'finish_loading_time' => $transaction->finish_loading_time ?? $now,
                'finish_loading_by' => $transaction->finish_loading_by ?? Auth::id(),
                'updated_by' => Auth::id()
            ];

            if (!$isAlreadyCompleted) {
                $updateData['timbangan_out_time'] = $transaction->timbangan_out_time ?? $now;
                $updateData['current_location_id'] = $timbanganLoc->id;
                $updateData['status'] = 'timbangan_out';
            }

            $transaction->update($updateData);

            if (!$isAlreadyCompleted) {
                // Create new tracking log for Timbangan
                VehicleTracking::create([
                    'vehicle_transaction_id' => $transaction->id,
                    'location_id' => $timbanganLoc->id,
                    'arrival_time' => $now,
                    'created_by' => Auth::id(),
                ]);
            }

            $broadcastStatus = $isAlreadyCompleted ? 'completed' : 'timbangan_out';
            $broadcastLoc = $isAlreadyCompleted ? ($transaction->currentLocation ? $transaction->currentLocation->s_loc : 'TIMBANGAN') : 'TIMBANGAN';
            $broadcastMsg = $isAlreadyCompleted
                ? "Proses {$actionName} Truk {$noPol} di WRM telah selesai."
                : "Proses {$actionName} Truk {$noPol} di WRM telah selesai. Truk kembali ke Timbangan untuk Check-Out.";

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => $broadcastLoc,
                'status' => $broadcastStatus,
                'message' => $broadcastMsg,
                'time' => $now->format('H:i:s')
            ]));

            DB::commit();

            // Notifikasi ke supir bahwa proses di WRM telah selesai
            $this->notifyDriverCompleted($transaction, 'WRM');

            // Pemanggilan otomatis truk antrian berikutnya ke dock WRM
            $this->notifyNextDriverToEnterDock($transaction, 'WRM');

            return response()->json(['success' => true, 'message' => "Status {$actionName} truk {$noPol} diperbarui ke Selesai. Diarahkan kembali ke Timbangan untuk Check-Out."]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal menyelesaikan proses: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Cancel WRM loading/unloading process.
     */
    public function wrmCancelLoading(Request $request, $id)
    {
        return $this->processCancelLoading($request, $id, 'B006', 'WRM');
    }

    /**
     * WFG Loading/Unloading View.
     */
    public function wfgIndex()
    {
        $wfgLoc = Location::where('s_loc', 'A001')->first();
        $items = VehicleItem::where(function ($q) use ($wfgLoc) {
            if ($wfgLoc) {
                $q->where('location_id', $wfgLoc->id);
            }
        })->orWhereNull('location_id')->orderBy('name')->get();

        $vendors = VehicleVendor::orderBy('name')->get();
        $targetLocations = Location::where('s_loc', '!=', 'TMB')->get();
        $allItems = VehicleItem::orderBy('name')->get();
        return view('vehicle.monitoring.wfg', compact('vendors', 'items', 'targetLocations', 'allItems'));
    }

    /**
     * Get JSON data for WFG Loading/Unloading Area.
     */
    public function wfgData()
    {
        // Mencakup Form Muat maupun Form Bongkar di WFG (tabel bongkar_muats)
        $ecpMap = $this->buildActiveEcpMap(\App\Models\Wfg\BongkarMuat::class);

        $queue = VehicleTransaction::with(['vehicle', 'item', 'targetLocation', 'activeTracking'])
            ->where('status', 'wfg')
            ->orderByRaw('CASE WHEN no_antrian IS NULL THEN 1 ELSE 0 END, COALESCE(DATE(check_in_time), DATE(queue_taken_time), DATE(created_at)) ASC, CAST(no_antrian AS UNSIGNED) ASC, COALESCE(queue_taken_time, check_in_time, created_at) ASC, check_in_time ASC')
            ->get()
            ->map(function ($tx) use ($ecpMap) {
                $tracking = $tx->activeTracking;

                $arrivalTime = $tracking ? $tracking->arrival_time : $tx->check_in_time;
                $isOvernight = $tx->queue_taken_time ? $tx->queue_taken_time->lt(Carbon::today()) : ($tx->created_at ? $tx->created_at->lt(Carbon::today()) : false);
                $noPol = $tx->vehicle ? $tx->vehicle->no_pol : 'N/A';
                $txDate = $arrivalTime ?? $tx->check_in_time ?? $tx->created_at;

                return [
                    'id' => $tx->id,
                    'no_antrian' => $tx->no_antrian,
                    'is_overnight' => $isOvernight,
                    'no_pol' => $noPol,
                    'no_ecp' => $this->resolveEcpFromMap($noPol, $ecpMap, $txDate, $tx->start_loading_time, $tx->no_spb),
                    'vendor' => $tx->vendor,
                    'nama_driver' => $tx->nama_driver,
                    'no_hp_driver' => $tx->no_hp_driver,
                    'jenis' => $tx->jenis,
                    'item_name' => $tx->item ? $tx->item->name : 'N/A',
                    'no_spb' => $tx->no_spb ?? '-',
                    'qty_spb' => $tx->qty_spb ? number_format($tx->qty_spb, 2) : '-',
                    'unloading_status' => $tx->unloading_status,
                    'arrival_time' => $arrivalTime->format('d-m-Y H:i'),
                    'arrival_timestamp' => $arrivalTime->timestamp,
                    'queue_taken_time' => $tx->queue_taken_time ? $tx->queue_taken_time->format('H:i') : null,
                    'queue_taken_timestamp' => $tx->queue_taken_time ? $tx->queue_taken_time->timestamp : null,
                    'start_loading_time' => $tx->start_loading_time ? $tx->start_loading_time->format('H:i') : null,
                    'start_loading_timestamp' => $tx->start_loading_time ? $tx->start_loading_time->timestamp : null,
                    'finish_loading_time' => $tx->finish_loading_time ? $tx->finish_loading_time->format('H:i') : null,
                    'finish_loading_timestamp' => $tx->finish_loading_time ? $tx->finish_loading_time->timestamp : null,
                    'follow_up_time' => $tx->follow_up_time ? $tx->follow_up_time->format('H:i') : null,
                    'follow_up_timestamp' => $tx->follow_up_time ? $tx->follow_up_time->timestamp : null,
                    'follow_up_target' => $tx->follow_up_target,
                    'follow_up_notes' => $tx->follow_up_notes,
                    'target_sloc' => $tx->targetLocation ? $tx->targetLocation->s_loc : null,
                    'sloc' => $tx->targetLocation ? $tx->targetLocation->s_loc : null,
                ];
            });

        return response()->json([
            'queue' => $queue
        ]);
    }

    /**
     * Start WFG loading/unloading process.
     */
    public function wfgStartLoading(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));

            $transaction->update([
                'unloading_status' => 'process',
                'start_loading_time' => $transaction->start_loading_time ?? Carbon::now(),
                'start_loading_by' => $transaction->start_loading_by ?? Auth::id(),
                'updated_by' => Auth::id()
            ]);

            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            if ($activeTrack) {
                $activeTrack->update([
                    'status_notes' => 'Mulai Proses Bongkar/Muat di WFG.'
                ]);
            }

            $noPol = $transaction->vehicle->no_pol;

            // Pastikan ter-release dari slot parkir
            $this->releaseKantongParkirSlot($noPol, 'Mulai proses bongkar/muat di WFG');

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => 'A001',
                'status' => 'wfg',
                'message' => "Truk {$noPol} mulai proses bongkar/muat di WFG.",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            DB::commit();

            // 3. Notifikasi ke supir antrian berikutnya untuk bersiap-siap (WFG - per jenis)
            $this->notifyNextDriverToPrepare($transaction, 'WFG');

            return response()->json(['success' => true, 'message' => 'Proses bongkar/muat berhasil dimulai.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal memulai bongkar/muat: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Finish WFG Unloading/Loading.
     */
    public function wfgUpdateLoading(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));

            // Conclude WFG tracking
            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            $now = Carbon::now();
            $duration = $activeTrack ? abs($now->diffInSeconds($activeTrack->arrival_time, false)) : 0;

            if ($activeTrack) {
                $activeTrack->update([
                    'departure_time' => $now,
                    'duration_seconds' => $duration,
                    'status_notes' => 'Proses Bongkar/Muat WFG Selesai. Truk kembali ke Timbangan.',
                    'created_by' => Auth::id(),
                ]);
            }

            $noPol = $transaction->vehicle->no_pol;

            $timbanganLoc = Location::where('s_loc', 'TMB')->first();
            if (!$timbanganLoc) {
                throw new \Exception('Lokasi TIMBANGAN tidak ditemukan di database.');
            }

            $completedAntrian = $transaction->no_antrian ? (int)$transaction->no_antrian : 0;
            $transactionJenis = strtolower(trim($transaction->jenis ?? ''));

            // Update transaction to timbangan_out (hanya jika belum checkout/completed)
            $isAlreadyCompleted = ($transaction->status === 'completed' || !empty($transaction->check_out_time));

            $updateData = [
                'unloading_status' => 'completed',
                'finish_loading_time' => $transaction->finish_loading_time ?? $now,
                'finish_loading_by' => $transaction->finish_loading_by ?? Auth::id(),
                'updated_by' => Auth::id()
            ];

            if (!$isAlreadyCompleted) {
                $updateData['timbangan_out_time'] = $transaction->timbangan_out_time ?? $now;
                $updateData['current_location_id'] = $timbanganLoc->id;
                $updateData['status'] = 'timbangan_out';
            }

            $transaction->update($updateData);

            if (!$isAlreadyCompleted) {
                // Create new tracking log for Timbangan (Menunggu Timbang Keluar)
                VehicleTracking::create([
                    'vehicle_transaction_id' => $transaction->id,
                    'location_id' => $timbanganLoc->id,
                    'arrival_time' => $now,
                    'status_notes' => 'Selesai dari WFG. Menunggu Timbang Keluar di Timbangan.',
                    'created_by' => Auth::id(),
                ]);
            }

            $broadcastStatus = $isAlreadyCompleted ? 'completed' : 'timbangan_out';
            $broadcastLoc = $isAlreadyCompleted ? ($transaction->currentLocation ? $transaction->currentLocation->s_loc : 'TIMBANGAN') : 'TIMBANGAN';
            $broadcastMsg = $isAlreadyCompleted
                ? "Truk {$noPol} selesai di WFG."
                : "Truk {$noPol} selesai di WFG dan diarahkan kembali ke Timbangan untuk Timbang Keluar.";

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => $broadcastLoc,
                'status' => $broadcastStatus,
                'message' => $broadcastMsg,
                'time' => Carbon::now()->format('H:i:s')
            ]));

            DB::commit();

            // 4. Notifikasi ke supir bahwa proses muat/bongkar telah selesai (WFG)
            $this->notifyDriverCompleted($transaction, 'WFG');

            // 5. Pemanggilan otomatis truk antrian berikutnya jika kuota dock belum penuh
            $this->notifyNextDriverToEnterDockWfgOrSmu($transaction, 'WFG');

            return response()->json(['success' => true, 'message' => 'Proses Bongkar/Muat di WFG selesai. Truk diarahkan ke Timbangan.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal menyelesaikan bongkar/muat: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Cancel WFG loading/unloading process.
     */
    public function wfgCancelLoading(Request $request, $id)
    {
        return $this->processCancelLoading($request, $id, 'A001', 'WFG');
    }

    /**
     * Helper to reorder and compact SMU queue numbers (Deprecated: kini menggunakan model tiket tetap).
     */
    private function reorderSmuQueue()
    {
        // No-op: Nomor antrian kini permanen (Model Tiket RS)
    }

    /**
     * SMU Area View.
     */
    public function smuIndex()
    {
        $smuLoc = Location::whereIn('s_loc', ['A002', 'SMU'])->first();
        $items = VehicleItem::where(function ($q) use ($smuLoc) {
            if ($smuLoc) {
                $q->where('location_id', $smuLoc->id);
            }
        })->orWhereNull('location_id')->orderBy('name')->get();

        $vendors = VehicleVendor::orderBy('name')->get();
        $targetLocations = Location::where('s_loc', '!=', 'TMB')->get();
        $allItems = VehicleItem::orderBy('name')->get();
        return view('vehicle.monitoring.smu', compact('vendors', 'items', 'targetLocations', 'allItems'));
    }

    /**
     * Get JSON data for SMU Area.
     */
    public function smuData()
    {
        // Mencakup Form Muat maupun Form Bongkar di WFG/SMU (tabel bongkar_muats)
        $ecpMap = $this->buildActiveEcpMap(\App\Models\Wfg\BongkarMuat::class);

        $queue = VehicleTransaction::with(['vehicle', 'item', 'activeTracking'])
            ->where('status', 'smu')
            ->orderByRaw('CASE WHEN no_antrian IS NULL THEN 1 ELSE 0 END, COALESCE(DATE(check_in_time), DATE(queue_taken_time), DATE(created_at)) ASC, CAST(no_antrian AS UNSIGNED) ASC, COALESCE(queue_taken_time, check_in_time, created_at) ASC, check_in_time ASC')
            ->get()
            ->map(function ($tx) use ($ecpMap) {
                $tracking = $tx->activeTracking;

                $arrivalTime = $tracking ? $tracking->arrival_time : $tx->check_in_time;
                $isOvernight = $tx->queue_taken_time ? $tx->queue_taken_time->lt(Carbon::today()) : ($tx->created_at ? $tx->created_at->lt(Carbon::today()) : false);
                $noPol = $tx->vehicle ? $tx->vehicle->no_pol : 'N/A';
                $txDate = $arrivalTime ?? $tx->check_in_time ?? $tx->created_at;

                return [
                    'id' => $tx->id,
                    'no_antrian' => $tx->no_antrian,
                    'is_overnight' => $isOvernight,
                    'no_pol' => $noPol,
                    'no_ecp' => $this->resolveEcpFromMap($noPol, $ecpMap, $txDate, $tx->start_loading_time, $tx->no_spb),
                    'vendor' => $tx->vendor,
                    'nama_driver' => $tx->nama_driver,
                    'no_hp_driver' => $tx->no_hp_driver,
                    'jenis' => $tx->jenis,
                    'item_name' => $tx->item ? $tx->item->name : 'N/A',
                    'no_spb' => $tx->no_spb ?? '-',
                    'qty_spb' => $tx->qty_spb ? number_format($tx->qty_spb, 2) : '-',
                    'unloading_status' => $tx->unloading_status,
                    'arrival_time' => $arrivalTime ? $arrivalTime->format('H:i') : '-',
                    'arrival_timestamp' => $arrivalTime ? $arrivalTime->timestamp : null,
                    'queue_taken_time' => $tx->queue_taken_time ? $tx->queue_taken_time->format('H:i') : null,
                    'queue_taken_timestamp' => $tx->queue_taken_time ? $tx->queue_taken_time->timestamp : null,
                    'start_loading_time' => $tx->start_loading_time ? $tx->start_loading_time->format('H:i') : null,
                    'start_loading_timestamp' => $tx->start_loading_time ? $tx->start_loading_time->timestamp : null,
                    'finish_loading_time' => $tx->finish_loading_time ? $tx->finish_loading_time->format('H:i') : null,
                    'finish_loading_timestamp' => $tx->finish_loading_time ? $tx->finish_loading_time->timestamp : null,
                    'follow_up_time' => $tx->follow_up_time ? $tx->follow_up_time->format('H:i') : null,
                    'follow_up_timestamp' => $tx->follow_up_time ? $tx->follow_up_time->timestamp : null,
                    'follow_up_target' => $tx->follow_up_target,
                    'follow_up_notes' => $tx->follow_up_notes,
                    'target_sloc' => $tx->targetLocation ? $tx->targetLocation->s_loc : null,
                    'sloc' => $tx->targetLocation ? $tx->targetLocation->s_loc : null,
                ];
            });

        return response()->json([
            'queue' => $queue
        ]);
    }

    /**
     * Start SMU process.
     */
    public function smuStartLoading(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));

            // Auto-assign queue number if not yet set
            if (empty($transaction->no_antrian)) {
                $formattedAntrian = $this->generateNextQueueNumber($transaction);
            } else {
                $formattedAntrian = $transaction->no_antrian;
            }

            $transaction->update([
                'no_antrian' => $formattedAntrian,
                'queue_taken_time' => $transaction->queue_taken_time ?? Carbon::now(),
                'queue_taken_by' => $transaction->queue_taken_by ?? Auth::id(),
                'unloading_status' => 'process',
                'start_loading_time' => $transaction->start_loading_time ?? Carbon::now(),
                'start_loading_by' => $transaction->start_loading_by ?? Auth::id(),
                'updated_by' => Auth::id()
            ]);

            $this->reorderSmuQueue();
            $transaction->refresh();
            $formattedAntrian = $transaction->no_antrian ?? $formattedAntrian;

            $actionName = $transaction->jenis === 'slipsheet' ? 'Muat' : 'Bongkar';
            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            if ($activeTrack) {
                $activeTrack->update([
                    'status_notes' => "Mulai Proses {$actionName} di SMU. (Antrian #{$formattedAntrian})"
                ]);
            }

            // Pastikan ter-release dari slot parkir
            $this->releaseKantongParkirSlot($noPol, "Mulai proses {$actionName} di SMU");

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => 'SMU',
                'status' => 'smu',
                'message' => "Truk {$noPol} mulai proses {$actionName} di SMU (Antrian #{$formattedAntrian}).",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            DB::commit();

            // 3. Notifikasi ke supir antrian berikutnya untuk bersiap-siap (SMU)
            $this->notifyNextDriverToPrepare($transaction, 'SMU');

            return response()->json([
                'success' => true,
                'message' => "Proses {$actionName} untuk truk {$noPol} (Antrian #{$formattedAntrian}) berhasil dimulai."
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal memulai proses: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Complete SMU activity.
     */
    public function smuComplete(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));

            // Conclude SMU tracking
            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            $now = Carbon::now();
            $duration = $activeTrack ? abs($now->diffInSeconds($activeTrack->arrival_time, false)) : 0;

            if ($activeTrack) {
                $activeTrack->update([
                    'departure_time' => $now,
                    'duration_seconds' => $duration,
                    'status_notes' => 'Aktivitas SMU Selesai. Truk kembali ke Timbangan.',
                    'created_by' => Auth::id(),
                ]);
            }

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

            $timbanganLoc = Location::where('s_loc', 'TMB')->first();
            if (!$timbanganLoc) {
                throw new \Exception('Lokasi TIMBANGAN tidak ditemukan di database.');
            }

            // Update transaction to timbangan_out (hanya jika belum checkout/completed)
            $isAlreadyCompleted = ($transaction->status === 'completed' || !empty($transaction->check_out_time));

            $updateData = [
                'unloading_status' => 'completed',
                'finish_loading_time' => $transaction->finish_loading_time ?? $now,
                'finish_loading_by' => $transaction->finish_loading_by ?? Auth::id(),
                'updated_by' => Auth::id()
            ];

            if (!$isAlreadyCompleted) {
                $updateData['timbangan_out_time'] = $transaction->timbangan_out_time ?? $now;
                $updateData['current_location_id'] = $timbanganLoc->id;
                $updateData['status'] = 'timbangan_out';
            }

            $transaction->update($updateData);

            if (!$isAlreadyCompleted) {
                // Create new tracking log for Timbangan
                VehicleTracking::create([
                    'vehicle_transaction_id' => $transaction->id,
                    'location_id' => $timbanganLoc->id,
                    'arrival_time' => $now,
                    'created_by' => Auth::id(),
                ]);
            }

            $broadcastStatus = $isAlreadyCompleted ? 'completed' : 'timbangan_out';
            $broadcastLoc = $isAlreadyCompleted ? ($transaction->currentLocation ? $transaction->currentLocation->s_loc : 'TIMBANGAN') : 'TIMBANGAN';
            $broadcastMsg = $isAlreadyCompleted
                ? "Proses Truk {$noPol} di SMU selesai."
                : "Proses Truk {$noPol} di SMU selesai. Truk kembali ke Timbangan untuk Check-Out.";

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => $broadcastLoc,
                'status' => $broadcastStatus,
                'message' => $broadcastMsg,
                'time' => $now->format('H:i:s')
            ]));

            DB::commit();

            // 4. Notifikasi ke supir bahwa proses muat/bongkar telah selesai (SMU)
            $this->notifyDriverCompleted($transaction, 'SMU');

            // 5. Pemanggilan otomatis truk antrian berikutnya jika kuota dock belum penuh
            $this->notifyNextDriverToEnterDockWfgOrSmu($transaction, 'SMU');

            return response()->json(['success' => true, 'message' => 'Truk ' . $noPol . ' selesai di SMU. Diarahkan kembali ke Timbangan untuk Check-Out.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal memproses SMU: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Cancel SMU loading/unloading process.
     */
    public function smuCancelLoading(Request $request, $id)
    {
        return $this->processCancelLoading($request, $id, 'SMU', 'SMU');
    }

    /**
     * Unified helper to cancel loading/unloading process across areas (WPM, WRM, WFG, SMU).
     */
    private function processCancelLoading(Request $request, $id, string $areaCode, string $areaName)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));
            $jenis = strtolower(trim($transaction->jenis ?? ''));

            // Tentukan nama aksi: Bongkar / Muat
            $actionName = ($jenis === 'bongkaran') ? 'Bongkar' : 'Muat';
            if ($areaCode === 'SMU') {
                $actionName = ($jenis === 'slipsheet' || $jenis === 'curah') ? 'Muat' : 'Bongkar';
            }

            $reason = trim($request->input('reason', ''));
            $reasonNote = !empty($reason) ? " Alasan: {$reason}." : "";

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';
            $oldAntrian = $transaction->no_antrian;

            // Conclude active tracking at current area
            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            $now = Carbon::now();
            $duration = $activeTrack ? abs($now->diffInSeconds($activeTrack->arrival_time, false)) : 0;

            if ($activeTrack) {
                $activeTrack->update([
                    'departure_time' => $now,
                    'duration_seconds' => $duration,
                    'status_notes' => "Batal Proses {$actionName} di {$areaName}.{$reasonNote} Truk kembali ke Timbangan."
                ]);
            }

            // Release kantong parkir slot jika ada
            $this->releaseKantongParkirSlot($noPol, "Batal proses {$actionName} di {$areaName}");

            $timbanganLoc = Location::where('s_loc', 'TMB')->first();
            if (!$timbanganLoc) {
                throw new \Exception('Lokasi TIMBANGAN tidak ditemukan di database.');
            }

            $isAlreadyCompleted = ($transaction->status === 'completed' || !empty($transaction->check_out_time));

            $updateData = [
                'unloading_status' => 'cancelled',
                'finish_loading_time' => $transaction->finish_loading_time ?? $now,
                'finish_loading_by' => $transaction->finish_loading_by ?? Auth::id(),
                'no_antrian' => null,
                'follow_up_notes' => "Batal {$actionName} ({$areaName})" . (!empty($reason) ? ": {$reason}" : ""),
                'updated_by' => Auth::id()
            ];

            if (!$isAlreadyCompleted) {
                $updateData['timbangan_out_time'] = $transaction->timbangan_out_time ?? $now;
                $updateData['current_location_id'] = $timbanganLoc->id;
                $updateData['status'] = 'timbangan_out';
            }

            $transaction->update($updateData);

            if (!$isAlreadyCompleted) {
                // Create new tracking log for Timbangan
                VehicleTracking::create([
                    'vehicle_transaction_id' => $transaction->id,
                    'location_id' => $timbanganLoc->id,
                    'arrival_time' => $now,
                    'status_notes' => "Tiba di Timbangan untuk Check-Out (Batal {$actionName} di {$areaName}).",
                    'created_by' => Auth::id(),
                ]);
            }

            $broadcastStatus = $isAlreadyCompleted ? 'completed' : 'timbangan_out';
            $broadcastLoc = $isAlreadyCompleted ? ($transaction->currentLocation ? $transaction->currentLocation->s_loc : 'TIMBANGAN') : 'TIMBANGAN';
            $broadcastMsg = "Proses {$actionName} Truk {$noPol} di {$areaName} dibatalkan. Truk kembali ke Timbangan untuk Check-Out.";

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => $broadcastLoc,
                'status' => $broadcastStatus,
                'message' => $broadcastMsg,
                'time' => $now->format('H:i:s')
            ]));

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => "Proses {$actionName} truk {$noPol} di {$areaName} berhasil dibatalkan. Truk diarahkan kembali ke Timbangan untuk Check-Out."
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal membatalkan proses: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check-Out vehicle at scales.
     */
    public function timbanganCheckOut(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));

            // Conclude active tracking (TIMBANGAN_OUT)
            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            $now = Carbon::now();
            $duration = $activeTrack ? abs($now->diffInSeconds($activeTrack->arrival_time, false)) : 0;

            if ($activeTrack) {
                $activeTrack->update([
                    'departure_time' => $now,
                    'duration_seconds' => $duration,
                    'status_notes' => 'Timbang Keluar Selesai. Check-Out.',
                    'created_by' => Auth::id(),
                ]);
            }

            $noPol = $transaction->vehicle->no_pol;

            // Finalize transaction
            $transaction->update([
                'status' => 'completed',
                'check_out_time' => $now,
                'check_out_by' => Auth::id(),
                'timbangan_out_by' => Auth::id(),
                'updated_by' => Auth::id()
            ]);

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => 'TIMBANGAN',
                'status' => 'completed',
                'message' => "Truk {$noPol} telah timbang keluar (Check-Out) dan meninggalkan area.",
                'time' => $now->format('H:i:s')
            ]));

            DB::commit();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Truk ' . $noPol . ' berhasil Timbang Keluar (Check-Out).'
                ]);
            }
            return redirect()->route('vehicle.monitoring.timbangan')->with('success', 'Truk ' . $noPol . ' berhasil Timbang Keluar (Check-Out).');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal Check-Out: ' . $e->getMessage()
                ], 500);
            }
            return redirect()->route('vehicle.monitoring.timbangan')->with('error', 'Gagal Check-Out: ' . $e->getMessage());
        }
    }

    /**
     * Follow up transaction to area (QC, WFG, SMU, WRM, WPM, etc.).
     */
    public function timbanganFollowUpArea(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::with(['vehicle', 'currentLocation', 'targetLocation'])->findOrFail($id);

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';
            $targetArea = strtoupper($request->target_area ?? 'ALL');
            $notes = $request->notes ? trim($request->notes) : null;
            $now = Carbon::now();

            $transaction->update([
                'follow_up_time' => $now,
                'follow_up_target' => $targetArea,
                'follow_up_notes' => $notes,
                'follow_up_by' => Auth::id(),
                'updated_by' => Auth::id()
            ]);

            // Update status log catatan in active tracking if exists
            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            if ($activeTrack) {
                $msgNote = "Follow up dari Timbangan ke Area {$targetArea}" . ($notes ? ": {$notes}" : ".");
                $activeTrack->update([
                    'status_notes' => $msgNote
                ]);
            }

            $operatorName = Auth::user()->name ?? 'Operator Timbangan';
            $targetSloc = $transaction->targetLocation ? $transaction->targetLocation->s_loc : '';

            // Cek apakah WhatsApp follow up sudah pernah dikirim sebelumnya untuk transaksi ini
            $alreadyFollowedUp = !empty($transaction->follow_up_time) || Cache::has("fu_timbangan_wa_sent_{$transaction->id}");

            // Broadcast Event for Realtime Alert (tetap dikirim setiap klik untuk notifikasi web real-time)
            event(new VehicleStatusUpdated([
                'type' => 'follow_up',
                'action' => 'follow_up',
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'no_spb' => $transaction->no_spb ?? '-',
                'target_area' => $targetArea,
                'target_sloc' => $targetSloc,
                'notes' => $notes,
                'sender' => $operatorName,
                'status' => $transaction->status,
                'qc_status' => $transaction->qc_status,
                'message' => "Peringatan Follow Up dari Timbangan: Truk {$noPol} menunggu konfirmasi selesai / keputusan QC di area {$targetArea}.",
                'time' => $now->format('H:i:s')
            ]));

            DB::commit();

            // Kirim notifikasi WhatsApp ke Foreman Area terkait (SMU/WFG -> Foreman WFG, WRM/WPM -> Foreman WRM)
            // WhatsApp HANYA dikirim sekali saja per transaksi (tidak di-spam per klik)
            if (!$alreadyFollowedUp) {
                $this->sendFollowUpForemanAlert($transaction, $targetArea, $notes);
                Cache::put("fu_timbangan_wa_sent_{$transaction->id}", true, 86400 * 3);
                $responseMsg = "Notifikasi follow up berhasil dikirim ke area {$targetArea} dan WhatsApp Foreman untuk Truk {$noPol}.";
            } else {
                Log::info("[VehicleTracking] Skip duplicate WA follow-up timbangan untuk truk {$noPol} (ID: {$transaction->id}) karena sudah pernah dikirim sebelumnya. Notifikasi real-time web tetap terkirim.");
                $responseMsg = "Notifikasi follow up real-time berhasil dikirim ke area {$targetArea} untuk Truk {$noPol}. (WhatsApp Foreman sudah pernah dikirim sebelumnya).";
            }

            return response()->json([
                'success' => true,
                'message' => $responseMsg
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim follow up: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Kirim pesan WhatsApp singkat & humanis ke supir saat truk sudah antri check-out (timbangan_out).
     */
    public function timbanganSendWaDriver(Request $request, $id)
    {
        $validated = $request->validate([
            'type' => 'required|in:segera_timbang_out,selisih_selesai',
        ]);

        $transaction = VehicleTransaction::with('vehicle')->findOrFail($id);
        $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

        if (strtolower((string) $transaction->status) !== 'timbangan_out') {
            return response()->json([
                'success' => false,
                'message' => "Truk {$noPol} belum berstatus antri Check-Out Timbangan.",
            ], 422);
        }

        $cooldownKey = "timbangan_wa_driver_cooldown_{$transaction->id}";
        $cooldownUntil = Cache::get($cooldownKey);
        if ($cooldownUntil && (int) $cooldownUntil > time()) {
            $remSec = (int) $cooldownUntil - time();
            $remMin = (int) floor($remSec / 60);
            $remS   = $remSec % 60;
            $remText = $remMin > 0
                ? ($remS > 0 ? "{$remMin} menit {$remS} detik" : "{$remMin} menit")
                : "{$remS} detik";

            return response()->json([
                'success' => false,
                'cooldown_until' => (int) $cooldownUntil,
                'message' => "Truk {$noPol} baru saja dipanggil via WA. Tunggu {$remText} lagi untuk panggilan berikutnya.",
            ], 429);
        }

        $driver = $this->resolveDriverInfo($transaction->nama_driver, $transaction->no_hp_driver);
        $cleanPhone = preg_replace('/[^0-9]/', '', $driver['phone'] ?? '');
        if (empty($cleanPhone) || strlen($cleanPhone) < 8) {
            return response()->json([
                'success' => false,
                'message' => "Nomor HP supir belum tersedia atau tidak valid untuk truk {$noPol}.",
            ], 422);
        }

        $hour = (int) Carbon::now('Asia/Jakarta')->format('G');
        $salam = $hour < 11 ? 'pagi' : ($hour < 15 ? 'siang' : ($hour < 18 ? 'sore' : 'malam'));
        $driverName = $driver['name'] ?: 'Supir';

        if ($validated['type'] === 'selisih_selesai') {
            $message = "Halo Pak {$driverName}, selamat {$salam}. Info untuk truk {$noPol}, pengecekan selisih sudah selesai ya Pak. Mohon segera menuju area Timbangan untuk proses timbang keluar. Terima kasih.";
        } else {
            $message = "Halo Pak {$driverName}, selamat {$salam}. Mohon bantuannya untuk truk {$noPol} agar segera menuju area Timbangan untuk proses timbang keluar (Check-Out) ya Pak. Terima kasih.";
        }

        $res = app(FonnteService::class)->queueMessage(
            $cleanPhone,
            $message,
            120,
            [],
            "Timbangan WA Driver ({$validated['type']}) - {$noPol}"
        );

        if (empty($res['status'])) {
            return response()->json([
                'success' => false,
                'message' => $res['message'] ?? 'Gagal menjadwalkan pesan WhatsApp.',
            ], 500);
        }

        $expiresAt = Carbon::now()->addMinutes(15)->timestamp;
        Cache::put($cooldownKey, $expiresAt, now()->addMinutes(15));

        return response()->json([
            'success' => true,
            'cooldown_until' => $expiresAt,
            'message' => "Pesan WhatsApp berhasil masuk antrian untuk {$driver['display']} (Truk {$noPol}).",
        ]);
    }

    /**
     * Follow up from Area (WFG / SMU / WRM / WPM / QC) to Timbangan:
     * 1. unregistered   : Truk sudah berada di area namun belum terdaftar di Timbangan
     * 2. data_correction: Usulan koreksi kesalahan data (vendor, item, jenis, lokasi tujuan, no_pol, no_spb, qty_spb)
     */
    public function followUpTimbangan(Request $request)
    {
        $followUpType = strtolower(trim((string) $request->input('follow_up_type', 'unregistered')));
        $now = Carbon::now();

        if ($followUpType === 'data_correction') {
            $request->validate([
                'transaction_id'             => 'required|exists:vehicle_transactions,id',
                'area'                       => 'required|string|max:50',
                'corrected_no_pol'           => 'nullable|string|max:20',
                'corrected_vendor'           => 'nullable|string|max:100',
                'corrected_item_id'          => 'nullable|exists:vehicle_items,id',
                'corrected_jenis'            => 'nullable|string|in:bongkaran,slipsheet,curah,retur',
                'corrected_target_location_id' => 'nullable|exists:locations,id',
                'corrected_no_spb'           => 'nullable|string|max:100',
                'corrected_qty_spb'          => 'nullable|numeric|min:0',
                'notes'                      => 'nullable|string|max:500',
            ]);

            try {
                $tx = VehicleTransaction::with(['vehicle', 'item', 'targetLocation'])->findOrFail($request->transaction_id);
                $area = strtoupper(trim((string) $request->area));
                $notes = trim((string) ($request->notes ?? ''));

                $curNoPol = strtoupper(str_replace(' ', '', (string) ($tx->vehicle ? $tx->vehicle->no_pol : '')));
                $curVendor = trim((string) ($tx->vendor ?? ''));
                $curJenis = strtolower(trim((string) ($tx->jenis ?? '')));
                $curItemId = $tx->item_id ? (int) $tx->item_id : null;
                $curItemName = $tx->item ? $tx->item->name : '-';
                $curTargetId = $tx->target_location_id ? (int) $tx->target_location_id : null;
                $curTargetName = $tx->targetLocation ? "{$tx->targetLocation->name} ({$tx->targetLocation->s_loc})" : '-';
                $curNoSpb = trim((string) ($tx->no_spb ?? ''));
                $curQtySpb = $tx->qty_spb !== null ? (float) $tx->qty_spb : null;

                $corrNoPol = $request->filled('corrected_no_pol')
                    ? strtoupper(str_replace(' ', '', (string) $request->corrected_no_pol))
                    : null;
                $corrVendor = $request->filled('corrected_vendor') ? trim((string) $request->corrected_vendor) : null;
                $corrJenis = $request->filled('corrected_jenis') ? strtolower(trim((string) $request->corrected_jenis)) : null;
                $corrItemId = $request->filled('corrected_item_id') ? (int) $request->corrected_item_id : null;
                $corrItem = $corrItemId ? VehicleItem::find($corrItemId) : null;
                $corrTargetId = $request->filled('corrected_target_location_id') ? (int) $request->corrected_target_location_id : null;
                $corrTargetLoc = $corrTargetId ? Location::find($corrTargetId) : null;
                $corrNoSpb = $request->filled('corrected_no_spb') ? trim((string) $request->corrected_no_spb) : null;
                $corrQtySpb = $request->filled('corrected_qty_spb') ? (float) $request->corrected_qty_spb : null;

                $changes = [];
                if ($corrNoPol !== null && $corrNoPol !== '' && $corrNoPol !== $curNoPol) {
                    $changes[] = ['field' => 'No. Polisi', 'from' => $curNoPol ?: '-', 'to' => $corrNoPol];
                }
                if ($corrVendor !== null && $corrVendor !== '' && strcasecmp($corrVendor, $curVendor) !== 0) {
                    $changes[] = ['field' => 'Vendor', 'from' => $curVendor ?: '-', 'to' => $corrVendor];
                }
                if ($corrItemId !== null && $corrItemId !== $curItemId && $corrItem) {
                    $changes[] = ['field' => 'Item', 'from' => $curItemName ?: '-', 'to' => $corrItem->name];
                }
                if ($corrJenis !== null && $corrJenis !== '' && $corrJenis !== $curJenis) {
                    $changes[] = ['field' => 'Jenis Aktivitas', 'from' => $curJenis ? ucfirst($curJenis) : '-', 'to' => ucfirst($corrJenis)];
                }
                if ($corrTargetId !== null && $corrTargetId !== $curTargetId && $corrTargetLoc) {
                    $changes[] = ['field' => 'Lokasi Tujuan', 'from' => $curTargetName ?: '-', 'to' => "{$corrTargetLoc->name} ({$corrTargetLoc->s_loc})"];
                }
                if ($corrNoSpb !== null && $corrNoSpb !== '' && $corrNoSpb !== $curNoSpb) {
                    $changes[] = ['field' => 'No. SPB', 'from' => $curNoSpb ?: '-', 'to' => $corrNoSpb];
                }
                if ($corrQtySpb !== null && $corrQtySpb !== $curQtySpb) {
                    $changes[] = [
                        'field' => 'Qty SPB',
                        'from'  => $curQtySpb !== null ? number_format($curQtySpb, 2) : '-',
                        'to'    => number_format($corrQtySpb, 2),
                    ];
                }

                if (empty($changes) && $notes === '') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Isi minimal satu usulan perubahan data atau keterangan kesalahan.',
                    ], 422);
                }

                $senderName = Auth::user()->nama_lengkap ?? Auth::user()->name ?? 'Operator ' . $area;
                $followupKey = 'correction_' . $tx->id;

                $changesSummaryText = !empty($changes)
                    ? implode(', ', array_map(fn($c) => "{$c['field']}: {$c['from']} -> {$c['to']}", $changes))
                    : 'Catatan Koreksi: ' . $notes;

                $followUpPayload = [
                    'followup_key'   => $followupKey,
                    'type'           => 'follow_up_timbangan',
                    'follow_up_type' => 'data_correction',
                    'action'         => 'data_correction',
                    'transaction_id' => $tx->id,
                    'no_transaction' => $tx->no_transaction,
                    'no_pol'         => $curNoPol ?: 'N/A',
                    'current_data'   => [
                        'no_pol'               => $curNoPol,
                        'vendor'               => $curVendor,
                        'jenis'                => $curJenis,
                        'item_id'              => $curItemId,
                        'item_name'            => $curItemName,
                        'target_location_id'   => $curTargetId,
                        'target_location_name' => $curTargetName,
                        'no_spb'               => $curNoSpb,
                        'qty_spb'              => $curQtySpb,
                    ],
                    'suggested_data' => [
                        'no_pol'               => ($corrNoPol !== null && $corrNoPol !== '') ? $corrNoPol : null,
                        'vendor'               => ($corrVendor !== null && $corrVendor !== '') ? $corrVendor : null,
                        'jenis'                => ($corrJenis !== null && $corrJenis !== '') ? $corrJenis : null,
                        'item_id'              => $corrItemId,
                        'item_name'            => $corrItem ? $corrItem->name : null,
                        'target_location_id'   => $corrTargetId,
                        'target_location_name' => $corrTargetLoc ? "{$corrTargetLoc->name} ({$corrTargetLoc->s_loc})" : null,
                        'no_spb'               => ($corrNoSpb !== null && $corrNoSpb !== '') ? $corrNoSpb : null,
                        'qty_spb'              => $corrQtySpb,
                    ],
                    'changes'        => $changes,
                    'source_area'    => $area,
                    'target_area'    => 'TIMBANGAN',
                    'notes'          => $notes ?: null,
                    'sender'         => $senderName,
                    'message'        => "Koreksi Data dari {$area} untuk Truk {$curNoPol}: {$changesSummaryText}.",
                    'time'           => $now->format('H:i:s'),
                    'timestamp'      => $now->timestamp,
                ];

                $followUpList = Cache::get('unregistered_vehicle_followups', []);
                $followUpList = array_values(array_filter($followUpList, function ($item) use ($followupKey, $tx) {
                    $existingKey = $item['followup_key'] ?? '';
                    if ($existingKey !== '') {
                        return $existingKey !== $followupKey;
                    }
                    return (int) ($item['transaction_id'] ?? 0) !== (int) $tx->id;
                }));
                $followUpList[] = $followUpPayload;
                Cache::put('unregistered_vehicle_followups', $followUpList, 86400);

                event(new VehicleStatusUpdated($followUpPayload));

                return response()->json([
                    'success' => true,
                    'message' => "Laporan kesalahan data untuk truk {$curNoPol} berhasil dikirim ke Timbangan.",
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengirim koreksi data ke Timbangan: ' . $e->getMessage(),
                ], 500);
            }
        }

        // Default Mode: unregistered (Tambah Data Truk Belum Terdaftar)
        $request->validate([
            'no_pol' => 'required|string|max:20',
            'vendor' => 'nullable|string|max:100',
            'jenis' => 'required|string|in:bongkaran,slipsheet,curah,retur',
            'item_id' => 'nullable|exists:vehicle_items,id',
            'no_spb' => 'nullable|string|max:100',
            'qty_spb' => 'nullable|numeric|min:0',
            'area' => 'required|string|max:50',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $noPol = strtoupper(str_replace(' ', '', $request->no_pol));
            $vendor = trim($request->vendor ?? '');
            $jenis = strtolower(trim($request->jenis));
            $area = strtoupper(trim($request->area));
            $notes = trim($request->notes ?? '');
            $noSpb = trim($request->no_spb ?? '');
            $qtySpb = $request->filled('qty_spb') ? (float)$request->qty_spb : null;
            $itemId = $request->item_id;
            $item = $itemId ? VehicleItem::find($itemId) : null;
            $itemName = $item ? $item->name : null;

            if ($vendor) {
                VehicleVendor::firstOrCreate(['name' => $vendor]);
            }

            $senderName = Auth::user()->nama_lengkap ?? Auth::user()->name ?? 'Operator ' . $area;
            $followupKey = 'unregistered_' . $noPol;

            $followUpPayload = [
                'followup_key' => $followupKey,
                'type' => 'follow_up_timbangan',
                'follow_up_type' => 'unregistered',
                'action' => 'unregistered_vehicle',
                'no_pol' => $noPol,
                'vendor' => $vendor ?: '-',
                'jenis' => $jenis,
                'item_id' => $itemId,
                'item_name' => $itemName ?: '-',
                'no_spb' => $noSpb ?: null,
                'qty_spb' => $qtySpb,
                'source_area' => $area,
                'target_area' => 'TIMBANGAN',
                'notes' => $notes ?: null,
                'sender' => $senderName,
                'message' => "Peringatan Follow Up dari {$area}: Truk {$noPol} ({$vendor}" . ($itemName ? " - {$itemName}" : "") . " - " . ucfirst($jenis) . ") sudah berada di lokasi {$area} namun belum terdaftar di Timbangan.",
                'time' => $now->format('H:i:s'),
                'timestamp' => $now->timestamp
            ];

            // Simpan data follow up ke Cache agar tidak hilang jika operator merefresh atau sebelum event ditangkap
            $followUpList = Cache::get('unregistered_vehicle_followups', []);
            $followUpList = array_values(array_filter($followUpList, function ($item) use ($noPol, $followupKey) {
                if (!empty($item['followup_key'])) {
                    return $item['followup_key'] !== $followupKey;
                }
                return !(strtoupper(str_replace(' ', '', $item['no_pol'] ?? '')) === $noPol
                    && ($item['action'] ?? 'unregistered_vehicle') === 'unregistered_vehicle');
            }));
            $followUpList[] = $followUpPayload;
            Cache::put('unregistered_vehicle_followups', $followUpList, 86400);

            // Broadcast Realtime Event
            event(new VehicleStatusUpdated($followUpPayload));

            return response()->json([
                'success' => true,
                'message' => "Pemberitahuan follow up untuk truk {$noPol} berhasil dikirim ke Timbangan."
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim follow up ke Timbangan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Dismiss / hapus data follow up Timbangan (baik unregistered maupun koreksi data) dari Cache Timbangan.
     */
    public function dismissFollowUpTimbangan(Request $request)
    {
        $request->validate([
            'no_pol'         => 'nullable|string|max:20',
            'followup_key'   => 'nullable|string|max:60',
            'transaction_id' => 'nullable|integer',
        ]);

        if (!$request->filled('followup_key') && !$request->filled('transaction_id') && !$request->filled('no_pol')) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter followup_key, transaction_id, atau no_pol wajib diisi.'
            ], 422);
        }

        try {
            $noPol = $request->filled('no_pol') ? strtoupper(str_replace(' ', '', $request->no_pol)) : '';
            $followupKey = trim((string) ($request->followup_key ?? ''));
            $txId = $request->filled('transaction_id') ? (int) $request->transaction_id : 0;

            $followUpList = Cache::get('unregistered_vehicle_followups', []);
            $filteredFollowUps = array_values(array_filter($followUpList, function ($item) use ($noPol, $followupKey, $txId) {
                if ($followupKey !== '') {
                    if (!empty($item['followup_key']) && $item['followup_key'] === $followupKey) {
                        return false;
                    }
                    if ($txId > 0 && (int) ($item['transaction_id'] ?? 0) === $txId && ($item['action'] ?? '') === 'data_correction') {
                        return false;
                    }
                    return true;
                }
                if ($txId > 0 && (int) ($item['transaction_id'] ?? 0) === $txId) {
                    return false;
                }
                if ($noPol !== '' && strtoupper(str_replace(' ', '', $item['no_pol'] ?? '')) === $noPol) {
                    return false;
                }
                return true;
            }));

            Cache::put('unregistered_vehicle_followups', $filteredFollowUps, 86400);

            $labelNoPol = $noPol !== '' ? $noPol : ($txId > 0 ? "TX #{$txId}" : $followupKey);

            // Broadcast status update event
            event(new VehicleStatusUpdated([
                'type' => 'dismiss_follow_up_timbangan',
                'followup_key' => $followupKey ?: null,
                'no_pol' => $noPol ?: null,
                'message' => "Follow up untuk truk {$labelNoPol} telah dihapus/dibatalkan dari Timbangan.",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            return response()->json([
                'success' => true,
                'message' => "Peringatan follow up untuk truk {$labelNoPol} berhasil dihapus."
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus follow up: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate running queue number (+1 auto increment) strictly scoped by dock pool:
     * 1. Slipsheet (WFG Slipsheet saja)
     * 2. Curah (WFG Curah saja)
     * 3. Bongkaran & SMU (Antrian gabungan untuk WFG Bongkaran + semua truk di Area SMU)
     */
    public function generateNextQueueNumber(VehicleTransaction $transaction): string
    {
        $category = $this->resolveDockCategory($transaction);
        $windowStart = $this->getQueueOperationalWindowStart();
        $lastSyncAt = $this->getManualQueueSyncTimestamp($category, $windowStart);
        $effectiveStart = ($lastSyncAt && $lastSyncAt->gt($windowStart)) ? $lastSyncAt : $windowStart;

        $query = VehicleTransaction::whereNotNull('no_antrian')
            ->where('id', '!=', $transaction->id)
            ->where(function ($syncQ) use ($effectiveStart) {
                $syncQ->where(function ($activeQ) {
                    $activeQ->whereNotIn('status', ['completed', 'timbangan_out'])
                        ->whereNull('finish_loading_time')
                        ->whereNull('check_out_time')
                        ->whereNull('timbangan_out_time');
                })->orWhereRaw('COALESCE(queue_taken_time, created_at) >= ?', [$effectiveStart])
                    ->orWhere('finish_loading_time', '>=', $effectiveStart);
            });

        if ($category === 'slipsheet') {
            // Group 1: WFG - slipsheet
            $query->where(function ($q) {
                $q->where('status', 'wfg')
                    ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
            })->where(function ($q) {
                $q->where('jenis', 'slipsheet')
                    ->orWhereNull('jenis')
                    ->orWhere('jenis', '');
            })->whereNotIn('status', ['smu', 'wrm', 'wpm'])
                ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU', 'B006', 'C001']));
        } elseif ($category === 'curah') {
            // Group 2: WFG - curah
            $query->where(function ($q) {
                $q->where('status', 'wfg')
                    ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
            })->where('jenis', 'curah')
                ->whereNotIn('status', ['smu', 'wrm', 'wpm'])
                ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU', 'B006', 'C001']));
        } else {
            // Group 3: WFG - bongkaran == SMU bongkaran
            $query->where(function ($q) {
                // 1. Area SMU
                $q->where(function ($smuQ) {
                    $smuQ->where('status', 'smu')
                        ->orWhereHas('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU']));
                })
                    // 2. ATAU Area WFG khusus jenis bongkaran
                    ->orWhere(function ($wfgQ) {
                        $wfgQ->where(function ($w) {
                            $w->where('status', 'wfg')
                                ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
                        })->where('jenis', 'bongkaran');
                    });
            })
                ->whereNotIn('status', ['wrm', 'wpm'])
                ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['B006', 'C001']));
        }

        $maxAntrian = $query->get()
            ->map(function ($tx) {
                return (int)$tx->no_antrian;
            })
            ->max();

        $nextAntrian = $maxAntrian ? $maxAntrian + 1 : 1;
        return str_pad($nextAntrian, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Sinkronisasi dan reset antrian harian (kompatibilitas panggilan langsung -> delegasi ke scheduled sync 07:30).
     */
    public function syncAndResetDailyQueues(): int
    {
        $result = $this->syncScheduledDailyQueues();
        return (int) ($result['updated_count'] ?? 0);
    }

    /**
     * Cek otorisasi user untuk menjalankan Sync Antrian manual.
     * Hanya Admin / Super Admin atau pemegang permission vms-admin-smu / vms-admin-wfg / vms-admin-wpm-wrm (beserta vms-admin-wpm / vms-admin-wrm).
     */
    private function canSyncVehicleQueue($user = null): bool
    {
        $user = $user ?? Auth::user();
        if (!$user) {
            return false;
        }

        if (
            $user->hasRole('super-admin')
            || $user->hasRole('admin')
            || $user->hasPermission('super-admin')
            || (bool) ($user->is_admin ?? false)
        ) {
            return true;
        }

        return $user->hasAnyPermission([
            'vms-admin-smu',
            'vms-admin-wfg',
            'vms-admin-wpm-wrm',
            'vms-admin-wpm',
            'vms-admin-wrm',
        ]);
    }

    /**
     * Hitung awal jendela operasional antrian (cut-off pukul 07:30 WIB - 07:29 WIB keesokan harinya).
     */
    private function getQueueOperationalWindowStart(?Carbon $now = null): Carbon
    {
        $now = $now ?? Carbon::now();
        $todayCutoff = $now->copy()->startOfDay()->setTime(7, 30, 0);

        return $now->lt($todayCutoff) ? $todayCutoff->copy()->subDay() : $todayCutoff;
    }

    /**
     * Ambil timestamp terakhir kali Sync Antrian dijalankan dalam jendela operasional aktif untuk kategori tertentu.
     */
    private function getManualQueueSyncTimestamp(string $category, ?Carbon $windowStart = null): ?Carbon
    {
        try {
            $windowStart = $windowStart ?? $this->getQueueOperationalWindowStart();
            $windowKey = $windowStart->toDateString();
            $val = Cache::get("vms_queue_manual_sync_at:{$windowKey}:{$category}");
            return $val ? Carbon::parse($val) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Simpan timestamp terakhir kali Sync Antrian dijalankan dalam jendela operasional aktif untuk kategori tertentu.
     */
    private function markManualQueueSynced(string $category, Carbon $syncedAt): void
    {
        try {
            $windowKey = $this->getQueueOperationalWindowStart($syncedAt)->toDateString();
            Cache::put("vms_queue_manual_sync_at:{$windowKey}:{$category}", $syncedAt->toDateTimeString(), 86400 * 2);
        } catch (\Throwable $e) {
            Log::warning("[VehicleTracking] Gagal menyimpan cache timestamp sync antrian ({$category}): " . $e->getMessage());
        }
    }

    /**
     * Eksekusi inti Sync Antrian (digunakan oleh tombol Sync Antrian manual & scheduler harian 07:30 WIB).
     */
    public function executeQueueSync(array $categoriesToSync, ?int $userId = null, string $source = 'manual', string $areaLabel = 'ALL'): array
    {
        $categoryLabels = [
            'slipsheet' => 'WFG Slipsheet',
            'curah' => 'WFG Curah',
            'bongkaran' => 'Bongkaran WFG & SMU',
            'qc' => 'QC Area',
            'wrm' => 'WRM Area',
            'wpm' => 'WPM Area',
        ];

        $now = Carbon::now();
        $updatedCount = 0;
        $totalActive = 0;
        $details = [];

        DB::beginTransaction();

        try {
            foreach ($categoriesToSync as $cat) {
                $query = VehicleTransaction::with('vehicle')
                    ->whereNotNull('no_antrian');

                if ($cat === 'slipsheet') {
                    $query->whereNotIn('status', ['completed', 'timbangan_out', 'smu', 'wrm', 'wpm', 'wrm_bongkar'])
                        ->whereNull('finish_loading_time')
                        ->whereNull('check_out_time')
                        ->whereNull('timbangan_out_time')
                        ->where(function ($q) {
                            $q->where('status', 'wfg')
                                ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
                        })->where(function ($q) {
                            $q->where('jenis', 'slipsheet')->orWhereNull('jenis')->orWhere('jenis', '');
                        })->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU', 'B006', 'C001']));
                } elseif ($cat === 'curah') {
                    $query->whereNotIn('status', ['completed', 'timbangan_out', 'smu', 'wrm', 'wpm', 'wrm_bongkar'])
                        ->whereNull('finish_loading_time')
                        ->whereNull('check_out_time')
                        ->whereNull('timbangan_out_time')
                        ->where(function ($q) {
                            $q->where('status', 'wfg')
                                ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
                        })->where('jenis', 'curah')
                        ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU', 'B006', 'C001']));
                } elseif ($cat === 'bongkaran') {
                    // Gabungan WFG Bongkaran + SMU (urutan sama)
                    $query->whereNotIn('status', ['completed', 'timbangan_out', 'wrm', 'wpm', 'wrm_bongkar'])
                        ->whereNull('finish_loading_time')
                        ->whereNull('check_out_time')
                        ->whereNull('timbangan_out_time')
                        ->where(function ($q) {
                            $q->where(function ($smuQ) {
                                $smuQ->where('status', 'smu')
                                    ->orWhereHas('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU']));
                            })->orWhere(function ($wfgQ) {
                                $wfgQ->where(function ($w) {
                                    $w->where('status', 'wfg')
                                        ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
                                })->where('jenis', 'bongkaran');
                            });
                        })->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['B006', 'C001']));
                } elseif ($cat === 'qc') {
                    $query->whereIn('qc_status', ['waiting_dokumen', 'waiting_sampling', 'on_check'])
                        ->whereNull('finish_sampling_time');
                } elseif ($cat === 'wrm') {
                    $query->whereNotIn('status', ['completed', 'timbangan_out'])
                        ->whereNull('finish_loading_time')
                        ->whereNull('check_out_time')
                        ->whereNull('timbangan_out_time')
                        ->where(function ($qcExclude) {
                            $qcExclude->whereNull('qc_status')
                                ->orWhereNotIn('qc_status', ['waiting_dokumen', 'waiting_sampling', 'on_check'])
                                ->orWhereNotNull('finish_sampling_time');
                        })
                        ->where(function ($q) {
                            $q->where('status', 'wrm_bongkar')
                                ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'B006'));
                        });
                } elseif ($cat === 'wpm') {
                    $query->whereNotIn('status', ['completed', 'timbangan_out'])
                        ->whereNull('finish_loading_time')
                        ->whereNull('check_out_time')
                        ->whereNull('timbangan_out_time')
                        ->where(function ($qcExclude) {
                            $qcExclude->whereNull('qc_status')
                                ->orWhereNotIn('qc_status', ['waiting_dokumen', 'waiting_sampling', 'on_check'])
                                ->orWhereNotNull('finish_sampling_time');
                        })
                        ->where(function ($q) {
                            $q->where('status', 'wpm')
                                ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'C001'));
                        });
                }

                $activeTxs = $query->lockForUpdate()->get();
                $catActiveCount = $activeTxs->count();
                $catUpdatedCount = 0;
                $totalActive += $catActiveCount;

                if ($catActiveCount > 0) {
                    $sortedTxs = $activeTxs->sort(function ($a, $b) use ($now) {
                        $resolveEffectiveDate = function ($tx) use ($now) {
                            $dates = [];
                            if ($tx->check_in_time) {
                                $dates[] = Carbon::parse($tx->check_in_time)->toDateString();
                            }
                            if ($tx->queue_taken_time) {
                                $dates[] = Carbon::parse($tx->queue_taken_time)->toDateString();
                            }
                            if (empty($dates)) {
                                $dates[] = $tx->created_at
                                    ? Carbon::parse($tx->created_at)->toDateString()
                                    : $now->toDateString();
                            }
                            sort($dates);
                            return $dates[0];
                        };

                        $effectiveDateA = $resolveEffectiveDate($a);
                        $effectiveDateB = $resolveEffectiveDate($b);
                        if ($effectiveDateA !== $effectiveDateB) {
                            return strcmp($effectiveDateA, $effectiveDateB);
                        }

                        $queueTimeA = $a->queue_taken_time
                            ? Carbon::parse($a->queue_taken_time)
                            : ($a->check_in_time ? Carbon::parse($a->check_in_time) : ($a->created_at ? Carbon::parse($a->created_at) : $now));
                        $queueTimeB = $b->queue_taken_time
                            ? Carbon::parse($b->queue_taken_time)
                            : ($b->check_in_time ? Carbon::parse($b->check_in_time) : ($b->created_at ? Carbon::parse($b->created_at) : $now));

                        if ($queueTimeA->ne($queueTimeB)) {
                            return $queueTimeA->lt($queueTimeB) ? -1 : 1;
                        }

                        if ($a->check_in_time && $b->check_in_time) {
                            $checkInA = Carbon::parse($a->check_in_time);
                            $checkInB = Carbon::parse($b->check_in_time);
                            if ($checkInA->ne($checkInB)) {
                                return $checkInA->lt($checkInB) ? -1 : 1;
                            }
                        }

                        $numCmp = ((int) $a->no_antrian) <=> ((int) $b->no_antrian);
                        if ($numCmp !== 0) {
                            return $numCmp;
                        }

                        return $a->id <=> $b->id;
                    })->values();

                    $seq = 1;
                    foreach ($sortedTxs as $tx) {
                        $formattedSeq = str_pad($seq, 2, '0', STR_PAD_LEFT);

                        if ((string) $tx->no_antrian !== $formattedSeq) {
                            $updateData = ['no_antrian' => $formattedSeq];
                            if ($userId !== null) {
                                $updateData['updated_by'] = $userId;
                            }
                            $tx->update($updateData);
                            $catUpdatedCount++;
                            $updatedCount++;
                        }

                        $seq++;
                    }
                }

                $details[$cat] = [
                    'label' => $categoryLabels[$cat] ?? strtoupper($cat),
                    'active' => $catActiveCount,
                    'updated' => $catUpdatedCount,
                ];
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        // Simpan marker waktu sync agar generateNextQueueNumber / qcUpdateQueueNumber melanjutkan setelah urutan hasil sync
        foreach ($categoriesToSync as $cat) {
            $this->markManualQueueSynced($cat, $now);
        }

        $syncedLabels = array_values(array_map(fn($c) => $categoryLabels[$c] ?? strtoupper($c), $categoriesToSync));
        $syncedLabelText = implode(', ', $syncedLabels);

        if ($source === 'scheduler') {
            Log::info("[VehicleTracking] [Scheduled Sync Antrian 07:30] ({$syncedLabelText}): {$updatedCount}/{$totalActive} kendaraan disesuaikan.");
        } else {
            Log::info("[VehicleTracking] [Manual Sync Antrian] ({$syncedLabelText}) oleh User ID {$userId}: {$updatedCount}/{$totalActive} kendaraan disesuaikan.");
        }

        event(new VehicleStatusUpdated([
            'type' => 'queue_resynced',
            'action' => 'queue_resynced',
            'source' => $source,
            'area' => strtoupper($areaLabel),
            'categories' => $categoriesToSync,
            'message' => $source === 'scheduler'
                ? "Auto Sync Antrian 07:30 ({$syncedLabelText}) selesai ({$updatedCount} kendaraan diurutkan ulang ASC)."
                : "Sync Antrian ({$syncedLabelText}) selesai ({$updatedCount} kendaraan diurutkan ulang ASC)."
        ]));

        if ($totalActive === 0) {
            $msg = "Tidak ada kendaraan aktif yang memiliki nomor antrian di {$syncedLabelText}. Nomor antrian berikutnya akan dimulai dari #01.";
        } elseif ($updatedCount > 0) {
            $msg = "Sync antrian {$syncedLabelText} berhasil! {$updatedCount} dari {$totalActive} kendaraan aktif telah diurutkan ulang secara ASC mulai dari #01.";
        } else {
            $msg = "Antrian {$syncedLabelText} sudah rapi dan berurutan ASC mulai dari #01 ({$totalActive} kendaraan aktif). Nomor antrian berikutnya telah disinkronkan.";
        }

        return [
            'success' => true,
            'source' => $source,
            'synced_at' => $now->toDateTimeString(),
            'updated_count' => $updatedCount,
            'total_active' => $totalActive,
            'categories' => $syncedLabels,
            'details' => $details,
            'message' => $msg,
        ];
    }

    /**
     * Auto Sync Antrian Harian via Scheduler pukul 07:30 WIB untuk semua kategori area.
     */
    public function syncScheduledDailyQueues(): array
    {
        try {
            return $this->executeQueueSync(
                ['slipsheet', 'curah', 'bongkaran', 'qc', 'wrm', 'wpm'],
                null,
                'scheduler',
                'ALL'
            );
        } catch (\Exception $e) {
            Log::error('[VehicleTracking] Gagal scheduled sync antrian (07:30): ' . $e->getMessage());
            return [
                'success' => false,
                'source' => 'scheduler',
                'message' => 'Gagal melakukan scheduled sync antrian: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Sync Antrian Manual (On-Demand oleh Admin / VMS Admin).
     * Mengembalikan urutan nomor antrian kendaraan aktif secara berurutan ASC mulai dari 01.
     */
    public function syncManualQueue(Request $request)
    {
        if (!$this->canSyncVehicleQueue()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Fitur Sync Antrian hanya untuk Admin atau pemegang otoritas VMS Admin.'
            ], 403);
        }

        $validated = $request->validate([
            'area' => 'required|in:qc,wrm,wpm,wfg,smu',
            'category' => 'nullable|in:all,slipsheet,curah,bongkaran',
        ]);

        $area = strtolower($validated['area']);
        $requestedCategory = strtolower($validated['category'] ?? 'all');

        $categoriesToSync = match ($area) {
            'qc' => ['qc'],
            'wrm' => ['wrm'],
            'wpm' => ['wpm'],
            'smu' => ['bongkaran'],
            'wfg' => match ($requestedCategory) {
                'slipsheet' => ['slipsheet'],
                'curah' => ['curah'],
                'bongkaran' => ['bongkaran'],
                default => ['slipsheet', 'curah', 'bongkaran'],
            },
        };

        try {
            $result = $this->executeQueueSync($categoriesToSync, Auth::id(), 'manual', strtoupper($area));
            return response()->json($result);
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal manual sync antrian ({$area}): " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal melakukan sync antrian: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update queue number for a transaction (generic).
     */
    public function updateQueueNumber(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));

            // 1. Jika transaksi sudah memiliki nomor antrian, pertahankan nomor tersebut (cut-off harian ditangani scheduler 07:30 WIB)
            if (!empty($transaction->no_antrian)) {
                $formattedAntrian = $transaction->no_antrian;
            } else {
                $formattedAntrian = $this->generateNextQueueNumber($transaction);
                $transaction->update([
                    'no_antrian' => $formattedAntrian,
                    'queue_taken_time' => Carbon::now(),
                    'queue_taken_by' => $transaction->queue_taken_by ?? Auth::id(),
                    'updated_by' => Auth::id()
                ]);
            }

            // Kendaraan TETAP berada di slot kantong parkir saat mengambil antrian.
            // Release dari parkir HANYA dilakukan saat action Mulai Bongkar/Muat (start_loading_time).
            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';
            $currentLoc = $transaction->currentLocation ? $transaction->currentLocation->s_loc : 'N/A';
            $jenisLabel = ($status === 'wfg' && !empty($transaction->jenis)) ? ' (' . ucfirst($transaction->jenis) . ')' : '';

            // Broadcast change
            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => $currentLoc,
                'status' => $transaction->status,
                'message' => "Nomor antrian Truk {$noPol}{$jenisLabel} diset otomatis menjadi {$formattedAntrian}.",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            DB::commit();

            // 5. Notifikasi info nomor antrian ke supir (hanya di WFG dan SMU)
            $areaUpper = strtoupper($transaction->status);
            if (in_array($areaUpper, ['WFG', 'SMU'])) {
                $this->notifyDriverQueueTaken($transaction, $areaUpper);
            }

            return response()->json([
                'success' => true,
                'message' => "Nomor antrian Truk {$noPol}{$jenisLabel} berhasil diset ke {$formattedAntrian}."
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui nomor antrian: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel queue number for a transaction (generic: SMU, WFG, etc.).
     */
    public function cancelQueueNumber(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));

            // Jika transaksi berada di area QC
            if ($transaction->qc_status === 'waiting_sampling' || in_array($transaction->status, ['antri_sampling', 'sampling'])) {
                if ($transaction->qc_status === 'on_check' || !empty($transaction->start_sampling_time)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Antrian tidak dapat dibatalkan karena proses sampling QC sudah berjalan.'
                    ], 422);
                }
                $qcResetStatus = 'waiting_dokumen';
            } else {
                // Untuk SMU, WFG, dll.
                if ($transaction->unloading_status === 'process' || !empty($transaction->start_loading_time)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Antrian tidak dapat dibatalkan karena proses bongkar/muat sudah berjalan.'
                    ], 422);
                }
                $qcResetStatus = $transaction->qc_status;
            }

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';
            $oldAntrian = $transaction->no_antrian;
            $status = $transaction->status;
            $jenis = strtolower(trim($transaction->jenis ?? ''));

            $updateData = [
                'no_antrian' => null,
                'queue_taken_time' => null,
                'queue_taken_by' => null,
                'updated_by' => Auth::id()
            ];
            if (isset($qcResetStatus)) {
                $updateData['qc_status'] = $qcResetStatus;
            }

            $transaction->update($updateData);

            $currentLoc = $transaction->currentLocation ? $transaction->currentLocation->s_loc : 'N/A';

            // Update status log catatan
            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            if ($activeTrack) {
                $activeTrack->update([
                    'status_notes' => 'Nomor antrian (' . $oldAntrian . ') dibatalkan. Menunggu antrian.'
                ]);
            }

            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => $currentLoc,
                'status' => $transaction->status,
                'message' => "Nomor antrian Truk {$noPol} telah dibatalkan.",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Nomor antrian Truk {$noPol} berhasil dibatalkan."
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal membatalkan nomor antrian: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update Timbangan Transaction.
     */
    public function timbanganUpdate(Request $request, $id)
    {
        $request->validate([
            'no_pol' => 'required|string|max:20',
            'vendor' => 'nullable|string|max:100',
            'nama_driver' => 'nullable|string|max:255',
            'no_hp_driver' => 'nullable|string|max:50',
            'checkin_pos1' => 'nullable|date',
            'trnvisitorid' => 'nullable|string|max:100',
            'jenis' => 'required|string|in:bongkaran,slipsheet,curah,retur',
            'item_id' => 'required|exists:vehicle_items,id',
            'no_spb' => 'nullable|string|max:50',
            'qty_spb' => 'nullable|numeric|min:0',
            'target_location_id' => 'required|exists:locations,id',
        ]);

        $noPol = strtoupper(preg_replace('/\s+/', '', trim((string) $request->no_pol)));
        $namaDriver = $request->nama_driver;
        $noHpDriver = $request->no_hp_driver;
        $checkinPos1 = $request->checkin_pos1;
        $trnvisitorid = $request->trnvisitorid;

        // Cek API supplier jika nama driver atau no hp driver belum terisi
        if (empty($namaDriver) || empty($noHpDriver)) {
            $matchedSupplier = $this->findSupplierByNopol($noPol);
            if ($matchedSupplier) {
                if (empty($namaDriver) && !empty($matchedSupplier['nama_driver'])) {
                    $namaDriver = $matchedSupplier['nama_driver'];
                }
                if (empty($noHpDriver) && !empty($matchedSupplier['no_hp_driver'])) {
                    $noHpDriver = $matchedSupplier['no_hp_driver'];
                }
                if (empty($trnvisitorid) && !empty($matchedSupplier['trnvisitorid'])) {
                    $trnvisitorid = $matchedSupplier['trnvisitorid'];
                }
                if (empty($checkinPos1) && !empty($matchedSupplier['checkin_pos1'])) {
                    $checkinPos1 = $matchedSupplier['checkin_pos1'];
                }
            }
        }

        try {
            DB::beginTransaction();

            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));

            // Validate target area based on jenis
            $targetLoc = Location::findOrFail($request->target_location_id);
            $jenis = $request->jenis;
            if ($jenis === 'bongkaran') {
                if (!in_array($targetLoc->s_loc, ['A001', 'A002', 'SMU', 'B006', 'C001'])) {
                    throw new \Exception('Untuk jenis bongkaran, silakan pilih tujuan area WFG (A001), SMU, WRM (B006), atau WPM (C001).');
                }
            } elseif (in_array($jenis, ['slipsheet', 'curah'])) {
                if (!in_array($targetLoc->s_loc, ['A001', 'SMU', 'A002', 'B006'])) {
                    throw new \Exception('Untuk jenis slipsheet atau curah, hanya boleh memilih tujuan area WFG (A001), SMU, atau WRM (B006).');
                }
            } elseif ($jenis === 'retur') {
                if (!in_array($targetLoc->s_loc, ['B006', 'C001'])) {
                    throw new \Exception('Untuk jenis retur, hanya boleh memilih tujuan area WRM (B006) atau WPM (C001).');
                }
            }

            $vendorName = trim($request->vendor);
            if ($vendorName) {
                VehicleVendor::firstOrCreate(['name' => $vendorName]);
            }

            // Find or create vehicle
            $vehicle = Vehicle::updateOrCreate(
                ['no_pol' => $noPol],
                ['vendor' => $request->vendor]
            );

            $oldTargetId = $transaction->target_location_id;

            $namaDriver = trim((string) ($namaDriver ?? '')) !== '' ? strtoupper(trim((string) $namaDriver)) : null;
            $noSpb = trim((string) ($request->no_spb ?? '')) !== '' ? strtoupper(trim((string) $request->no_spb)) : null;

            $updateData = [
                'vehicle_id' => $vehicle->id,
                'jenis' => $request->jenis,
                'vendor' => $request->vendor ?? $vehicle->vendor,
                'nama_driver' => $namaDriver,
                'no_hp_driver' => $noHpDriver,
                'item_id' => $request->item_id,
                'no_spb' => $noSpb,
                'qty_spb' => $request->qty_spb,
                'target_location_id' => $request->target_location_id,
                'updated_by' => Auth::id(),
            ];

            if ($request->jenis === 'retur') {
                $updateData['qc_status'] = 'not_required';
            }

            if (!empty($checkinPos1)) {
                $updateData['checkin_pos1'] = $checkinPos1;
            } elseif ($request->filled('checkin_pos1')) {
                $updateData['checkin_pos1'] = $request->checkin_pos1;
            }

            if (!empty($trnvisitorid)) {
                $updateData['trnvisitorid'] = $trnvisitorid;
            } elseif ($request->filled('trnvisitorid')) {
                $updateData['trnvisitorid'] = $request->trnvisitorid;
            }

            $transaction->update($updateData);

            // If target location changed, update the active tracking location to match the new destination
            if ($oldTargetId != $request->target_location_id && $transaction->status !== 'completed') {

                // Map target location to transaction status
                $newStatus = 'smu';
                $initialQcStatus = ($jenis === 'retur') ? 'not_required' : $transaction->qc_status;
                $currentLocId = $targetLoc->id;

                if ($targetLoc->s_loc === 'C001') {
                    $newStatus = ($jenis === 'retur') ? 'wpm' : 'antri_sampling';
                    $initialQcStatus = ($jenis === 'retur') ? 'not_required' : 'waiting_dokumen';
                    $currentLocId = $targetLoc->id;
                } elseif ($targetLoc->s_loc === 'B006') {
                    $newStatus = ($jenis === 'retur') ? 'wrm_bongkar' : 'antri_sampling';
                    $initialQcStatus = ($jenis === 'retur') ? 'not_required' : 'waiting_dokumen';
                    $currentLocId = $targetLoc->id;
                } elseif ($targetLoc->s_loc === 'A001') {
                    $newStatus = 'wfg';
                    $initialQcStatus = 'not_required';
                }

                // Conclude current target tracking log (if active is at target, or update the active tracking)
                $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                    ->whereNull('departure_time')
                    ->latest()
                    ->first();

                if ($activeTrack && $activeTrack->location_id == $oldTargetId) {
                    $activeTrack->update([
                        'location_id' => $currentLocId
                    ]);
                }

                $transaction->update([
                    'current_location_id' => $currentLocId,
                    'status' => $newStatus,
                    'qc_status' => $initialQcStatus
                ]);
            }

            // Hapus pending follow up koreksi data jika transaksi ini baru saja diperbarui di Timbangan
            $followUpList = Cache::get('unregistered_vehicle_followups', []);
            if (!empty($followUpList)) {
                $correctionKey = 'correction_' . $transaction->id;
                $filteredFollowUps = array_values(array_filter($followUpList, function ($item) use ($correctionKey, $transaction) {
                    if (!empty($item['followup_key']) && $item['followup_key'] === $correctionKey) {
                        return false;
                    }
                    if ((int) ($item['transaction_id'] ?? 0) === (int) $transaction->id && ($item['action'] ?? '') === 'data_correction') {
                        return false;
                    }
                    return true;
                }));
                if (count($filteredFollowUps) !== count($followUpList)) {
                    Cache::put('unregistered_vehicle_followups', $filteredFollowUps, 86400);
                }
            }

            // Broadcast change via Reverb
            $currentLocCode = $transaction->currentLocation ? $transaction->currentLocation->s_loc : 'TIMBANGAN';
            event(new VehicleStatusUpdated([
                'transaction_id' => $transaction->id,
                'no_pol' => $noPol,
                'current_location' => $currentLocCode,
                'status' => $transaction->status,
                'message' => "Data transaksi Truk {$noPol} telah diperbarui di Timbangan.",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Data transaksi berhasil diperbarui.',
                    'vendors' => VehicleVendor::orderBy('name')->get()
                ]);
            }
            $redirectUrl = route('vehicle.monitoring.timbangan');
            if ($request->filled('date')) {
                $redirectUrl .= '?date=' . $request->date;
            }
            return redirect($redirectUrl)->with('success', 'Data transaksi berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memperbarui transaksi: ' . $e->getMessage()
                ], 422);
            }
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui transaksi: ' . $e->getMessage());
        }
    }

    public function timbanganDestroy(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            $transaction = VehicleTransaction::findOrFail($id);
            $status = strtolower(trim($transaction->status ?? ''));
            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';
            $txId = $transaction->id;

            // Delete related tracking logs
            VehicleTracking::where('vehicle_transaction_id', $transaction->id)->delete();
            $transaction->delete();
            DB::commit();

            // Broadcast delete event via Reverb
            event(new VehicleStatusUpdated([
                'transaction_id' => $txId,
                'no_pol' => $noPol,
                'current_location' => 'TIMBANGAN',
                'status' => 'deleted',
                'message' => "Transaksi Truk {$noPol} telah dihapus dari sistem.",
                'time' => Carbon::now()->format('H:i:s')
            ]));

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Data transaksi berhasil dihapus.'
                ]);
            }

            $redirectUrl = route('vehicle.monitoring.timbangan');
            if ($request->filled('date')) {
                $redirectUrl .= '?date=' . $request->date;
            }
            return redirect($redirectUrl)->with('success', 'Data transaksi berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus transaksi: ' . $e->getMessage()
                ], 500);
            }
            $redirectUrl = route('vehicle.monitoring.timbangan');
            if ($request->filled('date')) {
                $redirectUrl .= '?date=' . $request->date;
            }
            return redirect($redirectUrl)->with('error', 'Gagal menghapus transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Master Items View.
     */
    public function masterItemsIndex()
    {
        $items = VehicleItem::with('location')->orderBy('id')->get();
        $locations = Location::orderBy('id')->get();
        $vendors = VehicleVendor::orderBy('id')->get();
        return view('vehicle.monitoring.master_items', compact('items', 'locations', 'vendors'));
    }

    /**
     * Get all Master Data as JSON.
     */
    public function masterItemsData()
    {
        $items = VehicleItem::with('location')->orderBy('id')->get();
        $locations = Location::orderBy('id')->get();
        $vendors = VehicleVendor::orderBy('id')->get();
        return response()->json([
            'success' => true,
            'items' => $items,
            'locations' => $locations,
            'vendors' => $vendors
        ]);
    }

    /**
     * Store Master SKU.
     */
    public function masterItemsStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'location_id' => 'nullable|exists:locations,id',
        ]);

        $item = VehicleItem::create([
            'name' => $request->name,
            'location_id' => $request->location_id,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Item SKU berhasil ditambahkan.',
                'item' => $item
            ]);
        }

        return redirect()->route('vehicle.monitoring.master.items')->with('success', 'Item SKU berhasil ditambahkan.');
    }

    /**
     * Update Master SKU.
     */
    public function masterItemsUpdate(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'location_id' => 'nullable|exists:locations,id',
        ]);

        $item = VehicleItem::findOrFail($id);
        $item->update([
            'name' => $request->name,
            'location_id' => $request->location_id,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Item SKU berhasil diperbarui.',
                'item' => $item
            ]);
        }

        return redirect()->route('vehicle.monitoring.master.items')->with('success', 'Item SKU berhasil diperbarui.');
    }

    /**
     * Delete Master SKU.
     */
    public function masterItemsDestroy($id)
    {
        try {
            $item = VehicleItem::findOrFail($id);
            $item->delete();
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Item SKU berhasil dihapus.'
                ]);
            }
            return redirect()->route('vehicle.monitoring.master.items')->with('success', 'Item SKU berhasil dihapus.');
        } catch (\Exception $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus Item SKU: ' . $e->getMessage()
                ], 500);
            }
            return redirect()->route('vehicle.monitoring.master.items')->with('error', 'Gagal menghapus Item SKU: ' . $e->getMessage());
        }
    }

    /**
     * Store Master Sloc.
     */
    public function masterSlocStore(Request $request)
    {
        $request->validate([
            's_loc' => 'required|string|max:50|unique:locations,s_loc',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
        ]);

        $location = Location::create([
            's_loc' => strtoupper($request->s_loc),
            'name' => $request->name,
            'description' => $request->description,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Sloc berhasil ditambahkan.',
                'sloc' => $location
            ]);
        }

        return redirect()->route('vehicle.monitoring.master.items')
            ->with('success', 'Sloc berhasil ditambahkan.')
            ->with('tab', 'sloc');
    }

    /**
     * Update Master Sloc.
     */
    public function masterSlocUpdate(Request $request, $id)
    {
        $request->validate([
            's_loc' => 'required|string|max:50|unique:locations,s_loc,' . $id,
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
        ]);

        $location = Location::findOrFail($id);
        $location->update([
            's_loc' => strtoupper($request->s_loc),
            'name' => $request->name,
            'description' => $request->description,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Sloc berhasil diperbarui.',
                'sloc' => $location
            ]);
        }

        return redirect()->route('vehicle.monitoring.master.items')
            ->with('success', 'Sloc berhasil diperbarui.')
            ->with('tab', 'sloc');
    }

    /**
     * Delete Master Sloc.
     */
    public function masterSlocDestroy($id)
    {
        try {
            $location = Location::findOrFail($id);
            $location->delete();
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Sloc berhasil dihapus.'
                ]);
            }
            return redirect()->route('vehicle.monitoring.master.items')
                ->with('success', 'Sloc berhasil dihapus.')
                ->with('tab', 'sloc');
        } catch (\Exception $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus Sloc: ' . $e->getMessage()
                ], 500);
            }
            return redirect()->route('vehicle.monitoring.master.items')
                ->with('error', 'Gagal menghapus Sloc: ' . $e->getMessage())
                ->with('tab', 'sloc');
        }
    }

    /**
     * Store Master Vendor.
     */
    public function masterVendorStore(Request $request)
    {
        $request->validate([
            'vendor_name' => 'required|string|max:100|unique:vehicle_vendors,name',
            'description' => 'nullable|string|max:255',
        ]);

        $vendor = VehicleVendor::create([
            'name' => $request->vendor_name,
            'description' => $request->description,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Vendor berhasil ditambahkan.',
                'vendor' => $vendor
            ]);
        }

        return redirect()->route('vehicle.monitoring.master.items')
            ->with('success', 'Vendor berhasil ditambahkan.')
            ->with('tab', 'vendor');
    }

    /**
     * Update Master Vendor.
     */
    public function masterVendorUpdate(Request $request, $id)
    {
        $request->validate([
            'vendor_name' => 'required|string|max:100|unique:vehicle_vendors,name,' . $id,
            'description' => 'nullable|string|max:255',
        ]);

        $vendor = VehicleVendor::findOrFail($id);
        $vendor->update([
            'name' => $request->vendor_name,
            'description' => $request->description,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Vendor berhasil diperbarui.',
                'vendor' => $vendor
            ]);
        }

        return redirect()->route('vehicle.monitoring.master.items')
            ->with('success', 'Vendor berhasil diperbarui.')
            ->with('tab', 'vendor');
    }

    /**
     * Delete Master Vendor.
     */
    public function masterVendorDestroy($id)
    {
        try {
            $vendor = VehicleVendor::findOrFail($id);
            $vendor->delete();
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Vendor berhasil dihapus.'
                ]);
            }
            return redirect()->route('vehicle.monitoring.master.items')
                ->with('success', 'Vendor berhasil dihapus.')
                ->with('tab', 'vendor');
        } catch (\Exception $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus Vendor: ' . $e->getMessage()
                ], 500);
            }
            return redirect()->route('vehicle.monitoring.master.items')
                ->with('error', 'Gagal menghapus Vendor: ' . $e->getMessage())
                ->with('tab', 'vendor');
        }
    }

    /**
     * Display the standalone History Report view.
     */
    public function historyIndex()
    {
        $locations = Location::where('s_loc', '!=', 'TMB')->get();
        return view('vehicle.monitoring.history', compact('locations'));
    }

    /**
     * Get historical log data for reports with comprehensive duration & movement tracking.
     */
    private function buildHistoryQuery(Request $request)
    {
        $query = VehicleTransaction::with([
            'vehicle',
            'item',
            'targetLocation',
            'tracking.location',
            'tracking.creator',
            'creator',
            'queueTakenBy',
            'startSamplingBy',
            'finishSamplingBy',
            'startLoadingBy',
            'finishLoadingBy',
            'timbanganOutBy',
            'checkOutBy',
        ])->where(function ($q) {
            $q->where('status', 'completed')
                ->orWhereNotNull('check_out_time');
        });

        if ($request->filled('start_date')) {
            $query->whereDate('check_in_time', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('check_in_time', '<=', $request->end_date);
        }
        if ($request->filled('target_location_id')) {
            $query->where('target_location_id', $request->target_location_id);
        }
        if ($request->filled('jenis')) {
            $query->where('jenis', $request->jenis);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('no_transaction', 'LIKE', "%{$search}%")
                    ->orWhere('no_spb', 'LIKE', "%{$search}%")
                    ->orWhere('vendor', 'LIKE', "%{$search}%")
                    ->orWhere('nama_driver', 'LIKE', "%{$search}%")
                    ->orWhereHas('vehicle', function ($vQ) use ($search) {
                        $vQ->where('no_pol', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('item', function ($iQ) use ($search) {
                        $iQ->where('name', 'LIKE', "%{$search}%");
                    });
            });
        }

        return $query;
    }

    public function historyData(Request $request)
    {
        // Self-heal: pastikan transaksi yang sudah memiliki check_out_time berstatus completed
        VehicleTransaction::whereNotNull('check_out_time')
            ->where('status', 'timbangan_out')
            ->update(['status' => 'completed']);

        $query = $this->buildHistoryQuery($request);

        $perPage = $request->input('per_page', 10);
        if ($perPage === 'all') {
            $totalCount = (clone $query)->count();
            $perPage = $totalCount > 0 ? $totalCount : 10;
        } else {
            $perPage = max(1, (int) $perPage);
        }

        $paginated = $query->orderBy('check_in_time', 'desc')->paginate($perPage);

        $paginated->getCollection()->transform(function ($tx) {
            return $this->formatTransactionDetail($tx);
        });

        return response()->json($paginated);
    }

    public function exportHistoryExcel(Request $request)
    {
        VehicleTransaction::whereNotNull('check_out_time')
            ->where('status', 'timbangan_out')
            ->update(['status' => 'completed']);

        $rows = $this->buildHistoryQuery($request)
            ->orderBy('check_in_time', 'desc')
            ->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('History Durasi Truk');

        $headers = [
            'No',
            'No. Transaksi',
            'No. Polisi',
            'Vendor / Ekspedisi',
            'Driver',
            'Lokasi Tujuan',
            'Jenis Aktivitas',
            'Item',
            'No. SPB',
            'Check-In Pos 1',
            'Check-In Timbangan',
            'Ambil Antrian',
            'Mulai Sampling QC',
            'Selesai Sampling QC',
            'Mulai Bongkar/Muat',
            'Selesai Bongkar/Muat',
            'Timbangan Out',
            'Check-Out',
            'Durasi Tunggu (Menit)',
            'Durasi Antri (Menit)',
            'Durasi Aksi (Menit)',
            'Total Durasi (Menit)',
            'Total Durasi (Jam)',
            'Total Durasi (Label)',
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:X1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A5F'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $fmtDt = function ($dt) {
            return $dt ? $dt->format('Y-m-d H:i:s') : '-';
        };

        $rowNum = 2;
        foreach ($rows as $idx => $tx) {
            $detail = $this->formatTransactionDetail($tx);
            $targetLoc = ($detail['target_code'] ?? '-') !== '-'
                ? ($detail['target_code'] . ' - ' . ($detail['target_name'] ?? '-'))
                : ($detail['target_name'] ?? '-');

            $sheet->fromArray([
                $idx + 1,
                $detail['no_transaction'] ?? '-',
                $detail['no_pol'] ?? '-',
                $detail['vendor'] ?? '-',
                $detail['nama_driver'] ?? '-',
                $targetLoc,
                strtoupper((string) ($detail['jenis'] ?? '-')),
                $detail['item_name'] ?? '-',
                $detail['no_spb'] ?? '-',
                $fmtDt($tx->checkin_pos1),
                $fmtDt($tx->check_in_time ?: $tx->arrival_time),
                $fmtDt($tx->queue_taken_time),
                $fmtDt($tx->start_sampling_time),
                $fmtDt($tx->finish_sampling_time),
                $fmtDt($tx->start_loading_time),
                $fmtDt($tx->finish_loading_time),
                $fmtDt($tx->timbangan_out_time),
                $fmtDt($tx->check_out_time),
                round(($detail['durasi_tunggu_sec'] ?? 0) / 60, 2),
                round(($detail['durasi_antri_sec'] ?? 0) / 60, 2),
                round(($detail['durasi_aksi_sec'] ?? 0) / 60, 2),
                round(($detail['total_durasi_sec'] ?? 0) / 60, 2),
                round(($detail['total_durasi_sec'] ?? 0) / 3600, 2),
                $detail['total_durasi_label'] ?? '-',
            ], null, 'A' . $rowNum);

            $rowNum++;
        }

        $sheet->setAutoFilter('A1:X1');
        $sheet->freezePane('A2');

        foreach (range('A', 'X') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $suffix = '';
        if ($request->filled('start_date') || $request->filled('end_date')) {
            $suffix = '_' . ($request->start_date ?: 'start') . '_sd_' . ($request->end_date ?: 'end');
        }
        $fileName = 'Report_Vehicle_Duration' . $suffix . '_' . date('Ymd_His') . '.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Get detail of a single transaction including all logs, timestamps, actions, and tracking steps.
     */
    public function transactionDetail($id)
    {
        try {
            $tx = VehicleTransaction::with([
                'vehicle',
                'item',
                'targetLocation',
                'currentLocation',
                'tracking.location',
                'tracking.creator',
                'creator',
                'queueTakenBy',
                'startSamplingBy',
                'finishSamplingBy',
                'startLoadingBy',
                'finishLoadingBy',
                'timbanganOutBy',
                'checkOutBy',
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $this->formatTransactionDetail($tx)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat detail transaksi: ' . $e->getMessage()
            ], 404);
        }
    }

    /**
     * Format a vehicle transaction into a comprehensive detail object for modal/history.
     */
    public function formatTransactionDetail(VehicleTransaction $tx): array
    {
        $formatDuration = function ($sec) {
            if ($sec === null || $sec <= 0) return '0d';
            $h = floor($sec / 3600);
            $m = floor(($sec % 3600) / 60);
            $s = $sec % 60;
            $res = '';
            if ($h > 0) $res .= $h . 'j ';
            if ($m > 0 || $h > 0) $res .= $m . 'm ';
            $res .= $s . 'd';
            return trim($res);
        };

        $getUserName = function ($user) {
            if (!$user) return '-';
            return $user->nama_lengkap ?: ($user->username ?: '-');
        };

        $checkIn = $tx->check_in_time;
        $checkOut = $tx->check_out_time;
        $now = Carbon::now();

        // 1. Total Durasi Siklus (Check-In to Check-Out / Now jika masih aktif)
        $totalDurationSeconds = $checkIn ? abs(($checkOut ?: $now)->diffInSeconds($checkIn, false)) : 0;

        // 2. Durasi Tunggu (Waktu sejak check-in sampai ambil nomor antrian atau mulai proses)
        $waitSeconds = 0;
        $hasWait = false;
        if ($tx->queue_taken_time && $checkIn) {
            $waitSeconds = abs($tx->queue_taken_time->diffInSeconds($checkIn, false));
            $hasWait = true;
        } elseif ($tx->start_loading_time && $checkIn) {
            $waitSeconds = abs($tx->start_loading_time->diffInSeconds($checkIn, false));
            $hasWait = true;
        } elseif ($tx->start_sampling_time && $checkIn) {
            $waitSeconds = abs($tx->start_sampling_time->diffInSeconds($checkIn, false));
            $hasWait = true;
        } elseif ($checkIn && !$checkOut) {
            $waitSeconds = abs($now->diffInSeconds($checkIn, false));
            $hasWait = true;
        }

        // 3. Durasi Antri (Waktu sejak ambil antrian sampai mulai proses aksi)
        $queueSeconds = 0;
        $hasQueue = false;
        if ($tx->queue_taken_time) {
            if ($tx->start_loading_time) {
                $queueSeconds = abs($tx->start_loading_time->diffInSeconds($tx->queue_taken_time, false));
                $hasQueue = true;
            } elseif ($tx->start_sampling_time) {
                $queueSeconds = abs($tx->start_sampling_time->diffInSeconds($tx->queue_taken_time, false));
                $hasQueue = true;
            } elseif (!$checkOut) {
                $queueSeconds = abs($now->diffInSeconds($tx->queue_taken_time, false));
                $hasQueue = true;
            }
        }

        // 4. Durasi Aksi (QC Sampling & Bongkar/Muat & Pos 1)
        $actionSeconds = 0;
        $actionDetails = [];

        // Aksi Pos 1 ke Timbangan Masuk (jika ada data checkin_pos1)
        if ($tx->checkin_pos1 && $checkIn && $checkIn->gte($tx->checkin_pos1)) {
            $pos1Sec = abs($checkIn->diffInSeconds($tx->checkin_pos1, false));
            if ($pos1Sec > 0) {
                $actionDetails[] = [
                    'label' => 'Pos 1 ke Timbangan Masuk',
                    'duration_sec' => $pos1Sec,
                    'duration_label' => $formatDuration($pos1Sec),
                    'start' => $tx->checkin_pos1->format('H:i'),
                    'finish' => $checkIn->format('H:i'),
                    'action_by' => 'Security Pos 1',
                ];
            }
        }

        // Resolve QC Notes & Decision
        $qcNotes = $tx->qc_notes ?: ($tx->follow_up_notes ?: null);
        
        // If still null, check if any tracking log has QC note
        if (!$qcNotes && $tx->tracking) {
            foreach ($tx->tracking as $tr) {
                if ($tr->status_notes && str_contains($tr->status_notes, 'QC Hasil:')) {
                    if (preg_match('/Catatan:\s*(.+)$/i', $tr->status_notes, $matches)) {
                        $parsed = trim($matches[1]);
                        if ($parsed !== '-' && $parsed !== '') {
                            $qcNotes = $parsed;
                            break;
                        }
                    }
                }
            }
        }

        $qcStatusLabel = '-';
        if ($tx->qc_status === 'rejected') {
            $qcStatusLabel = 'REJECTED (Ditolak QC)';
        } elseif ($tx->qc_status === 'released') {
            $qcStatusLabel = 'RELEASED (Lolos QC)';
        } elseif ($tx->qc_status === 'on_check') {
            $qcStatusLabel = 'Sedang Sampling QC';
        } elseif ($tx->qc_status === 'waiting_sampling') {
            $qcStatusLabel = 'Menunggu Sampling QC';
        } elseif ($tx->qc_status === 'waiting_dokumen') {
            $qcStatusLabel = 'Menunggu Dokumen QC';
        } elseif ($tx->qc_status === 'not_required') {
            $qcStatusLabel = 'Tidak Perlu QC';
        }

        // Aksi QC Sampling
        if ($tx->start_sampling_time || in_array($tx->qc_status, ['released', 'rejected', 'on_check'])) {
            $qcFinish = $tx->finish_sampling_time ?: $now;
            $qcSec = $tx->start_sampling_time ? abs($qcFinish->diffInSeconds($tx->start_sampling_time, false)) : 0;
            if ($qcSec > 0) {
                $actionSeconds += $qcSec;
            }
            $qcDecision = '';
            if ($tx->qc_status === 'rejected') {
                $qcDecision = ' [REJECTED - Ditolak]';
            } elseif ($tx->qc_status === 'released') {
                $qcDecision = ' [RELEASED - Lolos]';
            } elseif (!$tx->finish_sampling_time) {
                $qcDecision = ' (Sedang Berjalan)';
            }
            $actionDetails[] = [
                'label' => 'QC Sampling' . $qcDecision,
                'duration_sec' => $qcSec,
                'duration_label' => $formatDuration($qcSec),
                'start' => $tx->start_sampling_time ? $tx->start_sampling_time->format('H:i') : '-',
                'finish' => $tx->finish_sampling_time ? $tx->finish_sampling_time->format('H:i') : ($tx->qc_status === 'rejected' ? 'REJECTED' : ($tx->qc_status === 'released' ? 'RELEASED' : 'Sedang Berjalan')),
                'action_by' => $getUserName($tx->finishSamplingBy ?: $tx->startSamplingBy),
                'qc_status' => $tx->qc_status,
                'qc_notes' => $qcNotes,
            ];
        }

        // Aksi Bongkar / Muat
        if ($tx->start_loading_time) {
            $loadingFinish = $tx->finish_loading_time ?: $now;
            $loadingSec = abs($loadingFinish->diffInSeconds($tx->start_loading_time, false));
            $actionSeconds += $loadingSec;
            $loadLabel = ($tx->jenis === 'bongkaran' ? 'Bongkar' : 'Muat') . (!$tx->finish_loading_time ? ' (Sedang Berjalan)' : '');
            $actionDetails[] = [
                'label' => $loadLabel,
                'duration_sec' => $loadingSec,
                'duration_label' => $formatDuration($loadingSec),
                'start' => $tx->start_loading_time->format('H:i'),
                'finish' => $tx->finish_loading_time ? $tx->finish_loading_time->format('H:i') : 'Sedang Berjalan',
                'action_by' => $getUserName($tx->finishLoadingBy ?: $tx->startLoadingBy),
            ];
        } elseif ($actionSeconds === 0 && $tx->tracking) {
            // Fallback dari tracking logs jika timestamps belum tercatat
            foreach ($tx->tracking as $track) {
                $sLoc = $track->location ? $track->location->s_loc : '';
                if ($sLoc && $sLoc !== 'TMB' && $track->duration_seconds) {
                    $trackSec = abs($track->duration_seconds);
                    if ($trackSec > 0) {
                        $actionSeconds += $trackSec;
                        $actionDetails[] = [
                            'label' => ($track->location ? $track->location->name : $sLoc),
                            'duration_sec' => $trackSec,
                            'duration_label' => $formatDuration($trackSec),
                            'start' => $track->arrival_time ? $track->arrival_time->format('H:i') : '-',
                            'finish' => $track->departure_time ? $track->departure_time->format('H:i') : '-',
                            'action_by' => $getUserName($tx->finishLoadingBy ?: ($tx->startLoadingBy ?: $track->creator)),
                        ];
                    }
                }
            }
        }

        // Resolve dock user from transaction or corresponding BongkarMuat records
        $resolvedDockUser = $tx->finishLoadingBy ?: $tx->startLoadingBy;

        if (!$resolvedDockUser && $tx->vehicle) {
            $cleanPlate = strtoupper(str_replace([' ', '-', '.', '_'], '', $tx->vehicle->no_pol));
            $targetCode = $tx->targetLocation ? $tx->targetLocation->s_loc : '';

            if ($targetCode === 'B006' || in_array($tx->status, ['wrm', 'wrm_bongkar'])) {
                $wrmOrder = \App\Models\Wrm\WrmBongkarMuat::with(['checker', 'creator'])
                    ->where(function ($q) use ($cleanPlate) {
                        $q->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(no_mobil, ' ', ''), '-', ''), '.', ''), '_', '') = ?", [$cleanPlate]);
                    })
                    ->latest('id')
                    ->first();
                if ($wrmOrder) {
                    $resolvedDockUser = $wrmOrder->checker ?: $wrmOrder->creator;
                }
            } elseif ($targetCode === 'C001' || $tx->status === 'wpm') {
                $wpmOrder = \App\Models\Wpm\WpmBongkarMuat::with(['checker', 'creator'])
                    ->where(function ($q) use ($cleanPlate) {
                        $q->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(no_mobil, ' ', ''), '-', ''), '.', ''), '_', '') = ?", [$cleanPlate]);
                    })
                    ->latest('id')
                    ->first();
                if ($wpmOrder) {
                    $resolvedDockUser = $wpmOrder->checker ?: $wpmOrder->creator;
                }
            } elseif (in_array($targetCode, ['A001', 'A002']) || in_array($tx->status, ['wfg', 'smu'])) {
                $wfgOrder = \App\Models\Wfg\BongkarMuat::with(['checker', 'creator'])
                    ->where(function ($q) use ($cleanPlate) {
                        $q->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(no_mobil, ' ', ''), '-', ''), '.', ''), '_', '') = ?", [$cleanPlate]);
                    })
                    ->latest('id')
                    ->first();
                if ($wfgOrder) {
                    $resolvedDockUser = $wfgOrder->checker ?: $wfgOrder->creator;
                }
            }
        }

        // If dock user still not resolved and timbangan_out_by was assigned to a dock operator
        if (!$resolvedDockUser && $tx->timbanganOutBy && $tx->timbangan_out_by !== $tx->created_by) {
            $resolvedDockUser = $tx->timbanganOutBy;
        }

        // Scale Out Operator: Operator timbangan keluar (bukan dock user)
        $scaleOutUser = null;
        if ($tx->checkOutBy && (!$resolvedDockUser || $tx->check_out_by !== $resolvedDockUser->id)) {
            $scaleOutUser = $tx->checkOutBy;
        } elseif ($tx->timbanganOutBy && (!$resolvedDockUser || $tx->timbangan_out_by !== $resolvedDockUser->id)) {
            $scaleOutUser = $tx->timbanganOutBy;
        } else {
            $scaleOutUser = $tx->creator;
        }

        // 5. Tracking Steps (Perpindahan Lokasi & Catatan)
        $trackingSteps = collect();

        // 5a. Checkpoint Pos 1 (Security Gate) jika ada data checkin_pos1
        if ($tx->checkin_pos1) {
            $pos1Sec = ($checkIn && $checkIn->gte($tx->checkin_pos1)) ? abs($checkIn->diffInSeconds($tx->checkin_pos1, false)) : 0;
            $trackingSteps->push([
                'id' => 'pos1',
                'location_name' => 'Pos 1 (Security Gate)',
                'location_code' => 'POS 1',
                'arrival_time' => $tx->checkin_pos1->format('H:i'),
                'departure_time' => $checkIn ? $checkIn->format('H:i') : '-',
                'arrival_full' => $tx->checkin_pos1->format('d-m-Y H:i:s'),
                'departure_full' => $checkIn ? $checkIn->format('d-m-Y H:i:s') : '-',
                'duration_sec' => $pos1Sec,
                'duration_label' => $formatDuration($pos1Sec),
                'status_notes' => 'Check-In Security Pos 1. Menuju Timbangan.',
                'action_by' => 'Security Pos 1',
                'is_active' => false,
            ]);
        }

        // 5b. Checkpoints dari riwayat perpindahan lokasi tracking
        $trackingCount = $tx->tracking ? $tx->tracking->count() : 0;
        if ($tx->tracking) {
            foreach ($tx->tracking->values() as $stepIndex => $track) {
                $locName = $track->location ? $track->location->name : 'N/A';
                $locCode = $track->location ? $track->location->s_loc : '-';

                $isQcTrack = false;
                if ($track->status_notes && (
                    str_contains($track->status_notes, 'QC Hasil') ||
                    str_contains($track->status_notes, 'Sampling') ||
                    str_contains($track->status_notes, 'Dokumen')
                )) {
                    $isQcTrack = true;
                }

                if ($isQcTrack) {
                    $locName = 'QC (Quality Control)';
                    $locCode = 'QC';
                }

                $durSec = $track->duration_seconds ? abs($track->duration_seconds) : ($track->arrival_time && !$track->departure_time ? abs($now->diffInSeconds($track->arrival_time, false)) : 0);

                // Tentukan Action By yang akurat berdasarkan aktivitas tahapan
                $actionUser = null;
                $statusNotes = $track->status_notes ?? '-';

                if ($isQcTrack) {
                    // Tahapan QC
                    $actionUser = $tx->finishSamplingBy ?: ($tx->startSamplingBy ?: $track->creator);
                    if ($qcNotes && !str_contains($statusNotes, $qcNotes)) {
                        $statusNotes = ($statusNotes !== '-' ? $statusNotes . ' | ' : '') . "Catatan QC: {$qcNotes}";
                    }
                } elseif ($locCode === 'TMB') {
                    // Cek apakah ini Timbangan Masuk (awal) atau Timbangan Keluar (akhir)
                    $notes = strtolower($track->status_notes ?? '');
                    if ($stepIndex === 0 || str_contains($notes, 'masuk')) {
                        // Timbangan Masuk -> Operator Check-In
                        $actionUser = $tx->creator ?: $track->creator;
                    } elseif ($stepIndex === ($trackingCount - 1) || str_contains($notes, 'keluar') || str_contains($notes, 'check-out')) {
                        // Timbangan Keluar / Selesai Check-Out -> Operator Timbangan Out / Check-Out
                        $actionUser = $scaleOutUser ?: ($tx->checkOutBy ?: ($tx->creator ?: $track->creator));
                    } else {
                        $actionUser = $track->creator;
                    }
                } else {
                    // Area Dock (WRM, WPM, WFG, SMU, dll)
                    $actionUser = $resolvedDockUser ?: ($tx->finishLoadingBy ?: ($tx->startLoadingBy ?: $track->creator));
                }

                $trackingSteps->push([
                    'id' => $track->id,
                    'location_name' => $locName,
                    'location_code' => $locCode,
                    'arrival_time' => $track->arrival_time ? $track->arrival_time->format('H:i') : '-',
                    'departure_time' => $track->departure_time ? $track->departure_time->format('H:i') : ($track->arrival_time ? 'Aktif' : '-'),
                    'arrival_full' => $track->arrival_time ? $track->arrival_time->format('d-m-Y H:i:s') : '-',
                    'departure_full' => $track->departure_time ? $track->departure_time->format('d-m-Y H:i:s') : ($track->arrival_time ? 'Aktif / Berjalan' : '-'),
                    'duration_sec' => $durSec,
                    'duration_label' => $formatDuration($durSec),
                    'status_notes' => $statusNotes,
                    'action_by' => $getUserName($actionUser),
                    'is_active' => empty($track->departure_time),
                ]);
            }
        }

        // Path rute ringkas
        $historyPath = $trackingSteps->map(function ($step) {
            return "{$step['location_code']} ({$step['duration_label']})";
        })->implode(' ➔ ');

        return [
            'id' => $tx->id,
            'no_transaction' => $tx->no_transaction,
            'trnvisitorid' => $tx->trnvisitorid ?? '-',
            'no_pol' => $tx->vehicle ? $tx->vehicle->no_pol : 'N/A',
            'vendor' => $tx->vendor ?? '-',
            'nama_driver' => $tx->nama_driver ?? '-',
            'no_hp_driver' => $tx->no_hp_driver ?? '-',
            'checkin_pos1' => $tx->checkin_pos1 ? $tx->checkin_pos1->format('d-m-Y H:i:s') : '-',
            'jenis' => $tx->jenis,
            'item_name' => $tx->item ? $tx->item->name : 'N/A',
            'no_spb' => $tx->no_spb ?? '-',
            'qty_spb' => $tx->qty_spb ? number_format($tx->qty_spb, 2) : '-',
            'target_name' => $tx->targetLocation ? $tx->targetLocation->name : '-',
            'target_code' => $tx->targetLocation ? $tx->targetLocation->s_loc : '-',
            'current_loc_code' => $tx->currentLocation ? $tx->currentLocation->s_loc : '-',
            'current_loc_name' => $tx->currentLocation ? $tx->currentLocation->name : '-',
            'no_antrian' => $tx->no_antrian,
            'status' => $tx->status,
            'qc_status' => $tx->qc_status,
            'qc_status_label' => $qcStatusLabel,
            'qc_notes' => $qcNotes ?: '-',
            'unloading_status' => $tx->unloading_status ?? 'pending',
            'check_in' => $checkIn ? $checkIn->format('d-m-Y H:i') : '-',
            'check_out' => $checkOut ? $checkOut->format('d-m-Y H:i') : '-',

            // Durasi-durasi
            'durasi_tunggu_sec' => $waitSeconds,
            'durasi_tunggu_label' => $hasWait ? $formatDuration($waitSeconds) : '-',
            'durasi_antri_sec' => $queueSeconds,
            'durasi_antri_label' => $hasQueue ? $formatDuration($queueSeconds) : '-',
            'durasi_aksi_sec' => $actionSeconds,
            'durasi_aksi_label' => $actionSeconds > 0 ? $formatDuration($actionSeconds) : '-',
            'total_durasi_sec' => $totalDurationSeconds,
            'total_durasi_label' => $totalDurationSeconds > 0 ? $formatDuration($totalDurationSeconds) : '-',
            'timbangan_out_time' => $tx->timbangan_out_time ? $tx->timbangan_out_time->format('d-m-Y H:i') : '-',
            'durasi_timbangan_out_sec' => $tx->timbangan_out_time ? abs(($checkOut ?: $now)->diffInSeconds($tx->timbangan_out_time, false)) : 0,
            'durasi_timbangan_out_label' => $tx->timbangan_out_time ? $formatDuration(abs(($checkOut ?: $now)->diffInSeconds($tx->timbangan_out_time, false))) : '-',

            // Detail Aksi & Rute
            'action_details' => $actionDetails,
            'tracking_steps' => $trackingSteps,
            'history_path' => $historyPath,

            // Timestamps lengkap
            'timestamps' => [
                'checkin_pos1' => $tx->checkin_pos1 ? $tx->checkin_pos1->format('d-m-Y H:i:s') : '-',
                'checkin_pos1_by' => 'Security Pos 1',
                'check_in' => $checkIn ? $checkIn->format('d-m-Y H:i:s') : '-',
                'check_in_by' => $getUserName($tx->creator),
                'queue_taken' => $tx->queue_taken_time ? $tx->queue_taken_time->format('d-m-Y H:i:s') : '-',
                'queue_taken_by' => $getUserName($tx->queueTakenBy),
                'start_sampling' => $tx->start_sampling_time ? $tx->start_sampling_time->format('d-m-Y H:i:s') : '-',
                'start_sampling_by' => (function () use ($getUserName, $tx) {
                    $name = $getUserName($tx->startSamplingBy);
                    return $name !== '-' ? $name : (trim((string) ($tx->qc_signer_name ?? '')) ?: '-');
                })(),
                'finish_sampling' => $tx->finish_sampling_time ? $tx->finish_sampling_time->format('d-m-Y H:i:s') : ($tx->qc_status === 'rejected' ? 'Ditolak QC (REJECTED)' : ($tx->qc_status === 'released' ? 'Lolos QC (RELEASED)' : '-')),
                'finish_sampling_by' => (function () use ($getUserName, $tx) {
                    $name = $getUserName($tx->finishSamplingBy ?: $tx->startSamplingBy);
                    return $name !== '-' ? $name : (trim((string) ($tx->qc_signer_name ?? '')) ?: '-');
                })(),
                'qc_status' => $tx->qc_status,
                'qc_status_label' => $qcStatusLabel,
                'qc_notes' => $qcNotes ?: '-',
                'start_loading' => $tx->start_loading_time ? $tx->start_loading_time->format('d-m-Y H:i:s') : '-',
                'start_loading_by' => $getUserName($tx->startLoadingBy ?: $resolvedDockUser),
                'finish_loading' => $tx->finish_loading_time ? $tx->finish_loading_time->format('d-m-Y H:i:s') : '-',
                'finish_loading_by' => $getUserName($tx->finishLoadingBy ?: $resolvedDockUser),
                'timbangan_out' => $tx->timbangan_out_time ? $tx->timbangan_out_time->format('d-m-Y H:i:s') : '-',
                'timbangan_out_by' => $getUserName($scaleOutUser),
                'check_out' => $checkOut ? $checkOut->format('d-m-Y H:i:s') : '-',
                'check_out_by' => $getUserName($scaleOutUser ?: $tx->checkOutBy),
            ],
        ];
    }

    /**
     * Format driver's phone number into WhatsApp mention/tag format (@628xxxxxxxx).
     */
    protected function formatDriverWaTag(?string $phone): string
    {
        if (empty($phone)) {
            return '';
        }

        $clean = preg_replace('/[^0-9]/', '', $phone);
        if (empty($clean) || strlen($clean) < 7) {
            return '';
        }

        if (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        } elseif (str_starts_with($clean, '8')) {
            $clean = '62' . $clean;
        }

        return '@' . $clean;
    }

    /**
     * Dapatkan sapaan humanis ramah berdasarkan waktu setempat dan variasi spintax.
     */
    protected function humanGreeting(): string
    {
        $hour = (int)Carbon::now()->format('H');
        if ($hour >= 5 && $hour < 11) {
            $timeGreeting = '{Selamat pagi|Pagi|Halo selamat pagi|Salam pagi|Halo|Semangat pagi|Selamat pagi menjelang siang}';
        } elseif ($hour >= 11 && $hour < 15) {
            $timeGreeting = '{Selamat siang|Siang|Halo selamat siang|Salam siang|Halo|Semangat siang}';
        } elseif ($hour >= 15 && $hour < 18) {
            $timeGreeting = '{Selamat sore|Sore|Halo selamat sore|Salam sore|Halo|Semangat sore}';
        } else {
            $timeGreeting = '{Selamat malam|Malam|Halo selamat malam|Salam malam|Halo}';
        }

        return $this->parseSpintax("{$timeGreeting} {Pak|Bapak/Ibu|Bpk|Bapak}");
    }

    /**
     * Sapaan santai ala admin gudang menyapa langsung (gaya pesan manual ke-2x).
     * Contoh: "Siang pak *Budi*", "Halo selamat pagi pak *Budi*", "Permisi pak *Budi*".
     * Mengembalikan spintax (belum di-parse) agar ikut teracak bersama isi pesan.
     */
    protected function casualGreeting(?string $name): string
    {
        $hour = (int)Carbon::now()->format('H');
        if ($hour >= 5 && $hour < 11) {
            $tw = 'pagi';
        } elseif ($hour >= 11 && $hour < 15) {
            $tw = 'siang';
        } elseif ($hour >= 15 && $hour < 18) {
            $tw = 'sore';
        } else {
            $tw = 'malam';
        }
        $Tw = ucfirst($tw);
        $name = trim($name ?? '') ?: 'Supir';

        return "{Selamat {$tw}|{$Tw}|Halo|Halo selamat {$tw}|Permisi|Punten} {pak|bapak} *{$name}*";
    }

    /**
     * Penutup santai minta konfirmasi (spintax, belum di-parse).
     */
    protected function casualConfirm(): string
    {
        return '{tolong konfirmasinya yaa|mohon konfirmasinya ya pak|bisa minta tolong konfirmasinya ya pak|ditunggu kabarnya ya pak|kabari ya pak kalau sudah jalan|dibalas sebentar ya pak kalau sudah baca}';
    }

    /**
     * Parse template spintax seperti "{Halo|Siang|Salam}" secara acak.
     * Mendukung nested spintax dengan pengulangan parsing sampai bersih.
     */
    protected function parseSpintax(string $text): string
    {
        $maxIterations = 5;
        while ($maxIterations-- > 0 && preg_match('/\{([^{}]+)\}/', $text)) {
            $text = preg_replace_callback('/\{([^{}]+)\}/', function ($matches) {
                $parts = explode('|', $matches[1]);
                return trim($parts[array_rand($parts)]);
            }, $text);
        }
        return $text;
    }

    /**
     * Buat dynamic footer dengan timestamp detik & random ref ID
     * agar hash checksum pesan tidak identik di algoritma anti-spam Meta/WhatsApp.
     */
    protected function dynamicMessageFooter(string $prefix = 'BAS'): string
    {
        $timeStr = Carbon::now()->format('H:i:s');
        $randomRef = strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 4));
        return "\n\n_Ref: #{$prefix}-{$timeStr}-{$randomRef}_";
    }

    /**
     * Resolve driver name & phone safely (auto-detects if phone & name were swapped in inputs/database).
     */
    public function resolveDriverInfo(?string $namaDriver, ?string $noHpDriver): array
    {
        $name = trim($namaDriver ?? '');
        $phone = trim($noHpDriver ?? '');

        $nameDigitsOnly = preg_replace('/[^0-9]/', '', $name);

        // Jika "nama_driver" berisi angka no HP (>= 8 digit) dan "no_hp_driver" berisi huruf (nama), maka tertukar!
        if (strlen($nameDigitsOnly) >= 8 && preg_match('/^[0-9+ \-]+$/', $name) && preg_match('/[a-zA-Z]/', $phone)) {
            $temp = $name;
            $name = $phone;
            $phone = $temp;
        } elseif (empty($phone) && strlen($nameDigitsOnly) >= 8 && preg_match('/^[0-9+ \-]+$/', $name)) {
            $phone = $name;
            $name = 'Supir';
        }

        $tag = $this->formatDriverWaTag($phone);
        $name = $name ?: 'Supir';
        $display = !empty($phone) ? "{$name} ({$phone})" : $name;

        return [
            'name' => $name,
            'phone' => $phone,
            'tag' => $tag,
            'display' => $display,
        ];
    }

    /**
     * Dapatkan kuota dock maksimum berdasarkan kategori muatan:
     * - Slipsheet : 2 mobil
     * - Curah     : 4 mobil
     * - Bongkaran : 2 mobil (mencakup bongkaran di WFG dan SMU)
     */
    public function getDockQuota(string $category): int
    {
        return match (strtolower(trim($category))) {
            'slipsheet' => 2,
            'curah' => 4,
            'bongkaran', 'smu' => 2,
            default => 2,
        };
    }

    /**
     * Tentukan kategori dock dari transaksi truk:
     * - 'bongkaran' (jika jenis bongkaran atau area SMU)
     * - 'slipsheet'
     * - 'curah'
     */
    public function resolveDockCategory(VehicleTransaction $transaction, ?string $area = null): string
    {
        $areaUpper = strtoupper($area ?? $transaction->status ?? '');
        $jenis = strtolower(trim($transaction->jenis ?? ''));
        $transaction->loadMissing('targetLocation');
        $targetSloc = $transaction->targetLocation ? strtoupper($transaction->targetLocation->s_loc) : '';

        // Group 3: Area SMU atau WFG khusus jenis Bongkaran
        $isSmu = ($areaUpper === 'SMU') || in_array($targetSloc, ['A002', 'SMU']);
        $isWfgBongkaran = ($areaUpper === 'WFG' || $targetSloc === 'A001') && ($jenis === 'bongkaran');

        if ($isSmu || $isWfgBongkaran) {
            return 'bongkaran';
        }

        // Group 2: WFG Curah
        if ($jenis === 'curah') {
            return 'curah';
        }

        // Group 1: WFG Slipsheet
        return 'slipsheet';
    }

    /**
     * Hitung jumlah truk yang sedang aktif di dock (unloading_status = 'process').
     */
    public function getActiveDockOccupancy(string $category, ?int $excludeTxId = null): int
    {
        $cat = strtolower(trim($category));
        $query = VehicleTransaction::where(function ($q) {
            $q->where('unloading_status', 'process')
                ->orWhere(function ($q2) {
                    $q2->whereNotNull('start_loading_time')
                        ->whereNull('finish_loading_time')
                        ->whereNotIn('unloading_status', ['completed', 'cancelled']);
                });
        })
            ->whereNull('finish_loading_time')
            ->whereNull('check_out_time')
            ->whereNull('timbangan_out_time')
            ->whereNotIn('status', ['completed', 'timbangan_out']);

        if ($excludeTxId) {
            $query->where('id', '!=', $excludeTxId);
        }

        if ($cat === 'slipsheet') {
            $query->where(function ($q) {
                $q->where('status', 'wfg')->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
            })->where(function ($q) {
                $q->where('jenis', 'slipsheet')->orWhereNull('jenis')->orWhere('jenis', '');
            })->where('status', '!=', 'smu')
                ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU', 'B006', 'C001']));
        } elseif ($cat === 'curah') {
            $query->where(function ($q) {
                $q->where('status', 'wfg')->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
            })->where('jenis', 'curah')
                ->where('status', '!=', 'smu')
                ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU', 'B006', 'C001']));
        } elseif (in_array($cat, ['bongkaran', 'smu'])) {
            // HANYA Area SMU ATAU Area WFG khusus jenis Bongkaran (slot 2/2)
            // TIDAK boleh menghitung truk di WRM (B006), WPM (C001), QC, dll.
            $query->where(function ($q) {
                $q->where(function ($smuQ) {
                    $smuQ->where('status', 'smu')
                        ->orWhereHas('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU']));
                })->orWhere(function ($wfgQ) {
                    $wfgQ->where(function ($w) {
                        $w->where('status', 'wfg')
                            ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
                    })->where('jenis', 'bongkaran');
                });
            })
                ->whereNotIn('status', ['wrm', 'wpm'])
                ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['B006', 'C001']));
        }

        return $query->count();
    }

    /**
     * Cek apakah dock untuk kategori tersebut masih ada kuota kosong.
     */
    public function isDockSlotAvailable(string $category, ?int $excludeTxId = null): bool
    {
        $quota = $this->getDockQuota($category);
        $active = $this->getActiveDockOccupancy($category, $excludeTxId);
        return $active < $quota;
    }

    /**
     * 1. Notifikasi Info Nomor Antrian Mobil ke Supir.
     * Dikirim saat admin mengambil nomor antrian (WFG & SMU).
     * Jika kuota dock untuk kategori muatan belum penuh, supir LANGSUNG dipanggil masuk dock!
     * Dilengkapi instruksi konfirmasi balas 'OKE' untuk mencegah deteksi spam.
     */
    public function notifyDriverQueueTaken(VehicleTransaction $transaction, string $area = 'WFG'): array
    {
        try {
            $areaUpper = strtoupper($area);
            if (!in_array($areaUpper, ['WFG', 'SMU'])) {
                return ['status' => false, 'message' => 'Notifikasi info antrian hanya aktif untuk WFG dan SMU.'];
            }

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';
            $antrian = $transaction->no_antrian;
            if (empty($antrian)) {
                return ['status' => false, 'message' => 'Nomor antrian belum tersedia.'];
            }

            // Anti-spam / Duplicate Lock via Database (kebal deploy / cache:clear)
            if (!empty($transaction->notif_queue_taken_at)) {
                Log::info("[VehicleTracking] Info antrian untuk truk {$noPol} (#{$antrian}) sudah pernah tercatat pada {$transaction->notif_queue_taken_at}. Skip duplicate WA.");
                return ['status' => false, 'message' => 'Info nomor antrian sudah pernah dikirim.'];
            }

            $driver = $this->resolveDriverInfo($transaction->nama_driver, $transaction->no_hp_driver);
            if (empty($driver['phone'])) {
                Log::warning("[VehicleTracking] Nomor HP supir tidak tersedia untuk truk {$noPol}");
                return ['status' => false, 'message' => "Nomor HP supir untuk truk {$noPol} belum terdaftar."];
            }

            $jenis = strtolower(trim($transaction->jenis ?? ''));
            $category = $this->resolveDockCategory($transaction, $areaUpper);
            $quota = $this->getDockQuota($category);
            $activeOccupancy = $this->getActiveDockOccupancy($category, $transaction->id);
            $availableSlots = max(0, $quota - $activeOccupancy);

            // Hitung antrian sebelumnya di pool yang sama yang MASIH MENUNGGU di kantong parkir
            $waitingAheadQuery = VehicleTransaction::where('id', '!=', $transaction->id)
                ->whereNotNull('no_antrian')
                ->where(function ($q) {
                    $q->whereNull('unloading_status')
                        ->orWhereIn('unloading_status', ['pending', 'waiting', 'call', 'dipanggil']);
                })
                ->whereNull('start_loading_time')
                ->whereNull('finish_loading_time')
                ->whereNull('check_out_time')
                ->whereNull('timbangan_out_time')
                ->whereNull('follow_up_time')
                ->whereNotIn('status', ['completed', 'timbangan_out']);

            if ($category === 'slipsheet') {
                // Group 1: WFG - slipsheet
                $waitingAheadQuery->where(function ($q) {
                    $q->where('status', 'wfg')
                        ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
                })->where(function ($q) {
                    $q->where('jenis', 'slipsheet')->orWhereNull('jenis')->orWhere('jenis', '');
                })->whereNotIn('status', ['smu', 'wrm', 'wpm'])
                    ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU', 'B006', 'C001']));
            } elseif ($category === 'curah') {
                // Group 2: WFG - curah
                $waitingAheadQuery->where(function ($q) {
                    $q->where('status', 'wfg')
                        ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
                })->where('jenis', 'curah')
                    ->whereNotIn('status', ['smu', 'wrm', 'wpm'])
                    ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU', 'B006', 'C001']));
            } else {
                // Group 3: WFG - bongkaran == SMU bongkaran
                $waitingAheadQuery->where(function ($q) {
                    $q->where(function ($smuQ) {
                        $smuQ->where('status', 'smu')
                            ->orWhereHas('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU']));
                    })->orWhere(function ($wfgQ) {
                        $wfgQ->where(function ($w) {
                            $w->where('status', 'wfg')
                                ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
                        })->where('jenis', 'bongkaran');
                    });
                })->whereNotIn('status', ['wrm', 'wpm'])
                    ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['B006', 'C001']));
            }

            $currentDate = $transaction->queue_taken_time ? $transaction->queue_taken_time->toDateString() : ($transaction->created_at ? $transaction->created_at->toDateString() : date('Y-m-d'));
            $currentAntrianNum = (int)$antrian;

            $waitingAheadQuery->where(function ($q) use ($currentDate, $currentAntrianNum) {
                $q->whereDate(DB::raw('COALESCE(queue_taken_time, created_at)'), '<', $currentDate)
                    ->orWhere(function ($q2) use ($currentDate, $currentAntrianNum) {
                        $q2->whereDate(DB::raw('COALESCE(queue_taken_time, created_at)'), '=', $currentDate)
                            ->whereRaw('CAST(no_antrian AS UNSIGNED) < ?', [$currentAntrianNum]);
                    });
            });

            $waitingAheadCount = $waitingAheadQuery->count();

            // Hitung posisi efektif truk terhadap kuota dock:
            // - Khusus Slipsheet (kuota display 2, namun aktual diproses 1 per 1):
            //   * 0/2 dan tidak ada antrian di depan ($activeOccupancy === 0 && $waitingAheadCount === 0) -> LANGSUNG SURUH MASUK DOCK
            //   * 1/2 (atau sudah ada 1 truk di depan: $activeOccupancy + $waitingAheadCount === 1)     -> PESAN SIAP-SIAP AJA
            //   * >= 2 truk aktif/antri di depan                                                         -> STANDBY PARKIR BIASA
            // - Kategori lain (Curah, Bongkaran, SMU): langsung masuk dock jika masih ada slot kosong & tidak ada antrian melebihi sisa slot
            $isSlipsheet = ($category === 'slipsheet');
            $totalAhead = $activeOccupancy + $waitingAheadCount;
            $isSlipsheetPrepareOnly = ($isSlipsheet && $totalAhead === 1);
            $isDockAvailable = $isSlipsheet
                ? ($totalAhead === 0)
                : (($availableSlots > 0) && ($waitingAheadCount < $availableSlots));

            $categoryLabel = match ($category) {
                'slipsheet' => 'Slipsheet',
                'curah' => 'Curah',
                'bongkaran' => 'Bongkar (SMU/WFG)',
                default => ucfirst($category),
            };

            $jenisLabel = ($areaUpper === 'WFG' && !empty($jenis)) ? ' (' . ucfirst($jenis) . ')' : '';
            $actionLabel = ($category === 'bongkaran') ? 'Bongkar' : 'Muat';
            $now = Carbon::now()->format('d/m/Y H:i');

            $greeting = $this->casualGreeting($driver['name']);
            $confirm = $this->casualConfirm();
            $footer = $this->dynamicMessageFooter('ANTRIAN');

            if ($isDockAvailable) {
                // Dock 0/2 (Slipsheet) atau slot tersedia (Curah/Bongkaran/SMU) dan tidak ada antrian di depan -> langsung panggil masuk dock!
                $rawMessage = "{$greeting},\n"
                    . "{kendaraan|truk|mobil} *{$noPol}* antriannya {sudah keluar|sudah terbit|sudah jadi} ya pak, nomor *#{$antrian}* ({$categoryLabel}) 👍\n"
                    . "{Kebetulan|Pas banget|Kabar baik,} dock *{$areaUpper}* {lagi kosong|lagi ada slot|sudah ready}, jadi {bisa langsung merapat|mohon langsung merapat|silakan langsung masuk|bisa langsung masuk} ke dock untuk {proses {$actionLabel}|{$actionLabel}} {ya pakk|ya pak|yaa pak}.\n"
                    . "{Kalau telat merapat slotnya bisa dialihkan ke truk lain ya pak|Tolong jangan kelamaan ya pak, takut slotnya keisi truk lain|Mohon segera ya pak biar slotnya ga keambil antrian lain}, dan {$confirm}. 🙏"
                    . $footer;
                $message = $this->parseSpintax($rawMessage);
            } elseif ($isSlipsheetPrepareOnly) {
                // Khusus WFG Slipsheet posisi ke-2 (1/2): jangan suruh masuk dock langsung, cukup siap-siap dulu!
                $footer = $this->dynamicMessageFooter('PERSIAPAN');
                $rawMessage = "{$greeting},\n"
                    . "{Truk|Kendaraan|Mobil} *{$noPol}* antrian *#{$antrian}* ({$categoryLabel}) sudah keluar 👍\n"
                    . "{Silakan|Mohon} siap-siap dulu di area tunggu, tunggu {panggilan|arahan} masuk dock *{$areaUpper}* dari pengawas {ya pak|yaa pak}. 🙏"
                    . $footer;
                $message = $this->parseSpintax($rawMessage);
            } else {
                // Dock sedang penuh terisi ATAU sisa slot kosong sudah menjadi hak antrian-antrian di depan (termasuk antrian #3 dst. Slipsheet)
                $dockState = ($activeOccupancy >= $quota)
                    ? "{lagi penuh|masih penuh|masih dipakai semua} ({$activeOccupancy}/{$quota})"
                    : "{masih ada yang proses|lagi terisi} ({$activeOccupancy}/{$quota})";
                $aheadText = $waitingAheadCount > 0 ? ", {masih ada|di depan masih ada} *{$waitingAheadCount} truk* {antri|ngantri} di depan" : "";

                $rawMessage = "{$greeting},\n"
                    . "{kendaraan|truk|mobil} *{$noPol}* antriannya {sudah keluar|sudah terbit|sudah jadi} ya pak, nomor *#{$antrian}* ({$categoryLabel}).\n"
                    . "Dock *{$areaUpper}* {$dockState}{$aheadText}, jadi {sementara|untuk sekarang} {standby dulu|istirahat dulu|nunggu dulu} di kantong parkir ya pak. {Nanti kalau sudah giliran langsung kami kabari lewat WA ini|Begitu dock kosong nanti kami panggil lagi lewat chat ini|Nanti dipanggil lagi kalau slotnya sudah kosong} 👍\n"
                    . "{Kalau ada kendala kabari aja ya pak|Terima kasih sudah sabar menunggu ya pak|Mohon ditunggu sebentar ya pak, makasih}. 🙏"
                    . $footer;
                $message = $this->parseSpintax($rawMessage);
            }

            $cleanPhone = preg_replace('/[^0-9]/', '', $driver['phone']);
            $fonnte = app(FonnteService::class);
            $res = $fonnte->queueMessage($cleanPhone, $message, 120, [], "Info Antrian #{$antrian} Truk {$noPol}");

            if (!empty($res['status'])) {
                $updateData = ['notif_queue_taken_at' => Carbon::now()];
                if ($isDockAvailable || $isSlipsheetPrepareOnly) {
                    $updateData['notif_prepare_at'] = Carbon::now();
                }
                $transaction->update($updateData);
                if ($isSlipsheetPrepareOnly) {
                    Cache::put("driver_prepare_notif_{$transaction->id}", true, 86400 * 2);
                } elseif ($isDockAvailable) {
                    Cache::put("driver_dock_called_{$transaction->id}", true, 86400 * 2);
                }

                $logMode = $isDockAvailable
                    ? 'Langsung Masuk Dock'
                    : ($isSlipsheetPrepareOnly ? 'Siap-Siap Slipsheet (1/2)' : 'Standby Parkir');
                Log::info("[VehicleTracking] Info antrian #{$antrian} ({$logMode}) berhasil dijadwalkan ke supir {$noPol} ({$cleanPhone})");

                event(new VehicleStatusUpdated([
                    'type' => $isDockAvailable ? 'dock_call' : ($isSlipsheetPrepareOnly ? 'queue_prepare' : 'queue_assigned'),
                    'transaction_id' => $transaction->id,
                    'no_pol' => $noPol,
                    'no_antrian' => $antrian,
                    'message' => $isDockAvailable
                        ? "Panggilan Masuk Dock: Truk {$noPol} (Antrian #{$antrian})"
                        : ($isSlipsheetPrepareOnly
                            ? "Siap-Siap Slipsheet: Truk {$noPol} (Antrian #{$antrian})"
                            : "Antrian Diterbitkan: Truk {$noPol} (Antrian #{$antrian})")
                ]));
            }

            return $res;
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim WA info antrian ({$area}): " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 2. Notifikasi Supir Antrian Berikutnya untuk BERSIAP-SIAP.
     * Dikirim ketika truk saat ini MULAI MUAT / BONGKAR (atau checker isi form draft bongkar muat).
     * Di WFG, antrian dipisahkan berdasarkan jenis (Bongkaran, Slipsheet, Curah). Di SMU tanpa jenis.
     * Tidak berjalan jika truk saat ini atau truk berikutnya ada followup dari timbangan.
     */
    public function notifyNextDriverToPrepare(VehicleTransaction $currentTx, string $area = 'WFG'): array
    {
        try {
            $areaUpper = strtoupper($area);

            // 1. Hanya di WFG dan SMU dulu (Point 1)
            if (!in_array($areaUpper, ['WFG', 'SMU'])) {
                return ['status' => false, 'message' => 'Notifikasi siap-siap supir hanya aktif untuk WFG dan SMU.'];
            }

            // 6. Tidak berjalan ketika ada followup dari timbangan (Point 6)
            if (!empty($currentTx->follow_up_time)) {
                Log::info("[VehicleTracking] Skip notif siap-siap: Truk {$currentTx->id} dalam status follow up dari timbangan.");
                return ['status' => false, 'message' => 'Dilewati: Truk saat ini memiliki status follow up dari timbangan.'];
            }

            $currentCategory = $this->resolveDockCategory($currentTx, $areaUpper);
            $currentJenis = strtolower(trim($currentTx->jenis ?? ''));

            $nextQuery = VehicleTransaction::with(['vehicle', 'item', 'targetLocation'])
                ->where('id', '!=', $currentTx->id)
                ->whereNotNull('no_antrian')
                ->where(function ($q) {
                    $q->whereNull('unloading_status')
                        ->orWhereNotIn('unloading_status', ['process', 'completed', 'complete']);
                })
                ->whereNull('start_loading_time')
                ->whereNull('finish_loading_time')
                ->whereNull('check_out_time')
                ->whereNull('timbangan_out_time')
                ->whereNull('follow_up_time'); // Point 6: Lewati jika truk berikutnya ada follow up timbangan

            // Pisahkan antrian secara ketat berdasarkan pool dock:
            if ($currentCategory === 'slipsheet') {
                // Group 1: WFG - slipsheet
                $nextQuery->where(function ($q) {
                    $q->where('status', 'wfg')->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
                })->where(function ($q) {
                    $q->where('jenis', 'slipsheet')->orWhereNull('jenis')->orWhere('jenis', '');
                })->whereNotIn('status', ['smu', 'wrm', 'wpm'])
                    ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU', 'B006', 'C001']));
            } elseif ($currentCategory === 'curah') {
                // Group 2: WFG - curah
                $nextQuery->where(function ($q) {
                    $q->where('status', 'wfg')->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
                })->where('jenis', 'curah')
                    ->whereNotIn('status', ['smu', 'wrm', 'wpm'])
                    ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU', 'B006', 'C001']));
            } else {
                // Group 3: WFG - bongkaran == SMU bongkaran
                $nextQuery->where(function ($q) {
                    $q->where(function ($smuQ) {
                        $smuQ->where('status', 'smu')
                            ->orWhereHas('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU']));
                    })->orWhere(function ($wfgQ) {
                        $wfgQ->where(function ($w) {
                            $w->where('status', 'wfg')
                                ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
                        })->where('jenis', 'bongkaran');
                    });
                })->whereNotIn('status', ['wrm', 'wpm'])
                    ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['B006', 'C001']));
            }

            // Utamakan antrian hari sebelumnya yang belum selesai (Carry-Over), lalu urutan antrian berikutnya
            $currentDate = $currentTx->queue_taken_time ? $currentTx->queue_taken_time->toDateString() : ($currentTx->created_at ? $currentTx->created_at->toDateString() : date('Y-m-d'));
            $currentAntrianNum = (int)$currentTx->no_antrian;
            $nextTx = null;

            if ($currentAntrianNum > 0) {
                $nextTx = (clone $nextQuery)
                    ->where(function ($q) use ($currentDate, $currentAntrianNum) {
                        $q->where(function ($q2) use ($currentDate, $currentAntrianNum) {
                            $q2->whereDate(DB::raw('COALESCE(queue_taken_time, created_at)'), '=', $currentDate)
                                ->whereRaw('CAST(no_antrian AS UNSIGNED) > ?', [$currentAntrianNum]);
                        })->orWhereDate(DB::raw('COALESCE(queue_taken_time, created_at)'), '>', $currentDate);
                    })
                    ->orderByRaw('COALESCE(DATE(queue_taken_time), DATE(created_at)) ASC, CAST(no_antrian AS UNSIGNED) ASC')
                    ->first();
            }

            if (!$nextTx) {
                $nextTx = $nextQuery
                    ->orderByRaw('COALESCE(DATE(queue_taken_time), DATE(created_at)) ASC, CAST(no_antrian AS UNSIGNED) ASC')
                    ->first();
            }

            if (!$nextTx) {
                Log::info("[VehicleTracking] Tidak ada truk antrian berikutnya di {$areaUpper}" . ($areaUpper === 'WFG' && $currentJenis ? " ({$currentJenis})" : '') . " yang perlu dipersiapkan.");
                return ['status' => false, 'message' => 'Tidak ada antrian berikutnya.'];
            }

            $currentNoPol = $currentTx->vehicle ? $currentTx->vehicle->no_pol : 'N/A';
            $nextNoPol = $nextTx->vehicle ? $nextTx->vehicle->no_pol : 'N/A';

            // Pengecualian keamanan tambahan: pastikan truk dengan hasil QC Rejected tidak menerima panggilan otomatis
            if (strtolower(trim($nextTx->qc_status ?? '')) === 'rejected') {
                Log::info("[VehicleTracking] Skip panggilan otomatis dock {$areaUpper}: Truk {$nextNoPol} berstatus QC Rejected.");
                return ['status' => false, 'message' => "Dilewati: Truk {$nextNoPol} berstatus QC Rejected."];
            }

            // Anti-spam / Duplicate Lock: Jika truk antrian berikutnya sudah pernah dikirimi pesan siap-siap atau dipanggil dock,
            // JANGAN kirim ulang ke truk ini, dan JANGAN loncat broadcast ke antrian nomor berikutnya (misal #5).
            // Langsung hentikan proses (notifikasi persiapan cukup sekali saja per transaksi antrian).
            $hasBeenPrepared = !empty($nextTx->notif_prepare_at)
                || Cache::has("driver_prepare_notif_{$nextTx->id}")
                || Cache::has("driver_dock_called_{$nextTx->id}");
            if ($hasBeenPrepared) {
                Log::info("[VehicleTracking] Truk antrian berikutnya {$nextNoPol} (#{$nextTx->no_antrian}) sudah pernah mendapatkan notif siap-siap/panggilan dock sebelumnya (DB: {$nextTx->notif_prepare_at}). Skip (tidak kirim ulang dan tidak broadcast ke antrian berikutnya).");
                return [
                    'status' => false,
                    'message' => "Truk {$nextNoPol} (#{$nextTx->no_antrian}) sudah pernah mendapatkan notifikasi siap-siap/panggilan dock sebelumnya."
                ];
            }

            $nextDriver = $this->resolveDriverInfo($nextTx->nama_driver, $nextTx->no_hp_driver);
            if (empty($nextDriver['phone'])) {
                Log::warning("[VehicleTracking] Nomor HP supir tidak tersedia untuk truk {$nextNoPol}");
                return ['status' => false, 'message' => "Nomor HP supir untuk truk {$nextNoPol} belum terdaftar."];
            }

            $jenisLabel = ($areaUpper === 'WFG' && !empty($nextTx->jenis)) ? ' (' . ucfirst($nextTx->jenis) . ')' : '';
            $actionLabel = ($nextTx->jenis === 'bongkaran') ? 'Bongkar' : 'Muat';

            $greeting = $this->casualGreeting($nextDriver['name']);
            $confirm = $this->casualConfirm();
            $footer = $this->dynamicMessageFooter('PERSIAPAN');

            if ($currentCategory === 'slipsheet') {
                // Khusus WFG Slipsheet: tekankan untuk siap-siap & tunggu arahan pengawas (jangan langsung masuk dock)
                $rawMessage = "{$greeting},\n"
                    . "{Truk|Kendaraan|Mobil} *{$nextNoPol}* (Antrian *#{$nextTx->no_antrian}* {$areaUpper}{$jenisLabel}) {siap-siap ya pak|mulai siap-siap ya pak}, truk depan (*{$currentNoPol}*) lagi {$actionLabel} 🚛\n"
                    . "{Standby|Siap-siap} dulu di area tunggu, tunggu {panggilan|arahan} masuk dock dari pengawas {ya pak|yaa pak}. 🙏"
                    . $footer;
            } else {
                $rawMessage = "{$greeting},\n"
                    . "{Truk|Kendaraan|Mobil} *{$nextNoPol}* (Antrian *#{$nextTx->no_antrian}* {$areaUpper}{$jenisLabel}) {siap-siap ya pak|mulai siap-siap ya pak}, truk depan (*{$currentNoPol}*) lagi {$actionLabel} 🚛\n"
                    . "{Mohon|Silakan} standby dekat dock *{$areaUpper}* biar pas dipanggil bisa langsung masuk {ya pak|yaa pak}. 🙏"
                    . $footer;
            }
            $message = $this->parseSpintax($rawMessage);

            $cleanPhone = preg_replace('/[^0-9]/', '', $nextDriver['phone']);
            $fonnte = app(FonnteService::class);
            $res = $fonnte->queueMessage($cleanPhone, $message, 120, [], "Siap-siap Truk {$nextNoPol}");

            if (!empty($res['status'])) {
                $nextTx->update(['notif_prepare_at' => Carbon::now()]);
                Cache::put("driver_prepare_notif_{$nextTx->id}", true, 86400 * 2);
                Log::info("[VehicleTracking] Notif siap-siap berhasil dijadwalkan ke supir berikutnya {$nextNoPol} ({$cleanPhone}) untuk antrian {$areaUpper}{$jenisLabel}");
            }

            return $res;
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim WA siap-siap supir ({$area}): " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 3. Notifikasi Supir SELESAI Proses Muat/Bongkar.
     * Dikirim saat checker submit form atau admin klik Selesai Bongkar/Muat (WFG & SMU).
     * Tidak berjalan jika truk ada followup dari timbangan.
     */
    public function notifyDriverCompleted(VehicleTransaction $transaction, string $area = 'WFG'): array
    {
        try {
            $areaUpper = strtoupper($area);

            // Aktif untuk WFG, SMU, WRM, dan WPM
            if (!in_array($areaUpper, ['WFG', 'SMU', 'WRM', 'WPM'])) {
                return ['status' => false, 'message' => 'Notifikasi selesai hanya aktif untuk WFG, SMU, WRM, dan WPM.'];
            }

            // 6. Tidak berjalan ketika ada followup dari timbangan (Point 6)
            if (!empty($transaction->follow_up_time)) {
                Log::info("[VehicleTracking] Skip notif selesai supir: Truk {$transaction->id} memiliki follow up dari timbangan.");
                return ['status' => false, 'message' => 'Dilewati: Truk dalam status follow up dari timbangan.'];
            }

            // Pengecualian: tidak mengirim notif WA otomatis jika hasil sampling QC Rejected
            if (strtolower(trim($transaction->qc_status ?? '')) === 'rejected') {
                Log::info("[VehicleTracking] Skip notif selesai supir: Truk {$transaction->id} memiliki status QC Rejected.");
                return ['status' => false, 'message' => 'Dilewati: Hasil sampling QC Rejected.'];
            }

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

            // Anti-spam / Duplicate Lock via Database (kebal deploy / cache:clear)
            if (!empty($transaction->notif_completed_at)) {
                Log::info("[VehicleTracking] Notifikasi selesai muat/bongkar untuk truk {$noPol} sudah pernah tercatat pada {$transaction->notif_completed_at}. Skip duplicate WA.");
                return ['status' => false, 'message' => "Notifikasi selesai untuk truk {$noPol} sudah pernah dikirim."];
            }

            $driver = $this->resolveDriverInfo($transaction->nama_driver, $transaction->no_hp_driver);
            if (empty($driver['phone'])) {
                Log::warning("[VehicleTracking] Nomor HP supir tidak tersedia untuk truk {$noPol}");
                return ['status' => false, 'message' => "Nomor HP supir untuk truk {$noPol} belum terdaftar."];
            }

            $jenisLabel = ($areaUpper === 'WFG' && !empty($transaction->jenis)) ? ' (' . ucfirst($transaction->jenis) . ')' : '';
            $actionLabel = ($transaction->jenis === 'bongkaran' || $areaUpper === 'WRM') ? 'Bongkar' : 'Muat';
            $now = Carbon::now()->format('H:i');

            $greeting = $this->casualGreeting($driver['name']);
            $footer = $this->dynamicMessageFooter('SELESAI');

            $rawMessage = "{$greeting},\n"
                . "{kendaraan|truk|mobil} *{$noPol}* {proses {$actionLabel}nya|{$actionLabel}nya} di dock *{$areaUpper}* {sudah beres|sudah selesai|sudah rampung} ya pak (jam {$now}) 👍\n"
                . "{Silakan|Monggo|Bisa langsung} {urus dokumennya lalu lanjut ke *Timbangan Out*|lanjut ke *Timbangan Out* setelah dokumennya beres|lengkapi dokumen terus langsung ke *Timbangan Out*} {ya pakk|ya pak|yaa pak}.\n"
                . "{Terima kasih, hati-hati di jalan ya pak|Matur nuwun, semoga lancar sampai tujuan|Terima kasih banyak, tetap utamakan keselamatan ya pak|Makasih pak, safe drive ya}. 🙏"
                . $footer;
            $message = $this->parseSpintax($rawMessage);

            $cleanPhone = preg_replace('/[^0-9]/', '', $driver['phone']);
            $fonnte = app(FonnteService::class);
            $res = $fonnte->queueMessage($cleanPhone, $message, 120, [], "Selesai Muat/Bongkar Truk {$noPol}");

            if (!empty($res['status'])) {
                $transaction->update(['notif_completed_at' => Carbon::now()]);
                Log::info("[VehicleTracking] Notif selesai proses berhasil dijadwalkan ke supir {$noPol} ({$cleanPhone})");
            }

            return $res;
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim WA selesai proses ({$area}): " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Pemanggilan Otomatis Truk Antrian Berikutnya ke Dock (WRM & WPM).
     * Dipicu ketika salah satu truk selesai proses bongkar/muat di WRM / WPM.
     * Prioritas pemilihan antrian:
     * 1. Status hasil sampling QC sudah 'released' (urutkan id ASC)
     * 2. Item 'Import' untuk WRM / item 'Packaging' untuk WPM / muatan retur (urutkan id ASC)
     */
    public function notifyNextDriverToEnterDock(VehicleTransaction $completedTx, string $area = 'WRM'): array
    {
        try {
            $areaUpper = strtoupper($area);

            // Hanya aktif untuk WRM dan WPM
            if (!in_array($areaUpper, ['WRM', 'WPM'])) {
                return ['status' => false, 'message' => 'Pemanggilan otomatis saat ini khusus untuk WRM dan WPM.'];
            }

            // Query kandidat truk yang sedang menunggu di area terkait
            $candidatesQuery = VehicleTransaction::with(['vehicle', 'item', 'targetLocation'])
                ->where('id', '!=', $completedTx->id)
                ->where(function ($q) use ($areaUpper) {
                    if ($areaUpper === 'WRM') {
                        $q->where('status', 'wrm_bongkar')
                            ->orWhereHas('targetLocation', function ($tl) {
                                $tl->where('s_loc', 'B006');
                            });
                    } else {
                        $q->where('status', 'wpm')
                            ->orWhereHas('targetLocation', function ($tl) {
                                $tl->where('s_loc', 'C001');
                            });
                    }
                })
                ->whereNotIn('status', ['completed', 'timbangan_out'])
                ->where(function ($q) {
                    $q->whereNull('unloading_status')->orWhere('unloading_status', 'pending');
                })
                ->whereNull('start_loading_time')
                ->whereNull('finish_loading_time')
                ->whereNull('follow_up_time')
                ->where(function ($q) {
                    // Pengecualian: truk dengan hasil sampling QC Rejected tidak dipanggil otomatis via WA
                    $q->whereNull('qc_status')->orWhere('qc_status', '!=', 'rejected');
                })
                ->whereNotNull('no_hp_driver');

            // Prioritas 1: Dahulukan yang status hasil sampling QC nya RELEASED (urut tanggal & id ASC)
            $nextTx = (clone $candidatesQuery)
                ->where('qc_status', 'released')
                ->orderByRaw('COALESCE(DATE(check_in_time), DATE(created_at)) ASC, id ASC')
                ->first();

            // Prioritas 2: Jika tidak ada yang released, dahulukan item 'Import' untuk WRM (urut tanggal & id ASC)
            if (!$nextTx) {
                if ($areaUpper === 'WRM') {
                    $nextTx = (clone $candidatesQuery)
                        ->where(function ($q) {
                            $q->whereHas('item', function ($iq) {
                                $iq->where('name', 'LIKE', '%IMPORT%');
                            })->orWhere('jenis', 'retur');
                        })
                        ->orderByRaw('COALESCE(DATE(check_in_time), DATE(created_at)) ASC, id ASC')
                        ->first();
                } else {
                    $nextTx = (clone $candidatesQuery)
                        ->where(function ($q) {
                            $q->whereHas('item', function ($iq) {
                                $iq->where('name', 'LIKE', '%PACKAGING%');
                            })->orWhere('jenis', 'retur');
                        })
                        ->orderByRaw('COALESCE(DATE(check_in_time), DATE(created_at)) ASC, id ASC')
                        ->first();
                }
            }

            if (!$nextTx) {
                Log::info("[VehicleTracking] Tidak ada kandidat truk antrian berikutnya di {$areaUpper} yang memenuhi syarat (Released / Import).");
                return ['status' => false, 'message' => 'Tidak ada antrian berikutnya yang siap dipanggil.'];
            }

            $nextNoPol = $nextTx->vehicle ? $nextTx->vehicle->no_pol : 'N/A';

            // Pengecualian keamanan tambahan: pastikan truk dengan hasil QC Rejected tidak menerima panggilan otomatis
            if (strtolower(trim($nextTx->qc_status ?? '')) === 'rejected') {
                Log::info("[VehicleTracking] Skip panggilan otomatis dock {$areaUpper}: Truk {$nextNoPol} berstatus QC Rejected.");
                return ['status' => false, 'message' => "Dilewati: Truk {$nextNoPol} berstatus QC Rejected."];
            }

            // Anti-spam / Duplicate Lock: jangan panggil supir yang sama jika sudah pernah dipanggil masuk dock
            if (Cache::has("driver_dock_called_{$nextTx->id}")) {
                Log::info("[VehicleTracking] Truk {$nextNoPol} sudah pernah dipanggil masuk dock sebelumnya. Skip duplicate WA.");
                return ['status' => false, 'message' => "Truk {$nextNoPol} baru saja dipanggil sebelumnya."];
            }

            $driver = $this->resolveDriverInfo($nextTx->nama_driver, $nextTx->no_hp_driver);
            if (empty($driver['phone'])) {
                Log::warning("[VehicleTracking] Nomor HP supir tidak tersedia untuk truk {$nextNoPol}");
                return ['status' => false, 'message' => "Nomor HP supir untuk truk {$nextNoPol} belum terdaftar."];
            }

            $actionLabel = ($nextTx->jenis === 'bongkaran' || $areaUpper === 'WRM') ? 'Bongkar' : 'Muat';

            $casualGreeting = $this->casualGreeting($driver['name']);
            $confirm = $this->casualConfirm();
            $footer = $this->dynamicMessageFooter('DOCK');
            $antrianNote = !empty($nextTx->no_antrian) ? " (Antrian #{$nextTx->no_antrian})" : "";

            $rawMessage = "{$casualGreeting},\n"
                . "{kendaraan|truk|mobil} *{$nextNoPol}*{$antrianNote} {sekarang giliran bapak ya|sudah giliran ya pak|sudah dapat giliran ya pak} 👍 dock *{$areaUpper}* {sudah siap|sudah kosong|sudah ready}, {mohon segera merapat|bisa langsung merapat dan masuk|tolong segera menuju|bisa segera memposisikan mobil} ke dock untuk {proses {$actionLabel}|{$actionLabel}} {ya pakk|ya pak|yaa pak}, dan {$confirm}. 🙏"
                . $footer;
            $message = $this->parseSpintax($rawMessage);

            $cleanPhone = preg_replace('/[^0-9]/', '', $driver['phone']);
            $fonnte = app(FonnteService::class);
            $res = $fonnte->queueMessage($cleanPhone, $message, 120, [], "Panggilan Masuk Dock Truk {$nextNoPol}");

            if (!empty($res['status'])) {
                $nextTx->update(['notif_prepare_at' => Carbon::now()]);
                Cache::put("driver_dock_called_{$nextTx->id}", true, 86400 * 2);
                Log::info("[VehicleTracking] Panggilan otomatis ke dock {$areaUpper} berhasil dijadwalkan ke supir {$nextNoPol} ({$cleanPhone})");
            }

            return $res;
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim WA panggilan dock ({$area}): " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Pemanggilan Otomatis Truk Antrian Berikutnya ke Loading Dock WFG / SMU.
     * Dipicu ketika salah satu truk selesai proses bongkar/muat di WFG / SMU.
     * Logika kuota dock:
     * - Slipsheet : 2 mobil
     * - Curah     : 4 mobil
     * - Bongkaran : 2 mobil (mencakup bongkaran di WFG dan SMU)
     */
    public function notifyNextDriverToEnterDockWfgOrSmu(VehicleTransaction $completedTx, string $area = 'WFG'): array
    {
        try {
            $areaUpper = strtoupper($area);
            if (!in_array($areaUpper, ['WFG', 'SMU'])) {
                return ['status' => false, 'message' => 'Hanya aktif untuk WFG dan SMU.'];
            }

            $category = $this->resolveDockCategory($completedTx, $areaUpper);
            $quota = $this->getDockQuota($category);
            $activeOccupancy = $this->getActiveDockOccupancy($category, $completedTx->id);

            // Jika dock masih terisi penuh sesuai kuota, jangan panggil dulu
            if ($activeOccupancy >= $quota) {
                Log::info("[VehicleTracking] Dock {$category} masih terisi ({$activeOccupancy}/{$quota}). Belum ada slot kosong untuk dipanggil.");
                return ['status' => false, 'message' => "Dock {$category} masih penuh."];
            }

            // Cari kandidat antrian berikutnya yang menunggu di kategori dock tersebut
            $query = VehicleTransaction::with(['vehicle', 'item', 'targetLocation'])
                ->where('id', '!=', $completedTx->id)
                ->whereNotNull('no_antrian')
                ->where(function ($q) {
                    $q->whereNull('unloading_status')
                        ->orWhereIn('unloading_status', ['pending', 'waiting']);
                })
                ->whereNull('start_loading_time')
                ->whereNull('finish_loading_time')
                ->whereNull('check_out_time')
                ->whereNull('timbangan_out_time')
                ->whereNull('follow_up_time')
                ->whereNotIn('status', ['completed', 'timbangan_out']);

            if ($category === 'slipsheet') {
                // Group 1: WFG - slipsheet
                $query->where(function ($q) {
                    $q->where('status', 'wfg')
                        ->orWhereHas('targetLocation', function ($tl) {
                            $tl->where('s_loc', 'A001');
                        });
                })->where(function ($q) {
                    $q->where('jenis', 'slipsheet')->orWhereNull('jenis')->orWhere('jenis', '');
                })->whereNotIn('status', ['smu', 'wrm', 'wpm'])
                    ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU', 'B006', 'C001']));
            } elseif ($category === 'curah') {
                // Group 2: WFG - curah
                $query->where(function ($q) {
                    $q->where('status', 'wfg')
                        ->orWhereHas('targetLocation', function ($tl) {
                            $tl->where('s_loc', 'A001');
                        });
                })->where('jenis', 'curah')
                    ->whereNotIn('status', ['smu', 'wrm', 'wpm'])
                    ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU', 'B006', 'C001']));
            } elseif ($category === 'bongkaran') {
                // Group 3: WFG - bongkaran == SMU bongkaran
                $query->where(function ($q) {
                    $q->where(function ($smuQ) {
                        $smuQ->where('status', 'smu')
                            ->orWhereHas('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['A002', 'SMU']));
                    })->orWhere(function ($wfgQ) {
                        $wfgQ->where(function ($w) {
                            $w->where('status', 'wfg')
                                ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'A001'));
                        })->where('jenis', 'bongkaran');
                    });
                })->whereNotIn('status', ['wrm', 'wpm'])
                    ->whereDoesntHave('targetLocation', fn($tl) => $tl->whereIn('s_loc', ['B006', 'C001']));
            }

            // Prioritaskan carry-over (hari kemarin) terlebih dahulu, lalu urutan no antrian ASC
            $nextTx = $query
                ->orderByRaw('CASE WHEN no_antrian IS NULL THEN 1 ELSE 0 END, COALESCE(DATE(queue_taken_time), DATE(created_at)) ASC, CAST(no_antrian AS UNSIGNED) ASC, id ASC')
                ->first();

            if (!$nextTx) {
                Log::info("[VehicleTracking] Tidak ada antrian berikutnya yang menunggu untuk dock {$category}.");
                return ['status' => false, 'message' => "Tidak ada antrian berikutnya untuk dock {$category}."];
            }

            $nextNoPol = $nextTx->vehicle ? $nextTx->vehicle->no_pol : 'N/A';

            // Pengecualian keamanan tambahan: pastikan truk dengan hasil QC Rejected tidak menerima panggilan otomatis
            if (strtolower(trim($nextTx->qc_status ?? '')) === 'rejected') {
                Log::info("[VehicleTracking] Skip panggilan otomatis dock {$areaUpper}: Truk {$nextNoPol} berstatus QC Rejected.");
                return ['status' => false, 'message' => "Dilewati: Truk {$nextNoPol} berstatus QC Rejected."];
            }

            // Khusus WFG Slipsheet:
            // - Jika dock sekarang 0/2 ($activeOccupancy === 0) -> panggil antrian terkecil LANGSUNG MASUK DOCK.
            // - Jika dock sekarang 1/2 ($activeOccupancy > 0)   -> cukup beri notif SIAP-SIAP (jangan suruh masuk dock dulu), tanpa mengunci driver_dock_called agar saat 0/2 tetap bisa dipanggil masuk dock.
            $isSlipsheetPrepareOnly = ($category === 'slipsheet' && $activeOccupancy > 0);

            // Anti-spam / Duplicate Lock
            if ($isSlipsheetPrepareOnly) {
                if (!empty($nextTx->notif_prepare_at) || Cache::has("driver_prepare_notif_{$nextTx->id}") || Cache::has("driver_dock_called_{$nextTx->id}")) {
                    Log::info("[VehicleTracking] Truk {$nextNoPol} sudah pernah mendapat notif siap-siap / dipanggil dock sebelumnya. Skip duplicate WA.");
                    return ['status' => false, 'message' => "Truk {$nextNoPol} sudah pernah mendapat notifikasi sebelumnya."];
                }
            } else {
                if (Cache::has("driver_dock_called_{$nextTx->id}")) {
                    Log::info("[VehicleTracking] Truk {$nextNoPol} sudah pernah dipanggil masuk dock sebelumnya. Skip duplicate WA.");
                    return ['status' => false, 'message' => "Truk {$nextNoPol} baru saja dipanggil sebelumnya."];
                }
            }

            $driver = $this->resolveDriverInfo($nextTx->nama_driver, $nextTx->no_hp_driver);
            if (empty($driver['phone'])) {
                Log::warning("[VehicleTracking] Nomor HP supir tidak tersedia untuk truk {$nextNoPol}");
                return ['status' => false, 'message' => "Nomor HP supir untuk truk {$nextNoPol} belum terdaftar."];
            }

            $targetAreaUpper = strtoupper($nextTx->status ?? $areaUpper);
            $nextJenis = strtolower(trim($nextTx->jenis ?? ''));
            $categoryLabel = match ($category) {
                'slipsheet' => 'Slipsheet',
                'curah' => 'Curah',
                'bongkaran' => 'Bongkar (SMU/WFG)',
                default => ucfirst($category),
            };
            $jenisLabel = ($targetAreaUpper === 'WFG' && !empty($nextJenis)) ? ' (' . ucfirst($nextJenis) . ')' : '';
            $actionLabel = ($category === 'bongkaran') ? 'Bongkar' : 'Muat';

            $casualGreeting = $this->casualGreeting($driver['name']);
            $confirm = $this->casualConfirm();
            $footer = $this->dynamicMessageFooter('DOCK');

            $antrianNote = !empty($nextTx->no_antrian) ? " (Antrian #{$nextTx->no_antrian})" : "";
            $slotLabel = $categoryLabel ? " {$categoryLabel}" : "";

            if ($isSlipsheetPrepareOnly) {
                // Dock Slipsheet masih 1/2 (masih ada 1 truk sedang proses): beri info siap-siap aja, jangan langsung masuk dock
                $footer = $this->dynamicMessageFooter('PERSIAPAN');
                $rawMessage = "{$casualGreeting},\n"
                    . "{Truk|Kendaraan|Mobil} *{$nextNoPol}*{$antrianNote} {siap-siap ya pak|mulai siap-siap ya pak}, giliran *{$targetAreaUpper}{$slotLabel}* sebentar lagi 👍\n"
                    . "{Standby|Siap-siap} dulu di area tunggu, tunggu {panggilan|arahan} masuk dock dari pengawas {ya pak|yaa pak}. 🙏"
                    . $footer;
                $queueContext = "Siap-siap Slipsheet {$targetAreaUpper} Truk {$nextNoPol}";
            } else {
                // Dock Slipsheet 0/2 (kosong) atau kategori lain yang tersedia slot -> langsung panggil masuk dock!
                $rawMessage = "{$casualGreeting},\n"
                    . "{kendaraan|truk|mobil} *{$nextNoPol}*{$antrianNote} {sekarang giliran bapak ya|sudah giliran ya pak|sudah dapat giliran ya pak} 👍 slot dock *{$targetAreaUpper}{$slotLabel}* {sudah siap|sudah kosong|sudah ready}, {mohon segera merapat|bisa langsung merapat dan masuk|tolong segera menuju|bisa segera memposisikan mobil} ke dock untuk {proses {$actionLabel}|{$actionLabel}} {ya pakk|ya pak|yaa pak}, dan {$confirm}. 🙏"
                    . $footer;
                $queueContext = "Panggilan Masuk Dock {$targetAreaUpper} Truk {$nextNoPol}";
            }
            $message = $this->parseSpintax($rawMessage);

            $cleanPhone = preg_replace('/[^0-9]/', '', $driver['phone']);
            $fonnte = app(FonnteService::class);
            $res = $fonnte->queueMessage($cleanPhone, $message, 120, [], $queueContext);

            if (!empty($res['status'])) {
                $nextTx->update(['notif_prepare_at' => Carbon::now()]);
                if ($isSlipsheetPrepareOnly) {
                    Cache::put("driver_prepare_notif_{$nextTx->id}", true, 86400 * 2);
                } else {
                    Cache::put("driver_dock_called_{$nextTx->id}", true, 86400 * 2);
                }
                Log::info("[VehicleTracking] " . ($isSlipsheetPrepareOnly ? "Notif siap-siap otomatis (1/2)" : "Panggilan otomatis masuk dock") . " {$targetAreaUpper} ({$category}) berhasil dijadwalkan ke supir {$nextNoPol} ({$cleanPhone})");

                event(new VehicleStatusUpdated([
                    'type' => $isSlipsheetPrepareOnly ? 'queue_prepare' : 'dock_call',
                    'action' => $isSlipsheetPrepareOnly ? 'queue_prepare' : 'dock_call',
                    'transaction_id' => $nextTx->id,
                    'no_pol' => $nextNoPol,
                    'no_antrian' => $nextTx->no_antrian,
                    'target_area' => $targetAreaUpper,
                    'message' => $isSlipsheetPrepareOnly
                        ? "Notif Siap-Siap Slipsheet {$targetAreaUpper} (1/2): Truk {$nextNoPol} (Antrian #{$nextTx->no_antrian})"
                        : "Panggilan Masuk Dock {$targetAreaUpper}: Truk {$nextNoPol} (Antrian #{$nextTx->no_antrian})"
                ]));
            }

            return $res;
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim WA panggilan masuk dock WFG/SMU: " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Helper to detect QC Target Area (WRM or WPM).
     */
    protected function getQcTargetArea(VehicleTransaction $transaction): string
    {
        $transaction->loadMissing('targetLocation');
        if ($transaction->targetLocation) {
            if ($transaction->targetLocation->s_loc === 'C001') return 'WPM';
            if ($transaction->targetLocation->s_loc === 'B006') return 'WRM';
            if ($transaction->targetLocation->s_loc === 'A001') return 'WFG';
            if ($transaction->targetLocation->s_loc === 'A002') return 'SMU';
        }
        if (str_contains($transaction->status ?? '', 'wpm')) return 'WPM';
        if (str_contains($transaction->status ?? '', 'wrm')) return 'WRM';
        if (str_contains($transaction->status ?? '', 'wfg')) return 'WFG';
        if (str_contains($transaction->status ?? '', 'smu')) return 'SMU';
        return 'WRM';
    }

    /**
     * Helper to check if item is an exception item ('Packaging', 'Import') that doesn't need to wait for QC release.
     */
    protected function isQcExceptionItem(VehicleTransaction $transaction): bool
    {
        $transaction->loadMissing('item');
        if (!$transaction->item) {
            return false;
        }
        $itemName = strtoupper(trim($transaction->item->name ?? ''));
        return str_contains($itemName, 'PACKAGING') || str_contains($itemName, 'IMPORT');
    }

    /**
     * Poin 1: Notifikasi Serahkan Dokumen ke Lab QC untuk Sampling.
     * Dikirim saat truk check-in di timbangan dan memerlukan sampling QC (WRM & WPM).
     */
    public function notifyDriverQcDocument(VehicleTransaction $transaction, string $area = 'WRM'): array
    {
        try {
            $transaction->loadMissing(['vehicle', 'item', 'targetLocation']);
            $areaUpper = strtoupper($area);

            // Hanya aktif untuk WRM dan WPM
            if (!in_array($areaUpper, ['WRM', 'WPM'])) {
                return ['status' => false, 'message' => 'Notifikasi serahkan dokumen QC hanya aktif untuk WRM dan WPM.'];
            }

            // Jika retur, QC tidak diperlukan, atau QC Rejected
            if ($transaction->jenis === 'retur' || in_array(strtolower(trim($transaction->qc_status ?? '')), ['not_required', 'rejected'])) {
                return ['status' => false, 'message' => 'Tidak memerlukan notifikasi sampling QC (retur / tanpa QC / QC Rejected).'];
            }

            // Tidak berjalan jika ada follow-up dari timbangan
            if (!empty($transaction->follow_up_time)) {
                Log::info("[VehicleTracking] Skip notif dokumen QC: Truk {$transaction->id} dalam status follow up dari timbangan.");
                return ['status' => false, 'message' => 'Truk dalam status follow up dari timbangan.'];
            }

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

            // Anti-spam / Duplicate Lock via Database (kebal deploy / cache:clear)
            if (!empty($transaction->notif_qc_doc_at)) {
                Log::info("[VehicleTracking] Notif dokumen QC untuk truk {$noPol} sudah pernah tercatat pada {$transaction->notif_qc_doc_at}. Skip duplicate WA.");
                return ['status' => false, 'message' => 'Notifikasi serahkan dokumen QC sudah pernah dikirim.'];
            }

            $driver = $this->resolveDriverInfo($transaction->nama_driver, $transaction->no_hp_driver);
            if (empty($driver['phone'])) {
                Log::warning("[VehicleTracking] Nomor HP supir tidak tersedia untuk truk {$noPol}");
                return ['status' => false, 'message' => "Nomor HP supir untuk truk {$noPol} belum terdaftar."];
            }

            $greeting = $this->casualGreeting($driver['name']);
            $confirm = $this->casualConfirm();
            $footer = $this->dynamicMessageFooter('QC-DOC');

            $rawMessage = "{$greeting},\n"
                . "{kendaraan|truk|mobil} *{$noPol}* (tujuan *{$areaUpper}*) {sudah selesai timbang masuk|timbang masuknya sudah beres} ya pak 👍\n"
                . "{Sekarang|Selanjutnya} {tolong|mohon|bisa} {langsung ke *Lab QC*|segera ke *Lab QC*|merapat ke *Lab QC*} {untuk serahkan dokumennya|bawa dokumennya} {biar dapat antrian sampling ya pak|supaya bisa ambil antrian sampling QC ya pak|biar sampling QC-nya bisa diproses ya pak}, dan {$confirm}. 🙏"
                . $footer;
            $message = $this->parseSpintax($rawMessage);

            $cleanPhone = preg_replace('/[^0-9]/', '', $driver['phone']);
            $fonnte = app(FonnteService::class);
            $res = $fonnte->queueMessage($cleanPhone, $message, 120, [], "Serahkan Dokumen QC Truk {$noPol}");

            if (!empty($res['status'])) {
                $transaction->update(['notif_qc_doc_at' => Carbon::now()]);
                Log::info("[VehicleTracking] Notif serahkan dokumen QC berhasil dijadwalkan ke supir {$noPol} ({$cleanPhone})");
            }

            return $res;
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim WA serahkan dokumen QC: " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Notifikasi Supir WFG / SMU untuk Mengurus Dokumen ke Admin WFG.
     * Dikirim saat truk check-in di timbangan dan diarahkan ke WFG atau SMU.
     */
    public function notifyDriverWfgDocument(VehicleTransaction $transaction, string $area = 'WFG'): array
    {
        try {
            $transaction->loadMissing(['vehicle', 'item', 'targetLocation']);
            $areaUpper = strtoupper($area);

            // Hanya aktif untuk WFG dan SMU
            if (!in_array($areaUpper, ['WFG', 'SMU'])) {
                return ['status' => false, 'message' => 'Notifikasi dokumen WFG hanya aktif untuk WFG dan SMU.'];
            }

            // Tidak berjalan jika ada follow-up dari timbangan
            if (!empty($transaction->follow_up_time)) {
                Log::info("[VehicleTracking] Skip notif dokumen WFG: Truk {$transaction->id} dalam status follow up dari timbangan.");
                return ['status' => false, 'message' => 'Truk dalam status follow up dari timbangan.'];
            }

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

            // Anti-spam / Duplicate Lock via Database (kebal deploy / cache:clear)
            if (!empty($transaction->notif_wfg_doc_at)) {
                Log::info("[VehicleTracking] Notif dokumen WFG untuk truk {$noPol} sudah pernah tercatat pada {$transaction->notif_wfg_doc_at}. Skip duplicate WA.");
                return ['status' => false, 'message' => 'Notifikasi serahkan dokumen WFG sudah pernah dikirim.'];
            }

            $driver = $this->resolveDriverInfo($transaction->nama_driver, $transaction->no_hp_driver);
            if (empty($driver['phone'])) {
                Log::warning("[VehicleTracking] Nomor HP supir tidak tersedia untuk truk {$noPol}");
                return ['status' => false, 'message' => "Nomor HP supir untuk truk {$noPol} belum terdaftar."];
            }

            $tujuanLabel = ($areaUpper === 'SMU') ? 'SMU (Area WFG)' : 'WFG';

            $greeting = $this->casualGreeting($driver['name']);
            $confirm = $this->casualConfirm();
            $footer = $this->dynamicMessageFooter('WFG-DOC');

            $rawMessage = "{$greeting},\n"
                . "{kendaraan|truk|mobil} *{$noPol}* (tujuan *{$tujuanLabel}*) {sudah selesai timbang masuk|timbang masuknya sudah beres} ya pak 👍\n"
                . "{Sekarang|Selanjutnya} {surat jalan / dokumennya tolong dibawa ke loket *Admin WFG*|mohon serahkan dokumen muatannya ke loket *Admin WFG*|bisa tolong ke loket *Admin WFG* untuk serahkan berkasnya} {biar antriannya bisa diterbitkan|supaya nomor antriannya segera keluar|biar bisa langsung diproses antriannya} {ya pakk|ya pak|yaa pak}, dan {$confirm}. 🙏"
                . $footer;
            $message = $this->parseSpintax($rawMessage);

            $cleanPhone = preg_replace('/[^0-9]/', '', $driver['phone']);
            $fonnte = app(FonnteService::class);
            $res = $fonnte->queueMessage($cleanPhone, $message, 120, [], "Serahkan Dokumen WFG Truk {$noPol}");

            if (!empty($res['status'])) {
                $transaction->update(['notif_wfg_doc_at' => Carbon::now()]);
                Log::info("[VehicleTracking] Notif urus dokumen WFG berhasil dijadwalkan ke supir {$noPol} ({$cleanPhone})");
            }

            return $res;
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim WA urus dokumen WFG: " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Notifikasi Supir Muatan RETUR untuk Langsung Menuju Area WRM / WPM.
     * Dikirim saat check-in di timbangan jika jenis muatan adalah retur (tidak ada sampling QC).
     */
    public function notifyDriverReturDirectToDock(VehicleTransaction $transaction, string $area = 'WRM'): array
    {
        try {
            $transaction->loadMissing(['vehicle', 'item', 'targetLocation']);
            $areaUpper = strtoupper($area);

            if (!in_array($areaUpper, ['WRM', 'WPM'])) {
                return ['status' => false, 'message' => 'Hanya aktif untuk WRM dan WPM.'];
            }

            if ($transaction->jenis !== 'retur') {
                return ['status' => false, 'message' => 'Bukan muatan retur.'];
            }

            // Pengecualian: tidak mengirim notif WA otomatis jika hasil sampling QC Rejected
            if (strtolower(trim($transaction->qc_status ?? '')) === 'rejected') {
                Log::info("[VehicleTracking] Skip notif retur ke dock: Truk {$transaction->id} berstatus QC Rejected.");
                return ['status' => false, 'message' => 'Dilewati: Hasil sampling QC Rejected.'];
            }

            // Tidak berjalan jika ada follow-up dari timbangan
            if (!empty($transaction->follow_up_time)) {
                Log::info("[VehicleTracking] Skip notif retur ke dock: Truk {$transaction->id} dalam status follow up dari timbangan.");
                return ['status' => false, 'message' => 'Truk dalam status follow up dari timbangan.'];
            }

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

            // Anti-spam / Duplicate Lock via Database
            if (!empty($transaction->notif_qc_dock_at)) {
                Log::info("[VehicleTracking] Notif retur langsung ke dock untuk truk {$noPol} sudah pernah tercatat pada {$transaction->notif_qc_dock_at}. Skip duplicate WA.");
                return ['status' => false, 'message' => 'Notifikasi retur langsung ke dock sudah pernah dikirim.'];
            }

            $driver = $this->resolveDriverInfo($transaction->nama_driver, $transaction->no_hp_driver);
            if (empty($driver['phone'])) {
                Log::warning("[VehicleTracking] Nomor HP supir tidak tersedia untuk truk {$noPol}");
                return ['status' => false, 'message' => "Nomor HP supir untuk truk {$noPol} belum terdaftar."];
            }

            $greeting = $this->casualGreeting($driver['name']);
            $confirm = $this->casualConfirm();
            $footer = $this->dynamicMessageFooter('RETUR');

            $rawMessage = "{$greeting},\n"
                . "{kendaraan|truk|mobil} *{$noPol}* muatan *Retur* {sudah selesai timbang masuk|timbang masuknya sudah beres} ya pak 👍\n"
                . "{Karena retur ga perlu sampling QC|Muatan retur tidak perlu sampling QC}, jadi {bisa langsung|silakan langsung|mohon langsung} {merapat ke|menuju} area *{$areaUpper}* untuk bongkar {ya pakk|ya pak|yaa pak}, dan {$confirm}. 🙏"
                . $footer;
            $message = $this->parseSpintax($rawMessage);

            $cleanPhone = preg_replace('/[^0-9]/', '', $driver['phone']);
            $fonnte = app(FonnteService::class);
            $res = $fonnte->queueMessage($cleanPhone, $message, 120, [], "Retur Langsung ke Dock Truk {$noPol}");

            if (!empty($res['status'])) {
                $transaction->update(['notif_qc_dock_at' => Carbon::now()]);
                Log::info("[VehicleTracking] Notif retur langsung ke dock {$areaUpper} berhasil dijadwalkan ke supir {$noPol} ({$cleanPhone})");
            }

            return $res;
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim WA retur langsung ke dock: " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Poin 4: Notifikasi untuk Barang Pengecualian ('Packaging', 'Import').
     * Setelah supir menyerahkan dokumen & admin QC menerbitkan nomor antrian sampling,
     * supir langsung diarahkan ke area terkait (WRM / WPM) tanpa perlu menunggu hasil sampling QC.
     */
    public function notifyDriverDirectToDockIfException(VehicleTransaction $transaction): array
    {
        try {
            $transaction->loadMissing(['vehicle', 'item', 'targetLocation']);
            $area = $this->getQcTargetArea($transaction);

            // Hanya aktif untuk WRM dan WPM
            if (!in_array($area, ['WRM', 'WPM'])) {
                return ['status' => false, 'message' => 'Hanya aktif untuk WRM dan WPM.'];
            }

            // Cek apakah item adalah pengecualian ('Packaging' atau 'Import')
            if (!$this->isQcExceptionItem($transaction)) {
                return ['status' => false, 'message' => 'Bukan item pengecualian Packaging/Import.'];
            }

            // Pengecualian: tidak mengirim notif WA otomatis jika hasil sampling QC Rejected
            if (strtolower(trim($transaction->qc_status ?? '')) === 'rejected') {
                return ['status' => false, 'message' => 'Dilewati: Hasil sampling QC Rejected.'];
            }

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';
            $antrian = $transaction->no_antrian ?? '-';

            // Pengecekan apakah sudah mulai bongkar atau selesai
            if (!empty($transaction->start_loading_time) || in_array($transaction->unloading_status, ['process', 'completed'])) {
                return ['status' => false, 'message' => 'Truk sudah melakukan proses bongkar/muat.'];
            }

            // Tidak berjalan jika ada follow-up dari timbangan
            if (!empty($transaction->follow_up_time)) {
                Log::info("[VehicleTracking] Skip notif langsung ke dock: Truk {$noPol} dalam status follow up dari timbangan.");
                return ['status' => false, 'message' => 'Truk dalam status follow up dari timbangan.'];
            }

            // Anti-spam / Duplicate Lock via Database (kebal deploy / cache:clear)
            if (!empty($transaction->notif_qc_dock_at)) {
                Log::info("[VehicleTracking] Notif langsung ke dock untuk truk {$noPol} sudah pernah tercatat pada {$transaction->notif_qc_dock_at}. Skip duplicate WA.");
                return ['status' => false, 'message' => 'Notifikasi langsung ke dock sudah pernah dikirim.'];
            }

            $driver = $this->resolveDriverInfo($transaction->nama_driver, $transaction->no_hp_driver);
            if (empty($driver['phone'])) {
                Log::warning("[VehicleTracking] Nomor HP supir tidak tersedia untuk truk {$noPol}");
                return ['status' => false, 'message' => "Nomor HP supir untuk truk {$noPol} belum terdaftar."];
            }

            $itemName = $transaction->item ? $transaction->item->name : 'Packaging / Import';

            // Pesan notifikasi langsung ke dock untuk Packaging / Import sementara di-comment
            /*
            $greeting = $this->casualGreeting($driver['name']);
            $confirm = $this->casualConfirm();
            $footer = $this->dynamicMessageFooter('QC-DIRECT');

            $rawMessage = "{$greeting},\n"
                . "{dokumen|berkas} {kendaraan|truk|mobil} *{$noPol}* {sudah diterima QC|sudah masuk di QC} ya pak (antrian QC *#{$antrian}*) 👍\n"
                . "Karena muatannya *{$itemName}*, {ga perlu nunggu hasil sampling|tidak perlu menunggu hasil sampling QC}, jadi {bisa langsung|silakan langsung|mohon langsung} {merapat ke|menuju} area *{$area}* {ya pakk|ya pak|yaa pak}, dan {$confirm}. 🙏"
                . $footer;
            $message = $this->parseSpintax($rawMessage);

            $cleanPhone = preg_replace('/[^0-9]/', '', $driver['phone']);
            $fonnte = app(FonnteService::class);
            $res = $fonnte->queueMessage($cleanPhone, $message, 120, [], "Langsung ke Dock {$area} Truk {$noPol}");

            if (!empty($res['status'])) {
                $transaction->update(['notif_qc_dock_at' => Carbon::now()]);
                Log::info("[VehicleTracking] Notif langsung ke dock {$area} berhasil dijadwalkan ke supir {$noPol} ({$cleanPhone})");
            }

            return $res;
            */

            return ['status' => false, 'message' => 'Notifikasi WA langsung ke dock (Packaging/Import) sementara dinonaktifkan/di-comment.'];
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim WA langsung ke dock: " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Poin 2 & Poin 3: Notifikasi QC Sampling SELESAI (RELEASED).
     * Dikirim ketika QC menyatakan status 'released' untuk semua item (termasuk Packaging & Import).
     * Hanya di-skip jika truk sudah mulai bongkar, selesai bongkar, atau sudah checkout timbangan.
     */
    public function notifyDriverQcReleased(VehicleTransaction $transaction): array
    {
        try {
            $transaction->loadMissing(['vehicle', 'item', 'targetLocation']);
            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';
            $area = $this->getQcTargetArea($transaction);

            // Hanya aktif untuk WRM dan WPM
            if (!in_array($area, ['WRM', 'WPM'])) {
                return ['status' => false, 'message' => 'Notifikasi release QC hanya aktif untuk WRM dan WPM.'];
            }

            // Guard konsistensi status: pastikan memang bukan rejected
            if (strtolower(trim($transaction->qc_status ?? '')) === 'rejected') {
                Log::info("[VehicleTracking] Skip notif QC released: Truk {$noPol} berstatus QC Rejected.");
                return ['status' => false, 'message' => 'Dilewati: Hasil sampling QC Rejected.'];
            }

            // Skip HANYA jika truk sudah mulai bongkar, selesai bongkar, atau sudah checkout timbangan
            $alreadyUnloadedOrOut = (
                !empty($transaction->start_loading_time) ||
                !empty($transaction->finish_loading_time) ||
                !empty($transaction->timbangan_out_time) ||
                !empty($transaction->check_out_time) ||
                in_array($transaction->unloading_status, ['process', 'completed']) ||
                in_array($transaction->status, ['completed', 'checkout', 'timbangan_out'])
            );

            if ($alreadyUnloadedOrOut) {
                Log::info("[VehicleTracking] Skip notif QC released: Truk {$noPol} sudah melakukan proses bongkar atau checkout timbangan.");
                return ['status' => false, 'message' => 'Truk sudah melakukan proses bongkar atau checkout timbangan.'];
            }

            // Anti-spam / Duplicate Lock via Database (kebal deploy / cache:clear)
            if (!empty($transaction->notif_qc_release_at)) {
                Log::info("[VehicleTracking] Notif QC released untuk truk {$noPol} sudah pernah tercatat pada {$transaction->notif_qc_release_at}. Skip duplicate WA.");
                return ['status' => false, 'message' => 'Notifikasi QC released sudah pernah dikirim.'];
            }

            $driver = $this->resolveDriverInfo($transaction->nama_driver, $transaction->no_hp_driver);
            if (empty($driver['phone'])) {
                Log::warning("[VehicleTracking] Nomor HP supir tidak tersedia untuk truk {$noPol}");
                return ['status' => false, 'message' => "Nomor HP supir untuk truk {$noPol} belum terdaftar."];
            }

            $greeting = $this->casualGreeting($driver['name']);
            $confirm = $this->casualConfirm();
            $footer = $this->dynamicMessageFooter('QC-RELEASE');

            $rawMessage = "{$greeting},\n"
                . "{kabar baik nih|ada kabar baik|info ya} pak, hasil sampling QC {kendaraan|truk|mobil} *{$noPol}* {sudah *released*|sudah lolos (*released*)|sudah keluar dan *released*} ✅\n"
                . "{Mohon segera|Bisa langsung|Tolong segera|Silakan langsung} {merapat ke|menuju} area *{$area}* untuk bongkar {ya pakk|ya pak|yaa pak}. {Kalau telat merapat slotnya bisa dialihkan ke truk lain ya pak|Jangan kelamaan ya pak, takut slotnya keisi antrian lain}, dan {$confirm}. 🙏"
                . $footer;
            $message = $this->parseSpintax($rawMessage);

            $cleanPhone = preg_replace('/[^0-9]/', '', $driver['phone']);
            $fonnte = app(FonnteService::class);
            $res = $fonnte->queueMessage($cleanPhone, $message, 120, [], "QC Released Truk {$noPol}");

            if (!empty($res['status'])) {
                $transaction->update(['notif_qc_release_at' => Carbon::now()]);
                Log::info("[VehicleTracking] Notif QC released berhasil dijadwalkan ke supir {$noPol} ({$cleanPhone})");
            }

            return $res;
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim WA QC released: " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Notifikasi QC Sampling DITOLAK (REJECTED).
     * Dikirim ketika QC menyatakan status 'rejected' untuk semua item (termasuk Packaging & Import).
     * Hanya di-skip jika truk sudah mulai bongkar, selesai bongkar, atau sudah checkout timbangan.
     */
    public function notifyDriverQcRejected(VehicleTransaction $transaction, ?string $qcNotes = null): array
    {
        try {
            $transaction->loadMissing(['vehicle', 'item', 'targetLocation']);
            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';
            $area = $this->getQcTargetArea($transaction);

            // Hanya aktif untuk WRM dan WPM
            if (!in_array($area, ['WRM', 'WPM'])) {
                return ['status' => false, 'message' => 'Notifikasi reject QC hanya aktif untuk WRM dan WPM.'];
            }

            // Skip HANYA jika truk sudah mulai bongkar, selesai bongkar, atau sudah checkout timbangan
            $alreadyUnloadedOrOut = (
                !empty($transaction->start_loading_time) ||
                !empty($transaction->finish_loading_time) ||
                !empty($transaction->timbangan_out_time) ||
                !empty($transaction->check_out_time) ||
                in_array($transaction->unloading_status, ['process', 'completed']) ||
                in_array($transaction->status, ['completed', 'checkout', 'timbangan_out'])
            );

            if ($alreadyUnloadedOrOut) {
                Log::info("[VehicleTracking] Skip notif QC rejected: Truk {$noPol} sudah melakukan proses bongkar atau checkout timbangan.");
                return ['status' => false, 'message' => 'Truk sudah melakukan proses bongkar atau checkout timbangan.'];
            }

            // Anti-spam / Duplicate Lock
            $cacheKey = "notif_qc_reject_sent_{$transaction->id}";
            if (Cache::has($cacheKey)) {
                Log::info("[VehicleTracking] Notif QC rejected untuk truk {$noPol} sudah pernah dikirim sebelumnya. Skip duplicate WA.");
                return ['status' => false, 'message' => 'Notifikasi QC rejected sudah pernah dikirim.'];
            }

            $driver = $this->resolveDriverInfo($transaction->nama_driver, $transaction->no_hp_driver);
            if (empty($driver['phone'])) {
                Log::warning("[VehicleTracking] Nomor HP supir tidak tersedia untuk truk {$noPol}");
                return ['status' => false, 'message' => "Nomor HP supir untuk truk {$noPol} belum terdaftar."];
            }

            $note = trim((string) ($qcNotes ?? $transaction->qc_notes ?? ''));
            $noteLine = $note !== '' ? "\nCatatan QC: _{$note}_" : '';

            $greeting = $this->casualGreeting($driver['name']);
            $footer = $this->dynamicMessageFooter('QC-REJECT');

            $rawMessage = "{$greeting},\n"
                . "{mohon maaf|info penting ya} pak, hasil sampling QC untuk {kendaraan|truk|mobil} *{$noPol}* (area *{$area}*) berstatus *REJECTED* (tidak lolos QC) ❌{$noteLine}\n"
                . "{Mohon tidak merapat ke dock bongkar dulu|Untuk sementara belum bisa dibongkar ya pak}, {silakan segera koordinasi|mohon hubungi} pihak *QC / Timbangan* terkait tindak lanjut berkas & pengirimannya {ya pak|yaa pak}. Terima kasih 🙏"
                . $footer;
            $message = $this->parseSpintax($rawMessage);

            $cleanPhone = preg_replace('/[^0-9]/', '', $driver['phone']);
            $fonnte = app(FonnteService::class);
            $res = $fonnte->queueMessage($cleanPhone, $message, 120, [], "QC Rejected Truk {$noPol}");

            if (!empty($res['status'])) {
                Cache::put($cacheKey, Carbon::now()->toDateTimeString(), now()->addDays(7));
                Log::info("[VehicleTracking] Notif QC rejected berhasil dijadwalkan ke supir {$noPol} ({$cleanPhone})");
            }

            return $res;
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim WA QC rejected: " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Send manual WhatsApp notification directly to driver's personal phone.
     * Dilengkapi anti-spam / cooldown lock 20 menit per transaksi truk.
     */
    public function sendDriverManualNotification(VehicleTransaction $transaction, string $area = 'WRM'): array
    {
        try {
            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';

            // 0. Validasi QC Rejected: Tidak dapat mengirim panggilan WA manual jika hasil sampling QC Rejected
            if (strtolower(trim($transaction->qc_status ?? '')) === 'rejected') {
                Log::info("[VehicleTracking] Block WA manual ({$area}): Truk {$noPol} berstatus QC Rejected.");
                return [
                    'status' => false,
                    'message' => "Panggilan WhatsApp tidak dapat dikirim karena hasil sampling QC untuk Truk {$noPol} berstatus REJECTED."
                ];
            }

            // 1. Anti-spam / Cooldown Lock (20 menit per transaksi truk)
            $cooldownMinutes = 20;
            $cooldownKey = "wa_cooldown_manual_{$transaction->id}";
            if (Cache::has($cooldownKey)) {
                $cooldownData = Cache::get($cooldownKey);
                $sentBy = is_array($cooldownData) ? ($cooldownData['user_name'] ?? 'User lain') : 'Pengawas';
                $sentTime = is_array($cooldownData) ? ($cooldownData['time'] ?? 'baru saja') : 'baru saja';
                $sentTimestamp = is_array($cooldownData) ? ($cooldownData['timestamp'] ?? time()) : time();
                $remainingSeconds = max(0, ($cooldownMinutes * 60) - (time() - $sentTimestamp));
                $remainingMinutes = ceil($remainingSeconds / 60);

                Log::warning("[VehicleTracking] Anti-Spam: {$noPol} baru saja di-push WA oleh {$sentBy} pada {$sentTime}. Cooldown sisa {$remainingMinutes} menit.");

                return [
                    'status' => false,
                    'is_cooldown' => true,
                    'sent_by' => $sentBy,
                    'sent_time' => $sentTime,
                    'remaining_minutes' => $remainingMinutes,
                    'message' => "Panggilan WhatsApp untuk Truk {$noPol} baru saja dikirim oleh {$sentBy} pada pukul {$sentTime}. Harap tunggu {$remainingMinutes} menit lagi sebelum mengirim ulang."
                ];
            }

            $driver = $this->resolveDriverInfo($transaction->nama_driver, $transaction->no_hp_driver);
            $actionLabel = $transaction->jenis === 'bongkaran' ? 'Bongkar' : ($transaction->jenis === 'slipsheet' ? 'Muat' : ucfirst($transaction->jenis ?? 'Bongkar/Muat'));

            $areaUpper = strtoupper($area);
            $isWfgOrSmu = in_array($areaUpper, ['WFG', 'SMU']);
            $hasQueue = !empty($transaction->no_antrian);

            // Bedakan Pengawas vs Admin pada WFG & SMU ketika truk belum antri:
            // - Pengawas (vms-pengawas-wfg / vms-pengawas-smu, tanpa permission admin area) -> tetap kirim panggilan masuk dock seperti biasa.
            // - Admin (vms-admin-wfg / vms-admin-smu / super-admin) -> kirim pengingat serah dokumen.
            $currentUser = Auth::user();
            $isPengawasDirectCall = false;
            if ($currentUser && $isWfgOrSmu && !$currentUser->hasRole('super-admin') && !$currentUser->hasPermission('super-admin')) {
                if ($areaUpper === 'WFG') {
                    $isPengawasDirectCall = $currentUser->hasPermission('vms-pengawas-wfg') && !$currentUser->hasPermission('vms-admin-wfg');
                } elseif ($areaUpper === 'SMU') {
                    $isPengawasDirectCall = $currentUser->hasPermission('vms-pengawas-smu') && !$currentUser->hasPermission('vms-admin-smu');
                }
            }
            $isSubmitDocumentReminder = ($isWfgOrSmu && !$hasQueue && !$isPengawasDirectCall);

            // Cek apakah panggilan manual ini adalah panggilan ulang (ke-2 kali atau lebih)
            $sendCountKey = "wa_manual_send_count_{$transaction->id}";
            $sendCount = (int) Cache::get($sendCountKey, 0);
            $isRepeat = ($sendCount >= 1);

            $casualGreeting = $this->casualGreeting($driver['name']);
            $confirm = $this->casualConfirm();

            if ($isRepeat) {
                // Pengiriman ke-2 kali atau lebih: format santai, nuansa "ngingetin lagi"
                if ($isSubmitDocumentReminder) {
                    $actionType = 'submit_document';
                    $footer = $this->dynamicMessageFooter('DOKUMEN');
                    $adminTarget = ($areaUpper === 'SMU') ? '{admin SMU / WFG|admin WFG}' : 'admin WFG';

                    $rawMessage = "{$casualGreeting},\n"
                        . "{kendaraan|truk|mobil} *{$noPol}* {surat jalan / dokumennya tolong segera dibawa ke {$adminTarget} ya pak biar bisa diproses antriannya|dokumen muatannya mohon segera diserahkan ke loket {$adminTarget} ya pakk supaya antriannya terbit|bisa tolong ke loket {$adminTarget} untuk serahkan berkas surat jalan ya pak|izin ngingetin lagi ya pak, dokumennya ditunggu di loket {$adminTarget}}, dan {$confirm}. 🙏"
                        . $footer;
                } else {
                    $actionType = 'dock_call';
                    $footer = $this->dynamicMessageFooter('PANGGILAN');
                    $antrianNote = $hasQueue ? " (Antrian #{$transaction->no_antrian})" : "";

                    $rawMessage = "{$casualGreeting},\n"
                        . "{kendaraan|truk|mobil} *{$noPol}*{$antrianNote} {mohon segera|bisa tolong segera|tolong segera|bisa langsung merapat|izin ngingetin lagi, mohon segera merapat} ke dock *{$areaUpper}* {ya pakk|ya pak|yaa pak}, dan {$confirm}. 🙏"
                        . $footer;
                }
            } else {
                // Pengiriman pertama kali: tetap santai, sedikit lebih lengkap
                if ($isSubmitDocumentReminder) {
                    $actionType = 'submit_document';
                    $footer = $this->dynamicMessageFooter('DOKUMEN');
                    $adminTarget = ($areaUpper === 'SMU') ? '{Admin SMU / WFG|Admin WFG}' : '{Admin WFG|loket Admin WFG}';

                    $rawMessage = "{$casualGreeting},\n"
                        . "{kendaraan|truk|mobil} *{$noPol}* {sudah terpantau di parkiran|sudah ada di area parkir|sudah standby di kantong parkir} tapi {antriannya belum terbit|belum dapat nomor antrian} ya pak.\n"
                        . "{Tolong|Mohon|Bisa tolong} {surat jalan / dokumennya dibawa ke *{$adminTarget}*|serahkan dokumen muatannya ke *{$adminTarget}*|ke *{$adminTarget}* untuk serahkan berkasnya} {biar antriannya bisa diterbitkan|supaya nomor antriannya segera keluar|biar bisa langsung diproses} {ya pakk|ya pak|yaa pak}, dan {$confirm}. 🙏"
                        . $footer;
                } else {
                    $actionType = 'dock_call';
                    $footer = $this->dynamicMessageFooter('PANGGILAN');
                    $antrianNote = $hasQueue ? " (Antrian #{$transaction->no_antrian})" : "";

                    $rawMessage = "{$casualGreeting},\n"
                        . "{kendaraan|truk|mobil} *{$noPol}*{$antrianNote} {sudah giliran ya pak|sekarang giliran bapak ya|sudah dipanggil ya pak} 👍 {mohon segera merapat|bisa langsung merapat|tolong segera masuk} ke dock *{$areaUpper}* untuk {proses {$actionLabel}|{$actionLabel}} {ya pakk|ya pak|yaa pak}.\n"
                        . "{Kalau telat merapat slotnya bisa dialihkan ke truk lain ya pak|Jangan kelamaan ya pak, takut slotnya keisi antrian lain}, dan {$confirm}. 🙏"
                        . $footer;
                }
            }

            $message = $this->parseSpintax($rawMessage);

            if (empty($driver['phone'])) {
                return [
                    'status' => false,
                    'message' => "Nomor HP supir untuk truk {$noPol} belum terdaftar di sistem."
                ];
            }

            $cleanPhone = preg_replace('/[^0-9]/', '', $driver['phone']);

            // Lempar ke Queue dengan Global Sequential Pacing (jeda 1 - 5 menit antar pesan di seluruh sistem)
            app(FonnteService::class)->queueMessage($cleanPhone, $message, 120, [], "Panggilan Manual Truk {$noPol}");

            // Catat waktu panggilan di transaksi agar terbaca sebagai DIPANGGIL di Display TV & Smart Trigger EduTicker
            if (empty($transaction->notif_prepare_at) || Carbon::parse($transaction->notif_prepare_at)->diffInMinutes(Carbon::now(), true) > 30) {
                $transaction->update(['notif_prepare_at' => Carbon::now()]);
            }

            $currentUser = Auth::user();
            $userName = $currentUser ? ($currentUser->nama_lengkap ?: $currentUser->username) : 'Pengawas';
            Cache::put($cooldownKey, [
                'user_name' => $userName,
                'time' => Carbon::now()->format('H:i'),
                'timestamp' => time()
            ], now()->addMinutes($cooldownMinutes));

            // Simpan riwayat hitungan pengiriman manual
            Cache::put($sendCountKey, $sendCount + 1, now()->addDays(7));

            $successLabel = ($actionType === 'submit_document') ? 'pengingat serah dokumen' : 'panggilan masuk dock';
            return [
                'status' => true,
                'action_type' => $actionType,
                'message' => "Notifikasi WhatsApp {$successLabel} untuk Truk {$noPol} berhasil dijadwalkan."
            ];
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim WA manual ({$area}): " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * AJAX Endpoint to trigger manual push notification to driver personal phone.
     */
    public function notifyDriverManual(Request $request, $id)
    {
        try {
            $transaction = VehicleTransaction::with(['vehicle', 'item', 'targetLocation'])->findOrFail($id);

            $area = strtoupper($request->input('area', ''));
            if (empty($area)) {
                if (str_contains($transaction->status, 'wrm') || ($transaction->targetLocation && $transaction->targetLocation->s_loc === 'B006')) {
                    $area = 'WRM';
                } elseif (str_contains($transaction->status, 'wpm') || ($transaction->targetLocation && $transaction->targetLocation->s_loc === 'C001')) {
                    $area = 'WPM';
                } elseif (str_contains($transaction->status, 'wfg') || ($transaction->targetLocation && $transaction->targetLocation->s_loc === 'A001')) {
                    $area = 'WFG';
                } elseif (str_contains($transaction->status, 'smu')) {
                    $area = 'SMU';
                } else {
                    $area = 'DOCK';
                }
            }

            $result = $this->sendDriverManualNotification($transaction, $area);

            if (!empty($result['status'])) {
                $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';
                return response()->json([
                    'success' => true,
                    'message' => $result['message'] ?? "Notifikasi WhatsApp untuk Truk {$noPol} berhasil dikirim ke nomor pribadi supir.",
                    'data' => $result
                ]);
            }

            $statusCode = !empty($result['is_cooldown']) ? 429 : 400;

            return response()->json([
                'success' => false,
                'is_cooldown' => !empty($result['is_cooldown']),
                'message' => $result['message'] ?? 'Gagal mengirim pesan WhatsApp.'
            ], $statusCode);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get management recipients: Dept Head WH, Supervisor WH, and Foreman according to bagian.
     */
    public function getWarehouseManagementRecipients(string $area): array
    {
        $areaUpper = strtoupper($area);

        // 1. Supervisor Warehouse
        $supervisors = User::where('departemen', 'warehouse')
            ->where('jabatan', 'supervisor')
            ->where('is_active', true)
            ->get();

        // 2. Foreman Warehouse disesuaikan dengan bagian
        $foremanQuery = User::where('departemen', 'warehouse')
            ->where('jabatan', 'foreman')
            ->where('is_active', true);

        if (in_array($areaUpper, ['WFG', 'SMU'])) {
            $foremanQuery->where(function ($q) {
                $q->where('bagian', 'warehouse_finish_goods');
            });
        } elseif (in_array($areaUpper, ['WRM', 'WPM'])) {
            $foremanQuery->where(function ($q) {
                $q->where('bagian', 'warehouse_raw_material');
            });
        }

        $foremen = $foremanQuery->get();

        return [
            'supervisors' => $supervisors,
            'foremen' => $foremen,
            'all' => $supervisors->concat($foremen)->unique('id'),
        ];
    }

    /**
     * 3. Notifikasi ke Supervisor dan Foreman untuk proses bongkar/muat melebihi 2 jam.
     */
    public function sendOverdueLoadingAlert(VehicleTransaction $tx, string $area, int $diffMinutes, Carbon $startTime): array
    {
        try {
            $noPol = $tx->vehicle ? $tx->vehicle->no_pol : 'N/A';
            $driver = $this->resolveDriverInfo($tx->nama_driver, $tx->no_hp_driver);
            $vendor = $tx->vendor ?: '-';
            $action = $tx->jenis === 'slipsheet' ? 'Muat' : ($tx->jenis === 'bongkaran' ? 'Bongkar' : 'Bongkar/Muat');

            $hours = floor($diffMinutes / 60);
            $mins = $diffMinutes % 60;
            $durationStr = "{$hours} Jam {$mins} Menit";

            $recipients = $this->getWarehouseManagementRecipients($area);
            $foremenNames = $recipients['foremen']->pluck('nama_lengkap')->filter()->implode(', ') ?: ($recipients['foremen']->pluck('username')->implode(', ') ?: 'Foreman WH');
            $spvNames = $recipients['supervisors']->pluck('nama_lengkap')->filter()->implode(', ') ?: ($recipients['supervisors']->pluck('username')->implode(', ') ?: 'SPV WH');

            $fonnte = app(FonnteService::class);
            $sentCount = 0;

            $delayAccumulative = 0;
            // Kirim ke nomor pribadi masing-masing PIC via Queue Job dengan delay bertingkat akumulatif
            foreach ($recipients['all'] as $u) {
                if (!empty($u->no_hp)) {
                    $recipientName = $u->nama_lengkap ?: ($u->name ?: $u->username);
                    $greeting = $this->casualGreeting($recipientName);
                    $footer = $this->dynamicMessageFooter('OVERDUE-2H');

                    $rawMessage = "{$greeting},\n"
                        . "{izin info ya pak|mau info sebentar ya pak|sekadar info ya pak}, {truk|mobil|kendaraan} *{$noPol}* ({$vendor}) di dock *{$area}* {$action}nya {sudah *{$durationStr}*|udah jalan *{$durationStr}*} (kerja efektif, di luar jam istirahat) ⏱️ {lewat SLA 2 jam|melebihi batas 2 jam}, masuk dari jam " . $startTime->format('H:i') . ".\n"
                        . "Supir: {$driver['display']}\n"
                        . "{Minta tolong dicek di lapangan ya pak ada kendala apa|Mohon bantu dicek ya pak kira-kira kendalanya di mana|Bisa tolong dicek ya pak, takutnya ada kendala muatan}, {dan kabari ya kalau ada update|kalau butuh bantuan koordinasi kabari aja ya pak|nanti saling kabar ya pak}. {Makasih|Terima kasih} 🙏"
                        . $footer;

                    $message = $this->parseSpintax($rawMessage);
                    $cleanPhone = preg_replace('/[^0-9]/', '', $u->no_hp);

                    // Lempar ke Laravel Queue dengan Global Sequential Pacing (jeda 1 - 5 menit antar pesan)
                    $fonnte->queueMessage($cleanPhone, $message, 120, [], "Alert Overdue 2H - {$recipientName}");
                    $sentCount++;
                }
            }

            Log::warning("[VehicleTracking] Alert Overdue Loading (>2h) dikirim ke {$sentCount} PIC management untuk {$noPol} ({$durationStr})");
            return ['status' => true, 'sent_count' => $sentCount];
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim alert overdue loading: " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 4. Daily Report: Overdue Truck Duration (> 7.5 Jam) untuk Dept Head Warehouse.
     * Dijalankan setiap jam 07:00 pagi untuk merekap kendaraan hari sebelumnya (atau yang masih Open).
     * Disertai attachment infografis gambar (JPEG) hasil generate otomatis.
     */
    public function sendDailyOverdueDurationReport(?string $date = null): array
    {
        $now = Carbon::now();
        $targetDate = $date ? Carbon::parse($date) : Carbon::yesterday();
        $targetDateStr = $targetDate->toDateString();
        $formattedDate = $targetDate->translatedFormat('d F Y');

        Log::info("[VehicleTracking] Memulai Daily Report Truck Duration (>7.5h) untuk periode: {$targetDateStr}");

        // Ambil transaksi yang beroperasi pada targetDate ATAU yang saat ini masih Open
        $txs = VehicleTransaction::with(['vehicle', 'targetLocation', 'currentLocation'])
            ->where(function ($q) use ($targetDateStr) {
                $q->whereDate('check_in_time', $targetDateStr)
                    ->orWhereDate('timbangan_out_time', $targetDateStr)
                    ->orWhereDate('check_out_time', $targetDateStr)
                    ->orWhere(function ($sub) {
                        $sub->whereNull('check_out_time')
                            ->whereNull('timbangan_out_time')
                            ->whereNotIn('status', ['completed', 'timbangan_out']);
                    });
            })
            ->get();

        $overdueList = [];
        $closedCount = 0;
        $openCount = 0;
        $totalProcessedWfgSmu = 0;
        $totalProcessedWrmWpm = 0;

        foreach ($txs as $tx) {
            if (!$tx->check_in_time) {
                continue;
            }

            // Tentukan area kendaraan
            $area = 'WFG';
            if (str_contains((string) $tx->status, 'wrm') || ($tx->targetLocation && $tx->targetLocation->s_loc === 'B006')) {
                $area = 'WRM';
            } elseif (str_contains((string) $tx->status, 'wpm') || ($tx->targetLocation && $tx->targetLocation->s_loc === 'C001')) {
                $area = 'WPM';
            } elseif (str_contains((string) $tx->status, 'smu') || ($tx->targetLocation && in_array($tx->targetLocation->s_loc, ['SMU', 'A002']))) {
                $area = 'SMU';
            }

            if (in_array($area, ['WFG', 'SMU'])) {
                $totalProcessedWfgSmu++;
            } else {
                $totalProcessedWrmWpm++;
            }

            $checkIn = Carbon::parse($tx->check_in_time);
            $isClosed = in_array($tx->status, ['completed', 'timbangan_out'])
                || !empty($tx->timbangan_out_time)
                || !empty($tx->check_out_time);

            if ($isClosed) {
                $endTime = $tx->timbangan_out_time
                    ? Carbon::parse($tx->timbangan_out_time)
                    : ($tx->check_out_time ? Carbon::parse($tx->check_out_time) : Carbon::parse($tx->updated_at));

                $durationMinutes = $checkIn->diffInMinutes($endTime);
                $statusLabel = 'Closed';
            } else {
                $durationMinutes = $checkIn->diffInMinutes($now);
                $statusLabel = 'Open';
            }

            if ($durationMinutes >= 450) { // >= 7.5 jam (450 menit)
                $hours = floor($durationMinutes / 60);
                $mins = (int) $durationMinutes % 60;

                $nopol = $tx->vehicle ? $tx->vehicle->no_pol : 'N/A';

                $overdueList[] = [
                    'nopol' => $nopol,
                    'status' => $statusLabel,
                    'duration_str' => "{$hours}j {$mins}m",
                    'duration_mins' => $durationMinutes,
                    'check_in' => $checkIn->format('d/m H:i'),
                    'area' => $area,
                ];

                if ($statusLabel === 'Closed') {
                    $closedCount++;
                } else {
                    $openCount++;
                }
            }
        }

        $totalProcessedAll = $totalProcessedWfgSmu + $totalProcessedWrmWpm;
        $wfgSmuCount = count(array_filter($overdueList, fn($r) => in_array($r['area'], ['WFG', 'SMU'])));
        $wrmWpmCount = count(array_filter($overdueList, fn($r) => in_array($r['area'], ['WRM', 'WPM'])));

        // Ambil Dept Head Warehouse yang aktif
        $deptHeads = User::where('departemen', 'warehouse')
            ->where('jabatan', 'dept_head')
            ->where('is_active', true)
            ->get();

        if ($deptHeads->isEmpty()) {
            Log::warning("[VehicleTracking] Daily Report Duration: Tidak ditemukan Dept Head Warehouse yang aktif.");
            return [
                'status' => false,
                'message' => 'Dept Head Warehouse tidak ditemukan',
                'overdue_count' => count($overdueList),
                'total_processed' => $totalProcessedAll,
                'wfg_smu_processed' => $totalProcessedWfgSmu,
                'wrm_wpm_processed' => $totalProcessedWrmWpm,
            ];
        }

        // Generate Infographic Image Report (JPEG)
        $imagePath = $this->generateDailyOverdueReportImage($overdueList, $formattedDate, $closedCount, $openCount, $targetDateStr);
        $imageUrl = $imagePath ? asset('storage/reports/overdue/' . basename($imagePath)) : null;

        $fonnte = app(FonnteService::class);
        $sentCount = 0;
        $greetingHour = (Carbon::now()->format('H') < 12) ? '{Selamat pagi|Pagi}' : '{Selamat siang|Siang}';

        foreach ($deptHeads as $dh) {
            if (!empty($dh->no_hp)) {
                $dhName = $dh->nama_lengkap ?: ($dh->name ?: $dh->username);
                $footer = $this->dynamicMessageFooter('REPORT-DH');

                $rawMessage = "{$greetingHour} Bapak/Ibu *{$dhName}*,\n\n"
                    . "Izin menyampaikan laporan ringkasan harian kendaraan dengan durasi di area pabrik melebihi 7.5 Jam untuk periode *{$formattedDate}*:\n\n";

                if (empty($overdueList)) {
                    $rawMessage .= "✅ *Kondisi Operasional Normal (SLA Aman)*\n"
                        . "Alhamdulillah tidak tercatat kendaraan yang melebihi batas durasi 7.5 Jam pada periode ini. Semua alur berjalan sesuai standar operasional.\n\n"
                        . "📊 *Ringkasan Evaluasi:*\n"
                        . "• Total Truk Masuk & Diproses : *{$totalProcessedAll} Truk*\n"
                        . "• *WFG & SMU* : Masuk/Diproses *{$totalProcessedWfgSmu} Truk* | Overdue *0 Truk*\n"
                        . "• *WRM & WPM* : Masuk/Diproses *{$totalProcessedWrmWpm} Truk* | Overdue *0 Truk*\n"
                        . "• Total Overdue (> 7.5 Jam)   : *0 Truk*\n\n"
                        . "Infografis status terlampir pada gambar di atas.\n\n";
                } else {
                    $rawMessage .= "📊 *Ringkasan Evaluasi:*\n"
                        . "• Total Truk Masuk & Diproses : *{$totalProcessedAll} Truk*\n"
                        . "• *WFG & SMU* : Masuk/Diproses *{$totalProcessedWfgSmu} Truk* | Overdue *{$wfgSmuCount} Truk*\n"
                        . "• *WRM & WPM* : Masuk/Diproses *{$totalProcessedWrmWpm} Truk* | Overdue *{$wrmWpmCount} Truk*\n"
                        . "• Total Overdue (> 7.5 Jam)   : *" . count($overdueList) . " Truk*\n"
                        . "• Status Overdue Closed       : *{$closedCount} Truk* (Sudah Keluar)\n"
                        . "• Status Overdue Open         : *{$openCount} Truk* (Masih di Pabrik)\n\n"
                        . "📎 *Rincian unit kendaraan per section terlampir lengkap pada gambar di atas.*\n\n";
                }

                $rawMessage .= "{Demikian laporan ini kami sampaikan, terima kasih banyak atas arahan dan perhatiannya Bapak/Ibu|Laporan disampaikan untuk menjadi periksa, terima kasih banyak atas arahan dan bimbingannya}. 🙏"
                    . $footer;

                $message = $this->parseSpintax($rawMessage);
                $cleanPhone = preg_replace('/[^0-9]/', '', $dh->no_hp);

                $extraParams = [];
                if (!empty($imagePath) && file_exists($imagePath)) {
                    $extraParams['file'] = $imagePath;
                    $extraParams['filename'] = "Laporan_Overdue_7.5Jam_{$targetDateStr}.jpg";
                }

                // Dispatch via Global Queue Pacing (jeda 1 - 5 menit antar pesan)
                $fonnte->queueMessage($cleanPhone, $message, 120, $extraParams, "Daily Report Dept Head - {$dhName}");
                $sentCount++;
            }
        }

        Log::info("[VehicleTracking] Daily Report Overdue Duration berhasil dikirim ke {$sentCount} Dept Head. Total diproses: {$totalProcessedAll}, Total overdue: " . count($overdueList));

        return [
            'status' => true,
            'sent_count' => $sentCount,
            'total_processed' => $totalProcessedAll,
            'wfg_smu_processed' => $totalProcessedWfgSmu,
            'wrm_wpm_processed' => $totalProcessedWrmWpm,
            'overdue_count' => count($overdueList),
            'wfg_smu_overdue' => $wfgSmuCount,
            'wrm_wpm_overdue' => $wrmWpmCount,
            'target_date' => $targetDateStr,
            'image_path' => $imagePath,
            'image_url' => $imageUrl
        ];
    }

    /**
     * Generate visual image report (JPEG) untuk Daily Report Overdue Duration (> 7.5 Jam).
     * Didesain dengan tema Clean White / Modern Dashboard yang rapi, profesional, dan kontras tinggi.
     */
    public function generateDailyOverdueReportImage(array $overdueList, string $formattedDate, int $closedCount, int $openCount, string $targetDateStr): ?string
    {
        try {
            $width = 960;
            $hasData = !empty($overdueList);
            $rowCount = count($overdueList);

            // Klasifikasi data per section: WFG & SMU vs WRM & WPM
            $wfgSmuList = array_values(array_filter($overdueList, fn($row) => in_array($row['area'], ['WFG', 'SMU'])));
            $wrmWpmList = array_values(array_filter($overdueList, fn($row) => in_array($row['area'], ['WRM', 'WPM'])));

            $countWfgSmu = count($wfgSmuList);
            $countWrmWpm = count($wrmWpmList);

            $secHeaderH = 38;
            $colHeaderH = 36;
            $rowHeight  = 40;
            $emptyH     = 46;

            $sec1BodyH  = ($countWfgSmu > 0) ? ($colHeaderH + ($countWfgSmu * $rowHeight)) : $emptyH;
            $sec1TotalH = $secHeaderH + $sec1BodyH;

            $sec2BodyH  = ($countWrmWpm > 0) ? ($colHeaderH + ($countWrmWpm * $rowHeight)) : $emptyH;
            $sec2TotalH = $secHeaderH + $sec2BodyH;

            $secSpacing = 20;
            $tableTotalH = $hasData ? ($sec1TotalH + $secSpacing + $sec2TotalH) : 140;
            $height = 216 + $tableTotalH + 85;

            $im = imagecreatetruecolor($width, $height);

            // Clean White Palette
            $cCanvasBg    = imagecolorallocate($im, 248, 250, 252); // #f8fafc slate-50
            $cCardBg      = imagecolorallocate($im, 255, 255, 255); // #ffffff pure white
            $cCardBorder  = imagecolorallocate($im, 226, 232, 240); // #e2e8f0 slate-200
            $cHeaderBg    = imagecolorallocate($im, 241, 245, 249); // #f1f5f9 slate-100
            $cRowAlt      = imagecolorallocate($im, 248, 250, 252); // #f8fafc
            $cRowBorder   = imagecolorallocate($im, 241, 245, 249); // #f1f5f9

            $cTextDark    = imagecolorallocate($im, 15, 23, 42);    // #0f172a slate-900 (High contrast)
            $cTextBody    = imagecolorallocate($im, 51, 65, 85);    // #334155 slate-700
            $cTextMuted   = imagecolorallocate($im, 100, 116, 139); // #64748b slate-500
            $cTextLight   = imagecolorallocate($im, 148, 163, 184); // #94a3b8 slate-400

            // Brand & Accent Colors
            $cBasRed      = imagecolorallocate($im, 220, 38, 38);   // #dc2626 red-600
            $cRedSoftBg   = imagecolorallocate($im, 254, 242, 242); // #fef2f2 red-50
            $cRedBorder   = imagecolorallocate($im, 254, 202, 202); // #fecaca red-200

            $cGreen       = imagecolorallocate($im, 5, 150, 105);   // #059669 emerald-600
            $cGreenBg     = imagecolorallocate($im, 240, 253, 244); // #f0fdf4 emerald-50
            $cGreenBorder = imagecolorallocate($im, 187, 247, 208); // #bbf7d0 emerald-200
            $cGreenDark   = imagecolorallocate($im, 21, 128, 61);   // #15803d emerald-700

            $cAmber       = imagecolorallocate($im, 217, 119, 6);   // #d97706 amber-600
            $cAmberBg     = imagecolorallocate($im, 255, 251, 235); // #fffbeb amber-50
            $cAmberBorder = imagecolorallocate($im, 253, 230, 138); // #fde68a amber-200
            $cAmberDark   = imagecolorallocate($im, 180, 83, 9);    // #b45309 amber-700

            $cBlue        = imagecolorallocate($im, 37, 99, 235);   // #2563eb blue-600
            $cBlueBg      = imagecolorallocate($im, 239, 246, 255); // #eff6ff blue-50
            $cBlueBorder  = imagecolorallocate($im, 191, 219, 254); // #bfdbfe blue-200

            $cPurple      = imagecolorallocate($im, 126, 34, 206);  // #7e22ce purple-700
            $cPurpleBg    = imagecolorallocate($im, 250, 245, 255); // #faf5ff purple-50
            $cPurpleBorder= imagecolorallocate($im, 233, 213, 255); // #e9d5ff purple-200

            // Fill canvas
            imagefilledrectangle($im, 0, 0, $width, $height, $cCanvasBg);

            // Determine fonts
            $fontBold = 'C:\\Windows\\Fonts\\arialbd.ttf';
            $fontReg  = 'C:\\Windows\\Fonts\\arial.ttf';
            if (!file_exists($fontBold)) {
                $fontBold = public_path('material/assets/fonts/hkgrotesk-bold.ttf');
            }
            if (!file_exists($fontReg)) {
                $fontReg = $fontBold;
            }
            $useTtf = file_exists($fontBold);

            // Helper text renderer
            $drawText = function ($size, $x, $y, $color, $text, $isBold = false) use ($im, $useTtf, $fontBold, $fontReg) {
                if ($useTtf) {
                    $font = $isBold ? $fontBold : $fontReg;
                    imagettftext($im, $size, 0, $x, $y, $color, $font, $text);
                } else {
                    $gdFont = $isBold ? 5 : 4;
                    imagestring($im, $gdFont, $x, $y - 12, $text, $color);
                }
            };

            // 1. Top Header Card (Clean White with Red Accent Stripe)
            imagefilledrectangle($im, 30, 25, $width - 30, 108, $cCardBg);
            imagerectangle($im, 30, 25, $width - 30, 108, $cCardBorder);
            // Accent stripe on top of card
            imagefilledrectangle($im, 30, 25, $width - 30, 29, $hasData ? $cBasRed : $cGreen);

            // Header Texts (Tanpa "LOGISTICS", hanya WAREHOUSE)
            $drawText(11, 52, 54, $cBasRed, "PT BUMI ALAM SEGAR • WAREHOUSE", true);
            $drawText(17, 52, 80, $cTextDark, "DAILY REPORT: OVERDUE KENDARAAN (> 7.5 JAM)", true);
            $drawText(10, 52, 100, $cTextMuted, "Periode Evaluasi: " . $formattedDate . "   |   Dibuat: " . date('d/m/Y H:i') . " WIB", false);

            // 2. Three KPI Summary Cards (Clean White with colored left accent bars)
            $cardW = (int)(($width - 60 - 30) / 3);
            $kpiY = 122;
            $kpiH = 78;

            // Card 1: Total Overdue
            $x1 = 30;
            imagefilledrectangle($im, $x1, $kpiY, $x1 + $cardW, $kpiY + $kpiH, $cCardBg);
            imagerectangle($im, $x1, $kpiY, $x1 + $cardW, $kpiY + $kpiH, $cCardBorder);
            imagefilledrectangle($im, $x1, $kpiY, $x1 + 4, $kpiY + $kpiH, $hasData ? $cBasRed : $cGreen);
            $drawText(9, $x1 + 18, $kpiY + 26, $cTextMuted, "TOTAL OVERDUE (> 7.5 JAM)", true);
            $drawText(22, $x1 + 18, $kpiY + 62, $hasData ? $cBasRed : $cGreen, (string)$rowCount . " Truk", true);

            // Card 2: Closed
            $x2 = $x1 + $cardW + 15;
            imagefilledrectangle($im, $x2, $kpiY, $x2 + $cardW, $kpiY + $kpiH, $cCardBg);
            imagerectangle($im, $x2, $kpiY, $x2 + $cardW, $kpiY + $kpiH, $cCardBorder);
            imagefilledrectangle($im, $x2, $kpiY, $x2 + 4, $kpiY + $kpiH, $cGreen);
            $drawText(9, $x2 + 18, $kpiY + 26, $cTextMuted, "STATUS CLOSED (KELUAR)", true);
            $drawText(22, $x2 + 18, $kpiY + 62, $cGreen, (string)$closedCount . " Truk", true);

            // Card 3: Open
            $x3 = $x2 + $cardW + 15;
            imagefilledrectangle($im, $x3, $kpiY, $x3 + $cardW, $kpiY + $kpiH, $cCardBg);
            imagerectangle($im, $x3, $kpiY, $x3 + $cardW, $kpiY + $kpiH, $cCardBorder);
            imagefilledrectangle($im, $x3, $kpiY, $x3 + 4, $kpiY + $kpiH, $cAmber);
            $drawText(9, $x3 + 18, $kpiY + 26, $cTextMuted, "STATUS OPEN (DI PABRIK)", true);
            $drawText(22, $x3 + 18, $kpiY + 62, $cAmber, (string)$openCount . " Truk", true);

            // 3. Section Table Renderer Helper
            $renderSectionTable = function (
                string $title,
                int $accentColor,
                array $rows,
                int $startY,
                string $emptyText
            ) use (
                $im, $width, $drawText, $rowHeight, $colHeaderH, $secHeaderH,
                $cCardBg, $cCardBorder, $cHeaderBg, $cCanvasBg, $cRowAlt, $cRowBorder,
                $cTextDark, $cTextBody, $cTextMuted, $cBasRed, $cRedSoftBg, $cRedBorder,
                $cGreen, $cGreenBg, $cGreenBorder, $cGreenDark,
                $cAmber, $cAmberBg, $cAmberBorder, $cAmberDark,
                $cBlue, $cBlueBg, $cBlueBorder,
                $cPurple, $cPurpleBg, $cPurpleBorder
            ): int {
                $count = count($rows);
                $emptyH = 46;
                $bodyH = ($count > 0) ? ($colHeaderH + ($count * $rowHeight)) : $emptyH;
                $totalH = $secHeaderH + $bodyH;

                // Box Container
                imagefilledrectangle($im, 30, $startY, $width - 30, $startY + $totalH, $cCardBg);
                imagerectangle($im, 30, $startY, $width - 30, $startY + $totalH, $cCardBorder);

                // Section Header Bar
                imagefilledrectangle($im, 30, $startY, $width - 30, $startY + $secHeaderH, $cHeaderBg);
                imageline($im, 30, $startY + $secHeaderH, $width - 30, $startY + $secHeaderH, $cCardBorder);

                // Left accent bar (5px)
                imagefilledrectangle($im, 30, $startY, 35, $startY + $secHeaderH, $accentColor);

                // Title
                $drawText(11, 48, $startY + 24, $cTextDark, $title, true);

                // Right Badge
                if ($count > 0) {
                    $badgeTxt = "{$count} Truk Overdue";
                    $bx2 = $width - 45;
                    $bx1 = $bx2 - 125;
                    imagefilledrectangle($im, $bx1, $startY + 7, $bx2, $startY + 30, $cRedSoftBg);
                    imagerectangle($im, $bx1, $startY + 7, $bx2, $startY + 30, $cRedBorder);
                    $drawText(9, $bx1 + 14, $startY + 22, $cBasRed, $badgeTxt, true);
                } else {
                    $badgeTxt = "0 Truk (Aman)";
                    $bx2 = $width - 45;
                    $bx1 = $bx2 - 105;
                    imagefilledrectangle($im, $bx1, $startY + 7, $bx2, $startY + 30, $cGreenBg);
                    imagerectangle($im, $bx1, $startY + 7, $bx2, $startY + 30, $cGreenBorder);
                    $drawText(9, $bx1 + 14, $startY + 22, $cGreenDark, $badgeTxt, true);
                }

                if ($count === 0) {
                    // Empty message row
                    $drawText(10, 52, $startY + $secHeaderH + 28, $cGreenDark, $emptyText, false);
                } else {
                    // Column Header Bar
                    $chY = $startY + $secHeaderH;
                    imagefilledrectangle($im, 31, $chY, $width - 31, $chY + $colHeaderH, $cCanvasBg);
                    imageline($im, 30, $chY + $colHeaderH, $width - 30, $chY + $colHeaderH, $cCardBorder);

                    $drawText(10, 52, $chY + 23, $cTextBody, "NO", true);
                    $drawText(10, 100, $chY + 23, $cTextBody, "NO. POLISI", true);
                    $drawText(10, 275, $chY + 23, $cTextBody, "AREA DOCK", true);
                    $drawText(10, 420, $chY + 23, $cTextBody, "JAM MASUK", true);
                    $drawText(10, 580, $chY + 23, $cTextBody, "STATUS", true);
                    $drawText(10, 745, $chY + 23, $cTextBody, "TOTAL DURASI", true);

                    // Data Rows
                    $currRowY = $chY + $colHeaderH;
                    foreach ($rows as $idx => $row) {
                        if ($idx % 2 === 1) {
                            imagefilledrectangle($im, 31, $currRowY, $width - 31, $currRowY + $rowHeight - 1, $cRowAlt);
                        }
                        imageline($im, 30, $currRowY + $rowHeight, $width - 30, $currRowY + $rowHeight, $cRowBorder);

                        $textY = $currRowY + 26;

                        // Col 1: No
                        $drawText(10, 54, $textY, $cTextMuted, (string)($idx + 1), false);

                        // Col 2: Nopol
                        $drawText(12, 100, $textY, $cTextDark, $row['nopol'], true);

                        // Col 3: Area Badge
                        [$areaBg, $areaBrd, $areaTxt] = match ($row['area']) {
                            'WRM' => [$cGreenBg, $cGreenBorder, $cGreenDark],
                            'SMU' => [$cAmberBg, $cAmberBorder, $cAmberDark],
                            'WPM' => [$cBlueBg, $cBlueBorder, $cBlue],
                            default => [$cPurpleBg, $cPurpleBorder, $cPurple], // WFG
                        };
                        imagefilledrectangle($im, 270, $currRowY + 8, 345, $currRowY + 30, $areaBg);
                        imagerectangle($im, 270, $currRowY + 8, 345, $currRowY + 30, $areaBrd);
                        $drawText(10, 288, $textY - 2, $areaTxt, $row['area'], true);

                        // Col 4: Jam Masuk
                        $drawText(10, 420, $textY, $cTextBody, $row['check_in'], false);

                        // Col 5: Status Badge
                        $isClosed = ($row['status'] === 'Closed');
                        $statusBg  = $isClosed ? $cGreenBg : $cRedSoftBg;
                        $statusBrd = $isClosed ? $cGreenBorder : $cRedBorder;
                        $statusTxt = $isClosed ? $cGreenDark : $cBasRed;

                        imagefilledrectangle($im, 575, $currRowY + 8, 660, $currRowY + 30, $statusBg);
                        imagerectangle($im, 575, $currRowY + 8, 660, $currRowY + 30, $statusBrd);
                        $drawText(10, 592, $textY - 2, $statusTxt, strtoupper($row['status']), true);

                        // Col 6: Durasi
                        $drawText(12, 745, $textY, $cBasRed, $row['duration_str'], true);

                        $currRowY += $rowHeight;
                    }
                }

                return $totalH;
            };

            $currY = 216;

            if (!$hasData) {
                // Normal State Banner (Clean Light Green Box)
                imagefilledrectangle($im, 30, $currY, $width - 30, $currY + $tableTotalH, $cGreenBg);
                imagerectangle($im, 30, $currY, $width - 30, $currY + $tableTotalH, $cGreenBorder);
                $drawText(15, 60, $currY + 55, $cGreenDark, "✓ KONDISI OPERASIONAL NORMAL (SLA AMAN)", true);
                $drawText(11, 60, $currY + 85, $cGreenDark, "Alhamdulillah tidak tercatat kendaraan yang melebihi batas durasi 7.5 Jam pada periode ini.", false);
                $drawText(10, 60, $currY + 110, $cTextMuted, "Semua proses bongkar dan muat kendaraan berjalan sesuai standar operasional pabrik.", false);
                $currY += $tableTotalH;
            } else {
                // Section 1: WFG & SMU
                $sec1Height = $renderSectionTable(
                    "SECTION 1 • AREA WFG & SMU (FINISH GOODS)",
                    $cPurple,
                    $wfgSmuList,
                    $currY,
                    "✓ Kondisi Aman: Tidak ada kendaraan overdue (> 7.5 Jam) di area WFG & SMU."
                );
                $currY += $sec1Height + $secSpacing;

                // Section 2: WRM & WPM
                $sec2Height = $renderSectionTable(
                    "SECTION 2 • AREA WRM & WPM (RAW & PACKAGING MATERIAL)",
                    $cBlue,
                    $wrmWpmList,
                    $currY,
                    "✓ Kondisi Aman: Tidak ada kendaraan overdue (> 7.5 Jam) di area WRM & WPM."
                );
                $currY += $sec2Height;
            }

            // 4. Legend & Footer Notes
            $footerY = $currY + 24;
            $drawText(9, 35, $footerY, $cTextMuted, "Catatan: Standar SLA kendaraan di area pabrik maksimal 7.5 Jam. Data dilaporkan otomatis kepada Dept Head Warehouse.", false);
            $drawText(9, 35, $footerY + 18, $cTextLight, "PT BAS Warehouse Management System • Auto-Notification Engine", true);

            // Ensure directory exists
            $dir = storage_path('app/public/reports/overdue');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $fileName = "daily_overdue_{$targetDateStr}_" . time() . ".jpg";
            $fullPath = $dir . DIRECTORY_SEPARATOR . $fileName;

            imagejpeg($im, $fullPath, 85);
            imagedestroy($im);

            Log::info("[VehicleTracking] Sukses generate infographic report clean white (JPEG): {$fullPath}");

            return $fullPath;
        } catch (\Throwable $e) {
            Log::error("[VehicleTracking] Gagal generate infographic report image: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Kirim notifikasi WhatsApp Follow Up dari Timbangan ke Foreman Area terkait.
     * WFG / SMU -> Foreman Warehouse Finish Goods
     * WRM / WPM -> Foreman Warehouse Raw Material
     * Tindakan: Segera close sistem.
     */
    public function sendFollowUpForemanAlert(VehicleTransaction $transaction, string $targetArea, ?string $notes = null): array
    {
        try {
            $cacheKey = "fu_timbangan_wa_sent_{$transaction->id}";
            if (Cache::has($cacheKey)) {
                Log::info("[VehicleTracking] Skip duplicate WA follow-up timbangan for Truk ID {$transaction->id}: sudah pernah dikirim.");
                return ['status' => false, 'message' => 'WhatsApp follow-up sudah pernah dikirim untuk transaksi ini.'];
            }

            $areaUpper = strtoupper(trim($targetArea));

            // Jika 'ALL', tentukan area berdasarkan target lokasi atau status transaksi
            if ($areaUpper === 'ALL' || empty($areaUpper)) {
                $sloc = $transaction->targetLocation ? $transaction->targetLocation->s_loc : '';
                if (in_array($sloc, ['A001', 'SMU', 'A002']) || str_contains($transaction->status, 'wfg') || str_contains($transaction->status, 'smu')) {
                    $areaUpper = 'WFG';
                } elseif (in_array($sloc, ['B006', 'C001']) || str_contains($transaction->status, 'wrm') || str_contains($transaction->status, 'wpm')) {
                    $areaUpper = 'WRM';
                } else {
                    $areaUpper = 'WFG';
                }
            }

            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : 'N/A';
            $driver = $this->resolveDriverInfo($transaction->nama_driver, $transaction->no_hp_driver);
            $vendor = $transaction->vendor ?: '-';
            $operator = Auth::user();
            $operatorName = $operator ? ($operator->nama_lengkap ?: ($operator->name ?: $operator->username)) : 'Operator Timbangan';
            $now = Carbon::now();

            // Tentukan foreman tujuan berdasarkan area
            $isFinishGoods = in_array($areaUpper, ['WFG', 'SMU']);
            $targetBagianName = $isFinishGoods ? 'Warehouse Finish Goods' : 'Warehouse Raw Material';

            $foremanQuery = User::where('departemen', 'warehouse')
                ->where('jabatan', 'foreman')
                ->where('is_active', true);

            if ($isFinishGoods) {
                $foremanQuery->where(function ($q) {
                    $q->where('bagian', 'warehouse_finish_goods');
                });
            } else {
                $foremanQuery->where(function ($q) {
                    $q->where('bagian', 'warehouse_raw_material');
                });
            }

            $foremen = $foremanQuery->get();

            if ($foremen->isEmpty()) {
                Log::warning("[VehicleTracking] Tidak ditemukan Foreman aktif untuk bagian {$targetBagianName}");
                return ['status' => false, 'message' => "Tidak ada Foreman aktif untuk {$targetBagianName}."];
            }

            $notesText = !empty($notes) ? "\n• Catatan    : {$notes}" : "";
            $fonnte = app(FonnteService::class);
            $sentCount = 0;
            $delayAccumulative = 0;

            foreach ($foremen as $f) {
                if (!empty($f->no_hp)) {
                    $foremanName = $f->nama_lengkap ?: ($f->name ?: $f->username);
                    $greeting = $this->casualGreeting($foremanName);
                    $footer = $this->dynamicMessageFooter('FOLLOWUP-TIMBANGAN');
                    $notesLine = !empty($notes) ? "\nCatatan: {$notes}" : "";

                    $rawMessage = "{$greeting},\n"
                        . "{ada titipan follow-up|minta tolong follow-up|izin follow-up} dari Timbangan ({$operatorName}) pak, {mobil|truk|kendaraan} *{$noPol}* ({$vendor}) supirnya {sudah nunggu|sudah standby} di timbangan keluar.\n"
                        . "Supir: {$driver['display']}{$notesLine}\n"
                        . "{Minta tolong transaksinya di-close di sistem ya pak|Bisa tolong dibantu close sistemnya ya pak|Mohon dibantu close transaksinya ya pak} {biar supir bisa lanjut timbang out|supaya supir ga nunggu lama|biar truknya bisa segera keluar}, dan {kabari ya pak kalau sudah di-close|tolong konfirmasinya yaa kalau sudah beres|ditunggu kabarnya ya pak}. {Makasih|Terima kasih} 🙏"
                        . $footer;

                    $message = $this->parseSpintax($rawMessage);
                    $cleanPhone = preg_replace('/[^0-9]/', '', $f->no_hp);

                    // Lempar ke Laravel Queue dengan Global Sequential Pacing (jeda 1 - 5 menit antar pesan)
                    $fonnte->queueMessage($cleanPhone, $message, 120, [], "Follow Up Timbangan - {$foremanName}");
                    $sentCount++;
                }
            }

            if ($sentCount > 0) {
                Cache::put($cacheKey, true, 86400 * 3);
            }

            Log::info("[VehicleTracking] Follow up dari Timbangan untuk {$noPol} berhasil dikirim ke {$sentCount} Foreman ({$targetBagianName})");
            return ['status' => true, 'sent_count' => $sentCount];
        } catch (\Exception $e) {
            Log::error("[VehicleTracking] Gagal kirim WA follow up ke foreman: " . $e->getMessage());
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Hitung durasi kerja efektif (dalam menit) proses bongkar/muat dengan mengecualikan (exclude) jam istirahat:
     * - Istirahat Siang: 12:00 - 13:00 WIB
     * - Istirahat Sore/Maghrib: 18:00 - 19:00 WIB
     *
     * @param Carbon $startTime
     * @param Carbon $endTime
     * @return int
     */
    public function calculateEffectiveLoadingMinutes(Carbon $startTime, Carbon $endTime): int
    {
        if ($startTime->gte($endTime)) {
            return 0;
        }

        $totalElapsedMinutes = $startTime->diffInMinutes($endTime);
        $totalBreakMinutes = 0;

        // Iterasi per hari dari tanggal mulai hingga tanggal selesai (mengantisipasi proses lintas hari)
        $currentDay = $startTime->copy()->startOfDay();
        $endDay = $endTime->copy()->startOfDay();

        while ($currentDay->lte($endDay)) {
            // Jendela istirahat siang: 12:00 - 13:00
            $break1Start = $currentDay->copy()->setTime(12, 0, 0);
            $break1End   = $currentDay->copy()->setTime(13, 0, 0);

            // Jendela istirahat sore: 18:00 - 19:00
            $break2Start = $currentDay->copy()->setTime(18, 0, 0);
            $break2End   = $currentDay->copy()->setTime(19, 0, 0);

            // Hitung menit overlap dengan istirahat siang
            $overlap1Start = $startTime->max($break1Start);
            $overlap1End   = $endTime->min($break1End);
            if ($overlap1Start->lt($overlap1End)) {
                $totalBreakMinutes += $overlap1Start->diffInMinutes($overlap1End);
            }

            // Hitung menit overlap dengan istirahat sore
            $overlap2Start = $startTime->max($break2Start);
            $overlap2End   = $endTime->min($break2End);
            if ($overlap2Start->lt($overlap2End)) {
                $totalBreakMinutes += $overlap2Start->diffInMinutes($overlap2End);
            }

            $currentDay->addDay();
        }

        return (int) max(0, $totalElapsedMinutes - $totalBreakMinutes);
    }

    /**
     * Check and trigger SLA Overdue Alerts:
     * Loading/unloading exceeding 2 hours (120 mins) excluding break times (12:00-13:00 & 18:00-19:00 WIB).
     * (Catatan: Truck duration > 7 jam dilaporkan via daily report setiap 07:00 pagi ke Dept Head dengan infografis gambar).
     */
    public function checkOverdueVehicles(): array
    {
        $now = Carbon::now();

        // Hanya berjalan pada jam operasional shift (07:00 - 23:59). Jam 00:00 - 06:59 dijeda.
        $currentHour = (int) $now->format('H');
        if ($currentHour < 7) {
            return [
                'status' => false,
                'alerts_sent' => 0,
                'message' => 'Di luar jam operasional shift (00:00 - 06:59). Monitoring SLA dijeda.',
                'checked_at' => $now->toDateTimeString()
            ];
        }

        // Exclude jam istirahat operasional: 12:00 - 13:00 WIB dan 18:00 - 19:00 WIB
        $timeStr = $now->format('H:i');
        if (($timeStr >= '12:00' && $timeStr < '13:00') || ($timeStr >= '18:00' && $timeStr < '19:00')) {
            return [
                'status' => false,
                'alerts_sent' => 0,
                'message' => "Sedang jam istirahat operasional ({$timeStr} WIB). Pengecekan alert overdue 2 jam dijeda.",
                'checked_at' => $now->toDateTimeString()
            ];
        }

        $alertsSent = 0;

        $activeTxs = VehicleTransaction::with(['vehicle', 'item', 'targetLocation', 'currentLocation'])
            ->whereNotIn('status', ['completed', 'timbangan_out'])
            ->whereNull('check_out_time')
            ->whereNull('timbangan_out_time')
            ->get();

        foreach ($activeTxs as $tx) {
            $area = 'WFG';
            if (str_contains($tx->status, 'wrm') || ($tx->targetLocation && $tx->targetLocation->s_loc === 'B006')) {
                $area = 'WRM';
            } elseif (str_contains($tx->status, 'wpm') || ($tx->targetLocation && $tx->targetLocation->s_loc === 'C001')) {
                $area = 'WPM';
            } elseif (str_contains($tx->status, 'smu')) {
                $area = 'SMU';
            } elseif (str_contains($tx->status, 'wfg')) {
                $area = 'WFG';
            }

            $today = $now->format('Y-m-d');

            // Alert Proses Bongkar/Muat > 2 Jam (120 Menit kerja efektif, di luar jam istirahat)
            // Pengecualian: tidak kirim alert WA otomatis jika hasil sampling QC Rejected
            if ($tx->unloading_status === 'process' && !empty($tx->start_loading_time) && strtolower(trim($tx->qc_status ?? '')) !== 'rejected') {
                $startTime = Carbon::parse($tx->start_loading_time);
                $diffMinutes = $this->calculateEffectiveLoadingMinutes($startTime, $now);

                if ($diffMinutes >= 120) {
                    $cacheKey = "alert_overdue_loading_2h_{$tx->id}_{$today}";
                    $alreadySentToday = Cache::has($cacheKey) ||
                        (!empty($tx->last_loading_alert_at) && Carbon::parse($tx->last_loading_alert_at)->isToday());

                    if (!$alreadySentToday) {
                        // Kunci status alert di Cache & DB sebelum kirim pesan untuk mencegah race condition
                        Cache::put($cacheKey, $now->toDateTimeString(), now()->endOfDay());
                        try {
                            $tx->update(['last_loading_alert_at' => $now]);
                        } catch (\Throwable $th) {
                            Log::warning("[VehicleTracking] Kolom last_loading_alert_at belum ada di DB. Harap jalankan migrasi: " . $th->getMessage());
                        }

                        $this->sendOverdueLoadingAlert($tx, $area, $diffMinutes, $startTime);
                        $alertsSent++;
                    }
                }
            }
        }

        return [
            'status' => true,
            'alerts_sent' => $alertsSent,
            'checked_at' => $now->toDateTimeString()
        ];
    }

    /**
     * Tampilan Antrian Kendaraan & Loading Dock untuk Supir & TV Monitor.
     * Dapat diakses secara publik (di pos satpam / TV display / supir via QR code).
     */
    public function queueDisplayIndex(Request $request)
    {
        $area = strtolower($request->get('area', 'wfg'));
        if (!in_array($area, ['wfg', 'wrm'])) {
            $area = 'wfg';
        }

        return view('vehicle.monitoring.queue_display', compact('area'));
    }

    /**
     * API Real-time Data untuk Display Antrian Supir & TV Monitor.
     * Mengembalikan data ketersediaan slot dock, truk aktif proses, dan antrian standby.
     */
    public function queueDisplayData(Request $request)
    {
        // Auto-sync harian dijalankan oleh scheduler pukul 07:30 WIB (atau via tombol Sync Antrian manual)

        $area = strtolower($request->get('area', 'wfg'));
        $now = Carbon::now();

        if ($area === 'wfg') {
            // ========================================================
            // WFG & SMU (Finished Goods & SMU)
            // ========================================================
            $activeWfgTrucks = VehicleTransaction::with(['vehicle', 'item', 'targetLocation'])
                ->whereIn('status', ['wfg', 'smu'])
                ->where('unloading_status', 'process')
                ->whereNull('finish_loading_time')
                ->whereNull('check_out_time')
                ->whereNull('timbangan_out_time')
                ->orderBy('start_loading_time', 'asc')
                ->get();

            $activeSlipsheet = [];
            $activeCurah = [];
            $activeBongkaran = [];

            foreach ($activeWfgTrucks as $tx) {
                $cat = $this->resolveDockCategory($tx, $tx->status);
                $startTime = $tx->start_loading_time ? Carbon::parse($tx->start_loading_time) : null;
                $itemData = [
                    'id' => $tx->id,
                    'no_antrian' => $tx->no_antrian ?? '-',
                    'no_pol' => $tx->vehicle ? $tx->vehicle->no_pol : 'N/A',
                    'nama_driver' => $tx->nama_driver ?? '-',
                    'vendor' => $tx->vendor ?? '-',
                    'item_name' => $tx->item ? $tx->item->name : ($tx->jenis ?? '-'),
                    'jenis' => $tx->jenis ?? '-',
                    'status' => $tx->status,
                    'start_time' => $startTime ? $startTime->format('H:i') : '-',
                    'duration' => $startTime ? $startTime->diffForHumans(null, true) : '-',
                ];

                if ($cat === 'slipsheet') {
                    $activeSlipsheet[] = $itemData;
                } elseif ($cat === 'curah') {
                    $activeCurah[] = $itemData;
                } else {
                    $activeBongkaran[] = $itemData;
                }
            }

            // Fixed slots per dock quota
            $slotsSlipsheet = [];
            for ($i = 0; $i < 2; $i++) {
                $slotsSlipsheet[] = $activeSlipsheet[$i] ?? null;
            }

            $slotsCurah = [];
            for ($i = 0; $i < 4; $i++) {
                $slotsCurah[] = $activeCurah[$i] ?? null;
            }

            $slotsBongkaran = [];
            for ($i = 0; $i < 2; $i++) {
                $slotsBongkaran[] = $activeBongkaran[$i] ?? null;
            }

            // Antrian Menunggu (Standby Parkir / Dipanggil)
            $waitingWfg = VehicleTransaction::with(['vehicle', 'item', 'targetLocation'])
                ->whereIn('status', ['wfg', 'smu'])
                ->where(function ($q) {
                    $q->whereNull('unloading_status')
                        ->orWhereIn('unloading_status', ['pending', 'waiting', 'call', 'dipanggil']);
                })
                ->whereNull('start_loading_time')
                ->whereNull('finish_loading_time')
                ->whereNull('check_out_time')
                ->whereNull('timbangan_out_time')
                ->whereNull('follow_up_time')
                ->orderByRaw('CASE WHEN no_antrian IS NULL THEN 1 ELSE 0 END, COALESCE(DATE(check_in_time), DATE(queue_taken_time), DATE(created_at)) ASC, CAST(no_antrian AS UNSIGNED) ASC, COALESCE(queue_taken_time, check_in_time, created_at) ASC, check_in_time ASC')
                ->get();

            $queueSlipsheet = [];
            $queueCurah = [];
            $queueBongkaran = [];
            $callingList = [];

            foreach ($waitingWfg as $tx) {
                $cat = $this->resolveDockCategory($tx, $tx->status);
                $isOvernight = $tx->queue_taken_time ? $tx->queue_taken_time->lt(Carbon::today()) : ($tx->created_at ? $tx->created_at->lt(Carbon::today()) : false);
                $isCalled = !empty($tx->notif_prepare_at) && Carbon::parse($tx->notif_prepare_at)->diffInMinutes($now) <= 30;

                $queueItem = [
                    'id' => $tx->id,
                    'no_antrian' => $tx->no_antrian ?? '-',
                    'no_pol' => $tx->vehicle ? $tx->vehicle->no_pol : 'N/A',
                    'nama_driver' => $tx->nama_driver ?? '-',
                    'vendor' => $tx->vendor ?? '-',
                    'item_name' => $tx->item ? $tx->item->name : ($tx->jenis ?? '-'),
                    'jenis' => $tx->jenis ?? '-',
                    'category' => $cat,
                    'category_label' => match ($cat) {
                        'slipsheet' => 'Slipsheet',
                        'curah' => 'Curah',
                        default => 'Bongkaran / SMU',
                    },
                    'is_overnight' => $isOvernight,
                    'is_called' => $isCalled,
                    'called_at' => $tx->notif_prepare_at ? Carbon::parse($tx->notif_prepare_at)->format('H:i') : null,
                    'called_minutes' => $tx->notif_prepare_at ? (int) Carbon::parse($tx->notif_prepare_at)->diffInMinutes($now, true) : null,
                    'queue_time' => $tx->queue_taken_time ? Carbon::parse($tx->queue_taken_time)->format('H:i') : ($tx->check_in_time ? Carbon::parse($tx->check_in_time)->format('H:i') : '-'),
                ];

                if ($isCalled) {
                    $callingList[] = $queueItem;
                }

                if ($cat === 'slipsheet') {
                    $queueSlipsheet[] = $queueItem;
                } elseif ($cat === 'curah') {
                    $queueCurah[] = $queueItem;
                } else {
                    $queueBongkaran[] = $queueItem;
                }
            }

            return response()->json([
                'status' => true,
                'area' => 'wfg',
                'server_time' => $now->format('H:i:s'),
                'server_date' => $now->translatedFormat('l, d F Y'),
                'docks' => [
                    'slipsheet' => [
                        'label' => 'Dock Slipsheet',
                        'quota' => 2,
                        'occupied' => count($activeSlipsheet),
                        'available' => max(0, 2 - count($activeSlipsheet)),
                        'slots' => $slotsSlipsheet,
                        'queue_count' => count($queueSlipsheet),
                        'queue' => $queueSlipsheet,
                    ],
                    'curah' => [
                        'label' => 'Dock Curah',
                        'quota' => 4,
                        'occupied' => count($activeCurah),
                        'available' => max(0, 4 - count($activeCurah)),
                        'slots' => $slotsCurah,
                        'queue_count' => count($queueCurah),
                        'queue' => $queueCurah,
                    ],
                    'bongkaran' => [
                        'label' => 'Dock Bongkaran & SMU',
                        'quota' => 2,
                        'occupied' => count($activeBongkaran),
                        'available' => max(0, 2 - count($activeBongkaran)),
                        'slots' => $slotsBongkaran,
                        'queue_count' => count($queueBongkaran),
                        'queue' => $queueBongkaran,
                    ],
                ],
                'calling' => $callingList,
                'all_queue' => $waitingWfg->map(function ($tx) use ($now) {
                    $cat = $this->resolveDockCategory($tx, $tx->status);
                    $isOvernight = $tx->queue_taken_time ? $tx->queue_taken_time->lt(Carbon::today()) : ($tx->created_at ? $tx->created_at->lt(Carbon::today()) : false);
                    $isCalled = !empty($tx->notif_prepare_at) && Carbon::parse($tx->notif_prepare_at)->diffInMinutes($now) <= 30;

                    return [
                        'id' => $tx->id,
                        'no_antrian' => $tx->no_antrian ?? '-',
                        'no_pol' => $tx->vehicle ? $tx->vehicle->no_pol : 'N/A',
                        'nama_driver' => $tx->nama_driver ?? '-',
                        'vendor' => $tx->vendor ?? '-',
                        'item_name' => $tx->item ? $tx->item->name : ($tx->jenis ?? '-'),
                        'jenis' => $tx->jenis ?? '-',
                        'category' => $cat,
                        'category_label' => match ($cat) {
                            'slipsheet' => 'Slipsheet',
                            'curah' => 'Curah',
                            default => 'Bongkaran / SMU',
                        },
                        'is_overnight' => $isOvernight,
                        'is_called' => $isCalled,
                        'called_at' => $tx->notif_prepare_at ? Carbon::parse($tx->notif_prepare_at)->format('H:i') : null,
                        'called_minutes' => $tx->notif_prepare_at ? (int) Carbon::parse($tx->notif_prepare_at)->diffInMinutes($now, true) : null,
                        'queue_time' => $tx->queue_taken_time ? Carbon::parse($tx->queue_taken_time)->format('H:i') : ($tx->check_in_time ? Carbon::parse($tx->check_in_time)->format('H:i') : '-'),
                    ];
                }),
                'total_waiting' => count($waitingWfg),
                'total_in_dock' => count($activeWfgTrucks),
            ]);
        } else {
            // ========================================================
            // WRM & WPM (Bahan Baku & Kemasan)
            // ========================================================
            // 1. WRM Area
            $activeWrm = VehicleTransaction::with(['vehicle', 'item', 'targetLocation'])
                ->where(function ($q) {
                    $q->where('status', 'wrm_bongkar')
                        ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'B006'));
                })
                ->where('unloading_status', 'process')
                ->whereNull('finish_loading_time')
                ->whereNull('check_out_time')
                ->whereNull('timbangan_out_time')
                ->orderBy('start_loading_time', 'asc')
                ->get()
                ->map(function ($tx) {
                    $startTime = $tx->start_loading_time ? Carbon::parse($tx->start_loading_time) : null;
                    return [
                        'id' => $tx->id,
                        'no_antrian' => $tx->no_antrian ?? '-',
                        'no_pol' => $tx->vehicle ? $tx->vehicle->no_pol : 'N/A',
                        'nama_driver' => $tx->nama_driver ?? '-',
                        'vendor' => $tx->vendor ?? '-',
                        'item_name' => $tx->item ? $tx->item->name : ($tx->jenis ?? '-'),
                        'jenis' => $tx->jenis ?? 'Bongkar',
                        'start_time' => $startTime ? $startTime->format('H:i') : '-',
                        'duration' => $startTime ? $startTime->diffForHumans(null, true) : '-',
                    ];
                });

            $waitingWrm = VehicleTransaction::with(['vehicle', 'item', 'targetLocation'])
                ->where(function ($q) {
                    $q->where('status', 'wrm_bongkar')
                        ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'B006'));
                })
                ->where(function ($q) {
                    $q->whereNull('unloading_status')
                        ->orWhereIn('unloading_status', ['pending', 'waiting', 'call', 'dipanggil']);
                })
                ->whereNull('start_loading_time')
                ->whereNull('finish_loading_time')
                ->whereNull('check_out_time')
                ->whereNull('timbangan_out_time')
                ->whereNull('follow_up_time')
                ->orderBy('check_in_time', 'asc')
                ->get()
                ->map(function ($tx) use ($now) {
                    $isOvernight = $tx->check_in_time ? Carbon::parse($tx->check_in_time)->lt(Carbon::today()) : false;
                    $isCalled = !empty($tx->notif_prepare_at) && Carbon::parse($tx->notif_prepare_at)->diffInMinutes($now) <= 30;
                    return [
                        'id' => $tx->id,
                        'area' => 'WRM',
                        'no_antrian' => $tx->no_antrian ?? '-',
                        'no_pol' => $tx->vehicle ? $tx->vehicle->no_pol : 'N/A',
                        'nama_driver' => $tx->nama_driver ?? '-',
                        'vendor' => $tx->vendor ?? '-',
                        'item_name' => $tx->item ? $tx->item->name : ($tx->jenis ?? '-'),
                        'jenis' => $tx->jenis ?? 'Bongkar',
                        'is_overnight' => $isOvernight,
                        'is_called' => $isCalled,
                        'called_at' => $tx->notif_prepare_at ? Carbon::parse($tx->notif_prepare_at)->format('H:i') : null,
                        'called_minutes' => $tx->notif_prepare_at ? (int) Carbon::parse($tx->notif_prepare_at)->diffInMinutes($now, true) : null,
                        'queue_time' => $tx->check_in_time ? Carbon::parse($tx->check_in_time)->format('H:i') : '-',
                    ];
                });

            // 2. WPM Area
            $activeWpm = VehicleTransaction::with(['vehicle', 'item', 'targetLocation'])
                ->where(function ($q) {
                    $q->where('status', 'wpm')
                        ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'C001'));
                })
                ->where('unloading_status', 'process')
                ->whereNull('finish_loading_time')
                ->whereNull('check_out_time')
                ->whereNull('timbangan_out_time')
                ->orderBy('start_loading_time', 'asc')
                ->get()
                ->map(function ($tx) {
                    $startTime = $tx->start_loading_time ? Carbon::parse($tx->start_loading_time) : null;
                    return [
                        'id' => $tx->id,
                        'no_antrian' => $tx->no_antrian ?? '-',
                        'no_pol' => $tx->vehicle ? $tx->vehicle->no_pol : 'N/A',
                        'nama_driver' => $tx->nama_driver ?? '-',
                        'vendor' => $tx->vendor ?? '-',
                        'item_name' => $tx->item ? $tx->item->name : ($tx->jenis ?? '-'),
                        'jenis' => $tx->jenis ?? 'Muat',
                        'start_time' => $startTime ? $startTime->format('H:i') : '-',
                        'duration' => $startTime ? $startTime->diffForHumans(null, true) : '-',
                    ];
                });

            $waitingWpm = VehicleTransaction::with(['vehicle', 'item', 'targetLocation'])
                ->where(function ($q) {
                    $q->where('status', 'wpm')
                        ->orWhereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'C001'));
                })
                ->where(function ($q) {
                    $q->whereNull('unloading_status')
                        ->orWhereIn('unloading_status', ['pending', 'waiting', 'call', 'dipanggil']);
                })
                ->whereNull('start_loading_time')
                ->whereNull('finish_loading_time')
                ->whereNull('check_out_time')
                ->whereNull('timbangan_out_time')
                ->whereNull('follow_up_time')
                ->orderBy('check_in_time', 'asc')
                ->get()
                ->map(function ($tx) use ($now) {
                    $isOvernight = $tx->check_in_time ? Carbon::parse($tx->check_in_time)->lt(Carbon::today()) : false;
                    $isCalled = !empty($tx->notif_prepare_at) && Carbon::parse($tx->notif_prepare_at)->diffInMinutes($now) <= 30;
                    return [
                        'id' => $tx->id,
                        'area' => 'WPM',
                        'no_antrian' => $tx->no_antrian ?? '-',
                        'no_pol' => $tx->vehicle ? $tx->vehicle->no_pol : 'N/A',
                        'nama_driver' => $tx->nama_driver ?? '-',
                        'vendor' => $tx->vendor ?? '-',
                        'item_name' => $tx->item ? $tx->item->name : ($tx->jenis ?? '-'),
                        'jenis' => $tx->jenis ?? 'Muat',
                        'is_overnight' => $isOvernight,
                        'is_called' => $isCalled,
                        'called_at' => $tx->notif_prepare_at ? Carbon::parse($tx->notif_prepare_at)->format('H:i') : null,
                        'called_minutes' => $tx->notif_prepare_at ? (int) Carbon::parse($tx->notif_prepare_at)->diffInMinutes($now, true) : null,
                        'queue_time' => $tx->check_in_time ? Carbon::parse($tx->check_in_time)->format('H:i') : '-',
                    ];
                });

            // 3. QC Lab Area
            $qcTransactions = VehicleTransaction::with(['vehicle', 'item'])
                ->whereIn('qc_status', ['waiting_dokumen', 'waiting_sampling', 'on_check'])
                ->orderByRaw('CASE WHEN no_antrian IS NULL THEN 1 ELSE 0 END, COALESCE(DATE(check_in_time), DATE(queue_taken_time), DATE(created_at)) ASC, CAST(no_antrian AS UNSIGNED) ASC, COALESCE(queue_taken_time, check_in_time, created_at) ASC, check_in_time ASC')
                ->get();

            $activeQc = $qcTransactions->filter(function ($tx) {
                return $tx->qc_status === 'on_check' || !empty($tx->start_sampling_time);
            })->values()->map(function ($tx) {
                $startTime = $tx->start_sampling_time ? Carbon::parse($tx->start_sampling_time) : null;
                return [
                    'id' => $tx->id,
                    'no_antrian' => $tx->no_antrian ?? '-',
                    'no_pol' => $tx->vehicle ? $tx->vehicle->no_pol : 'N/A',
                    'nama_driver' => $tx->nama_driver ?? '-',
                    'vendor' => $tx->vendor ?? '-',
                    'item_name' => $tx->item ? $tx->item->name : '-',
                    'qc_status' => 'Sedang Sampling',
                    'start_time' => $startTime ? $startTime->format('H:i') : '-',
                    'duration' => $startTime ? $startTime->diffForHumans(null, true) : '-',
                ];
            });

            $waitingQc = $qcTransactions->filter(function ($tx) {
                return $tx->qc_status !== 'on_check' && empty($tx->start_sampling_time);
            })->values()->map(function ($tx) {
                return [
                    'id' => $tx->id,
                    'no_antrian' => $tx->no_antrian ?? '-',
                    'no_pol' => $tx->vehicle ? $tx->vehicle->no_pol : 'N/A',
                    'nama_driver' => $tx->nama_driver ?? '-',
                    'vendor' => $tx->vendor ?? '-',
                    'item_name' => $tx->item ? $tx->item->name : '-',
                    'qc_status' => $tx->qc_status === 'waiting_dokumen' ? 'Tunggu Dokumen' : 'Tunggu Sampling',
                    'queue_time' => $tx->queue_taken_time ? Carbon::parse($tx->queue_taken_time)->format('H:i') : ($tx->check_in_time ? Carbon::parse($tx->check_in_time)->format('H:i') : '-'),
                ];
            });

            $callingWrmWpm = array_values(array_merge(
                $waitingWrm->where('is_called', true)->all(),
                $waitingWpm->where('is_called', true)->all()
            ));

            return response()->json([
                'status' => true,
                'area' => 'wrm',
                'server_time' => $now->format('H:i:s'),
                'server_date' => $now->translatedFormat('l, d F Y'),
                'wrm' => [
                    'active' => $activeWrm,
                    'queue' => $waitingWrm,
                    'active_count' => count($activeWrm),
                    'queue_count' => count($waitingWrm),
                ],
                'wpm' => [
                    'active' => $activeWpm,
                    'queue' => $waitingWpm,
                    'active_count' => count($activeWpm),
                    'queue_count' => count($waitingWpm),
                ],
                'qc' => [
                    'active' => $activeQc,
                    'queue' => $waitingQc,
                    'active_count' => count($activeQc),
                    'queue_count' => count($waitingQc),
                ],
                'calling' => $callingWrmWpm,
                'total_waiting' => count($waitingWrm) + count($waitingWpm),
                'total_in_dock' => count($activeWrm) + count($activeWpm),
            ]);
        }
    }
}
