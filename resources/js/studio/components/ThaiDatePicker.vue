<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { Calendar, ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { THAI_MONTHS } from '../constants';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'เลือกวันที่ (พ.ศ.)' },
});

const emit = defineEmits(['update:modelValue']);

const rootRef = ref(null);
const isOpen = ref(false);

const THAI_WEEKDAYS = ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'];

function parseThaiDate(str) {
    if (!str) return null;
    const cleaned = String(str).trim();
    const match = cleaned.match(/^(\d{1,2})\s+([^\s\d]+)\s+(\d{4})$/);
    if (!match) return null;
    const day = parseInt(match[1], 10);
    const monthIndex = THAI_MONTHS.indexOf(match[2]);
    const beYear = parseInt(match[3], 10);
    if (monthIndex < 0 || Number.isNaN(day) || Number.isNaN(beYear)) return null;
    const adYear = beYear > 2400 ? beYear - 543 : beYear;
    const d = new Date(adYear, monthIndex, day);
    if (d.getFullYear() !== adYear || d.getMonth() !== monthIndex || d.getDate() !== day) {
        return null;
    }
    return { year: adYear, month: monthIndex, day };
}

function formatThai(adYear, monthIndex, day) {
    return `${day} ${THAI_MONTHS[monthIndex]} ${adYear + 543}`;
}

const now = new Date();
const viewYear = ref(now.getFullYear());
const viewMonth = ref(now.getMonth());

const selectedDate = computed(() => parseThaiDate(props.modelValue));

const yearOptions = computed(() => {
    const current = new Date().getFullYear();
    const list = [];
    for (let y = current - 4; y <= current + 5; y++) {
        list.push({ ad: y, be: y + 543 });
    }
    return list;
});

const calendarCells = computed(() => {
    const firstDay = new Date(viewYear.value, viewMonth.value, 1).getDay();
    const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate();
    const cells = [];
    for (let i = 0; i < firstDay; i++) {
        cells.push(null);
    }
    for (let d = 1; d <= daysInMonth; d++) {
        cells.push(d);
    }
    return cells;
});

function openPicker() {
    const parsed = parseThaiDate(props.modelValue);
    if (parsed) {
        viewYear.value = parsed.year;
        viewMonth.value = parsed.month;
    } else {
        const today = new Date();
        viewYear.value = today.getFullYear();
        viewMonth.value = today.getMonth();
    }
    isOpen.value = true;
}

function togglePicker() {
    if (isOpen.value) {
        isOpen.value = false;
    } else {
        openPicker();
    }
}

function prevMonth() {
    if (viewMonth.value === 0) {
        viewMonth.value = 11;
        viewYear.value -= 1;
    } else {
        viewMonth.value -= 1;
    }
}

function nextMonth() {
    if (viewMonth.value === 11) {
        viewMonth.value = 0;
        viewYear.value += 1;
    } else {
        viewMonth.value += 1;
    }
}

function selectDay(day) {
    if (!day) return;
    emit('update:modelValue', formatThai(viewYear.value, viewMonth.value, day));
    isOpen.value = false;
}

function selectToday() {
    const today = new Date();
    viewYear.value = today.getFullYear();
    viewMonth.value = today.getMonth();
    emit('update:modelValue', formatThai(today.getFullYear(), today.getMonth(), today.getDate()));
    isOpen.value = false;
}

function isSelected(day) {
    if (!day || !selectedDate.value) return false;
    return (
        selectedDate.value.year === viewYear.value &&
        selectedDate.value.month === viewMonth.value &&
        selectedDate.value.day === day
    );
}

function isToday(day) {
    if (!day) return false;
    const today = new Date();
    return (
        today.getFullYear() === viewYear.value &&
        today.getMonth() === viewMonth.value &&
        today.getDate() === day
    );
}

function onDocClick(e) {
    if (!isOpen.value) return;
    if (rootRef.value && !rootRef.value.contains(e.target)) {
        isOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('mousedown', onDocClick);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', onDocClick);
});
</script>

<template>
    <div ref="rootRef" class="relative">
        <div class="relative flex items-center">
            <input
                type="text"
                :value="modelValue"
                @input="$emit('update:modelValue', $event.target.value)"
                @focus="openPicker"
                :placeholder="placeholder"
                class="w-full pl-2.5 pr-8 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 transition"
            >
            <button
                type="button"
                @click="togglePicker"
                class="absolute right-1.5 p-1 rounded-md text-teal-700 hover:bg-teal-50 transition"
                title="เปิดปฏิทิน พ.ศ."
            >
                <Calendar class="w-3.5 h-3.5" />
            </button>
        </div>

        <!-- Thai Buddhist-Era Calendar Popover -->
        <div
            v-if="isOpen"
            class="absolute left-0 right-0 mt-1.5 z-50 bg-white rounded-xl border border-slate-200 shadow-xl p-2.5 select-none"
        >
            <!-- Header: Month & Year (พ.ศ.) -->
            <div class="flex items-center justify-between gap-1 mb-2">
                <button
                    type="button"
                    @click="prevMonth"
                    class="p-1 rounded-lg hover:bg-slate-100 text-slate-600 transition"
                    title="เดือนก่อนหน้า"
                >
                    <ChevronLeft class="w-4 h-4" />
                </button>

                <div class="flex items-center gap-1 flex-1 justify-center">
                    <select
                        v-model.number="viewMonth"
                        class="text-xs font-semibold text-slate-800 bg-slate-50 border border-slate-200 rounded-md px-1.5 py-1 focus:outline-none focus:border-teal-600"
                    >
                        <option v-for="(m, idx) in THAI_MONTHS" :key="m" :value="idx">
                            {{ m }}
                        </option>
                    </select>
                    <select
                        v-model.number="viewYear"
                        class="text-xs font-semibold text-slate-800 bg-slate-50 border border-slate-200 rounded-md px-1.5 py-1 focus:outline-none focus:border-teal-600"
                    >
                        <option v-for="y in yearOptions" :key="y.ad" :value="y.ad">
                            {{ y.be }}
                        </option>
                    </select>
                </div>

                <button
                    type="button"
                    @click="nextMonth"
                    class="p-1 rounded-lg hover:bg-slate-100 text-slate-600 transition"
                    title="เดือนถัดไป"
                >
                    <ChevronRight class="w-4 h-4" />
                </button>
            </div>

            <!-- Weekdays -->
            <div class="grid grid-cols-7 gap-0.5 text-center mb-1">
                <span
                    v-for="(wd, i) in THAI_WEEKDAYS"
                    :key="wd"
                    class="text-[10px] font-semibold py-0.5"
                    :class="i === 0 ? 'text-rose-500' : 'text-slate-500'"
                >
                    {{ wd }}
                </span>
            </div>

            <!-- Days Grid -->
            <div class="grid grid-cols-7 gap-0.5 text-center">
                <template v-for="(day, idx) in calendarCells" :key="idx">
                    <button
                        v-if="day"
                        type="button"
                        @click="selectDay(day)"
                        class="h-7 rounded-lg text-xs font-medium transition"
                        :class="[
                            isSelected(day)
                                ? 'bg-teal-700 text-white font-bold shadow-sm'
                                : isToday(day)
                                    ? 'bg-teal-50 text-teal-800 border border-teal-300 font-semibold'
                                    : 'text-slate-700 hover:bg-slate-100',
                        ]"
                    >
                        {{ day }}
                    </button>
                    <span v-else class="h-7" />
                </template>
            </div>

            <!-- Footer Actions -->
            <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between">
                <button
                    type="button"
                    @click="selectToday"
                    class="text-[11px] font-semibold text-teal-700 hover:text-teal-800 px-2 py-0.5 rounded hover:bg-teal-50 transition"
                >
                    เลือกวันนี้
                </button>
                <button
                    type="button"
                    @click="isOpen = false"
                    class="text-[11px] text-slate-500 hover:text-slate-700 px-2 py-0.5 rounded hover:bg-slate-100 transition"
                >
                    ปิด
                </button>
            </div>
        </div>
    </div>
</template>
