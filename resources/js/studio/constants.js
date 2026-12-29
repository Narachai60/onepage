export const ASPECT_RATIOS = [
    {
        key: '4:5',
        label: '4:5',
        desc: 'แนะนำ (Social)',
        recommended: true,
        width: 1080,
        height: 1350,
    },
    {
        key: 'A4',
        label: 'A4',
        desc: 'โปสเตอร์ A4',
        width: 1240,
        height: 1754,
    },
    {
        key: '1:1',
        label: '1:1',
        desc: 'สี่เหลี่ยมจัตุรัส',
        width: 1080,
        height: 1080,
    },
    {
        key: '16:9',
        label: '16:9',
        desc: 'จอกว้าง / ทีวี',
        width: 1920,
        height: 1080,
    },
];

export const PHOTO_COUNT_OPTIONS = [1, 2, 3, 4, 6, 8];

export const NEWSLETTER_BG_URL = '/images/templates/newsletter-bg.jpg';

export function appUrl(path) {
    if (!path) return path;
    if (/^(https?:|data:|blob:)/i.test(path)) return path;
    const base = (typeof window !== 'undefined' && window.APP_BASE_URL)
        ? String(window.APP_BASE_URL).replace(/\/+$/, '')
        : '';
    return `${base}/${String(path).replace(/^\/+/, '')}`;
}

export const THAI_FONTS = [
    { value: 'Prompt', label: 'Prompt (ทันสมัย/หัวข้อ)' },
    { value: 'Sarabun', label: 'Sarabun (ทางการ/อ่านง่าย)' },
    { value: 'Kanit', label: 'Kanit (โดดเด่น/โปสเตอร์)' },
    { value: 'Noto Sans Thai', label: 'Noto Sans Thai (คลีน/สากล)' },
];

export const THAI_MONTHS = [
    'มกราคม',
    'กุมภาพันธ์',
    'มีนาคม',
    'เมษายน',
    'พฤษภาคม',
    'มิถุนายน',
    'กรกฎาคม',
    'สิงหาคม',
    'กันยายน',
    'ตุลาคม',
    'พฤศจิกายน',
    'ธันวาคม',
];

export function formatThaiDateBE(date = new Date()) {
    const d = date instanceof Date ? date : new Date(date);
    const day = d.getDate();
    const month = THAI_MONTHS[d.getMonth()] || '';
    const yearBE = d.getFullYear() + 543;
    return `${day} ${month} ${yearBE}`;
}

export const TEMPLATE_THEMES = {
    'pr-news': {
        slug: 'pr-news',
        name: 'จดหมายข่าวประชาสัมพันธ์',
        shortLabel: 'ประชาสัมพันธ์',
        category: 'pr',
        badge: 'จดหมายข่าวประชาสัมพันธ์',
        bannerImage: '/images/templates/banner-pr.jpg',
        primary: '#14532D',
        primaryDark: '#0D3B1E',
        ribbonColor: '#4D7C0F',
        secondary: '#84CC16',
        goldAccent: '#EAB308',
        accent: '#ECFCCB',
        accentText: '#365314',
        surface: '#FFFFFF',
        cardBg: '#FFFFFF',
        cardBorder: '#D9F99D',
        directorBorder: '#B45309',
        directorBg: '#F0FDF4',
        defaultPhotoCount: 4,
        defaults: {
            issue_number: '1/2570',
            badge: 'จดหมายข่าวประชาสัมพันธ์',
            department_badge: 'โรงพยาบาลแม่วงก์',
            title: 'โครงการรณรงค์ส่งเสริมสุขภาพและคัดกรองโรคประจำปี 2570',
            subtitle: 'กลุ่มงานเวชกรรมสังคม ร่วมกับทีมสหวิชาชีพโรงพยาบาลแม่วงก์',
            body_text:
                'โรงพยาบาลแม่วงก์ จัดกิจกรรมรณรงค์ส่งเสริมสุขภาพและตรวจคัดกรองโรคเบื้องต้น พร้อมให้คำปรึกษาด้านสุขภาพโดยทีมแพทย์ พยาบาล และสหวิชาชีพ เพื่อยกระดับคุณภาพชีวิตประชาชนในพื้นที่อำเภอแม่วงก์ให้มีสุขภาพดีอย่างยั่งยืน',
            footer_text: '#โรงพยาบาลแม่วงก์  #คนแม่วงก์สุขภาพดี',
        },
    },
    donation: {
        slug: 'donation',
        name: 'จดหมายข่าวขอขอบคุณผู้บริจาค',
        shortLabel: 'บริจาค',
        category: 'donation',
        badge: 'จดหมายข่าวขอขอบคุณผู้บริจาค',
        bannerImage: '/images/templates/banner-donation.jpg',
        primary: '#0F4C5C',
        primaryDark: '#0A3540',
        ribbonColor: '#B45309',
        secondary: '#EAB308',
        goldAccent: '#EAB308',
        accent: '#FEF3C7',
        accentText: '#92400E',
        surface: '#FFFFFF',
        cardBg: '#FFFFFF',
        cardBorder: '#FDE68A',
        directorBorder: '#B45309',
        directorBg: '#FFFBEB',
        defaultPhotoCount: 4,
        defaults: {
            issue_number: '1/2570',
            badge: 'จดหมายข่าวขอขอบคุณผู้บริจาค',
            department_badge: 'โรงพยาบาลแม่วงก์',
            title: 'ขอขอบพระคุณผู้มีจิตศรัทธา ร่วมบริจาคเพื่อพัฒนาโรงพยาบาลแม่วงก์',
            donor_name: 'คุณสมศรี ใจบุญ และครอบครัว',
            donation_item: 'เงินบริจาคจำนวน 100,000 บาท สมทบทุนจัดซื้อเครื่องมือแพทย์',
            subtitle: 'เพื่อสนับสนุนการจัดซื้อครุภัณฑ์ทางการแพทย์สำหรับดูแลผู้ป่วย',
            body_text:
                'โรงพยาบาลแม่วงก์ขอขอบพระคุณในน้ำใจและจิตอันเป็นกุศลของท่าน และขออาราธนาคุณพระศรีรัตนตรัยจงดลบันดาลให้ท่านและครอบครัวประสบแต่ความสุข ความเจริญ และมีสุขภาพพลานามัยที่แข็งแรงตลอดไป',
            footer_text: '#โรงพยาบาลแม่วงก์  #คนแม่วงก์สุขภาพดี',
        },
    },
    recruitment: {
        slug: 'recruitment',
        name: 'ประกาศรับสมัครงาน',
        shortLabel: 'รับสมัครงาน',
        category: 'recruitment',
        badge: 'ประกาศรับสมัครงาน',
        bannerImage: '/images/templates/banner-recruitment.jpg',
        primary: '#1E3A8A',
        primaryDark: '#172554',
        ribbonColor: '#0284C7',
        secondary: '#38BDF8',
        goldAccent: '#EAB308',
        accent: '#DBEAFE',
        accentText: '#1E40AF',
        surface: '#FFFFFF',
        cardBg: '#FFFFFF',
        cardBorder: '#BFDBFE',
        directorBorder: '#B45309',
        directorBg: '#EFF6FF',
        defaultPhotoCount: 4,
        defaults: {
            issue_number: '1/2570',
            badge: 'ประกาศรับสมัครงาน',
            department_badge: 'โรงพยาบาลแม่วงก์',
            title: 'ประกาศรับสมัครบุคคลเพื่อเลือกสรรเป็นพนักงานกระทรวงสาธารณสุข',
            position_info: 'พยาบาลวิชาชีพปฏิบัติการ 3 อัตรา / นักวิชาการสาธารณสุข 2 อัตรา',
            schedule_info: 'รับสมัครตั้งแต่วันนี้ - 30 ธันวาคม 2569 (ในวันและเวลาราชการ)',
            subtitle: 'ปฏิบัติงานประจำกลุ่มงานการพยาบาลและกลุ่มงานบริการด้านปฐมภูมิ',
            body_text:
                'ผู้ประสงค์จะสมัครสามารถยื่นใบสมัครด้วยตนเอง ณ กลุ่มงานบริหารงานทั่วไป ชั้น 2 อาคารอำนวยการ โรงพยาบาลแม่วงก์ พร้อมเอกสารประกอบ ได้แก่ สำเนาบัตรประชาชน สำเนาทะเบียนบ้าน วุฒิการศึกษา และรูปถ่ายหน้าตรง 1 นิ้ว',
            footer_text: '#โรงพยาบาลแม่วงก์  #คนแม่วงก์สุขภาพดี',
        },
    },
};

export const FALLBACK_TEMPLATES = [
    {
        id: 1,
        slug: 'pr-news',
        name: 'จดหมายข่าวประชาสัมพันธ์',
        category: 'pr',
        aspect_ratio: '4:5',
        width: 1080,
        height: 1350,
        layout_config: {
            primary: '#14532D',
            secondary: '#84CC16',
            ribbonColor: '#4D7C0F',
            accent: '#ECFCCB',
            bg: '#FFFFFF',
            badge: 'จดหมายข่าวประชาสัมพันธ์',
            photo_count: 4,
            block_style: 'pr-news',
        },
    },
    {
        id: 2,
        slug: 'donation',
        name: 'จดหมายข่าวขอขอบคุณผู้บริจาค',
        category: 'donation',
        aspect_ratio: '4:5',
        width: 1080,
        height: 1350,
        layout_config: {
            primary: '#0F4C5C',
            secondary: '#EAB308',
            ribbonColor: '#B45309',
            accent: '#FEF3C7',
            bg: '#FFFFFF',
            badge: 'จดหมายข่าวขอขอบคุณผู้บริจาค',
            photo_count: 4,
            block_style: 'donation',
        },
    },
    {
        id: 3,
        slug: 'recruitment',
        name: 'ประกาศรับสมัครงาน',
        category: 'recruitment',
        aspect_ratio: '4:5',
        width: 1080,
        height: 1350,
        layout_config: {
            primary: '#1E3A8A',
            secondary: '#38BDF8',
            ribbonColor: '#0284C7',
            accent: '#DBEAFE',
            bg: '#FFFFFF',
            badge: 'ประกาศรับสมัครงาน',
            photo_count: 4,
            block_style: 'recruitment',
        },
    },
];

export const CATEGORY_META = {
    pr: {
        label: 'ประชาสัมพันธ์',
        badge: 'จดหมายข่าวประชาสัมพันธ์',
        primary: '#14532D',
        secondary: '#4D7C0F',
        surface: '#FFFFFF',
        badgeBg: '#ECFCCB',
        badgeText: '#365314',
    },
    donation: {
        label: 'รับบริจาค',
        badge: 'จดหมายข่าวขอขอบคุณผู้บริจาค',
        primary: '#0F4C5C',
        secondary: '#B45309',
        surface: '#FFFFFF',
        badgeBg: '#FEF3C7',
        badgeText: '#92400E',
    },
    recruitment: {
        label: 'รับสมัครงาน',
        badge: 'ประกาศรับสมัครงาน',
        primary: '#1E3A8A',
        secondary: '#0284C7',
        surface: '#FFFFFF',
        badgeBg: '#DBEAFE',
        badgeText: '#1E40AF',
    },
    general: {
        label: 'ประชาสัมพันธ์',
        badge: 'จดหมายข่าวประชาสัมพันธ์',
        primary: '#14532D',
        secondary: '#4D7C0F',
        surface: '#FFFFFF',
        badgeBg: '#ECFCCB',
        badgeText: '#365314',
    },
};

export const COLOR_SWATCHES = [
    '#14532D',
    '#4D7C0F',
    '#84CC16',
    '#0F4C5C',
    '#B45309',
    '#EAB308',
    '#1E3A8A',
    '#0284C7',
    '#DC2626',
    '#0F172A',
    '#334155',
    '#FFFFFF',
];

export const CUSTOM_PROPS = ['studioRole', 'studioId', 'isTemplateBlock'];

export function getTemplateKey(template) {
    const slug = template?.slug || template?.layout_config?.block_style || '';
    if (slug === 'donation' || template?.category === 'donation') return 'donation';
    if (slug === 'recruitment' || template?.category === 'recruitment') return 'recruitment';
    return 'pr-news';
}

export function getTemplateTheme(template) {
    const key = getTemplateKey(template);
    const base = TEMPLATE_THEMES[key] || TEMPLATE_THEMES['pr-news'];
    const cfg = template?.layout_config || {};
    return {
        ...base,
        primary: cfg.primary || cfg.primaryColor || base.primary,
        secondary: cfg.secondary || cfg.secondaryColor || base.secondary,
        ribbonColor: cfg.ribbonColor || base.ribbonColor,
        accent: cfg.accent || cfg.accentColor || base.accent,
        surface: cfg.bg || cfg.background || base.surface,
        badge: cfg.ribbon_label || cfg.badge || cfg.header?.badgeText || base.badge,
        bannerImage: appUrl(cfg.banner_image || cfg.bannerImage || base.bannerImage),
        hashtag: cfg.hashtag || base.defaults?.footer_text,
        defaultPhotoCount: PHOTO_COUNT_OPTIONS.includes(cfg.photo_count) ? cfg.photo_count : base.defaultPhotoCount,
    };
}

export function getDimensionsForRatio(ratioKey) {
    const found = ASPECT_RATIOS.find((r) => r.key === ratioKey);
    return found ? { width: found.width, height: found.height } : { width: 1080, height: 1350 };
}

export function buildDefaultFooterText(branding = {}) {
    if (branding?.footer_hashtags) {
        return branding.footer_hashtags;
    }
    const hospName = (branding?.hospital_name || 'โรงพยาบาลแม่วงก์').replace(/\s+/g, '');
    if (hospName.includes('แม่วงก์')) {
        return '#โรงพยาบาลแม่วงก์  #คนแม่วงก์สุขภาพดี';
    }
    return `#${hospName}`;
}

export const DEFAULT_FOOTER_CONTACT = 'โทร : 056238012 ในเวลาราชการ  |  website : mwg.moph.go.th  |  fb : โรงพยาบาลแม่วงก์';

export function buildDefaultFooterContact(branding = {}) {
    const rawPhone = (branding?.hospital_phone || '').trim();
    const phone = (!rawPhone || rawPhone === '056-238-000') ? '056238012' : rawPhone;
    const rawWeb = (branding?.hospital_website || '').trim().replace(/^https?:\/\//i, '');
    const website = (!rawWeb || rawWeb === 'www.maewonghospital.go.th') ? 'mwg.moph.go.th' : rawWeb;
    const fb = (branding?.hospital_facebook || branding?.hospital_name || 'โรงพยาบาลแม่วงก์').trim();
    return `โทร : ${phone} ในเวลาราชการ  |  website : ${website}  |  fb : ${fb}`;
}
