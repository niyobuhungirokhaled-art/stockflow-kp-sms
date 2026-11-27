<?php

namespace App\Services\StockFlowKP;

use App\Models\Permission;

class PermissionService
{
    public function getAll()
    {
        return Permission::orderBy('module')
            ->orderBy('label')
            ->get();
    }

    public function getActive()
    {
        return Permission::where('is_active', true)
            ->orderBy('module')
            ->orderBy('label')
            ->get();
    }

    public function create(array $data): Permission
    {
        return Permission::create($data);
    }

    public function update(Permission $permission, array $data): Permission
    {
        $permission->update($data);
        return $permission->fresh();
    }

    public function delete(Permission $permission): bool
    {
        return $permission->delete();
    }

    public function grouped()
    {
        return Permission::where('is_active', true)
            ->orderBy('module')
            ->orderBy('label')
            ->get()
            ->groupBy('module');
    }
}
