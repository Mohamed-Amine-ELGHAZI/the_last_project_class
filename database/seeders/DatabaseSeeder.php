<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\SubscriptionCard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1️⃣ إنشاء المستخدمين (بترتيب منظم لتثبيت الـ IDs)
        
        // ID: 1
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@busapp.com',
            'role' => 'admin',
            'password' => Hash::make('password123'),
        ]);

        // ID: 2
        User::create([
            'name' => 'Ahmed Amine',
            'email' => 'ahmed@busapp.com',
            'role' => 'driver',
            'password' => Hash::make('password123'),
        ]);

        // ID: 3
        User::create([
            'name' => 'Youssef El Alami',
            'email' => 'youssef@busapp.com',
            'role' => 'driver',
            'password' => Hash::make('password123'),
        ]);

        // ID: 4 -> سارة
        $sara = User::create([
            'name' => 'Sara Mansouri',
            'email' => 'sara@gmail.com',
            'role' => 'passenger',
            'password' => Hash::make('password123'),
        ]);

        // ID: 5 -> أمين
        $amine = User::create([
            'name' => 'Amine Zouhair',
            'email' => 'amine@gmail.com',
            'role' => 'passenger',
            'password' => Hash::make('password123'),
        ]);


        // 2️⃣ إنشاء الكروت والـ Top-ups المرتبطة بها تلقائياً بوجود الـ card_number

        // الكارت رقم 1: تابعة لأمين (ID: 5)
        $amineCard = SubscriptionCard::create([
            'user_id'     => $amine->id,
            'card_number' => 'CARD-AMINE123', // 👈 إضافة الـ card_number لـ أمين
            'plan_type'   => 'monthly',
            'balance'     => 150.00,
            'expires_at'  => now()->addMonth(),
            'is_active'   => true, // تفعيل الكارت مباشرة
        ]);

        // الـ Top-up الأول للكارت رقم 1
        $amineCard->topUps()->create([
            'amount'                => 150.00,
            'payment_method'        => 'card',
            'transaction_reference' => 'TXN-ABC123XYZ',
            'status'                => 'completed',
            'processed_at'          => now(),
        ]);

        // الكارت رقم 2: تابعة لسارة (ID: 4)
        $saraCard = SubscriptionCard::create([
            'user_id'     => $sara->id,
            'card_number' => 'CARD-SARA123', // 👈 إضافة الـ card_number لـ سارة
            'plan_type'   => 'monthly',
            'balance'     => 50.00,
            'expires_at'  => now()->addMonth(),
            'is_active'   => true, // تفعيل الكارت مباشرة
        ]);

        // الـ Top-up الأول للكارت رقم 2
        $saraCard->topUps()->create([
            'amount'                => 50.00,
            'payment_method'        => 'initial',
            'transaction_reference' => null,
            'status'                => 'completed',
            'processed_at'          => now(),
        ]);
    }
}