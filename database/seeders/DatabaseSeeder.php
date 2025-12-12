<?php

namespace Database\Seeders;

use App\Models\Consumer;
use App\Models\DetailTransaction;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Role::create(['name' => 'owner']);
        Role::create(['name' => 'cashier']);

        $owner = User::create([
            'name' => 'Owner User',
            'email' => 'owner@example.com',
            'password' => bcrypt('password')
        ]);
        $owner->assignRole('owner');
        $cashier = User::create([
            'name' => 'Cashier User',
            'email' => 'cashier@example.com',
            'password' => bcrypt('password')
        ]);
        $cashier->assignRole('cashier');
        $faker = fake();

        $productCount = 50;
        $products = [];

        for ($i = 1; $i <= $productCount; $i++) {
            $products[] = Product::create([
                'code'  => 'P'.str_pad($i, 4, '0', STR_PAD_LEFT),
                'name'  => 'Produk '.$i,
                'stock' => $faker->numberBetween(50, 500),
                'price' => $faker->numberBetween(5000, 50000),
                'exp'   => $faker->dateTimeBetween('2024-01-01', '2025-12-31'),
            ]);
        }

        // 3. Buat data consumers (pelanggan)
        $consumerCount = 100;
        $consumers = [];

        for ($i = 1; $i <= $consumerCount; $i++) {
            $consumers[] = Consumer::create([
                'name'          => $faker->name(),
                'phone_number'  => $faker->phoneNumber(),
                'address'       => $faker->address(),
                'note'          => $faker->boolean(20) ? 'Member' : null,
            ]);
        }

        // 4. Buat transaksi + detail transaksi (OLTP)
        $transactionCount = 2000;

        for ($i = 1; $i <= $transactionCount; $i++) {
            $date = $faker->dateTimeBetween('2023-01-01', '2023-12-31');
            $consumer = $faker->randomElement($consumers);

            $transaction = Transaction::create([
                'transaction_number' => 'TRX'.str_pad($i, 6, '0', STR_PAD_LEFT),
                'user_id'            => $cashier->id,
                'consumer_id'        => $consumer->id ?? null,
                'total_price'        => 0,
                'date'               => $date,
            ]);

            $detailCount = $faker->numberBetween(1, 5);
            $totalPrice = 0;

            for ($j = 1; $j <= $detailCount; $j++) {
                $product = $faker->randomElement($products);

                $qty   = $faker->numberBetween(1, 5);
                $price = $product->price;
                $lineTotal = $qty * $price;

                DetailTransaction::create([
                    'transaction_id' => $transaction->id,
                    'product_id'     => $product->id,
                    'qty'            => $qty,
                    'price'          => $price,
                    'total_price'    => $lineTotal,
                ]);
                $product->decrement('stock', $qty);

                $totalPrice += $lineTotal;
            }
            $transaction->update([
                'total_price' => $totalPrice,
            ]);
        }
    }
}
