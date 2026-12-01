<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Assignment;
use App\Models\Barangay;
use App\Models\BarangayOfficial;
use App\Models\CalendarEvent;
use App\Models\Committee;
use App\Models\Member;
use App\Models\Organization;
use App\Models\User;
use App\Models\WebsiteVisit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CmsDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'members' => Member::count(),
            'barangays' => Barangay::count(),
            'barangay_officials' => BarangayOfficial::count(),
            'events' => CalendarEvent::count(),
            'photo_journals' => Album::count(),
            'committees' => Committee::count(),
            'district_assignments' => Assignment::count(),
            'organization_units' => Organization::count(),
            'users' => Schema::hasTable('users') ? User::count() : 0,
        ];

        $timezone = config('app.timezone', 'Asia/Manila');

        $todayStart = Carbon::now($timezone)
            ->startOfDay()
            ->utc();

        $tomorrowStart = Carbon::now($timezone)
            ->startOfDay()
            ->addDay()
            ->utc();


        $monthStart = Carbon::now($timezone)->startOfMonth();
        $nextMonthStart = $monthStart->copy()->addMonth();

        $thirtyDaysAgo = Carbon::now($timezone)->subDays(29)->startOfDay();

        $todayVisits = WebsiteVisit::where('visited_at', '>=', $todayStart)
            ->where('visited_at', '<', $tomorrowStart);

        $monthVisits = WebsiteVisit::where('visited_at', '>=', $monthStart)
            ->where('visited_at', '<', $nextMonthStart);

        $analytics = [
            'today_visitors' => (clone $todayVisits)
                ->distinct()
                ->count('visitor_hash'),

            'today_page_views' => (clone $todayVisits)->count(),

            'month_visitors' => (clone $monthVisits)
                ->distinct()
                ->count('visitor_hash'),

            'all_page_views' => WebsiteVisit::count(),

            'daily_traffic' => WebsiteVisit::where(
                'visited_at',
                '>=',
                $thirtyDaysAgo
            )
                ->selectRaw('DATE(visited_at) as visit_date')
                ->selectRaw('COUNT(*) as page_views')
                ->selectRaw('COUNT(DISTINCT visitor_hash) as visitors')
                ->groupBy(DB::raw('DATE(visited_at)'))
                ->orderBy('visit_date')
                ->get(),

            'popular_pages' => WebsiteVisit::where(
                'visited_at',
                '>=',
                $thirtyDaysAgo
            )
                ->select('page_path')
                ->selectRaw('MAX(page_type) as page_type')
                ->selectRaw('COUNT(*) as page_views')
                ->groupBy('page_path')
                ->orderByDesc('page_views')
                ->limit(10)
                ->get(),
        ];

        return view('dashboard.index', compact('stats', 'analytics'));
    }
}
