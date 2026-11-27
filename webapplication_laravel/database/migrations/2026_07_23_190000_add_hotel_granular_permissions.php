<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Permission;
use App\Models\Plan;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $permissions = [
            ['name' => 'manage_guests', 'label' => 'Manage Guests (Full)', 'module' => 'Hotel'],
            ['name' => 'manage_reservations', 'label' => 'Manage Reservations (Full)', 'module' => 'Hotel'],
            ['name' => 'manage_housekeeping', 'label' => 'Manage Housekeeping', 'module' => 'Hotel'],
            ['name' => 'manage_maintenance', 'label' => 'Manage Maintenance Requests', 'module' => 'Hotel'],

            ['name' => 'view_reservations', 'label' => 'View Reservations', 'module' => 'Hotel'],
            ['name' => 'create_reservations', 'label' => 'Create Reservations', 'module' => 'Hotel'],
            ['name' => 'edit_reservations', 'label' => 'Edit Reservations', 'module' => 'Hotel'],
            ['name' => 'delete_reservations', 'label' => 'Delete Reservations', 'module' => 'Hotel'],

            ['name' => 'view_checkins', 'label' => 'View Check-ins', 'module' => 'Hotel'],
            ['name' => 'create_checkins', 'label' => 'Create Check-ins', 'module' => 'Hotel'],
            ['name' => 'edit_checkins', 'label' => 'Edit Check-ins', 'module' => 'Hotel'],
            ['name' => 'delete_checkins', 'label' => 'Delete Check-ins', 'module' => 'Hotel'],

            ['name' => 'view_checkouts', 'label' => 'View Check-outs', 'module' => 'Hotel'],
            ['name' => 'create_checkouts', 'label' => 'Create Check-outs', 'module' => 'Hotel'],
            ['name' => 'edit_checkouts', 'label' => 'Edit Check-outs', 'module' => 'Hotel'],
            ['name' => 'delete_checkouts', 'label' => 'Delete Check-outs', 'module' => 'Hotel'],

            ['name' => 'view_rooms', 'label' => 'View Rooms', 'module' => 'Hotel'],
            ['name' => 'create_rooms', 'label' => 'Create Rooms', 'module' => 'Hotel'],
            ['name' => 'edit_rooms', 'label' => 'Edit Rooms', 'module' => 'Hotel'],
            ['name' => 'delete_rooms', 'label' => 'Delete Rooms', 'module' => 'Hotel'],

            ['name' => 'view_room_types', 'label' => 'View Room Types', 'module' => 'Hotel'],
            ['name' => 'create_room_types', 'label' => 'Create Room Types', 'module' => 'Hotel'],
            ['name' => 'edit_room_types', 'label' => 'Edit Room Types', 'module' => 'Hotel'],
            ['name' => 'delete_room_types', 'label' => 'Delete Room Types', 'module' => 'Hotel'],

            ['name' => 'view_guests', 'label' => 'View Guests', 'module' => 'Hotel'],
            ['name' => 'create_guests', 'label' => 'Create Guests', 'module' => 'Hotel'],
            ['name' => 'edit_guests', 'label' => 'Edit Guests', 'module' => 'Hotel'],
            ['name' => 'delete_guests', 'label' => 'Delete Guests', 'module' => 'Hotel'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission['name']],
                $permission
            );
        }

        // Attach permissions to all Plans
        $allPermissionIds = Permission::pluck('id');
        foreach (Plan::all() as $plan) {
            $plan->permissions()->syncWithoutDetaching($allPermissionIds);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
