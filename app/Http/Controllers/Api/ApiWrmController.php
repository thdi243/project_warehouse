<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiWrmController extends Controller
{
    /**
     * Get Stock On Hand WRM Inventory (khusus Gula Tebu, Gula Kelapa, & Gula Kelapa Grade B).
     */
    public function getStockOnHand(Request $request)
    {
        try {
            $query = DB::table('wrm_stock_on_hand as soh')
                ->join('wrm_master_barang as br', 'soh.barang_id', '=', 'br.id')
                ->select([
                    'br.mid',
                    'br.nama_barang as nama',
                    'soh.group',
                    'soh.qty',
                    'soh.no_spb as spb',
                    'soh.supplier',
                    'soh.status',
                ])
                ->where(function ($q) {
                    $q->whereIn('br.mid', ['20000860', '20000812', '20001270'])
                        ->orWhereIn(DB::raw('UPPER(TRIM(br.nama_barang))'), [
                            'GULA TEBU',
                            'GULA KELAPA',
                            'GULA KELAPA GRADE B',
                            'GULA KELAPA B',
                        ]);
                });

            if ($request->filled('status')) {
                $query->where('soh.status', strtoupper(trim((string) $request->input('status'))));
            } else {
                $query->whereNotIn('soh.status', ['ISSUED', 'RESERVED', 'BA WAITING']);
            }

            if ($request->filled('mid')) {
                $query->where('br.mid', trim((string) $request->input('mid')));
            }

            if ($request->filled('group')) {
                $query->where('soh.group', 'like', '%' . trim((string) $request->input('group')) . '%');
            }

            if ($request->filled('spb')) {
                $query->where('soh.no_spb', 'like', '%' . trim((string) $request->input('spb')) . '%');
            }

            if ($request->filled('supplier')) {
                $query->where('soh.supplier', 'like', '%' . trim((string) $request->input('supplier')) . '%');
            }

            if ($request->filled('search')) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('br.mid', 'like', "%{$search}%")
                        ->orWhere('br.nama_barang', 'like', "%{$search}%")
                        ->orWhere('soh.group', 'like', "%{$search}%")
                        ->orWhere('soh.no_spb', 'like', "%{$search}%")
                        ->orWhere('soh.supplier', 'like', "%{$search}%");
                });
            }

            $query->orderBy('br.nama_barang')->orderBy('soh.no_spb')->orderBy('soh.id');

            $perPage = (int) $request->input('per_page', 0);
            if ($perPage > 0) {
                $paginated = $query->paginate($perPage);
                $paginated->getCollection()->transform(function ($item) {
                    $item->qty = (float) $item->qty;
                    return $item;
                });

                return response()->json([
                    'success' => true,
                    'message' => 'Data Stock On Hand WRM berhasil diambil.',
                    'data'    => $paginated,
                ], 200);
            }

            $rows = $query->get()->map(function ($item) {
                $item->qty = (float) $item->qty;
                return $item;
            });

            return response()->json([
                'success' => true,
                'message' => 'Data Stock On Hand WRM berhasil diambil.',
                'total'   => $rows->count(),
                'data'    => $rows,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data Stock On Hand WRM.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
