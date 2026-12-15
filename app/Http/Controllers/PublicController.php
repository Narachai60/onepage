<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function studio(): View
    {
        $branding = $this->getBranding();

        return view('studio', compact('branding'));
    }

    public function track(Request $request): View
    {
        $branding = $this->getBranding();
        $code = trim((string) $request->query('code', ''));
        $submission = null;

        if ($code !== '') {
            $submission = Submission::query()
                ->with(['template', 'publishLogs'])
                ->where('tracking_code', strtoupper($code))
                ->first();
        }

        return view('track', compact('branding', 'code', 'submission'));
    }

    public function news(Request $request): View
    {
        $branding = $this->getBranding();
        $search = trim((string) $request->query('q', ''));

        $announcements = Submission::query()
            ->with('template')
            ->where('publish_to_website', true)
            ->where('status', Submission::STATUS_PUBLISHED)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('subtitle', 'like', "%{$search}%")
                        ->orWhere('caption', 'like', "%{$search}%")
                        ->orWhere('requester_department', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('news', compact('branding', 'announcements', 'search'));
    }

    protected function getBranding(): array
    {
        $logoPath = Setting::getValue('hospital_logo');

        return [
            'hospital_name' => Setting::getValue('hospital_name', 'โรงพยาบาลแม่วงก์'),
            'hospital_subtitle' => Setting::getValue('hospital_subtitle', 'กลุ่มงานประชาสัมพันธ์ โรงพยาบาลแม่วงก์'),
            'primary_color' => Setting::getValue('primary_color', '#166534'),
            'secondary_color' => Setting::getValue('secondary_color', '#65A30D'),
            'hospital_logo' => $logoPath,
            'hospital_logo_url' => $logoPath ? Storage::disk('public')->url($logoPath) : null,
        ];
    }
}
