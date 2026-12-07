<?php

namespace Modules\AdminModule\app\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\AdminModule\app\Http\Requests\RoleRequest;
use Modules\AdminModule\app\Services\RoleService;
use Yajra\DataTables\Facades\DataTables;

// super-admin: roles + their permissions (checkboxes); create / edit in the popup, JSON answers (custom.js)
class RoleAdminModuleController extends Controller
{
    private $roleService;

    public function __construct(RoleService $roleService)
    {
        $this->roleService = $roleService;
    }

    public function index()
    {
        return view('adminmodule::admin.roles.index');
    }

    public function data(Request $request)
    {
        return $this->table(['search' => $request->input('search.value')])->toJson();
    }

    private function table(array $filters, $id = null)
    {
        $query = $this->roleService->listQuery();
        if ($id) {
            $query->whereKey($id);
        }
        $search = trim((string) ($filters['search'] ?? ''));
        $permissions = $this->roleService->permissionOptions();

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($search) {
                if ($search !== '') {
                    $query->where('name', 'like', "%{$search}%");
                }
            })
            ->setRowId(fn ($role) => 'row-' . $role->id)
            ->editColumn('name', fn ($role) => e($this->roleService->label($role->name)))
            ->addColumn('permissions_html', fn ($role) => view('adminmodule::admin.roles.partials.row-permissions', [
                'role' => $role, 'fixed' => $this->roleService->isFixed($role), 'labels' => $permissions,
            ])->render())
            ->addColumn('actions', fn ($role) => view('adminmodule::admin.roles.partials.row-actions', [
                'role' => $role, 'fixed' => $this->roleService->isFixed($role),
            ])->render())
            ->rawColumns(['permissions_html', 'actions'])
            ->only(['DT_RowId', 'name', 'permissions_html', 'users_count', 'actions']);
    }

    private function row(Request $request, $id)
    {
        return $this->table((array) $request->input('list', []), $id)->toArray()['data'][0] ?? null;
    }

    public function create()
    {
        $permissions = $this->roleService->permissionOptions();

        return view('adminmodule::admin.roles.create', compact('permissions'));
    }

    public function store(RoleRequest $request)
    {
        $this->roleService->create($request->validated());

        return response()->json([
            'message' => __('adminmodule::roles.created'),
            'reload' => true,
            'redirect' => route('admin.roles.index'),
        ]);
    }

    public function edit($id)
    {
        $role = $this->roleService->findOne($id);
        abort_if($this->roleService->isFixed($role), 403);
        $permissions = $this->roleService->permissionOptions();

        return view('adminmodule::admin.roles.edit', compact('role', 'permissions'));
    }

    public function update(RoleRequest $request, $id)
    {
        if ($error = $this->roleService->update($id, $request->validated())) {
            return response()->json(['message' => $error], 422);
        }

        return response()->json([
            'message' => __('adminmodule::roles.updated'),
            'row' => $this->row($request, $id),
            'redirect' => route('admin.roles.index'),
        ]);
    }

    public function destroy($id)
    {
        if ($error = $this->roleService->deleteOne($id)) {
            return response()->json(['message' => $error], 422);
        }

        return response()->json([
            'message' => __('adminmodule::roles.deleted'),
            'row' => null,
            'redirect' => route('admin.roles.index'),
        ]);
    }
}
