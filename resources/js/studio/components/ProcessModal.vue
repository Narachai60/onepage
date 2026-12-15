<script setup>
import { ref, computed, watch } from 'vue';
import axios from 'axios';
import { appUrl } from '../constants';
import {
    X,
    Download,
    Send,
    CheckCircle2,
    Copy,
    Check,
    ExternalLink,
    AlertCircle,
    Loader2,
    ArrowLeft,
    Globe,
    Share2,
} from 'lucide-vue-next';

const props = defineProps({
    open: { type: Boolean, default: false },
    imageDataUrl: { type: String, default: '' },
    format: { type: String, default: 'png' },
    width: { type: Number, default: 1080 },
    height: { type: Number, default: 1080 },
    aspectRatio: { type: String, default: '1:1' },
    templateId: { type: Number, default: null },
    content: { type: Object, required: true },
    canvasJson: { type: String, default: '' },
});

const emit = defineEmits(['close', 'change-format']);

const step = ref('preview'); // 'preview' | 'submit' | 'success'
const submitting = ref(false);
const errorMessage = ref('');
const copied = ref(false);
const submitResult = ref(null);

const form = ref({
    requester_name: '',
    requester_department: '',
    requester_contact: '',
    caption: '',
    publish_to_facebook: true,
    publish_to_website: true,
});

const estimatedSizeKb = computed(() => {
    if (!props.imageDataUrl) return 0;
    const base64Length = props.imageDataUrl.length - (props.imageDataUrl.indexOf(',') + 1);
    return Math.max(1, Math.round((base64Length * 3) / 4 / 1024));
});

const formattedSize = computed(() => {
    const kb = estimatedSizeKb.value;
    if (kb >= 1024) {
        return `${(kb / 1024).toFixed(2)} MB`;
    }
    return `${kb} KB`;
});

function buildDefaultCaption() {
    const parts = [];
    if (props.content?.title?.trim()) parts.push(props.content.title.trim());
    if (props.content?.subtitle?.trim()) parts.push(props.content.subtitle.trim());
    if (props.content?.body_text?.trim()) parts.push(props.content.body_text.trim());
    return parts.join('\n\n');
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            step.value = 'preview';
            errorMessage.value = '';
            submitResult.value = null;
            copied.value = false;
            form.value.caption = buildDefaultCaption();
        }
    }
);

function downloadImage() {
    if (!props.imageDataUrl) return;
    const ext = props.format === 'jpeg' ? 'jpg' : 'png';
    const slug = (props.content?.title || 'hospital-onepage')
        .trim()
        .slice(0, 32)
        .replace(/[^\u0E00-\u0E7Fa-zA-Z0-9_-]+/g, '-');
    const link = document.createElement('a');
    link.href = props.imageDataUrl;
    link.download = `${slug || 'onepage'}-${props.width}x${props.height}.${ext}`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

async function submitToIt() {
    errorMessage.value = '';

    if (!form.value.requester_name.trim()) {
        errorMessage.value = 'กรุณากรอกชื่อผู้ส่งคำขอ';
        return;
    }
    if (!form.value.requester_department.trim()) {
        errorMessage.value = 'กรุณากรอกชื่อหน่วยงาน / กลุ่มงาน';
        return;
    }
    if (!form.value.publish_to_facebook && !form.value.publish_to_website) {
        errorMessage.value = 'กรุณาเลือกช่องทางเผยแพร่อย่างน้อย 1 ช่องทาง';
        return;
    }

    submitting.value = true;
    try {
        const payload = {
            template_id: props.templateId,
            title: props.content?.title?.trim() || 'ประกาศประชาสัมพันธ์',
            subtitle: props.content?.subtitle?.trim() || null,
            body_text: props.content?.body_text?.trim() || null,
            caption: form.value.caption.trim() || null,
            aspect_ratio: props.aspectRatio,
            canvas_json: props.canvasJson || null,
            requester_name: form.value.requester_name.trim(),
            requester_department: form.value.requester_department.trim(),
            requester_contact: form.value.requester_contact.trim() || null,
            publish_to_facebook: form.value.publish_to_facebook,
            publish_to_website: form.value.publish_to_website,
            image_data: props.imageDataUrl,
        };

        const { data } = await axios.post(appUrl('/api/submissions'), payload);
        submitResult.value = data;
        step.value = 'success';
    } catch (err) {
        const resData = err?.response?.data;
        if (resData?.errors) {
            const firstErr = Object.values(resData.errors)[0];
            errorMessage.value = Array.isArray(firstErr) ? firstErr[0] : String(firstErr);
        } else {
            errorMessage.value = resData?.message || 'เกิดข้อผิดพลาดในการส่งคำขอ กรุณาลองใหม่อีกครั้ง';
        }
    } finally {
        submitting.value = false;
    }
}

async function copyTrackingCode() {
    const code = submitResult.value?.tracking_code;
    if (!code) return;
    try {
        await navigator.clipboard.writeText(code);
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2500);
    } catch {
        // Fallback selection copy
        const ta = document.createElement('textarea');
        ta.value = code;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2500);
    }
}
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
            @click.self="$emit('close')"
        >
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0 bg-gradient-to-r from-teal-50/70 to-sky-50/70">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-teal-700 text-white flex items-center justify-center shadow-sm">
                            <CheckCircle2 class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="font-heading font-bold text-slate-900 text-base">
                                {{
                                    step === 'success'
                                        ? 'ส่งคำขอเผยแพร่สำเร็จแล้ว!'
                                        : step === 'submit'
                                            ? 'ส่งต่อให้เจ้าหน้าที่ไอทีเพื่ออนุมัติและเผยแพร่'
                                            : 'ประมวลผลภาพ Onepage เรียบร้อยแล้ว'
                                }}
                            </h3>
                            <p class="text-xs text-slate-500">
                                ความละเอียด {{ width }} × {{ height }} px • ขนาดโดยประมาณ {{ formattedSize }}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="$emit('close')"
                        class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-white/80 transition"
                        aria-label="ปิดหน้าต่าง"
                    >
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="flex-1 overflow-y-auto studio-scroll p-6">
                    <!-- STEP 1: PREVIEW + TWO PRIMARY ACTIONS -->
                    <div v-if="step === 'preview'" class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                        <!-- Image Preview -->
                        <div class="md:col-span-7 flex flex-col items-center">
                            <div class="w-full checker-bg rounded-xl border border-slate-200 p-3 flex items-center justify-center">
                                <img
                                    v-if="imageDataUrl"
                                    :src="imageDataUrl"
                                    alt="Rendered Onepage Preview"
                                    class="max-h-[430px] w-auto object-contain rounded-lg shadow-md"
                                >
                            </div>
                        </div>

                        <!-- Actions & Format -->
                        <div class="md:col-span-5 space-y-5">
                            <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80 space-y-2.5">
                                <div class="text-xs font-semibold text-slate-700">ข้อมูลไฟล์ภาพที่ประมวลผล</div>
                                <div class="grid grid-cols-2 gap-2 text-xs">
                                    <div class="bg-white rounded-lg p-2.5 border border-slate-100">
                                        <div class="text-slate-400 text-[11px]">ความละเอียด</div>
                                        <div class="font-semibold text-slate-800 mt-0.5">{{ width }} × {{ height }}</div>
                                    </div>
                                    <div class="bg-white rounded-lg p-2.5 border border-slate-100">
                                        <div class="text-slate-400 text-[11px]">ขนาดไฟล์</div>
                                        <div class="font-semibold text-slate-800 mt-0.5">{{ formattedSize }}</div>
                                    </div>
                                </div>

                                <!-- Format selector -->
                                <div class="pt-1">
                                    <div class="text-[11px] font-medium text-slate-500 mb-1.5">รูปแบบไฟล์ (Format)</div>
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <button
                                            type="button"
                                            @click="$emit('change-format', 'png')"
                                            class="py-1.5 rounded-lg text-xs font-semibold border transition"
                                            :class="
                                                format === 'png'
                                                    ? 'bg-teal-700 text-white border-teal-700'
                                                    : 'bg-white text-slate-600 border-slate-200 hover:border-teal-400'
                                            "
                                        >
                                            PNG (คมชัดสูงสุด)
                                        </button>
                                        <button
                                            type="button"
                                            @click="$emit('change-format', 'jpeg')"
                                            class="py-1.5 rounded-lg text-xs font-semibold border transition"
                                            :class="
                                                format === 'jpeg'
                                                    ? 'bg-teal-700 text-white border-teal-700'
                                                    : 'bg-white text-slate-600 border-slate-200 hover:border-teal-400'
                                            "
                                        >
                                            JPG (ไฟล์เล็ก)
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- TWO PRIMARY ACTION BUTTONS -->
                            <div class="space-y-3">
                                <button
                                    type="button"
                                    @click="downloadImage"
                                    class="w-full py-3.5 px-4 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-heading font-semibold text-sm shadow-md shadow-teal-700/20 flex items-center justify-center gap-2 transition"
                                >
                                    <Download class="w-4 h-4" />
                                    <span>ดาวน์โหลดรูปภาพ ({{ format === 'jpeg' ? 'JPG' : 'PNG' }})</span>
                                </button>

                                <button
                                    type="button"
                                    @click="step = 'submit'"
                                    class="w-full py-3.5 px-4 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-heading font-semibold text-sm shadow-md shadow-sky-600/20 flex items-center justify-center gap-2 transition"
                                >
                                    <Send class="w-4 h-4" />
                                    <span>ส่งต่อให้เจ้าหน้าที่ไอที (Submit to IT)</span>
                                </button>
                            </div>

                            <p class="text-[11px] text-slate-500 leading-relaxed">
                                หากต้องการเผยแพร่ขึ้น <strong>Facebook Page โรงพยาบาล</strong> และ
                                <strong>เว็บไซต์ประชาสัมพันธ์</strong> ให้เลือก "ส่งต่อให้เจ้าหน้าที่ไอที" เพื่อรับรหัสติดตามสถานะ
                            </p>
                        </div>
                    </div>

                    <!-- STEP 2: IT SUBMISSION FORM -->
                    <div v-else-if="step === 'submit'" class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                        <!-- Mini Preview -->
                        <div class="md:col-span-4 space-y-3">
                            <div class="checker-bg rounded-xl border border-slate-200 p-2.5">
                                <img
                                    :src="imageDataUrl"
                                    alt="Preview"
                                    class="w-full max-h-72 object-contain rounded-lg"
                                >
                            </div>
                            <button
                                type="button"
                                @click="step = 'preview'"
                                class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-50 inline-flex items-center justify-center gap-1.5 transition"
                            >
                                <ArrowLeft class="w-3.5 h-3.5" />
                                <span>กลับไปดูตัวอย่าง / ดาวน์โหลด</span>
                            </button>
                        </div>

                        <!-- Form -->
                        <form @submit.prevent="submitToIt" class="md:col-span-8 space-y-4">
                            <div
                                v-if="errorMessage"
                                class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-start gap-2"
                            >
                                <AlertCircle class="w-4 h-4 shrink-0 mt-0.5" />
                                <span>{{ errorMessage }}</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                                        ชื่อ-นามสกุล ผู้ส่งคำขอ <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.requester_name"
                                        type="text"
                                        required
                                        placeholder="เช่น พว.สมหญิง ใจดี"
                                        class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600"
                                    >
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                                        หน่วยงาน / กลุ่มงาน <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        v-model="form.requester_department"
                                        type="text"
                                        required
                                        placeholder="เช่น กลุ่มงานผู้ป่วยนอก (OPD)"
                                        class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600"
                                    >
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    เบอร์ติดต่อภายใน / เบอร์โทร / Line ID
                                </label>
                                <input
                                    v-model="form.requester_contact"
                                    type="text"
                                    placeholder="เช่น ต่อ 1204 หรือ Line: @opd-team"
                                    class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    แคปชันสำหรับโพสต์ประชาสัมพันธ์ (Caption)
                                </label>
                                <textarea
                                    v-model="form.caption"
                                    rows="4"
                                    placeholder="ข้อความที่จะแสดงประกอบรูปภาพบน Facebook และเว็บไซต์โรงพยาบาล"
                                    class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600"
                                ></textarea>
                            </div>

                            <!-- Channels -->
                            <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-200/80 space-y-2">
                                <div class="text-xs font-semibold text-slate-700">ช่องทางที่ต้องการให้เผยแพร่</div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <label
                                        class="flex items-center gap-2.5 p-2.5 rounded-lg border cursor-pointer transition"
                                        :class="
                                            form.publish_to_facebook
                                                ? 'bg-sky-50 border-sky-400 text-sky-900'
                                                : 'bg-white border-slate-200 text-slate-600'
                                        "
                                    >
                                        <input
                                            v-model="form.publish_to_facebook"
                                            type="checkbox"
                                            class="rounded text-sky-600 focus:ring-sky-500"
                                        >
                                        <Share2 class="w-4 h-4 text-sky-600 shrink-0" />
                                        <span class="text-xs font-medium">Facebook Page โรงพยาบาล</span>
                                    </label>

                                    <label
                                        class="flex items-center gap-2.5 p-2.5 rounded-lg border cursor-pointer transition"
                                        :class="
                                            form.publish_to_website
                                                ? 'bg-teal-50 border-teal-500 text-teal-900'
                                                : 'bg-white border-slate-200 text-slate-600'
                                        "
                                    >
                                        <input
                                            v-model="form.publish_to_website"
                                            type="checkbox"
                                            class="rounded text-teal-600 focus:ring-teal-500"
                                        >
                                        <Globe class="w-4 h-4 text-teal-600 shrink-0" />
                                        <span class="text-xs font-medium">เว็บไซต์ข่าวประชาสัมพันธ์</span>
                                    </label>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2.5 pt-2">
                                <button
                                    type="button"
                                    @click="step = 'preview'"
                                    class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-600 hover:bg-slate-50 transition"
                                >
                                    ยกเลิก
                                </button>
                                <button
                                    type="submit"
                                    :disabled="submitting"
                                    class="px-6 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 disabled:opacity-60 text-white font-heading font-semibold text-sm shadow-md shadow-teal-700/20 inline-flex items-center gap-2 transition"
                                >
                                    <Loader2 v-if="submitting" class="w-4 h-4 animate-spin" />
                                    <Send v-else class="w-4 h-4" />
                                    <span>{{ submitting ? 'กำลังส่งข้อมูล...' : 'ยืนยันส่งให้เจ้าหน้าที่ไอที' }}</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- STEP 3: SUCCESS CARD WITH TRACKING CODE -->
                    <div v-else-if="step === 'success' && submitResult" class="max-w-lg mx-auto py-4 text-center space-y-5">
                        <div class="w-16 h-16 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto">
                            <CheckCircle2 class="w-9 h-9" />
                        </div>

                        <div>
                            <h4 class="font-heading text-xl font-bold text-slate-900">
                                ส่งคำขอเผยแพร่เรียบร้อยแล้ว!
                            </h4>
                            <p class="text-sm text-slate-500 mt-1">
                                เจ้าหน้าที่ไอทีจะตรวจสอบและดำเนินการเผยแพร่ตามช่องทางที่เลือก
                            </p>
                        </div>

                        <!-- Copyable Tracking Code Box -->
                        <div class="bg-teal-50/80 border-2 border-teal-200 rounded-2xl p-5 space-y-2">
                            <div class="text-xs font-semibold uppercase tracking-wider text-teal-700">
                                รหัสติดตามสถานะ (Tracking Code)
                            </div>
                            <div class="flex items-center justify-center gap-3">
                                <span class="font-mono text-2xl sm:text-3xl font-bold tracking-wider text-teal-900">
                                    {{ submitResult.tracking_code }}
                                </span>
                                <button
                                    type="button"
                                    @click="copyTrackingCode"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition inline-flex items-center gap-1.5"
                                    :class="
                                        copied
                                            ? 'bg-emerald-600 border-emerald-600 text-white'
                                            : 'bg-white border-teal-300 text-teal-800 hover:bg-teal-100'
                                    "
                                >
                                    <Check v-if="copied" class="w-3.5 h-3.5" />
                                    <Copy v-else class="w-3.5 h-3.5" />
                                    <span>{{ copied ? 'คัดลอกแล้ว' : 'คัดลอก' }}</span>
                                </button>
                            </div>
                            <p class="text-[11px] text-teal-700/80">
                                กรุณาเก็บรหัสนี้ไว้สำหรับตรวจสอบสถานะและลิงก์หลังเผยแพร่
                            </p>
                        </div>

                        <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                            <a
                                :href="submitResult.track_url || appUrl(`/track?code=${encodeURIComponent(submitResult.tracking_code)}`)"
                                class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-heading font-semibold text-sm inline-flex items-center justify-center gap-2 transition"
                            >
                                <ExternalLink class="w-4 h-4" />
                                <span>ไปหน้าติดตามสถานะ</span>
                            </a>
                            <button
                                type="button"
                                @click="downloadImage"
                                class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-sm inline-flex items-center justify-center gap-2 transition"
                            >
                                <Download class="w-4 h-4" />
                                <span>ดาวน์โหลดรูปภาพเก็บไว้</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
