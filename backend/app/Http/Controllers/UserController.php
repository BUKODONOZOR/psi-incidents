<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermissionTo('users.view', 'web'),
            403, 'No tienes permiso para ver usuarios.');

        $users = User::with(['roles', 'permissions'])->orderBy('name')->get();
        return UserResource::collection($users);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasPermissionTo('users.create', 'web'),
            403, 'No tienes permiso para crear usuarios.');

        $data = $request->validate([
            'name'     => 'required|string|max:120',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role'     => ['required', Rule::in(['admin', 'agent', 'user'])],
        ]);

        $user = User::create([
            'name'              => $data['name'],
            'email'             => $data['email'],
            'password'          => Hash::make($data['password']),
            'email_verified_at' => now(),
        ]);
        $user->syncRoles([$data['role']]);
        $user->load('roles', 'permissions');

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function show(Request $request, User $user)
    {
        abort_unless($request->user()->hasPermissionTo('users.view', 'web'),
            403, 'No tienes permiso para ver usuarios.');

        return new UserResource($user->load('roles', 'permissions'));
    }

    public function update(Request $request, User $user)
    {
        abort_unless($request->user()->hasPermissionTo('users.update', 'web'),
            403, 'No tienes permiso para editar usuarios.');

        $data = $request->validate([
            'name'     => 'sometimes|string|max:120',
            'email'    => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'sometimes|nullable|string|min:6',
            'role'     => ['sometimes', Rule::in(['admin', 'agent', 'user'])],
        ]);

        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        if (isset($data['name']))  $user->name  = $data['name'];
        if (isset($data['email'])) $user->email = $data['email'];
        $user->save();

        if (isset($data['role'])) {
            $user->syncRoles([$data['role']]);
        }
        $user->load('roles', 'permissions');

        return new UserResource($user);
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($request->user()->hasPermissionTo('users.delete', 'web'),
            403, 'No tienes permiso para eliminar usuarios.');

        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'No puedes eliminar tu propia cuenta.'
            ], 422);
        }

        $user->delete();
        return response()->json(['message' => 'Usuario eliminado']);
    }

    public function assignable(Request $request)
    {
        $users = User::role(['agent', 'admin'])->orderBy('name')->get(['id', 'name', 'email']);
        return response()->json($users);
    }

    /**
     * Lista todos los permisos disponibles para asignación granular.
     */
    public function permissions(Request $request)
    {
        abort_unless($request->user()->hasPermissionTo('users.view', 'web'),
            403, 'No tienes permiso para ver permisos.');

        $perms = Permission::orderBy('name')->get(['id', 'name'])
            ->groupBy(fn($p) => explode('.', $p->name)[0]);
        return response()->json($perms);
    }

    /**
     * Lista los roles disponibles (con sus permisos).
     */
    public function roles(Request $request)
    {
        abort_unless($request->user()->hasPermissionTo('users.view', 'web'),
            403, 'No tienes permiso para ver roles.');

        $roles = Role::with('permissions:id,name')->orderBy('name')->get();
        return response()->json($roles->map(fn($r) => [
            'id'          => $r->id,
            'name'        => $r->name,
            'permissions' => $r->permissions->pluck('name'),
        ]));
    }

    /**
     * Sincroniza los permisos directos de un usuario (granular, en caliente).
     */
    public function syncPermissions(Request $request, User $user)
    {
        abort_unless($request->user()->hasPermissionTo('users.manage_permissions', 'web'),
            403, 'No tienes permiso para gestionar permisos.');

        $data = $request->validate([
            'permissions'   => 'array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        $user->syncPermissions($data['permissions'] ?? []);
        $user->load('roles', 'permissions');

        // Limpiar caché de permisos para que aplique inmediato
        app()['cache']->forget(config('permission.cache.key'));

        return new UserResource($user);
    }
}
