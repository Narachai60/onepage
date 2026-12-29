<?php

namespace App\Http\Controllers\It;

use App\Http\Controllers\Controller;
use App\Models\Submission;
use App\Services\Notifications\MophNotifyService;
use App\Services\Publishing\PublishingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    public function __construct(
        protected PublishingService $publishingService
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $submissions = Submission::query()
            ->with(['template', 'reviewer', 'publishLogs'])
            ->when($status && in_array($status, [
                Submission::STATUS_PENDING,
                Submission::STATUS_PUBLISHED,
                Submission::STATUS_PARTIAL_FAILED,
                Submission::STATUS_REJECTED,
            ], true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('tracking_code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('requester_name', 'like', "%{$search}%")
                        ->orWhere('requester_department', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => Submission::query()->count(),
            'pending' => Submission::query()->where('status', Submission::STATUS_PENDING)->count(),
            'published' => Submission::query()->where('status', Submission::STATUS_PUBLISHED)->count(),
            'partial_failed' => Submission::query()->where('status', Submission::STATUS_PARTIAL_FAILED)->count(),
            'rejected' => Submission::query()->where('status', Submission::STATUS_REJECTED)->count(),
        ];

        return view('it.submissions.index', compact('submissions', 'status', 'search', 'counts'));
    }

    public function show(Submission $submission): View
    {
        $submission->load(['template', 'reviewer', 'publishLogs']);

        return view('it.submissions.show', compact('submission'));
    }

    public function approve(Request $request, Submission $submission): RedirectResponse
    {
        if ($request->filled('caption')) {
            $submission->caption = $request->input('caption');
        }
        if ($request->has('publish_to_facebook')) {
            $submission->publish_to_facebook = $request->boolean('publish_to_facebook');
        }
        if ($request->has('publish_to_website')) {
            $submission->publish_to_website = $request->boolean('publish_to_website');
        }
        $submission->save();

        $updated = $this->publishingService->publish($submission, $request->user());

        if ($updated->status === Submission::STATUS_PUBLISHED) {
            try {
                app(MophNotifyService::class)->notifyPublished($updated);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('MOPH Notify publish dispatch error: '.$e->getMessage());
            }
        }

        $message = $updated->status === Submission::STATUS_PUBLISHED
            ? "อนุมัติและเผยแพร่ {$updated->tracking_code} เรียบร้อยแล้ว"
            : "ดำเนินการอนุมัติ {$updated->tracking_code} แล้ว แต่มีบางช่องทางเผยแพร่ไม่สำเร็จ กรุณาตรวจสอบ Log";

        return redirect()
            ->route('it.submissions.show', $updated)
            ->with($updated->status === Submission::STATUS_PUBLISHED ? 'success' : 'warning', $message);
    }

    public function reject(Request $request, Submission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'reject_reason' => ['required', 'string', 'max:2000'],
        ], [
            'reject_reason.required' => 'กรุณาระบุเหตุผลในการส่งกลับแก้ไข',
        ]);

        $submission->update([
            'status' => Submission::STATUS_REJECTED,
            'reject_reason' => $validated['reject_reason'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return redirect()
            ->route('it.submissions.show', $submission)
            ->with('success', "ปฏิเสธคำขอ {$submission->tracking_code} เรียบร้อยแล้ว");
    }

    public function retry(Request $request, Submission $submission): RedirectResponse
    {
        $updated = $this->publishingService->retryFailedChannels($submission, $request->user());

        $message = $updated->status === Submission::STATUS_PUBLISHED
            ? "ส่งเผยแพร่ซ้ำ {$updated->tracking_code} สำเร็จครบทุกช่องทางแล้ว"
            : "ส่งเผยแพร่ซ้ำ {$updated->tracking_code} แล้ว แต่ยังมีบางช่องทางไม่สำเร็จ";

        return redirect()
            ->route('it.submissions.show', $updated)
            ->with($updated->status === Submission::STATUS_PUBLISHED ? 'success' : 'warning', $message);
    }

    public function destroy(Submission $submission): RedirectResponse
    {
        $code = $submission->tracking_code;

        if ($submission->rendered_image_path && Storage::disk('public')->exists($submission->rendered_image_path)) {
            Storage::disk('public')->delete($submission->rendered_image_path);
        }

        $submission->delete();

        return redirect()
            ->route('it.submissions.index')
            ->with('success', "ลบรายการ {$code} เรียบร้อยแล้ว");
    }
}
