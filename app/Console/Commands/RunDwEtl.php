<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\DetailTransaction;
use App\Models\Consumer;

class RunDwEtl extends Command
{
    protected $signature = 'dw:etl';
    protected $description = 'Jalankan ETL dari OLTP (kasir) ke Data Warehouse';

    public function handle()
    {
        $this->info('Mulai ETL DW...');

        Transaction::with(['transactionDetails.product', 'consumer'])
            ->orderBy('date')
            ->chunk(200, function ($transactions) {
                $this->processChunk($transactions);
            });

        $this->info('ETL selesai.');
        return Command::SUCCESS;
    }

    protected function processChunk($transactions)
    {
        $dw = DB::connection('mysql_dw');

        foreach ($transactions as $trx) {
            $timeKey = $this->getOrCreateTimeKey($trx->date);
            $consumerKey = $this->getOrCreateConsumerKey($trx->consumer ?? null);

            foreach ($trx->transactionDetails as $detail) {
                $productKey = $this->getOrCreateProductKey($detail->product);
                $dw->table('fact_sales')->insert([
                    'time_key'           => $timeKey,
                    'product_key'        => $productKey,
                    'consumer_key'       => $consumerKey,
                    'transaction_number' => $trx->transaction_number,
                    'transaction_id'     => $trx->id,
                    'qty'                => $detail->qty,
                    'unit_price'         => $detail->price,
                    'total_price'        => $detail->total_price,
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);
            }
        }
    }

    protected function getOrCreateTimeKey($date)
    {
        $dw = DB::connection('mysql_dw');
        $date = date('Y-m-d', strtotime($date));

        $existing = $dw->table('dim_times')->where('date', $date)->first();
        if ($existing) return $existing->time_key;

        return $dw->table('dim_times')->insertGetId([
            'date'       => $date,
            'day'        => (int)date('d', strtotime($date)),
            'month'      => (int)date('m', strtotime($date)),
            'month_name' => date('F', strtotime($date)),
            'year'       => (int)date('Y', strtotime($date)),
            'day_name'   => date('l', strtotime($date)),
        ]);
    }

    protected function getOrCreateProductKey(Product $product)
    {
        $dw = DB::connection('mysql_dw');

        $existing = $dw->table('dim_products')
            ->where('product_id', $product->id)
            ->first();

        if ($existing) return $existing->product_key;

        return $dw->table('dim_products')->insertGetId([
            'product_id' => $product->id,
            'code'       => $product->code,
            'name'       => $product->name,
            'category'   => null,
            'unit'       => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function getOrCreateConsumerKey($consumer)
    {
        $dw = DB::connection('mysql_dw');

        if (!$consumer) {
            $existing = $dw->table('dim_consumers')
                ->whereNull('consumer_id')
                ->where('name', 'UMUM')
                ->first();

            if ($existing) return $existing->consumer_key;

            return $dw->table('dim_consumers')->insertGetId([
                'consumer_id'   => null,
                'name'          => 'UMUM',
                'segment'       => 'Umum',
                'phone_number'  => null,
                'address'       => null,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        }

        $existing = $dw->table('dim_consumers')
            ->where('consumer_id', $consumer->id)
            ->first();

        if ($existing) return $existing->consumer_key;

        return $dw->table('dim_consumers')->insertGetId([
            'consumer_id'  => $consumer->id,
            'name'         => $consumer->name,
            'segment'      => 'Member',
            'phone_number' => $consumer->phone_number,
            'address'      => $consumer->address,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    }
}

