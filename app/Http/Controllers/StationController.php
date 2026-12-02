<?php

namespace App\Http\Controllers;

use App\Models\Station;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Carbon\Carbon;
use App\Services\Availability;

class StationController extends Controller
{
    private const CONNECTOR_FIELDS = ['label', 'type', 'power_kw', 'status'];

    private function rules(?Station $station = null): array
    {
        return [
            'station_code' => [
                'sometimes', 'required', 'string', 'max:50',
                Rule::unique('stations', 'station_code')->ignore($station?->id),
            ],
            'station_name'  => 'required|string|max:255',
            'site_name'     => 'nullable|string|max:255',
            'operator_name' => 'nullable|string|max:255',

            // Rs per hour. Min Rs 20 so a 30 minute slot is at least Rs 10 (Khalti's minimum).
            'price_per_hour' => 'sometimes|required|numeric|min:20|max:100000',
'peak_start'        => 'nullable|date_format:H:i',
'peak_end'          => 'nullable|date_format:H:i',
'peak_multiplier'   => 'nullable|numeric|min:1|max:5',

            'address_line1'  => 'required|string|max:255',
            'address_line2'  => 'nullable|string|max:255',
            'city'           => 'required|string|max:100',
            'state_province' => 'nullable|string|max:100',
            'postal_code'    => 'nullable|string|max:20',
            'country'        => 'sometimes|required|string|max:100',

            'latitude'       => 'nullable|numeric|between:-90,90',
            'longitude'      => 'nullable|numeric|between:-180,180',
            'location_notes' => 'nullable|string|max:2000',

            'access_type' => ['nullable', Rule::in(['public', 'private', 'restricted', 'fleet-only'])],
            'status'      => ['nullable', Rule::in(['active', 'maintenance', 'closed'])],

            'operating_hours'               => 'nullable|array',
            'operating_hours.is_24_7'       => 'sometimes|boolean',
            'operating_hours.days'          => ['sometimes', 'array:mon,tue,wed,thu,fri,sat,sun'],
            'operating_hours.days.*.closed' => 'sometimes|boolean',
            'operating_hours.days.*.open'   => 'nullable|date_format:H:i',
            'operating_hours.days.*.close'  => 'nullable|date_format:H:i',

            'amenities'   => 'nullable|array|max:20',
            'amenities.*' => 'string|max:50',

            'images'   => 'nullable|array|max:6',
            'images.*' => ['string', 'max:255', 'regex:/^stations\/[A-Za-z0-9._-]+$/'],

            'contact_phone' => 'nullable|string|max:30',
            'contact_email' => 'nullable|email|max:255',

            'connectors'            => 'required|array|min:1|max:12',
            'connectors.*.id'       => 'nullable|integer',
            'connectors.*.label'    => 'required|string|max:10|distinct',
            'connectors.*.type'     => 'required|string|max:50',
            'connectors.*.power_kw' => 'nullable|numeric|min:0',
            'connectors.*.status'   => ['required', Rule::in(['available', 'charging', 'fault', 'offline'])],
        ];
    }

    private function generateCode(): string
    {
        do {
            $code = 'STN-' . strtoupper(Str::random(6));
        } while (Station::where('station_code', $code)->exists());

        return $code;
    }

    /** Create new connectors, update existing ones (matched by id), delete removed ones. */
    private function syncConnectors(Station $station, array $rows): void
    {
        $existing = $station->connectors()->get()->keyBy('id');
        $keepIds = [];

        foreach ($rows as $row) {
            $data = Arr::only($row, self::CONNECTOR_FIELDS);
            $connector = isset($row['id']) ? $existing->get((int) $row['id']) : null;

            if ($connector) {
                $connector->update($data);
            } else {
                $connector = $station->connectors()->create($data);
            }

            $keepIds[] = $connector->id;
        }

        $station->connectors()->whereNotIn('id', $keepIds)->delete();
    }

    public function manage(Station $station)
    {
        $station->load('connectors');

        return Inertia::render('AdminPages/StationManage', [
            'station' => $station,
        ]);
    }

public function index()
{
    $now = now();
    $date = $now->toDateString();
    $hour = (int) $now->format('G');

    $stations = Station::with('connectors')->latest()->get()->map(function ($s) use ($date, $hour) {
        $capacity = Availability::capacity($s);
        $free = Availability::byHour($s, $date)[$hour];

        $s->setAttribute('booked_now', max($capacity - $free, 0));
        $s->setAttribute('capacity_now', $capacity);

        return $s;
    });

    return response()->json(['success' => true, 'data' => $stations]);
}
    public function show(Station $station)
    {
        return response()->json([
            'success' => true,
            'data' => $station->load('connectors'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        // Plan limits (null for super admin, so no limit applies)
        $tenant = $request->user()->tenant;

        if ($tenant) {
            $error = $tenant->limitError('stations')
                ?? $tenant->limitError('connectors', count($validated['connectors']));

            if ($error) {
                return response()->json(['success' => false, 'message' => $error], 403);
            }
        }

        $connectors = Arr::pull($validated, 'connectors');
        $validated['station_code'] ??= $this->generateCode();

        $station = DB::transaction(function () use ($validated, $connectors) {
            $station = Station::create($validated);
            $this->syncConnectors($station, $connectors);

            return $station;
        });

        return response()->json([
            'success' => true,
            'message' => 'Station created successfully.',
            'data' => $station->load('connectors'),
        ], 201);
    }

   public function update(Request $request, Station $station)
{
    $validated = $request->validate($this->rules($station));

    $tenant = $request->user()->tenant;

    if ($tenant) {
        $extra = count($validated['connectors'] ?? []) - $station->connectors()->count();

        if ($extra > 0 && ($error = $tenant->limitError('connectors', $extra))) {
            if ($request->header('X-Inertia')) {
                return back()->withErrors(['connectors' => $error]);
            }
            return response()->json(['success' => false, 'message' => $error], 403);
        }
    }

    $connectors = Arr::pull($validated, 'connectors');
    $oldImages = $station->images ?? [];

    DB::transaction(function () use ($station, $validated, $connectors) {
        $station->update($validated);

        if ($connectors !== null) {
            $this->syncConnectors($station, $connectors);
        }
    });

    if (array_key_exists('images', $validated)) {
        $removed = array_diff($oldImages, $validated['images'] ?? []);
        if ($removed) {
            Storage::disk('public')->delete(array_values($removed));
        }
    }

    // Support both Inertia form and old JSON/API calls
    if ($request->header('X-Inertia')) {
        return redirect()->back()->with('success', 'Station updated successfully.');
    }

    return response()->json([
        'success' => true,
        'message' => 'Station updated successfully.',
        'data' => $station->fresh('connectors'),
    ]);
}
    public function destroy(Station $station)
    {
        if (!empty($station->images)) {
            Storage::disk('public')->delete($station->images);
        }

        $station->delete();

        return response()->json([
            'success' => true,
            'message' => 'Station deleted successfully.',
        ]);
    }



    public function updateConnectorStatus(Request $request, Station $station, $connectorId)
{
    $data = $request->validate([
        'status' => ['required', 'in:available,charging,fault,offline'],
    ]);

    $connector = $station->connectors()->where('id', $connectorId)->firstOrFail();

    $connector->update([
        'status' => $data['status'],
    ]);

    if ($request->header('X-Inertia')) {
        return redirect()->back()->with('success', 'Connector status updated.');
    }

    return response()->json([
        'success' => true,
        'message' => 'Connector status updated.',
        'data'    => $connector->fresh(),
    ]);
}

    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $path = $request->file('image')->store('stations', 'public');

        return response()->json([
            'success' => true,
            'path' => $path,
        ], 201);
    }
    public function map()
{
    $user = auth()->user();
    $isSuperAdmin = $user->role === 'super_admin';

    $query = Station::with(['connectors' => function ($q) {
        $q->select('id', 'station_id', 'label', 'type', 'power_kw', 'status');
    }]);

    if (!$isSuperAdmin && $user->tenant_id) {
        $query->where('tenant_id', $user->tenant_id);
    }

    $stations = $query->get()->map(function ($station) {
        $total     = $station->connectors->count();
        $available = $station->connectors->where('status', 'available')->count();
        $charging  = $station->connectors->where('status', 'charging')->count();
        $fault     = $station->connectors->where('status', 'fault')->count();

        $mapStatus = 'available';
        if ($station->status !== 'active') {
            $mapStatus = 'offline';
        } elseif ($fault > 0) {
            $mapStatus = 'fault';
        } elseif ($available === 0 && $total > 0) {
            $mapStatus = 'busy';
        }

        return [
            'id'             => $station->id,
            'name'           => $station->station_name,
            'code'           => $station->station_code,
            'city'           => $station->city,
            'address'        => trim(($station->address_line1 ?? '') . ' ' . ($station->address_line2 ?? '')),
            'latitude'       => $station->latitude ? (float) $station->latitude : null,
            'longitude'      => $station->longitude ? (float) $station->longitude : null,
            'status'         => $station->status,
            'map_status'     => $mapStatus,
            'price_per_hour' => $station->price_per_hour,
            'connectors'     => [
                'total'     => $total,
                'available' => $available,
                'charging'  => $charging,
                'fault'     => $fault,
            ],
        ];
    });

    return Inertia::render('AdminPages/StationMap', [
        'stations' => $stations,
    ]);
}
}