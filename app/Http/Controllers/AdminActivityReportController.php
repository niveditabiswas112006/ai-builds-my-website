<?php

namespace App\Http\Controllers;

use App\Models\AuthActivityLog;
use App\Models\Business;
use App\Models\User;
use App\Models\WebsitePublication;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminActivityReportController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeReportAccess($request);

        $eventFilter = trim((string) $request->query('event', ''));
        $emailSearch = trim((string) $request->query('q', ''));

        $query = AuthActivityLog::query()->orderByDesc('occurred_at')->orderByDesc('id');

        if ($eventFilter !== '' && in_array($eventFilter, ['registered', 'logged_in', 'logged_out', 'login_failed'], true)) {
            $query->where('event_type', $eventFilter);
        }

        if ($emailSearch !== '') {
            $query->where(function ($q) use ($emailSearch): void {
                $q->where('email', 'like', "%{$emailSearch}%")
                    ->orWhere('name', 'like', "%{$emailSearch}%");
            });
        }

        $logs = $query->paginate(30)->withQueryString();

        $stats = [
            'total_users' => User::count(),
            'total_signups' => AuthActivityLog::where('event_type', 'registered')->count(),
            'total_logins' => AuthActivityLog::where('event_type', 'logged_in')->count(),
            'total_logouts' => AuthActivityLog::where('event_type', 'logged_out')->count(),
            'total_businesses' => Business::count(),
            'published_sites' => WebsitePublication::where('status', 'published')->count(),
        ];

        $registeredUsers = User::withCount('businesses')
            ->latest()
            ->take(25)
            ->get(['id', 'name', 'email', 'created_at']);

        $token = trim((string) config('services.admin_report.token'));
        $mobileReportUrl = $token !== ''
            ? route('admin.activity-report', ['token' => $token])
            : route('admin.activity-report');

        $webhookConfigured = trim((string) config('services.admin_report.webhook_url')) !== '';

        return view('admin.activity-report', compact(
            'logs',
            'stats',
            'registeredUsers',
            'eventFilter',
            'emailSearch',
            'mobileReportUrl',
            'token',
            'webhookConfigured'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorizeReportAccess($request);

        $filename = 'auth-activity-report-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'User Name', 'Email', 'Event', 'IP Address', 'Device / Browser', 'Occurred At (UTC)']);

            AuthActivityLog::query()
                ->orderByDesc('occurred_at')
                ->chunk(200, function ($rows) use ($out): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [
                            $row->id,
                            $this->safeCsvCell((string) ($row->name ?? '')),
                            $this->safeCsvCell($row->email),
                            $row->event_type,
                            $row->ip_address ?? '',
                            $this->safeCsvCell((string) ($row->user_agent ?? '')),
                            $row->occurred_at?->toIso8601String() ?? '',
                        ]);
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function authorizeReportAccess(Request $request): void
    {
        $configuredToken = trim((string) config('services.admin_report.token'));
        $providedToken = trim((string) ($request->query('token') ?: $request->header('X-Report-Token', '')));

        if ($configuredToken !== '' && $providedToken !== '' && hash_equals($configuredToken, $providedToken)) {
            return;
        }

        $adminEmail = strtolower(trim((string) config('services.admin_report.admin_email')));
        $userEmail = strtolower(trim((string) ($request->user()?->email ?? '')));

        if ($adminEmail !== '' && $userEmail !== '' && hash_equals($adminEmail, $userEmail)) {
            return;
        }

        abort(403, 'Unauthorized. Provide a valid report token or sign in as the configured admin.');
    }

    protected function safeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
