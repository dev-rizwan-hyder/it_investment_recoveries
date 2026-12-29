@extends('employee.layouts.app')

@section('title', 'My Time Clock — Employee Portal')
@section('page_title', 'My Time Clock')

@section('content')
@if(!$squareLinked)
    <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-xs font-bold flex items-center gap-2">
        <i class="fa-solid fa-triangle-exclamation text-amber-500"></i>
        <span>Timecard saved locally (account not linked to Square).</span>
    </div>
@endif

@if($errors->any())
    <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-bold flex items-center gap-2">
        <i class="fa-solid fa-circle-exclamation text-rose-500"></i>
        <span>{{ $errors->first() }}</span>
    </div>
@endif

@php
    $state = $clockStatus['state'];
    $geo = $geofence ?? ['enabled' => false, 'check_actions' => []];
    $geoEnabled = !empty($geo['enabled']);
    $statusBadge = match ($clockStatus['status']) {
        'clocked_in' => ['label' => 'Clocked In', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'on_break' => ['label' => 'On Break' . ($clockStatus['break_is_paid'] ? ' (Paid)' : ' (Unpaid)'), 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
        'clocked_out' => ['label' => 'Clocked Out', 'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
        default => ['label' => 'Not Clocked In', 'class' => 'bg-rose-50 text-rose-700 border-rose-200'],
    };
@endphp

@if($geoEnabled)
    <div id="geoBanner" class="rounded-xl bg-slate-100 border border-slate-200 text-slate-700 px-4 py-3 text-xs font-bold flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <i id="geoIcon" class="fa-solid fa-location-crosshairs text-slate-500"></i>
            <span id="geoStatusText">Checking your location relative to {{ $geo['label'] }} ({{ $geo['radius_meters'] }}m radius)...</span>
        </div>
        <button type="button" onclick="refreshGeoLocation()"
            class="px-3 py-1 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-[11px] font-bold transition-colors">
            <i class="fa-solid fa-rotate-right mr-1"></i> Refresh Location
        </button>
    </div>
@endif

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">{{ $today }} &bull; {{ $timezone }}</p>
            <h2 class="text-lg font-black text-slate-900 mt-0.5">{{ $employee->name }}</h2>
        </div>
        <span class="px-3 py-1 rounded-full border text-xs font-bold {{ $statusBadge['class'] }}">
            {{ $statusBadge['label'] }}
        </span>
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Worked Today</p>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ $clockStatus['worked_formatted'] }}</p>
        </div>
        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Break Today</p>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ $clockStatus['break_formatted'] }}</p>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3 pt-2">
        @if(in_array($state, ['none', 'out'], true))
            <form method="POST" action="{{ route('employee.clock.action') }}" class="clock-action-form" data-action="checkin">
                @csrf
                <input type="hidden" name="action" value="checkin">
                @if($geoEnabled)
                    <input type="hidden" name="latitude" class="geo-lat">
                    <input type="hidden" name="longitude" class="geo-lng">
                @endif
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider shadow-sm transition-colors">
                    <i class="fa-solid fa-right-to-bracket mr-1.5"></i> Clock In
                </button>
            </form>
        @elseif($state === 'working')
            <form method="POST" action="{{ route('employee.clock.action') }}" class="clock-action-form" data-action="paid_break">
                @csrf
                <input type="hidden" name="action" value="paid_break">
                @if($geoEnabled)
                    <input type="hidden" name="latitude" class="geo-lat">
                    <input type="hidden" name="longitude" class="geo-lng">
                @endif
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-black uppercase tracking-wider shadow-sm transition-colors">
                    <i class="fa-solid fa-mug-hot mr-1.5"></i> Paid Break
                </button>
            </form>
            <form method="POST" action="{{ route('employee.clock.action') }}" class="clock-action-form" data-action="unpaid_break">
                @csrf
                <input type="hidden" name="action" value="unpaid_break">
                @if($geoEnabled)
                    <input type="hidden" name="latitude" class="geo-lat">
                    <input type="hidden" name="longitude" class="geo-lng">
                @endif
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-black uppercase tracking-wider shadow-sm transition-colors">
                    <i class="fa-solid fa-utensils mr-1.5"></i> Unpaid Break
                </button>
            </form>
            <form method="POST" action="{{ route('employee.clock.action') }}" class="clock-action-form" data-action="checkout">
                @csrf
                <input type="hidden" name="action" value="checkout">
                @if($geoEnabled)
                    <input type="hidden" name="latitude" class="geo-lat">
                    <input type="hidden" name="longitude" class="geo-lng">
                @endif
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black uppercase tracking-wider shadow-sm transition-colors">
                    <i class="fa-solid fa-right-from-bracket mr-1.5"></i> Clock Out
                </button>
            </form>
        @elseif($state === 'break')
            <form method="POST" action="{{ route('employee.clock.action') }}" class="clock-action-form" data-action="end_break">
                @csrf
                <input type="hidden" name="action" value="end_break">
                @if($geoEnabled)
                    <input type="hidden" name="latitude" class="geo-lat">
                    <input type="hidden" name="longitude" class="geo-lng">
                @endif
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#153d77] hover:bg-[#0f2d59] text-white text-xs font-black uppercase tracking-wider shadow-sm transition-colors">
                    <i class="fa-solid fa-play mr-1.5"></i> End Break
                </button>
            </form>
        @endif
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Today's Punch Log</h3>
    </div>
    @if(empty($clockStatus['entries']))
        <p class="p-5 text-xs text-slate-500">No punches recorded for this shift yet.</p>
    @else
        <div class="divide-y divide-slate-100">
            @foreach($clockStatus['entries'] as $entry)
                <div class="px-5 py-3 flex items-center justify-between text-xs">
                    <span class="font-bold uppercase tracking-wider text-slate-700">
                        {{ $entry['type'] ?? 'entry' }}
                        @if(($entry['type'] ?? '') === 'break')
                            <span class="ml-1 text-[10px] font-semibold text-slate-400">({{ ($entry['is_paid'] ?? false) ? 'Paid' : 'Unpaid' }})</span>
                        @endif
                    </span>
                    <span class="font-mono font-semibold text-slate-500">
                        {{ $entry['date'] ?? $today }} {{ $entry['time'] ?? '' }}
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</div>

@if($geoEnabled)
<script>
    (function () {
        const geoConfig = @json($geo);
        const banner = document.getElementById('geoBanner');
        const icon = document.getElementById('geoIcon');
        const text = document.getElementById('geoStatusText');
        let lastCoords = null;

        function setBanner(tone, iconClass, message) {
            if (!banner || !icon || !text) return;
            banner.className = 'rounded-xl px-4 py-3 text-xs font-bold flex flex-wrap items-center justify-between gap-3 border ' + tone;
            icon.className = 'fa-solid ' + iconClass;
            text.textContent = message;
        }

        function haversineMeters(lat1, lng1, lat2, lng2) {
            const R = 6371000;
            const toRad = (deg) => (deg * Math.PI) / 180;
            const dPhi = toRad(lat2 - lat1);
            const dLambda = toRad(lng2 - lng1);
            const a = Math.sin(dPhi / 2) ** 2 +
                Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * (Math.sin(dLambda / 2) ** 2);
            return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a))));
        }

        function applyCoords(lat, lng) {
            lastCoords = { lat, lng };
            document.querySelectorAll('.geo-lat').forEach((el) => { el.value = lat; });
            document.querySelectorAll('.geo-lng').forEach((el) => { el.value = lng; });

            const dist = haversineMeters(lat, lng, Number(geoConfig.latitude), Number(geoConfig.longitude));
            const radius = Number(geoConfig.radius_meters);
            if (dist <= radius) {
                setBanner(
                    'bg-emerald-50 border-emerald-200 text-emerald-800',
                    'fa-circle-check text-emerald-600',
                    `Location verified (${dist}m from ${geoConfig.label}, allowed within ${radius}m).`
                );
            } else {
                setBanner(
                    'bg-rose-50 border-rose-200 text-rose-800',
                    'fa-location-dot text-rose-600',
                    `Outside allowed area (${dist}m from ${geoConfig.label}; must be within ${radius}m).`
                );
            }
        }

        function fetchPosition(onDone) {
            if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                setBanner('bg-amber-50 border-amber-200 text-amber-800', 'fa-lock text-amber-600', 'HTTPS required for GPS location verification.');
                if (onDone) onDone(false);
                return;
            }
            if (!navigator.geolocation) {
                setBanner('bg-rose-50 border-rose-200 text-rose-800', 'fa-triangle-exclamation text-rose-600', 'Geolocation is not supported by this browser.');
                if (onDone) onDone(false);
                return;
            }

            setBanner('bg-slate-100 border-slate-200 text-slate-700', 'fa-spinner fa-spin text-slate-500', 'Requesting GPS location...');

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    applyCoords(pos.coords.latitude, pos.coords.longitude);
                    if (onDone) onDone(true);
                },
                (err) => {
                    if (err.code === err.PERMISSION_DENIED) {
                        setBanner('bg-rose-50 border-rose-200 text-rose-800', 'fa-ban text-rose-600', 'Allow location access in your browser to clock in.');
                    } else if (err.code === err.POSITION_UNAVAILABLE) {
                        setBanner('bg-amber-50 border-amber-200 text-amber-800', 'fa-triangle-exclamation text-amber-600', 'Location unavailable. Please check device GPS and try again.');
                    } else if (err.code === err.TIMEOUT) {
                        setBanner('bg-amber-50 border-amber-200 text-amber-800', 'fa-hourglass-end text-amber-600', 'Location request timed out. Tap Refresh Location to try again.');
                    } else {
                        setBanner('bg-rose-50 border-rose-200 text-rose-800', 'fa-triangle-exclamation text-rose-600', 'Could not determine your location.');
                    }
                    if (onDone) onDone(false);
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }

        window.refreshGeoLocation = () => fetchPosition();

        document.querySelectorAll('.clock-action-form').forEach((form) => {
            form.addEventListener('submit', (e) => {
                const action = form.dataset.action || '';
                const mustCheck = Array.isArray(geoConfig.check_actions) && geoConfig.check_actions.includes(action);
                if (!mustCheck || lastCoords) return;

                e.preventDefault();
                fetchPosition((ok) => {
                    if (ok) {
                        form.submit();
                    }
                });
            });
        });

        fetchPosition();
    })();
</script>
@endif
@endsection
