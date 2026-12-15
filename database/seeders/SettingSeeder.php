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
            ['key' => 'hospital_phone', 'value' => '056-238-000', 'group' => 'branding', 'is_secret' => false],
            ['key' => 'hospital_facebook', 'value' => 'โรงพยาบาลแม่วงก์', 'group' => 'branding', 'is_secret' => false],
            ['key' => 'hospital_website', 'value' => 'www.maewonghospital.go.th', 'group' => 'branding', 'is_secret' => false],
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
