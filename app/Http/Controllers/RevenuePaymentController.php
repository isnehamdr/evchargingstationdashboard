<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Station;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RevenuePaymentController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $isSuperAdmin = $user->role === 'super_admin';
        $tenantId = $user->tenant_id;

        // Base query with tenant scoping
        $baseQuery = Booking::query()->with(['driver:id,name', 'station:id,station_name']);

        if (!$isSuperAdmin && $tenantId) {
            $baseQuery->where('tenant_id', $tenantId);
        }

        // Stats (using existing model methods + extra)
        $stats = Booking::paymentStats();

        // If not super admin, we need tenant-scoped stats
        if (!$isSuperAdmin && $tenantId) {
            $stats = [
                'total'   => (float) (clone $baseQuery)->where('payment_status', 'Paid')->sum('amount'),
                'month'   => (float) (clone $baseQuery)->where('payment_status', 'Paid')
                    ->whereYear('booking_date', now()->year)
                    ->whereMonth('booking_date', now()->month)
                    ->sum('amount'),
                'pending' => (float) (clone $baseQuery)->where('payment_status', 'Pending')
                    ->where('status', '!=', 'Cancelled')
                    ->sum('amount'),
                'failed'  => (clone $baseQuery)->where('payment_status', 'Failed')->count(),
            ];
        }

        // Monthly revenue (last 6 months)
        $monthly = collect(range(5, 0))->map(function ($i) use ($baseQuery) {
            $month = now()->startOfMonth()->subMonths($i);

            $total = (clone $baseQuery)
                ->where('payment_status', 'Paid')
                ->whereYear('booking_date', $month->year)
                ->whereMonth('booking_date', $month->month)
                ->sum('amount');

            return [
                'label' => $month->format('M'),
                'total' => (float) $total,
            ];
        })->values();

        // Payment method breakdown (this month)
        $methodBreakdown = (clone $baseQuery)
            ->where('payment_status', 'Paid')
            ->whereYear('booking_date', now()->year)
            ->whereMonth('booking_date', now()->month)
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
            ->groupBy('payment_method')
            ->get()
            ->map(fn ($row) => [
                'method' => $row->payment_method ?: 'Unknown',
                'count'  => $row->count,
                'total'  => (float) $row->total,
            ]);

        // Top stations by revenue (this month)
        $topStations = (clone $baseQuery)
            ->where('payment_status', 'Paid')
            ->whereYear('booking_date', now()->year)
            ->whereMonth('booking_date', now()->month)
            ->select('station_id', DB::raw('SUM(amount) as revenue'), DB::raw('COUNT(*) as bookings'))
            ->groupBy('station_id')
            ->orderByDesc('revenue')
            ->limit(5)
            ->with('station:id,station_name,city')
            ->get()
            ->map(fn ($row) => [
                'name'     => $row->station?->station_name ?? 'Unknown',
                'city'     => $row->station?->city,
                'revenue'  => (float) $row->revenue,
                'bookings' => $row->bookings,
            ]);

        // Recent payments
        $payments = (clone $baseQuery)
            ->latest('booking_date')
            ->take(60)
            ->get();

        return Inertia::render('AdminPages/RevenueAndPayment', [
            'stats'            => $stats,
            'monthly'          => $monthly,
            'methodBreakdown'  => $methodBreakdown,
            'topStations'      => $topStations,
            'payments'         => $payments,
        ]);
    }

    /**
     * Export payments as CSV
     */
    public function export(Request $request): StreamedResponse
    {
        $user = auth()->user();
        $isSuperAdmin = $user->role === 'super_admin';
        $tenantId = $user->tenant_id;

        $query = Booking::with(['driver:id,name', 'station:id,station_name'])
            ->orderByDesc('booking_date');

        if (!$isSuperAdmin && $tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        $filename = 'chargesathi-payments-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // Header
            fputcsv($handle, [
                'Booking ID',
                'Driver',
                'Station',
                'Date',
                'Start Time',
                'End Time',
                'Amount (Rs)',
                'Payment Method',
                'Payment Status',
                'Booking Status',
            ]);

            $query->chunk(200, function ($bookings) use ($handle) {
                foreach ($bookings as $b) {
                    fputcsv($handle, [
                        $b->booking_id,
                        $b->driver?->name ?? '',
                        $b->station?->station_name ?? '',
                        $b->booking_date?->format('Y-m-d'),
                        $b->start_time?->format('H:i'),
                        $b->end_time?->format('H:i'),
                        $b->amount,
                        $b->payment_method,
                        $b->payment_status,
                        $b->status,
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}