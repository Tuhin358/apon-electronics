<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //

        // You can create users here if needed
        // Example:

        $user = User::where('email', 'super@gmail.com')->first();

        if(!$user){

            $user = User::create([
            'name' => 'Super admin',
            'username' => 'admin',
            'email' => 'super@gmail.com',
            'password' => Hash::make("admin"), // Always hash passwords!
            'status' => 'active',
            'language' => 'en',
        ]);

        }




        $user->assignRole('super_admin'); // Assign the super_admin role to this user
    }
}
