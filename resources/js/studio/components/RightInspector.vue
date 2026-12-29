<script setup>
import { computed } from 'vue';
import {
    AlignLeft,
    AlignCenter,
    AlignRight,
    Bold,
    Italic,
    ArrowUp,
    ArrowDown,
    ChevronsUp,
    ChevronsDown,
    Trash2,
    SlidersHorizontal,
    MousePointerClick,
    Lock,
    Unlock,
    CheckCircle2,
} from 'lucide-vue-next';
import { THAI_FONTS, COLOR_SWATCHES } from '../constants';

const props = defineProps({
    selectedProps: { type: Object, default: null },
    isLocked: { type: Boolean, default: false },
});

const emit = defineEmits(['update-prop', 'layer-action', 'delete-selected', 'unlock-canvas']);

const isText = computed(() => {
    if (!props.selectedProps) return false;
    return ['textbox', 'i-text', 'text'].includes(props.selectedProps.type);
});

const isBold = computed(() => {
    const fw = props.selectedProps?.fontWeight;
    return fw === 'bold' || fw === '700' || Number(fw) >= 700;
});

const isItalic = computed(() => props.selectedProps?.fontStyle === 'italic');

function update(key, value) {
    emit('update-prop', { key, value });
}

function toggleBold() {
    update('fontWeight', isBold.value ? '400' : '700');
}

function toggleItalic() {
    update('fontStyle', isItalic.value ? 'normal' : 'italic');
}
</script>

<template>
    <aside class="w-full lg:w-72 xl:w-80 bg-white border-l border-slate-200/80 flex flex-col h-full overflow-hidden shrink-0">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2">
                <SlidersHorizontal class="w-4 h-4 text-teal-700" />
                <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-700">
                    ปรับแต่งองค์ประกอบ
                </h2>
            </div>
            <span
                v-if="selectedProps"
                class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-teal-50 text-teal-700 border border-teal-200"
            >
                {{ isText ? 'ข้อความ' : selectedProps.type === 'image' ? 'รูปภาพ' : 'รูปทรง' }}
            </span>
        </div>

        <div class="flex-1 overflow-y-auto studio-scroll p-4">
            <!-- Fixed-Block Locked State -->
            <div
                v-if="isLocked && !selectedProps"
                class="h-full min-h-[280px] flex flex-col items-center justify-center text-center px-3 space-y-4"
            >
                <div class="w-12 h-12 rounded-2xl bg-teal-50 border border-teal-200/80 flex items-center justify-center text-teal-700">
                    <Lock class="w-5 h-5" />
                </div>
                <div class="space-y-1.5">
                    <p class="text-xs font-heading font-bold text-slate-800">
                        โหมดเทมเพลตตายตัว (Fixed Block)
                    </p>
                    <p class="text-[11px] text-slate-500 leading-relaxed">
                        ล็อกตำแหน่งทุกบล็อกไว้ตามมาตรฐานสื่อประชาสัมพันธ์โรงพยาบาล เพื่อป้องกันการจัดวางคลาดเคลื่อน
                    </p>
                </div>

                <div class="w-full text-left bg-slate-50 rounded-xl p-3 border border-slate-200/80 space-y-1.5 text-[11px] text-slate-600">
                    <div class="flex items-start gap-1.5">
                        <CheckCircle2 class="w-3.5 h-3.5 text-teal-600 shrink-0 mt-0.5" />
                        <span>เลือกเทมเพลต 1 ใน 3 แบบทางซ้าย</span>
                    </div>
                    <div class="flex items-start gap-1.5">
                        <CheckCircle2 class="w-3.5 h-3.5 text-teal-600 shrink-0 mt-0.5" />
                        <span>อัปโหลดรูปกิจกรรม 3–4 รูป และรูป ผอ.</span>
                    </div>
                    <div class="flex items-start gap-1.5">
                        <CheckCircle2 class="w-3.5 h-3.5 text-teal-600 shrink-0 mt-0.5" />
                        <span>กรอกข้อความแล้วกดปุ่ม <strong>Process</strong> ด้านบน</span>
                    </div>
                </div>

                <button
                    type="button"
                    @click="$emit('unlock-canvas')"
                    class="w-full px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition"
                >
                    <Unlock class="w-3.5 h-3.5" />
                    <span>ปลดล็อกเพื่อปรับแต่งอิสระ</span>
                </button>
            </div>

            <!-- Empty state when unlocked and nothing selected -->
            <div
                v-else-if="!selectedProps"
                class="h-full min-h-[260px] flex flex-col items-center justify-center text-center px-4 text-slate-400"
            >
                <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center mb-3 text-slate-400">
                    <MousePointerClick class="w-6 h-6" />
                </div>
                <p class="text-xs font-semibold text-slate-600">ยังไม่ได้เลือกองค์ประกอบ</p>
                <p class="text-[11px] text-slate-400 mt-1.5 leading-relaxed">
                    คลิกเลือกข้อความ รูปภาพ หรือรูปทรงบนพื้นที่ทำงาน เพื่อปรับฟอนต์ สี ความโปร่งใส หรือลำดับเลเยอร์
                </p>
            </div>

            <!-- Context-sensitive Object Inspector -->
            <div v-else class="space-y-5">
                <!-- Typography Controls (Text objects only) -->
                <div v-if="isText" class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">
                            ฟอนต์ภาษาไทย (Font Family)
                        </label>
                        <select
                            :value="selectedProps.fontFamily || 'Sarabun'"
                            @change="update('fontFamily', $event.target.value)"
                            class="w-full px-2.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600"
                        >
                            <option v-for="f in THAI_FONTS" :key="f.value" :value="f.value">
                                {{ f.label }}
                            </option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">
                                ขนาดตัวอักษร
                            </label>
                            <input
                                type="number"
                                min="12"
                                max="180"
                                :value="Math.round(selectedProps.fontSize || 32)"
                                @input="update('fontSize', Math.max(10, Number($event.target.value) || 24))"
                                class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:border-teal-600"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">
                                รูปแบบ
                            </label>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    @click="toggleBold"
                                    class="flex-1 py-1.5 rounded-lg border flex items-center justify-center transition"
                                    :class="
                                        isBold
                                            ? 'bg-teal-600 border-teal-600 text-white'
                                            : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'
                                    "
                                    title="ตัวหนา"
                                >
                                    <Bold class="w-3.5 h-3.5" />
                                </button>
                                <button
                                    type="button"
                                    @click="toggleItalic"
                                    class="flex-1 py-1.5 rounded-lg border flex items-center justify-center transition"
                                    :class="
                                        isItalic
                                            ? 'bg-teal-600 border-teal-600 text-white'
                                            : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'
                                    "
                                    title="ตัวเอียง"
                                >
                                    <Italic class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Text Alignment -->
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">
                            การจัดแนวข้อความ
                        </label>
                        <div class="grid grid-cols-3 gap-1">
                            <button
                                v-for="align in [
                                    { value: 'left', icon: AlignLeft, label: 'ชิดซ้าย' },
                                    { value: 'center', icon: AlignCenter, label: 'กึ่งกลาง' },
                                    { value: 'right', icon: AlignRight, label: 'ชิดขวา' },
                                ]"
                                :key="align.value"
                                type="button"
                                @click="update('textAlign', align.value)"
                                class="py-1.5 rounded-lg border flex items-center justify-center transition"
                                :class="
                                    (selectedProps.textAlign || 'left') === align.value
                                        ? 'bg-teal-50 border-teal-600 text-teal-800'
                                        : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'
                                "
                                :title="align.label"
                            >
                                <component :is="align.icon" class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Color Controls -->
                <div v-if="selectedProps.type !== 'image'" class="space-y-3 pt-3 border-t border-slate-100">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-xs font-medium text-slate-600">
                                {{ isText ? 'สีตัวอักษร' : 'สีพื้น (Fill)' }}
                            </label>
                            <span class="text-[11px] font-mono text-slate-400">
                                {{ selectedProps.fill || '#0F172A' }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2 mb-2">
                            <input
                                type="color"
                                :value="selectedProps.fill && selectedProps.fill.startsWith('#') ? selectedProps.fill : '#0F172A'"
                                @input="update('fill', $event.target.value)"
                                class="w-8 h-8 rounded-lg border border-slate-200 cursor-pointer p-0.5 bg-white shrink-0"
                            >
                            <div class="grid grid-cols-6 gap-1 flex-1">
                                <button
                                    v-for="swatch in COLOR_SWATCHES"
                                    :key="swatch"
                                    type="button"
                                    @click="update('fill', swatch)"
                                    class="w-5 h-5 rounded-md border border-slate-300/80 hover:scale-110 transition"
                                    :style="{ backgroundColor: swatch }"
                                    :title="swatch"
                                ></button>
                            </div>
                        </div>
                    </div>

                    <!-- Text Background or Shape Stroke -->
                    <div v-if="isText">
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-medium text-slate-600">สีพื้นหลังข้อความ</label>
                            <button
                                v-if="selectedProps.backgroundColor"
                                type="button"
                                @click="update('backgroundColor', '')"
                                class="text-[11px] text-rose-600 hover:underline"
                            >
                                ล้างสีพื้น
                            </button>
                        </div>
                        <input
                            type="color"
                            :value="selectedProps.backgroundColor || '#FFFFFF'"
                            @input="update('backgroundColor', $event.target.value)"
                            class="w-full h-7 rounded-lg border border-slate-200 cursor-pointer p-0.5 bg-white"
                        >
                    </div>

                    <div v-else class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">สีขอบ (Stroke)</label>
                            <input
                                type="color"
                                :value="selectedProps.stroke || '#0F766E'"
                                @input="update('stroke', $event.target.value)"
                                class="w-full h-8 rounded-lg border border-slate-200 cursor-pointer p-0.5 bg-white"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">ความหนาขอบ</label>
                            <input
                                type="number"
                                min="0"
                                max="24"
                                :value="selectedProps.strokeWidth || 0"
                                @input="update('strokeWidth', Math.max(0, Number($event.target.value) || 0))"
                                class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-teal-600"
                            >
                        </div>
                    </div>
                </div>

                <!-- Opacity -->
                <div class="pt-3 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-xs font-medium text-slate-600">ความโปร่งใส (Opacity)</label>
                        <span class="text-xs font-mono text-slate-500">
                            {{ Math.round((selectedProps.opacity ?? 1) * 100) }}%
                        </span>
                    </div>
                    <input
                        type="range"
                        min="0.1"
                        max="1"
                        step="0.05"
                        :value="selectedProps.opacity ?? 1"
                        @input="update('opacity', Number($event.target.value))"
                        class="w-full accent-teal-600 cursor-pointer"
                    >
                </div>

                <!-- Layer Ordering -->
                <div class="pt-3 border-t border-slate-100 space-y-2">
                    <label class="block text-xs font-medium text-slate-600">ลำดับเลเยอร์ (Layer Order)</label>
                    <div class="grid grid-cols-2 gap-1.5">
                        <button
                            type="button"
                            @click="$emit('layer-action', 'forward')"
                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs text-slate-700 inline-flex items-center justify-center gap-1 transition"
                        >
                            <ArrowUp class="w-3.5 h-3.5" />
                            <span>เลื่อนขึ้น</span>
                        </button>
                        <button
                            type="button"
                            @click="$emit('layer-action', 'backward')"
                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs text-slate-700 inline-flex items-center justify-center gap-1 transition"
                        >
                            <ArrowDown class="w-3.5 h-3.5" />
                            <span>เลื่อนลง</span>
                        </button>
                        <button
                            type="button"
                            @click="$emit('layer-action', 'front')"
                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs text-slate-700 inline-flex items-center justify-center gap-1 transition"
                        >
                            <ChevronsUp class="w-3.5 h-3.5" />
                            <span>ไว้หน้าสุด</span>
                        </button>
                        <button
                            type="button"
                            @click="$emit('layer-action', 'back')"
                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs text-slate-700 inline-flex items-center justify-center gap-1 transition"
                        >
                            <ChevronsDown class="w-3.5 h-3.5" />
                            <span>ไว้หลังสุด</span>
                        </button>
                    </div>
                </div>

                <!-- Delete Object -->
                <div class="pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        @click="$emit('delete-selected')"
                        class="w-full px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition"
                    >
                        <Trash2 class="w-3.5 h-3.5" />
                        <span>ลบองค์ประกอบนี้ (Delete)</span>
                    </button>
                </div>
            </div>
        </div>
    </aside>
</template>
