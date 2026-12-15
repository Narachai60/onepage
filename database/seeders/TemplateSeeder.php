<?php

namespace Database\Seeders;

use App\Models\Template;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $officialSlugs = ['pr-news', 'donation', 'recruitment'];

        Template::query()->whereNotIn('slug', $officialSlugs)->delete();

        $templates = [
            [
                'name' => 'เทมเพลตประชาสัมพันธ์',
                'slug' => 'pr-news',
                'category' => 'pr',
                'aspect_ratio' => '4:5',
                'width' => 1080,
                'height' => 1350,
                'sort_order' => 1,
                'is_active' => true,
                'layout_config' => [
                    'banner_image' => '/images/templates/banner-pr.jpg',
                    'bg_image' => '/images/templates/newsletter-bg.jpg',
                    'primary' => '#166534',
                    'secondary' => '#4D7C0F',
                    'accent' => '#EAB308',
                    'footer_bg' => '#14532D',
                    'ribbon_label' => 'จดหมายข่าวประชาสัมพันธ์',
                    'hashtag' => '#โรงพยาบาลแม่วงก์  #คนแม่วงก์สุขภาพดี',
                    'bg' => '#F8FAFC',
                    'badge' => 'ประชาสัมพันธ์',
                    'photo_count' => 4,
                    'block_style' => 'pr-news',
                    'fontFamily' => 'Sarabun',
                    'default_title' => 'หัวข้อข่าวประชาสัมพันธ์โรงพยาบาลแม่วงก์',
                    'default_subtitle' => 'รายละเอียดสั้น ๆ หรือชื่อกิจกรรมสำคัญ',
                    'default_body' => "• รายละเอียดกิจกรรมหรือบริการสำหรับประชาชน\n• วัน เวลา และสถานที่ให้บริการ\n• สอบถามข้อมูลเพิ่มเติมได้ที่กลุ่มงานประชาสัมพันธ์ โรงพยาบาลแม่วงก์",
                ],
            ],
            [
                'name' => 'เทมเพลตบริจาค',
                'slug' => 'donation',
                'category' => 'donation',
                'aspect_ratio' => '4:5',
                'width' => 1080,
                'height' => 1350,
                'sort_order' => 2,
                'is_active' => true,
                'layout_config' => [
                    'banner_image' => '/images/templates/banner-donation.jpg',
                    'bg_image' => '/images/templates/newsletter-bg.jpg',
                    'primary' => '#0F766E',
                    'secondary' => '#B45309',
                    'accent' => '#F59E0B',
                    'footer_bg' => '#0F4C5C',
                    'ribbon_label' => 'จดหมายข่าวขอขอบคุณผู้บริจาค',
                    'hashtag' => '#โรงพยาบาลแม่วงก์  #ขอขอบคุณผู้มีจิตศรัทธา',
                    'bg' => '#FFFDF7',
                    'badge' => 'ขอขอบคุณผู้บริจาค',
                    'photo_count' => 4,
                    'block_style' => 'donation',
                    'fontFamily' => 'Sarabun',
                    'default_title' => 'ขอขอบคุณผู้มีจิตศรัทธาร่วมบริจาค',
                    'default_subtitle' => 'ชื่อผู้บริจาค / หน่วยงานที่มอบ',
                    'default_body' => "โรงพยาบาลแม่วงก์ขอขอบพระคุณผู้มีจิตศรัทธาเป็นอย่างสูง ที่ร่วมสนับสนุนครุภัณฑ์ทางการแพทย์และสมทบทุนเพื่อพัฒนาคุณภาพการดูแลรักษาผู้ป่วย\nขออาราธนาคุณพระศรีรัตนตรัยจงดลบันดาลให้ท่านและครอบครัวประสบแต่ความสุข ความเจริญ และสุขภาพแข็งแรงตลอดไป",
                ],
            ],
            [
                'name' => 'เทมเพลตรับสมัครงาน',
                'slug' => 'recruitment',
                'category' => 'recruitment',
                'aspect_ratio' => '4:5',
                'width' => 1080,
                'height' => 1350,
                'sort_order' => 3,
                'is_active' => true,
                'layout_config' => [
                    'banner_image' => '/images/templates/banner-recruitment.jpg',
                    'bg_image' => '/images/templates/newsletter-bg.jpg',
                    'primary' => '#1E3A8A',
                    'secondary' => '#0284C7',
                    'accent' => '#38BDF8',
                    'footer_bg' => '#1E3A8A',
                    'ribbon_label' => 'ประกาศรับสมัครงาน',
                    'hashtag' => '#โรงพยาบาลแม่วงก์  #ร่วมงานกับเรา',
                    'bg' => '#F8FAFC',
                    'badge' => 'ประกาศรับสมัครงาน',
                    'photo_count' => 4,
                    'block_style' => 'recruitment',
                    'fontFamily' => 'Sarabun',
                    'default_title' => 'ประกาศรับสมัครคัดเลือกบุคคลเพื่อจ้างเป็นลูกจ้าง',
                    'default_subtitle' => 'ตำแหน่ง พยาบาลวิชาชีพ / เจ้าพนักงาน (จำนวน 2 อัตรา)',
                    'default_body' => "• เปิดรับสมัครตั้งแต่บัดนี้ ถึงวันที่ 30 ของเดือน (ในวันและเวลาราชการ)\n• ยื่นใบสมัครด้วยตนเอง ณ กลุ่มงานบริหารทั่วไป โรงพยาบาลแม่วงก์\n• สอบถามรายละเอียดเพิ่มเติมและตรวจสอบคุณสมบัติได้ที่เว็บไซต์โรงพยาบาล",
                ],
            ],
        ];

        foreach ($templates as $data) {
            Template::query()->updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
        }
    }
}
