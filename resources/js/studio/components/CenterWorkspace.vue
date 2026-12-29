<script setup>
import { ref, onMounted, onBeforeUnmount, watch, nextTick } from 'vue';
import {
    Type,
    Square,
    Circle as CircleIcon,
    Minus,
    Undo2,
    Redo2,
    RotateCcw,
    ZoomIn,
    ZoomOut,
    Maximize2,
    Palette,
    ChevronDown,
    Lock,
    Unlock,
} from 'lucide-vue-next';

const props = defineProps({
    canvasWidth: { type: Number, default: 1080 },
    canvasHeight: { type: Number, default: 1350 },
    bgColor: { type: String, default: '#FFFFFF' },
    canUndo: { type: Boolean, default: false },
    canRedo: { type: Boolean, default: false },
    isLocked: { type: Boolean, default: false },
});

const emit = defineEmits([
    'canvas-ready',
    'toggle-lock',
    'add-text',
    'add-shape',
    'change-bg',
    'undo',
    'redo',
    'reset-layout',
]);

const canvasEl = ref(null);
const stageEl = ref(null);
const zoom = ref(0.5);
const autoFit = ref(true);
const showShapeMenu = ref(false);

function computeFitZoom() {
    if (!stageEl.value) return;
    const rect = stageEl.value.getBoundingClientRect();
    const padX = 48;
    const padY = 48;
    const availW = Math.max(240, rect.width - padX);
    const availH = Math.max(240, rect.height - padY);
    const ratio = Math.min(availW / props.canvasWidth, availH / props.canvasHeight, 0.92);
    zoom.value = Math.max(0.18, Number(ratio.toFixed(3)));
}

function handleZoomIn() {
    autoFit.value = false;
    zoom.value = Math.min(1.25, Number((zoom.value + 0.08).toFixed(3)));
}

function handleZoomOut() {
    autoFit.value = false;
    zoom.value = Math.max(0.18, Number((zoom.value - 0.08).toFixed(3)));
}

function handleZoomFit() {
    autoFit.value = true;
    computeFitZoom();
}

function pickShape(type) {
    showShapeMenu.value = false;
    emit('add-shape', type);
}

let resizeObserver = null;

onMounted(() => {
    if (canvasEl.value) {
        emit('canvas-ready', canvasEl.value);
    }
    nextTick(computeFitZoom);

    if (typeof ResizeObserver !== 'undefined' && stageEl.value) {
        resizeObserver = new ResizeObserver(() => {
            if (autoFit.value) {
                computeFitZoom();
            }
        });
        resizeObserver.observe(stageEl.value);
    }
});

onBeforeUnmount(() => {
    if (resizeObserver) {
        resizeObserver.disconnect();
    }
});

watch(
    () => [props.canvasWidth, props.canvasHeight],
    () => {
        if (autoFit.value) {
            nextTick(computeFitZoom);
        }
    }
);
</script>

<template>
    <section class="flex-1 flex flex-col min-w-0 h-full overflow-hidden bg-slate-100">
        <!-- Studio Canvas Toolbar -->
        <div class="bg-white border-b border-slate-200/80 px-3 py-2 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <!-- Left tools: Fixed-Block Lock Toggle + Optional Freeform Tools -->
            <div class="flex items-center flex-wrap gap-1.5">
                <!-- Fixed-Block / Freeform Toggle -->
                <button
                    type="button"
                    @click="$emit('toggle-lock')"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold border inline-flex items-center gap-1.5 transition shadow-2xs"
                    :class="
                        isLocked
                            ? 'bg-teal-50 text-teal-800 border-teal-300 hover:bg-teal-100'
                            : 'bg-amber-50 text-amber-800 border-amber-300 hover:bg-amber-100'
                    "
                    :title="isLocked ? 'คลิกเพื่อปลดล็อกและย้าย/ปรับแต่งองค์ประกอบอิสระ' : 'คลิกเพื่อล็อกกลับสู่โหมดเทมเพลตตายตัว'"
                >
                    <Lock v-if="isLocked" class="w-3.5 h-3.5 text-teal-700" />
                    <Unlock v-else class="w-3.5 h-3.5 text-amber-700" />
                    <span>{{ isLocked ? 'ล็อกเทมเพลต (แนะนำ)' : 'ปลดล็อกปรับแต่งอิสระ' }}</span>
                </button>

                <template v-if="!isLocked">
                    <span class="h-5 w-px bg-slate-200 mx-0.5 hidden sm:inline-block"></span>

                    <button
                        type="button"
                        @click="$emit('add-text')"
                        class="px-2.5 py-1.5 rounded-lg text-xs font-medium bg-slate-50 hover:bg-teal-50 text-slate-700 hover:text-teal-800 border border-slate-200 hover:border-teal-300 inline-flex items-center gap-1.5 transition"
                    >
                        <Type class="w-3.5 h-3.5" />
                        <span>+ ข้อความ</span>
                    </button>

                    <!-- Shape dropdown -->
                    <div class="relative">
                        <button
                            type="button"
                            @click="showShapeMenu = !showShapeMenu"
                            class="px-2.5 py-1.5 rounded-lg text-xs font-medium bg-slate-50 hover:bg-teal-50 text-slate-700 hover:text-teal-800 border border-slate-200 hover:border-teal-300 inline-flex items-center gap-1.5 transition"
                        >
                            <Square class="w-3.5 h-3.5" />
                            <span>+ กล่อง/ป้าย</span>
                            <ChevronDown class="w-3 h-3 opacity-60" />
                        </button>

                        <div
                            v-if="showShapeMenu"
                            @mouseleave="showShapeMenu = false"
                            class="absolute left-0 mt-1.5 w-44 bg-white rounded-xl shadow-lg border border-slate-200 py-1.5 z-30"
                        >
                            <button
                                type="button"
                                @click="pickShape('rect')"
                                class="w-full px-3 py-2 text-left text-xs text-slate-700 hover:bg-teal-50 hover:text-teal-800 flex items-center gap-2"
                            >
                                <Square class="w-3.5 h-3.5 text-teal-600" />
                                <span>กล่องสี่เหลี่ยมมน</span>
                            </button>
                            <button
                                type="button"
                                @click="pickShape('pill')"
                                class="w-full px-3 py-2 text-left text-xs text-slate-700 hover:bg-teal-50 hover:text-teal-800 flex items-center gap-2"
                            >
                                <span class="w-3.5 h-2 rounded-full bg-sky-600 inline-block"></span>
                                <span>ป้ายแคปซูล (Pill Badge)</span>
                            </button>
                            <button
                                type="button"
                                @click="pickShape('circle')"
                                class="w-full px-3 py-2 text-left text-xs text-slate-700 hover:bg-teal-50 hover:text-teal-800 flex items-center gap-2"
                            >
                                <CircleIcon class="w-3.5 h-3.5 text-teal-600" />
                                <span>วงกลมตกแต่ง</span>
                            </button>
                            <button
                                type="button"
                                @click="pickShape('line')"
                                class="w-full px-3 py-2 text-left text-xs text-slate-700 hover:bg-teal-50 hover:text-teal-800 flex items-center gap-2"
                            >
                                <Minus class="w-3.5 h-3.5 text-slate-600" />
                                <span>เส้นคั่นแบ่งส่วน</span>
                            </button>
                        </div>
                    </div>

                    <!-- Canvas Background Color -->
                    <label
                        class="px-2.5 py-1.5 rounded-lg text-xs font-medium bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 inline-flex items-center gap-1.5 cursor-pointer transition"
                        title="เปลี่ยนสีพื้นหลัง Canvas"
                    >
                        <Palette class="w-3.5 h-3.5 text-slate-500" />
                        <span class="hidden sm:inline">พื้นหลัง</span>
                        <input
                            type="color"
                            :value="bgColor"
                            @input="$emit('change-bg', $event.target.value)"
                            class="w-4 h-4 rounded border-0 p-0 cursor-pointer bg-transparent"
                        >
                    </label>
                </template>

                <span class="h-5 w-px bg-slate-200 mx-0.5 hidden sm:inline-block"></span>

                <!-- Undo / Redo -->
                <button
                    type="button"
                    :disabled="!canUndo"
                    @click="$emit('undo')"
                    class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 disabled:opacity-35 disabled:cursor-not-allowed transition"
                    title="ย้อนกลับ (Undo)"
                >
                    <Undo2 class="w-4 h-4" />
                </button>
                <button
                    type="button"
                    :disabled="!canRedo"
                    @click="$emit('redo')"
                    class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 disabled:opacity-35 disabled:cursor-not-allowed transition"
                    title="ทำซ้ำ (Redo)"
                >
                    <Redo2 class="w-4 h-4" />
                </button>

                <!-- Reset Layout -->
                <button
                    type="button"
                    @click="$emit('reset-layout')"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-slate-700 bg-slate-50 hover:bg-slate-100 border border-slate-200 inline-flex items-center gap-1.5 transition"
                    title="จัดวางใหม่ตามบล็อกเทมเพลต"
                >
                    <RotateCcw class="w-3.5 h-3.5" />
                    <span class="hidden md:inline">จัดวางบล็อกใหม่</span>
                    <span class="md:hidden">Reset</span>
                </button>
            </div>

            <!-- Right tools: Zoom controls -->
            <div class="flex items-center gap-1 bg-slate-50 border border-slate-200 rounded-lg px-1.5 py-1">
                <button
                    type="button"
                    @click="handleZoomOut"
                    class="p-1 rounded hover:bg-white text-slate-600 transition"
                    title="ซูมออก"
                >
                    <ZoomOut class="w-3.5 h-3.5" />
                </button>
                <span class="text-[11px] font-mono font-medium text-slate-700 w-11 text-center select-none">
                    {{ Math.round(zoom * 100) }}%
                </span>
                <button
                    type="button"
                    @click="handleZoomIn"
                    class="p-1 rounded hover:bg-white text-slate-600 transition"
                    title="ซูมเข้า"
                >
                    <ZoomIn class="w-3.5 h-3.5" />
                </button>
                <button
                    type="button"
                    @click="handleZoomFit"
                    class="p-1 rounded hover:bg-white text-teal-700 transition ml-0.5"
                    title="พอดีหน้าจอ (Zoom Fit)"
                >
                    <Maximize2 class="w-3.5 h-3.5" />
                </button>
            </div>
        </div>

        <!-- Interactive Scaled Fabric.js Stage -->
        <div
            ref="stageEl"
            class="flex-1 overflow-auto studio-stage-bg studio-scroll flex items-center justify-center p-6"
        >
            <div
                class="relative shrink-0 shadow-2xl ring-1 ring-slate-900/10 rounded-sm bg-white transition-all duration-150"
                :style="{
                    width: `${Math.round(canvasWidth * zoom)}px`,
                    height: `${Math.round(canvasHeight * zoom)}px`,
                }"
            >
                <div
                    class="origin-top-left"
                    :style="{
                        width: `${canvasWidth}px`,
                        height: `${canvasHeight}px`,
                        transform: `scale(${zoom})`,
                    }"
                >
                    <canvas ref="canvasEl"></canvas>
                </div>
            </div>
        </div>

        <!-- Bottom subtle canvas dimensions status bar -->
        <div class="bg-white/90 border-t border-slate-200/80 px-4 py-1.5 flex items-center justify-between text-[11px] text-slate-500 shrink-0">
            <span>ขนาดจริง: <strong class="text-slate-700">{{ canvasWidth }} × {{ canvasHeight }} px</strong></span>
            <span class="hidden sm:inline">
                {{
                    isLocked
                        ? 'โหมดเทมเพลตตายตัว (Fixed Block) • กรอกข้อมูลและอัปโหลดรูปด้านซ้าย แล้วกด Process ได้ทันที'
                        : 'โหมดปรับแต่งอิสระ • คลิกองค์ประกอบเพื่อย้าย/ปรับสี หรือดับเบิลคลิกข้อความเพื่อพิมพ์บนภาพ'
                }}
            </span>
        </div>
    </section>
</template>
