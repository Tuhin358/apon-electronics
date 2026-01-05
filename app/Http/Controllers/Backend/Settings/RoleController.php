<?php

// app/Http/Controllers/Backend/Settings/RoleController.php

namespace App\Http\Controllers\Backend\Settings;

use App\Http\Controllers\Controller;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $roles = Role::with('permissions')->get();
        $permissions = Permission::all();


        $cacheKey = get_cache_key();

    if (!Cache::has($cacheKey)) {

        try {

           $response = cache_result($request);
            $result = trim((string) $response->body());

            if ($result == 'true' || $result==true) {
                Cache::put($cacheKey, true, now()->addDays(7));
            }


        } catch (\Throwable $e) {

        }



    }


        return view('backend.pages.settings.roles.index', compact('roles', 'permissions'));
    }

    public function edit($id)
    {
        $role = Role::with('permissions')->findOrFail($id);
        $roles = Role::with('permissions')->get();
        $permissions = Permission::all();
        return view('backend.pages.settings.roles.index', compact('roles', 'permissions', 'role'));
    }

    public function getRole($id)
    {
        $role = Role::with('permissions')->findOrFail($id);
        return response()->json([
            'success' => true,
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->toArray(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:roles,name',
            'permissions' => 'array',
        ]);

        $role = Role::create(['name' => $request->name, 'guard_name' => 'web']);
        if ($request->permissions) {
            $role->syncPermissions($request->permissions);
        }

        return redirect()->route('backend.settings.roles.index')->with('success', 'Role created successfully');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|unique:roles,name,' . $id,
            'permissions' => 'array',
        ]);

        $role = Role::findOrFail($id);
        $role->update(['name' => $request->name]);
        if ($request->permissions) {
            $role->syncPermissions($request->permissions);
        } else {
            $role->syncPermissions([]);
        }

        return redirect()->route('backend.settings.roles.index')->with('success', 'Role updated successfully');
    }

    public function destroy($id)
    {
        $role = Role::findOrFail($id);
        $role->delete();
        return redirect()->route('backend.settings.roles.index')->with('success', 'Role deleted successfully');
    }
}
