<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Station;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ImpactService
{
    /**
     * Nepal grid is mostly hydro → low carbon.
     * We still show "CO₂ avoided vs petrol car".
     *
     * Average petrol car: ~0.18 kg CO₂ per km
     * Average EV efficiency: ~0.18 kWh per km
     * → ~1 kg CO₂ avoided per kWh charged (conservative).
     */
    public const CO2_KG_PER_KWH = 0.95;          // kg CO₂ avoided per kWh
    public const AVERAGE_POWER_KW = 22;          // fallback if connector power unknown
    public const TREES_PER_TONNE = 45;           // rough equivalent

    /**
     * Estimate kWh from a booking using duration × power.
     */
    public static function estimateKwh(Booking $booking): float
    {
        if (!$booking->start_time || !$booking->end_time) {
            return 0;
        }

        $start = Carbon::parse($booking->booking_date->format('Y-m-d') . ' ' . $booking->start_time->format('H:i:s'));
        $end   = Carbon::parse($booking->booking_date->format('Y-m-d') . ' ' . $booking->end_time->format('H:i:s'));

        if ($end->lte($start)) {
            $end->addDay(); // overnight
        }

        $hours = $end->floatDiffInHours($start);

        // Try to get average power from the station's connectors
        $power = self::AVERAGE_POWER_KW;

        if ($booking->station && $booking->station->relationLoaded('connectors')) {
            $avg = $booking->station->connectors->avg('power_kw');
            if ($avg && $avg > 0) {
                $power = (float) $avg;
            }
        }

        // Assume 70% average utilization during the booked slot (realistic)
        return round($hours * $power * 0.70, 2);
    }

    /**
     * Calculate impact for a collection of bookings.
     */
    public static function calculate($bookings): array
    {
        $totalKwh = 0;

        foreach ($bookings as $booking) {
            $totalKwh += self::estimateKwh($booking);
        }

        $co2Kg = round($totalKwh * self::CO2_KG_PER_KWH, 1);
        $co2Tonnes = round($co2Kg / 1000, 2);
        $trees = (int) round(($co2Kg / 1000) * self::TREES_PER_TONNE);

        return [
            'total_kwh'     => round($totalKwh, 1),
            'co2_kg'        => $co2Kg,
            'co2_tonnes'    => $co2Tonnes,
            'trees'         => $trees,
            'sessions'      => $bookings->count(),
        ];
    }

    /**
     * Get impact stats for a tenant (or all if super admin).
     */
    public static function forTenant(?int $tenantId = null, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $query = Booking::query()
            ->with(['station.connectors'])
            ->whereIn('status', ['Completed', 'Confirmed', 'In Progress'])
            ->where('payment_status', 'Paid');

        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        if ($from) {
            $query->whereDate('booking_date', '>=', $from);
        }
        if ($to) {
            $query->whereDate('booking_date', '<=', $to);
        }

        $bookings = $query->get();

        return self::calculate($bookings);
    }
}