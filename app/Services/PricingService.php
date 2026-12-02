<?php

namespace App\Services;

use App\Models\Station;
use Carbon\Carbon;

class PricingService
{
    /**
     * Calculate the price for a booking slot.
     * Supports peak-hour multiplier.
     */
    public static function calculate(Station $station, string $date, string $startTime, string $endTime): array
    {
        $start = Carbon::parse("$date $startTime");
        $end   = Carbon::parse("$date $endTime");

        // Handle overnight / 23:59 case
        if ($end->lte($start) || $endTime === '23:59') {
            $end = $end->copy()->addMinute();
            if ($endTime === '23:59') {
                $end = Carbon::parse("$date 24:00");
            }
        }

        $totalMinutes = max($start->diffInMinutes($end), 30); // minimum 30 min
        $basePricePerHour = (float) ($station->price_per_hour ?? 100);
        $multiplier = (float) ($station->peak_multiplier ?? 1.0);

        $hasPeak = $station->peak_start && $station->peak_end && $multiplier > 1;

        if (!$hasPeak) {
            $hours = $totalMinutes / 60;
            $amount = round($hours * $basePricePerHour, 2);

            return [
                'amount'          => $amount,
                'hours'           => round($hours, 2),
                'base_rate'       => $basePricePerHour,
                'applied_rate'    => $basePricePerHour,
                'is_peak'         => false,
                'peak_multiplier' => 1.0,
            ];
        }

        // Calculate how many minutes fall inside peak window
        $peakStart = Carbon::parse("$date " . $station->peak_start);
        $peakEnd   = Carbon::parse("$date " . $station->peak_end);

        // Handle overnight peak (e.g. 22:00 – 06:00)
        if ($peakEnd->lte($peakStart)) {
            $peakEnd->addDay();
        }

        $peakMinutes = 0;
        $cursor = $start->copy();

        while ($cursor < $end) {
            $next = $cursor->copy()->addMinute();
            if ($next > $end) $next = $end;

            // Check if this minute is inside peak
            $check = $cursor->copy();
            // Normalize for overnight peak
            $inPeak = false;
            if ($station->peak_end <= $station->peak_start) {
                // overnight
                $inPeak = $check->format('H:i:s') >= $station->peak_start
                       || $check->format('H:i:s') < $station->peak_end;
            } else {
                $inPeak = $check->between($peakStart, $peakEnd);
            }

            if ($inPeak) {
                $peakMinutes++;
            }

            $cursor = $next;
        }

        $offPeakMinutes = $totalMinutes - $peakMinutes;

        $peakAmount    = ($peakMinutes / 60) * $basePricePerHour * $multiplier;
        $offPeakAmount = ($offPeakMinutes / 60) * $basePricePerHour;

        $amount = round($peakAmount + $offPeakAmount, 2);
        $isPeak = $peakMinutes > 0;

        return [
            'amount'          => $amount,
            'hours'           => round($totalMinutes / 60, 2),
            'base_rate'       => $basePricePerHour,
            'applied_rate'    => $isPeak ? round($basePricePerHour * $multiplier, 2) : $basePricePerHour,
            'is_peak'         => $isPeak,
            'peak_multiplier' => $multiplier,
            'peak_minutes'    => $peakMinutes,
            'offpeak_minutes' => $offPeakMinutes,
        ];
    }
}