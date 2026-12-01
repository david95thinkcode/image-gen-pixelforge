<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user1 = User::factory()->create([
            'email' => 'david@hkodavid.com',
            'password' => 'BnZ64Z%7v@\-',
            'credits_balance' => 10.0,
            'email_verified_at' => Carbon::now()
        ]);
        
        $user2 = User::factory()->create([
            'email' => 'tester@hkodavid.com',
            'password' => '4uy;nME5C5v4',
            'credits_balance' => 5,
            'email_verified_at' => Carbon::now()
        ]);

    }
}
