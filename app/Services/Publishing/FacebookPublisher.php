<?php

namespace App\Services\Publishing;

use App\Models\PublishLog;
use App\Models\Setting;
use App\Models\Submission;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class FacebookPublisher
{
    private const GRAPH_API_BASE = 'https://graph.facebook.com/v21.0';

    /**
     * Publish a submission image + caption to the configured Facebook Page.
     */
    public function publish(Submission $submission): PublishLog
    {
        $now = now();
        $mode = (string) Setting::getValue('fb_mode', 'sandbox');
        $caption = $this->buildCaption($submission);

        if ($mode === 'sandbox') {
            $externalId = "fb_sandbox_{$submission->id}_{$now->timestamp}";
            $externalUrl = "https://facebook.com/sandbox/posts/{$externalId}";

            return PublishLog::create([
                'submission_id' => $submission->id,
                'channel' => PublishLog::CHANNEL_FACEBOOK,
                'mode' => 'sandbox',
                'status' => PublishLog::STATUS_SUCCESS,
                'external_id' => $externalId,
                'external_url' => $externalUrl,
                'request_summary' => "SANDBOX: Simulated Facebook Page photo post for {$submission->tracking_code}",
                'response_body' => json_encode([
                    'simulated' => true,
                    'id' => $externalId,
                    'post_id' => $externalId,
                    'tracking_code' => $submission->tracking_code,
                    'caption_preview' => mb_substr($caption, 0, 120),
                ], JSON_UNESCAPED_UNICODE),
                'error_message' => null,
                'attempted_at' => $now,
            ]);
        }

        // Live mode
        $pageId = trim((string) Setting::getValue('fb_page_id', ''));
        $accessToken = trim((string) Setting::getValue('fb_access_token', ''));

        if ($pageId === '' || $accessToken === '') {
            return PublishLog::create([
                'submission_id' => $submission->id,
                'channel' => PublishLog::CHANNEL_FACEBOOK,
                'mode' => 'live',
                'status' => PublishLog::STATUS_FAILED,
                'external_id' => null,
                'external_url' => null,
                'request_summary' => "LIVE: Facebook Page photo post aborted for {$submission->tracking_code} (missing credentials)",
                'response_body' => null,
                'error_message' => 'ยังไม่ได้ตั้งค่า Facebook Page ID หรือ Page Access Token (Missing fb_page_id or fb_access_token)',
                'attempted_at' => $now,
            ]);
        }

        $imagePath = $submission->rendered_image_path;
        if (! $imagePath || ! Storage::disk('public')->exists($imagePath)) {
            return PublishLog::create([
                'submission_id' => $submission->id,
                'channel' => PublishLog::CHANNEL_FACEBOOK,
                'mode' => 'live',
                'status' => PublishLog::STATUS_FAILED,
                'external_id' => null,
                'external_url' => null,
                'request_summary' => "LIVE: POST /{$pageId}/photos aborted (image missing)",
                'response_body' => null,
                'error_message' => 'ไม่พบไฟล์รูปภาพสำหรับโพสต์ไปยัง Facebook (Rendered image file not found)',
                'attempted_at' => $now,
            ]);
        }

        $endpoint = self::GRAPH_API_BASE . "/{$pageId}/photos";
        $filename = basename($imagePath);
        $requestSummary = "LIVE: POST {$endpoint} (file={$filename}, tracking={$submission->tracking_code})";

        try {
            $imageContents = Storage::disk('public')->get($imagePath);

            $response = Http::timeout(30)
                ->attach('source', $imageContents, $filename)
                ->post($endpoint, [
                    'caption' => $caption,
                    'access_token' => $accessToken,
                ]);

            $body = $response->body();
            $json = $response->json() ?? [];

            if ($response->successful()) {
                $postId = (string) ($json['post_id'] ?? $json['id'] ?? '');
                $externalUrl = $postId !== '' ? "https://www.facebook.com/{$postId}" : null;

                return PublishLog::create([
                    'submission_id' => $submission->id,
                    'channel' => PublishLog::CHANNEL_FACEBOOK,
                    'mode' => 'live',
                    'status' => PublishLog::STATUS_SUCCESS,
                    'external_id' => $postId !== '' ? $postId : null,
                    'external_url' => $externalUrl,
                    'request_summary' => $requestSummary,
                    'response_body' => $body,
                    'error_message' => null,
                    'attempted_at' => $now,
                ]);
            }

            $apiError = data_get($json, 'error.message')
                ?: "Facebook Graph API error (HTTP {$response->status()})";

            return PublishLog::create([
                'submission_id' => $submission->id,
                'channel' => PublishLog::CHANNEL_FACEBOOK,
                'mode' => 'live',
                'status' => PublishLog::STATUS_FAILED,
                'external_id' => null,
                'external_url' => null,
                'request_summary' => $requestSummary,
                'response_body' => $body,
                'error_message' => $apiError,
                'attempted_at' => $now,
            ]);
        } catch (Throwable $e) {
            return PublishLog::create([
                'submission_id' => $submission->id,
                'channel' => PublishLog::CHANNEL_FACEBOOK,
                'mode' => 'live',
                'status' => PublishLog::STATUS_FAILED,
                'external_id' => null,
                'external_url' => null,
                'request_summary' => $requestSummary,
                'response_body' => null,
                'error_message' => "เชื่อมต่อ Facebook Graph API ไม่สำเร็จ: {$e->getMessage()}",
                'attempted_at' => $now,
            ]);
        }
    }

    /**
     * Test Facebook Graph API connection using stored settings.
     *
     * @return array{ok: bool, mode: string, message: string, details: array}
     */
    public function testConnection(): array
    {
        $mode = (string) Setting::getValue('fb_mode', 'sandbox');

        if ($mode === 'sandbox') {
            return [
                'ok' => true,
                'mode' => 'sandbox',
                'message' => 'โหมด Sandbox พร้อมใช้งาน (จำลองการโพสต์โดยไม่เชื่อมต่อ Facebook จริง)',
                'details' => [
                    'simulated' => true,
                ],
            ];
        }

        $pageId = trim((string) Setting::getValue('fb_page_id', ''));
        $accessToken = trim((string) Setting::getValue('fb_access_token', ''));

        if ($pageId === '' || $accessToken === '') {
            return [
                'ok' => false,
                'mode' => 'live',
                'message' => 'กรุณาระบุ Facebook Page ID และ Page Access Token ก่อนทดสอบการเชื่อมต่อ',
                'details' => [],
            ];
        }

        try {
            $response = Http::timeout(15)->get(self::GRAPH_API_BASE . "/{$pageId}", [
                'fields' => 'id,name',
                'access_token' => $accessToken,
            ]);

            $json = $response->json() ?? [];

            if ($response->successful() && ! empty($json['id'])) {
                $pageName = $json['name'] ?? $json['id'];

                return [
                    'ok' => true,
                    'mode' => 'live',
                    'message' => "เชื่อมต่อ Facebook Page สำเร็จ: {$pageName}",
                    'details' => [
                        'id' => $json['id'],
                        'name' => $pageName,
                    ],
                ];
            }

            $apiError = data_get($json, 'error.message')
                ?: "HTTP {$response->status()}";

            return [
                'ok' => false,
                'mode' => 'live',
                'message' => "เชื่อมต่อ Facebook ไม่สำเร็จ: {$apiError}",
                'details' => [
                    'status' => $response->status(),
                    'error' => data_get($json, 'error'),
                ],
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'mode' => 'live',
                'message' => "ไม่สามารถเชื่อมต่อ Facebook Graph API ได้: {$e->getMessage()}",
                'details' => [],
            ];
        }
    }

    protected function buildCaption(Submission $submission): string
    {
        if (filled($submission->caption)) {
            return trim((string) $submission->caption);
        }

        return collect([
            $submission->title,
            $submission->subtitle,
            $submission->body_text,
        ])
            ->filter(fn ($part) => filled($part))
            ->implode("\n\n");
    }
}
