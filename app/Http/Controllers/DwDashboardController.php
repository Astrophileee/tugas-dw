<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DwDashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function index()
    {
        $dw   = DB::connection('mysql_dw');
        $year = 2023;

        // Omzet per bulan (2023)
        $monthlyRevenue = $dw->table('fact_sales as f')
            ->join('dim_times as t', 'f.time_key', '=', 't.time_key')
            ->select(
                't.year',
                't.month',
                DB::raw('SUM(f.total_price) as total_omzet')
            )
            ->where('t.year', $year)
            ->groupBy('t.year', 't.month')
            ->orderBy('t.year')
            ->orderBy('t.month')
            ->get();

        // Total qty terjual per produk
        $qtyPerProduct = $dw->table('fact_sales as f')
            ->join('dim_products as p', 'f.product_key', '=', 'p.product_key')
            ->select(
                'p.name',
                DB::raw('SUM(f.qty) as total_qty')
            )
            ->groupBy('p.name')
            ->orderByDesc('total_qty')
            ->limit(20)
            ->get();

        // Omzet per produk
        $revenuePerProduct = $dw->table('fact_sales as f')
            ->join('dim_products as p', 'f.product_key', '=', 'p.product_key')
            ->select(
                'p.name',
                DB::raw('SUM(f.total_price) as total_omzet')
            )
            ->groupBy('p.name')
            ->orderByDesc('total_omzet')
            ->limit(20)
            ->get();


        //prediksi omzet bulan depan
        $last3 = $monthlyRevenue->sortByDesc(function ($row) {
                return $row->year * 100 + $row->month;
            })
            ->take(3);

        $predictedNextMonthRevenue = null;
        $predictedLabel = null;

        if ($last3->count() === 3) {
            $sum = $last3->sum('total_omzet');
            $predictedNextMonthRevenue = $sum / 3;

            $latest = $last3->first();
            $date   = Carbon::create($latest->year, $latest->month, 1)->addMonth();
            $predictedLabel = $date->format('m/Y');
        }

        //rekomendasi stock

        $endDate   = Carbon::parse('2023-12-31');
        $startDate = $endDate->copy()->subDays(29);

        $leadTimeDays      = 7;
        $planningDays      = 14;

        $avgSales = $dw->table('fact_sales as f')
            ->join('dim_times as t', 'f.time_key', '=', 't.time_key')
            ->join('dim_products as p', 'f.product_key', '=', 'p.product_key')
            ->select(
                'p.product_id',
                'p.name',
                DB::raw('SUM(f.qty) as total_qty'),
                DB::raw('COUNT(DISTINCT t.date) as total_days')
            )
            ->whereBetween('t.date', [$startDate->toDateString(), $endDate->toDateString()])
            ->groupBy('p.product_id', 'p.name')
            ->get()
            ->map(function ($row) use ($leadTimeDays, $planningDays) {
                $days = $row->total_days ?: 1;
                $row->avg_daily_qty  = $row->total_qty / $days;
                $row->min_stock      = $row->avg_daily_qty * $leadTimeDays;
                $row->ideal_stock    = $row->avg_daily_qty * ($leadTimeDays + $planningDays);
                return $row;
            });

            $productIds = $avgSales->pluck('product_id')->all();

            $currentStocks = Product::whereIn('id', $productIds)
                ->pluck('stock', 'id');

            $stockRecommendations = $avgSales->map(function ($row) use ($currentStocks) {
                $currentStock = $currentStocks[$row->product_id] ?? 0;

                if ($currentStock < $row->min_stock) {
                    $status = 'Segera Restock';
                } elseif ($currentStock > $row->ideal_stock) {
                    $status = 'Overstock';
                } else {
                    $status = 'Aman';
                }

                return [
                    'product_id'     => $row->product_id,
                    'name'           => $row->name,
                    'avg_daily_qty'  => $row->avg_daily_qty,
                    'current_stock'  => $currentStock,
                    'min_stock'      => $row->min_stock,
                    'ideal_stock'    => $row->ideal_stock,
                    'status'         => $status,
                ];
            });

            $stockRecommendations = $stockRecommendations->sortBy('status');


        return view('dw.dashboard', compact(
            'year',
            'monthlyRevenue',
            'qtyPerProduct',
            'revenuePerProduct',
            'predictedNextMonthRevenue',
            'predictedLabel',
            'stockRecommendations'
        ));
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
