<?php

namespace App\Http\Controllers\It;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Notifications\MophNotifyService;
use App\Services\Publishing\PublishingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        protected PublishingService $publishingService,
        protected MophNotifyService $mophNotifyService
    ) {}

    public function index(): View
    {
        $branding = Setting::getGroup('branding');
        $facebook = Setting::getGroup('facebook');
        $website = Setting::getGroup('website');
        $mophNotify = Setting::getGroup('moph_notify');

        $logoUrl = ! empty($branding['hospital_logo'])
            ? Storage::disk('public')->url($branding['hospital_logo'])
            : null;
        $directorPhotoUrl = ! empty($branding['director_photo'])
            ? Storage::disk('public')->url($branding['director_photo'])
            : null;

        return view('it.settings.index', compact('branding', 'facebook', 'website', 'mophNotify', 'logoUrl', 'directorPhotoUrl'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hospital_name' => ['required', 'string', 'max:255'],
            'hospital_subtitle' => ['nullable', 'string', 'max:255'],
            'hospital_ministry' => ['nullable', 'string', 'max:255'],
            'hospital_address' => ['nullable', 'string', 'max:500'],
            'hospital_phone' => ['nullable', 'string', 'max:100'],
            'hospital_facebook' => ['nullable', 'string', 'max:255'],
            'hospital_website' => ['nullable', 'string', 'max:255'],
            'primary_color' => ['required', 'string', 'max:20'],
            'secondary_color' => ['required', 'string', 'max:20'],
            'hospital_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:4096'],
            'remove_logo' => ['nullable', 'boolean'],
            'director_name' => ['nullable', 'string', 'max:255'],
            'director_title' => ['nullable', 'string', 'max:255'],
            'director_photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'remove_director_photo' => ['nullable', 'boolean'],
            'fb_mode' => ['required', 'string', 'in:sandbox,live'],
            'fb_page_id' => ['nullable', 'string', 'max:255'],
            'fb_access_token' => ['nullable', 'string', 'max:2000'],
            'web_mode' => ['required', 'string', 'in:builtin,wordpress,webhook'],
            'web_endpoint_url' => ['nullable', 'url', 'max:500'],
            'web_auth_token' => ['nullable', 'string', 'max:2000'],
            'moph_notify_enabled' => ['nullable', 'boolean'],
            'moph_notify_url' => ['nullable', 'url', 'max:500'],
            'moph_notify_client_key' => ['nullable', 'string', 'max:500'],
            'moph_notify_secret_key' => ['nullable', 'string', 'max:500'],
            'moph_notify_on_submit' => ['nullable', 'boolean'],
            'moph_notify_on_publish' => ['nullable', 'boolean'],
        ]);

        // Branding
        Setting::setValue('hospital_name', $validated['hospital_name'], 'branding');
        Setting::setValue('hospital_subtitle', $validated['hospital_subtitle'] ?? '', 'branding');
        Setting::setValue('hospital_ministry', $validated['hospital_ministry'] ?? '', 'branding');
        Setting::setValue('hospital_address', $validated['hospital_address'] ?? '', 'branding');
        Setting::setValue('hospital_phone', $validated['hospital_phone'] ?? '', 'branding');
        Setting::setValue('hospital_facebook', $validated['hospital_facebook'] ?? '', 'branding');
        Setting::setValue('hospital_website', $validated['hospital_website'] ?? '', 'branding');
        Setting::setValue('primary_color', $validated['primary_color'], 'branding');
        Setting::setValue('secondary_color', $validated['secondary_color'], 'branding');
        Setting::setValue('director_name', $validated['director_name'] ?? '', 'branding');
        Setting::setValue('director_title', $validated['director_title'] ?? '', 'branding');

        if ($request->boolean('remove_logo')) {
            $oldLogo = Setting::getValue('hospital_logo');
            if ($oldLogo && Storage::disk('public')->exists($oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }
            Setting::setValue('hospital_logo', null, 'branding');
        } elseif ($request->hasFile('hospital_logo')) {
            $oldLogo = Setting::getValue('hospital_logo');
            if ($oldLogo && Storage::disk('public')->exists($oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }
            $logoPath = $request->file('hospital_logo')->store('branding', 'public');
            Setting::setValue('hospital_logo', $logoPath, 'branding');
        }

        if ($request->boolean('remove_director_photo')) {
            $oldPhoto = Setting::getValue('director_photo');
            if ($oldPhoto && Storage::disk('public')->exists($oldPhoto)) {
                Storage::disk('public')->delete($oldPhoto);
            }
            Setting::setValue('director_photo', null, 'branding');
        } elseif ($request->hasFile('director_photo')) {
            $oldPhoto = Setting::getValue('director_photo');
            if ($oldPhoto && Storage::disk('public')->exists($oldPhoto)) {
                Storage::disk('public')->delete($oldPhoto);
            }
            $directorPhotoPath = $request->file('director_photo')->store('branding', 'public');
            Setting::setValue('director_photo', $directorPhotoPath, 'branding');
        }

        // Facebook
        Setting::setValue('fb_mode', $validated['fb_mode'], 'facebook');
        Setting::setValue('fb_page_id', $validated['fb_page_id'] ?? '', 'facebook');
        if ($request->filled('fb_access_token')) {
            Setting::setValue('fb_access_token', $validated['fb_access_token'], 'facebook', true);
        }

        // Website
        Setting::setValue('web_mode', $validated['web_mode'], 'website');
        Setting::setValue('web_endpoint_url', $validated['web_endpoint_url'] ?? '', 'website');
        if ($request->filled('web_auth_token')) {
            Setting::setValue('web_auth_token', $validated['web_auth_token'], 'website', true);
        }

        // MOPH Notify
        Setting::setValue('moph_notify_enabled', $request->boolean('moph_notify_enabled') ? '1' : '0', 'moph_notify');
        Setting::setValue('moph_notify_url', $validated['moph_notify_url'] ?? MophNotifyService::DEFAULT_BASE_URL, 'moph_notify');
        Setting::setValue('moph_notify_on_submit', $request->boolean('moph_notify_on_submit') ? '1' : '0', 'moph_notify');
        Setting::setValue('moph_notify_on_publish', $request->boolean('moph_notify_on_publish') ? '1' : '0', 'moph_notify');
        if ($request->filled('moph_notify_client_key')) {
            Setting::setValue('moph_notify_client_key', $validated['moph_notify_client_key'], 'moph_notify', true);
        }
        if ($request->filled('moph_notify_secret_key')) {
            Setting::setValue('moph_notify_secret_key', $validated['moph_notify_secret_key'], 'moph_notify', true);
        }

        return redirect()
            ->route('it.settings.index')
            ->with('success', 'บันทึกการตั้งค่าระบบเรียบร้อยแล้ว');
    }

    public function testFacebook(Request $request): JsonResponse|RedirectResponse
    {
        $result = $this->publishingService->testFacebookConnection();

        if ($request->expectsJson()) {
            return response()->json($result, $result['ok'] ? 200 : 422);
        }

        return redirect()
            ->route('it.settings.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function testWebsite(Request $request): JsonResponse|RedirectResponse
    {
        $result = $this->publishingService->testWebsiteConnection();

        if ($request->expectsJson()) {
            return response()->json($result, $result['ok'] ? 200 : 422);
        }

        return redirect()
            ->route('it.settings.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function testMophNotify(Request $request): JsonResponse|RedirectResponse
    {
        $result = $this->mophNotifyService->sendTestNotification();

        if ($request->expectsJson()) {
            return response()->json($result, $result['ok'] ? 200 : 422);
        }

        return redirect()
            ->route('it.settings.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
