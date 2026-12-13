/**
 * Pure Canvas 2D generator for shareable Penalis Event personal invitation cards.
 *
 * Security invariant: NEVER renders QR codes, bearer ticket tokens, phone numbers,
 * or private ticket URLs. Only public event details + participant display identity
 * are drawn so participants can safely post cards to Instagram Stories or Feed.
 */

export type ShareCardFormat = 'story' | 'feed';
export type ShareCardBuiltInTheme = 'kertas' | 'senja' | 'malam';
export type ShareCardTheme = 'custom' | ShareCardBuiltInTheme;

export interface CustomInvitationConfig {
  x_percent: number;
  y_percent: number;
  max_width_percent: number;
  align: 'left' | 'center' | 'right';
  font_size: number;
  font_family: 'sans' | 'serif';
  text_color: string;
  show_instagram: boolean;
  instagram_color: string;
}

export interface CustomInvitationTemplate {
  imageUrl: string;
  thumbUrl?: string;
  config: CustomInvitationConfig;
}

export interface InvitationSharePayload {
  seriesName: string;
  editionName: string;
  participantName: string;
  instagram: string;
  attendanceCategory: string;
  dateLabel: string;
  timeLabel: string;
  venue: string;
  editionUrl: string;
  logoUrl: string;
  iconUrl: string;
  customTemplate?: CustomInvitationTemplate | null;
}

export interface FormatSpec {
  id: ShareCardFormat;
  label: string;
  ratioLabel: string;
  width: number;
  height: number;
}

export interface ThemeSpec {
  id: ShareCardBuiltInTheme;
  label: string;
  swatch: string;
  bgStart: string;
  bgMid: string;
  bgEnd: string;
  glowA: string;
  glowB: string;
  cardBg: string;
  cardBorder: string;
  cardShadow: string;
  coverStart: string;
  coverMid: string;
  coverEnd: string;
  textPrimary: string;
  textSecondary: string;
  textMuted: string;
  accent: string;
  accentSoft: string;
  accentBorder: string;
  divider: string;
  detailBg: string;
  detailBorder: string;
  pillBg: string;
  pillText: string;
  footerText: string;
  watermarkAlpha: number;
}

export const SHARE_CARD_FORMATS: readonly FormatSpec[] = [
  { id: 'story', label: 'Story', ratioLabel: '9:16', width: 1080, height: 1920 },
  { id: 'feed', label: 'Feed', ratioLabel: '1:1', width: 1080, height: 1080 },
] as const;

export const SHARE_CARD_THEMES: readonly ThemeSpec[] = [
  {
    id: 'kertas',
    label: 'Kertas',
    swatch: '#F7F3EB',
    bgStart: '#FBF9F5',
    bgMid: '#F5F0E7',
    bgEnd: '#EFE8DC',
    glowA: 'rgba(236, 183, 49, 0.14)',
    glowB: 'rgba(124, 58, 237, 0.08)',
    cardBg: '#FFFFFF',
    cardBorder: 'rgba(24, 24, 27, 0.08)',
    cardShadow: 'rgba(24, 24, 27, 0.09)',
    coverStart: '#F3EEFF',
    coverMid: '#FAF5EC',
    coverEnd: '#FDF1D6',
    textPrimary: '#18181B',
    textSecondary: '#3F3F46',
    textMuted: '#6B7280',
    accent: '#7C3AED',
    accentSoft: 'rgba(124, 58, 237, 0.09)',
    accentBorder: 'rgba(124, 58, 237, 0.22)',
    divider: 'rgba(24, 24, 27, 0.09)',
    detailBg: '#FAF8F5',
    detailBorder: 'rgba(24, 24, 27, 0.07)',
    pillBg: 'rgba(124, 58, 237, 0.09)',
    pillText: '#6D28D9',
    footerText: '#71717A',
    watermarkAlpha: 0.14,
  },
  {
    id: 'senja',
    label: 'Senja',
    swatch: 'linear-gradient(135deg, #DFCFFE 0%, #FCD8AC 52%, #F6C15C 100%)',
    bgStart: '#E6D6FF',
    bgMid: '#FCE0C2',
    bgEnd: '#F8CB72',
    glowA: 'rgba(124, 58, 237, 0.18)',
    glowB: 'rgba(245, 158, 11, 0.36)',
    cardBg: 'rgba(255, 253, 249, 0.94)',
    cardBorder: 'rgba(217, 119, 6, 0.16)',
    cardShadow: 'rgba(146, 64, 14, 0.13)',
    coverStart: '#E8DBFF',
    coverMid: '#FDE5C6',
    coverEnd: '#FAD07A',
    textPrimary: '#1C1917',
    textSecondary: '#44403C',
    textMuted: '#6B635B',
    accent: '#7C3AED',
    accentSoft: 'rgba(124, 58, 237, 0.1)',
    accentBorder: 'rgba(124, 58, 237, 0.22)',
    divider: 'rgba(180, 120, 48, 0.15)',
    detailBg: '#FFFBF4',
    detailBorder: 'rgba(217, 119, 6, 0.13)',
    pillBg: 'rgba(124, 58, 237, 0.1)',
    pillText: '#6D28D9',
    footerText: '#5C4938',
    watermarkAlpha: 0.16,
  },
  {
    id: 'malam',
    label: 'Malam',
    swatch: '#161822',
    bgStart: '#0D0F16',
    bgMid: '#131622',
    bgEnd: '#1B1926',
    glowA: 'rgba(124, 58, 237, 0.24)',
    glowB: 'rgba(236, 183, 49, 0.14)',
    cardBg: 'rgba(255, 255, 255, 0.055)',
    cardBorder: 'rgba(255, 255, 255, 0.12)',
    cardShadow: 'rgba(0, 0, 0, 0.44)',
    coverStart: 'rgba(124, 58, 237, 0.34)',
    coverMid: 'rgba(168, 85, 247, 0.16)',
    coverEnd: 'rgba(236, 183, 49, 0.24)',
    textPrimary: '#F8FAFC',
    textSecondary: '#D4D4D8',
    textMuted: '#A1A1AA',
    accent: '#C4B5FD',
    accentSoft: 'rgba(196, 181, 253, 0.14)',
    accentBorder: 'rgba(196, 181, 253, 0.26)',
    divider: 'rgba(255, 255, 255, 0.11)',
    detailBg: 'rgba(255, 255, 255, 0.045)',
    detailBorder: 'rgba(255, 255, 255, 0.09)',
    pillBg: 'rgba(196, 181, 253, 0.15)',
    pillText: '#DDD6FE',
    footerText: '#A1A1AA',
    watermarkAlpha: 0.08,
  },
] as const;

const DEFAULT_FONT_STACK =
  '"Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';

const GENERIC_FONTS = new Set([
  'serif',
  'sans-serif',
  'monospace',
  'cursive',
  'fantasy',
  'system-ui',
  'ui-sans-serif',
  'ui-serif',
  'ui-monospace',
  'inherit',
]);

const imageCache = new Map<string, Promise<HTMLImageElement | null>>();

function resolveThemeFontFamily(): string {
  if (typeof window === 'undefined' || typeof document === 'undefined') {
    return DEFAULT_FONT_STACK;
  }

  const bodyFont = document.body ? window.getComputedStyle(document.body).fontFamily.trim() : '';
  const rootFont = document.documentElement
    ? window.getComputedStyle(document.documentElement).fontFamily.trim()
    : '';
  const raw = bodyFont || rootFont;

  if (!raw) {
    return DEFAULT_FONT_STACK;
  }

  const first = (raw.split(',')[0] ?? '').replace(/^['"]+|['"]+$/g, '').trim().toLowerCase();
  if (!first || GENERIC_FONTS.has(first)) {
    return DEFAULT_FONT_STACK;
  }

  return `${raw}, ${DEFAULT_FONT_STACK}`;
}

async function ensureFontsReady(fontFamily: string): Promise<void> {
  if (typeof document === 'undefined' || !('fonts' in document) || !document.fonts) {
    return;
  }
  const primary = (fontFamily.split(',')[0] ?? '').trim();
  const loads: Array<Promise<unknown>> = [document.fonts.ready];
  if (primary && typeof document.fonts.load === 'function') {
    for (const weight of ['400', '500', '600', '700', '800']) {
      loads.push(document.fonts.load(`${weight} 36px ${primary}`).catch(() => undefined));
    }
  }
  await Promise.race([
    Promise.all(loads).then(() => undefined),
    new Promise<void>((resolve) => window.setTimeout(resolve, 1000)),
  ]);
}

function loadImage(src: string): Promise<HTMLImageElement | null> {
  const clean = src.trim();
  if (!clean) {
    return Promise.resolve(null);
  }
  const cached = imageCache.get(clean);
  if (cached) {
    return cached;
  }

  const promise = new Promise<HTMLImageElement | null>((resolve) => {
    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => resolve(img.naturalWidth > 0 ? img : null);
    img.onerror = () => resolve(null);
    img.src = clean;
  });

  imageCache.set(clean, promise);
  return promise;
}

function getFormatSpec(format: ShareCardFormat): FormatSpec {
  return SHARE_CARD_FORMATS.find((item) => item.id === format) ?? SHARE_CARD_FORMATS[0];
}

function getThemeSpec(theme: ShareCardTheme): ThemeSpec {
  return SHARE_CARD_THEMES.find((item) => item.id === theme) ?? SHARE_CARD_THEMES[1];
}

function drawCoverImage(
  ctx: CanvasRenderingContext2D,
  img: HTMLImageElement,
  targetW: number,
  targetH: number,
): void {
  const imgRatio = img.naturalWidth / img.naturalHeight;
  const targetRatio = targetW / targetH;
  let sx = 0;
  let sy = 0;
  let sw = img.naturalWidth;
  let sh = img.naturalHeight;

  if (imgRatio > targetRatio) {
    sw = img.naturalHeight * targetRatio;
    sx = (img.naturalWidth - sw) / 2;
  } else if (imgRatio < targetRatio) {
    sh = img.naturalWidth / targetRatio;
    sy = (img.naturalHeight - sh) / 2;
  }

  ctx.drawImage(img, sx, sy, sw, sh, 0, 0, targetW, targetH);
}

async function renderCustomTemplateCard(
  canvas: HTMLCanvasElement,
  payload: InvitationSharePayload,
  template: CustomInvitationTemplate,
): Promise<boolean> {
  const bgImg = await loadImage(template.imageUrl);
  if (!bgImg) {
    return false;
  }

  const W = 1080;
  const H = 1920;
  const cfg = template.config;
  const serifStack = 'Georgia, "Times New Roman", Times, serif';
  const fontFamily = cfg.font_family === 'serif' ? serifStack : resolveThemeFontFamily();

  if (cfg.font_family !== 'serif') {
    await ensureFontsReady(fontFamily);
  }

  canvas.width = W;
  canvas.height = H;
  const ctx = canvas.getContext('2d');
  if (!ctx) {
    throw new Error('Canvas unavailable');
  }

  ctx.fillStyle = '#FFFFFF';
  ctx.fillRect(0, 0, W, H);
  drawCoverImage(ctx, bgImg, W, H);

  const anchorX = Math.round((cfg.x_percent / 100) * W);
  const anchorY = Math.round((cfg.y_percent / 100) * H);
  const maxWidth = Math.round((cfg.max_width_percent / 100) * W);
  const nameRaw = payload.participantName.trim() || 'Peserta Penalis';

  // Adaptive auto-shrink so long names stay neatly inside the template's blank space.
  let fontSize = Math.max(24, Math.min(110, cfg.font_size));
  ctx.font = `700 ${fontSize}px ${fontFamily}`;
  const minSingleLineSize = Math.max(24, Math.round(fontSize * 0.76));
  while (fontSize > minSingleLineSize && ctx.measureText(nameRaw).width > maxWidth) {
    fontSize -= 2;
    ctx.font = `700 ${fontSize}px ${fontFamily}`;
  }

  const lines = wrapText(ctx, nameRaw, maxWidth, 2);
  const lineHeight = Math.round(fontSize * 1.18);
  const totalNameHeight = lines.length * lineHeight;

  ctx.save();
  ctx.textAlign = cfg.align;
  ctx.textBaseline = 'middle';
  ctx.fillStyle = cfg.text_color || '#18181B';
  ctx.font = `700 ${fontSize}px ${fontFamily}`;

  const startY = anchorY - totalNameHeight / 2 + lineHeight / 2;
  let lastLineY = startY;
  for (let i = 0; i < lines.length; i += 1) {
    const ly = startY + i * lineHeight;
    ctx.fillText(lines[i], anchorX, ly);
    lastLineY = ly;
  }

  if (cfg.show_instagram && payload.instagram) {
    const igSize = Math.max(18, Math.round(fontSize * 0.46));
    ctx.fillStyle = cfg.instagram_color || '#5E6670';
    ctx.font = `500 ${igSize}px ${fontFamily}`;
    ctx.fillText(payload.instagram, anchorX, lastLineY + Math.round(lineHeight * 0.68));
  }

  ctx.restore();
  return true;
}

function formatUrlLabel(url: string): string {
  const clean = url
    .trim()
    .replace(/^https?:\/\//i, '')
    .replace(/\/+$/, '');
  return clean || 'penalis.com/event';
}

function wrapText(
  ctx: CanvasRenderingContext2D,
  text: string,
  maxWidth: number,
  maxLines: number,
): string[] {
  const words = text.trim().split(/\s+/).filter(Boolean);
  if (words.length === 0 || maxLines <= 0) {
    return [];
  }

  const lines: string[] = [];
  let current = '';

  for (let i = 0; i < words.length; i += 1) {
    const word = words[i];
    const candidate = current ? `${current} ${word}` : word;
    if (ctx.measureText(candidate).width <= maxWidth) {
      current = candidate;
    } else if (current) {
      lines.push(current);
      if (lines.length >= maxLines) {
        const lastIdx = lines.length - 1;
        let trimmed = lines[lastIdx];
        while (trimmed.length > 1 && ctx.measureText(`${trimmed}…`).width > maxWidth) {
          trimmed = trimmed.slice(0, -1).trimEnd();
        }
        lines[lastIdx] = `${trimmed}…`;
        return lines;
      }
      current = word;
    } else {
      lines.push(word);
      if (lines.length >= maxLines) {
        return lines;
      }
    }
  }

  if (current && lines.length < maxLines) {
    lines.push(current);
  }

  return lines;
}

function drawCalendarIcon(ctx: CanvasRenderingContext2D, x: number, y: number, size: number, color: string): void {
  ctx.save();
  ctx.strokeStyle = color;
  ctx.lineWidth = Math.max(2, size * 0.09);
  ctx.lineCap = 'round';
  ctx.lineJoin = 'round';
  const r = size * 0.14;
  ctx.beginPath();
  ctx.roundRect(x, y + size * 0.14, size, size * 0.82, r);
  ctx.stroke();
  ctx.beginPath();
  ctx.moveTo(x, y + size * 0.42);
  ctx.lineTo(x + size, y + size * 0.42);
  ctx.moveTo(x + size * 0.28, y + size * 0.02);
  ctx.lineTo(x + size * 0.28, y + size * 0.24);
  ctx.moveTo(x + size * 0.72, y + size * 0.02);
  ctx.lineTo(x + size * 0.72, y + size * 0.24);
  ctx.stroke();
  ctx.restore();
}

function drawClockIcon(ctx: CanvasRenderingContext2D, x: number, y: number, size: number, color: string): void {
  ctx.save();
  ctx.strokeStyle = color;
  ctx.lineWidth = Math.max(2, size * 0.09);
  ctx.lineCap = 'round';
  ctx.lineJoin = 'round';
  const cx = x + size / 2;
  const cy = y + size / 2;
  const r = size * 0.44;
  ctx.beginPath();
  ctx.arc(cx, cy, r, 0, Math.PI * 2);
  ctx.stroke();
  ctx.beginPath();
  ctx.moveTo(cx, cy - r * 0.55);
  ctx.lineTo(cx, cy);
  ctx.lineTo(cx + r * 0.42, cy + r * 0.22);
  ctx.stroke();
  ctx.restore();
}

function drawPinIcon(ctx: CanvasRenderingContext2D, x: number, y: number, size: number, color: string): void {
  ctx.save();
  ctx.strokeStyle = color;
  ctx.lineWidth = Math.max(2, size * 0.09);
  ctx.lineCap = 'round';
  ctx.lineJoin = 'round';
  const cx = x + size / 2;
  const r = size * 0.34;
  const cy = y + size * 0.38;
  ctx.beginPath();
  ctx.arc(cx, cy, r, Math.PI * 0.82, Math.PI * 0.18, false);
  ctx.lineTo(cx, y + size * 0.96);
  ctx.closePath();
  ctx.stroke();
  ctx.beginPath();
  ctx.arc(cx, cy, r * 0.36, 0, Math.PI * 2);
  ctx.stroke();
  ctx.restore();
}

function drawBackdrop(
  ctx: CanvasRenderingContext2D,
  width: number,
  height: number,
  theme: ThemeSpec,
  iconImg: HTMLImageElement | null,
): void {
  const bgGrad = ctx.createLinearGradient(0, 0, width, height);
  bgGrad.addColorStop(0, theme.bgStart);
  bgGrad.addColorStop(0.52, theme.bgMid);
  bgGrad.addColorStop(1, theme.bgEnd);
  ctx.fillStyle = bgGrad;
  ctx.fillRect(0, 0, width, height);

  // Ambient glow top-left
  const glow1 = ctx.createRadialGradient(width * 0.14, height * 0.12, 20, width * 0.14, height * 0.12, width * 0.65);
  glow1.addColorStop(0, theme.glowA);
  glow1.addColorStop(1, 'rgba(0, 0, 0, 0)');
  ctx.fillStyle = glow1;
  ctx.fillRect(0, 0, width, height);

  // Ambient glow bottom-right
  const glow2 = ctx.createRadialGradient(width * 0.88, height * 0.86, 20, width * 0.88, height * 0.86, width * 0.68);
  glow2.addColorStop(0, theme.glowB);
  glow2.addColorStop(1, 'rgba(0, 0, 0, 0)');
  ctx.fillStyle = glow2;
  ctx.fillRect(0, 0, width, height);

  // Subtle decorative brand icon watermark in lower-right background
  if (iconImg) {
    ctx.save();
    ctx.globalAlpha = theme.watermarkAlpha;
    const wmSize = Math.round(width * 0.36);
    ctx.drawImage(iconImg, width - wmSize * 0.72, height - wmSize * 0.72, wmSize, wmSize);
    ctx.restore();
  }
}

export function defaultInvitationTheme(payload: InvitationSharePayload): ShareCardTheme {
  return payload.customTemplate?.imageUrl ? 'custom' : 'senja';
}

export async function renderInvitationCard(
  canvas: HTMLCanvasElement,
  payload: InvitationSharePayload,
  options: { format: ShareCardFormat; theme: ShareCardTheme },
): Promise<void> {
  if (options.theme === 'custom' && options.format === 'story' && payload.customTemplate) {
    const rendered = await renderCustomTemplateCard(canvas, payload, payload.customTemplate);
    if (rendered) {
      return;
    }
  }

  const spec = getFormatSpec(options.format);
  const theme = getThemeSpec(options.theme === 'custom' ? 'senja' : options.theme);
  const fontFamily = resolveThemeFontFamily();

  await ensureFontsReady(fontFamily);

  const [logoImg, iconImg] = await Promise.all([
    loadImage(payload.logoUrl),
    loadImage(payload.iconUrl),
  ]);

  canvas.width = spec.width;
  canvas.height = spec.height;
  const ctx = canvas.getContext('2d');
  if (!ctx) {
    throw new Error('Canvas unavailable');
  }

  const W = spec.width;
  const H = spec.height;
  const isStory = options.format === 'story';

  drawBackdrop(ctx, W, H, theme, iconImg);

  // Card geometry respecting Instagram Story top/bottom UI safe zones
  const cardX = isStory ? 76 : 64;
  const cardW = W - cardX * 2;
  const cardY = isStory ? 228 : 64;
  const cardH = isStory ? 1464 : 952;
  const radius = isStory ? 44 : 36;
  const padX = isStory ? 68 : 56;
  const innerW = cardW - padX * 2;
  const centerX = cardX + cardW / 2;

  // Card drop shadow
  ctx.save();
  ctx.shadowColor = theme.cardShadow;
  ctx.shadowBlur = 48;
  ctx.shadowOffsetY = 18;
  ctx.fillStyle = theme.cardBg;
  ctx.beginPath();
  ctx.roundRect(cardX, cardY, cardW, cardH, radius);
  ctx.fill();
  ctx.restore();

  // Clip card interior
  ctx.save();
  ctx.beginPath();
  ctx.roundRect(cardX, cardY, cardW, cardH, radius);
  ctx.clip();

  // Card base surface
  ctx.fillStyle = theme.cardBg;
  ctx.fillRect(cardX, cardY, cardW, cardH);

  // Top editorial cover strip
  const headerH = isStory ? 168 : 118;
  const coverGrad = ctx.createLinearGradient(cardX, cardY, cardX + cardW, cardY + headerH);
  coverGrad.addColorStop(0, theme.coverStart);
  coverGrad.addColorStop(0.52, theme.coverMid);
  coverGrad.addColorStop(1, theme.coverEnd);
  ctx.fillStyle = coverGrad;
  ctx.fillRect(cardX, cardY, cardW, headerH);

  // Subtle bottom divider under cover strip
  ctx.fillStyle = theme.divider;
  ctx.fillRect(cardX, cardY + headerH - 2, cardW, 2);

  // Brand logo (left) inside cover strip
  const logoH = isStory ? 46 : 36;
  if (logoImg) {
    const logoW = (logoImg.naturalWidth / logoImg.naturalHeight) * logoH;
    ctx.drawImage(logoImg, cardX + padX, cardY + (headerH - logoH) / 2, logoW, logoH);
  } else {
    ctx.fillStyle = theme.textPrimary;
    ctx.font = `800 ${isStory ? 38 : 30}px ${fontFamily}`;
    ctx.textBaseline = 'middle';
    ctx.fillText('Penalis', cardX + padX, cardY + headerH / 2);
    ctx.textBaseline = 'alphabetic';
  }

  // Right pill badge ("UNDANGAN ACARA")
  const pillText = 'UNDANGAN ACARA';
  const pillFontSize = isStory ? 20 : 17;
  ctx.font = `700 ${pillFontSize}px ${fontFamily}`;
  const pillTextW = ctx.measureText(pillText).width;
  const pillH = isStory ? 48 : 40;
  const pillW = Math.ceil(pillTextW + (isStory ? 44 : 36));
  const pillX = cardX + cardW - padX - pillW;
  const pillY = cardY + (headerH - pillH) / 2;

  ctx.fillStyle = theme.pillBg;
  ctx.strokeStyle = theme.accentBorder;
  ctx.lineWidth = 2;
  ctx.beginPath();
  ctx.roundRect(pillX, pillY, pillW, pillH, pillH / 2);
  ctx.fill();
  ctx.stroke();

  ctx.fillStyle = theme.pillText;
  ctx.textAlign = 'center';
  ctx.textBaseline = 'middle';
  ctx.fillText(pillText, pillX + pillW / 2, pillY + pillH / 2 + 1);
  ctx.textBaseline = 'alphabetic';

  // --- Personal Greeting Section ---
  let y = cardY + headerH + (isStory ? 96 : 62);

  // Role tag pill (e.g. "HADIR SEBAGAI · UMUM")
  if (payload.attendanceCategory) {
    const roleLabel = `HADIR SEBAGAI · ${payload.attendanceCategory.toUpperCase()}`;
    ctx.font = `700 ${isStory ? 19 : 16}px ${fontFamily}`;
    const roleW = Math.min(innerW, Math.ceil(ctx.measureText(roleLabel).width + 40));
    const roleH = isStory ? 42 : 34;
    ctx.fillStyle = theme.detailBg;
    ctx.strokeStyle = theme.detailBorder;
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.roundRect(centerX - roleW / 2, y - roleH / 2, roleW, roleH, roleH / 2);
    ctx.fill();
    ctx.stroke();

    ctx.fillStyle = theme.textMuted;
    ctx.textBaseline = 'middle';
    ctx.fillText(roleLabel, centerX, y + 1);
    ctx.textBaseline = 'alphabetic';
    y += isStory ? 84 : 58;
  }

  // Participant name (bold hero centerpiece)
  const nameRaw = payload.participantName.trim() || 'Peserta Penalis';
  const nameFontSize = isStory
    ? nameRaw.length > 26 ? 48 : 58
    : nameRaw.length > 26 ? 38 : 46;
  ctx.font = `800 ${nameFontSize}px ${fontFamily}`;
  const nameLines = wrapText(ctx, nameRaw, innerW, 2);
  const nameLH = Math.round(nameFontSize * 1.18);

  ctx.fillStyle = theme.textPrimary;
  for (const line of nameLines) {
    ctx.fillText(line, centerX, y);
    y += nameLH;
  }

  // Optional @instagram handle subtly below name
  if (payload.instagram) {
    ctx.fillStyle = theme.textMuted;
    ctx.font = `500 ${isStory ? 26 : 21}px ${fontFamily}`;
    ctx.fillText(payload.instagram, centerX, y - (isStory ? 8 : 4));
    y += isStory ? 34 : 24;
  } else {
    y += isStory ? 6 : 2;
  }

  // Signature editorial underline beneath participant name (homage to Penalis Canva invitations)
  const ruleW = Math.min(innerW * 0.56, 360);
  ctx.strokeStyle = theme.accentBorder;
  ctx.lineWidth = 3;
  ctx.lineCap = 'round';
  ctx.beginPath();
  ctx.moveTo(centerX - ruleW / 2, y);
  ctx.lineTo(centerX + ruleW / 2, y);
  ctx.stroke();

  // Warm personal copy
  y += isStory ? 60 : 42;
  ctx.fillStyle = theme.textSecondary;
  ctx.font = `500 ${isStory ? 30 : 23}px ${fontFamily}`;
  ctx.fillText('kamu akan menjadi bagian dari', centerX, y);

  // --- Event Title Block ---
  y += isStory ? 76 : 54;
  const seriesRaw = payload.seriesName.trim() || 'Event Penalis';
  const seriesFontSize = isStory
    ? seriesRaw.length > 22 ? 48 : 58
    : seriesRaw.length > 22 ? 38 : 46;
  ctx.font = `800 ${seriesFontSize}px ${fontFamily}`;
  const seriesLines = wrapText(ctx, seriesRaw, innerW, 2);
  const seriesLH = Math.round(seriesFontSize * 1.16);

  ctx.fillStyle = theme.accent;
  for (const line of seriesLines) {
    ctx.fillText(line, centerX, y);
    y += seriesLH;
  }

  const editionRaw = payload.editionName.trim();
  if (editionRaw) {
    y += isStory ? 4 : 2;
    const edFontSize = isStory ? 32 : 24;
    ctx.font = `600 ${edFontSize}px ${fontFamily}`;
    const edLines = wrapText(ctx, editionRaw, innerW, 2);
    const edLH = Math.round(edFontSize * 1.32);

    ctx.fillStyle = theme.textSecondary;
    for (const line of edLines) {
      ctx.fillText(line, centerX, y);
      y += edLH;
    }
  }

  // --- Schedule & Venue Cardlet ---
  const detailRows: Array<{ icon: 'calendar' | 'clock' | 'pin'; text: string }> = [];
  if (payload.dateLabel) {
    detailRows.push({ icon: 'calendar', text: payload.dateLabel });
  }
  if (payload.timeLabel) {
    detailRows.push({ icon: 'clock', text: payload.timeLabel });
  }
  if (payload.venue) {
    detailRows.push({ icon: 'pin', text: payload.venue });
  }

  const footerH = isStory ? 112 : 84;
  const closingH = isStory ? 104 : 74;
  const availableForBoxBottom = cardY + cardH - footerH - closingH;

  if (detailRows.length > 0) {
    const boxPadX = isStory ? 40 : 32;
    const boxPadY = isStory ? 34 : 22;
    const iconSize = isStory ? 28 : 22;
    const iconGap = isStory ? 20 : 14;
    const textFontSize = isStory ? 26 : 21;
    const textLH = Math.round(textFontSize * 1.34);
    const rowGap = isStory ? 20 : 12;
    const textMaxW = innerW - boxPadX * 2 - iconSize - iconGap;

    ctx.font = `600 ${textFontSize}px ${fontFamily}`;
    const wrappedRows = detailRows.map((row) => ({
      icon: row.icon,
      lines: wrapText(ctx, row.text, textMaxW, 2),
    }));

    const contentH =
      wrappedRows.reduce((acc, r) => acc + r.lines.length * textLH, 0) +
      Math.max(0, wrappedRows.length - 1) * rowGap;
    const boxH = contentH + boxPadY * 2;
    const idealBoxY = y + (isStory ? 40 : 20);
    const boxY = Math.min(idealBoxY, Math.max(y + 14, availableForBoxBottom - boxH));

    ctx.fillStyle = theme.detailBg;
    ctx.strokeStyle = theme.detailBorder;
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.roundRect(cardX + padX, boxY, innerW, boxH, isStory ? 24 : 20);
    ctx.fill();
    ctx.stroke();

    let rowY = boxY + boxPadY;
    ctx.textAlign = 'left';
    for (const row of wrappedRows) {
      const iconX = cardX + padX + boxPadX;
      const iconY = rowY + Math.round((textLH - iconSize) / 2) - 2;
      if (row.icon === 'calendar') {
        drawCalendarIcon(ctx, iconX, iconY, iconSize, theme.accent);
      } else if (row.icon === 'clock') {
        drawClockIcon(ctx, iconX, iconY, iconSize, theme.accent);
      } else {
        drawPinIcon(ctx, iconX, iconY, iconSize, theme.accent);
      }

      ctx.fillStyle = theme.textPrimary;
      ctx.font = `600 ${textFontSize}px ${fontFamily}`;
      const textX = iconX + iconSize + iconGap;
      let lineBaseline = rowY + textFontSize;
      for (const line of row.lines) {
        ctx.fillText(line, textX, lineBaseline);
        lineBaseline += textLH;
      }

      rowY += row.lines.length * textLH + rowGap;
    }

    y = boxY + boxH;
  }

  // --- Warm Closing Phrase ("Sampai Jumpa!") ---
  const closingCenterY = y + (cardY + cardH - footerH - y) / 2;
  ctx.textAlign = 'center';
  ctx.textBaseline = 'middle';
  ctx.fillStyle = theme.textPrimary;
  ctx.font = `700 ${isStory ? 42 : 31}px ${fontFamily}`;
  ctx.fillText('Sampai Jumpa!', centerX, closingCenterY);
  ctx.textBaseline = 'alphabetic';

  // --- Footer Strip (Public Event URL, NEVER private ticket URL) ---
  const footerTop = cardY + cardH - footerH;
  ctx.fillStyle = theme.divider;
  ctx.fillRect(cardX + padX, footerTop, innerW, 2);

  ctx.textAlign = 'center';
  ctx.fillStyle = theme.footerText;
  ctx.font = `600 ${isStory ? 22 : 18}px ${fontFamily}`;
  const urlLabel = formatUrlLabel(payload.editionUrl);
  const maxFooterTextW = innerW;
  const footerText =
    ctx.measureText(urlLabel).width <= maxFooterTextW ? urlLabel : 'penalis.com/event';
  ctx.fillText(footerText, centerX, footerTop + Math.round(footerH * 0.48));

  ctx.fillStyle = theme.textMuted;
  ctx.font = `500 ${isStory ? 19 : 16}px ${fontFamily}`;
  ctx.fillText('Komunitas Seni Tulis Penalis · Gratis & Terbuka untuk Publik', centerX, footerTop + Math.round(footerH * 0.78));

  ctx.restore();

  // Crisp outer card stroke
  ctx.strokeStyle = theme.cardBorder;
  ctx.lineWidth = 2;
  ctx.beginPath();
  ctx.roundRect(cardX, cardY, cardW, cardH, radius);
  ctx.stroke();

  // Reset alignment
  ctx.textAlign = 'left';
}

export function exportCardBlob(canvas: HTMLCanvasElement): Promise<Blob> {
  return new Promise((resolve, reject) => {
    canvas.toBlob(
      (blob) => {
        if (blob) {
          resolve(blob);
        } else {
          reject(new Error('Failed to export PNG blob'));
        }
      },
      'image/png',
      1,
    );
  });
}

export function buildInvitationFilename(payload: InvitationSharePayload, format: ShareCardFormat): string {
  const slug = `${payload.seriesName}-${payload.editionName}`
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
    .slice(0, 48);
  return `undangan-${slug || 'penalis-event'}-${format}.png`;
}

export function downloadCardImage(blob: Blob, filename: string): void {
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
  window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}

export function canNativeShareFiles(): boolean {
  if (typeof navigator === 'undefined' || typeof navigator.share !== 'function') {
    return false;
  }
  if (typeof navigator.canShare !== 'function' || typeof File === 'undefined') {
    return false;
  }
  try {
    const probe = new File([new Uint8Array([0])], 'probe.png', { type: 'image/png' });
    return navigator.canShare({ files: [probe] });
  } catch {
    return false;
  }
}

export async function shareCardImage(
  blob: Blob,
  filename: string,
  title: string,
  text: string,
): Promise<'shared' | 'cancelled' | 'unsupported'> {
  if (!canNativeShareFiles()) {
    return 'unsupported';
  }

  const file = new File([blob], filename, { type: 'image/png' });
  try {
    await navigator.share({ files: [file], title, text });
    return 'shared';
  } catch (err) {
    if (err instanceof Error && err.name === 'AbortError') {
      return 'cancelled';
    }
    throw err;
  }
}
