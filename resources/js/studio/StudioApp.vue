<script setup>
import { ref, reactive, onMounted, onBeforeUnmount, nextTick } from 'vue';
import axios from 'axios';
import { Sparkles, Loader2, SlidersHorizontal, LayoutTemplate, Eye } from 'lucide-vue-next';
import LeftPanel from './components/LeftPanel.vue';
import CenterWorkspace from './components/CenterWorkspace.vue';
import RightInspector from './components/RightInspector.vue';
import ProcessModal from './components/ProcessModal.vue';
import {
    FALLBACK_TEMPLATES,
    PHOTO_COUNT_OPTIONS,
    TEMPLATE_THEMES,
    buildDefaultFooterContact,
    buildDefaultFooterText,
    formatThaiDateBE,
    getDimensionsForRatio,
    getTemplateKey,
    getTemplateTheme,
    appUrl,
} from './constants';
import {
    createStudioCanvas,
    setCanvasLockMode,
    extractTemplateDefaults,
    formatHighlightText,
    renderTemplateLayout,
    syncRoleText,
    syncDirectorPhotoPosition,
    syncActivityPhotoPosition,
    addFreeformText,
    addFreeformShape,
    addFreeformImage,
    serializeCanvas,
    restoreCanvas,
    exportCanvasImage,
} from './canvasEngine';

const props = defineProps({
    initialBranding: { type: Object, default: () => ({}) },
});

const loading = ref(true);
const templates = ref([]);
const branding = ref({ ...props.initialBranding });
const selectedTemplate = ref(null);
const aspectRatio = ref('4:5');
const canvasWidth = ref(1080);
const canvasHeight = ref(1350);
const bgColor = ref('#F8FAFC');
const isLocked = ref(false); // Freeform customization enabled by default
const mobileTab = ref('canvas'); // 'left' | 'canvas' | 'right'

// Multi-Photo Activity Grid state (1, 2, 3, 4, 6, or 8 photos)
const photoCount = ref(4);
const photos = ref(['', '', '', '', '', '', '', '']);
const defaultPhotoAdjust = () => ({ x: 0, y: 0, zoom: 100, brightness: 0, contrast: 0, saturation: 0 });
const photoPositions = ref(Array.from({ length: 8 }, () => defaultPhotoAdjust()));

// Director Portrait Block state
const showDirector = ref(true);
const directorPhotoUrl = ref(props.initialBranding?.director_photo_url || '');
const directorPhotoPos = reactive({ x: 0, y: 12, zoom: 100, brightness: 0, contrast: 0, saturation: 0 });

const content = reactive({
    issue_number: '1/2570',
    publish_date: formatThaiDateBE(),
    badge: TEMPLATE_THEMES['pr-news'].defaults.badge,
    department_badge: props.initialBranding?.hospital_name || 'โรงพยาบาลแม่วงก์',
    title: TEMPLATE_THEMES['pr-news'].defaults.title,
    subtitle: TEMPLATE_THEMES['pr-news'].defaults.subtitle,
    donor_name: TEMPLATE_THEMES.donation.defaults.donor_name,
    donation_item: TEMPLATE_THEMES.donation.defaults.donation_item,
    position_info: TEMPLATE_THEMES.recruitment.defaults.position_info,
    schedule_info: TEMPLATE_THEMES.recruitment.defaults.schedule_info,
    body_text: TEMPLATE_THEMES['pr-news'].defaults.body_text,
    director_name: props.initialBranding?.director_name || 'นพ.สมชาย ใจดี',
    director_title: props.initialBranding?.director_title || 'ผู้อำนวยการโรงพยาบาลแม่วงก์',
    footer_text: buildDefaultFooterText(props.initialBranding),
    footer_contact: buildDefaultFooterContact(props.initialBranding),
});

// Track whether user has manually edited title/body so switching templates feels smart
const userEditedFields = new Set();

// Fabric Canvas & History state
let fabricCanvas = null;
const selectedProps = ref(null);
const historyStack = ref([]);
const historyIndex = ref(-1);
let isRestoringHistory = false;
let isRenderingTemplate = false;

// Process Modal state
const processModalOpen = ref(false);
const exportFormat = ref('png');
const exportedImage = ref('');
const exportedCanvasJson = ref('');

function pushHistory() {
    if (!fabricCanvas || isRestoringHistory || isRenderingTemplate) return;
    const snap = serializeCanvas(fabricCanvas);
    if (historyIndex.value >= 0 && historyStack.value[historyIndex.value] === snap) {
        return;
    }
    const nextStack = historyStack.value.slice(0, historyIndex.value + 1);
    nextStack.push(snap);
    if (nextStack.length > 30) {
        nextStack.shift();
    }
    historyStack.value = nextStack;
    historyIndex.value = nextStack.length - 1;
}

function readSelectedObjectProps() {
    if (!fabricCanvas || isLocked.value) {
        selectedProps.value = null;
        return;
    }
    const obj = fabricCanvas.getActiveObject();
    if (!obj || obj.type === 'activeselection') {
        selectedProps.value = null;
        return;
    }
    selectedProps.value = {
        type: obj.type,
        fontFamily: obj.fontFamily || 'Sarabun',
        fontSize: obj.fontSize || 32,
        fontWeight: obj.fontWeight || '400',
        fontStyle: obj.fontStyle || 'normal',
        textAlign: obj.textAlign || 'left',
        fill: typeof obj.fill === 'string' ? obj.fill : '#0F172A',
        backgroundColor: obj.backgroundColor || '',
        stroke: typeof obj.stroke === 'string' ? obj.stroke : '',
        strokeWidth: obj.strokeWidth || 0,
        opacity: obj.opacity ?? 1,
    };
}

function attachCanvasEvents(canvas) {
    const syncSelection = () => readSelectedObjectProps();

    canvas.on('selection:created', syncSelection);
    canvas.on('selection:updated', syncSelection);
    canvas.on('selection:cleared', () => {
        selectedProps.value = null;
    });

    canvas.on('object:modified', () => {
        readSelectedObjectProps();
        pushHistory();
    });

    canvas.on('text:changed', (e) => {
        const target = e.target;
        if (!target) return;
        const role = target.studioRole;
        const txt = target.text || '';
        if (role === 'title') {
            content.title = txt;
            userEditedFields.add('title');
        } else if (role === 'body_text') {
            content.body_text = txt;
            userEditedFields.add('body_text');
        } else if (role === 'badge_text') {
            content.badge = txt;
        } else if (role === 'issue_number') {
            content.issue_number = txt.replace(/^ฉบับที่\s*/, '');
        } else if (role === 'department_badge') {
            content.department_badge = txt;
        } else if (role === 'publish_date') {
            content.publish_date = txt.replace(/^📅\s*/, '');
        } else if (role === 'footer_text') {
            content.footer_text = txt;
        } else if (role === 'director_name') {
            content.director_name = txt;
        } else if (role === 'director_title') {
            content.director_title = txt;
        }
    });

    canvas.on('text:editing:exited', () => {
        pushHistory();
    });
}

async function applyTemplateLayout() {
    if (!fabricCanvas || !selectedTemplate.value) return;
    isRenderingTemplate = true;
    try {
        const dims = getDimensionsForRatio(aspectRatio.value);
        canvasWidth.value = dims.width;
        canvasHeight.value = dims.height;

        const theme = getTemplateTheme(selectedTemplate.value);
        bgColor.value = theme.surface;

        await renderTemplateLayout(fabricCanvas, {
            template: selectedTemplate.value,
            aspectRatio: aspectRatio.value,
            content,
            branding: branding.value,
            photos: photos.value,
            photoPositions: photoPositions.value,
            photoCount: photoCount.value,
            showDirector: showDirector.value,
            directorPhotoUrl: directorPhotoUrl.value,
            directorPhotoPos: { ...directorPhotoPos },
            isLocked: isLocked.value,
        });

        selectedProps.value = null;
    } finally {
        isRenderingTemplate = false;
        pushHistory();
    }
}

async function onCanvasReady(canvasEl) {
    const dims = getDimensionsForRatio(aspectRatio.value);
    fabricCanvas = createStudioCanvas(canvasEl, dims.width, dims.height, isLocked.value);
    attachCanvasEvents(fabricCanvas);

    if (selectedTemplate.value) {
        await applyTemplateLayout();
    }
}

async function handleSelectTemplate(tpl) {
    const isFirstLoad = !selectedTemplate.value;
    selectedTemplate.value = tpl;
    const theme = getTemplateTheme(tpl);
    const defaults = extractTemplateDefaults(tpl, branding.value);

    if (isFirstLoad) {
        photoCount.value = PHOTO_COUNT_OPTIONS.includes(theme.defaultPhotoCount) ? theme.defaultPhotoCount : 4;
        Object.assign(content, defaults);
    } else {
        // Always update template ribbon badge; update title/subtitle/body only if not manually edited
        content.badge = defaults.badge;
        if (!userEditedFields.has('title')) content.title = defaults.title;
        if (!userEditedFields.has('subtitle')) content.subtitle = defaults.subtitle;
        if (!userEditedFields.has('body_text')) content.body_text = defaults.body_text;
    }

    await applyTemplateLayout();
}

async function handleChangeRatio(ratioKey) {
    aspectRatio.value = ratioKey;
    await applyTemplateLayout();
}

async function handleChangePhotoCount(count) {
    photoCount.value = PHOTO_COUNT_OPTIONS.includes(count) ? count : 4;
    await applyTemplateLayout();
}

async function handleSetPhoto({ index, dataUrl }) {
    const next = [...photos.value];
    next[index] = dataUrl;
    photos.value = next;
    const nextPos = [...photoPositions.value];
    nextPos[index] = defaultPhotoAdjust();
    photoPositions.value = nextPos;
    await applyTemplateLayout();
}

async function handleRemovePhoto(index) {
    const next = [...photos.value];
    next[index] = '';
    photos.value = next;
    await applyTemplateLayout();
}

async function handleToggleDirector(val) {
    showDirector.value = Boolean(val);
    await applyTemplateLayout();
}

async function handleSetDirectorPhoto(dataUrl) {
    directorPhotoUrl.value = dataUrl;
    await applyTemplateLayout();
}

async function handleRemoveDirectorPhoto() {
    directorPhotoUrl.value = '';
    await applyTemplateLayout();
}

function handleToggleLock() {
    isLocked.value = !isLocked.value;
    if (fabricCanvas) {
        setCanvasLockMode(fabricCanvas, isLocked.value);
    }
    if (isLocked.value) {
        selectedProps.value = null;
    }
}

function handleUnlockCanvas() {
    if (!isLocked.value) return;
    handleToggleLock();
}

function handleUpdateContent({ field, value }) {
    content[field] = value;
    userEditedFields.add(field);

    const templateKey = getTemplateKey(selectedTemplate.value);
    const directRoleMap = {
        issue_number: 'issue_number',
        publish_date: 'publish_date',
        badge: 'badge_text',
        department_badge: 'department_badge',
        title: 'title',
        body_text: 'body_text',
        director_name: 'director_name',
        director_title: 'director_title',
        footer_text: 'footer_text',
        footer_contact: 'footer_contact',
    };

    if (field === 'donor_name' || field === 'donation_item' || field === 'position_info' || field === 'schedule_info') {
        syncRoleText(fabricCanvas, 'highlight_info', formatHighlightText(templateKey, content));
    } else if (directRoleMap[field]) {
        syncRoleText(fabricCanvas, directRoleMap[field], value);
    }
}

async function handleAddFreeformImage(dataUrl) {
    if (!fabricCanvas || isLocked.value) return;
    await addFreeformImage(fabricCanvas, dataUrl);
    readSelectedObjectProps();
    pushHistory();
}

function handleUpdateDirectorPhotoPos(pos) {
    directorPhotoPos.x = Number(pos?.x ?? 0);
    directorPhotoPos.y = Number(pos?.y ?? 12);
    directorPhotoPos.zoom = Number(pos?.zoom ?? 100);
    directorPhotoPos.brightness = Number(pos?.brightness ?? 0);
    directorPhotoPos.contrast = Number(pos?.contrast ?? 0);
    directorPhotoPos.saturation = Number(pos?.saturation ?? 0);
    syncDirectorPhotoPosition(fabricCanvas, directorPhotoPos);
}

function handleUpdatePhotoPos({ index, pos }) {
    const nextPos = [...photoPositions.value];
    nextPos[index] = {
        x: Number(pos?.x ?? 0),
        y: Number(pos?.y ?? 0),
        zoom: Number(pos?.zoom ?? 100),
        brightness: Number(pos?.brightness ?? 0),
        contrast: Number(pos?.contrast ?? 0),
        saturation: Number(pos?.saturation ?? 0),
    };
    photoPositions.value = nextPos;
    syncActivityPhotoPosition(fabricCanvas, index, nextPos[index]);
}

function handleAddText() {
    if (!fabricCanvas || isLocked.value) return;
    addFreeformText(fabricCanvas, 'ข้อความเพิ่มเติม');
    readSelectedObjectProps();
    pushHistory();
}

function handleAddShape(shapeType) {
    if (!fabricCanvas || isLocked.value) return;
    const theme = getTemplateTheme(selectedTemplate.value);
    addFreeformShape(fabricCanvas, shapeType, theme.primary);
    readSelectedObjectProps();
    pushHistory();
}

function handleChangeBg(color) {
    bgColor.value = color;
    if (!fabricCanvas || isLocked.value) return;
    fabricCanvas.backgroundColor = color;
    fabricCanvas.requestRenderAll();
    pushHistory();
}

async function handleUndo() {
    if (!fabricCanvas || historyIndex.value <= 0) return;
    isRestoringHistory = true;
    try {
        historyIndex.value -= 1;
        await restoreCanvas(fabricCanvas, historyStack.value[historyIndex.value], isLocked.value);
        bgColor.value = typeof fabricCanvas.backgroundColor === 'string' ? fabricCanvas.backgroundColor : '#F8FAFC';
        selectedProps.value = null;
    } finally {
        isRestoringHistory = false;
    }
}

async function handleRedo() {
    if (!fabricCanvas || historyIndex.value >= historyStack.value.length - 1) return;
    isRestoringHistory = true;
    try {
        historyIndex.value += 1;
        await restoreCanvas(fabricCanvas, historyStack.value[historyIndex.value], isLocked.value);
        bgColor.value = typeof fabricCanvas.backgroundColor === 'string' ? fabricCanvas.backgroundColor : '#F8FAFC';
        selectedProps.value = null;
    } finally {
        isRestoringHistory = false;
    }
}

async function handleResetLayout() {
    await applyTemplateLayout();
}

function handleUpdateProp({ key, value }) {
    if (!fabricCanvas || isLocked.value) return;
    const obj = fabricCanvas.getActiveObject();
    if (!obj) return;
    obj.set(key, value);
    fabricCanvas.requestRenderAll();
    readSelectedObjectProps();
    pushHistory();
}

function handleLayerAction(action) {
    if (!fabricCanvas || isLocked.value) return;
    const obj = fabricCanvas.getActiveObject();
    if (!obj) return;

    if (action === 'forward') fabricCanvas.bringObjectForward(obj);
    else if (action === 'backward') fabricCanvas.sendObjectBackwards(obj);
    else if (action === 'front') fabricCanvas.bringObjectToFront(obj);
    else if (action === 'back') fabricCanvas.sendObjectToBack(obj);

    fabricCanvas.requestRenderAll();
    pushHistory();
}

function handleDeleteSelected() {
    if (!fabricCanvas || isLocked.value) return;
    const active = fabricCanvas.getActiveObjects();
    if (!active.length) return;
    active.forEach((obj) => fabricCanvas.remove(obj));
    fabricCanvas.discardActiveObject();
    fabricCanvas.requestRenderAll();
    selectedProps.value = null;
    pushHistory();
}

function handleProcess(format = exportFormat.value) {
    if (!fabricCanvas) return;
    exportFormat.value = format;
    const result = exportCanvasImage(fabricCanvas, format);
    exportedImage.value = result.dataUrl;
    exportedCanvasJson.value = serializeCanvas(fabricCanvas);
    selectedProps.value = null;
    processModalOpen.value = true;
}

function handleChangeExportFormat(format) {
    handleProcess(format);
}

// Keyboard shortcuts (Delete when unlocked, Ctrl+Z, Ctrl+Y)
function onKeyDown(e) {
    if (!fabricCanvas || processModalOpen.value) return;
    const tag = e.target?.tagName?.toLowerCase();
    const isInput = tag === 'input' || tag === 'textarea' || tag === 'select';
    const activeObj = fabricCanvas.getActiveObject();
    const isEditingText = Boolean(activeObj && activeObj.isEditing);

    if (isInput || isEditingText) return;

    if ((e.key === 'Delete' || e.key === 'Backspace') && !isLocked.value) {
        e.preventDefault();
        handleDeleteSelected();
    } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
        e.preventDefault();
        if (e.shiftKey) handleRedo();
        else handleUndo();
    } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'y') {
        e.preventDefault();
        handleRedo();
    }
}

onMounted(async () => {
    window.addEventListener('keydown', onKeyDown);

    try {
        const { data } = await axios.get(appUrl('/api/templates'));
        const loaded = Array.isArray(data?.templates) && data.templates.length > 0
            ? data.templates
            : FALLBACK_TEMPLATES;
        templates.value = loaded;

        if (data?.branding) {
            branding.value = { ...branding.value, ...data.branding };
        }
        if (branding.value?.director_photo_url && !directorPhotoUrl.value) {
            directorPhotoUrl.value = branding.value.director_photo_url;
        }

        const first =
            templates.value.find((t) => t.slug === 'pr-news') || templates.value[0];
        if (first) {
            selectedTemplate.value = first;
            aspectRatio.value = first.aspect_ratio || '4:5';
            const defCount = getTemplateTheme(first).defaultPhotoCount;
            photoCount.value = PHOTO_COUNT_OPTIONS.includes(defCount) ? defCount : 4;
            const defaults = extractTemplateDefaults(first, branding.value);
            Object.assign(content, defaults);
        }
    } catch (err) {
        console.error('Failed to load templates, using built-in defaults:', err);
        templates.value = FALLBACK_TEMPLATES;
        const first = FALLBACK_TEMPLATES[0];
        selectedTemplate.value = first;
        aspectRatio.value = first.aspect_ratio || '4:5';
        photoCount.value = 4;
        Object.assign(content, extractTemplateDefaults(first, branding.value));
    } finally {
        loading.value = false;
        await nextTick();
        if (document.fonts?.ready) {
            await document.fonts.ready;
        }
        if (fabricCanvas && selectedTemplate.value) {
            await applyTemplateLayout();
        }
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeyDown);
    if (fabricCanvas) {
        fabricCanvas.dispose();
        fabricCanvas = null;
    }
});
</script>

<template>
    <div class="flex flex-col h-[calc(100vh-4rem)] bg-slate-100 overflow-hidden">
        <!-- Studio Sub-Header Bar with Prominent Process Button -->
        <div class="bg-white border-b border-slate-200/80 px-4 py-2.5 flex items-center justify-between gap-3 shrink-0 shadow-xs">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-teal-50 text-teal-800 border border-teal-200/80 text-xs font-semibold shrink-0">
                    <Sparkles class="w-3.5 h-3.5 text-teal-600" />
                    <span>Onepage Studio</span>
                </span>
                <span class="text-xs text-slate-600 font-medium truncate hidden sm:inline">
                    {{ selectedTemplate ? selectedTemplate.name : 'กำลังโหลดเทมเพลต...' }}
                </span>
                <span
                    class="hidden md:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border"
                    :class="
                        isLocked
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : 'bg-amber-50 text-amber-700 border-amber-200'
                    "
                >
                    {{ isLocked ? 'โหมดเทมเพลตตายตัว' : 'โหมดปรับแต่งอิสระ' }}
                </span>
            </div>

            <!-- Mobile Panel Switcher -->
            <div class="flex lg:hidden items-center bg-slate-100 p-0.5 rounded-lg text-xs">
                <button
                    type="button"
                    @click="mobileTab = 'left'"
                    class="px-2.5 py-1 rounded-md font-medium inline-flex items-center gap-1 transition"
                    :class="mobileTab === 'left' ? 'bg-white text-teal-800 shadow-xs' : 'text-slate-500'"
                >
                    <LayoutTemplate class="w-3.5 h-3.5" />
                    <span>เนื้อหา</span>
                </button>
                <button
                    type="button"
                    @click="mobileTab = 'canvas'"
                    class="px-2.5 py-1 rounded-md font-medium inline-flex items-center gap-1 transition"
                    :class="mobileTab === 'canvas' ? 'bg-white text-teal-800 shadow-xs' : 'text-slate-500'"
                >
                    <Eye class="w-3.5 h-3.5" />
                    <span>ภาพ</span>
                </button>
                <button
                    type="button"
                    @click="mobileTab = 'right'"
                    class="px-2.5 py-1 rounded-md font-medium inline-flex items-center gap-1 transition"
                    :class="mobileTab === 'right' ? 'bg-white text-teal-800 shadow-xs' : 'text-slate-500'"
                >
                    <SlidersHorizontal class="w-3.5 h-3.5" />
                    <span>แต่ง</span>
                </button>
            </div>

            <!-- Prominent Process Button -->
            <button
                type="button"
                :disabled="loading"
                @click="handleProcess('png')"
                class="px-4 sm:px-5 py-2 rounded-xl bg-gradient-to-r from-teal-700 to-sky-600 hover:from-teal-800 hover:to-sky-700 disabled:opacity-50 text-white font-heading font-semibold text-xs sm:text-sm shadow-md shadow-teal-700/20 inline-flex items-center gap-2 transition shrink-0"
            >
                <Loader2 v-if="loading" class="w-4 h-4 animate-spin" />
                <Sparkles v-else class="w-4 h-4" />
                <span>Process (ประมวลผลภาพ)</span>
            </button>
        </div>

        <!-- 3-Column Workspace -->
        <div class="flex-1 flex min-h-0 overflow-hidden relative">
            <!-- Left Panel -->
            <div
                class="h-full shrink-0"
                :class="mobileTab === 'left' ? 'block w-full lg:w-auto' : 'hidden lg:block'"
            >
                <LeftPanel
                    :templates="templates"
                    :selected-template="selectedTemplate"
                    :aspect-ratio="aspectRatio"
                    :content="content"
                    :photos="photos"
                    :photo-positions="photoPositions"
                    :photo-count="photoCount"
                    :show-director="showDirector"
                    :director-photo-url="directorPhotoUrl"
                    :director-photo-pos="directorPhotoPos"
                    :is-locked="isLocked"
                    @update-director-photo-pos="handleUpdateDirectorPhotoPos"
                    @update-photo-pos="handleUpdatePhotoPos"
                    @select-template="handleSelectTemplate"
                    @change-ratio="handleChangeRatio"
                    @update-content="handleUpdateContent"
                    @change-photo-count="handleChangePhotoCount"
                    @set-photo="handleSetPhoto"
                    @remove-photo="handleRemovePhoto"
                    @toggle-director="handleToggleDirector"
                    @set-director-photo="handleSetDirectorPhoto"
                    @remove-director-photo="handleRemoveDirectorPhoto"
                    @add-freeform-image="handleAddFreeformImage"
                />
            </div>

            <!-- Center Fabric.js Workspace -->
            <div
                class="flex-1 h-full min-w-0"
                :class="mobileTab === 'canvas' ? 'flex' : 'hidden lg:flex'"
            >
                <CenterWorkspace
                    :canvas-width="canvasWidth"
                    :canvas-height="canvasHeight"
                    :bg-color="bgColor"
                    :can-undo="historyIndex > 0"
                    :can-redo="historyIndex < historyStack.length - 1"
                    :is-locked="isLocked"
                    @canvas-ready="onCanvasReady"
                    @toggle-lock="handleToggleLock"
                    @add-text="handleAddText"
                    @add-shape="handleAddShape"
                    @change-bg="handleChangeBg"
                    @undo="handleUndo"
                    @redo="handleRedo"
                    @reset-layout="handleResetLayout"
                />
            </div>

            <!-- Right Object Inspector -->
            <div
                class="h-full shrink-0"
                :class="mobileTab === 'right' ? 'block w-full lg:w-auto' : 'hidden lg:block'"
            >
                <RightInspector
                    :selected-props="selectedProps"
                    :is-locked="isLocked"
                    @update-prop="handleUpdateProp"
                    @layer-action="handleLayerAction"
                    @delete-selected="handleDeleteSelected"
                    @unlock-canvas="handleUnlockCanvas"
                />
            </div>
        </div>

        <!-- Post-Process Modal -->
        <ProcessModal
            :open="processModalOpen"
            :image-data-url="exportedImage"
            :format="exportFormat"
            :width="canvasWidth"
            :height="canvasHeight"
            :aspect-ratio="aspectRatio"
            :template-id="selectedTemplate?.id || null"
            :content="content"
            :canvas-json="exportedCanvasJson"
            @close="processModalOpen = false"
            @change-format="handleChangeExportFormat"
        />
    </div>
</template>
