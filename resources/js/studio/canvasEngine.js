import {
    Canvas,
    Circle,
    Ellipse,
    FabricImage,
    FabricText,
    Line,
    Polygon,
    Rect,
    Shadow,
    Textbox,
    filters,
} from 'fabric';
import {
    CUSTOM_PROPS,
    NEWSLETTER_BG_URL,
    appUrl,
    PHOTO_COUNT_OPTIONS,
    buildDefaultFooterContact,
    buildDefaultFooterText,
    formatThaiDateBE,
    getDimensionsForRatio,
    getTemplateKey,
    getTemplateTheme,
} from './constants';

/**
 * Create a Fabric.js v6 Canvas instance configured for the Onepage Studio.
 */
export function createStudioCanvas(canvasEl, width = 1080, height = 1350, isLocked = false) {
    const canvas = new Canvas(canvasEl, {
        width,
        height,
        backgroundColor: '#FFFFFF',
        preserveObjectStacking: true,
        selection: !isLocked,
        controlsAboveOverlay: true,
    });

    canvas.selectionColor = 'rgba(20, 83, 45, 0.12)';
    canvas.selectionBorderColor = '#14532D';
    canvas.selectionLineWidth = 2;

    return canvas;
}

/**
 * Apply unified Fabric object control styling and lock state.
 */
function styleControl(obj, locked = false) {
    obj.set({
        cornerColor: '#FFFFFF',
        cornerStrokeColor: '#14532D',
        borderColor: '#14532D',
        cornerSize: 12,
        transparentCorners: false,
        cornerStyle: 'circle',
        padding: 4,
        selectable: !locked,
        evented: !locked,
        hasControls: !locked,
        hasBorders: !locked,
    });
    return obj;
}

/**
 * Toggle Fixed-Block Lock Mode vs Freeform Edit Mode on an existing canvas.
 */
export function setCanvasLockMode(canvas, locked) {
    if (!canvas) return;
    canvas.selection = !locked;
    if (locked) {
        canvas.discardActiveObject();
    }
    canvas.getObjects().forEach((obj) => {
        if (obj.studioRole === 'newsletter_bg') {
            styleControl(obj, true);
        } else {
            styleControl(obj, locked);
        }
    });
    canvas.requestRenderAll();
}

/**
 * Load an image safely as FabricImage (returns null on failure).
 */
async function loadFabricImageSafe(url) {
    if (!url) return null;
    try {
        const isDataUrl = url.startsWith('data:');
        const img = await FabricImage.fromURL(url, isDataUrl ? {} : { crossOrigin: 'anonymous' });
        return img;
    } catch {
        return null;
    }
}

/**
 * Format issue number cleanly with "ฉบับที่ " prefix (avoiding duplicates).
 */
export function formatIssueLabel(val) {
    const clean = (val || '').trim() || '1/2570';
    return clean.startsWith('ฉบับที่') ? clean : `ฉบับที่ ${clean}`;
}

/**
 * Format Thai date label with calendar emoji (avoiding duplicates).
 */
export function formatDateWithIcon(val) {
    const clean = (val || '').trim() || formatThaiDateBE();
    return clean.startsWith('📅') ? clean : `📅 ${clean}`;
}

/**
 * Extract template content defaults for the Studio form.
 */
export function extractTemplateDefaults(template, branding = {}) {
    const theme = getTemplateTheme(template);
    const d = theme.defaults || {};
    const hospName = branding?.hospital_name || 'โรงพยาบาลแม่วงก์';

    return {
        issue_number: d.issue_number || '1/2570',
        publish_date: formatThaiDateBE(),
        badge: theme.badge || d.badge || 'จดหมายข่าวประชาสัมพันธ์',
        department_badge: d.department_badge || hospName,
        title: d.title || template?.name || 'หัวข้อประกาศประชาสัมพันธ์',
        subtitle: d.subtitle || '',
        donor_name: d.donor_name || 'คุณสมศรี ใจบุญ และครอบครัว',
        donation_item: d.donation_item || 'เงินบริจาคสมทบทุนจัดซื้อเครื่องมือแพทย์',
        position_info: d.position_info || 'พยาบาลวิชาชีพปฏิบัติการ 3 อัตรา',
        schedule_info: d.schedule_info || 'รับสมัครตั้งแต่บัดนี้เป็นต้นไป (ในวันและเวลาราชการ)',
        body_text: d.body_text || '',
        director_name: branding?.director_name || 'นพ.สมชาย ใจดี',
        director_title: branding?.director_title || `ผู้อำนวยการ${hospName}`,
        footer_text: d.footer_text || buildDefaultFooterText(branding),
        footer_contact: buildDefaultFooterContact(branding),
    };
}

/**
 * Helper: format template-specific highlight box text inside Block 5
 */
export function formatHighlightText(templateKey, content) {
    if (templateKey === 'donation') {
        const donor = (content?.donor_name || '').trim();
        const item = (content?.donation_item || '').trim();
        const lines = [];
        if (donor) lines.push(`ผู้บริจาค: ${donor}`);
        if (item) lines.push(`รายการบริจาค: ${item}`);
        return lines.join('\n') || 'รายการบริจาคเพื่อสนับสนุนการดูแลผู้ป่วย';
    }
    if (templateKey === 'recruitment') {
        const pos = (content?.position_info || '').trim();
        const sched = (content?.schedule_info || '').trim();
        const lines = [];
        if (pos) lines.push(`ตำแหน่งที่เปิดรับ: ${pos}`);
        if (sched) lines.push(`กำหนดการรับสมัคร: ${sched}`);
        return lines.join('\n') || 'รับสมัครในวันและเวลาราชการ';
    }
    return '';
}

/**
 * Apply Brightness, Contrast, and Saturation filters to a FabricImage cleanly.
 */
function applyPhotoImageFilters(img, pos = {}) {
    if (!img) return;
    const brightness = Number(pos?.brightness ?? 0);
    const contrast = Number(pos?.contrast ?? 0);
    const saturation = Number(pos?.saturation ?? 0);

    const nextFilters = [];
    if (brightness !== 0) {
        nextFilters.push(new filters.Brightness({ brightness: Math.max(-0.5, Math.min(0.5, brightness / 100)) }));
    }
    if (contrast !== 0) {
        nextFilters.push(new filters.Contrast({ contrast: Math.max(-0.5, Math.min(0.5, contrast / 100)) }));
    }
    if (saturation !== 0) {
        nextFilters.push(new filters.Saturation({ saturation: Math.max(-1, Math.min(1, saturation / 100)) }));
    }

    img.filters = nextFilters;
    img.applyFilters();
}

/**
 * Draw a single rounded photo slot (with cover-fit cropped image OR crisp numbered placeholder).
 */
async function drawPhotoSlot(canvas, { left, top, width, height, radius, imageUrl, photoPos = { x: 0, y: 0, zoom: 100, brightness: 0, contrast: 0, saturation: 0 }, label, theme, scaleFactor, isLocked, index }) {
    const addObj = (obj) => {
        obj.set({ isTemplateBlock: true });
        styleControl(obj, isLocked);
        canvas.add(obj);
        return obj;
    };

    const img = imageUrl ? await loadFabricImageSafe(imageUrl) : null;

    if (img) {
        addObj(
            new Rect({
                left,
                top,
                width,
                height,
                rx: radius,
                ry: radius,
                fill: '#E2E8F0',
                shadow: new Shadow({
                    color: 'rgba(15, 23, 42, 0.14)',
                    blur: Math.round(12 * scaleFactor),
                    offsetX: 0,
                    offsetY: Math.round(4 * scaleFactor),
                }),
                studioRole: `photo_frame_${index}`,
            })
        );

        const coverScale = Math.max(width / (img.width || 1), height / (img.height || 1));
        const zoomFactor = Math.max(0.8, Math.min(2.2, (photoPos?.zoom ?? 100) / 100));
        const finalScale = coverScale * zoomFactor;
        const baseCx = left + width / 2;
        const baseCy = top + height / 2;
        const offsetX = ((photoPos?.x ?? 0) / 100) * width;
        const offsetY = ((photoPos?.y ?? 0) / 100) * height;
        img.set({
            left: baseCx + offsetX,
            top: baseCy + offsetY,
            originX: 'center',
            originY: 'center',
            scaleX: finalScale,
            scaleY: finalScale,
            clipPath: new Rect({
                left,
                top,
                width,
                height,
                rx: radius,
                ry: radius,
                absolutePositioned: true,
            }),
            studioRole: `photo_img_${index}`,
            _slotBaseCx: baseCx,
            _slotBaseCy: baseCy,
            _slotBaseScale: coverScale,
            _slotW: width,
            _slotH: height,
        });
        applyPhotoImageFilters(img, photoPos);
        addObj(img);

        addObj(
            new Rect({
                left,
                top,
                width,
                height,
                rx: radius,
                ry: radius,
                fill: 'transparent',
                stroke: 'rgba(255, 255, 255, 0.9)',
                strokeWidth: Math.max(2, Math.round(2.5 * scaleFactor)),
                studioRole: `photo_border_${index}`,
            })
        );
    } else {
        addObj(
            new Rect({
                left,
                top,
                width,
                height,
                rx: radius,
                ry: radius,
                fill: '#FFFFFF',
                stroke: '#CBD5E1',
                strokeWidth: Math.max(1.5, Math.round(2 * scaleFactor)),
                strokeDashArray: [Math.round(8 * scaleFactor), Math.round(5 * scaleFactor)],
                studioRole: `photo_placeholder_bg_${index}`,
            })
        );

        const inset = Math.round(5 * scaleFactor);
        addObj(
            new Rect({
                left: left + inset,
                top: top + inset,
                width: Math.max(20, width - inset * 2),
                height: Math.max(20, height - inset * 2),
                rx: Math.max(4, radius - 4),
                ry: Math.max(4, radius - 4),
                fill: theme.accent,
                opacity: 0.4,
                studioRole: `photo_placeholder_tint_${index}`,
            })
        );

        const minSide = Math.min(width, height);
        const iconW = Math.round(Math.min(46 * scaleFactor, minSide * 0.28));
        const iconH = Math.round(iconW * 0.72);
        const cx = left + width / 2;
        const cy = top + height / 2 - Math.round(10 * scaleFactor);

        addObj(
            new Rect({
                left: cx - iconW / 2,
                top: cy - iconH / 2,
                width: iconW,
                height: iconH,
                rx: Math.round(6 * scaleFactor),
                ry: Math.round(6 * scaleFactor),
                fill: 'rgba(255,255,255,0.9)',
                stroke: theme.primary,
                strokeWidth: Math.max(1.5, Math.round(1.8 * scaleFactor)),
                opacity: 0.7,
                studioRole: `photo_placeholder_icon_${index}`,
            })
        );
        addObj(
            new Circle({
                left: cx - Math.round(iconH * 0.24),
                top: cy - Math.round(iconH * 0.24),
                radius: Math.round(iconH * 0.24),
                fill: 'transparent',
                stroke: theme.primary,
                strokeWidth: Math.max(1.5, Math.round(1.8 * scaleFactor)),
                opacity: 0.7,
                studioRole: `photo_placeholder_lens_${index}`,
            })
        );

        const fontSize = Math.round(Math.min(20 * scaleFactor, Math.max(13 * scaleFactor, width * 0.065)));
        addObj(
            new FabricText(label, {
                left: cx,
                top: cy + iconH / 2 + Math.round(10 * scaleFactor),
                originX: 'center',
                originY: 'top',
                fontFamily: 'Prompt',
                fontSize,
                fontWeight: '600',
                fill: '#475569',
                studioRole: `photo_placeholder_label_${index}`,
            })
        );
    }
}

/**
 * Draw the Multi-Photo Activity Grid (1, 2, 3, 4, 6, or 8 photos).
 */
async function drawPhotoCollageBlock(canvas, { left, top, width, height, photoCount, photos, photoPositions = [], isLandscape, theme, scaleFactor, isLocked }) {
    const count = PHOTO_COUNT_OPTIONS.includes(photoCount) ? photoCount : 4;
    const photoGap = Math.round((count >= 6 ? 10 : 12) * scaleFactor);
    const radius = Math.round(14 * scaleFactor);
    const slots = [];

    if (count === 1) {
        slots.push({ left, top, width, height, label: 'รูปภาพหลัก' });
    } else if (count === 2) {
        const colW = Math.floor((width - photoGap) / 2);
        const lastW = width - colW - photoGap;
        slots.push(
            { left, top, width: colW, height, label: 'รูปที่ 1' },
            { left: left + colW + photoGap, top, width: lastW, height, label: 'รูปที่ 2' }
        );
    } else if (count === 3) {
        if (isLandscape) {
            // 3 equal across on 16:9
            const colW = Math.floor((width - photoGap * 2) / 3);
            const lastW = width - colW * 2 - photoGap * 2;
            slots.push(
                { left, top, width: colW, height, label: 'รูปที่ 1 (หลัก)' },
                { left: left + colW + photoGap, top, width: colW, height, label: 'รูปที่ 2' },
                { left: left + (colW + photoGap) * 2, top, width: lastW, height, label: 'รูปที่ 3' }
            );
        } else {
            // 1 Large Left + 2 Stacked Right
            const leftW = Math.round((width - photoGap) * 0.58);
            const rightW = width - photoGap - leftW;
            const halfH = Math.floor((height - photoGap) / 2);
            const botH = height - photoGap - halfH;
            slots.push(
                { left, top, width: leftW, height, label: 'รูปที่ 1 (หลัก)' },
                { left: left + leftW + photoGap, top, width: rightW, height: halfH, label: 'รูปที่ 2' },
                { left: left + leftW + photoGap, top: top + halfH + photoGap, width: rightW, height: botH, label: 'รูปที่ 3' }
            );
        }
    } else if (count === 4) {
        if (isLandscape) {
            // 4 across on 16:9
            const colW = Math.floor((width - photoGap * 3) / 4);
            const lastW = width - colW * 3 - photoGap * 3;
            for (let c = 0; c < 4; c++) {
                slots.push({
                    left: left + c * (colW + photoGap),
                    top,
                    width: c === 3 ? lastW : colW,
                    height,
                    label: c === 0 ? 'รูปที่ 1 (หลัก)' : `รูปที่ ${c + 1}`,
                });
            }
        } else {
            // 2x2 Grid
            const cellW = Math.floor((width - photoGap) / 2);
            const lastW = width - cellW - photoGap;
            const cellH = Math.floor((height - photoGap) / 2);
            const lastH = height - cellH - photoGap;
            slots.push(
                { left, top, width: cellW, height: cellH, label: 'รูปที่ 1 (หลัก)' },
                { left: left + cellW + photoGap, top, width: lastW, height: cellH, label: 'รูปที่ 2' },
                { left, top: top + cellH + photoGap, width: cellW, height: lastH, label: 'รูปที่ 3' },
                { left: left + cellW + photoGap, top: top + cellH + photoGap, width: lastW, height: lastH, label: 'รูปที่ 4' }
            );
        }
    } else if (count === 6) {
        // 3x2 Grid
        const cols = 3;
        const rows = 2;
        const cellW = Math.floor((width - photoGap * (cols - 1)) / cols);
        const lastW = width - cellW * (cols - 1) - photoGap * (cols - 1);
        const cellH = Math.floor((height - photoGap * (rows - 1)) / rows);
        const lastH = height - cellH * (rows - 1) - photoGap * (rows - 1);

        let idx = 1;
        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                slots.push({
                    left: left + c * (cellW + photoGap),
                    top: top + r * (cellH + photoGap),
                    width: c === cols - 1 ? lastW : cellW,
                    height: r === rows - 1 ? lastH : cellH,
                    label: `รูปที่ ${idx}`,
                });
                idx += 1;
            }
        }
    } else {
        // 8 photos: 4x2 Grid (Classic MOPH Newsletter)
        const cols = 4;
        const rows = 2;
        const cellW = Math.floor((width - photoGap * (cols - 1)) / cols);
        const lastW = width - cellW * (cols - 1) - photoGap * (cols - 1);
        const cellH = Math.floor((height - photoGap * (rows - 1)) / rows);
        const lastH = height - cellH * (rows - 1) - photoGap * (rows - 1);

        let idx = 1;
        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                slots.push({
                    left: left + c * (cellW + photoGap),
                    top: top + r * (cellH + photoGap),
                    width: c === cols - 1 ? lastW : cellW,
                    height: r === rows - 1 ? lastH : cellH,
                    label: `รูปที่ ${idx}`,
                });
                idx += 1;
            }
        }
    }

    for (let i = 0; i < slots.length; i++) {
        await drawPhotoSlot(canvas, {
            ...slots[i],
            radius,
            imageUrl: photos?.[i] || '',
            photoPos: photoPositions?.[i] || { x: 0, y: 0, zoom: 100 },
            theme,
            scaleFactor,
            isLocked,
            index: i + 1,
        });
    }
}

/**
 * Draw Top-Right Circular Gold Ornate Director Frame + Angled Trapezoid Nameplate inside Header Banner.
 */
async function drawHeaderDirectorBadge(
    canvas,
    { dirCx, headerH, dirZoneW, content, directorPhotoUrl, directorPhotoPos = { x: 0, y: 12, zoom: 100 }, theme, scaleFactor, isLocked }
) {
    const addObj = (obj) => {
        obj.set({ isTemplateBlock: true });
        styleControl(obj, isLocked);
        canvas.add(obj);
        return obj;
    };

    // Circular gold frame geometry
    const goldOuterR = Math.round(headerH * 0.34);
    const dirCy = Math.round(headerH * 0.055) + goldOuterR;

    // 1. Outer Dark Gold Ring (#B45309) with shadow
    addObj(
        new Circle({
            left: dirCx - goldOuterR,
            top: dirCy - goldOuterR,
            radius: goldOuterR,
            fill: '#B45309',
            shadow: new Shadow({
                color: 'rgba(15, 23, 42, 0.32)',
                blur: Math.round(14 * scaleFactor),
                offsetX: 0,
                offsetY: Math.round(4 * scaleFactor),
            }),
            studioRole: 'director_gold_outer',
        })
    );

    // 2. Mid Bright Gold Ring (#FDE047)
    const brightGoldR = goldOuterR - Math.max(3, Math.round(4.5 * scaleFactor));
    addObj(
        new Circle({
            left: dirCx - brightGoldR,
            top: dirCy - brightGoldR,
            radius: brightGoldR,
            fill: '#FDE047',
            studioRole: 'director_gold_mid',
        })
    );

    // 3. Inner Deep Gold Ring (#92400E)
    const deepGoldR = brightGoldR - Math.max(3, Math.round(4.5 * scaleFactor));
    addObj(
        new Circle({
            left: dirCx - deepGoldR,
            top: dirCy - deepGoldR,
            radius: deepGoldR,
            fill: '#92400E',
            studioRole: 'director_gold_inner',
        })
    );

    // 4. White Inner Border Ring (#FFFFFF)
    const whiteRingR = deepGoldR - Math.max(2, Math.round(3 * scaleFactor));
    addObj(
        new Circle({
            left: dirCx - whiteRingR,
            top: dirCy - whiteRingR,
            radius: whiteRingR,
            fill: '#FFFFFF',
            studioRole: 'director_white_ring',
        })
    );

    // 5. Portrait Image or Executive Silhouette inside circular clip
    const avatarR = whiteRingR - Math.max(2, Math.round(3 * scaleFactor));
    const portraitImg = directorPhotoUrl ? await loadFabricImageSafe(directorPhotoUrl) : null;

    if (portraitImg) {
        const diameter = avatarR * 2;
        const baseCoverScale = Math.max(diameter / (portraitImg.width || 1), diameter / (portraitImg.height || 1));
        const zoomFactor = Math.max(0.7, Math.min(2.2, (directorPhotoPos?.zoom ?? 100) / 100));
        const finalScale = baseCoverScale * zoomFactor;
        const offsetX = ((directorPhotoPos?.x ?? 0) / 100) * diameter;
        const offsetY = ((directorPhotoPos?.y ?? 12) / 100) * diameter;
        portraitImg.set({
            left: dirCx + offsetX,
            top: dirCy + offsetY,
            originX: 'center',
            originY: 'center',
            scaleX: finalScale,
            scaleY: finalScale,
            clipPath: new Circle({
                left: dirCx - avatarR,
                top: dirCy - avatarR,
                radius: avatarR,
                absolutePositioned: true,
            }),
            studioRole: 'director_photo',
            _dirBaseCx: dirCx,
            _dirBaseCy: dirCy,
            _dirBaseScale: baseCoverScale,
            _dirDiameter: diameter,
        });
        applyPhotoImageFilters(portraitImg, directorPhotoPos);
        addObj(portraitImg);
    } else {
        addObj(
            new Circle({
                left: dirCx - avatarR,
                top: dirCy - avatarR,
                radius: avatarR,
                fill: theme.directorBg,
                studioRole: 'director_placeholder_bg',
            })
        );
        const headR = Math.round(avatarR * 0.28);
        addObj(
            new Circle({
                left: dirCx - headR,
                top: dirCy - Math.round(avatarR * 0.44),
                radius: headR,
                fill: theme.primary,
                opacity: 0.35,
                studioRole: 'director_placeholder_head',
            })
        );
        addObj(
            new Ellipse({
                left: dirCx - Math.round(avatarR * 0.56),
                top: dirCy + Math.round(avatarR * 0.14),
                rx: Math.round(avatarR * 0.56),
                ry: Math.round(avatarR * 0.38),
                fill: theme.primary,
                opacity: 0.28,
                clipPath: new Circle({
                    left: dirCx - avatarR,
                    top: dirCy - avatarR,
                    radius: avatarR,
                    absolutePositioned: true,
                }),
                studioRole: 'director_placeholder_body',
            })
        );
        addObj(
            new FabricText('รูป ผอ.', {
                left: dirCx,
                top: dirCy + Math.round(avatarR * 0.45),
                originX: 'center',
                originY: 'center',
                fontFamily: 'Prompt',
                fontSize: Math.round(14 * scaleFactor),
                fontWeight: '600',
                fill: theme.primary,
                opacity: 0.85,
                studioRole: 'director_placeholder_text',
            })
        );
    }

    // 6. Angled Trapezoid Nameplate directly below the circular gold frame
    const plateW = Math.round(Math.max(goldOuterR * 2.55, dirZoneW * 0.96));
    const plateH = Math.round(headerH * 0.295);
    const plateTop = Math.min(
        headerH - plateH - Math.round(6 * scaleFactor),
        dirCy + goldOuterR - Math.round(14 * scaleFactor)
    );
    const plateLeft = dirCx - plateW / 2;
    const trapInset = Math.round(14 * scaleFactor);

    addObj(
        new Polygon(
            [
                { x: trapInset, y: 0 },
                { x: plateW - trapInset, y: 0 },
                { x: plateW, y: plateH },
                { x: 0, y: plateH },
            ],
            {
                left: plateLeft,
                top: plateTop,
                fill: theme.primary,
                shadow: new Shadow({
                    color: 'rgba(15, 23, 42, 0.3)',
                    blur: Math.round(10 * scaleFactor),
                    offsetX: 0,
                    offsetY: Math.round(3 * scaleFactor),
                }),
                studioRole: 'director_nameplate_bg',
            }
        )
    );

    // Thin bright lime/gold top edge on trapezoid
    const edgeH = Math.max(3, Math.round(4.5 * scaleFactor));
    const edgeInset = Math.round(trapInset * (1 - edgeH / plateH));
    addObj(
        new Polygon(
            [
                { x: trapInset, y: 0 },
                { x: plateW - trapInset, y: 0 },
                { x: plateW - edgeInset, y: edgeH },
                { x: edgeInset, y: edgeH },
            ],
            {
                left: plateLeft,
                top: plateTop,
                fill: theme.secondary,
                studioRole: 'director_nameplate_accent',
            }
        )
    );

    // Director Name (bold white) + Title (smaller light text) centered inside nameplate
    const innerW = Math.max(90, plateW - trapInset * 2 - Math.round(10 * scaleFactor));
    let nameFontSize = Math.round(Math.min(20 * scaleFactor, plateH * 0.27));
    const minNameSize = Math.round(12 * scaleFactor);
    const dirNameStr = (content?.director_name || 'นพ.สมชาย ใจดี').trim();

    const dirNameObj = new Textbox(dirNameStr, {
        left: dirCx - innerW / 2,
        top: plateTop + edgeH + Math.round(6 * scaleFactor),
        width: innerW,
        fontFamily: 'Prompt',
        fontSize: nameFontSize,
        fontWeight: '700',
        fill: '#FFFFFF',
        textAlign: 'center',
        lineHeight: 1.12,
        splitByGrapheme: true,
        studioRole: 'director_name',
    });
    while (dirNameObj.textLines && dirNameObj.textLines.length > 1 && nameFontSize > minNameSize) {
        nameFontSize -= 1;
        dirNameObj.set({ fontSize: nameFontSize });
        dirNameObj.initDimensions();
    }
    addObj(dirNameObj);

    let titleFontSize = Math.round(Math.min(14.5 * scaleFactor, plateH * 0.2));
    const minTitleSize = Math.round(10 * scaleFactor);
    const dirTitleStr = (content?.director_title || 'ผู้อำนวยการโรงพยาบาลแม่วงก์').trim();
    const titleW = Math.max(90, plateW - Math.round(16 * scaleFactor));

    const dirTitleObj = new Textbox(dirTitleStr, {
        left: dirCx - titleW / 2,
        top: dirNameObj.top + Math.round(dirNameObj.height + 3 * scaleFactor),
        width: titleW,
        fontFamily: 'Sarabun',
        fontSize: titleFontSize,
        fontWeight: '500',
        fill: '#E2E8F0',
        textAlign: 'center',
        lineHeight: 1.15,
        splitByGrapheme: true,
        studioRole: 'director_title',
    });
    while (dirTitleObj.textLines && dirTitleObj.textLines.length > 1 && titleFontSize > minTitleSize) {
        titleFontSize -= 1;
        dirTitleObj.set({ fontSize: titleFontSize });
        dirTitleObj.initDimensions();
    }
    addObj(dirTitleObj);

    return { plateLeft, plateW };
}

/**
 * Build & render the complete 6-Block Classic Thai MOPH Newsletter Layout for Mae Wong Hospital.
 */
export async function renderTemplateLayout(
    canvas,
    {
        template,
        aspectRatio = '4:5',
        content = {},
        branding = {},
        photos = ['', '', '', '', '', '', '', ''],
        photoPositions = [],
        photoCount = 4,
        showDirector = true,
        directorPhotoUrl = '',
        directorPhotoPos = { x: 0, y: 12, zoom: 100 },
        isLocked = false,
    }
) {
    const { width, height } = getDimensionsForRatio(aspectRatio);
    const isLandscape = width > height;
    const isTall = height / width >= 1.35; // A4
    const isSquare = width === height; // 1:1

    const templateKey = getTemplateKey(template);
    const theme = getTemplateTheme(template);
    const scaleFactor = Math.min(width, height) / 1080;

    canvas.clear();
    canvas.setDimensions({ width, height });
    canvas.backgroundColor = '#FFFFFF';
    canvas.selection = !isLocked;

    const addObj = (obj, forceLock = false) => {
        obj.set({ isTemplateBlock: true });
        styleControl(obj, forceLock ? true : isLocked);
        canvas.add(obj);
        return obj;
    };

    // =========================================================================
    // CANVAS DECORATIVE BACKGROUND (newsletter-bg.jpg)
    // =========================================================================
    const bgImg = await loadFabricImageSafe(appUrl(NEWSLETTER_BG_URL));
    if (bgImg) {
        const bgScale = Math.max(width / (bgImg.width || 1), height / (bgImg.height || 1));
        bgImg.set({
            left: width / 2,
            top: height / 2,
            originX: 'center',
            originY: 'center',
            scaleX: bgScale,
            scaleY: bgScale,
            clipPath: new Rect({
                left: 0,
                top: 0,
                width,
                height,
                absolutePositioned: true,
            }),
            studioRole: 'newsletter_bg',
        });
        addObj(bgImg, true);
    }

    const padX = Math.round((isLandscape ? 52 : 38) * scaleFactor);
    const headerH = Math.round(height * (isLandscape ? 0.215 : isSquare ? 0.215 : isTall ? 0.20 : 0.21));
    const footerH = Math.round((isLandscape ? 82 : isSquare ? 82 : isTall ? 108 : 94) * scaleFactor);

    // =========================================================================
    // BLOCK 1 — OFFICIAL MOPH NEWSLETTER HEADER BANNER (~21% height)
    // =========================================================================
    addObj(
        new Rect({
            left: 0,
            top: 0,
            width,
            height: headerH,
            fill: theme.primary,
            studioRole: 'header_bg_fallback',
        })
    );

    const bannerImg = await loadFabricImageSafe(theme.bannerImage);
    if (bannerImg) {
        const bannerScale = Math.max(width / (bannerImg.width || 1), headerH / (bannerImg.height || 1));
        bannerImg.set({
            left: width / 2,
            top: headerH / 2,
            originX: 'center',
            originY: 'center',
            scaleX: bannerScale,
            scaleY: bannerScale,
            clipPath: new Rect({
                left: 0,
                top: 0,
                width,
                height: headerH,
                absolutePositioned: true,
            }),
            studioRole: 'header_banner_img',
        });
        addObj(bannerImg);
    }

    // Crisp bottom accent line under header banner
    const headerLineH = Math.max(3, Math.round(4 * scaleFactor));
    addObj(
        new Rect({
            left: 0,
            top: headerH - headerLineH,
            width,
            height: headerLineH,
            fill: theme.secondary,
            studioRole: 'header_accent',
        })
    );

    // --- Right Seal / Logo (Circular Double-Ring White + Dark-Green Emblem) ---
    const sealD = Math.round(headerH * 0.62);
    const sealR = sealD / 2;
    const sealCx = width - padX - sealR - Math.round(6 * scaleFactor);
    const sealCy = Math.round(headerH * 0.50);

    const outerWhiteR = sealR + Math.round(5 * scaleFactor);
    addObj(
        new Circle({
            left: sealCx - outerWhiteR,
            top: sealCy - outerWhiteR,
            radius: outerWhiteR,
            fill: '#FFFFFF',
            shadow: new Shadow({
                color: 'rgba(15, 23, 42, 0.25)',
                blur: Math.round(12 * scaleFactor),
                offsetX: 0,
                offsetY: Math.round(3 * scaleFactor),
            }),
            studioRole: 'hospital_logo_outer',
        })
    );

    addObj(
        new Circle({
            left: sealCx - sealR,
            top: sealCy - sealR,
            radius: sealR,
            fill: '#FFFFFF',
            stroke: theme.primary,
            strokeWidth: Math.max(3, Math.round(4.5 * scaleFactor)),
            studioRole: 'hospital_logo_ring',
        })
    );

    const logoImg = branding?.hospital_logo_url ? await loadFabricImageSafe(branding.hospital_logo_url) : null;
    if (logoImg) {
        const innerR = sealR - Math.round(7 * scaleFactor);
        const innerD = innerR * 2;
        const logoScale = Math.min(innerD / (logoImg.width || 1), innerD / (logoImg.height || 1));
        logoImg.set({
            left: sealCx,
            top: sealCy,
            originX: 'center',
            originY: 'center',
            scaleX: logoScale,
            scaleY: logoScale,
            clipPath: new Circle({
                left: sealCx - innerR,
                top: sealCy - innerR,
                radius: innerR,
                absolutePositioned: true,
            }),
            studioRole: 'hospital_logo',
        });
        addObj(logoImg);
    } else {
        // Crisp MOPH-inspired medical emblem circle
        const innerCircleR = sealR - Math.round(10 * scaleFactor);
        addObj(
            new Circle({
                left: sealCx - innerCircleR,
                top: sealCy - innerCircleR,
                radius: innerCircleR,
                fill: theme.accent,
                stroke: theme.goldAccent,
                strokeWidth: Math.max(1.5, Math.round(2 * scaleFactor)),
                studioRole: 'hospital_emblem_inner',
            })
        );
        const crossArm = Math.round(innerCircleR * 1.05);
        const crossThick = Math.round(innerCircleR * 0.36);
        addObj(
            new Rect({
                left: sealCx - crossThick / 2,
                top: sealCy - crossArm / 2,
                width: crossThick,
                height: crossArm,
                rx: Math.round(4 * scaleFactor),
                ry: Math.round(4 * scaleFactor),
                fill: theme.primary,
                studioRole: 'hospital_emblem_cross_v',
            })
        );
        addObj(
            new Rect({
                left: sealCx - crossArm / 2,
                top: sealCy - crossThick / 2,
                width: crossArm,
                height: crossThick,
                rx: Math.round(4 * scaleFactor),
                ry: Math.round(4 * scaleFactor),
                fill: theme.primary,
                studioRole: 'hospital_emblem_cross_h',
            })
        );
    }

    // --- Left Circular Gold Ornate Director Frame + Angled Nameplate ---
    let leftSafeEdge = padX;
    if (showDirector) {
        const dirZoneW = Math.round(Math.min(width * (isLandscape ? 0.21 : 0.28), headerH * 1.08));
        const dirCx = padX + dirZoneW / 2;
        const { plateLeft, plateW } = await drawHeaderDirectorBadge(canvas, {
            dirCx,
            headerH,
            dirZoneW,
            content,
            directorPhotoUrl,
            directorPhotoPos,
            theme,
            scaleFactor,
            isLocked,
        });
        leftSafeEdge = plateLeft + plateW + Math.round(14 * scaleFactor);
    }

    // --- Center Title & Angled Parallelogram Ribbon ---
    const rightSafeEdge = sealCx - outerWhiteR - Math.round(16 * scaleFactor);
    const centerZoneW = Math.max(220, rightSafeEdge - leftSafeEdge);
    const centerCx = leftSafeEdge + centerZoneW / 2;

    // Top line: Hospital Name in bold dark theme color with thick crisp white outline
    const hospNameStr = (branding?.hospital_name || 'โรงพยาบาลแม่วงก์').trim();
    let hospFontSize = Math.round(Math.min(headerH * 0.245, 64 * scaleFactor));
    const minHospFontSize = Math.round(26 * scaleFactor);
    const hospStrokeW = Math.max(6, Math.round(9 * scaleFactor));

    const hospNameObj = new FabricText(hospNameStr, {
        left: centerCx,
        top: Math.round(headerH * 0.30),
        originX: 'center',
        originY: 'center',
        fontFamily: 'Prompt',
        fontSize: hospFontSize,
        fontWeight: '800',
        fill: theme.primary,
        stroke: '#FFFFFF',
        strokeWidth: hospStrokeW,
        paintFirst: 'stroke',
        strokeLineJoin: 'round',
        shadow: new Shadow({
            color: 'rgba(15, 23, 42, 0.22)',
            blur: Math.round(10 * scaleFactor),
            offsetX: 0,
            offsetY: Math.round(3 * scaleFactor),
        }),
        studioRole: 'hospital_name',
    });
    while (hospNameObj.width > centerZoneW - Math.round(12 * scaleFactor) && hospFontSize > minHospFontSize) {
        hospFontSize -= 2;
        hospNameObj.set({ fontSize: hospFontSize });
    }
    addObj(hospNameObj);

    // Second line: Angled diagonal parallelogram ribbon (Polygon) + Bold White Ribbon Title
    const ribbonLabel = (content?.badge || theme.badge || 'จดหมายข่าวประชาสัมพันธ์').trim();
    const ribbonSkew = Math.round(20 * scaleFactor);
    const ribbonH = Math.round(headerH * 0.235);
    const ribbonTop = Math.round(headerH * 0.545);

    let ribbonFontSize = Math.round(Math.min(ribbonH * 0.48, 30 * scaleFactor));
    const minRibbonFontSize = Math.round(15 * scaleFactor);
    const ribbonTextObj = new FabricText(ribbonLabel, {
        originX: 'center',
        originY: 'center',
        fontFamily: 'Prompt',
        fontSize: ribbonFontSize,
        fontWeight: '700',
        fill: '#FFFFFF',
        studioRole: 'badge_text',
    });
    const maxRibbonTextW = centerZoneW - ribbonSkew * 2 - Math.round(36 * scaleFactor);
    while (ribbonTextObj.width > maxRibbonTextW && ribbonFontSize > minRibbonFontSize) {
        ribbonFontSize -= 1;
        ribbonTextObj.set({ fontSize: ribbonFontSize });
    }

    const ribbonW = Math.min(
        centerZoneW,
        Math.max(Math.round(centerZoneW * 0.76), Math.round(ribbonTextObj.width + ribbonSkew * 2 + 44 * scaleFactor))
    );
    const ribbonLeft = Math.round(centerCx - ribbonW / 2);

    addObj(
        new Polygon(
            [
                { x: ribbonSkew, y: 0 },
                { x: ribbonW, y: 0 },
                { x: ribbonW - ribbonSkew, y: ribbonH },
                { x: 0, y: ribbonH },
            ],
            {
                left: ribbonLeft,
                top: ribbonTop,
                fill: theme.ribbonColor,
                shadow: new Shadow({
                    color: 'rgba(15, 23, 42, 0.28)',
                    blur: Math.round(12 * scaleFactor),
                    offsetX: 0,
                    offsetY: Math.round(4 * scaleFactor),
                }),
                studioRole: 'badge_bg',
            }
        )
    );

    ribbonTextObj.set({
        left: centerCx,
        top: ribbonTop + ribbonH / 2,
    });
    addObj(ribbonTextObj);

    // =========================================================================
    // MIDDLE WORKSPACE GEOMETRY (BLOCKS 2, 3, 4, 5)
    // =========================================================================
    const gapY = Math.round((isSquare ? 14 : 18) * scaleFactor);
    const contentTop = headerH + gapY;
    const footerTop = height - footerH;
    const availW = width - padX * 2;
    const availH = footerTop - contentTop - gapY;

    // =========================================================================
    // BLOCK 2 — MULTI-PHOTO ACTIVITY GRID (3, 4, 6, or 8 Photos)
    // =========================================================================
    const photoRatioH = isLandscape
        ? photoCount >= 6
            ? 0.45
            : 0.40
        : isSquare
            ? photoCount >= 6
                ? 0.41
                : 0.39
            : isTall
                ? photoCount >= 6
                    ? 0.43
                    : 0.40
                : photoCount >= 6
                    ? 0.43
                    : 0.40;
    const photoBlockH = Math.round(availH * photoRatioH);

    await drawPhotoCollageBlock(canvas, {
        left: padX,
        top: contentTop,
        width: availW,
        height: photoBlockH,
        photoCount,
        photos,
        photoPositions,
        isLandscape,
        theme,
        scaleFactor,
        isLocked,
    });

    // =========================================================================
    // BLOCK 3 — DEPARTMENT PILL + DATE ROW
    // =========================================================================
    const metaTop = contentTop + photoBlockH + Math.round((isSquare ? 14 : 18) * scaleFactor);
    const deptTextStr = (content?.department_badge || branding?.hospital_name || 'โรงพยาบาลแม่วงก์').trim();
    const deptFontSize = Math.round((isSquare ? 18 : 20) * scaleFactor);
    const deptTextObj = new FabricText(deptTextStr, {
        fontFamily: 'Prompt',
        fontSize: deptFontSize,
        fontWeight: '600',
        fill: '#FFFFFF',
        originX: 'center',
        originY: 'center',
        studioRole: 'department_badge',
    });

    const deptPillPadX = Math.round(36 * scaleFactor);
    const deptPillW = Math.max(Math.round(160 * scaleFactor), Math.round(deptTextObj.width + deptPillPadX));
    const deptPillH = Math.round((isSquare ? 36 : 40) * scaleFactor);

    addObj(
        new Rect({
            left: padX,
            top: metaTop,
            width: deptPillW,
            height: deptPillH,
            rx: deptPillH / 2,
            ry: deptPillH / 2,
            fill: theme.primary,
            studioRole: 'department_badge_bg',
        })
    );
    deptTextObj.set({
        left: padX + deptPillW / 2,
        top: metaTop + deptPillH / 2,
    });
    addObj(deptTextObj);

    // Right: Calendar Emoji + Thai Buddhist Era Date
    const dateStr = formatDateWithIcon(content?.publish_date);
    addObj(
        new FabricText(dateStr, {
            left: width - padX,
            top: metaTop + deptPillH / 2,
            originX: 'right',
            originY: 'center',
            fontFamily: 'Prompt',
            fontSize: Math.round((isSquare ? 19 : 21) * scaleFactor),
            fontWeight: '600',
            fill: '#1E293B',
            studioRole: 'publish_date',
        })
    );

    // =========================================================================
    // BLOCK 4 — BOLD HEADLINE + SHORT GOLD ACCENT UNDERLINE
    // =========================================================================
    const headlineTop = metaTop + deptPillH + Math.round((isSquare ? 12 : 16) * scaleFactor);
    const headlineFontSize = Math.round((isLandscape ? 32 : isSquare ? 28 : isTall ? 36 : 32) * scaleFactor);

    const titleObj = addObj(
        new Textbox(content?.title || 'หัวข้อประกาศประชาสัมพันธ์', {
            left: padX,
            top: headlineTop,
            width: availW,
            fontFamily: 'Prompt',
            fontSize: headlineFontSize,
            fontWeight: '700',
            fill: theme.primary,
            lineHeight: 1.22,
            splitByGrapheme: true,
            studioRole: 'title',
        })
    );

    const underlineTop = titleObj.top + Math.round(titleObj.height + 10 * scaleFactor);
    const underlineH = Math.round(6 * scaleFactor);
    addObj(
        new Rect({
            left: padX,
            top: underlineTop,
            width: Math.round(120 * scaleFactor),
            height: underlineH,
            rx: Math.round(3 * scaleFactor),
            ry: Math.round(3 * scaleFactor),
            fill: '#EAB308',
            studioRole: 'headline_underline',
        })
    );

    // =========================================================================
    // BLOCK 5 — EDITORIAL BODY CONTENT (Full-width, clean dark-slate)
    // =========================================================================
    let cursorY = underlineTop + underlineH + Math.round((isSquare ? 12 : 16) * scaleFactor);

    if (templateKey === 'donation' || templateKey === 'recruitment') {
        const hlText = formatHighlightText(templateKey, content);
        const hlFontSize = Math.round((isSquare ? 18 : 20) * scaleFactor);
        const hlPadY = Math.round(10 * scaleFactor);
        const hlPadX = Math.round(18 * scaleFactor);

        const hlObj = new Textbox(hlText, {
            left: padX + hlPadX,
            top: cursorY + hlPadY,
            width: availW - hlPadX - Math.round(14 * scaleFactor),
            fontFamily: 'Prompt',
            fontSize: hlFontSize,
            fontWeight: '600',
            fill: theme.accentText,
            lineHeight: 1.32,
            splitByGrapheme: true,
            studioRole: 'highlight_info',
        });
        const hlBoxH = Math.round(hlObj.height + hlPadY * 2);

        addObj(
            new Rect({
                left: padX,
                top: cursorY,
                width: availW,
                height: hlBoxH,
                rx: Math.round(10 * scaleFactor),
                ry: Math.round(10 * scaleFactor),
                fill: theme.accent,
                studioRole: 'highlight_box_bg',
            })
        );
        addObj(
            new Rect({
                left: padX,
                top: cursorY,
                width: Math.round(6 * scaleFactor),
                height: hlBoxH,
                rx: 3,
                ry: 3,
                fill: theme.ribbonColor,
                studioRole: 'highlight_box_stripe',
            })
        );
        addObj(hlObj);

        cursorY += hlBoxH + Math.round(12 * scaleFactor);
    }

    const bodyFontSize = Math.round((isLandscape ? 23 : isSquare ? 20 : isTall ? 26 : 23) * scaleFactor);
    addObj(
        new Textbox(content?.body_text || '', {
            left: padX,
            top: cursorY,
            width: availW,
            fontFamily: 'Sarabun',
            fontSize: bodyFontSize,
            fontWeight: '400',
            fill: '#1E293B',
            lineHeight: 1.45,
            splitByGrapheme: true,
            studioRole: 'body_text',
        })
    );

    // =========================================================================
    // BLOCK 6 — BOTTOM SIGNATURE FOOTER BAR
    // =========================================================================
    const footerAccentH = Math.round(6 * scaleFactor);
    addObj(
        new Rect({
            left: 0,
            top: footerTop,
            width,
            height: footerH,
            fill: theme.primary,
            studioRole: 'footer_bg',
        })
    );
    addObj(
        new Rect({
            left: 0,
            top: footerTop,
            width,
            height: footerAccentH,
            fill: theme.secondary,
            studioRole: 'footer_accent',
        })
    );

    const footerPadX = Math.round(28 * scaleFactor);
    const footerAvailW = width - footerPadX * 2;
    let footerFontSize = Math.round((isSquare ? 19 : isTall ? 24 : 21) * scaleFactor);
    const minFooterFontSize = Math.round(13 * scaleFactor);

    const footerTextObj = new Textbox(content?.footer_text || buildDefaultFooterText(branding), {
        left: footerPadX,
        top: footerTop + footerAccentH,
        width: footerAvailW,
        fontFamily: 'Prompt',
        fontSize: footerFontSize,
        fontWeight: '700',
        fill: '#FFFFFF',
        textAlign: 'center',
        splitByGrapheme: true,
        studioRole: 'footer_text',
    });

    while (footerTextObj.textLines && footerTextObj.textLines.length > 1 && footerFontSize > minFooterFontSize) {
        footerFontSize -= 1;
        footerTextObj.set({ fontSize: footerFontSize });
        footerTextObj.initDimensions();
    }

    const contactStr = (content?.footer_contact ?? buildDefaultFooterContact(branding)).trim();
    let contactFontSize = Math.round((isSquare ? 15.5 : isTall ? 19 : 17) * scaleFactor);
    const minContactFontSize = Math.round(11 * scaleFactor);

    const footerContactObj = new Textbox(contactStr, {
        left: footerPadX,
        top: footerTop + footerAccentH,
        width: footerAvailW,
        fontFamily: 'Sarabun',
        fontSize: contactFontSize,
        fontWeight: '600',
        fill: '#DCFCE7',
        textAlign: 'center',
        splitByGrapheme: true,
        studioRole: 'footer_contact',
    });

    while (footerContactObj.textLines && footerContactObj.textLines.length > 1 && contactFontSize > minContactFontSize) {
        contactFontSize -= 1;
        footerContactObj.set({ fontSize: contactFontSize });
        footerContactObj.initDimensions();
    }

    const innerFooterH = footerH - footerAccentH;
    const lineGap = Math.round(6 * scaleFactor);
    const totalLinesH = contactStr
        ? footerTextObj.height + lineGap + footerContactObj.height
        : footerTextObj.height;
    const startFooterY = footerTop + footerAccentH + Math.max(Math.round(6 * scaleFactor), Math.round((innerFooterH - totalLinesH) / 2));

    footerTextObj.set({ top: startFooterY });
    addObj(footerTextObj);

    if (contactStr) {
        footerContactObj.set({ top: startFooterY + Math.round(footerTextObj.height) + lineGap });
        addObj(footerContactObj);
    }

    canvas.requestRenderAll();
}

/**
 * Update Director portrait position & zoom inside the circular gold frame in real time.
 */
export function syncDirectorPhotoPosition(canvas, pos = { x: 0, y: 12, zoom: 100 }) {
    if (!canvas) return;
    const target = canvas.getObjects().find((o) => o.studioRole === 'director_photo');
    if (!target || target._dirBaseCx == null) return;

    const zoomFactor = Math.max(0.7, Math.min(2.2, (pos?.zoom ?? 100) / 100));
    const finalScale = target._dirBaseScale * zoomFactor;
    const offsetX = ((pos?.x ?? 0) / 100) * target._dirDiameter;
    const offsetY = ((pos?.y ?? 12) / 100) * target._dirDiameter;

    target.set({
        left: target._dirBaseCx + offsetX,
        top: target._dirBaseCy + offsetY,
        scaleX: finalScale,
        scaleY: finalScale,
    });
    applyPhotoImageFilters(target, pos);
    target.setCoords();
    canvas.requestRenderAll();
}

/**
 * Update an uploaded activity photo's position, zoom, and color filters inside its rounded frame in real time.
 */
export function syncActivityPhotoPosition(canvas, index, pos = { x: 0, y: 0, zoom: 100, brightness: 0, contrast: 0, saturation: 0 }) {
    if (!canvas) return;
    const target = canvas.getObjects().find((o) => o.studioRole === `photo_img_${index + 1}`);
    if (!target || target._slotBaseCx == null) return;

    const zoomFactor = Math.max(0.8, Math.min(2.2, (pos?.zoom ?? 100) / 100));
    const finalScale = target._slotBaseScale * zoomFactor;
    const offsetX = ((pos?.x ?? 0) / 100) * target._slotW;
    const offsetY = ((pos?.y ?? 0) / 100) * target._slotH;

    target.set({
        left: target._slotBaseCx + offsetX,
        top: target._slotBaseCy + offsetY,
        scaleX: finalScale,
        scaleY: finalScale,
    });
    applyPhotoImageFilters(target, pos);
    target.setCoords();
    canvas.requestRenderAll();
}

/**
 * Reflow vertical editorial stack (underline -> highlight strip -> body) to guarantee zero overlap.
 */
function reflowEditorialStack(canvas) {
    const objs = canvas.getObjects();
    const scaleFactor = Math.min(canvas.getWidth(), canvas.getHeight()) / 1080;

    const titleObj = objs.find((o) => o.studioRole === 'title');
    const underlineObj = objs.find((o) => o.studioRole === 'headline_underline');
    const hlBg = objs.find((o) => o.studioRole === 'highlight_box_bg');
    const hlStripe = objs.find((o) => o.studioRole === 'highlight_box_stripe');
    const hlInfo = objs.find((o) => o.studioRole === 'highlight_info');
    const bodyObj = objs.find((o) => o.studioRole === 'body_text');

    if (!titleObj) return;
    titleObj.initDimensions();

    let cursorY = titleObj.top + Math.round(titleObj.height + 10 * scaleFactor);

    if (underlineObj) {
        underlineObj.set({ top: cursorY });
        cursorY += Math.round(underlineObj.height + 14 * scaleFactor);
    }

    if (hlInfo && hlBg) {
        hlInfo.initDimensions();
        const padY = Math.round(10 * scaleFactor);
        const boxH = Math.round(hlInfo.height + padY * 2);
        hlBg.set({ top: cursorY, height: boxH });
        if (hlStripe) {
            hlStripe.set({ top: cursorY, height: boxH });
        }
        hlInfo.set({ top: cursorY + padY });
        cursorY += boxH + Math.round(12 * scaleFactor);
    }

    if (bodyObj) {
        bodyObj.set({ top: cursorY });
    }
}

/**
 * Update a tagged template text object in real time from the LeftPanel form.
 */
export function syncRoleText(canvas, role, value) {
    if (!canvas) return;
    const objs = canvas.getObjects();
    const target = objs.find((o) => o.studioRole === role);
    if (!target) return;

    const scaleFactor = Math.min(canvas.getWidth(), canvas.getHeight()) / 1080;

    if (role === 'issue_number') {
        target.set('text', formatIssueLabel(value));
    } else if (role === 'publish_date') {
        target.set('text', formatDateWithIcon(value));
    } else {
        target.set('text', value || '');
    }

    // Resize left department pill dynamically
    if (role === 'department_badge') {
        const bg = objs.find((o) => o.studioRole === 'department_badge_bg');
        if (bg) {
            const padX = Math.round(36 * scaleFactor);
            const newW = Math.max(Math.round(140 * scaleFactor), Math.round(target.width + padX));
            const visible = Boolean((value || '').trim());
            bg.set({ width: newW, visible });
            target.set({ left: bg.left + newW / 2, visible });
        }
    }

    // Reflow editorial stack if headline or highlight text changes
    if (role === 'title' || role === 'highlight_info') {
        reflowEditorialStack(canvas);
    }

    canvas.requestRenderAll();
}

/**
 * Add a new freeform editable Thai textbox onto the canvas center.
 */
export function addFreeformText(canvas, text = 'ข้อความเพิ่มเติม') {
    const w = canvas.getWidth();
    const h = canvas.getHeight();
    const scale = Math.min(w, h) / 1080;

    const tb = styleControl(
        new Textbox(text, {
            left: Math.round(w * 0.25),
            top: Math.round(h * 0.45),
            width: Math.round(w * 0.5),
            fontFamily: 'Prompt',
            fontSize: Math.round(42 * scale),
            fontWeight: '600',
            fill: '#14532D',
            textAlign: 'center',
            splitByGrapheme: true,
            studioRole: 'freeform_text',
        }),
        false
    );

    canvas.add(tb);
    canvas.setActiveObject(tb);
    canvas.requestRenderAll();
    return tb;
}

/**
 * Add a freeform shape or badge onto the canvas.
 */
export function addFreeformShape(canvas, shapeType = 'rect', fillColor = '#14532D') {
    const w = canvas.getWidth();
    const h = canvas.getHeight();
    const scale = Math.min(w, h) / 1080;
    let obj;

    if (shapeType === 'circle') {
        obj = new Circle({
            left: Math.round(w * 0.4),
            top: Math.round(h * 0.4),
            radius: Math.round(90 * scale),
            fill: fillColor,
            opacity: 0.9,
            studioRole: 'freeform_shape',
        });
    } else if (shapeType === 'pill') {
        obj = new Rect({
            left: Math.round(w * 0.32),
            top: Math.round(h * 0.42),
            width: Math.round(320 * scale),
            height: Math.round(72 * scale),
            rx: Math.round(36 * scale),
            ry: Math.round(36 * scale),
            fill: fillColor,
            studioRole: 'freeform_shape',
        });
    } else if (shapeType === 'line') {
        obj = new Line([0, 0, Math.round(420 * scale), 0], {
            left: Math.round(w * 0.3),
            top: Math.round(h * 0.5),
            stroke: fillColor,
            strokeWidth: Math.round(6 * scale),
            studioRole: 'freeform_shape',
        });
    } else {
        obj = new Rect({
            left: Math.round(w * 0.32),
            top: Math.round(h * 0.38),
            width: Math.round(360 * scale),
            height: Math.round(200 * scale),
            rx: Math.round(18 * scale),
            ry: Math.round(18 * scale),
            fill: fillColor,
            opacity: 0.9,
            studioRole: 'freeform_shape',
        });
    }

    styleControl(obj, false);
    canvas.add(obj);
    canvas.setActiveObject(obj);
    canvas.requestRenderAll();
    return obj;
}

/**
 * Add an extra freeform photo/sticker image onto the canvas.
 */
export async function addFreeformImage(canvas, dataUrl) {
    const img = await loadFabricImageSafe(dataUrl);
    if (!img) return null;

    const w = canvas.getWidth();
    const h = canvas.getHeight();
    const maxW = w * 0.45;
    const maxH = h * 0.45;
    const scale = Math.min(maxW / (img.width || 1), maxH / (img.height || 1), 1);

    img.set({
        left: Math.round((w - (img.width || 1) * scale) / 2),
        top: Math.round((h - (img.height || 1) * scale) / 2),
        scaleX: scale,
        scaleY: scale,
        studioRole: 'freeform_image',
    });
    styleControl(img, false);
    canvas.add(img);
    canvas.setActiveObject(img);
    canvas.requestRenderAll();
    return img;
}

/**
 * Serialize canvas state for Undo/Redo and backend persistence.
 */
export function serializeCanvas(canvas) {
    return JSON.stringify(canvas.toObject(CUSTOM_PROPS));
}

/**
 * Restore canvas state from serialized JSON string (Fabric v6 async loadFromJSON).
 */
export async function restoreCanvas(canvas, jsonStr, isLocked = false) {
    if (!jsonStr) return;
    await canvas.loadFromJSON(jsonStr);
    canvas.selection = !isLocked;
    canvas.getObjects().forEach((obj) => {
        if (obj.studioRole === 'newsletter_bg') {
            styleControl(obj, true);
        } else {
            styleControl(obj, isLocked);
        }
    });
    canvas.requestRenderAll();
}

/**
 * Export full-resolution PNG or JPEG data URL with all selection handles hidden.
 */
export function exportCanvasImage(canvas, format = 'png', quality = 0.94) {
    canvas.discardActiveObject();
    canvas.renderAll();

    const dataUrl = canvas.toDataURL({
        format: format === 'jpeg' ? 'jpeg' : 'png',
        quality,
        multiplier: 1,
    });

    return {
        dataUrl,
        width: canvas.getWidth(),
        height: canvas.getHeight(),
    };
}
