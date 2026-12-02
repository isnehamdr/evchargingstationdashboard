// import AdminWrapper from '@/AdminDashboard/AdminWrapper';
// import { Head, Link, usePage } from '@inertiajs/react';

// function BackIcon(props) {
//     return (
//         <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2" {...props}>
//             <path d="M19 12H5M12 19l-7-7 7-7" strokeLinecap="round" strokeLinejoin="round" />
//         </svg>
//     );
// }

// const BRAND = {
//     green: '#00C368',
//     greenDark: '#00A857',
//     red: '#EF4444',
//     gray: '#D1D5DB',
// };

// const CONNECTOR_STYLES = {
//     available: { bg: '#E7F9EF', text: BRAND.greenDark },
//     charging: { bg: BRAND.green, text: '#FFFFFF' },
//     fault: { bg: BRAND.red, text: '#FFFFFF' },
//     offline: { bg: BRAND.gray, text: '#6B7280' },
// };

// export default function StationManage() {
//     const { station } = usePage().props;
//     const connectors = station.connectors || [];

//     return (
//         <AdminWrapper
//             title={station.station_name}
//             actions={
//                 <Link
//                     href="/admin-station"
//                     className="inline-flex items-center gap-1.5 rounded-xl border border-black/[0.08] px-3.5 py-2 text-sm font-semibold text-[#0B1A16] transition hover:bg-[#F4FAF7]"
//                 >
//                     <BackIcon />
//                     Back to Stations
//                 </Link>
//             }
//         >
//             <Head title={station.station_name} />

//             <div className="grid gap-4 lg:grid-cols-3">
//                 {/* ---------- Connectors ---------- */}
//                 <div className="rounded-2xl border border-black/[0.06] bg-white p-6 lg:col-span-2">
//                     <h3 className="text-sm font-semibold text-[#0B1A16]">Connectors ({connectors.length})</h3>

//                     {connectors.length === 0 ? (
//                         <p className="mt-4 text-sm text-[#0B1A16]/45">No connectors added for this station yet.</p>
//                     ) : (
//                         <div className="mt-4 flex flex-col gap-2">
//                             {connectors.map((c) => {
//                                 const style = CONNECTOR_STYLES[c.status] || CONNECTOR_STYLES.offline;
//                                 return (
//                                     <div
//                                         key={c.id ?? c.label}
//                                         className="flex items-center justify-between rounded-xl border border-black/[0.06] px-4 py-3"
//                                     >
//                                         <div>
//                                             <p className="text-sm font-semibold text-[#0B1A16]">{c.label}</p>
//                                             <p className="text-xs text-[#0B1A16]/50">
//                                                 {c.type} {c.power_kw ? `· ${c.power_kw} kW` : ''}
//                                             </p>
//                                         </div>
//                                         <span
//                                             className="rounded-full px-2.5 py-1 text-xs font-semibold capitalize"
//                                             style={{ backgroundColor: style.bg, color: style.text }}
//                                         >
//                                             {c.status}
//                                         </span>
//                                     </div>
//                                 );
//                             })}
//                         </div>
//                     )}
//                 </div>

//                 {/* ---------- Station info ---------- */}
//                 <div className="rounded-2xl border border-black/[0.06] bg-white p-6">
//                     <h3 className="text-sm font-semibold text-[#0B1A16]">Station info</h3>
//                     <dl className="mt-4 space-y-2 text-sm">
//                         <div className="flex justify-between gap-2">
//                             <dt className="text-[#0B1A16]/50">Code</dt>
//                             <dd className="font-medium text-[#0B1A16]">{station.station_code || '—'}</dd>
//                         </div>
//                         <div className="flex justify-between gap-2">
//                             <dt className="text-[#0B1A16]/50">Status</dt>
//                             <dd className="font-medium capitalize text-[#0B1A16]">{station.status}</dd>
//                         </div>
//                         <div className="flex justify-between gap-2">
//                             <dt className="text-[#0B1A16]/50">City</dt>
//                             <dd className="font-medium text-[#0B1A16]">{station.city || '—'}</dd>
//                         </div>
//                         <div className="flex justify-between gap-2">
//                             <dt className="text-[#0B1A16]/50">Operator</dt>
//                             <dd className="font-medium text-[#0B1A16]">{station.operator_name || '—'}</dd>
//                         </div>
//                     </dl>
//                 </div>
//             </div>
//         </AdminWrapper>
//     );
// }

import AdminWrapper from '@/AdminDashboard/AdminWrapper';
import { Head, Link, useForm, usePage, router } from '@inertiajs/react';
import { useState } from 'react';

function BackIcon(props) {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2" {...props}>
            <path d="M19 12H5M12 19l-7-7 7-7" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
    );
}

const BRAND = {
    green: '#02C468',
    greenDark: '#019654',
    red: '#EF4444',
    gray: '#D1D5DB',
    soft: '#F4FAF7',
    amber: '#B45309',
};

const CONNECTOR_STYLES = {
    available: { bg: '#E7F9EF', text: BRAND.greenDark, label: 'Available' },
    charging:  { bg: BRAND.green, text: '#FFFFFF', label: 'Charging' },
    fault:     { bg: BRAND.red, text: '#FFFFFF', label: 'Fault' },
    offline:   { bg: BRAND.gray, text: '#6B7280', label: 'Offline' },
};

const STATUS_OPTIONS = ['available', 'charging', 'fault', 'offline'];

export default function StationManage() {
    const { station } = usePage().props;
    const connectors = station.connectors || [];
    const [updatingId, setUpdatingId] = useState(null);

    const { data, setData, put, processing, errors, recentlySuccessful } = useForm({
        price_per_hour: station.price_per_hour ?? 100,
        peak_start: station.peak_start ? String(station.peak_start).substring(0, 5) : '',
        peak_end: station.peak_end ? String(station.peak_end).substring(0, 5) : '',
        peak_multiplier: station.peak_multiplier ?? 1.0,
    });

    const submitPricing = (e) => {
        e.preventDefault();
        put(`/ourstation/${station.id}`, { preserveScroll: true });
    };

    const setConnectorStatus = (connectorId, status) => {
        setUpdatingId(connectorId);
        router.put(
            `/ourstation/${station.id}/connectors/${connectorId}/status`,
            { status },
            {
                preserveScroll: true,
                onFinish: () => setUpdatingId(null),
            }
        );
    };

    return (
        <AdminWrapper
            title={station.station_name}
            actions={
                <Link
                    href="/admin-station"
                    className="inline-flex items-center gap-1.5 rounded-xl border border-black/[0.08] px-3.5 py-2 text-sm font-semibold text-[#0B1A16] transition hover:bg-[#F4FAF7]"
                >
                    <BackIcon />
                    Back to Stations
                </Link>
            }
        >
            <Head title={station.station_name} />

            <div className="grid gap-4 lg:grid-cols-3">
                {/* ---------- Connectors + Simulator ---------- */}
                <div className="rounded-2xl border border-black/[0.06] bg-white p-6 lg:col-span-2">
                    <div className="flex items-center justify-between">
                        <h3 className="text-sm font-semibold text-[#0B1A16]">
                            Connectors ({connectors.length})
                        </h3>
                        <span className="rounded-full bg-[#F4FAF7] px-2.5 py-1 text-[11px] font-semibold text-[#019654]">
                            OCPP Simulator
                        </span>
                    </div>
                    <p className="mt-1 text-xs text-[#0B1A16]/50">
                        Simulate charger status changes (as if the station sent an OCPP StatusNotification)
                    </p>

                    {connectors.length === 0 ? (
                        <p className="mt-4 text-sm text-[#0B1A16]/45">
                            No connectors added for this station yet.
                        </p>
                    ) : (
                        <div className="mt-4 flex flex-col gap-3">
                            {connectors.map((c) => {
                                const style = CONNECTOR_STYLES[c.status] || CONNECTOR_STYLES.offline;
                                const isUpdating = updatingId === c.id;

                                return (
                                    <div
                                        key={c.id ?? c.label}
                                        className="rounded-xl border border-black/[0.06] px-4 py-3"
                                    >
                                        <div className="flex items-center justify-between gap-3">
                                            <div>
                                                <p className="text-sm font-semibold text-[#0B1A16]">
                                                    {c.label}
                                                </p>
                                                <p className="text-xs text-[#0B1A16]/50">
                                                    {c.type}
                                                    {c.power_kw ? ` · ${c.power_kw} kW` : ''}
                                                </p>
                                            </div>
                                            <span
                                                className="rounded-full px-2.5 py-1 text-xs font-semibold capitalize"
                                                style={{
                                                    backgroundColor: style.bg,
                                                    color: style.text,
                                                }}
                                            >
                                                {style.label}
                                            </span>
                                        </div>

                                        {/* Simulator buttons */}
                                        <div className="mt-3 flex flex-wrap gap-2">
                                            {STATUS_OPTIONS.map((status) => {
                                                const active = c.status === status;
                                                const opt = CONNECTOR_STYLES[status];
                                                return (
                                                    <button
                                                        key={status}
                                                        type="button"
                                                        disabled={isUpdating || active}
                                                        onClick={() => setConnectorStatus(c.id, status)}
                                                        className="rounded-lg px-3 py-1.5 text-xs font-semibold capitalize transition disabled:opacity-40"
                                                        style={{
                                                            backgroundColor: active ? opt.bg : '#F4FAF7',
                                                            color: active ? opt.text : '#0B1A16',
                                                            border: active ? 'none' : '1px solid rgba(0,0,0,0.06)',
                                                        }}
                                                    >
                                                        {isUpdating && !active ? '...' : status}
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>

                {/* ---------- Station info ---------- */}
                <div className="rounded-2xl border border-black/[0.06] bg-white p-6">
                    <h3 className="text-sm font-semibold text-[#0B1A16]">Station info</h3>
                    <dl className="mt-4 space-y-2 text-sm">
                        <div className="flex justify-between gap-2">
                            <dt className="text-[#0B1A16]/50">Code</dt>
                            <dd className="font-medium text-[#0B1A16]">{station.station_code || '—'}</dd>
                        </div>
                        <div className="flex justify-between gap-2">
                            <dt className="text-[#0B1A16]/50">Status</dt>
                            <dd className="font-medium capitalize text-[#0B1A16]">{station.status}</dd>
                        </div>
                        <div className="flex justify-between gap-2">
                            <dt className="text-[#0B1A16]/50">City</dt>
                            <dd className="font-medium text-[#0B1A16]">{station.city || '—'}</dd>
                        </div>
                        <div className="flex justify-between gap-2">
                            <dt className="text-[#0B1A16]/50">Operator</dt>
                            <dd className="font-medium text-[#0B1A16]">{station.operator_name || '—'}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            {/* ---------- Dynamic Pricing (keep existing) ---------- */}
            <div className="mt-6 rounded-2xl border border-black/[0.06] bg-white p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h3 className="text-sm font-semibold text-[#0B1A16]">Dynamic Pricing</h3>
                        <p className="mt-1 text-xs text-[#0B1A16]/50">
                            Set higher prices during peak hours
                        </p>
                    </div>
                    {recentlySuccessful && (
                        <span className="text-xs font-medium text-green-600">Saved</span>
                    )}
                </div>

                <form onSubmit={submitPricing} className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label className="mb-1.5 block text-xs font-medium text-[#0B1A16]/70">
                            Base Price (Rs / hour)
                        </label>
                        <input
                            type="number"
                            step="1"
                            min="20"
                            value={data.price_per_hour}
                            onChange={(e) => setData('price_per_hour', e.target.value)}
                            className="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm focus:border-[#02C468] focus:outline-none"
                        />
                    </div>
                    <div>
                        <label className="mb-1.5 block text-xs font-medium text-[#0B1A16]/70">
                            Peak Start
                        </label>
                        <input
                            type="time"
                            value={data.peak_start}
                            onChange={(e) => setData('peak_start', e.target.value)}
                            className="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm focus:border-[#02C468] focus:outline-none"
                        />
                    </div>
                    <div>
                        <label className="mb-1.5 block text-xs font-medium text-[#0B1A16]/70">
                            Peak End
                        </label>
                        <input
                            type="time"
                            value={data.peak_end}
                            onChange={(e) => setData('peak_end', e.target.value)}
                            className="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm focus:border-[#02C468] focus:outline-none"
                        />
                    </div>
                    <div>
                        <label className="mb-1.5 block text-xs font-medium text-[#0B1A16]/70">
                            Peak Multiplier
                        </label>
                        <input
                            type="number"
                            step="0.1"
                            min="1"
                            max="5"
                            value={data.peak_multiplier}
                            onChange={(e) => setData('peak_multiplier', e.target.value)}
                            className="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm focus:border-[#02C468] focus:outline-none"
                        />
                    </div>
                    <div className="sm:col-span-2 lg:col-span-4">
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-xl px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-60"
                            style={{ backgroundColor: BRAND.green }}
                        >
                            {processing ? 'Saving...' : 'Save Pricing'}
                        </button>
                    </div>
                </form>
            </div>
        </AdminWrapper>
    );
}