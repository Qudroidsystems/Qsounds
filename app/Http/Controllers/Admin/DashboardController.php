<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Groove;
use App\Models\Pattern;
use App\Models\Separation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** The admin dashboard: how Qsounds is doing at a glance. */
class DashboardController extends Controller
{
    public function __invoke()
    {
        $byStatus = Separation::query()->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status');

        return view('admin.dashboard', [
            'stats' => [
                'Players'             => User::count(),
                'New this week'       => User::where('created_at', '>=', now()->subDays(7))->count(),
                'Signed in this week' => User::where('last_login_at', '>=', now()->subDays(7))->count(),
                'Patterns synced'     => Pattern::count(),
                'Grooves published'   => Groove::published()->count(),
                'Songs separated'     => (int) ($byStatus[Separation::DONE] ?? 0),
                'Separating now'      => (int) (($byStatus[Separation::QUEUED] ?? 0) + ($byStatus[Separation::RUNNING] ?? 0)),
                'Separations failed'  => (int) ($byStatus[Separation::FAILED] ?? 0),
                'Jobs in the queue'   => $this->safe(fn () => DB::table('jobs')->count()),
            ],
            'users'       => User::latest()->limit(6)->get(),
            'separations' => Separation::with('user')->latest()->limit(6)->get(),
        ]);
    }

    protected function safe(callable $fn): int
    {
        try { return (int) $fn(); } catch (\Throwable) { return 0; }
    }
}
