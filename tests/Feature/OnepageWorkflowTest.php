<?php

namespace Tests\Feature;

use App\Models\PublishLog;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\Template;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OnepageWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_templates_api_returns_three_official_templates_and_hospital_branding(): void
    {
        $response = $this->getJson('/api/templates');

        $response->assertOk()
            ->assertJsonCount(3, 'templates')
            ->assertJsonStructure([
                'templates' => [
                    '*' => ['id', 'name', 'slug', 'category', 'aspect_ratio', 'width', 'height', 'layout_config'],
                ],
                'branding' => [
                    'hospital_name',
                    'hospital_subtitle',
                    'hospital_ministry',
                    'hospital_address',
                    'hospital_phone',
                    'hospital_facebook',
                    'hospital_website',
                    'primary_color',
                    'secondary_color',
                    'hospital_logo',
                    'hospital_logo_url',
                    'director_name',
                    'director_title',
                    'director_photo',
                    'director_photo_url',
                ],
            ])
            ->assertJsonPath('templates.0.slug', 'pr-news')
            ->assertJsonPath('templates.0.layout_config.banner_image', '/images/templates/banner-pr.jpg')
            ->assertJsonPath('templates.0.layout_config.bg_image', '/images/templates/newsletter-bg.jpg')
            ->assertJsonPath('templates.0.layout_config.ribbon_label', 'จดหมายข่าวประชาสัมพันธ์')
            ->assertJsonPath('templates.1.slug', 'donation')
            ->assertJsonPath('templates.1.layout_config.banner_image', '/images/templates/banner-donation.jpg')
            ->assertJsonPath('templates.2.slug', 'recruitment')
            ->assertJsonPath('templates.2.layout_config.banner_image', '/images/templates/banner-recruitment.jpg')
            ->assertJsonPath('templates.2.layout_config.photo_count', 4)
            ->assertJsonPath('branding.hospital_name', 'โรงพยาบาลแม่วงก์')
            ->assertJsonPath('branding.primary_color', '#166534')
            ->assertJsonPath('branding.secondary_color', '#65A30D')
            ->assertJsonPath('branding.hospital_ministry', 'สำนักงานสาธารณสุขจังหวัดนครสวรรค์')
            ->assertJsonPath('branding.director_name', 'นพ.สมชาย ใจดี')
            ->assertJsonPath('branding.director_title', 'ผู้อำนวยการโรงพยาบาลแม่วงก์');
    }

    public function test_public_submission_accepts_multipart_file_and_returns_tracking_code(): void
    {
        Storage::fake('public');
        $template = Template::firstOrFail();

        $file = UploadedFile::fake()->createWithContent(
            'announcement.png',
            base64_decode(self::TINY_PNG_BASE64)
        );

        $response = $this->post('/api/submissions', [
            'template_id' => $template->id,
            'title' => 'ประกาศฉีดวัคซีนไข้หวัดใหญ่ประจำปี',
            'subtitle' => 'สำหรับบุคลากรและประชาชนกลุ่มเสี่ยง',
            'body_text' => 'ให้บริการทุกวันจันทร์ - ศุกร์ เวลา 08.30 - 15.00 น.',
            'caption' => 'ขอเชิญชวนประชาชนกลุ่มเสี่ยงเข้ารับวัคซีนฟรี',
            'aspect_ratio' => '1:1',
            'requester_name' => 'พยาบาลสมหญิง ใจดี',
            'requester_department' => 'กลุ่มงานเวชกรรมสังคม',
            'requester_contact' => 'ต่อ 1234',
            'publish_to_facebook' => true,
            'publish_to_website' => true,
            'image' => $file,
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('submission.status', Submission::STATUS_PENDING);

        $trackingCode = $response->json('tracking_code');
        $this->assertMatchesRegularExpression('/^OP-\d{4}-\d{4}$/', $trackingCode);

        $submission = Submission::where('tracking_code', $trackingCode)->firstOrFail();
        $this->assertNotNull($submission->rendered_image_path);
        Storage::disk('public')->assertExists($submission->rendered_image_path);
    }

    public function test_public_submission_accepts_base64_image_data_and_returns_tracking_code(): void
    {
        Storage::fake('public');
        $template = Template::firstOrFail();

        $response = $this->postJson('/api/submissions', [
            'template_id' => $template->id,
            'title' => 'แจ้งเปลี่ยนแปลงเวลาคลินิกนอกเวลา',
            'subtitle' => 'เริ่มตั้งแต่วันจันทร์หน้า',
            'body_text' => 'เปิดให้บริการ 16.30 - 20.00 น.',
            'caption' => 'แจ้งเวลาให้บริการคลินิกนอกเวลา',
            'aspect_ratio' => '4:5',
            'requester_name' => 'นายสมชาย รักษาดี',
            'requester_department' => 'แผนกผู้ป่วยนอก',
            'publish_to_facebook' => true,
            'publish_to_website' => true,
            'image_data' => 'data:image/png;base64,' . self::TINY_PNG_BASE64,
        ]);

        $response->assertCreated();

        $trackingCode = $response->json('tracking_code');
        $this->assertMatchesRegularExpression('/^OP-\d{4}-\d{4}$/', $trackingCode);

        $submission = Submission::where('tracking_code', $trackingCode)->firstOrFail();
        Storage::disk('public')->assertExists($submission->rendered_image_path);
    }

    public function test_public_track_endpoint_returns_status_and_publish_logs(): void
    {
        Storage::fake('public');
        $submission = $this->createSampleSubmission();

        PublishLog::create([
            'submission_id' => $submission->id,
            'channel' => PublishLog::CHANNEL_FACEBOOK,
            'mode' => 'sandbox',
            'status' => PublishLog::STATUS_SUCCESS,
            'external_id' => 'fb_sandbox_test_1',
            'external_url' => 'https://facebook.com/sandbox/posts/fb_sandbox_test_1',
            'attempted_at' => now(),
        ]);

        $response = $this->getJson("/api/submissions/track/{$submission->tracking_code}");

        $response->assertOk()
            ->assertJsonPath('tracking_code', $submission->tracking_code)
            ->assertJsonPath('status', Submission::STATUS_PENDING)
            ->assertJsonCount(1, 'publish_logs')
            ->assertJsonPath('publish_logs.0.channel', 'facebook')
            ->assertJsonPath('publish_logs.0.status', 'success');

        $this->getJson('/api/submissions/track/OP-9999-9999')
            ->assertNotFound();
    }

    public function test_unauthenticated_access_to_it_redirects_to_login(): void
    {
        $this->get('/it')
            ->assertRedirect(route('it.login'));

        $this->get('/it/submissions')
            ->assertRedirect(route('it.login'));

        $this->get('/it/settings')
            ->assertRedirect(route('it.login'));
    }

    public function test_it_login_with_seeded_username_succeeds(): void
    {
        $response = $this->post('/it/login', [
            'username' => 'itadmin',
            'password' => 'password1234',
        ]);

        $response->assertRedirect(route('it.dashboard'));
        $this->assertAuthenticated();
        $this->assertSame('itadmin', auth()->user()->username);
    }

    public function test_it_approve_and_publish_in_default_sandbox_and_builtin_mode(): void
    {
        Storage::fake('public');
        $admin = User::where('username', 'itadmin')->firstOrFail();
        $submission = $this->createSampleSubmission();

        $response = $this->actingAs($admin)
            ->post(route('it.submissions.approve', $submission));

        $response->assertRedirect(route('it.submissions.show', $submission));

        $submission->refresh();
        $this->assertSame(Submission::STATUS_PUBLISHED, $submission->status);
        $this->assertNotNull($submission->published_at);
        $this->assertSame($admin->id, $submission->reviewed_by);

        $logs = $submission->publishLogs()->get();
        $this->assertCount(2, $logs);

        $fbLog = $logs->firstWhere('channel', PublishLog::CHANNEL_FACEBOOK);
        $webLog = $logs->firstWhere('channel', PublishLog::CHANNEL_WEBSITE);

        $this->assertNotNull($fbLog);
        $this->assertSame('sandbox', $fbLog->mode);
        $this->assertSame(PublishLog::STATUS_SUCCESS, $fbLog->status);
        $this->assertStringStartsWith('fb_sandbox_', (string) $fbLog->external_id);
        $this->assertStringContainsString('facebook.com/sandbox/posts/', (string) $fbLog->external_url);

        $this->assertNotNull($webLog);
        $this->assertSame('builtin', $webLog->mode);
        $this->assertSame(PublishLog::STATUS_SUCCESS, $webLog->status);
        $this->assertSame("news-{$submission->id}", $webLog->external_id);
        $this->assertStringContainsString("/news#{$submission->tracking_code}", (string) $webLog->external_url);

        // Published website announcement appears on public v1 feed
        $feedResponse = $this->getJson('/api/v1/announcements');
        $feedResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.tracking_code', $submission->tracking_code)
            ->assertJsonPath('data.0.title', $submission->title);
    }

    public function test_it_approve_and_publish_in_live_facebook_and_webhook_mode_success(): void
    {
        Storage::fake('public');
        $admin = User::where('username', 'itadmin')->firstOrFail();
        $submission = $this->createSampleSubmission();

        Setting::setValue('fb_mode', 'live', 'facebook');
        Setting::setValue('fb_page_id', '1234567890', 'facebook');
        Setting::setValue('fb_access_token', 'EAAG-test-token', 'facebook', true);

        Setting::setValue('web_mode', 'webhook', 'website');
        Setting::setValue('web_endpoint_url', 'https://hospital.example.com/api/news-webhook', 'website');
        Setting::setValue('web_auth_token', 'secret-webhook-token', 'website', true);

        Http::fake([
            'https://graph.facebook.com/v21.0/1234567890/photos' => Http::response([
                'id' => '987654321',
                'post_id' => '1234567890_987654321',
            ], 200),
            'https://hospital.example.com/api/news-webhook' => Http::response([
                'id' => 'ext-news-42',
                'url' => 'https://hospital.example.com/news/42',
            ], 200),
        ]);

        $response = $this->actingAs($admin)
            ->post(route('it.submissions.approve', $submission));

        $response->assertRedirect(route('it.submissions.show', $submission));

        $submission->refresh();
        $this->assertSame(Submission::STATUS_PUBLISHED, $submission->status);
        $this->assertNotNull($submission->published_at);

        $fbLog = $submission->publishLogs()->where('channel', PublishLog::CHANNEL_FACEBOOK)->firstOrFail();
        $this->assertSame('live', $fbLog->mode);
        $this->assertSame(PublishLog::STATUS_SUCCESS, $fbLog->status);
        $this->assertSame('1234567890_987654321', $fbLog->external_id);
        $this->assertSame('https://www.facebook.com/1234567890_987654321', $fbLog->external_url);

        $webLog = $submission->publishLogs()->where('channel', PublishLog::CHANNEL_WEBSITE)->firstOrFail();
        $this->assertSame('webhook', $webLog->mode);
        $this->assertSame(PublishLog::STATUS_SUCCESS, $webLog->status);
        $this->assertSame('ext-news-42', $webLog->external_id);
        $this->assertSame('https://hospital.example.com/news/42', $webLog->external_url);

        Http::assertSent(function ($request) use ($submission) {
            return $request->url() === 'https://hospital.example.com/api/news-webhook'
                && $request->hasHeader('Authorization', 'Bearer secret-webhook-token')
                && $request['tracking_code'] === $submission->tracking_code;
        });
    }

    public function test_live_facebook_failure_sets_partial_failed_and_retry_recovers_to_published(): void
    {
        Storage::fake('public');
        $admin = User::where('username', 'itadmin')->firstOrFail();
        $submission = $this->createSampleSubmission();

        Setting::setValue('fb_mode', 'live', 'facebook');
        Setting::setValue('fb_page_id', '1234567890', 'facebook');
        Setting::setValue('fb_access_token', 'EAAG-test-token', 'facebook', true);

        Setting::setValue('web_mode', 'webhook', 'website');
        Setting::setValue('web_endpoint_url', 'https://hospital.example.com/api/news-webhook', 'website');
        Setting::setValue('web_auth_token', 'secret-webhook-token', 'website', true);

        Http::fake([
            'https://graph.facebook.com/v21.0/1234567890/photos' => Http::sequence()
                ->push(['error' => ['message' => 'Invalid OAuth access token']], 400)
                ->push(['id' => '555666', 'post_id' => '1234567890_555666'], 200),
            'https://hospital.example.com/api/news-webhook' => Http::response([
                'id' => 'ext-news-99',
                'url' => 'https://hospital.example.com/news/99',
            ], 200),
        ]);

        // First publish: Facebook fails, Website succeeds -> partial_failed
        $this->actingAs($admin)
            ->post(route('it.submissions.approve', $submission))
            ->assertRedirect(route('it.submissions.show', $submission));

        $submission->refresh();
        $this->assertSame(Submission::STATUS_PARTIAL_FAILED, $submission->status);
        $this->assertNotNull($submission->published_at);

        $this->assertDatabaseHas('publish_logs', [
            'submission_id' => $submission->id,
            'channel' => PublishLog::CHANNEL_FACEBOOK,
            'status' => PublishLog::STATUS_FAILED,
            'error_message' => 'Invalid OAuth access token',
        ]);
        $this->assertDatabaseHas('publish_logs', [
            'submission_id' => $submission->id,
            'channel' => PublishLog::CHANNEL_WEBSITE,
            'status' => PublishLog::STATUS_SUCCESS,
        ]);

        // Retry failed channel: only Facebook is retried and succeeds -> published
        $this->actingAs($admin)
            ->post(route('it.submissions.retry', $submission))
            ->assertRedirect(route('it.submissions.show', $submission));

        $submission->refresh();
        $this->assertSame(Submission::STATUS_PUBLISHED, $submission->status);

        // Website should still have only 1 log (not duplicated), Facebook should have 2 (1 failed + 1 success)
        $this->assertSame(1, $submission->publishLogs()->where('channel', PublishLog::CHANNEL_WEBSITE)->count());
        $this->assertSame(2, $submission->publishLogs()->where('channel', PublishLog::CHANNEL_FACEBOOK)->count());
        $this->assertDatabaseHas('publish_logs', [
            'submission_id' => $submission->id,
            'channel' => PublishLog::CHANNEL_FACEBOOK,
            'status' => PublishLog::STATUS_SUCCESS,
            'external_id' => '1234567890_555666',
        ]);
    }

    public function test_website_wordpress_mode_uploads_media_and_creates_post(): void
    {
        Storage::fake('public');
        $admin = User::where('username', 'itadmin')->firstOrFail();
        $submission = $this->createSampleSubmission([
            'publish_to_facebook' => false,
            'publish_to_website' => true,
        ]);

        Setting::setValue('web_mode', 'wordpress', 'website');
        Setting::setValue('web_endpoint_url', 'https://wp.hospital.local', 'website');
        Setting::setValue('web_auth_token', 'wp-app-token', 'website', true);

        Http::fake([
            'https://wp.hospital.local/wp-json/wp/v2/media' => Http::response([
                'id' => 77,
                'source_url' => 'https://wp.hospital.local/wp-content/uploads/onepage.png',
            ], 201),
            'https://wp.hospital.local/wp-json/wp/v2/posts' => Http::response([
                'id' => 305,
                'link' => 'https://wp.hospital.local/announcements/305',
            ], 201),
        ]);

        $this->actingAs($admin)
            ->post(route('it.submissions.approve', $submission))
            ->assertRedirect(route('it.submissions.show', $submission));

        $submission->refresh();
        $this->assertSame(Submission::STATUS_PUBLISHED, $submission->status);

        $webLog = $submission->publishLogs()->where('channel', PublishLog::CHANNEL_WEBSITE)->firstOrFail();
        $this->assertSame('wordpress', $webLog->mode);
        $this->assertSame(PublishLog::STATUS_SUCCESS, $webLog->status);
        $this->assertSame('305', $webLog->external_id);
        $this->assertSame('https://wp.hospital.local/announcements/305', $webLog->external_url);
    }

    public function test_connection_test_endpoints_for_facebook_and_website(): void
    {
        $admin = User::where('username', 'itadmin')->firstOrFail();

        // Default sandbox & builtin
        $this->actingAs($admin)
            ->postJson(route('it.settings.test-facebook'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mode', 'sandbox');

        $this->actingAs($admin)
            ->postJson(route('it.settings.test-website'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mode', 'builtin');

        // Live Facebook connection test
        Setting::setValue('fb_mode', 'live', 'facebook');
        Setting::setValue('fb_page_id', '999888', 'facebook');
        Setting::setValue('fb_access_token', 'valid-token', 'facebook', true);

        Http::fake([
            'https://graph.facebook.com/v21.0/999888*' => Http::response([
                'id' => '999888',
                'name' => 'โรงพยาบาลตัวอย่าง Official',
            ], 200),
        ]);

        $this->actingAs($admin)
            ->postJson(route('it.settings.test-facebook'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mode', 'live')
            ->assertJsonPath('details.name', 'โรงพยาบาลตัวอย่าง Official');
    }

    public function test_it_reject_with_reason_sets_rejected_status_and_reason(): void
    {
        Storage::fake('public');
        $admin = User::where('username', 'itadmin')->firstOrFail();
        $submission = $this->createSampleSubmission();

        $response = $this->actingAs($admin)
            ->post(route('it.submissions.reject', $submission), [
                'reject_reason' => 'กรุณาตรวจสอบวันที่ในโปสเตอร์ให้ถูกต้องอีกครั้ง',
            ]);

        $response->assertRedirect(route('it.submissions.show', $submission));

        $submission->refresh();
        $this->assertSame(Submission::STATUS_REJECTED, $submission->status);
        $this->assertSame('กรุณาตรวจสอบวันที่ในโปสเตอร์ให้ถูกต้องอีกครั้ง', $submission->reject_reason);
        $this->assertSame($admin->id, $submission->reviewed_by);
        $this->assertNotNull($submission->reviewed_at);
    }

    public function test_it_settings_can_update_hospital_branding_and_director_photo(): void
    {
        Storage::fake('public');
        $admin = User::where('username', 'itadmin')->firstOrFail();

        $directorPhoto = UploadedFile::fake()->createWithContent(
            'director.png',
            base64_decode(self::TINY_PNG_BASE64)
        );

        $response = $this->actingAs($admin)
            ->post(route('it.settings.update'), [
                'hospital_name' => 'โรงพยาบาลรัฐบาลตัวอย่าง',
                'hospital_subtitle' => 'กลุ่มงานประชาสัมพันธ์',
                'hospital_ministry' => 'กระทรวงสาธารณสุข',
                'hospital_address' => '99 ถ.ราชการ จ.กรุงเทพฯ 10200',
                'hospital_phone' => '0-2999-8888',
                'hospital_facebook' => 'โรงพยาบาลรัฐบาลตัวอย่าง Official',
                'hospital_website' => 'www.govhospital.go.th',
                'primary_color' => '#0F766E',
                'secondary_color' => '#0284C7',
                'director_name' => 'พญ.สุขใจ รักษาดี',
                'director_title' => 'ผู้อำนวยการโรงพยาบาลรัฐบาลตัวอย่าง',
                'director_photo' => $directorPhoto,
                'fb_mode' => 'sandbox',
                'web_mode' => 'builtin',
            ]);

        $response->assertRedirect(route('it.settings.index'));

        $storedPhotoPath = Setting::getValue('director_photo');
        $this->assertNotNull($storedPhotoPath);
        $this->assertStringStartsWith('branding/', $storedPhotoPath);
        Storage::disk('public')->assertExists($storedPhotoPath);

        $this->getJson('/api/templates')
            ->assertOk()
            ->assertJsonPath('branding.hospital_ministry', 'กระทรวงสาธารณสุข')
            ->assertJsonPath('branding.director_name', 'พญ.สุขใจ รักษาดี')
            ->assertJsonPath('branding.director_title', 'ผู้อำนวยการโรงพยาบาลรัฐบาลตัวอย่าง')
            ->assertJsonPath('branding.director_photo', $storedPhotoPath);

        // Remove director photo
        $this->actingAs($admin)
            ->post(route('it.settings.update'), [
                'hospital_name' => 'โรงพยาบาลรัฐบาลตัวอย่าง',
                'hospital_subtitle' => 'กลุ่มงานประชาสัมพันธ์',
                'hospital_ministry' => 'กระทรวงสาธารณสุข',
                'primary_color' => '#0F766E',
                'secondary_color' => '#0284C7',
                'director_name' => 'พญ.สุขใจ รักษาดี',
                'director_title' => 'ผู้อำนวยการโรงพยาบาลรัฐบาลตัวอย่าง',
                'remove_director_photo' => '1',
                'fb_mode' => 'sandbox',
                'web_mode' => 'builtin',
            ])
            ->assertRedirect(route('it.settings.index'));

        $this->assertNull(Setting::getValue('director_photo'));
        Storage::disk('public')->assertMissing($storedPhotoPath);
    }

    public function test_moph_notify_sends_flex_message_on_submission_and_test_endpoint(): void
    {
        Storage::fake('public');
        $admin = User::where('username', 'itadmin')->firstOrFail();

        Setting::setValue('moph_notify_enabled', '1', 'moph_notify');
        Setting::setValue('moph_notify_url', 'https://morpromt2f.moph.go.th', 'moph_notify');
        Setting::setValue('moph_notify_client_key', 'test-client-key', 'moph_notify', true);
        Setting::setValue('moph_notify_secret_key', 'test-secret-key', 'moph_notify', true);
        Setting::setValue('moph_notify_on_submit', '1', 'moph_notify');

        Http::fake([
            'https://morpromt2f.moph.go.th/api/notify/send' => Http::response([
                'message' => 'Success',
                'message_code' => 200,
            ], 200),
        ]);

        // 1. Test connection button endpoint
        $this->actingAs($admin)
            ->postJson(route('it.settings.test-moph-notify'))
            ->assertOk()
            ->assertJsonPath('ok', true);

        // 2. Public submission automatically triggers MOPH Notify
        $this->postJson('/api/submissions', [
            'title' => 'ทดสอบแจ้งเตือน MOPH Notify',
            'requester_name' => 'นายทดสอบ แจ้งเตือน',
            'requester_department' => 'กลุ่มงานไอที',
            'requester_contact' => '056238012',
            'publish_to_facebook' => true,
            'publish_to_website' => true,
            'image_data' => 'data:image/png;base64,' . self::TINY_PNG_BASE64,
        ])->assertCreated();

        Http::assertSentCount(2);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://morpromt2f.moph.go.th/api/notify/send'
                && $request->hasHeader('client-key', 'test-client-key')
                && $request->hasHeader('secret-key', 'test-secret-key')
                && is_array($request['messages'] ?? null)
                && ($request['messages'][0]['type'] ?? null) === 'flex';
        });
    }

    public function test_it_users_crud_and_self_delete_protection(): void
    {
        $admin = User::where('username', 'itadmin')->firstOrFail();

        // List users
        $this->actingAs($admin)
            ->get(route('it.users.index'))
            ->assertOk()
            ->assertSee('itadmin');

        // Create second IT admin user
        $this->actingAs($admin)
            ->post(route('it.users.store'), [
                'name' => 'นายไอที สอง',
                'username' => 'itstaff2',
                'email' => 'itstaff2@mwg.moph.go.th',
                'role' => User::ROLE_IT_STAFF,
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertRedirect(route('it.users.index'));

        $newUser = User::where('username', 'itstaff2')->firstOrFail();

        // Update user role & name
        $this->actingAs($admin)
            ->put(route('it.users.update', $newUser), [
                'name' => 'นายไอที สอง (อัปเดต)',
                'username' => 'itstaff2',
                'email' => 'itstaff2@mwg.moph.go.th',
                'role' => User::ROLE_ADMIN,
            ])
            ->assertRedirect(route('it.users.index'));

        $newUser->refresh();
        $this->assertSame('นายไอที สอง (อัปเดต)', $newUser->name);
        $this->assertSame(User::ROLE_ADMIN, $newUser->role);

        // Cannot delete self
        $this->actingAs($admin)
            ->delete(route('it.users.destroy', $admin))
            ->assertRedirect(route('it.users.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Can delete other user
        $this->actingAs($admin)
            ->delete(route('it.users.destroy', $newUser))
            ->assertRedirect(route('it.users.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $newUser->id]);
    }

    protected function createSampleSubmission(array $overrides = []): Submission
    {
        $template = Template::firstOrFail();
        $trackingCode = Submission::generateTrackingCode();
        $imagePath = 'onepages/test/' . strtolower($trackingCode) . '.png';
        Storage::disk('public')->put($imagePath, base64_decode(self::TINY_PNG_BASE64));

        return Submission::create(array_merge([
            'tracking_code' => $trackingCode,
            'template_id' => $template->id,
            'title' => 'ประชาสัมพันธ์ตรวจสุขภาพประจำปี 2570',
            'subtitle' => 'ฟรีสำหรับผู้มีสิทธิบัตรทอง',
            'body_text' => 'ติดต่อลงทะเบียนที่อาคารผู้ป่วยนอก ชั้น 1',
            'caption' => 'เชิญชวนประชาชนตรวจสุขภาพประจำปีฟรี',
            'aspect_ratio' => '1:1',
            'rendered_image_path' => $imagePath,
            'requester_name' => 'นพ.ทดสอบ ระบบดี',
            'requester_department' => 'กลุ่มงานประชาสัมพันธ์',
            'requester_contact' => '081-234-5678',
            'publish_to_facebook' => true,
            'publish_to_website' => true,
            'status' => Submission::STATUS_PENDING,
        ], $overrides));
    }
}
