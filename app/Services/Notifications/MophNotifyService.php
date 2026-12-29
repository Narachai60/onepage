<?php

namespace App\Services\Notifications;

use App\Models\PublishLog;
use App\Models\Setting;
use App\Models\Submission;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MophNotifyService
{
    public const DEFAULT_BASE_URL = 'https://morpromt2f.moph.go.th';
    public const MOPH_HEADER_IMAGE = 'https://cdns.yellow-idea.com/moph/20250602/moph-flex-header-1.png';

    public function isEnabled(): bool
    {
        return Setting::getValue('moph_notify_enabled', '0') === '1';
    }

    public function shouldNotifyOnSubmit(): bool
    {
        return $this->isEnabled() && Setting::getValue('moph_notify_on_submit', '1') === '1';
    }

    public function shouldNotifyOnPublish(): bool
    {
        return $this->isEnabled() && Setting::getValue('moph_notify_on_publish', '0') === '1';
    }

    public function getEndpointUrl(): string
    {
        $raw = trim((string) Setting::getValue('moph_notify_url', self::DEFAULT_BASE_URL));
        if ($raw === '') {
            $raw = self::DEFAULT_BASE_URL;
        }
        $raw = rtrim($raw, '/');

        if (str_ends_with($raw, '/api/notify/send')) {
            return $raw;
        }

        return "{$raw}/api/notify/send";
    }

    /**
     * Send LINE Messaging API message array via MOPH Notify.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @return array<string, mixed>
     */
    public function sendMessages(array $messages): array
    {
        $clientKey = trim((string) Setting::getValue('moph_notify_client_key', ''));
        $secretKey = trim((string) Setting::getValue('moph_notify_secret_key', ''));

        if ($clientKey === '' || $secretKey === '') {
            return [
                'ok' => false,
                'message' => 'กรุณาระบุ client-key และ secret-key ของ MOPH Notify ก่อนส่งการแจ้งเตือน',
                'status' => 422,
            ];
        }

        if (empty($messages)) {
            return [
                'ok' => false,
                'message' => 'ไม่มีข้อความสำหรับส่งแจ้งเตือน',
                'status' => 422,
            ];
        }

        $endpoint = $this->getEndpointUrl();

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'client-key' => $clientKey,
                    'secret-key' => $secretKey,
                ])
                ->acceptJson()
                ->post($endpoint, [
                    'messages' => $messages,
                ]);

            $json = $response->json();
            $messageCode = is_array($json) && isset($json['message_code'])
                ? (int) $json['message_code']
                : $response->status();
            $apiMessage = is_array($json) && isset($json['message'])
                ? (string) $json['message']
                : $response->body();

            if ($response->successful() && $messageCode === 200) {
                return [
                    'ok' => true,
                    'message' => 'ส่งการแจ้งเตือนผ่าน MOPH Notify สำเร็จ',
                    'status' => 200,
                    'response' => $json,
                ];
            }

            $friendlyError = match ($apiMessage) {
                'Unauthorized' => 'ข้อมูล client-key หรือ secret-key ไม่ถูกต้อง (Unauthorized)',
                'messages error' => 'รูปแบบข้อความ LINE Flex/Text ไม่ถูกต้อง (messages error)',
                'Send messages error' => 'MOPH Notify ส่งข้อความไม่สำเร็จ (Send messages error)',
                'require messages' => 'ไม่ได้ส่งฟิลด์ messages ไปยัง MOPH Notify',
                default => "ส่ง MOPH Notify ไม่สำเร็จ (HTTP {$response->status()}: {$apiMessage})",
            };

            return [
                'ok' => false,
                'message' => $friendlyError,
                'status' => $messageCode ?: $response->status(),
                'response' => $json ?? mb_substr($response->body(), 0, 300),
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => "เชื่อมต่อ MOPH Notify ไม่สำเร็จ: {$e->getMessage()}",
                'status' => 500,
            ];
        }
    }

    /**
     * Notify IT LINE group when a new Onepage submission arrives.
     *
     * @return array<string, mixed>
     */
    public function notifyNewSubmission(Submission $submission): array
    {
        if (! $this->shouldNotifyOnSubmit()) {
            return ['ok' => false, 'skipped' => true, 'message' => 'MOPH Notify on submit is disabled'];
        }

        $hospitalName = (string) Setting::getValue('hospital_name', 'โรงพยาบาลแม่วงก์');
        $channels = [];
        if ($submission->publish_to_facebook) {
            $channels[] = 'Facebook Page';
        }
        if ($submission->publish_to_website) {
            $channels[] = 'เว็บไซต์โรงพยาบาล';
        }
        $channelText = empty($channels) ? '-' : implode(', ', $channels);

        $reviewUrl = route('it.submissions.show', $submission);
        $now = now()->timezone('Asia/Bangkok');

        $bodyContents = [
            [
                'type' => 'box',
                'layout' => 'vertical',
                'backgroundColor' => '#DCFCE7',
                'cornerRadius' => '12px',
                'paddingTop' => 'md',
                'paddingBottom' => 'md',
                'paddingStart' => 'md',
                'paddingEnd' => 'md',
                'contents' => [
                    [
                        'type' => 'text',
                        'text' => 'มีคำขอเผยแพร่ Onepage ใหม่',
                        'weight' => 'bold',
                        'size' => 'md',
                        'color' => '#14532D',
                        'align' => 'center',
                        'wrap' => true,
                    ],
                    [
                        'type' => 'text',
                        'text' => "รหัสติดตาม: {$submission->tracking_code}",
                        'size' => 'xs',
                        'color' => '#166534',
                        'align' => 'center',
                        'margin' => 'xs',
                    ],
                ],
            ],
            [
                'type' => 'text',
                'text' => $submission->title,
                'weight' => 'bold',
                'size' => 'md',
                'color' => '#0F172A',
                'wrap' => true,
                'margin' => 'lg',
            ],
            [
                'type' => 'box',
                'layout' => 'vertical',
                'margin' => 'md',
                'spacing' => 'sm',
                'contents' => [
                    $this->infoRow('ผู้ส่ง', $submission->requester_name),
                    $this->infoRow('หน่วยงาน', $submission->requester_department),
                    $this->infoRow('ติดต่อ', $submission->requester_contact ?: '-'),
                    $this->infoRow('ช่องทาง', $channelText),
                ],
            ],
            [
                'type' => 'separator',
                'margin' => 'lg',
            ],
            $this->dateTimeRow($now->format('d/m/Y'), $now->format('H:i:s')),
        ];

        $bubble = [
            'type' => 'bubble',
            'size' => 'mega',
            'header' => $this->officialHeader($hospitalName, 'แจ้งเตือนคำขอ Onepage ใหม่', '#14532D'),
            'body' => [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => $bodyContents,
            ],
        ];

        // Attach Onepage image as hero when HTTPS public URL is available
        $imageUrl = $submission->rendered_image_path
            ? url('storage/' . ltrim($submission->rendered_image_path, '/'))
            : '';
        if (str_starts_with($imageUrl, 'https://')) {
            $bubble['hero'] = [
                'type' => 'image',
                'url' => $imageUrl,
                'size' => 'full',
                'aspectRatio' => '4:5',
                'aspectMode' => 'cover',
            ];
        }

        if (str_starts_with($reviewUrl, 'https://')) {
            $bubble['footer'] = [
                'type' => 'box',
                'layout' => 'vertical',
                'spacing' => 'sm',
                'contents' => [
                    [
                        'type' => 'button',
                        'style' => 'primary',
                        'color' => '#166534',
                        'height' => 'sm',
                        'action' => [
                            'type' => 'uri',
                            'label' => 'ตรวจสอบและอนุมัติโพสต์',
                            'uri' => $reviewUrl,
                        ],
                    ],
                ],
            ];
        }

        $result = $this->sendMessages([
            [
                'type' => 'flex',
                'altText' => "[{$hospitalName}] คำขอโพสต์ Onepage ใหม่ ({$submission->tracking_code}): {$submission->title}",
                'contents' => $bubble,
            ],
        ]);

        if (! $result['ok']) {
            Log::warning('MOPH Notify (new submission) failed', [
                'tracking_code' => $submission->tracking_code,
                'result' => $result,
            ]);
        }

        return $result;
    }

    /**
     * Notify LINE group when a submission is approved & published.
     *
     * @return array<string, mixed>
     */
    public function notifyPublished(Submission $submission): array
    {
        if (! $this->shouldNotifyOnPublish()) {
            return ['ok' => false, 'skipped' => true, 'message' => 'MOPH Notify on publish is disabled'];
        }

        $submission->loadMissing('publishLogs');
        $hospitalName = (string) Setting::getValue('hospital_name', 'โรงพยาบาลแม่วงก์');
        $now = now()->timezone('Asia/Bangkok');

        $successChannels = $submission->publishLogs
            ->where('status', PublishLog::STATUS_SUCCESS)
            ->pluck('channel')
            ->unique()
            ->map(fn ($ch) => $ch === PublishLog::CHANNEL_FACEBOOK ? 'Facebook Page' : 'เว็บไซต์โรงพยาบาล')
            ->values()
            ->all();

        $channelSummary = empty($successChannels) ? 'เผยแพร่แล้ว' : implode(' และ ', $successChannels);

        $bubble = [
            'type' => 'bubble',
            'size' => 'mega',
            'header' => $this->officialHeader($hospitalName, 'เผยแพร่ Onepage สำเร็จ', '#0F4C5C'),
            'body' => [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    [
                        'type' => 'box',
                        'layout' => 'vertical',
                        'backgroundColor' => '#DBEAFE',
                        'cornerRadius' => '12px',
                        'paddingTop' => 'md',
                        'paddingBottom' => 'md',
                        'paddingStart' => 'md',
                        'paddingEnd' => 'md',
                        'contents' => [
                            [
                                'type' => 'text',
                                'text' => 'เผยแพร่ Onepage เรียบร้อยแล้ว',
                                'weight' => 'bold',
                                'size' => 'md',
                                'color' => '#1E3A8A',
                                'align' => 'center',
                            ],
                            [
                                'type' => 'text',
                                'text' => "รหัสติดตาม: {$submission->tracking_code}",
                                'size' => 'xs',
                                'color' => '#1D4ED8',
                                'align' => 'center',
                                'margin' => 'xs',
                            ],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'text' => $submission->title,
                        'weight' => 'bold',
                        'size' => 'md',
                        'color' => '#0F172A',
                        'wrap' => true,
                        'margin' => 'lg',
                    ],
                    [
                        'type' => 'box',
                        'layout' => 'vertical',
                        'margin' => 'md',
                        'spacing' => 'sm',
                        'contents' => [
                            $this->infoRow('หน่วยงาน', $submission->requester_department),
                            $this->infoRow('เผยแพร่ที่', $channelSummary),
                        ],
                    ],
                    [
                        'type' => 'separator',
                        'margin' => 'lg',
                    ],
                    $this->dateTimeRow($now->format('d/m/Y'), $now->format('H:i:s')),
                ],
            ],
        ];

        $trackUrl = route('public.track', ['code' => $submission->tracking_code]);
        if (str_starts_with($trackUrl, 'https://')) {
            $bubble['footer'] = [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    [
                        'type' => 'button',
                        'style' => 'primary',
                        'color' => '#0284C7',
                        'height' => 'sm',
                        'action' => [
                            'type' => 'uri',
                            'label' => 'ดูสถานะและลิงก์โพสต์',
                            'uri' => $trackUrl,
                        ],
                    ],
                ],
            ];
        }

        $result = $this->sendMessages([
            [
                'type' => 'flex',
                'altText' => "[{$hospitalName}] เผยแพร่ Onepage แล้ว ({$submission->tracking_code}): {$submission->title}",
                'contents' => $bubble,
            ],
        ]);

        if (! $result['ok']) {
            Log::warning('MOPH Notify (published) failed', [
                'tracking_code' => $submission->tracking_code,
                'result' => $result,
            ]);
        }

        return $result;
    }

    /**
     * Send a test Flex Message via MOPH Notify from IT Settings.
     *
     * @return array<string, mixed>
     */
    public function sendTestNotification(): array
    {
        $hospitalName = (string) Setting::getValue('hospital_name', 'โรงพยาบาลแม่วงก์');
        $now = now()->timezone('Asia/Bangkok');

        $bubble = [
            'type' => 'bubble',
            'size' => 'mega',
            'header' => $this->officialHeader($hospitalName, 'MOPH Notify • ทดสอบการเชื่อมต่อ', '#14532D'),
            'body' => [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    [
                        'type' => 'box',
                        'layout' => 'vertical',
                        'backgroundColor' => '#DCE7FF',
                        'cornerRadius' => '15px',
                        'paddingTop' => 'lg',
                        'paddingBottom' => 'lg',
                        'paddingStart' => '8px',
                        'paddingEnd' => '8px',
                        'contents' => [
                            [
                                'type' => 'text',
                                'text' => 'ทดสอบ MOPH Notify สำเร็จ',
                                'weight' => 'bold',
                                'size' => 'lg',
                                'color' => '#2D2D2D',
                                'align' => 'center',
                                'adjustMode' => 'shrink-to-fit',
                            ],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'text' => "เชื่อมต่อระบบจัดการ Onepage กับ MOPH Notify เรียบร้อยแล้ว ({$hospitalName})",
                        'size' => 'sm',
                        'color' => '#334155',
                        'align' => 'center',
                        'wrap' => true,
                        'margin' => 'lg',
                    ],
                    [
                        'type' => 'separator',
                        'margin' => 'lg',
                    ],
                    $this->dateTimeRow($now->format('d:m:Y'), $now->format('H:i:s')),
                ],
            ],
        ];

        return $this->sendMessages([
            [
                'type' => 'flex',
                'altText' => "ทดสอบ MOPH Notify — ระบบ Onepage {$hospitalName}",
                'contents' => $bubble,
            ],
        ]);
    }

    /**
     * Build a crisp native LINE Flex header (no external CDN image dependency).
     *
     * @return array<string, mixed>
     */
    protected function officialHeader(string $hospitalName, string $subtitle, string $bgColor = '#14532D'): array
    {
        return [
            'type' => 'box',
            'layout' => 'vertical',
            'backgroundColor' => $bgColor,
            'paddingTop' => '16px',
            'paddingBottom' => '16px',
            'paddingStart' => '20px',
            'paddingEnd' => '20px',
            'contents' => [
                [
                    'type' => 'text',
                    'text' => $hospitalName,
                    'color' => '#FFFFFF',
                    'weight' => 'bold',
                    'size' => 'lg',
                    'wrap' => true,
                ],
                [
                    'type' => 'text',
                    'text' => $subtitle,
                    'color' => '#BBF7D0',
                    'size' => 'xs',
                    'margin' => 'xs',
                    'wrap' => true,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function infoRow(string $label, string $value): array
    {
        return [
            'type' => 'box',
            'layout' => 'baseline',
            'spacing' => 'sm',
            'contents' => [
                [
                    'type' => 'text',
                    'text' => $label,
                    'color' => '#64748B',
                    'size' => 'xs',
                    'flex' => 2,
                ],
                [
                    'type' => 'text',
                    'text' => $value,
                    'color' => '#1E293B',
                    'size' => 'xs',
                    'weight' => 'bold',
                    'wrap' => true,
                    'flex' => 5,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function dateTimeRow(string $dateStr, string $timeStr): array
    {
        return [
            'type' => 'box',
            'layout' => 'horizontal',
            'margin' => 'md',
            'contents' => [
                [
                    'type' => 'box',
                    'layout' => 'horizontal',
                    'contents' => [
                        [
                            'type' => 'text',
                            'text' => 'วันที่',
                            'size' => 'xs',
                            'color' => '#64748B',
                            'flex' => 0,
                        ],
                        [
                            'type' => 'text',
                            'text' => $dateStr,
                            'size' => 'xs',
                            'weight' => 'bold',
                            'color' => '#0F172A',
                            'margin' => 'sm',
                        ],
                    ],
                ],
                [
                    'type' => 'separator',
                    'margin' => 'sm',
                ],
                [
                    'type' => 'box',
                    'layout' => 'horizontal',
                    'margin' => 'md',
                    'contents' => [
                        [
                            'type' => 'text',
                            'text' => 'เวลา',
                            'size' => 'xs',
                            'color' => '#64748B',
                            'flex' => 0,
                        ],
                        [
                            'type' => 'text',
                            'text' => $timeStr,
                            'size' => 'xs',
                            'weight' => 'bold',
                            'color' => '#0F172A',
                            'margin' => 'sm',
                        ],
                    ],
                ],
            ],
        ];
    }
}
