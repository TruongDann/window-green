<?php

namespace Database\Seeders;

use App\Enums\UserRoleEnum;
use App\Filament\Resources\Shield\RoleResource;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder{

    public function run()
    : void{
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::create(['name' => 'access_log_viewer']);

        // $roles = [UserRoleEnum::SUPER_ADMIN, UserRoleEnum::ADMIN, UserRoleEnum::STAFF];
        $roles = UserRoleEnum::valuesExcept(UserRoleEnum::PANEL_USER);
        // $roles = ["super_admin", "admin", "staff"];

        foreach ($roles as $role){
            $roleCreated = (new (RoleResource::getModel()))->create([
                                                                        'name'       => $role,
                                                                        'guard_name' => 'web',
                                                                        'created_at' => now(),
                                                                        'updated_at' => now(),
                                                                    ]);

            if ($role === UserRoleEnum::SUPER_ADMIN->value){
                $roleCreated->givePermissionTo('access_log_viewer');
            }
        }
    }
}
