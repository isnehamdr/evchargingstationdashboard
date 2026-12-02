import AdminWrapper from '@/AdminDashboard/AdminWrapper';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { MapContainer, TileLayer, Marker, Popup, useMap } from 'react-leaflet';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Fix default marker icons in Vite
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

const BRAND = {
    green: '#02C468',
    greenDark: '#019654',
    ink: '#0B1A16',
    soft: '#F4FAF7',
    amber: '#B45309',
    red: '#B91C1C',
    slate: '#4B5563',
};

const STATUS_CONFIG = {
    available: { label: 'Available', color: '#02C468', bg: '#E7F9EF' },
    busy:      { label: 'Busy',      color: '#B45309', bg: '#FEF3C7' },
    fault:     { label: 'Fault',     color: '#B91C1C', bg: '#FEE2E2' },
    offline:   { label: 'Offline',   color: '#4B5563', bg: '#F3F4F6' },
};

// Custom colored markers
function createColoredIcon(color) {
    return L.divIcon({
        className: '',
        html: `
            <div style="
                background-color: ${color};
                width: 22px;
                height: 22px;
                border-radius: 50% 50% 50% 0;
                transform: rotate(-45deg);
                border: 2.5px solid white;
                box-shadow: 0 2px 6px rgba(0,0,0,0.3);
            "></div>
        `,
        iconSize: [22, 22],
        iconAnchor: [11, 22],
        popupAnchor: [0, -22],
    });
}

const ICONS = {
    available: createColoredIcon(BRAND.green),
    busy:      createColoredIcon(BRAND.amber),
    fault:     createColoredIcon(BRAND.red),
    offline:   createColoredIcon(BRAND.slate),
};

// Fit map to markers
function FitBounds({ stations }) {
    const map = useMap();

    useEffect(() => {
        const valid = stations.filter((s) => s.latitude && s.longitude);
        if (valid.length === 0) return;

        if (valid.length === 1) {
            map.setView([valid[0].latitude, valid[0].longitude], 14);
            return;
        }

        const bounds = L.latLngBounds(valid.map((s) => [s.latitude, s.longitude]));
        map.fitBounds(bounds, { padding: [50, 50], maxZoom: 14 });
    }, [stations, map]);

    return null;
}

export default function StationMap({ stations = [] }) {
    const [filter, setFilter] = useState('all');

    const validStations = stations.filter((s) => s.latitude && s.longitude);
    const filtered = filter === 'all'
        ? validStations
        : validStations.filter((s) => s.map_status === filter);

    const missingCoords = stations.length - validStations.length;

    // Default center (Pokhara area – change if needed)
    const defaultCenter = [28.2096, 83.9856];

    return (
        <AdminWrapper
            title="Station Map"
            actions={
                <Link
    href="/admin-station"
    className="inline-flex items-center gap-1.5 rounded-full border border-black/10 px-4 py-2 text-sm font-semibold text-[#0B1A16] hover:bg-[#F4FAF7]"
>
    List view
</Link>
            }
        >
            <Head title="Station Map" />

            {/* Filters + Stats */}
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap gap-2">
                    {['all', 'available', 'busy', 'fault', 'offline'].map((key) => {
                        const count = key === 'all'
                            ? validStations.length
                            : validStations.filter((s) => s.map_status === key).length;

                        const isActive = filter === key;
                        const config = STATUS_CONFIG[key] || { label: 'All', color: BRAND.ink };

                        return (
                            <button
                                key={key}
                                onClick={() => setFilter(key)}
                                className={`rounded-full px-3.5 py-1.5 text-xs font-semibold transition ${
                                    isActive ? 'text-white' : 'bg-white text-[#0B1A16]/70 border border-black/10 hover:bg-[#F4FAF7]'
                                }`}
                                style={isActive ? { backgroundColor: key === 'all' ? BRAND.green : config.color } : undefined}
                            >
                                {key === 'all' ? 'All' : config.label} ({count})
                            </button>
                        );
                    })}
                </div>

                {missingCoords > 0 && (
                    <p className="text-xs text-[#0B1A16]/50">
                        {missingCoords} station{missingCoords > 1 ? 's' : ''} missing coordinates
                    </p>
                )}
            </div>

            {/* Map */}
            <div className="overflow-hidden rounded-2xl border border-black/5 bg-white shadow-sm">
                <div className="h-[620px] w-full">
                    <MapContainer
                        center={defaultCenter}
                        zoom={12}
                        style={{ height: '100%', width: '100%' }}
                        scrollWheelZoom={true}
                    >
                        <TileLayer
                            attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                            url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
                        />

                        <FitBounds stations={filtered} />

                        {filtered.map((station) => (
                            <Marker
                                key={station.id}
                                position={[station.latitude, station.longitude]}
                                icon={ICONS[station.map_status] || ICONS.available}
                            >
                                <Popup>
                                    <div className="min-w-[220px] p-1">
                                        <div className="mb-2 flex items-start justify-between gap-2">
                                            <div>
                                                <p className="font-semibold text-[#0B1A16]">{station.name}</p>
                                                <p className="text-xs text-[#0B1A16]/50">{station.code}</p>
                                            </div>
                                            <span
                                                className="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                                style={{
                                                    color: STATUS_CONFIG[station.map_status]?.color,
                                                    backgroundColor: STATUS_CONFIG[station.map_status]?.bg,
                                                }}
                                            >
                                                {STATUS_CONFIG[station.map_status]?.label}
                                            </span>
                                        </div>

                                        <p className="mb-2 text-xs text-[#0B1A16]/70">
                                            {station.address || station.city}
                                        </p>

                                        <div className="mb-3 grid grid-cols-2 gap-1 text-xs">
                                            <div className="rounded-lg bg-[#F4FAF7] px-2 py-1.5 text-center">
                                                <p className="font-semibold text-[#0B1A16]">
                                                    {station.connectors.available}/{station.connectors.total}
                                                </p>
                                                <p className="text-[10px] text-[#0B1A16]/50">Available</p>
                                            </div>
                                            <div className="rounded-lg bg-[#F4FAF7] px-2 py-1.5 text-center">
                                                <p className="font-semibold text-[#0B1A16]">
                                                    Rs {Number(station.price_per_hour || 0).toLocaleString()}
                                                </p>
                                                <p className="text-[10px] text-[#0B1A16]/50">Per hour</p>
                                            </div>
                                        </div>

                                       <Link
    href={`/ourstation/${station.id}`}   // keep this as is (your manage route)
    className="block w-full rounded-lg py-2 text-center text-xs font-semibold text-white"
    style={{ backgroundColor: BRAND.green }}
>
    Manage Station
</Link>
                                    </div>
                                </Popup>
                            </Marker>
                        ))}
                    </MapContainer>
                </div>
            </div>

            {/* Legend */}
            <div className="mt-4 flex flex-wrap items-center gap-4 text-xs text-[#0B1A16]/60">
                {Object.entries(STATUS_CONFIG).map(([key, config]) => (
                    <div key={key} className="flex items-center gap-1.5">
                        <span
                            className="inline-block h-3 w-3 rounded-full border-2 border-white shadow"
                            style={{ backgroundColor: config.color }}
                        />
                        {config.label}
                    </div>
                ))}
            </div>
        </AdminWrapper>
    );
}