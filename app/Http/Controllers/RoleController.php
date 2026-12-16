<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleRequest;
use App\Services\DeviceDetectorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('permissoes.gerir');

        $search = $request->input('search');

        $roles = Role::query()
            ->withCount('users')
            ->when($search, fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'users_count' => (int) $role->getAttribute('users_count'),
                'is_active' => (bool) $role->getAttribute('is_active'),
            ]);

        return Inertia::render('roles/Index', [
            'roles' => $roles,
            'filters' => $request->only('search'),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('permissoes.gerir');

        return Inertia::render('roles/Form', [
            'groupedPermissions' => $this->obterPermissoesAgrupadas(),
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        Gate::authorize('permissoes.gerir');

        $role = DB::transaction(function () use ($request): Role {
            $role = new Role();
            $role->name = (string) $request->validated('name');
            $role->guard_name = 'web';
            $role->setAttribute('is_active', $request->boolean('is_active'));
            $role->save();

            $role->syncPermissions($request->validated('permissions') ?? []);

            return $role;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->registarAuditoria($request, $role, 'Criar');

        return redirect()->route('roles.index');
    }

    public function edit(Role $role): Response
    {
        Gate::authorize('permissoes.gerir');

        return Inertia::render('roles/Form', [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'is_active' => (bool) $role->getAttribute('is_active'),
                'permissions' => $role->permissions->pluck('name')->values()->all(),
            ],
            'groupedPermissions' => $this->obterPermissoesAgrupadas(),
        ]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        Gate::authorize('permissoes.gerir');

        if ($role->name === 'administrador' && !$request->boolean('is_active')) {
            abort(422, 'Não é possível desativar o grupo administrador.');
        }

        DB::transaction(function () use ($request, $role): void {
            $role->name = $role->name === 'administrador'
                ? 'administrador'
                : (string) $request->validated('name');
            $role->setAttribute('is_active', $request->boolean('is_active'));
            $role->save();

            $role->syncPermissions($request->validated('permissions') ?? []);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->registarAuditoria($request, $role, 'Atualizar');

        return redirect()->route('roles.index');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('permissoes.gerir');

        if ($role->name === 'administrador') {
            abort(422, 'Não é possível eliminar o grupo administrador.');
        }

        if ($role->users()->exists()) {
            abort(422, 'Não é possível eliminar um grupo de permissões com utilizadores associados.');
        }

        $this->registarAuditoria($request, $role, 'Eliminar');
        $role->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back();
    }

    private function obterPermissoesAgrupadas(): array
    {
        $permissions = Permission::orderBy('name')->get(['id', 'name']);
        $grouped = [];

        foreach ($permissions as $permission) {
            $parts = explode('.', $permission->name, 2);
            $module = $parts[0];
            $action = $parts[1] ?? $permission->name;

            $grouped[$module][] = [
                'id' => $permission->id,
                'name' => $permission->name,
                'action' => $action,
            ];
        }

        return $grouped;
    }

    private function registarAuditoria(Request $request, Role $role, string $acao): void
    {
        activity('Permissões')
            ->causedBy($request->user())
            ->performedOn($role)
            ->withProperties([
                'role_name' => $role->name,
                'is_active' => (bool) $role->getAttribute('is_active'),
                'ip' => $request->ip() ?? '127.0.0.1',
                'device' => app(DeviceDetectorService::class)->detectar($request->userAgent()),
            ])
            ->log($acao);
    }
}