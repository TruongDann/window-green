<?php

namespace Database\Seeders;

use App\Enums\UserRoleEnum;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Role;

class UsersTableSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create();

        // $sid = Str::uuid();

        $id = DB::table('users')->insertGetId([
                                                  // 'id' => $sid,
            'full_name' => 'Admin',
            'email' => 'support@goldenbeeltd.vn',
            'email_verified_at' => now(),
            'password' => Hash::make('supportgoldenbeeltd'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Artisan::call('shield:super-admin', ['--user' => $id]);

        if (Schema::hasTable('roles')) {
            $roles = Role::whereNot('name', UserRoleEnum::SUPER_ADMIN->value)->get();

            foreach ($roles as $role) {
                for ($i = 0; $i < 10; $i++) {
                    // $userId = Str::uuid();
                    $userId = DB::table('users')->insertGetId([
                                                                  // 'id' => $userId,
                        'full_name' => $faker->firstName,
                        'email' => $faker->unique()->safeEmail,
                        'email_verified_at' => now(),
                        'password' => Hash::make('password'),
                        'phone' => $faker->numerify('0#########'),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    DB::table('model_has_roles')->insert([
                        'role_id' => $role->id,
                        'model_type' => 'App\Models\User',
                        'model_id' => $userId,
                    ]);
                }
            }
        }
    }
}
