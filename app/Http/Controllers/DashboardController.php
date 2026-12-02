<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Connector;
use App\Models\Payment;
use App\Models\Station;
use App\Models\User;
use App\Services\ImpactService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $isSuperAdmin = auth()->user()->role === 'super_admin';

        // Scope queries to tenant unless super admin
        $stationQuery = Station::query();
        $bookingQuery = Booking::query();
        $paymentQuery = Payment::query();

        if (!$isSuperAdmin && $tenantId) {
            $stationQuery->where('tenant_id', $tenantId);
            $bookingQuery->where('tenant_id', $tenantId);
            $paymentQuery->where('tenant_id', $tenantId);
        }

        $today = Carbon::today();
        $startOfWeek = Carbon::now()->startOfWeek();
        $endOfWeek = Carbon::now()->endOfWeek();
        $startOfMonth = Carbon::now()->startOfMonth();

        // ---------- KPI Cards ----------
        $totalStations = (clone $stationQuery)->count();
        $activeStations = (clone $stationQuery)->where('status', 'active')->count();

        $todayBookings = (clone $bookingQuery)
            ->whereDate('booking_date', $today)
            ->whereIn('status', ['Upcoming', 'Confirmed', 'Completed', 'In Progress'])
            ->count();

        // ---------- Revenue (Fixed) ----------
        $todayRevenue = (clone $bookingQuery)
            ->where('payment_status', 'Paid')
            ->whereDate('booking_date', $today)
            ->sum('amount');

        $weekRevenue = (clone $bookingQuery)
            ->where('payment_status', 'Paid')
            ->whereBetween('booking_date', [$startOfWeek, $endOfWeek])
            ->sum('amount');

        $monthRevenue = (clone $bookingQuery)
            ->where('payment_status', 'Paid')
            ->whereBetween('booking_date', [$startOfMonth, now()])
            ->sum('amount');

        $totalConnectors = Connector::whereIn('station_id', (clone $stationQuery)->pluck('id'))->count();
        $availableConnectors = Connector::whereIn('station_id', (clone $stationQuery)->pluck('id'))
            ->where('status', 'available')
            ->count();

        // Uptime approximation (active stations / total)
        $uptime = $totalStations > 0
            ? round(($activeStations / $totalStations) * 100, 1)
            : 100;

        // ---------- Weekly Sessions Chart ----------
        $weeklySessions = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $startOfWeek->copy()->addDays($i);
            $count = (clone $bookingQuery)
                ->whereDate('booking_date', $day)
                ->whereIn('status', ['Upcoming', 'Confirmed', 'Completed', 'In Progress'])
                ->count();

            $weeklySessions[] = [
                'day' => $day->format('D'),
                'value' => $count,
            ];
        }

        // ---------- Station Status Overview ----------
        $stations = (clone $stationQuery)
            ->withCount([
                'connectors',
                'connectors as available_connectors_count' => function ($q) {
                    $q->where('status', 'available');
                },
            ])
            ->with(['connectors' => function ($q) {
                $q->select('id', 'station_id', 'status');
            }])
            ->orderBy('station_name')
            ->limit(8)
            ->get()
            ->map(function ($station) {
                $total = $station->connectors_count;
                $free = $station->available_connectors_count;

                $status = 'Available';
                if ($station->status !== 'active') {
                    $status = 'Offline';
                } elseif ($free === 0 && $total > 0) {
                    $status = 'Busy';
                } elseif ($station->connectors->where('status', 'fault')->count() > 0) {
                    $status = 'Fault';
                }

                return [
                    'id' => $station->id,
                    'name' => $station->station_name,
                    'status' => $status,
                    'free' => "{$free} / {$total}",
                    'city' => $station->city,
                ];
            });

        // ---------- Recent Bookings ----------
        $recentBookings = (clone $bookingQuery)
            ->with(['driver:id,name', 'station:id,station_name'])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get()
            ->map(function ($b) {
                return [
                    'id' => $b->id,
                    'driver' => $b->driver?->name ?? 'Unknown',
                    'station' => $b->station?->station_name ?? '—',
                    'slot' => $b->start_time?->format('g:i A') . ' – ' . $b->end_time?->format('g:i A'),
                    'date' => $b->booking_date?->format('M d'),
                    'paid' => 'Rs ' . number_format($b->amount, 0),
                    'method' => $b->payment_method ?? '—',
                    'status' => $b->status,
                    'payment_status' => $b->payment_status,
                ];
            });

        // ---------- Payment Method Split ----------
        $paymentSplit = (clone $bookingQuery)
            ->where('payment_status', 'Paid')
            ->whereBetween('booking_date', [$startOfMonth, now()])
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
            ->groupBy('payment_method')
            ->get()
            ->map(function ($row) {
                return [
                    'label' => $row->payment_method ?: 'Unknown',
                    'count' => $row->count,
                    'total' => (float) $row->total,
                ];
            });

        $totalPayments = $paymentSplit->sum('count') ?: 1;
        $paymentSplit = $paymentSplit->map(function ($p) use ($totalPayments) {
            $p['pct'] = round(($p['count'] / $totalPayments) * 100);
            return $p;
        });

        // ---------- Connector Mix ----------
        $connectorMix = Connector::whereIn('station_id', (clone $stationQuery)->pluck('id'))
            ->select('type', DB::raw('COUNT(*) as count'))
            ->groupBy('type')
            ->get()
            ->map(function ($row) {
                return [
                    'label' => $row->type ?: 'Other',
                    'count' => $row->count,
                ];
            });

        $totalConn = $connectorMix->sum('count') ?: 1;
        $connectorMix = $connectorMix->map(function ($c) use ($totalConn) {
            $c['pct'] = round(($c['count'] / $totalConn) * 100);
            return $c;
        });

        // ---------- Alerts (simple) ----------
        $alerts = [];

        $faulty = Connector::whereIn('station_id', (clone $stationQuery)->pluck('id'))
            ->where('status', 'fault')
            ->with('station:id,station_name')
            ->limit(5)
            ->get();

        foreach ($faulty as $c) {
            $alerts[] = [
                'type' => 'fault',
                'title' => 'Connector Fault',
                'detail' => ($c->station?->station_name ?? 'Station') . ' – ' . ($c->label ?? 'Connector'),
                'time' => 'Now',
            ];
        }

        $lowAvailability = (clone $stationQuery)
            ->withCount(['connectors', 'connectors as available_count' => fn($q) => $q->where('status', 'available')])
            ->having('connectors_count', '>', 0)
            ->having('available_count', '=', 0)
            ->limit(3)
            ->get();

        foreach ($lowAvailability as $s) {
            $alerts[] = [
                'type' => 'busy',
                'title' => 'Station Fully Occupied',
                'detail' => $s->station_name,
                'time' => 'Now',
            ];
        }

        // ---------- Sustainability Impact ----------
        $impactTenantId = $isSuperAdmin ? null : $tenantId;

        $impactAllTime = ImpactService::forTenant($impactTenantId);
        $impactThisMonth = ImpactService::forTenant(
            $impactTenantId,
            Carbon::now()->startOfMonth(),
            Carbon::now()
        );

        // ---------- Live Charging Sessions ----------
$now = Carbon::now();
$currentTime = $now->format('H:i:s');

$liveSessions = (clone $bookingQuery)
    ->with(['driver:id,name', 'station:id,station_name'])
    ->whereDate('booking_date', $today)
    ->whereIn('status', ['In Progress', 'Confirmed', 'Upcoming'])
    ->where('start_time', '<=', $currentTime)
    ->where('end_time', '>=', $currentTime)
    ->orderBy('start_time')
    ->limit(8)
    ->get()
    ->map(function ($b) use ($now) {
        $start = Carbon::parse($b->booking_date->format('Y-m-d') . ' ' . $b->start_time->format('H:i:s'));
        $elapsedMinutes = max(0, $start->diffInMinutes($now));

        // Simple estimated cost so far (pro-rata)
        $totalMinutes = max(1, $b->start_time->diffInMinutes($b->end_time));
        $progress = min(1, $elapsedMinutes / $totalMinutes);
        $estCost = round($b->amount * $progress);

        return [
            'id'        => $b->id,
            'driver'    => $b->driver?->name ?? 'Unknown',
            'station'   => $b->station?->station_name ?? '—',
            'slot'      => $b->start_time?->format('g:i A') . ' – ' . $b->end_time?->format('g:i A'),
            'elapsed'   => $elapsedMinutes . ' min',
            'amount'    => 'Rs ' . number_format($b->amount, 0),
            'est_cost'  => 'Rs ' . number_format($estCost, 0),
            'status'    => $b->status,
            'payment'   => $b->payment_status,
        ];
    });

    // ---------- Stations currently in use ----------
$nowTime = Carbon::now()->format('H:i:s');

$activeBookingsNow = (clone $bookingQuery)
    ->with(['driver:id,name', 'station:id,station_name'])
    ->whereDate('booking_date', $today)
    ->whereIn('status', ['In Progress', 'Confirmed', 'Upcoming'])
    ->where('start_time', '<=', $nowTime)
    ->where('end_time', '>=', $nowTime)
    ->get();

// Group by station
$stationsInUse = $activeBookingsNow
    ->groupBy('station_id')
    ->map(function ($items) {
        $first = $items->first();
        $station = $first->station;

        return [
            'id'        => $station?->id,
            'name'      => $station?->station_name ?? 'Unknown station',
            'used'      => $items->count(),
            'sessions'  => $items->map(function ($b) {
                return [
                    'driver' => $b->driver?->name ?? 'Driver',
                    'slot'   => $b->start_time?->format('g:i A') . ' – ' . $b->end_time?->format('g:i A'),
                    'status' => $b->status,
                ];
            })->values(),
        ];
    })
    ->values();

// Also attach total connectors for each station in use
$stationIdsInUse = $stationsInUse->pluck('id')->filter();
$connectorCounts = Connector::whereIn('station_id', $stationIdsInUse)
    ->select('station_id', DB::raw('COUNT(*) as total'))
    ->groupBy('station_id')
    ->pluck('total', 'station_id');

$stationsInUse = $stationsInUse->map(function ($s) use ($connectorCounts) {
    $total = $connectorCounts[$s['id']] ?? $s['used'];
    $s['total'] = $total;
    $s['free'] = max(0, $total - $s['used']);
    return $s;
});

        return Inertia::render('Dashboard', [
            'kpis' => [
                [
                    'label' => "Today's Bookings",
                    'value' => (string) $todayBookings,
                    'sub' => 'Active & upcoming',
                ],
                [
                    'label' => "Today's Revenue",
                    'value' => 'Rs ' . number_format($todayRevenue, 0),
                    'sub' => 'Paid today',
                ],
                [
                    'label' => 'This Week',
                    'value' => 'Rs ' . number_format($weekRevenue, 0),
                    'sub' => 'Revenue',
                ],
                [
                    'label' => 'Uptime',
                    'value' => $uptime . '%',
                    'sub' => $activeStations . ' / ' . $totalStations . ' stations active',
                ],
            ],
            'weeklySessions' => $weeklySessions,
            'stations' => $stations,
            'recentBookings' => $recentBookings,
            'paymentSplit' => $paymentSplit,
            'connectorMix' => $connectorMix,
            'alerts' => array_slice($alerts, 0, 6),
            'liveSessions' => $liveSessions,
            'stationsInUse' => $stationsInUse,
            'summary' => [
                'total_stations' => $totalStations,
                'available_connectors' => $availableConnectors,
                'total_connectors' => $totalConnectors,
                'month_revenue' => $monthRevenue,
            ],
            'impact' => [
                'all_time'   => $impactAllTime,
                'this_month' => $impactThisMonth,
            ],
        ]);
    }
}