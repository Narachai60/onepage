@php
    $isEdit = isset($template) && $template->exists;
    $defaultConfig = [
        'background' => '#F8FAFC',
        'primaryColor' => '#0F766E',
        'secondaryColor' => '#0284C7',
        'accentColor' => '#14B8A6',
        'fontFamily' => 'Sarabun',
        'header' => [
            'height' => 150,
            'background' => '#0F766E',
            'textColor' => '#FFFFFF',
            'showLogo' => true,
            'badgeText' => 'ประกาศประชาสัมพันธ์',
        ],
        'footer' => [
            'height' => 90,
            'background' => '#0F766E',
            'textColor' => '#E2E8F0',
            'defaultText' => 'กลุ่มงานประชาสัมพันธ์และสารสนเทศโรงพยาบาล',
        ],
        'elements' => [
            [
                'id' => 'title',
                'type' => 'textbox',
                'role' => 'title',
                'text' => 'หัวข้อประกาศประชาสัมพันธ์',
                'left' => 80,
                'top' => 230,
                'width' => 920,
                'fontSize' => 52,
                'fontWeight' => 'bold',
                'fill' => '#0F172A',
            ],
            [
                'id' => 'subtitle',
                'type' => 'textbox',
                'role' => 'subtitle',
                'text' => 'รายละเอียดสั้น ๆ หรือวันที่สำคัญ',
                'left' => 80,
                'top' => 360,
                'width' => 920,
                'fontSize' => 32,
                'fontWeight' => '600',
                'fill' => '#0F766E',
            ],
            [
                'id' => 'body',
                'type' => 'textbox',
                'role' => 'body_text',
                'text' => "• รายละเอียดข้อที่ 1\n• รายละเอียดข้อที่ 2\n• ช่องทางการติดต่อสอบถาม",
                'left' => 80,
                'top' => 450,
                'width' => 920,
                'fontSize' => 28,
                'fontWeight' => 'normal',
                'fill' => '#334155',
            ],
        ],
    ];

    $rawConfig = old('layout_config');
    if ($rawConfig) {
        $parsed = json_decode($rawConfig, true);
        $configArray = is_array($parsed) ? $parsed : $defaultConfig;
        $configJson = $rawConfig;
    } else {
        $configArray = ($isEdit && is_array($template->layout_config)) ? $template->layout_config : $defaultConfig;
        $configJson = json_encode($configArray, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    $primaryColor = $configArray['primaryColor'] ?? '#0F766E';
    $secondaryColor = $configArray['secondaryColor'] ?? '#0284C7';
    $accentColor = $configArray['accentColor'] ?? '#14B8A6';
    $bgColor = $configArray['background'] ?? '#F8FAFC';
    $headerBadgeText = $configArray['header']['badgeText'] ?? 'ประกาศประชาสัมพันธ์';
    $footerDefaultText = $configArray['footer']['defaultText'] ?? 'กลุ่มงานประชาสัมพันธ์และสารสนเทศโรงพยาบาล';
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Main Form Fields --}}
    <div class="lg:col-span-8 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
            <h2 class="font-heading font-semibold text-base text-slate-900 pb-3 border-b border-slate-100">ข้อมูลพื้นฐานเทมเพลต</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">
                        ชื่อเทมเพลต <span class="text-rose-600">*</span>
                    </label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $template->name ?? '') }}"
                        required
                        placeholder="เช่น ประกาศประชาสัมพันธ์ทั่วไป"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                    >
                </div>

                <div>
                    <label for="slug" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Slug (ภาษาอังกฤษ) @if($isEdit)<span class="text-rose-600">*</span>@endif
                    </label>
                    <input
                        type="text"
                        id="slug"
                        name="slug"
                        value="{{ old('slug', $template->slug ?? '') }}"
                        {{ $isEdit ? 'required' : '' }}
                        placeholder="เว้นว่างเพื่อให้ระบบสร้างอัตโนมัติ"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                    >
                </div>

                <div>
                    <label for="category" class="block text-sm font-medium text-slate-700 mb-1.5">
                        หมวดหมู่ <span class="text-rose-600">*</span>
                    </label>
                    <select
                        id="category"
                        name="category"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                    >
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}" {{ old('category', $template->category ?? 'general') === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="aspect_ratio" class="block text-sm font-medium text-slate-700 mb-1.5">
                        สัดส่วนภาพเริ่มต้น <span class="text-rose-600">*</span>
                    </label>
                    <select
                        id="aspect_ratio"
                        name="aspect_ratio"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                    >
                        @foreach($aspectRatios as $ratio => $dim)
                            <option value="{{ $ratio }}"
                                    data-width="{{ $dim['width'] }}"
                                    data-height="{{ $dim['height'] }}"
                                    {{ old('aspect_ratio', $template->aspect_ratio ?? '1:1') === $ratio ? 'selected' : '' }}>
                                {{ $ratio }} ({{ $dim['width'] }} × {{ $dim['height'] }} px)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="width" class="block text-sm font-medium text-slate-700 mb-1.5">ความกว้าง (px)</label>
                        <input
                            type="number"
                            id="width"
                            name="width"
                            min="200"
                            max="4096"
                            value="{{ old('width', $template->width ?? 1080) }}"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-mono focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                        >
                    </div>
                    <div>
                        <label for="height" class="block text-sm font-medium text-slate-700 mb-1.5">ความสูง (px)</label>
                        <input
                            type="number"
                            id="height"
                            name="height"
                            min="200"
                            max="4096"
                            value="{{ old('height', $template->height ?? 1080) }}"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-mono focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                        >
                    </div>
                </div>

                <div>
                    <label for="sort_order" class="block text-sm font-medium text-slate-700 mb-1.5">ลำดับการแสดงผล</label>
                    <input
                        type="number"
                        id="sort_order"
                        name="sort_order"
                        value="{{ old('sort_order', $template->sort_order ?? 0) }}"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                    >
                </div>

                <div class="flex items-end pb-1">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="hidden" name="is_active" value="0">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            {{ old('is_active', $template->is_active ?? true) ? 'checked' : '' }}
                            class="w-5 h-5 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                        >
                        <span class="text-sm font-medium text-slate-800">เปิดใช้งานเทมเพลตนี้ในหน้าสร้าง Onepage</span>
                    </label>
                </div>
            </div>
        </div>

        {{-- CI Colors & Header/Footer --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
            <div>
                <h2 class="font-heading font-semibold text-base text-slate-900">ชุดสีอัตลักษณ์ (Theme Colors) &amp; ส่วนหัว/ท้าย</h2>
                <p class="text-xs text-slate-500 mt-0.5">การเปลี่ยนสีด้านล่างจะอัปเดตค่าใน Layout Config JSON ให้อัตโนมัติ</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">สีหลัก (Primary)</label>
                    <div class="flex items-center gap-2">
                        <input type="color" id="picker_primary" value="{{ $primaryColor }}" class="w-10 h-10 rounded-lg border border-slate-300 cursor-pointer p-0.5">
                        <input type="text" id="hex_primary" value="{{ $primaryColor }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs font-mono uppercase">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">สีรอง (Secondary)</label>
                    <div class="flex items-center gap-2">
                        <input type="color" id="picker_secondary" value="{{ $secondaryColor }}" class="w-10 h-10 rounded-lg border border-slate-300 cursor-pointer p-0.5">
                        <input type="text" id="hex_secondary" value="{{ $secondaryColor }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs font-mono uppercase">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">สีเน้น (Accent)</label>
                    <div class="flex items-center gap-2">
                        <input type="color" id="picker_accent" value="{{ $accentColor }}" class="w-10 h-10 rounded-lg border border-slate-300 cursor-pointer p-0.5">
                        <input type="text" id="hex_accent" value="{{ $accentColor }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs font-mono uppercase">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">สีพื้นหลัง (Background)</label>
                    <div class="flex items-center gap-2">
                        <input type="color" id="picker_bg" value="{{ $bgColor }}" class="w-10 h-10 rounded-lg border border-slate-300 cursor-pointer p-0.5">
                        <input type="text" id="hex_bg" value="{{ $bgColor }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs font-mono uppercase">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label for="header_badge_text" class="block text-xs font-medium text-slate-600 mb-1.5">ข้อความป้ายส่วนหัว (Header Badge)</label>
                    <input type="text" id="header_badge_text" value="{{ $headerBadgeText }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label for="footer_default_text" class="block text-xs font-medium text-slate-600 mb-1.5">ข้อความส่วนท้ายเริ่มต้น (Footer Text)</label>
                    <input type="text" id="footer_default_text" value="{{ $footerDefaultText }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
            </div>

            {{-- Thumbnail --}}
            <div class="pt-3 border-t border-slate-100">
                <label for="thumbnail" class="block text-sm font-medium text-slate-700 mb-1.5">ภาพตัวอย่างเทมเพลต (Thumbnail — ไม่บังคับ)</label>
                <input type="file" id="thumbnail" name="thumbnail" accept="image/png,image/jpeg,image/webp"
                       class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100">
                @if($isEdit && $template->thumbnail_url)
                    <div class="mt-2.5">
                        <img src="{{ $template->thumbnail_url }}" alt="Thumbnail" class="h-20 rounded-lg border border-slate-200 object-cover">
                    </div>
                @endif
            </div>

            {{-- Advanced JSON Layout Config --}}
            <details class="pt-3 border-t border-slate-100">
                <summary class="text-xs font-semibold text-slate-600 cursor-pointer hover:text-teal-700 select-none">
                    ตั้งค่าโครงสร้างขั้นสูง (Layout Config JSON)
                </summary>
                <div class="mt-2.5">
                    <textarea
                        id="layout_config"
                        name="layout_config"
                        rows="12"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs font-mono bg-slate-50 focus:bg-white focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 outline-none"
                    >{{ $configJson }}</textarea>
                </div>
            </details>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('it.templates.index') }}"
               class="rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium px-5 py-2.5 transition">
                ยกเลิก
            </a>
            <button type="submit"
                    class="rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-heading font-medium text-sm px-6 py-2.5 shadow-sm transition">
                {{ $isEdit ? 'บันทึกการแก้ไขเทมเพลต' : 'สร้างเทมเพลตใหม่' }}
            </button>
        </div>
    </div>

    {{-- Live Mini Preview Card --}}
    <div class="lg:col-span-4 lg:sticky lg:top-24">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h3 class="font-heading font-semibold text-sm text-slate-900 mb-3">ตัวอย่างโทนสีเทมเพลต (Live Preview)</h3>
            <div id="tpl-preview-card" class="rounded-xl overflow-hidden border border-slate-200 shadow-inner" style="background-color: {{ $bgColor }};">
                <div id="tpl-preview-header" class="px-4 py-3 text-white flex items-center justify-between" style="background-color: {{ $primaryColor }};">
                    <span id="tpl-preview-badge" class="text-xs font-semibold truncate">{{ $headerBadgeText }}</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-white/70"></span>
                </div>
                <div class="p-5 space-y-3 min-h-[180px]">
                    <span id="tpl-preview-pill" class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold text-white" style="background-color: {{ $accentColor }};">
                        ตัวอย่างป้ายหมวดหมู่
                    </span>
                    <div class="font-heading font-bold text-lg text-slate-900 leading-snug">หัวข้อประกาศประชาสัมพันธ์โรงพยาบาล</div>
                    <div id="tpl-preview-subtitle" class="text-xs font-semibold" style="color: {{ $secondaryColor }};">รายละเอียดวัน เวลา และสถานที่สำคัญ</div>
                    <div class="space-y-1.5 pt-1">
                        <div class="h-2 bg-slate-300/80 rounded w-full"></div>
                        <div class="h-2 bg-slate-300/70 rounded w-5/6"></div>
                        <div class="h-2 bg-slate-300/60 rounded w-2/3"></div>
                    </div>
                </div>
                <div id="tpl-preview-footer" class="px-4 py-2.5 text-[11px] text-white/95 truncate" style="background-color: {{ $secondaryColor }};">
                    {{ $footerDefaultText }}
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const aspectSelect = document.getElementById('aspect_ratio');
        const widthInput = document.getElementById('width');
        const heightInput = document.getElementById('height');
        const layoutTextarea = document.getElementById('layout_config');

        if (aspectSelect && widthInput && heightInput) {
            aspectSelect.addEventListener('change', function () {
                const opt = this.options[this.selectedIndex];
                if (opt && opt.dataset.width && opt.dataset.height) {
                    widthInput.value = opt.dataset.width;
                    heightInput.value = opt.dataset.height;
                }
            });
        }

        const colorPairs = [
            { picker: 'picker_primary', hex: 'hex_primary', key: 'primaryColor' },
            { picker: 'picker_secondary', hex: 'hex_secondary', key: 'secondaryColor' },
            { picker: 'picker_accent', hex: 'hex_accent', key: 'accentColor' },
            { picker: 'picker_bg', hex: 'hex_bg', key: 'background' },
        ];

        function syncConfigFromControls() {
            let cfg;
            try {
                cfg = JSON.parse(layoutTextarea.value);
            } catch (e) {
                return;
            }

            const primary = document.getElementById('hex_primary').value.trim();
            const secondary = document.getElementById('hex_secondary').value.trim();
            const accent = document.getElementById('hex_accent').value.trim();
            const bg = document.getElementById('hex_bg').value.trim();
            const badgeText = document.getElementById('header_badge_text').value;
            const footerText = document.getElementById('footer_default_text').value;

            cfg.primaryColor = primary;
            cfg.secondaryColor = secondary;
            cfg.accentColor = accent;
            cfg.background = bg;
            cfg.header = cfg.header || {};
            cfg.header.background = primary;
            cfg.header.badgeText = badgeText;
            cfg.footer = cfg.footer || {};
            cfg.footer.background = secondary;
            cfg.footer.defaultText = footerText;

            layoutTextarea.value = JSON.stringify(cfg, null, 2);

            // Update Live Preview
            document.getElementById('tpl-preview-card').style.backgroundColor = bg;
            document.getElementById('tpl-preview-header').style.backgroundColor = primary;
            document.getElementById('tpl-preview-pill').style.backgroundColor = accent;
            document.getElementById('tpl-preview-subtitle').style.color = secondary;
            document.getElementById('tpl-preview-footer').style.backgroundColor = secondary;
            document.getElementById('tpl-preview-badge').textContent = badgeText || 'ประกาศประชาสัมพันธ์';
            document.getElementById('tpl-preview-footer').textContent = footerText || '';
        }

        colorPairs.forEach(({ picker, hex }) => {
            const pEl = document.getElementById(picker);
            const hEl = document.getElementById(hex);
            if (!pEl || !hEl) return;
            pEl.addEventListener('input', () => {
                hEl.value = pEl.value.toUpperCase();
                syncConfigFromControls();
            });
            hEl.addEventListener('input', () => {
                if (/^#[0-9A-Fa-f]{6}$/.test(hEl.value.trim())) {
                    pEl.value = hEl.value.trim();
                    syncConfigFromControls();
                }
            });
        });

        ['header_badge_text', 'footer_default_text'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.addEventListener('input', syncConfigFromControls);
        });
    })();
</script>
@endpush
