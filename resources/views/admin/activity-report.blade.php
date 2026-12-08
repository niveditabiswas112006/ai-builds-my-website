@extends('layouts.studio')

@section('title', 'User Activity Report — AI Builds My Website')

@section('content')
<div class="studio-cream-aurora py-8 sm:py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-6xl mx-auto space-y-6">
        {{-- Mobile-First Header --}}
        <div class="rounded-3xl bg-[#211942] text-white p-6 shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-mono uppercase tracking-wider text-pink-300 mb-1">Owner Mobile Activity Report</p>
                <h1 class="font-display text-2xl sm:text-3xl font-bold">Registrations, Sign-Ins &amp; Sign-Outs</h1>
                <p class="text-xs sm:text-sm text-purple-200 mt-1">
                    Bookmark this page on your phone ("Add to Home Screen") to check live sign-ups, logins, and logouts anytime.
                </p>
            </div>

            <div class="flex flex-wrap gap-2.5">
                <button type="button" data-copy-text="{{ $mobileReportUrl }}" class="min-h-[44px] px-4 py-2 rounded-full bg-white text-[#141029] text-xs font-bold hover:bg-purple-100 transition cursor-pointer">
                    Copy Mobile Link
                </button>
                <a href="{{ route('admin.activity-report.export', $token ? ['token' => $token] : []) }}" class="min-h-[44px] inline-flex items-center px-5 py-2 rounded-full bg-gradient-to-r from-violet-500 to-pink-500 text-white text-xs font-bold hover:opacity-95 transition">
                    Download CSV ↓
                </a>
            </div>
        </div>

        {{-- Live Mobile Push Notification Tip --}}
        <div class="rounded-2xl border {{ $webhookConfigured ? 'border-emerald-200 bg-emerald-50 text-emerald-950' : 'border-purple-200 bg-white text-slate-700' }} p-4 text-xs sm:text-sm">
            @if ($webhookConfigured)
                <strong>Instant Mobile Alerts Active:</strong> New registrations, sign-ins, and sign-outs are pushed to your configured phone webhook in real time.
            @else
                <strong>Want Instant Phone Push Alerts?</strong> Install the free <strong>ntfy</strong> app on iPhone/Android, subscribe to a private topic, and set <code>ADMIN_NOTIFY_WEBHOOK_URL=https://ntfy.sh/your-private-topic</code> in <code>.env</code>. Every signup, login, and logout will immediately notify your phone!
            @endif
        </div>

        {{-- Summary KPIs --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
            <div class="p-4 rounded-2xl bg-white border border-purple-200/80 shadow-sm">
                <p class="text-[11px] font-bold uppercase text-slate-500">Registered Users</p>
                <p class="font-display text-2xl font-bold text-[#141029] mt-1">{{ $stats['total_users'] }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-white border border-emerald-200 shadow-sm">
                <p class="text-[11px] font-bold uppercase text-emerald-700">Sign Ups</p>
                <p class="font-display text-2xl font-bold text-emerald-900 mt-1">{{ $stats['total_signups'] }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-white border border-sky-200 shadow-sm">
                <p class="text-[11px] font-bold uppercase text-sky-700">Sign Ins</p>
                <p class="font-display text-2xl font-bold text-sky-900 mt-1">{{ $stats['total_logins'] }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-white border border-amber-200 shadow-sm">
                <p class="text-[11px] font-bold uppercase text-amber-700">Sign Outs</p>
                <p class="font-display text-2xl font-bold text-amber-900 mt-1">{{ $stats['total_logouts'] }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-white border border-purple-200/80 shadow-sm">
                <p class="text-[11px] font-bold uppercase text-violet-700">Businesses</p>
                <p class="font-display text-2xl font-bold text-[#141029] mt-1">{{ $stats['total_businesses'] }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-white border border-pink-200 shadow-sm">
                <p class="text-[11px] font-bold uppercase text-pink-700">Published Sites</p>
                <p class="font-display text-2xl font-bold text-pink-900 mt-1">{{ $stats['published_sites'] }}</p>
            </div>
        </div>

        {{-- Filter & Search Bar --}}
        <search>
            <form action="{{ route('admin.activity-report') }}" method="GET" class="rounded-2xl bg-white border border-purple-200/80 p-4 shadow-sm flex flex-col sm:flex-row gap-3">
                @if ($token && request()->query('token'))
                    <input type="hidden" name="token" value="{{ request()->query('token') }}">
                @endif
                <div class="flex-1">
                    <label for="q" class="visually-hidden">Search by email or name</label>
                    <input type="search" id="q" name="q" value="{{ $emailSearch }}" placeholder="Search by name or email..." class="studio-input">
                </div>
                <div class="sm:w-48">
                    <label for="event" class="visually-hidden">Filter by event</label>
                    <select id="event" name="event" class="studio-select">
                        <option value="">All Events</option>
                        <option value="registered" @selected($eventFilter === 'registered')>Sign Ups (Registered)</option>
                        <option value="logged_in" @selected($eventFilter === 'logged_in')>Sign Ins (Logged In)</option>
                        <option value="logged_out" @selected($eventFilter === 'logged_out')>Sign Outs (Logged Out)</option>
                        <option value="login_failed" @selected($eventFilter === 'login_failed')>Failed Attempts</option>
                    </select>
                </div>
                <button type="submit" class="min-h-[48px] px-6 rounded-full bg-[#211942] text-white text-sm font-semibold hover:bg-violet-700 transition cursor-pointer">
                    Filter
                </button>
            </form>
        </search>

        {{-- Registered Users List --}}
        <section class="rounded-3xl bg-white border border-purple-200/80 p-5 sm:p-6 shadow-sm">
            <h2 class="font-display text-xl font-bold text-[#141029] mb-4">Registered Accounts ({{ $stats['total_users'] }})</h2>
            @if ($registeredUsers->isEmpty())
                <p class="text-sm text-[#5a5275]">No users have registered yet.</p>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($registeredUsers as $u)
                        <div class="p-3.5 rounded-2xl bg-[#fcf9f3] border border-purple-100 text-xs">
                            <p class="font-bold text-sm text-[#141029]">{{ $u->name }}</p>
                            <p class="font-mono text-violet-800 break-all">{{ $u->email }}</p>
                            <p class="text-slate-500 mt-1">Joined {{ $u->created_at->format('d M Y, h:i A') }} · {{ $u->businesses_count }} business(es)</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Live Activity Timeline (Mobile Cards + Desktop Table) --}}
        <section class="rounded-3xl bg-white border border-purple-200/80 p-5 sm:p-6 shadow-sm">
            <h2 class="font-display text-xl font-bold text-[#141029] mb-4">Login / Logout / Signup Activity Log</h2>

            @if ($logs->isEmpty())
                <p class="text-sm text-[#5a5275]">No authentication activity recorded yet.</p>
            @else
                {{-- Mobile-friendly stacked cards --}}
                <div class="space-y-3 md:hidden">
                    @foreach ($logs as $log)
                        @php
                            $badge = match ($log->event_type) {
                                'registered' => 'bg-emerald-100 text-emerald-800',
                                'logged_in' => 'bg-sky-100 text-sky-800',
                                'logged_out' => 'bg-amber-100 text-amber-800',
                                default => 'bg-rose-100 text-rose-800',
                            };
                        @endphp
                        <div class="p-4 rounded-2xl border border-purple-100 bg-[#fcf9f3] space-y-1.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <strong class="text-sm text-[#141029]">{{ $log->name ?: 'Guest' }}</strong>
                                <span class="badge-status {{ $badge }}">{{ str_replace('_', ' ', ucfirst($log->event_type)) }}</span>
                            </div>
                            <p class="font-mono text-violet-800 break-all">{{ $log->email }}</p>
                            <p class="text-slate-600">{{ $log->occurred_at?->timezone(config('app.timezone'))->format('d M Y, h:i:s A') }} ({{ $log->occurred_at?->diffForHumans() }})</p>
                            <p class="text-[11px] text-slate-400 truncate">IP: {{ $log->ip_address }} · {{ $log->user_agent }}</p>
                        </div>
                    @endforeach
                </div>

                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="border-b border-purple-100 text-xs uppercase text-[#5a5275]">
                                <th class="py-3 pr-4">User</th>
                                <th class="py-3 pr-4">Email</th>
                                <th class="py-3 pr-4">Event</th>
                                <th class="py-3 pr-4">Time</th>
                                <th class="py-3">IP &amp; Device</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-purple-50">
                            @foreach ($logs as $log)
                                @php
                                    $badge = match ($log->event_type) {
                                        'registered' => 'bg-emerald-100 text-emerald-800',
                                        'logged_in' => 'bg-sky-100 text-sky-800',
                                        'logged_out' => 'bg-amber-100 text-amber-800',
                                        default => 'bg-rose-100 text-rose-800',
                                    };
                                @endphp
                                <tr>
                                    <td class="py-3 pr-4 font-semibold text-[#141029]">{{ $log->name ?: '—' }}</td>
                                    <td class="py-3 pr-4 font-mono text-xs text-violet-900">{{ $log->email }}</td>
                                    <td class="py-3 pr-4">
                                        <span class="badge-status {{ $badge }}">{{ str_replace('_', ' ', ucfirst($log->event_type)) }}</span>
                                    </td>
                                    <td class="py-3 pr-4 text-xs text-slate-700">
                                        {{ $log->occurred_at?->format('d M Y, h:i:s A') }}
                                        <span class="block text-[11px] text-slate-400">{{ $log->occurred_at?->diffForHumans() }}</span>
                                    </td>
                                    <td class="py-3 text-xs text-slate-500 max-w-xs truncate">
                                        {{ $log->ip_address }} · {{ $log->user_agent }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-5">
                    {{ $logs->links() }}
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
