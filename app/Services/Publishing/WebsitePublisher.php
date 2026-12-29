<?php

namespace App\Services\Publishing;

use App\Models\PublishLog;
use App\Models\Setting;
use App\Models\Submission;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class WebsitePublisher
{
    /**
     * Publish a submission to the configured hospital website channel.
     */
    public function publish(Submission $submission): PublishLog
    {
        $mode = (string) Setting::getValue('web_mode', 'builtin');

        return match ($mode) {
            'wordpress' => $this->publishToWordPress($submission),
            'webhook' => $this->publishToWebhook($submission),
            default => $this->publishToBuiltin($submission),
        };
    }

    /**
     * Test Website publishing endpoint using stored settings.
     *
     * @return array{ok: bool, mode: string, message: string, details: array}
     */
    public function testConnection(): array
    {
        $mode = (string) Setting::getValue('web_mode', 'builtin');

        if ($mode === 'builtin') {
            return [
                'ok' => true,
                'mode' => 'builtin',
                'message' => 'โหมดบอร์ดข่าวในระบบ (Built-in News Board) พร้อมใช้งาน',
                'details' => [
                    'board_url' => url('/news'),
                    'feed_url' => url('/api/v1/announcements'),
                ],
            ];
        }

        $endpoint = rtrim(trim((string) Setting::getValue('web_endpoint_url', '')), '/');
        $token = trim((string) Setting::getValue('web_auth_token', ''));

        if ($endpoint === '') {
            return [
                'ok' => false,
                'mode' => $mode,
                'message' => 'กรุณาระบุ Website Endpoint URL ก่อนทดสอบการเชื่อมต่อ',
                'details' => [],
            ];
        }

        try {
            $headers = $this->buildAuthHeaders($token);

            if ($mode === 'wordpress') {
                $url = "{$endpoint}/wp-json/wp/v2/users/me";
                $response = Http::timeout(15)
                    ->withHeaders($headers)
                    ->acceptJson()
                    ->get($url);

                if ($response->successful()) {
                    $wpUser = $response->json();
                    $wpName = is_array($wpUser) ? ($wpUser['name'] ?? $wpUser['slug'] ?? 'WordPress User') : 'WordPress User';

                    return [
                        'ok' => true,
                        'mode' => 'wordpress',
                        'message' => "เชื่อมต่อ WordPress REST API สำเร็จ (ยืนยันตัวตนในชื่อ: {$wpName})",
                        'details' => [
                            'endpoint' => $url,
                            'status' => $response->status(),
                            'user' => $wpName,
                        ],
                    ];
                }

                $errJson = $response->json();
                $wpErr = is_array($errJson) && ! empty($errJson['message']) ? $errJson['message'] : "HTTP {$response->status()}";

                return [
                    'ok' => false,
                    'mode' => 'wordpress',
                    'message' => "เชื่อมต่อ WordPress ไม่ผ่านการยืนยันตัวตน ({$wpErr}) — กรุณาตรวจสอบรูปแบบ username:application_password หรือสิทธิ์บัญชีใน WordPress",
                    'details' => [
                        'endpoint' => $url,
                        'status' => $response->status(),
                        'body' => mb_substr($response->body(), 0, 300),
                    ],
                ];
            }

            // Webhook mode
            $response = Http::timeout(15)
                ->withHeaders($headers)
                ->acceptJson()
                ->post($endpoint, [
                    'event' => 'connection_test',
                    'source' => 'hospital-onepage',
                    'timestamp' => now()->toIso8601String(),
                ]);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'mode' => 'webhook',
                    'message' => "เชื่อมต่อ Webhook Endpoint สำเร็จ (HTTP {$response->status()})",
                    'details' => [
                        'endpoint' => $endpoint,
                        'status' => $response->status(),
                    ],
                ];
            }

            return [
                'ok' => false,
                'mode' => 'webhook',
                'message' => "เชื่อมต่อ Webhook ไม่สำเร็จ (HTTP {$response->status()})",
                'details' => [
                    'endpoint' => $endpoint,
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 300),
                ],
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'mode' => $mode,
                'message' => "ไม่สามารถเชื่อมต่อปลายทางเว็บไซต์ได้: {$e->getMessage()}",
                'details' => [],
            ];
        }
    }

    protected function publishToBuiltin(Submission $submission): PublishLog
    {
        $now = now();
        $externalId = "news-{$submission->id}";
        $externalUrl = url("/news#{$submission->tracking_code}");

        return PublishLog::create([
            'submission_id' => $submission->id,
            'channel' => PublishLog::CHANNEL_WEBSITE,
            'mode' => 'builtin',
            'status' => PublishLog::STATUS_SUCCESS,
            'external_id' => $externalId,
            'external_url' => $externalUrl,
            'request_summary' => "BUILTIN: Published {$submission->tracking_code} to Hospital News Board",
            'response_body' => json_encode([
                'mode' => 'builtin',
                'external_id' => $externalId,
                'external_url' => $externalUrl,
                'tracking_code' => $submission->tracking_code,
            ], JSON_UNESCAPED_UNICODE),
            'error_message' => null,
            'attempted_at' => $now,
        ]);
    }

    protected function publishToWordPress(Submission $submission): PublishLog
    {
        $now = now();
        $endpoint = rtrim(trim((string) Setting::getValue('web_endpoint_url', '')), '/');
        $token = trim((string) Setting::getValue('web_auth_token', ''));

        if ($endpoint === '') {
            return PublishLog::create([
                'submission_id' => $submission->id,
                'channel' => PublishLog::CHANNEL_WEBSITE,
                'mode' => 'wordpress',
                'status' => PublishLog::STATUS_FAILED,
                'external_id' => null,
                'external_url' => null,
                'request_summary' => "WORDPRESS: Publish aborted for {$submission->tracking_code} (missing endpoint)",
                'response_body' => null,
                'error_message' => 'ยังไม่ได้ตั้งค่า WordPress Endpoint URL (Missing web_endpoint_url)',
                'attempted_at' => $now,
            ]);
        }

        $headers = $this->buildAuthHeaders($token);
        $mediaEndpoint = "{$endpoint}/wp-json/wp/v2/media";
        $postsEndpoint = "{$endpoint}/wp-json/wp/v2/posts";

        try {
            $featuredMediaId = null;
            $mediaSourceUrl = null;
            $imagePath = $submission->rendered_image_path;

            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                $imageContents = Storage::disk('public')->get($imagePath);
                $filename = basename($imagePath);

                $mediaResponse = Http::timeout(30)
                    ->withHeaders($headers)
                    ->attach('file', $imageContents, $filename)
                    ->post($mediaEndpoint);

                if (! $mediaResponse->successful()) {
                    $mediaError = data_get($mediaResponse->json(), 'message')
                        ?: "WordPress media upload failed (HTTP {$mediaResponse->status()})";

                    return PublishLog::create([
                        'submission_id' => $submission->id,
                        'channel' => PublishLog::CHANNEL_WEBSITE,
                        'mode' => 'wordpress',
                        'status' => PublishLog::STATUS_FAILED,
                        'external_id' => null,
                        'external_url' => null,
                        'request_summary' => "WORDPRESS: POST {$mediaEndpoint} (file={$filename})",
                        'response_body' => $mediaResponse->body(),
                        'error_message' => $mediaError,
                        'attempted_at' => $now,
                    ]);
                }

                $featuredMediaId = $mediaResponse->json('id');
                $mediaSourceUrl = $mediaResponse->json('source_url');
            }

            $contentParts = [];
            if ($mediaSourceUrl) {
                $escapedUrl = e($mediaSourceUrl);
                $escapedTitle = e($submission->title);
                $contentParts[] = "<p><img src=\"{$escapedUrl}\" alt=\"{$escapedTitle}\" /></p>";
            }
            $textBody = $submission->caption ?: collect([
                $submission->subtitle,
                $submission->body_text,
            ])->filter()->implode("\n\n");

            if (filled($textBody)) {
                $contentParts[] = '<p>' . nl2br(e($textBody)) . '</p>';
            }

            $postPayload = [
                'title' => $submission->title,
                'content' => implode("\n", $contentParts),
                'status' => 'publish',
            ];

            if ($featuredMediaId) {
                $postPayload['featured_media'] = $featuredMediaId;
            }

            $postResponse = Http::timeout(30)
                ->withHeaders($headers)
                ->acceptJson()
                ->post($postsEndpoint, $postPayload);

            $body = $postResponse->body();
            $json = $postResponse->json() ?? [];

            if ($postResponse->successful()) {
                $externalId = isset($json['id']) ? (string) $json['id'] : "wp-{$submission->id}";
                $externalUrl = $json['link'] ?? null;

                return PublishLog::create([
                    'submission_id' => $submission->id,
                    'channel' => PublishLog::CHANNEL_WEBSITE,
                    'mode' => 'wordpress',
                    'status' => PublishLog::STATUS_SUCCESS,
                    'external_id' => $externalId,
                    'external_url' => $externalUrl,
                    'request_summary' => "WORDPRESS: POST {$postsEndpoint} (tracking={$submission->tracking_code})",
                    'response_body' => $body,
                    'error_message' => null,
                    'attempted_at' => $now,
                ]);
            }

            $postError = data_get($json, 'message')
                ?: "WordPress post creation failed (HTTP {$postResponse->status()})";

            return PublishLog::create([
                'submission_id' => $submission->id,
                'channel' => PublishLog::CHANNEL_WEBSITE,
                'mode' => 'wordpress',
                'status' => PublishLog::STATUS_FAILED,
                'external_id' => null,
                'external_url' => null,
                'request_summary' => "WORDPRESS: POST {$postsEndpoint} (tracking={$submission->tracking_code})",
                'response_body' => $body,
                'error_message' => $postError,
                'attempted_at' => $now,
            ]);
        } catch (Throwable $e) {
            return PublishLog::create([
                'submission_id' => $submission->id,
                'channel' => PublishLog::CHANNEL_WEBSITE,
                'mode' => 'wordpress',
                'status' => PublishLog::STATUS_FAILED,
                'external_id' => null,
                'external_url' => null,
                'request_summary' => "WORDPRESS: POST {$postsEndpoint} (tracking={$submission->tracking_code})",
                'response_body' => null,
                'error_message' => "เชื่อมต่อ WordPress ไม่สำเร็จ: {$e->getMessage()}",
                'attempted_at' => $now,
            ]);
        }
    }

    protected function publishToWebhook(Submission $submission): PublishLog
    {
        $now = now();
        $endpoint = trim((string) Setting::getValue('web_endpoint_url', ''));
        $token = trim((string) Setting::getValue('web_auth_token', ''));

        if ($endpoint === '') {
            return PublishLog::create([
                'submission_id' => $submission->id,
                'channel' => PublishLog::CHANNEL_WEBSITE,
                'mode' => 'webhook',
                'status' => PublishLog::STATUS_FAILED,
                'external_id' => null,
                'external_url' => null,
                'request_summary' => "WEBHOOK: Publish aborted for {$submission->tracking_code} (missing endpoint)",
                'response_body' => null,
                'error_message' => 'ยังไม่ได้ตั้งค่า Webhook URL (Missing web_endpoint_url)',
                'attempted_at' => $now,
            ]);
        }

        $headers = $this->buildAuthHeaders($token);
        $payload = [
            'tracking_code' => $submission->tracking_code,
            'title' => $submission->title,
            'subtitle' => $submission->subtitle,
            'body_text' => $submission->body_text,
            'caption' => $submission->caption,
            'image_url' => $submission->image_url,
            'requester_name' => $submission->requester_name,
            'requester_department' => $submission->requester_department,
            'published_at' => $now->toIso8601String(),
        ];

        $requestSummary = "WEBHOOK: POST {$endpoint} (tracking={$submission->tracking_code})";

        try {
            $response = Http::timeout(30)
                ->withHeaders($headers)
                ->acceptJson()
                ->post($endpoint, $payload);

            $body = $response->body();
            $json = $response->json() ?? [];

            if ($response->successful()) {
                $externalId = (string) ($json['id'] ?? $json['external_id'] ?? "webhook-{$submission->id}");
                $externalUrl = $json['url'] ?? $json['external_url'] ?? $endpoint;

                return PublishLog::create([
                    'submission_id' => $submission->id,
                    'channel' => PublishLog::CHANNEL_WEBSITE,
                    'mode' => 'webhook',
                    'status' => PublishLog::STATUS_SUCCESS,
                    'external_id' => $externalId,
                    'external_url' => $externalUrl,
                    'request_summary' => $requestSummary,
                    'response_body' => $body,
                    'error_message' => null,
                    'attempted_at' => $now,
                ]);
            }

            $errorMessage = data_get($json, 'message')
                ?: data_get($json, 'error')
                ?: "Webhook endpoint error (HTTP {$response->status()})";

            return PublishLog::create([
                'submission_id' => $submission->id,
                'channel' => PublishLog::CHANNEL_WEBSITE,
                'mode' => 'webhook',
                'status' => PublishLog::STATUS_FAILED,
                'external_id' => null,
                'external_url' => null,
                'request_summary' => $requestSummary,
                'response_body' => $body,
                'error_message' => $errorMessage,
                'attempted_at' => $now,
            ]);
        } catch (Throwable $e) {
            return PublishLog::create([
                'submission_id' => $submission->id,
                'channel' => PublishLog::CHANNEL_WEBSITE,
                'mode' => 'webhook',
                'status' => PublishLog::STATUS_FAILED,
                'external_id' => null,
                'external_url' => null,
                'request_summary' => $requestSummary,
                'response_body' => null,
                'error_message' => "ส่งข้อมูลไปยัง Webhook ไม่สำเร็จ: {$e->getMessage()}",
                'attempted_at' => $now,
            ]);
        }
    }

    /**
     * Build Authorization header for Bearer or Basic token formats.
     *
     * @return array<string, string>
     */
    protected function buildAuthHeaders(string $token): array
    {
        if ($token === '') {
            return [];
        }

        if (str_starts_with($token, 'Bearer ') || str_starts_with($token, 'Basic ')) {
            return ['Authorization' => $token];
        }

        if (str_contains($token, ':')) {
            return ['Authorization' => 'Basic ' . base64_encode($token)];
        }

        return ['Authorization' => 'Bearer ' . $token];
    }
}
