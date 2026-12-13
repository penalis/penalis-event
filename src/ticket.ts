import QRCode from 'qrcode';
import { mountInvitationShareModal } from './share-card-modal';
import { defaultInvitationTheme, renderInvitationCard, type CustomInvitationTemplate, type InvitationSharePayload } from './share-card';

interface TicketPayload {
  ticketUrl: string;
  editionUrl: string;
  ticketCode: string;
  seriesName: string;
  editionName: string;
  participantName: string;
  instagram: string;
  attendanceCategory: string;
  dateLabel: string;
  shareDateLabel?: string;
  timeLabel: string;
  venue: string;
  status: string;
  statusLabel?: string;
  logoUrl: string;
  iconUrl: string;
  customTemplate?: CustomInvitationTemplate | null;
}

function loadTicketData(): TicketPayload | null {
  const el = document.getElementById('penalis-event-ticket-data');
  if (!el || !el.textContent) {
    return null;
  }
  try {
    return JSON.parse(el.textContent) as TicketPayload;
  } catch {
    return null;
  }
}

function loadImage(src: string): Promise<HTMLImageElement | null> {
  return new Promise((resolve) => {
    if (!src) {
      resolve(null);
      return;
    }
    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => resolve(img);
    img.onerror = () => resolve(null);
    img.src = src;
  });
}

function wrapTextLines(
  ctx: CanvasRenderingContext2D,
  text: string,
  maxWidth: number,
): string[] {
  const trimmed = text.trim();
  if (!trimmed) {
    return [];
  }

  const words = trimmed.split(/\s+/);
  const lines: string[] = [];
  let line = '';

  for (const word of words) {
    const candidate = line ? `${line} ${word}` : word;
    if (ctx.measureText(candidate).width <= maxWidth) {
      line = candidate;
      continue;
    }
    if (line) {
      lines.push(line);
    }
    line = word;
    if (ctx.measureText(word).width > maxWidth) {
      line = '';
      for (const character of word) {
        if (line && ctx.measureText(line + character).width > maxWidth) {
          lines.push(line);
          line = '';
        }
        line += character;
      }
    }
  }

  if (line) {
    lines.push(line);
  }

  return lines;
}

function drawLines(
  ctx: CanvasRenderingContext2D,
  lines: string[],
  x: number,
  y: number,
  lineHeight: number
): void {
  let currentY = y;
  for (const line of lines) {
    ctx.fillText(line, x, currentY);
    currentY += lineHeight;
  }
}

function drawTearLine(
  ctx: CanvasRenderingContext2D,
  cardX: number,
  cardW: number,
  y: number,
  notchRadius: number,
  stageBg: string
): void {
  // Dashed perforation line
  ctx.save();
  ctx.strokeStyle = '#d8dee4';
  ctx.lineWidth = 3;
  ctx.setLineDash([12, 10]);
  ctx.beginPath();
  ctx.moveTo(cardX + notchRadius + 16, y);
  ctx.lineTo(cardX + cardW - notchRadius - 16, y);
  ctx.stroke();
  ctx.setLineDash([]);

  // Left semicircular cutout
  ctx.fillStyle = stageBg;
  ctx.beginPath();
  ctx.arc(cardX, y, notchRadius, -Math.PI / 2, Math.PI / 2);
  ctx.fill();
  ctx.strokeStyle = 'rgba(17, 24, 39, 0.08)';
  ctx.lineWidth = 2;
  ctx.stroke();

  // Right semicircular cutout
  ctx.beginPath();
  ctx.arc(cardX + cardW, y, notchRadius, Math.PI / 2, (Math.PI * 3) / 2);
  ctx.fill();
  ctx.stroke();
  ctx.restore();
}

async function renderDownloadableTicket(data: TicketPayload): Promise<string> {
  const width = 960;
  const stageBg = '#f7f9f8';
  const canvas = document.createElement('canvas');
  canvas.width = width;
  const ctx = canvas.getContext('2d');
  if (!ctx) {
    throw new Error('Canvas unavailable');
  }

  // Main ticket card geometry
  const cardX = 80;
  const cardY = 64;
  const cardW = width - 160;
  const radius = 40;
  const padX = 56;
  const notchR = 24;
  const colGap = 36;
  const infoX = cardX + padX;
  const infoW = cardW - padX * 2;
  const colW = (infoW - colGap) / 2;
  const seriesFont = '800 42px system-ui, -apple-system, sans-serif';
  const secondaryFont = '500 24px system-ui, -apple-system, sans-serif';
  const nameFont = '700 36px system-ui, -apple-system, sans-serif';
  const metaFont = '600 24px system-ui, -apple-system, sans-serif';
  const lineHeight = 32;

  // Measure the text blocks before setting the canvas height.
  const seriesY = cardY + 184;
  ctx.font = seriesFont;
  const seriesLines = wrapTextLines(ctx, data.seriesName || '-', infoW);
  const editionY = seriesY + (seriesLines.length - 1) * 48 + 44;
  ctx.font = secondaryFont;
  const editionLines = wrapTextLines(ctx, data.editionName, infoW);
  const headerH = editionY + Math.max(1, editionLines.length) * lineHeight + 26 - cardY;

  const tear1Y = cardY + headerH + 26;
  const nameLabelY = tear1Y + 52;
  const nameY = nameLabelY + 42;
  ctx.font = nameFont;
  const nameLines = wrapTextLines(ctx, data.participantName || '-', infoW);
  const attendeeY = nameY + nameLines.length * 42 + 2;
  ctx.font = secondaryFont;
  const attendeeText = [data.instagram, data.attendanceCategory].filter(Boolean).join(' · ');
  const attendeeLines = wrapTextLines(ctx, attendeeText, infoW);

  const scheduleY = attendeeY + attendeeLines.length * lineHeight + 28;
  const metaLabelGap = 32;
  ctx.font = metaFont;
  const dateLines = wrapTextLines(ctx, data.dateLabel || 'Menyusul', data.timeLabel ? colW : infoW);
  const timeLines = wrapTextLines(ctx, data.timeLabel, colW);
  const venueLines = wrapTextLines(ctx, data.venue, infoW);
  const scheduleEndY = scheduleY + metaLabelGap + Math.max(dateLines.length, timeLines.length) * lineHeight;
  const venueY = scheduleEndY + 22;
  const detailsEndY = venueLines.length ? venueY + metaLabelGap + venueLines.length * lineHeight : scheduleEndY;

  const tear2Y = detailsEndY + 34;
  const qrSize = 316;
  const qrFramePad = 22;
  const qrFrameSize = qrSize + qrFramePad * 2;
  const qrFrameX = cardX + (cardW - qrFrameSize) / 2;
  const qrFrameY = tear2Y + 42;

  const scanHintY = qrFrameY + qrFrameSize + 38;
  const ticketIdY = scanHintY + 38;
  const bottomPad = 48;

  const cardH = ticketIdY + bottomPad - cardY;
  const height = cardY + cardH + cardY;
  canvas.height = height;

  // Outer light neutral Penalis stage background
  ctx.fillStyle = stageBg;
  ctx.fillRect(0, 0, width, height);

  // Soft elevation shadow behind the ticket card
  ctx.save();
  ctx.shadowColor = 'rgba(17, 24, 39, 0.10)';
  ctx.shadowBlur = 42;
  ctx.shadowOffsetY = 16;
  ctx.fillStyle = '#ffffff';
  ctx.beginPath();
  ctx.roundRect(cardX, cardY, cardW, cardH, radius);
  ctx.fill();
  ctx.restore();

  // Clip card interior
  ctx.save();
  ctx.beginPath();
  ctx.roundRect(cardX, cardY, cardW, cardH, radius);
  ctx.clip();

  // Crisp white ticket body
  ctx.fillStyle = '#ffffff';
  ctx.fillRect(cardX, cardY, cardW, cardH);

  // Header matching `.penalis-profile-cover` gradient (125deg: #f3ecff -> #ede9fe -> #fef3c7)
  const grad = ctx.createLinearGradient(cardX, cardY, cardX + cardW, cardY + headerH);
  grad.addColorStop(0, '#f3ecff');
  grad.addColorStop(0.52, '#ede9fe');
  grad.addColorStop(1, '#fef3c7');
  ctx.fillStyle = grad;
  ctx.fillRect(cardX, cardY, cardW, headerH);

  // Subtle bottom hairline under header
  ctx.fillStyle = 'rgba(27, 31, 36, 0.06)';
  ctx.fillRect(cardX, cardY + headerH - 2, cardW, 2);

  // Natural gold Penalis brand wordmark + E-TICKET sub-label
  const logoImg = await loadImage(data.logoUrl);
  if (logoImg && logoImg.naturalWidth > 0) {
    const logoH = 42;
    const logoW = (logoImg.naturalWidth / logoImg.naturalHeight) * logoH;
    ctx.drawImage(logoImg, cardX + padX, cardY + 42, logoW, logoH);
  } else {
    ctx.fillStyle = '#d4a017';
    ctx.font = '800 38px system-ui, -apple-system, sans-serif';
    ctx.fillText('Penalis', cardX + padX, cardY + 80);
  }

  ctx.fillStyle = '#5e6670';
  ctx.font = '700 18px system-ui, -apple-system, sans-serif';
  ctx.fillText('E-TICKET', cardX + padX, cardY + 108);

  // Frosted status badge top-right
  const badgeText = (data.statusLabel || 'TIKET VALID').toUpperCase();
  const isChecked = data.status === 'checked_in';
  const isCancelled = data.status === 'cancelled';
  const dotColor = isCancelled ? '#dc2626' : isChecked ? '#0f766e' : '#16a34a';
  const textColor = isCancelled ? '#991b1b' : isChecked ? '#115e59' : '#166534';
  const borderColor = isCancelled
    ? 'rgba(153, 27, 27, 0.22)'
    : isChecked
      ? 'rgba(15, 118, 110, 0.24)'
      : 'rgba(22, 101, 52, 0.22)';

  ctx.font = '700 18px system-ui, -apple-system, sans-serif';
  const badgeTextW = ctx.measureText(badgeText).width;
  const badgeW = Math.ceil(badgeTextW + 64);
  const badgeH = 46;
  const badgeX = cardX + cardW - padX - badgeW;
  const badgeY = cardY + 42;

  ctx.fillStyle = 'rgba(255, 255, 255, 0.88)';
  ctx.strokeStyle = borderColor;
  ctx.lineWidth = 2;
  ctx.beginPath();
  ctx.roundRect(badgeX, badgeY, badgeW, badgeH, 23);
  ctx.fill();
  ctx.stroke();

  ctx.fillStyle = dotColor;
  ctx.beginPath();
  ctx.arc(badgeX + 24, badgeY + badgeH / 2, 6, 0, Math.PI * 2);
  ctx.fill();

  ctx.fillStyle = textColor;
  ctx.fillText(badgeText, badgeX + 40, badgeY + 30);

  // Series title & Edition subtitle
  ctx.fillStyle = '#1b1f24';
  ctx.font = seriesFont;
  drawLines(ctx, seriesLines, infoX, seriesY, 48);

  ctx.fillStyle = '#5e6670';
  ctx.font = secondaryFont;
  drawLines(ctx, editionLines, infoX, editionY, lineHeight);

  // Tear divider #1
  drawTearLine(ctx, cardX, cardW, tear1Y, notchR, stageBg);

  // Attendee & Event metadata section
  ctx.fillStyle = '#8b949e';
  ctx.font = '700 18px system-ui, -apple-system, sans-serif';
  ctx.fillText('NAMA', infoX, nameLabelY);

  ctx.fillStyle = '#1b1f24';
  ctx.font = nameFont;
  drawLines(ctx, nameLines, infoX, nameY, 42);

  ctx.fillStyle = '#5e6670';
  ctx.font = secondaryFont;
  drawLines(ctx, attendeeLines, infoX, attendeeY, lineHeight);

  const drawMetaCell = (label: string, lines: string[], x: number, y: number): void => {
    ctx.fillStyle = '#8b949e';
    ctx.font = '700 18px system-ui, -apple-system, sans-serif';
    ctx.fillText(label.toUpperCase(), x, y);
    ctx.fillStyle = '#1b1f24';
    ctx.font = metaFont;
    drawLines(ctx, lines, x, y + metaLabelGap, lineHeight);
  };

  drawMetaCell('Tanggal', dateLines, infoX, scheduleY);
  if (timeLines.length) {
    drawMetaCell('Waktu', timeLines, infoX + colW + colGap, scheduleY);
  }
  if (venueLines.length) {
    drawMetaCell('Lokasi', venueLines, infoX, venueY);
  }

  // Tear divider #2
  drawTearLine(ctx, cardX, cardW, tear2Y, notchR, stageBg);

  // QR stub centered
  const qrCanvas = document.createElement('canvas');
  await QRCode.toCanvas(qrCanvas, data.ticketUrl, {
    width: qrSize,
    margin: 2,
    errorCorrectionLevel: 'M',
    color: { dark: '#1b1f24', light: '#ffffff' },
  });

  ctx.fillStyle = '#ffffff';
  ctx.strokeStyle = '#e9ecef';
  ctx.lineWidth = 2;
  ctx.beginPath();
  ctx.roundRect(qrFrameX, qrFrameY, qrFrameSize, qrFrameSize, 28);
  ctx.fill();
  ctx.stroke();

  ctx.drawImage(qrCanvas, qrFrameX + qrFramePad, qrFrameY + qrFramePad, qrSize, qrSize);

  // Scan hint
  ctx.fillStyle = '#8b949e';
  ctx.font = '600 18px system-ui, -apple-system, sans-serif';
  ctx.textAlign = 'center';
  const centerX = cardX + cardW / 2;
  ctx.fillText('PINDAI SAAT CHECK-IN', centerX, scanHintY);

  const idLabel = 'ID TIKET';
  const idLabelFont = '700 17px system-ui, -apple-system, sans-serif';
  const idCodeFont = '700 28px ui-monospace, SFMono-Regular, Menlo, monospace';
  const idGap = 14;
  ctx.font = idLabelFont;
  const idLabelWidth = ctx.measureText(idLabel).width;
  ctx.font = idCodeFont;
  const idCodeWidth = ctx.measureText(data.ticketCode).width;
  const idLabelX = centerX - (idLabelWidth + idGap + idCodeWidth) / 2;
  ctx.textAlign = 'left';
  ctx.fillStyle = '#8b949e';
  ctx.font = idLabelFont;
  ctx.fillText(idLabel, idLabelX, ticketIdY);
  ctx.fillStyle = '#1b1f24';
  ctx.font = idCodeFont;
  ctx.fillText(data.ticketCode, idLabelX + idLabelWidth + idGap, ticketIdY);

  ctx.restore();

  return canvas.toDataURL('image/png');
}

async function initTicketPage(): Promise<void> {
  const data = loadTicketData();
  if (!data) {
    return;
  }

  const qrCanvas = document.getElementById('pe-ticket-qr-canvas') as HTMLCanvasElement | null;
  if (qrCanvas) {
    try {
      await QRCode.toCanvas(qrCanvas, data.ticketUrl, {
        width: 212,
        margin: 2,
        errorCorrectionLevel: 'M',
        color: { dark: '#1b1f24', light: '#ffffff' },
      });
    } catch {
      // Canvas fallback silently ignored if blocked
    }
  }

  const feedback = document.getElementById('pe-ticket-feedback');
  const setFeedback = (msg: string) => {
    if (feedback) {
      feedback.textContent = msg;
    }
  };

  const downloadBtn = document.getElementById('pe-download-ticket-btn') as HTMLButtonElement | null;
  if (downloadBtn) {
    const labelSpan = downloadBtn.querySelector('span');
    downloadBtn.addEventListener('click', async () => {
      const original = (labelSpan ? labelSpan.textContent : downloadBtn.textContent) || 'Unduh Tiket (PNG)';
      downloadBtn.disabled = true;
      if (labelSpan) {
        labelSpan.textContent = 'Menyiapkan PNG...';
      } else {
        downloadBtn.textContent = 'Menyiapkan PNG...';
      }
      try {
        const pngUrl = await renderDownloadableTicket(data);
        const a = document.createElement('a');
        a.href = pngUrl;
        a.download = `tiket-${data.ticketCode.toLowerCase()}.png`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setFeedback('Gambar tiket berhasil diunduh.');
      } catch {
        setFeedback('Gagal membuat gambar tiket. Kamu tetap bisa screenshot halaman ini.');
      } finally {
        downloadBtn.disabled = false;
        if (labelSpan) {
          labelSpan.textContent = original;
        } else {
          downloadBtn.textContent = original;
        }
      }
    });
  }

  if (window.location.hash === '#pendaftaran-berhasil') {
    const label = document.getElementById('pe-active-ticket-label');
    if (label?.dataset.registrationSuccess) {
      label.textContent = label.dataset.registrationSuccess;
      label.parentElement?.classList.replace('pe-alert--info', 'pe-alert--success');
    }
    window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
  }

  const shareCardBtn = document.querySelector<HTMLButtonElement>('#pe-open-share-card-btn');
  if (shareCardBtn) {
    const invitation: InvitationSharePayload = {
      seriesName: data.seriesName,
      editionName: data.editionName,
      participantName: data.participantName,
      instagram: data.instagram,
      attendanceCategory: data.attendanceCategory,
      dateLabel: data.shareDateLabel || data.dateLabel,
      timeLabel: data.timeLabel,
      venue: data.venue,
      editionUrl: data.editionUrl || window.location.origin + '/event/',
      logoUrl: data.logoUrl,
      iconUrl: data.iconUrl,
      customTemplate: data.customTemplate ?? null,
    };
    mountInvitationShareModal(invitation, shareCardBtn);
    shareCardBtn.disabled = false;

    const preview = document.getElementById('pe-ticket-invitation-preview');
    const canvas = document.querySelector<HTMLCanvasElement>('#pe-ticket-invitation-canvas');
    const error = document.getElementById('pe-ticket-invitation-error');
    if (preview && canvas && error) {
      void renderInvitationCard(canvas, invitation, { format: 'story', theme: defaultInvitationTheme(invitation) })
        .then(() => { canvas.hidden = false; })
        .catch(() => {
          preview.hidden = true;
          error.hidden = false;
        })
        .finally(() => { preview.removeAttribute('aria-busy'); });
    }
  }

  const copyLinkBtn = document.getElementById('pe-copy-ticket-link-btn') as HTMLButtonElement | null;
  if (copyLinkBtn) {
    copyLinkBtn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(data.ticketUrl);
        setFeedback('Tautan tiket pribadimu berhasil disalin.');
      } catch {
        setFeedback('Salin tautan tiket langsung dari address bar browser.');
      }
    });
  }
}

void initTicketPage();
