import AdminWrapper from '@/AdminDashboard/AdminWrapper';
import { Head, Link } from '@inertiajs/react';

/**
 * ChargeSathi — Dashboard (operator home)
 * Fully dynamic version with Sustainability Impact
 */

const BRAND = {
    green: '#02C468',
    greenDark: '#019654',
    ink: '#0B1A16',
    soft: '#F4FAF7',
    amber: '#B45309',
    amberSoft: '#FEF3C7',
    red: '#B91C1C',
    redSoft: '#FEE2E2',
    blue: '#1D4ED8',
    blueSoft: '#DBEAFE',
    slate: '#4B5563',
};

const STATUS_STYLES = {
    Available: { color: BRAND.greenDark, bg: BRAND.soft },
    Busy: { color: BRAND.amber, bg: BRAND.amberSoft },
    Fault: { color: BRAND.red, bg: BRAND.redSoft },
    Offline: { color: BRAND.slate, bg: '#F3F4F6' },
};

const SEVERITY_STYLES = {
    critical: { color: BRAND.red, bg: BRAND.redSoft, label: 'Critical' },
    warning: { color: BRAND.amber, bg: BRAND.amberSoft, label: 'Warning' },
    info: { color: BRAND.blue, bg: BRAND.blueSoft, label: 'Info' },
    fault: { color: BRAND.red, bg: BRAND.redSoft, label: 'Critical' },
    busy: { color: BRAND.amber, bg: BRAND.amberSoft, label: 'Warning' },
};

function ClockIcon(props) {
    return (
        <svg viewBox="0 0 24 24" className="h-3.5 w-3.5" fill="none" stroke="currentColor" strokeWidth="1.8" {...props}>
            <circle cx="12" cy="12" r="8.5" />
            <path d="M12 7.5V12l3 2" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
    );
}

function PlugIcon(props) {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="1.8" {...props}>
            <path d="M9 3v5M15 3v5M7 8h10v3a5 5 0 0 1-5 5 5 5 0 0 1-5-5V8Z" strokeLinejoin="round" />
            <path d="M12 16v5" strokeLinecap="round" />
        </svg>
    );
}

function PlusIcon(props) {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2" {...props}>
            <path d="M12 5v14M5 12h14" strokeLinecap="round" />
        </svg>
    );
}

function CalendarIcon(props) {
    return (
        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="1.8" {...props}>
            <rect x="3.5" y="5" width="17" height="16" rx="2" />
            <path d="M8 3v4M16 3v4M3.5 10h17" strokeLinecap="round" />
        </svg>
    );
}

function Card({ title, action, children, className = '' }) {
    return (
        <div className={`rounded-2xl border border-black/5 bg-white p-6 ${className}`}>
            {title && (
                <div className="flex items-center justify-between">
                    <h3 className="text-sm font-semibold text-[#0B1A16]">{title}</h3>
                    {action}
                </div>
            )}
            {children}
        </div>
    );
}

function HeaderButton({ href, icon, children, primary = false }) {
    return (
        <Link
            href={href}
            className={`inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-sm font-semibold transition ${
                primary
                    ? 'text-white hover:brightness-95'
                    : 'border border-black/10 text-[#0B1A16] hover:bg-[#F4FAF7]'
            }`}
            style={primary ? { backgroundColor: BRAND.green } : undefined}
        >
            {icon}
            {children}
        </Link>
    );
}

export default function Dashboard({
    kpis = [],
    weeklySessions = [],
    stations = [],
    recentBookings = [],
    paymentSplit = [],
    connectorMix = [],
    alerts = [],
    summary = {},
    impact = { all_time: {}, this_month: {} },
    liveSessions = [],
    stationsInUse = []
}) {
    const maxSessions = Math.max(...weeklySessions.map((d) => d.value), 1);

    const paymentColors = {
        eSewa: BRAND.green,
        Khalti: BRAND.blue,
        Cash: BRAND.slate,
        esewa: BRAND.green,
        khalti: BRAND.blue,
        cash: BRAND.slate,
    };

    return (
        <AdminWrapper
            title="Dashboard"
            actions={
                <>
                    <HeaderButton href="/admin-station/map" icon={<PlusIcon />}>
                        Map view
                    </HeaderButton>
                    <HeaderButton href="/admin-station" icon={<PlusIcon />}>
                        Add station
                    </HeaderButton>
                    <HeaderButton href="/admin-booking" icon={<CalendarIcon />} primary>
                        New booking
                    </HeaderButton>
                </>
            }
        >
            <Head title="Dashboard" />

            {/* ---------- KPI cards ---------- */}
            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                {kpis.map((kpi) => (
                    <div key={kpi.label} className="rounded-2xl border border-black/5 bg-white p-5">
                        <p className="text-xs font-medium text-[#0B1A16]/50">{kpi.label}</p>
                        <p className="mt-2 text-2xl font-bold tracking-tight text-[#0B1A16]">{kpi.value}</p>
                        <p className="mt-1 text-xs" style={{ color: BRAND.greenDark }}>
                            {kpi.sub}
                        </p>
                    </div>
                ))}
            </div>

            {/* ---------- Sustainability Impact ---------- */}
            <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div className="rounded-2xl border border-black/5 bg-gradient-to-br from-[#F0FDF4] to-white p-5">
                    <p className="text-xs font-medium text-[#0B1A16]/50">CO₂ avoided (this month)</p>
                    <p className="mt-2 text-2xl font-bold tracking-tight text-[#0B1A16]">
                        {impact.this_month?.co2_kg ?? 0}{' '}
                        <span className="text-base font-semibold">kg</span>
                    </p>
                    <p className="mt-1 text-xs" style={{ color: BRAND.greenDark }}>
                        ≈ {impact.this_month?.trees ?? 0} trees planted
                    </p>
                </div>

                <div className="rounded-2xl border border-black/5 bg-white p-5">
                    <p className="text-xs font-medium text-[#0B1A16]/50">Clean energy delivered</p>
                    <p className="mt-2 text-2xl font-bold tracking-tight text-[#0B1A16]">
                        {impact.this_month?.total_kwh ?? 0}{' '}
                        <span className="text-base font-semibold">kWh</span>
                    </p>
                    <p className="mt-1 text-xs text-[#0B1A16]/50">This month</p>
                </div>

                <div className="rounded-2xl border border-black/5 bg-white p-5">
                    <p className="text-xs font-medium text-[#0B1A16]/50">Total CO₂ avoided</p>
                    <p className="mt-2 text-2xl font-bold tracking-tight text-[#0B1A16]">
                        {impact.all_time?.co2_kg ?? 0}{' '}
                        <span className="text-base font-semibold">kg</span>
                    </p>
                    <p className="mt-1 text-xs text-[#0B1A16]/50">
                        {impact.all_time?.co2_tonnes ?? 0} tonnes lifetime
                    </p>
                </div>

                <div className="rounded-2xl border border-black/5 bg-white p-5">
                    <p className="text-xs font-medium text-[#0B1A16]/50">Green sessions</p>
                    <p className="mt-2 text-2xl font-bold tracking-tight text-[#0B1A16]">
                        {impact.all_time?.sessions ?? 0}
                    </p>
                    <p className="mt-1 text-xs text-[#0B1A16]/50">Completed & paid</p>
                </div>
            </div>


            {/* ---------- Live Charging Sessions ---------- */}
{liveSessions.length > 0 && (
    <Card
        title="Live Charging Sessions"
        action={
            <span className="text-xs text-[#0B1A16]/40">
                {liveSessions.length} active now
            </span>
        }
        className="mt-6"
    >
        <div className="mt-2 overflow-x-auto">
            <table className="w-full min-w-[600px] text-left text-sm">
                <thead>
                    <tr className="text-xs uppercase tracking-wide text-[#0B1A16]/40">
                        <th className="pb-3 font-medium">Driver</th>
                        <th className="pb-3 font-medium">Station</th>
                        <th className="pb-3 font-medium">Time Slot</th>
                        <th className="pb-3 font-medium">Elapsed</th>
                        <th className="pb-3 font-medium">Est. Cost</th>
                        <th className="pb-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-black/5">
                    {liveSessions.map((s) => (
                        <tr key={s.id}>
                            <td className="py-3 font-medium text-[#0B1A16]">{s.driver}</td>
                            <td className="py-3 text-[#0B1A16]/70">{s.station}</td>
                            <td className="py-3 text-[#0B1A16]/70">{s.slot}</td>
                            <td className="py-3 text-[#0B1A16]/70">
                                <span className="inline-flex items-center gap-1.5">
                                    <span className="h-2 w-2 rounded-full bg-green-500 animate-pulse"></span>
                                    {s.elapsed}
                                </span>
                            </td>
                            <td className="py-3 font-medium text-[#0B1A16]">{s.est_cost}</td>
                            <td className="py-3">
                                <span className="rounded-full bg-[#E7F9EF] px-2.5 py-1 text-xs font-semibold text-[#019654]">
                                    {s.status}
                                </span>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    </Card>
)}


{/* ---------- Stations currently in use ---------- */}
{stationsInUse.length > 0 && (
    <Card
        title="Stations in use right now"
        action={
            <span className="text-xs text-[#0B1A16]/40">
                {stationsInUse.length} station{stationsInUse.length > 1 ? 's' : ''} busy
            </span>
        }
        className="mt-6"
    >
        <div className="mt-2 space-y-4">
            {stationsInUse.map((st) => {
                const pct = st.total > 0 ? Math.round((st.used / st.total) * 100) : 0;

                return (
                    <div
                        key={st.id}
                        className="rounded-xl border border-black/5 bg-[#F4FAF7] p-4"
                    >
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <p className="font-semibold text-[#0B1A16]">{st.name}</p>
                                <p className="mt-0.5 text-xs text-[#0B1A16]/55">
                                    {st.used} of {st.total} connectors in use
                                    {st.free > 0 ? ` · ${st.free} free` : ' · Full'}
                                </p>
                            </div>
                            <span className="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-[#019654]">
                                {pct}% used
                            </span>
                        </div>

                        {/* Occupancy bar */}
                        <div className="mt-3 h-2 w-full overflow-hidden rounded-full bg-white">
                            <div
                                className="h-full rounded-full"
                                style={{
                                    width: `${pct}%`,
                                    backgroundColor: pct >= 90 ? '#B91C1C' : '#02C468',
                                }}
                            />
                        </div>

                        {/* Current sessions at this station */}
                        <ul className="mt-3 space-y-1.5">
                            {st.sessions.map((sess, i) => (
                                <li
                                    key={i}
                                    className="flex items-center justify-between text-xs text-[#0B1A16]/75"
                                >
                                    <span className="font-medium text-[#0B1A16]">
                                        {sess.driver}
                                    </span>
                                    <span>{sess.slot}</span>
                                </li>
                            ))}
                        </ul>
                    </div>
                );
            })}
        </div>
    </Card>
)}



            {/* ---------- Chart + station status ---------- */}
            <div className="mt-6 grid gap-4 lg:grid-cols-3">
                <Card
                    title="Sessions this week"
                    action={<span className="text-xs text-[#0B1A16]/40">Mon – Sun</span>}
                    className="lg:col-span-2"
                >
                    <div className="mt-6 flex h-40 items-end gap-3 sm:gap-5">
                        {weeklySessions.map((d) => (
                            <div key={d.day} className="flex flex-1 flex-col items-center gap-2">
                                <div className="flex h-32 w-full items-end">
                                    <div
                                        className="w-full rounded-t-lg transition-all"
                                        style={{
                                            height: `${Math.max((d.value / maxSessions) * 100, 4)}%`,
                                            backgroundColor:
                                                d.value === maxSessions ? BRAND.green : BRAND.soft,
                                        }}
                                    />
                                </div>
                                <span className="text-[11px] text-[#0B1A16]/40">{d.day}</span>
                                <span className="text-[10px] font-medium text-[#0B1A16]/50">
                                    {d.value}
                                </span>
                            </div>
                        ))}
                    </div>
                </Card>

                <Card title="Station status">
                    <ul className="mt-4 space-y-3">
                        {stations.length === 0 ? (
                            <li className="text-sm text-[#0B1A16]/50">No stations yet</li>
                        ) : (
                            stations.map((s) => {
                                const style = STATUS_STYLES[s.status] || STATUS_STYLES.Available;
                                return (
                                    <li key={s.id || s.name} className="flex items-center justify-between">
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium text-[#0B1A16]">
                                                {s.name}
                                            </p>
                                            <p className="text-xs text-[#0B1A16]/45">
                                                {s.free} connectors free
                                            </p>
                                        </div>
                                        <span
                                            className="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold"
                                            style={{
                                                color: style.color,
                                                backgroundColor: style.bg,
                                            }}
                                        >
                                            {s.status}
                                        </span>
                                    </li>
                                );
                            })
                        )}
                    </ul>
                </Card>
            </div>

            {/* ---------- Recent bookings + Alerts ---------- */}
            <div className="mt-6 grid gap-4 lg:grid-cols-3">
                <Card
                    title="Recent bookings"
                    className="lg:col-span-2"
                    action={
                        <Link
                            href="/admin-booking"
                            className="text-xs font-semibold"
                            style={{ color: BRAND.greenDark }}
                        >
                            View all
                        </Link>
                    }
                >
                    <div className="mt-4 overflow-x-auto">
                        <table className="w-full min-w-[520px] text-left text-sm">
                            <thead>
                                <tr className="text-xs uppercase tracking-wide text-[#0B1A16]/40">
                                    <th className="pb-3 font-medium">Driver</th>
                                    <th className="pb-3 font-medium">Station</th>
                                    <th className="pb-3 font-medium">Slot</th>
                                    <th className="pb-3 font-medium">Paid</th>
                                    <th className="pb-3 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-black/5">
                                {recentBookings.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="py-8 text-center text-[#0B1A16]/50"
                                        >
                                            No bookings yet
                                        </td>
                                    </tr>
                                ) : (
                                    recentBookings.map((b) => (
                                        <tr key={b.id}>
                                            <td className="py-3 font-medium text-[#0B1A16]">
                                                {b.driver}
                                            </td>
                                            <td className="py-3 text-[#0B1A16]/70">{b.station}</td>
                                            <td className="py-3 text-[#0B1A16]/70">
                                                <div>{b.slot}</div>
                                                <div className="text-xs text-[#0B1A16]/40">
                                                    {b.date}
                                                </div>
                                            </td>
                                            <td className="py-3 text-[#0B1A16]/70">
                                                {b.paid}{' '}
                                                <span className="text-[#0B1A16]/35">
                                                    · {b.method}
                                                </span>
                                            </td>
                                            <td className="py-3">
                                                <span className="text-xs font-medium text-[#0B1A16]/60">
                                                    {b.status}
                                                </span>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </Card>

                <Card title="Alerts">
                    <ul className="mt-4 space-y-3">
                        {alerts.length === 0 ? (
                            <li className="rounded-xl bg-[#F4FAF7] p-3 text-sm text-[#0B1A16]/60">
                                All systems normal
                            </li>
                        ) : (
                            alerts.map((a, idx) => {
                                const style = SEVERITY_STYLES[a.type] || SEVERITY_STYLES.info;
                                return (
                                    <li
                                        key={idx}
                                        className="rounded-xl p-3"
                                        style={{ backgroundColor: style.bg }}
                                    >
                                        <div className="flex items-center justify-between">
                                            <span
                                                className="text-xs font-semibold"
                                                style={{ color: style.color }}
                                            >
                                                {style.label}
                                            </span>
                                            <span className="text-[11px] text-[#0B1A16]/40">
                                                {a.time}
                                            </span>
                                        </div>
                                        <p className="mt-1 text-sm font-medium text-[#0B1A16]">
                                            {a.title}
                                        </p>
                                        <p className="text-xs text-[#0B1A16]/55">{a.detail}</p>
                                    </li>
                                );
                            })
                        )}
                    </ul>
                </Card>
            </div>

            {/* ---------- Payment split + Connector mix ---------- */}
            <div className="mt-6 grid gap-4 lg:grid-cols-2">
                <Card title="Revenue by method (This month)">
                    <ul className="mt-4 space-y-3">
                        {paymentSplit.length === 0 ? (
                            <li className="text-sm text-[#0B1A16]/50">No payments yet</li>
                        ) : (
                            paymentSplit.map((p) => (
                                <li key={p.label}>
                                    <div className="mb-1 flex items-center justify-between text-xs">
                                        <span className="font-medium text-[#0B1A16]/70">
                                            {p.label}
                                        </span>
                                        <span className="font-semibold text-[#0B1A16]">
                                            {p.pct}% · Rs {Number(p.total || 0).toLocaleString()}
                                        </span>
                                    </div>
                                    <div className="h-1.5 w-full overflow-hidden rounded-full bg-[#F4FAF7]">
                                        <div
                                            className="h-full rounded-full"
                                            style={{
                                                width: `${p.pct}%`,
                                                backgroundColor:
                                                    paymentColors[p.label] || BRAND.green,
                                            }}
                                        />
                                    </div>
                                </li>
                            ))
                        )}
                    </ul>
                </Card>

                <Card title="Connector mix">
                    <ul className="mt-4 space-y-3">
                        {connectorMix.length === 0 ? (
                            <li className="text-sm text-[#0B1A16]/50">No connectors yet</li>
                        ) : (
                            connectorMix.map((c) => (
                                <li
                                    key={c.label}
                                    className="flex items-center justify-between"
                                >
                                    <span className="inline-flex items-center gap-2 text-sm text-[#0B1A16]/70">
                                        <PlugIcon className="text-[#0B1A16]/35" />
                                        {c.label}
                                    </span>
                                    <span className="text-sm font-semibold text-[#0B1A16]">
                                        {c.pct}%
                                    </span>
                                </li>
                            ))
                        )}
                    </ul>
                </Card>
            </div>
        </AdminWrapper>
    );
}