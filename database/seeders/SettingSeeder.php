<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            // Branding
            ['key' => 'hospital_name', 'value' => 'โรงพยาบาลแม่วงก์', 'group' => 'branding', 'is_secret' => false],
            ['key' => 'hospital_subtitle', 'value' => 'กลุ่มงานประชาสัมพันธ์ โรงพยาบาลแม่วงก์', 'group' => 'branding', 'is_secret' => false],
            ['key' => 'hospital_ministry', 'value' => 'สำนักงานสาธารณสุขจังหวัดนครสวรรค์', 'group' => 'branding', 'is_secret' => false],
            ['key' => 'hospital_address', 'value' => 'อำเภอแม่วงก์ จังหวัดนครสวรรค์', 'group' => 'branding', 'is_secret' => false],
            ['key' => 'hospital_phone', 'value' => '056238012', 'group' => 'branding', 'is_secret' => false],
            ['key' => 'hospital_facebook', 'value' => 'โรงพยาบาลแม่วงก์', 'group' => 'branding', 'is_secret' => false],
            ['key' => 'hospital_website', 'value' => 'mwg.moph.go.th', 'group' => 'branding', 'is_secret' => false],
            ['key' => 'primary_color', 'value' => '#166534', 'group' => 'branding', 'is_secret' => false],
            ['key' => 'secondary_color', 'value' => '#65A30D', 'group' => 'branding', 'is_secret' => false],
            ['key' => 'hospital_logo', 'value' => null, 'group' => 'branding', 'is_secret' => false],
            ['key' => 'director_name', 'value' => 'นพ.สมชาย ใจดี', 'group' => 'branding', 'is_secret' => false],
            ['key' => 'director_title', 'value' => 'ผู้อำนวยการโรงพยาบาลแม่วงก์', 'group' => 'branding', 'is_secret' => false],
            ['key' => 'director_photo', 'value' => null, 'group' => 'branding', 'is_secret' => false],

            // Facebook
            ['key' => 'fb_mode', 'value' => 'sandbox', 'group' => 'facebook', 'is_secret' => false],
            ['key' => 'fb_page_id', 'value' => '', 'group' => 'facebook', 'is_secret' => false],
            ['key' => 'fb_access_token', 'value' => '', 'group' => 'facebook', 'is_secret' => true],

            // Website
            ['key' => 'web_mode', 'value' => 'builtin', 'group' => 'website', 'is_secret' => false],
            ['key' => 'web_endpoint_url', 'value' => '', 'group' => 'website', 'is_secret' => false],
            ['key' => 'web_auth_token', 'value' => '', 'group' => 'website', 'is_secret' => true],

            // MOPH Notify (LINE OA หมอพร้อม)
            ['key' => 'moph_notify_enabled', 'value' => '0', 'group' => 'moph_notify', 'is_secret' => false],
            ['key' => 'moph_notify_url', 'value' => 'https://morpromt2f.moph.go.th', 'group' => 'moph_notify', 'is_secret' => false],
            ['key' => 'moph_notify_client_key', 'value' => '', 'group' => 'moph_notify', 'is_secret' => true],
            ['key' => 'moph_notify_secret_key', 'value' => '', 'group' => 'moph_notify', 'is_secret' => true],
            ['key' => 'moph_notify_on_submit', 'value' => '1', 'group' => 'moph_notify', 'is_secret' => false],
            ['key' => 'moph_notify_on_publish', 'value' => '0', 'group' => 'moph_notify', 'is_secret' => false],
        ];

        foreach ($defaults as $item) {
            Setting::query()->firstOrCreate(
                ['key' => $item['key']],
                [
                    'value' => $item['value'],
                    'group' => $item['group'],
                    'is_secret' => $item['is_secret'],
                ]
            );
        }
    }
}
