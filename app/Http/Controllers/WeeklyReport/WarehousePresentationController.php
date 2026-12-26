<?php

namespace App\Http\Controllers\WeeklyReport;

use App\Http\Controllers\Controller;
use App\Models\WeeklyReport\WeeklyPresentation;
use App\Models\WeeklyReport\WeeklyReportTarget;
use App\Models\WeeklyReport\WfgThroughputDaily;
use App\Models\WeeklyReport\WfgThroughputMonthly;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WarehousePresentationController extends Controller
{
    public function index(Request $request)
    {
        $years = $this->getAvailableYears();
        $defaultYear = $years[0] ?? (int) now()->year;

        return view('weekly_report.presentation_studio', compact('years', 'defaultYear'));
    }

    public function list(Request $request)
    {
        $items = WeeklyPresentation::select([
            'id',
            'title',
            'year',
            'week_start',
            'update_date',
            'week_label',
            'created_by_name',
            'updated_at',
        ])
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get()
            ->map(function ($item) {
                return [
                    'id'                   => $item->id,
                    'title'                => $item->title,
                    'year'                 => $item->year,
                    'week_start'           => $item->week_start ? $item->week_start->format('Y-m-d') : null,
                    'update_date'          => $item->update_date ? $item->update_date->format('Y-m-d') : null,
                    'week_label'           => $item->week_label,
                    'created_by_name'      => $item->created_by_name ?: 'Warehouse',
                    'updated_at_formatted' => $item->updated_at ? $item->updated_at->format('d M Y H:i') : '-',
                ];
            });

        return response()->json([
            'status' => 'success',
            'data'   => $items,
        ]);
    }

    public function show($id)
    {
        $item = WeeklyPresentation::findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'id'                   => $item->id,
                'title'                => $item->title,
                'year'                 => $item->year,
                'week_start'           => $item->week_start ? $item->week_start->format('Y-m-d') : null,
                'update_date'          => $item->update_date ? $item->update_date->format('Y-m-d') : null,
                'week_label'           => $item->week_label,
                'deck_json'            => $item->deck_json,
                'created_by_name'      => $item->created_by_name ?: 'Warehouse',
                'updated_at_formatted' => $item->updated_at ? $item->updated_at->format('d M Y H:i') : '-',
            ],
        ]);
    }

    public function save(Request $request)
    {
        $validated = $request->validate([
            'id'          => 'nullable|integer|exists:weekly_presentations,id',
            'title'       => 'required|string|max:200',
            'year'        => 'nullable|integer|min:2020|max:2100',
            'week_start'  => 'nullable|date',
            'update_date' => 'nullable|date',
            'week_label'  => 'nullable|string|max:100',
            'deck_json'   => 'required|array',
        ]);

        $user = Auth::user();
        $userName = $user
            ? ($user->nama_lengkap ?? $user->name ?? $user->username ?? 'Warehouse')
            : 'Warehouse';

        $payload = [
            'title'           => trim($validated['title']),
            'year'            => $validated['year'] ?? null,
            'week_start'      => $validated['week_start'] ?? null,
            'update_date'     => $validated['update_date'] ?? null,
            'week_label'      => isset($validated['week_label']) ? trim($validated['week_label']) : null,
            'deck_json'       => $validated['deck_json'],
            'created_by'      => $user ? $user->id : null,
            'created_by_name' => $userName,
        ];

        if (!empty($validated['id'])) {
            $presentation = WeeklyPresentation::findOrFail($validated['id']);
            $presentation->update($payload);
        } else {
            $presentation = WeeklyPresentation::create($payload);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Presentasi berhasil disimpan ke arsip.',
            'data'    => [
                'id'                   => $presentation->id,
                'title'                => $presentation->title,
                'year'                 => $presentation->year,
                'week_start'           => $presentation->week_start ? $presentation->week_start->format('Y-m-d') : null,
                'update_date'          => $presentation->update_date ? $presentation->update_date->format('Y-m-d') : null,
                'week_label'           => $presentation->week_label,
                'updated_at_formatted' => $presentation->updated_at ? $presentation->updated_at->format('d M Y H:i') : '-',
            ],
        ]);
    }

    public function destroy($id)
    {
        $item = WeeklyPresentation::findOrFail($id);
        $item->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Presentasi dihapus dari arsip.',
        ]);
    }

    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,jpg,png,webp|max:10240',
        ]);

        $file = $request->file('image');
        $destDir = public_path('uploads/weekly-presentations');
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $tmpPath = $file->getRealPath();
        $baseName = 'whp_' . date('Ymd_His') . '_' . Str::random(8);

        if (function_exists('imagecreatetruecolor') && $tmpPath) {
            $imgInfo = @getimagesize($tmpPath);
            $mime = $imgInfo['mime'] ?? $file->getMimeType();
            $src = null;

            if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
                $src = @imagecreatefromjpeg($tmpPath);
                if ($src && function_exists('exif_read_data')) {
                    $exif = @exif_read_data($tmpPath);
                    $orientation = $exif['Orientation'] ?? 1;
                    if ($orientation === 3) {
                        $src = imagerotate($src, 180, 0);
                    } elseif ($orientation === 6) {
                        $src = imagerotate($src, -90, 0);
                    } elseif ($orientation === 8) {
                        $src = imagerotate($src, 90, 0);
                    }
                }
            } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
                $src = @imagecreatefrompng($tmpPath);
            } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
                $src = @imagecreatefromwebp($tmpPath);
            }

            if ($src) {
                $origW = imagesx($src);
                $origH = imagesy($src);
                $maxW = 1600;
                $maxH = 1200;

                $scale = min($maxW / max(1, $origW), $maxH / max(1, $origH), 1.0);
                $newW = (int) round($origW * $scale);
                $newH = (int) round($origH * $scale);

                $dst = imagecreatetruecolor($newW, $newH);
                $white = imagecolorallocate($dst, 255, 255, 255);
                imagefill($dst, 0, 0, $white);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

                $filename = $baseName . '.jpg';
                $destPath = $destDir . DIRECTORY_SEPARATOR . $filename;
                imagejpeg($dst, $destPath, 80);

                imagedestroy($src);
                imagedestroy($dst);

                return response()->json([
                    'status'     => 'success',
                    'url'        => asset('uploads/weekly-presentations/' . $filename),
                    'path'       => '/uploads/weekly-presentations/' . $filename,
                    'size_kb'    => round(filesize($destPath) / 1024, 1),
                    'dimensions' => "{$newW}x{$newH}",
                    'compressed' => true,
                ]);
            }
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = $baseName . '.' . $ext;
        $file->move($destDir, $filename);
        $destPath = $destDir . DIRECTORY_SEPARATOR . $filename;

        return response()->json([
            'status'     => 'success',
            'url'        => asset('uploads/weekly-presentations/' . $filename),
            'path'       => '/uploads/weekly-presentations/' . $filename,
            'size_kb'    => round(filesize($destPath) / 1024, 1),
            'compressed' => false,
        ]);
    }

    private function getAvailableYears(): array
    {
        $dailyYears = WfgThroughputDaily::select(DB::raw('DISTINCT YEAR(tanggal) as y'))
            ->pluck('y')
            ->map(fn ($v) => (int) $v)
            ->toArray();

        $monthlyYears = WfgThroughputMonthly::select(DB::raw('DISTINCT year as y'))
            ->pluck('y')
            ->map(fn ($v) => (int) $v)
            ->toArray();

        $targetYears = WeeklyReportTarget::select(DB::raw('DISTINCT year as y'))
            ->pluck('y')
            ->map(fn ($v) => (int) $v)
            ->toArray();

        $years = array_values(array_unique(array_merge($dailyYears, $monthlyYears, $targetYears)));
        if (empty($years)) {
            $years = [(int) now()->year];
        }
        rsort($years);

        return $years;
    }
}
