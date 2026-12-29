<script setup>
import { computed, ref } from 'vue';
import {
    Megaphone,
    HeartHandshake,
    Briefcase,
    ImagePlus,
    LayoutTemplate,
    Trash2,
    Upload,
    FileText,
    Ratio,
    Calendar,
    UserCheck,
    Images,
    Hash,
    Building2,
    RotateCcw,
    SlidersHorizontal,
} from 'lucide-vue-next';
import ThaiDatePicker from './ThaiDatePicker.vue';
import { ASPECT_RATIOS, PHOTO_COUNT_OPTIONS, getTemplateKey, getTemplateTheme } from '../constants';

const props = defineProps({
    templates: { type: Array, default: () => [] },
    selectedTemplate: { type: Object, default: null },
    aspectRatio: { type: String, default: '4:5' },
    content: { type: Object, required: true },
    photos: { type: Array, default: () => ['', '', '', '', '', '', '', ''] },
    photoPositions: { type: Array, default: () => Array.from({ length: 8 }, () => ({ x: 0, y: 0, zoom: 100 })) },
    photoCount: { type: Number, default: 4 },
    showDirector: { type: Boolean, default: true },
    directorPhotoUrl: { type: String, default: '' },
    directorPhotoPos: { type: Object, default: () => ({ x: 0, y: 12, zoom: 100 }) },
    isLocked: { type: Boolean, default: false },
});

const emit = defineEmits([
    'select-template',
    'change-ratio',
    'update-content',
    'change-photo-count',
    'set-photo',
    'remove-photo',
    'update-photo-pos',
    'toggle-director',
    'set-director-photo',
    'remove-director-photo',
    'update-director-photo-pos',
    'add-freeform-image',
]);

const directorFileInput = ref(null);
const extraFileInput = ref(null);
const draggingSlot = ref(-1);
const activePhotoAdjustIndex = ref(-1);

const activePhotoPos = computed(() => {
    const idx = activePhotoAdjustIndex.value;
    if (idx < 0 || !props.photos?.[idx]) return null;
    return props.photoPositions?.[idx] || { x: 0, y: 0, zoom: 100 };
});

const PHOTO_PRESETS = [
    { label: 'ปกติ', brightness: 0, contrast: 0, saturation: 0 },
    { label: 'สว่าง+สดใส', brightness: 12, contrast: 10, saturation: 18 },
    { label: 'ลดสว่าง', brightness: -14, contrast: 10, saturation: 8 },
    { label: 'สีสดคมชัด', brightness: 5, contrast: 16, saturation: 28 },
];

function toggleAdjustPhoto(idx) {
    activePhotoAdjustIndex.value = activePhotoAdjustIndex.value === idx ? -1 : idx;
}

function applyActivityPreset(preset) {
    if (activePhotoAdjustIndex.value < 0 || !activePhotoPos.value) return;
    emit('update-photo-pos', {
        index: activePhotoAdjustIndex.value,
        pos: {
            ...activePhotoPos.value,
            brightness: preset.brightness,
            contrast: preset.contrast,
            saturation: preset.saturation,
        },
    });
}

function applyDirectorPreset(preset) {
    emit('update-director-photo-pos', {
        ...props.directorPhotoPos,
        brightness: preset.brightness,
        contrast: preset.contrast,
        saturation: preset.saturation,
    });
}

const activeTemplateKey = computed(() => getTemplateKey(props.selectedTemplate));

const visibleSlots = computed(() => {
    const count = PHOTO_COUNT_OPTIONS.includes(props.photoCount) ? props.photoCount : 4;
    return Array.from({ length: count }, (_, idx) => ({
        index: idx,
        label: count <= 4 && idx === 0 ? 'รูปที่ 1 (หลัก)' : `รูปที่ ${idx + 1}`,
        url: props.photos?.[idx] || '',
    }));
});

function getTemplateIcon(tpl) {
    const key = getTemplateKey(tpl);
    if (key === 'donation') return HeartHandshake;
    if (key === 'recruitment') return Briefcase;
    return Megaphone;
}

function getTemplateShortLabel(tpl) {
    return getTemplateTheme(tpl).shortLabel;
}

function getTemplateColors(tpl) {
    const t = getTemplateTheme(tpl);
    return { primary: t.primary, secondary: t.secondary, accent: t.accent };
}

function handleFieldInput(field, value) {
    emit('update-content', { field, value });
}

function readFileAsDataUrl(file, callback) {
    if (!file || !file.type.startsWith('image/')) return;
    const reader = new FileReader();
    reader.onload = (e) => {
        if (typeof e.target?.result === 'string') {
            callback(e.target.result);
        }
    };
    reader.readAsDataURL(file);
}

function onPhotoFileChange(index, e) {
    const file = e.target.files?.[0];
    if (file) {
        readFileAsDataUrl(file, (url) => emit('set-photo', { index, dataUrl: url }));
    }
    e.target.value = '';
}

function onDropPhoto(index, e) {
    draggingSlot.value = -1;
    const file = e.dataTransfer?.files?.[0];
    if (file) {
        readFileAsDataUrl(file, (url) => emit('set-photo', { index, dataUrl: url }));
    }
}

function onDirectorFileChange(e) {
    const file = e.target.files?.[0];
    if (file) {
        readFileAsDataUrl(file, (url) => emit('set-director-photo', url));
    }
    e.target.value = '';
}

function onExtraFileChange(e) {
    const file = e.target.files?.[0];
    if (file) {
        readFileAsDataUrl(file, (url) => emit('add-freeform-image', url));
    }
    e.target.value = '';
}
</script>

<template>
    <aside class="w-full lg:w-[340px] xl:w-[368px] bg-white border-r border-slate-200/80 flex flex-col h-full overflow-hidden shrink-0">
        <div class="flex-1 overflow-y-auto studio-scroll p-4 space-y-5">
            <!-- 1. Official 3 Fixed-Block Templates -->
            <section>
                <div class="flex items-center justify-between mb-2.5">
                    <div class="flex items-center gap-2">
                        <LayoutTemplate class="w-4 h-4 text-teal-700" />
                        <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-700">
                            เลือกเทมเพลตทางการ (3 แบบ)
                        </h2>
                    </div>
                    <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 border border-teal-200/70">
                        Fixed Block
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <button
                        v-for="tpl in templates"
                        :key="tpl.slug || tpl.id"
                        type="button"
                        @click="$emit('select-template', tpl)"
                        class="group relative p-2.5 rounded-xl border text-center transition-all flex flex-col items-center gap-1.5"
                        :class="
                            selectedTemplate?.id === tpl.id || selectedTemplate?.slug === tpl.slug
                                ? 'bg-teal-50/80 border-teal-600 ring-2 ring-teal-600/20 shadow-sm'
                                : 'bg-white border-slate-200 hover:border-teal-300 hover:bg-slate-50/70'
                        "
                    >
                        <div
                            class="w-9 h-9 rounded-xl flex items-center justify-center text-white shadow-xs transition-transform group-hover:scale-105"
                            :style="{
                                background: `linear-gradient(135deg, ${getTemplateColors(tpl).primary}, ${getTemplateColors(tpl).secondary})`,
                            }"
                        >
                            <component :is="getTemplateIcon(tpl)" class="w-4.5 h-4.5" />
                        </div>
                        <span class="text-[11px] font-heading font-bold text-slate-800 leading-tight">
                            {{ getTemplateShortLabel(tpl) }}
                        </span>
                        <div class="flex items-center gap-1">
                            <span
                                class="w-2.5 h-1.5 rounded-full"
                                :style="{ backgroundColor: getTemplateColors(tpl).primary }"
                            ></span>
                            <span
                                class="w-2.5 h-1.5 rounded-full"
                                :style="{ backgroundColor: getTemplateColors(tpl).secondary }"
                            ></span>
                        </div>
                    </button>
                </div>
            </section>

            <!-- 2. Aspect Ratio Selector -->
            <section class="pt-3 border-t border-slate-100">
                <div class="flex items-center gap-2 mb-2">
                    <Ratio class="w-4 h-4 text-teal-700" />
                    <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-700">
                        ขนาด / สัดส่วนภาพ
                    </h2>
                </div>
                <div class="grid grid-cols-4 gap-1.5">
                    <button
                        v-for="ratio in ASPECT_RATIOS"
                        :key="ratio.key"
                        type="button"
                        @click="$emit('change-ratio', ratio.key)"
                        class="relative px-1.5 py-2 rounded-xl border text-center transition-all"
                        :class="
                            aspectRatio === ratio.key
                                ? 'bg-teal-50 border-teal-600 text-teal-800 shadow-xs ring-1 ring-teal-600/20'
                                : 'bg-slate-50/70 border-slate-200 text-slate-600 hover:border-teal-300 hover:bg-white'
                        "
                    >
                        <span
                            v-if="ratio.recommended"
                            class="absolute -top-1.5 right-1 px-1 py-0 rounded text-[9px] font-bold bg-teal-600 text-white leading-tight"
                        >
                            แนะนำ
                        </span>
                        <div class="font-heading font-bold text-xs">{{ ratio.label }}</div>
                        <div class="text-[10px] text-slate-500 mt-0.5 leading-tight truncate">
                            {{ ratio.width }}×{{ ratio.height }}
                        </div>
                    </button>
                </div>
            </section>

            <!-- 3. Multi-Photo Activity Grid (1, 2, 3, 4, 6, or 8 Photos) -->
            <section class="pt-3 border-t border-slate-100 space-y-2.5">
                <div class="space-y-1.5">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <Images class="w-4 h-4 text-teal-700 shrink-0" />
                        <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-700 truncate">
                            รูปกิจกรรม ({{ photoCount }} รูป)
                        </h2>
                    </div>

                    <!-- Toggle 1 / 2 / 3 / 4 / 6 / 8 photos -->
                    <div class="grid grid-cols-6 gap-1 bg-slate-100 p-0.5 rounded-lg border border-slate-200/80 text-[10px]">
                        <button
                            v-for="cnt in PHOTO_COUNT_OPTIONS"
                            :key="cnt"
                            type="button"
                            @click="$emit('change-photo-count', cnt)"
                            class="py-1 rounded-md font-semibold transition text-center"
                            :class="
                                photoCount === cnt
                                    ? 'bg-white text-teal-800 shadow-xs'
                                    : 'text-slate-500 hover:text-slate-700'
                            "
                        >
                            {{ cnt }} รูป
                        </button>
                    </div>
                </div>

                <div class="grid gap-2" :class="photoCount === 1 ? 'grid-cols-1' : 'grid-cols-2'">
                    <div
                        v-for="slot in visibleSlots"
                        :key="slot.index"
                        @dragover.prevent="draggingSlot = slot.index"
                        @dragleave.prevent="draggingSlot = -1"
                        @drop.prevent="onDropPhoto(slot.index, $event)"
                        class="relative rounded-xl border-2 border-dashed overflow-hidden transition-colors"
                        :class="
                            draggingSlot === slot.index
                                ? 'border-teal-500 bg-teal-50/70'
                                : slot.url
                                    ? 'border-solid border-slate-200 bg-white'
                                    : 'border-slate-200 bg-slate-50/70 hover:border-teal-400'
                        "
                    >
                        <label class="block cursor-pointer">
                            <input
                                type="file"
                                accept="image/*"
                                class="hidden"
                                @change="onPhotoFileChange(slot.index, $event)"
                            >

                            <div
                                v-if="slot.url"
                                class="relative bg-slate-100"
                                :class="photoCount >= 6 ? 'aspect-[16/10]' : 'aspect-[4/3]'"
                            >
                                <img
                                    :src="slot.url"
                                    :alt="slot.label"
                                    class="w-full h-full object-cover"
                                >
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded bg-slate-900/70 text-white text-[10px] font-medium">
                                    {{ slot.label }}
                                </span>
                            </div>

                            <div
                                v-else
                                class="p-2 flex flex-col items-center justify-center text-center gap-0.5 text-slate-500 hover:text-teal-700"
                                :class="photoCount >= 6 ? 'aspect-[16/10]' : 'aspect-[4/3]'"
                            >
                                <Upload class="w-3.5 h-3.5 text-teal-600" />
                                <span class="text-[11px] font-semibold text-slate-700 leading-tight">{{ slot.label }}</span>
                                <span class="text-[9px] text-slate-400">คลิก / ลากรูปมาวาง</span>
                            </div>
                        </label>

                        <div v-if="slot.url" class="absolute top-1 right-1 flex items-center gap-1">
                            <button
                                type="button"
                                @click.stop="toggleAdjustPhoto(slot.index)"
                                class="p-1 rounded-lg shadow-xs transition"
                                :class="
                                    activePhotoAdjustIndex === slot.index
                                        ? 'bg-teal-700 text-white'
                                        : 'bg-slate-900/75 hover:bg-teal-700 text-white'
                                "
                                title="ปรับตำแหน่ง / ซูมรูปนี้"
                            >
                                <SlidersHorizontal class="w-3 h-3" />
                            </button>
                            <button
                                type="button"
                                @click.stop="if (activePhotoAdjustIndex === slot.index) activePhotoAdjustIndex = -1; $emit('remove-photo', slot.index)"
                                class="p-1 rounded-lg bg-rose-600/90 hover:bg-rose-700 text-white shadow-xs transition"
                                title="ลบรูปนี้"
                            >
                                <Trash2 class="w-3 h-3" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Per-Photo Position & Zoom Controls -->
                <div
                    v-if="activePhotoAdjustIndex >= 0 && activePhotoPos"
                    class="p-2.5 rounded-xl bg-teal-50/60 border border-teal-200/80 space-y-2"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold text-teal-900">
                            ปรับตำแหน่งรูปที่ {{ activePhotoAdjustIndex + 1 }} ในกรอบ
                        </span>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="$emit('update-photo-pos', { index: activePhotoAdjustIndex, pos: { x: 0, y: 0, zoom: 100, brightness: 0, contrast: 0, saturation: 0 } })"
                                class="text-[10px] font-medium text-teal-700 hover:text-teal-900 inline-flex items-center gap-0.5"
                            >
                                <RotateCcw class="w-3 h-3" />
                                <span>รีเซ็ต</span>
                            </button>
                            <button
                                type="button"
                                @click="activePhotoAdjustIndex = -1"
                                class="text-[10px] font-medium text-slate-500 hover:text-slate-700"
                            >
                                ปิด
                            </button>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <div>
                            <div class="flex justify-between text-[10px] text-slate-600 mb-0.5">
                                <span>เลื่อนขึ้น-ลง (กันหัวขาด)</span>
                                <span class="font-mono font-semibold text-slate-800">{{ activePhotoPos.y }}%</span>
                            </div>
                            <input
                                type="range"
                                min="-60"
                                max="60"
                                step="1"
                                :value="activePhotoPos.y"
                                @input="$emit('update-photo-pos', { index: activePhotoAdjustIndex, pos: { ...activePhotoPos, y: Number($event.target.value) } })"
                                class="w-full h-1.5 accent-teal-600 cursor-pointer"
                            >
                        </div>
                        <div>
                            <div class="flex justify-between text-[10px] text-slate-600 mb-0.5">
                                <span>เลื่อนซ้าย-ขวา</span>
                                <span class="font-mono font-semibold text-slate-800">{{ activePhotoPos.x }}%</span>
                            </div>
                            <input
                                type="range"
                                min="-60"
                                max="60"
                                step="1"
                                :value="activePhotoPos.x"
                                @input="$emit('update-photo-pos', { index: activePhotoAdjustIndex, pos: { ...activePhotoPos, x: Number($event.target.value) } })"
                                class="w-full h-1.5 accent-teal-600 cursor-pointer"
                            >
                        </div>
                        <div>
                            <div class="flex justify-between text-[10px] text-slate-600 mb-0.5">
                                <span>ซูมเข้า-ออก</span>
                                <span class="font-mono font-semibold text-slate-800">{{ activePhotoPos.zoom }}%</span>
                            </div>
                            <input
                                type="range"
                                min="80"
                                max="200"
                                step="2"
                                :value="activePhotoPos.zoom"
                                @input="$emit('update-photo-pos', { index: activePhotoAdjustIndex, pos: { ...activePhotoPos, zoom: Number($event.target.value) } })"
                                class="w-full h-1.5 accent-teal-600 cursor-pointer"
                            >
                        </div>

                        <!-- Light & Color Tuning -->
                        <div class="pt-2 mt-2 border-t border-teal-200/70 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-semibold text-teal-900">ปรับแสงและสีภาพ</span>
                            </div>
                            <div class="grid grid-cols-4 gap-1">
                                <button
                                    v-for="preset in PHOTO_PRESETS"
                                    :key="preset.label"
                                    type="button"
                                    @click="applyActivityPreset(preset)"
                                    class="px-1 py-1 rounded-md text-[10px] font-medium border bg-white hover:bg-teal-100/70 border-teal-200 text-teal-800 transition truncate"
                                >
                                    {{ preset.label }}
                                </button>
                            </div>
                            <div>
                                <div class="flex justify-between text-[10px] text-slate-600 mb-0.5">
                                    <span>ความสว่าง (มืด/สว่าง)</span>
                                    <span class="font-mono font-semibold text-slate-800">{{ activePhotoPos.brightness ?? 0 }}</span>
                                </div>
                                <input
                                    type="range"
                                    min="-50"
                                    max="50"
                                    step="1"
                                    :value="activePhotoPos.brightness ?? 0"
                                    @input="$emit('update-photo-pos', { index: activePhotoAdjustIndex, pos: { ...activePhotoPos, brightness: Number($event.target.value) } })"
                                    class="w-full h-1.5 accent-amber-500 cursor-pointer"
                                >
                            </div>
                            <div>
                                <div class="flex justify-between text-[10px] text-slate-600 mb-0.5">
                                    <span>คอนทราสต์ (ความคมชัด)</span>
                                    <span class="font-mono font-semibold text-slate-800">{{ activePhotoPos.contrast ?? 0 }}</span>
                                </div>
                                <input
                                    type="range"
                                    min="-50"
                                    max="50"
                                    step="1"
                                    :value="activePhotoPos.contrast ?? 0"
                                    @input="$emit('update-photo-pos', { index: activePhotoAdjustIndex, pos: { ...activePhotoPos, contrast: Number($event.target.value) } })"
                                    class="w-full h-1.5 accent-sky-600 cursor-pointer"
                                >
                            </div>
                            <div>
                                <div class="flex justify-between text-[10px] text-slate-600 mb-0.5">
                                    <span>ความสดของสี (แก้สีจืด)</span>
                                    <span class="font-mono font-semibold text-slate-800">{{ activePhotoPos.saturation ?? 0 }}</span>
                                </div>
                                <input
                                    type="range"
                                    min="-100"
                                    max="100"
                                    step="2"
                                    :value="activePhotoPos.saturation ?? 0"
                                    @input="$emit('update-photo-pos', { index: activePhotoAdjustIndex, pos: { ...activePhotoPos, saturation: Number($event.target.value) } })"
                                    class="w-full h-1.5 accent-emerald-600 cursor-pointer"
                                >
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 4. News / Content Details -->
            <section class="pt-3 border-t border-slate-100 space-y-3">
                <div class="flex items-center gap-2">
                    <FileText class="w-4 h-4 text-teal-700" />
                    <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-700">
                        ข้อมูลข่าวและเนื้อหา
                    </h2>
                </div>

                <!-- Thai Datepicker (พ.ศ.) -->
                <div>
                    <label class="flex items-center gap-1 text-[11px] font-medium text-slate-600 mb-1">
                        <Calendar class="w-3 h-3 text-teal-600" />
                        <span>วันที่ (ปฏิทิน พ.ศ.)</span>
                    </label>
                    <ThaiDatePicker
                        :model-value="content.publish_date"
                        placeholder="15 ธันวาคม 2569"
                        @update:model-value="handleFieldInput('publish_date', $event)"
                    />
                </div>

                <!-- Ribbon Title + Department Pill row -->
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">
                            ข้อความริบบิ้นหัวภาพ
                        </label>
                        <input
                            type="text"
                            :value="content.badge"
                            @input="handleFieldInput('badge', $event.target.value)"
                            placeholder="จดหมายข่าวประชาสัมพันธ์"
                            class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 transition"
                        >
                    </div>
                    <div>
                        <label class="flex items-center gap-1 text-[11px] font-medium text-slate-600 mb-1">
                            <Building2 class="w-3 h-3 text-teal-600" />
                            <span>ป้ายหน่วยงาน</span>
                        </label>
                        <input
                            type="text"
                            :value="content.department_badge"
                            @input="handleFieldInput('department_badge', $event.target.value)"
                            placeholder="โรงพยาบาลแม่วงก์"
                            class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 transition"
                        >
                    </div>
                </div>

                <!-- Headline -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">
                        หัวข่าวหลัก (Headline)
                    </label>
                    <textarea
                        rows="2"
                        :value="content.title"
                        @input="handleFieldInput('title', $event.target.value)"
                        placeholder="พิมพ์หัวข่าวที่ต้องการประชาสัมพันธ์"
                        class="w-full px-2.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 transition resize-none"
                    ></textarea>
                </div>

                <!-- Template-specific Fields -->
                <template v-if="activeTemplateKey === 'donation'">
                    <div class="p-2.5 rounded-xl bg-amber-50/70 border border-amber-200/80 space-y-2.5">
                        <div class="text-[11px] font-semibold text-amber-800">ข้อมูลเฉพาะเทมเพลตบริจาค</div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-700 mb-1">
                                ผู้บริจาค / หน่วยงานที่มอบ
                            </label>
                            <input
                                type="text"
                                :value="content.donor_name"
                                @input="handleFieldInput('donor_name', $event.target.value)"
                                placeholder="เช่น คุณสมศรี ใจบุญ และครอบครัว"
                                class="w-full px-2.5 py-1.5 text-xs bg-white border border-amber-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition"
                            >
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-700 mb-1">
                                รายการ / จำนวนเงินบริจาค
                            </label>
                            <input
                                type="text"
                                :value="content.donation_item"
                                @input="handleFieldInput('donation_item', $event.target.value)"
                                placeholder="เช่น เงินบริจาค 100,000 บาท สมทบทุนซื้อเครื่องมือแพทย์"
                                class="w-full px-2.5 py-1.5 text-xs bg-white border border-amber-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition"
                            >
                        </div>
                    </div>
                </template>

                <template v-else-if="activeTemplateKey === 'recruitment'">
                    <div class="p-2.5 rounded-xl bg-blue-50/70 border border-blue-200/80 space-y-2.5">
                        <div class="text-[11px] font-semibold text-blue-900">ข้อมูลเฉพาะเทมเพลตรับสมัครงาน</div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-700 mb-1">
                                ตำแหน่งและจำนวนอัตรา
                            </label>
                            <input
                                type="text"
                                :value="content.position_info"
                                @input="handleFieldInput('position_info', $event.target.value)"
                                placeholder="เช่น พยาบาลวิชาชีพปฏิบัติการ 3 อัตรา"
                                class="w-full px-2.5 py-1.5 text-xs bg-white border border-blue-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition"
                            >
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-700 mb-1">
                                กำหนดการรับสมัคร
                            </label>
                            <input
                                type="text"
                                :value="content.schedule_info"
                                @input="handleFieldInput('schedule_info', $event.target.value)"
                                placeholder="เช่น 15 - 30 ธันวาคม 2569 (ในเวลาราชการ)"
                                class="w-full px-2.5 py-1.5 text-xs bg-white border border-blue-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition"
                            >
                        </div>
                    </div>
                </template>

                <!-- Body Text -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">
                        เนื้อหาข่าว / รายละเอียด
                    </label>
                    <textarea
                        rows="4"
                        :value="content.body_text"
                        @input="handleFieldInput('body_text', $event.target.value)"
                        placeholder="• รายละเอียดข่าวประชาสัมพันธ์&#10;• สถานที่และวันเวลา"
                        class="w-full px-2.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 transition"
                    ></textarea>
                </div>
            </section>

            <!-- 5. Director Portrait Block -->
            <section class="pt-3 border-t border-slate-100 space-y-2.5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <UserCheck class="w-4 h-4 text-teal-700" />
                        <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-700">
                            บล็อกผู้บริหาร / ผอ.
                        </h2>
                    </div>

                    <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs font-medium text-slate-700">
                        <input
                            type="checkbox"
                            :checked="showDirector"
                            @change="$emit('toggle-director', $event.target.checked)"
                            class="rounded text-teal-600 focus:ring-teal-500"
                        >
                        <span>แสดงรูป ผอ.</span>
                    </label>
                </div>

                <div v-if="showDirector" class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                    <div class="flex items-center gap-3">
                        <div class="w-14 h-14 rounded-full border-2 border-teal-600/70 bg-white overflow-hidden shrink-0 flex items-center justify-center">
                            <img
                                v-if="directorPhotoUrl"
                                :src="directorPhotoUrl"
                                alt="Director photo"
                                class="w-full h-full object-cover"
                            >
                            <UserCheck v-else class="w-6 h-6 text-slate-300" />
                        </div>
                        <div class="flex-1 min-w-0 space-y-1.5">
                            <input
                                ref="directorFileInput"
                                type="file"
                                accept="image/*"
                                class="hidden"
                                @change="onDirectorFileChange"
                            >
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="directorFileInput?.click()"
                                    class="flex-1 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 hover:border-teal-400 text-xs font-medium text-slate-700 inline-flex items-center justify-center gap-1 transition"
                                >
                                    <Upload class="w-3.5 h-3.5 text-teal-600" />
                                    <span>{{ directorPhotoUrl ? 'เปลี่ยนรูป ผอ.' : 'อัปโหลดรูป ผอ.' }}</span>
                                </button>
                                <button
                                    v-if="directorPhotoUrl"
                                    type="button"
                                    @click="$emit('remove-director-photo')"
                                    class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 transition"
                                    title="ลบรูป ผอ."
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                </button>
                            </div>
                            <p class="text-[10px] text-slate-400">แสดงในกรอบวงกลมทองมุมซ้ายบนของแถบหัวจดหมายข่าว</p>
                        </div>
                    </div>

                    <!-- Director Photo Position & Zoom Controls -->
                    <div v-if="directorPhotoUrl" class="p-2.5 rounded-lg bg-white border border-slate-200/80 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-semibold text-slate-700">ปรับตำแหน่งรูป ผอ. ในกรอบ</span>
                            <button
                                type="button"
                                @click="$emit('update-director-photo-pos', { x: 0, y: 12, zoom: 100, brightness: 0, contrast: 0, saturation: 0 })"
                                class="text-[10px] font-medium text-teal-700 hover:text-teal-800 inline-flex items-center gap-0.5"
                            >
                                <RotateCcw class="w-3 h-3" />
                                <span>รีเซ็ต</span>
                            </button>
                        </div>
                        <div class="space-y-1.5">
                            <div>
                                <div class="flex justify-between text-[10px] text-slate-500 mb-0.5">
                                    <span>เลื่อนขึ้น-ลง (กันหัวขาด)</span>
                                    <span class="font-mono font-semibold text-slate-700">{{ directorPhotoPos.y }}%</span>
                                </div>
                                <input
                                    type="range"
                                    min="-60"
                                    max="60"
                                    step="1"
                                    :value="directorPhotoPos.y"
                                    @input="$emit('update-director-photo-pos', { ...directorPhotoPos, y: Number($event.target.value) })"
                                    class="w-full h-1.5 accent-teal-600 cursor-pointer"
                                >
                            </div>
                            <div>
                                <div class="flex justify-between text-[10px] text-slate-500 mb-0.5">
                                    <span>เลื่อนซ้าย-ขวา</span>
                                    <span class="font-mono font-semibold text-slate-700">{{ directorPhotoPos.x }}%</span>
                                </div>
                                <input
                                    type="range"
                                    min="-60"
                                    max="60"
                                    step="1"
                                    :value="directorPhotoPos.x"
                                    @input="$emit('update-director-photo-pos', { ...directorPhotoPos, x: Number($event.target.value) })"
                                    class="w-full h-1.5 accent-teal-600 cursor-pointer"
                                >
                            </div>
                            <div>
                                <div class="flex justify-between text-[10px] text-slate-500 mb-0.5">
                                    <span>ซูมเข้า-ออก</span>
                                    <span class="font-mono font-semibold text-slate-700">{{ directorPhotoPos.zoom }}%</span>
                                </div>
                                <input
                                    type="range"
                                    min="80"
                                    max="200"
                                    step="2"
                                    :value="directorPhotoPos.zoom"
                                    @input="$emit('update-director-photo-pos', { ...directorPhotoPos, zoom: Number($event.target.value) })"
                                    class="w-full h-1.5 accent-teal-600 cursor-pointer"
                                >
                            </div>
                            <div class="pt-1.5 mt-1.5 border-t border-slate-100 space-y-1.5">
                                <div class="grid grid-cols-4 gap-1">
                                    <button
                                        v-for="preset in PHOTO_PRESETS"
                                        :key="'dir-' + preset.label"
                                        type="button"
                                        @click="applyDirectorPreset(preset)"
                                        class="px-1 py-0.5 rounded text-[10px] font-medium border bg-slate-50 hover:bg-teal-50 border-slate-200 text-slate-700 transition truncate"
                                    >
                                        {{ preset.label }}
                                    </button>
                                </div>
                                <div>
                                    <div class="flex justify-between text-[10px] text-slate-500 mb-0.5">
                                        <span>ความสว่าง</span>
                                        <span class="font-mono font-semibold text-slate-700">{{ directorPhotoPos.brightness ?? 0 }}</span>
                                    </div>
                                    <input
                                        type="range"
                                        min="-50"
                                        max="50"
                                        step="1"
                                        :value="directorPhotoPos.brightness ?? 0"
                                        @input="$emit('update-director-photo-pos', { ...directorPhotoPos, brightness: Number($event.target.value) })"
                                        class="w-full h-1.5 accent-amber-500 cursor-pointer"
                                    >
                                </div>
                                <div>
                                    <div class="flex justify-between text-[10px] text-slate-500 mb-0.5">
                                        <span>คอนทราสต์</span>
                                        <span class="font-mono font-semibold text-slate-700">{{ directorPhotoPos.contrast ?? 0 }}</span>
                                    </div>
                                    <input
                                        type="range"
                                        min="-50"
                                        max="50"
                                        step="1"
                                        :value="directorPhotoPos.contrast ?? 0"
                                        @input="$emit('update-director-photo-pos', { ...directorPhotoPos, contrast: Number($event.target.value) })"
                                        class="w-full h-1.5 accent-sky-600 cursor-pointer"
                                    >
                                </div>
                                <div>
                                    <div class="flex justify-between text-[10px] text-slate-500 mb-0.5">
                                        <span>ความสดสี</span>
                                        <span class="font-mono font-semibold text-slate-700">{{ directorPhotoPos.saturation ?? 0 }}</span>
                                    </div>
                                    <input
                                        type="range"
                                        min="-100"
                                        max="100"
                                        step="2"
                                        :value="directorPhotoPos.saturation ?? 0"
                                        @input="$emit('update-director-photo-pos', { ...directorPhotoPos, saturation: Number($event.target.value) })"
                                        class="w-full h-1.5 accent-emerald-600 cursor-pointer"
                                    >
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">
                                ชื่อ-สกุล ผู้อำนวยการ
                            </label>
                            <input
                                type="text"
                                :value="content.director_name"
                                @input="handleFieldInput('director_name', $event.target.value)"
                                placeholder="นพ.สมชาย ใจดี"
                                class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 transition"
                            >
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">
                                ตำแหน่ง
                            </label>
                            <input
                                type="text"
                                :value="content.director_title"
                                @input="handleFieldInput('director_title', $event.target.value)"
                                placeholder="ผู้อำนวยการโรงพยาบาล"
                                class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 transition"
                            >
                        </div>
                    </div>
                </div>
            </section>

            <!-- 6. Bottom Signature Footer Bar / Hashtags -->
            <section class="pt-3 border-t border-slate-100 space-y-2.5">
                <div class="flex items-center gap-2">
                    <Hash class="w-4 h-4 text-teal-700" />
                    <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-700">
                        แฮชแท็ก / แถบด้านล่าง
                    </h2>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">
                        บรรทัดที่ 1 : แฮชแท็กท้ายภาพ
                    </label>
                    <input
                        type="text"
                        :value="content.footer_text"
                        @input="handleFieldInput('footer_text', $event.target.value)"
                        placeholder="#โรงพยาบาลแม่วงก์  #คนแม่วงก์สุขภาพดี"
                        class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 transition"
                    >
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">
                        บรรทัดที่ 2 : ข้อมูลติดต่อ (Footer)
                    </label>
                    <input
                        type="text"
                        :value="content.footer_contact"
                        @input="handleFieldInput('footer_contact', $event.target.value)"
                        placeholder="โทร : 056238012 ในเวลาราชการ  |  website : mwg.moph.go.th  |  fb : โรงพยาบาลแม่วงก์"
                        class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 transition"
                    >
                </div>

                <!-- Optional freeform sticker upload when unlocked -->
                <div v-if="!isLocked" class="pt-1">
                    <input
                        ref="extraFileInput"
                        type="file"
                        accept="image/*"
                        class="hidden"
                        @change="onExtraFileChange"
                    >
                    <button
                        type="button"
                        @click="extraFileInput?.click()"
                        class="w-full px-3 py-2 rounded-xl border border-sky-200 bg-sky-50/70 hover:bg-sky-100/70 text-sky-800 text-xs font-semibold flex items-center justify-center gap-2 transition"
                    >
                        <ImagePlus class="w-4 h-4" />
                        <span>เพิ่มรูปภาพ/สติกเกอร์อิสระลง Canvas</span>
                    </button>
                </div>
            </section>
        </div>
    </aside>
</template>
