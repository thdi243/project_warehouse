<?php

namespace App\Http\Controllers\Admin;

use App\Models\Permission\Permission;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;

class PermissionController extends Controller
{
    public function index()
    {
        $defaultSections = [
            'warehouse_raw_material',
            'warehouse_finish_goods',
            'warehouse_sparepart',
            'warehouse_co_product',
            'warehouse_packaging_material',
        ];

        $dbSections = Permission::whereNotNull('section')
            ->where('section', '!=', '')
            ->distinct()
            ->orderBy('section')
            ->pluck('section')
            ->toArray();

        $sections = collect(array_merge($defaultSections, $dbSections))
            ->unique()
            ->values();

        return view('admin.permissions', compact('sections'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|unique:permissions,name|max:100',
            'section'     => 'nullable|max:100',
            'description' => 'nullable|max:255',
        ]);

        Permission::create($request->only('name', 'section', 'description'));

        return response()->json([
            'status' => 'success',
            'message' => 'Permission berhasil ditambahkan!'
        ]);
    }

    public function data(Request $request)
    {
        $perPage = max(10, min(100, (int) $request->input('per_page', 15)));
        $page = $request->input('page', 1);
        $search = $request->input('search');
        $section = $request->input('section');

        $query = Permission::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('section', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        if ($section === '__empty__') {
            $query->where(function ($q) {
                $q->whereNull('section')->orWhere('section', '');
            });
        } elseif (!empty($section)) {
            $query->where('section', $section);
        }

        $permissions = $query->latest()->paginate($perPage, ['*'], 'page', $page)->withQueryString();

        return response()->json([
            'data' => $permissions->items(),
            'current_page' => $permissions->currentPage(),
            'last_page' => $permissions->lastPage(),
            'per_page' => $permissions->perPage(),
            'total' => $permissions->total(),
            'links' => $permissions->links('pagination::bootstrap-5')->toHtml(),
        ]);
    }

    public function edit($id)
    {
        $permission = Permission::findOrFail($id);

        return response()->json($permission);
    }

    public function update(Request $request, Permission $permission)
    {
        $request->validate([
            'name'        => 'required|max:100|unique:permissions,name,' . $permission->id,
            'section'     => 'nullable|max:100',
            'description' => 'nullable|max:255',
        ]);

        $permission->update($request->only('name', 'section', 'description'));

        return response()->json([
            'status' => 'success',
            'message' => 'Permission diperbarui!'
        ]);
    }

    public function destroy(Permission $permission)
    {
        $permission->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Permission dihapus!'
        ]);
    }
}
