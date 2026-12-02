<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Station;
use Carbon\Carbon;

class Availability
{
    /** Connectors that can take a booking: not offline and not at fault. */
    public static function capacity(Station $station): int
    {
        return $station->connectors->whereNotIn('status', ['offline', 'fault'])->count();
    }

    /**
     * Free connectors for each hour (0 to 23) of one date.
     * A booking blocks every hour it overlaps.
     */
    public static function byHour(Station $station, string $date): array
    {
        $capacity = self::capacity($station);

        $bookings = Booking::withoutGlobalScopes()
            ->where('station_id', $station->id)
            ->whereDate('booking_date', $date)
            ->whereIn('status', ['Upcoming', 'Confirmed'])
            ->get(['start_time', 'end_time']);

        $free = [];

        for ($h = 0; $h < 24; $h++) {
            $from = sprintf('%02d:00:00', $h);
            $to = $h === 23 ? '23:59:59' : sprintf('%02d:00:00', $h + 1);

            $used = $bookings->filter(function ($b) use ($from, $to) {
                $s = $b->getRawOriginal('start_time');
                $e = $b->getRawOriginal('end_time');
                return $s < $to && $e > $from;
            })->count();

            $free[$h] = max($capacity - $used, 0);
        }

        return $free;
    }

    /** The busiest hour inside a booking decides whether it fits. */
    public static function freeFor(Station $station, string $date, string $start, string $end): int
    {
        $capacity = self::capacity($station);
        $s = Carbon::parse("$date $start");
        $e = Carbon::parse("$date $end");

        $min = $capacity;
        $byHour = self::byHour($station, $date);

        for ($h = (int) $s->format('G'); $h <= 23; $h++) {
            $hourStart = Carbon::parse("$date " . sprintf('%02d:00', $h));
            if ($hourStart >= $e) {
                break;
            }
            $min = min($min, $byHour[$h]);
        }

        return $min;
    }
}