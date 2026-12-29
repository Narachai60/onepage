<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\Template;
use App\Services\Notifications\MophNotifyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudioApiController extends Controller
{
    /**
     * GET /api/templates
     * Returns active templates and hospital branding settings.
     */
    public function templates(): JsonResponse
    {
        $templates = Template::query()->active()->get();
        $logoPath = Setting::getValue('hospital_logo');
        $directorPhotoPath = Setting::getValue('director_photo');

        $branding = [
            'hospital_name' => Setting::getValue('hospital_name', 'โรงพยาบาลแม่วงก์'),
            'hospital_subtitle' => Setting::getValue('hospital_subtitle', 'กลุ่มงานประชาสัมพันธ์ โรงพยาบาลแม่วงก์'),
            'hospital_ministry' => Setting::getValue('hospital_ministry', 'สำนักงานสาธารณสุขจังหวัดนครสวรรค์'),
            'hospital_address' => Setting::getValue('hospital_address', 'อำเภอแม่วงก์ จังหวัดนครสวรรค์'),
            'hospital_phone' => Setting::getValue('hospital_phone', '056-238-000'),
            'hospital_facebook' => Setting::getValue('hospital_facebook', 'โรงพยาบาลแม่วงก์'),
            'hospital_website' => Setting::getValue('hospital_website', 'www.maewonghospital.go.th'),
            'primary_color' => Setting::getValue('primary_color', '#166534'),
            'secondary_color' => Setting::getValue('secondary_color', '#65A30D'),
            'hospital_logo' => $logoPath,
            'hospital_logo_url' => $logoPath ? Storage::disk('public')->url($logoPath) : null,
            'director_name' => Setting::getValue('director_name', 'นพ.สมชาย ใจดี'),
            'director_title' => Setting::getValue('director_title', 'ผู้อำนวยการโรงพยาบาลแม่วงก์'),
            'director_photo' => $directorPhotoPath,
            'director_photo_url' => $directorPhotoPath ? Storage::disk('public')->url($directorPhotoPath) : null,
        ];

        return response()->json([
            'templates' => $templates,
            'branding' => $branding,
        ]);
    }

    /**
     * POST /api/submissions
     * Accepts multipart `image` file OR base64 `image_data`, saves image to `public/onepages/...`,
     * generates unique OP-YYYY-XXXX tracking code, and returns submission JSON.
     */
    public function storeSubmission(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'template_id' => ['nullable', 'integer', 'exists:templates,id'],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:2000'],
            'body_text' => ['nullable', 'string', 'max:10000'],
            'caption' => ['nullable', 'string', 'max:5000'],
            'aspect_ratio' => ['nullable', 'string', 'in:1:1,4:5,A4,16:9'],
            'canvas_json' => ['nullable', 'string'],
            'requester_name' => ['required', 'string', 'max:255'],
            'requester_department' => ['required', 'string', 'max:255'],
            'requester_contact' => ['nullable', 'string', 'max:255'],
            'publish_to_facebook' => ['nullable', 'boolean'],
            'publish_to_website' => ['nullable', 'boolean'],
            'image' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:15360'],
            'image_data' => ['nullable', 'string'],
        ]);

        if (! $request->hasFile('image') && empty($validated['image_data'])) {
            throw ValidationException::withMessages([
                'image' => ['กรุณาแนบไฟล์รูปภาพ Onepage (image หรือ image_data)'],
            ]);
        }

        $publishFb = $request->has('publish_to_facebook') ? $request->boolean('publish_to_facebook') : true;
        $publishWeb = $request->has('publish_to_website') ? $request->boolean('publish_to_website') : true;

        if (! $publishFb && ! $publishWeb) {
            throw ValidationException::withMessages([
                'publish_to_facebook' => ['กรุณาเลือกช่องทางเผยแพร่อย่างน้อย 1 ช่องทาง'],
            ]);
        }

        $trackingCode = Submission::generateTrackingCode();
        $storedPath = $this->storeOnepageImage($request, $validated['image_data'] ?? null, $trackingCode);

        $submission = Submission::create([
            'tracking_code' => $trackingCode,
            'template_id' => $validated['template_id'] ?? null,
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'body_text' => $validated['body_text'] ?? null,
            'caption' => $validated['caption'] ?? null,
            'aspect_ratio' => $validated['aspect_ratio'] ?? '1:1',
            'rendered_image_path' => $storedPath,
            'canvas_json' => $validated['canvas_json'] ?? null,
            'requester_name' => $validated['requester_name'],
            'requester_department' => $validated['requester_department'],
            'requester_contact' => $validated['requester_contact'] ?? null,
            'publish_to_facebook' => $publishFb,
            'publish_to_website' => $publishWeb,
            'status' => Submission::STATUS_PENDING,
        ]);

        $submission->load('template');

        try {
            app(MophNotifyService::class)->notifyNewSubmission($submission);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('MOPH Notify dispatch error: '.$e->getMessage());
        }

        return response()->json([
            'message' => 'ส่งคำขอเผยแพร่ประชาสัมพันธ์เรียบร้อยแล้ว',
            'tracking_code' => $submission->tracking_code,
            'track_url' => route('public.track', ['code' => $submission->tracking_code]),
            'submission' => $submission,
        ], 201);
    }

    /**
     * GET /api/submissions/track/{code}
     * Returns submission details, image URL, status, reject_reason, and publish_logs.
     */
    public function trackSubmission(string $code): JsonResponse
    {
        $normalizedCode = strtoupper(trim($code));

        $submission = Submission::query()
            ->with(['template:id,name,slug,category,aspect_ratio', 'publishLogs'])
            ->where('tracking_code', $normalizedCode)
            ->first();

        if (! $submission) {
            return response()->json([
                'message' => 'ไม่พบรหัสติดตามงานนี้ในระบบ',
                'tracking_code' => $normalizedCode,
            ], 404);
        }

        return response()->json([
            'tracking_code' => $submission->tracking_code,
            'status' => $submission->status,
            'reject_reason' => $submission->reject_reason,
            'image_url' => $submission->image_url,
            'submission' => $submission,
            'publish_logs' => $submission->publishLogs->map(fn ($log) => [
                'id' => $log->id,
                'channel' => $log->channel,
                'mode' => $log->mode,
                'status' => $log->status,
                'external_id' => $log->external_id,
                'external_url' => $log->external_url,
                'error_message' => $log->error_message,
                'attempted_at' => $log->attempted_at?->toIso8601String(),
            ]),
        ]);
    }

    /**
     * GET /api/v1/announcements
     * External hospital website integration feed.
     */
    public function announcements(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 12), 1), 50);

        $paginator = Submission::query()
            ->with('template:id,name,slug,category')
            ->where('publish_to_website', true)
            ->where('status', Submission::STATUS_PUBLISHED)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        $items = $paginator->getCollection()->map(fn (Submission $item) => [
            'id' => $item->id,
            'tracking_code' => $item->tracking_code,
            'title' => $item->title,
            'subtitle' => $item->subtitle,
            'body_text' => $item->body_text,
            'caption' => $item->caption,
            'aspect_ratio' => $item->aspect_ratio,
            'image_url' => $item->rendered_image_path ? url('storage/' . ltrim($item->rendered_image_path, '/')) : null,
            'department' => $item->requester_department,
            'category' => $item->template?->category,
            'published_at' => $item->published_at?->toIso8601String(),
        ]);

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    protected function storeOnepageImage(Request $request, ?string $imageData, string $trackingCode): string
    {
        $directory = 'onepages/' . now()->format('Y/m');
        $safeCode = Str::slug($trackingCode);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = $safeCode . '-' . Str::random(6) . '.' . $ext;

            return $file->storeAs($directory, $filename, 'public');
        }

        // Decode base64 data URI or raw base64 string
        $ext = 'png';
        $payload = (string) $imageData;

        if (preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/s', $payload, $matches)) {
            $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
            $payload = $matches[2];
        }

        $binary = base64_decode($payload, true);
        if ($binary === false || strlen($binary) < 16) {
            throw ValidationException::withMessages([
                'image_data' => ['ข้อมูลรูปภาพ base64 ไม่ถูกต้อง'],
            ]);
        }

        $path = "{$directory}/{$safeCode}-" . Str::random(6) . ".{$ext}";
        Storage::disk('public')->put($path, $binary);

        return $path;
    }
}
