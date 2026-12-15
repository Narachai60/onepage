<?php

namespace App\Http\Controllers\It;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\Template;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total' => Submission::query()->count(),
            'pending' => Submission::query()->where('status', Submission::STATUS_PENDING)->count(),
            'published' => Submission::query()->where('status', Submission::STATUS_PUBLISHED)->count(),
            'partial_failed' => Submission::query()->where('status', Submission::STATUS_PARTIAL_FAILED)->count(),
            'rejected' => Submission::query()->where('status', Submission::STATUS_REJECTED)->count(),
            'templates_active' => Template::query()->where('is_active', true)->count(),
        ];

        $pendingSubmissions = Submission::query()
            ->with(['template', 'reviewer'])
            ->where('status', Submission::STATUS_PENDING)
            ->latest()
            ->limit(8)
            ->get();

        $recentSubmissions = Submission::query()
            ->with(['template', 'reviewer'])
            ->latest()
            ->limit(10)
            ->get();

        $facebook = Setting::getGroup('facebook');
        $website = Setting::getGroup('website');

        return view('it.dashboard', compact(
            'stats',
            'pendingSubmissions',
            'recentSubmissions',
            'facebook',
            'website'
        ));
    }
}
