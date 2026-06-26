<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed three placeholder demo customers (no real personal data).
     */
    public function run(): void
    {
        $demoCustomers = [
            [
                'name' => 'عميل تجريبي ١',
                'phone' => '+962790000001',
                'email' => 'demo1@example.com',
                'address' => 'عمان، الأردن',
            ],
            [
                'name' => 'عميل تجريبي ٢',
                'phone' => '+962790000002',
                'email' => 'demo2@example.com',
                'address' => 'إربد، الأردن',
            ],
            [
                'name' => 'عميل تجريبي ٣',
                'phone' => '+962790000003',
                'email' => 'demo3@example.com',
                'address' => 'الزرقاء، الأردن',
            ],
        ];

        foreach ($demoCustomers as $customer) {
            Customer::firstOrCreate(['email' => $customer['email']], $customer);
        }
    }
}
