/**
 * Accessible vanilla-TypeScript ShareCardModal for Penalis Event invitations.
 *
 * Mirrors `penalis-platform`'s ShareCardModal UX (Story 9:16 & Feed 1:1 formats,
 * Kertas / Senja / Malam themes, live Canvas 2D preview, native Web Share or PNG
 * download, plus public event URL copy) without requiring React.
 */

import {
  buildInvitationFilename,
  canNativeShareFiles,
  defaultInvitationTheme,
  downloadCardImage,
  exportCardBlob,
  renderInvitationCard,
  SHARE_CARD_FORMATS,
  SHARE_CARD_THEMES,
  shareCardImage,
  type InvitationSharePayload,
  type ShareCardFormat,
  type ShareCardTheme,
} from './share-card';

const FOCUSABLE_SELECTOR =
  'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

const CLOSE_ICON =
  '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
const DOWNLOAD_ICON =
  '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>';
const SHARE_ICON =
  '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>';
const COPY_ICON =
  '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>';

async function copyText(value: string): Promise<boolean> {
  try {
    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
      await navigator.clipboard.writeText(value);
      return true;
    }
  } catch {
    // Fallback below
  }

  try {
    const area = document.createElement('textarea');
    area.value = value;
    area.style.position = 'fixed';
    area.style.left = '-9999px';
    document.body.appendChild(area);
    area.select();
    const ok = document.execCommand('copy');
    area.remove();
    return ok;
  } catch {
    return false;
  }
}

export function mountInvitationShareModal(
  payload: InvitationSharePayload,
  triggerBtn: HTMLButtonElement | null,
): void {
  if (!triggerBtn) {
    return;
  }

  const hasCustomTemplate = Boolean(payload.customTemplate && payload.customTemplate.imageUrl);
  const supportsFileShare = canNativeShareFiles();
  let currentFormat: ShareCardFormat = 'story';
  let currentTheme: ShareCardTheme = defaultInvitationTheme(payload);
  let isRendering = false;
  let isBusy = false;
  let renderSeq = 0;
  let copyTimer: number | null = null;

  let overlay: HTMLDivElement | null = null;
  let frameEl: HTMLDivElement | null = null;
  let canvasEl: HTMLCanvasElement | null = null;
  let loadingEl: HTMLDivElement | null = null;
  let errorEl: HTMLParagraphElement | null = null;
  let statusEl: HTMLParagraphElement | null = null;
  let shareBtn: HTMLButtonElement | null = null;
  let downloadBtn: HTMLButtonElement | null = null;
  let copyBtn: HTMLButtonElement | null = null;
  let copyBtnLabel: HTMLSpanElement | null = null;
  let closeBtn: HTMLButtonElement | null = null;
  let formatBtns: HTMLButtonElement[] = [];
  let themeBtns: HTMLButtonElement[] = [];

  function setError(message: string): void {
    if (!errorEl) {
      return;
    }
    errorEl.textContent = message;
    errorEl.hidden = message === '';
  }

  function setStatus(message: string): void {
    if (!statusEl) {
      return;
    }
    statusEl.textContent = message;
    statusEl.hidden = message === '';
  }

  function syncButtons(): void {
    const disabled = isRendering || isBusy;
    if (shareBtn) {
      shareBtn.disabled = disabled;
    }
    if (downloadBtn) {
      downloadBtn.disabled = disabled;
    }
    if (copyBtn) {
      copyBtn.disabled = isBusy;
    }
    if (closeBtn) {
      closeBtn.disabled = isBusy;
    }
    formatBtns.forEach((btn) => {
      const active = btn.dataset.format === currentFormat;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    themeBtns.forEach((btn) => {
      const active = btn.dataset.theme === currentTheme;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    if (frameEl) {
      frameEl.className = `pe-share-card-modal__frame pe-share-card-modal__frame--${currentFormat}`;
    }
    if (canvasEl) {
      canvasEl.classList.toggle('is-loading', isRendering);
    }
    if (loadingEl) {
      loadingEl.hidden = !isRendering;
    }
  }

  async function paint(): Promise<void> {
    if (!canvasEl) {
      return;
    }

    renderSeq += 1;
    const seq = renderSeq;
    isRendering = true;
    setError('');
    syncButtons();

    try {
      await renderInvitationCard(canvasEl, payload, {
        format: currentFormat,
        theme: currentTheme,
      });
      if (seq === renderSeq) {
        isRendering = false;
        syncButtons();
      }
    } catch {
      if (seq === renderSeq) {
        isRendering = false;
        setError('Gagal merender pratinjau undangan. Coba muat ulang halaman.');
        syncButtons();
      }
    }
  }

  async function handleDownload(): Promise<void> {
    if (!canvasEl || isRendering || isBusy) {
      return;
    }

    isBusy = true;
    setError('');
    setStatus('');
    syncButtons();

    try {
      const blob = await exportCardBlob(canvasEl);
      const filename = buildInvitationFilename(payload, currentFormat);
      downloadCardImage(blob, filename);
      setStatus('Kartu undangan berhasil diunduh.');
    } catch {
      setError('Gambar tidak dapat diunduh dari browser ini.');
    } finally {
      isBusy = false;
      syncButtons();
    }
  }

  async function handleNativeShare(): Promise<void> {
    if (!canvasEl || isRendering || isBusy) {
      return;
    }

    isBusy = true;
    setError('');
    setStatus('');
    syncButtons();

    try {
      const blob = await exportCardBlob(canvasEl);
      const filename = buildInvitationFilename(payload, currentFormat);
      const title = `${payload.seriesName} — ${payload.editionName}`;
      const text = `Aku akan hadir di ${payload.seriesName} (${payload.editionName}) bersama Penalis! Yuk ikut daftar di ${payload.editionUrl}`;

      const outcome = await shareCardImage(blob, filename, title, text);
      if (outcome === 'unsupported') {
        downloadCardImage(blob, filename);
        setStatus('Kartu undangan diunduh.');
      } else if (outcome === 'shared') {
        setStatus('Kartu undangan siap dibagikan.');
      }
    } catch {
      setError('Gagal membagikan gambar. Gunakan tombol Unduh PNG.');
    } finally {
      isBusy = false;
      syncButtons();
    }
  }

  async function handleCopyEventUrl(): Promise<void> {
    if (isBusy) {
      return;
    }

    const ok = await copyText(payload.editionUrl);
    if (!ok) {
      setError('Gagal menyalin tautan acara ke clipboard.');
      return;
    }

    setError('');
    setStatus('Tautan publik acara berhasil disalin!');
    if (copyBtn) {
      copyBtn.classList.add('is-copied');
    }
    if (copyBtnLabel) {
      copyBtnLabel.textContent = 'Tautan acara disalin!';
    }
    if (copyTimer !== null) {
      window.clearTimeout(copyTimer);
    }
    copyTimer = window.setTimeout(() => {
      if (copyBtn) {
        copyBtn.classList.remove('is-copied');
      }
      if (copyBtnLabel) {
        copyBtnLabel.textContent = 'Salin tautan acara';
      }
      copyTimer = null;
    }, 2200);
  }

  function close(): void {
    if (isBusy || !overlay || overlay.hidden) {
      return;
    }
    if (copyTimer !== null) {
      window.clearTimeout(copyTimer);
      copyTimer = null;
    }
    if (copyBtn) {
      copyBtn.classList.remove('is-copied');
    }
    if (copyBtnLabel) {
      copyBtnLabel.textContent = 'Salin tautan acara';
    }
    overlay.hidden = true;
    document.body.style.overflow = '';
    triggerBtn?.focus();
  }

  function ensureModal(): void {
    if (overlay) {
      return;
    }

    overlay = document.createElement('div');
    overlay.className = 'pe-share-modal';
    overlay.hidden = true;
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'pe-share-card-title');

    const dialog = document.createElement('div');
    dialog.className = 'pe-share-card-modal';

    const head = document.createElement('div');
    head.className = 'pe-share-card-modal__head';

    const titleWrap = document.createElement('div');
    const titleEl = document.createElement('h3');
    titleEl.id = 'pe-share-card-title';
    titleEl.className = 'pe-share-card-modal__title';
    titleEl.textContent = 'Bagikan Undangan Acara';

    const subtitleEl = document.createElement('p');
    subtitleEl.className = 'pe-share-card-modal__subtitle';
    subtitleEl.textContent =
      'Kartu undangan personal tanpa QR Code — aman dibagikan ke Instagram Story atau Feed.';

    titleWrap.appendChild(titleEl);
    titleWrap.appendChild(subtitleEl);

    closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'pe-share-card-modal__close';
    closeBtn.setAttribute('aria-label', 'Tutup dialog kartu undangan');
    closeBtn.innerHTML = CLOSE_ICON;
    closeBtn.addEventListener('click', close);

    head.appendChild(titleWrap);
    head.appendChild(closeBtn);

    const body = document.createElement('div');
    body.className = 'pe-share-card-modal__body';

    const stage = document.createElement('div');
    stage.className = 'pe-share-card-modal__stage';

    frameEl = document.createElement('div');
    frameEl.className = 'pe-share-card-modal__frame pe-share-card-modal__frame--story';

    canvasEl = document.createElement('canvas');
    canvasEl.className = 'pe-share-card-modal__canvas';
    canvasEl.setAttribute('aria-label', 'Pratinjau kartu undangan acara');

    loadingEl = document.createElement('div');
    loadingEl.className = 'pe-share-card-modal__loading';
    loadingEl.textContent = 'Menyiapkan undangan…';

    frameEl.appendChild(canvasEl);
    frameEl.appendChild(loadingEl);
    stage.appendChild(frameEl);

    const controls = document.createElement('div');
    controls.className = 'pe-share-card-modal__controls';

    // Format switcher
    const formatGroup = document.createElement('div');
    formatGroup.className = 'pe-share-card-modal__group';
    const formatLabel = document.createElement('span');
    formatLabel.className = 'pe-share-card-modal__label';
    formatLabel.textContent = 'Ukuran';
    const formatRow = document.createElement('div');
    formatRow.className = 'pe-share-card-modal__segmented';
    formatRow.setAttribute('role', 'group');
    formatRow.setAttribute('aria-label', 'Pilih ukuran kartu undangan');

    formatBtns = SHARE_CARD_FORMATS.map((item) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'pe-share-card-modal__pill';
      btn.dataset.format = item.id;
      const nameSpan = document.createElement('span');
      nameSpan.textContent = item.label;
      const ratioSpan = document.createElement('span');
      ratioSpan.className = 'pe-share-card-modal__ratio';
      ratioSpan.textContent = item.ratioLabel;
      btn.appendChild(nameSpan);
      btn.appendChild(ratioSpan);
      btn.addEventListener('click', () => {
        if (currentFormat === item.id) {
          return;
        }
        currentFormat = item.id;
        // Pilihan 2: Custom Canva template is Story 9:16 only; fall back to Senja on Feed 1:1.
        if (currentFormat === 'feed' && currentTheme === 'custom') {
          currentTheme = 'senja';
        }
        setStatus('');
        void paint();
      });
      formatRow.appendChild(btn);
      return btn;
    });

    formatGroup.appendChild(formatLabel);
    formatGroup.appendChild(formatRow);

    if (hasCustomTemplate) {
      const formatNote = document.createElement('p');
      formatNote.className = 'pe-share-card-modal__note';
      formatNote.textContent = 'Desain Acara tersedia khusus ukuran Story 9:16.';
      formatGroup.appendChild(formatNote);
    }

    // Theme switcher
    const themeGroup = document.createElement('div');
    themeGroup.className = 'pe-share-card-modal__group';
    const themeLabel = document.createElement('span');
    themeLabel.className = 'pe-share-card-modal__label';
    themeLabel.textContent = 'Nuansa';
    const themeRow = document.createElement('div');
    themeRow.className = 'pe-share-card-modal__themes';
    themeRow.setAttribute('role', 'group');
    themeRow.setAttribute('aria-label', 'Pilih nuansa warna kartu undangan');

    const themeOptions: Array<{ id: ShareCardTheme; label: string; swatch: string; isImage?: boolean }> = [];
    if (hasCustomTemplate && payload.customTemplate) {
      themeOptions.push({
        id: 'custom',
        label: 'Desain Acara',
        swatch: payload.customTemplate.thumbUrl || payload.customTemplate.imageUrl,
        isImage: true,
      });
    }
    SHARE_CARD_THEMES.forEach((item) => {
      themeOptions.push({ id: item.id, label: item.label, swatch: item.swatch });
    });

    themeBtns = themeOptions.map((item) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'pe-share-card-modal__theme-btn';
      btn.dataset.theme = item.id;
      const swatch = document.createElement('span');
      swatch.className = 'pe-share-card-modal__swatch';
      if (item.isImage) {
        swatch.style.backgroundImage = `url("${item.swatch.replace(/"/g, '\\"')}")`;
        swatch.style.backgroundSize = 'cover';
        swatch.style.backgroundPosition = 'center';
      } else {
        swatch.style.background = item.swatch;
      }
      swatch.setAttribute('aria-hidden', 'true');
      const label = document.createElement('span');
      label.textContent = item.label;
      btn.appendChild(swatch);
      btn.appendChild(label);
      btn.addEventListener('click', () => {
        if (currentTheme === item.id) {
          return;
        }
        currentTheme = item.id;
        // Switching back to Desain Acara restores Story 9:16 automatically.
        if (currentTheme === 'custom' && currentFormat !== 'story') {
          currentFormat = 'story';
        }
        setStatus('');
        void paint();
      });
      themeRow.appendChild(btn);
      return btn;
    });

    themeGroup.appendChild(themeLabel);
    themeGroup.appendChild(themeRow);

    errorEl = document.createElement('p');
    errorEl.className = 'pe-share-card-modal__error';
    errorEl.setAttribute('role', 'alert');
    errorEl.hidden = true;

    statusEl = document.createElement('p');
    statusEl.className = 'pe-share-card-modal__status';
    statusEl.setAttribute('role', 'status');
    statusEl.setAttribute('aria-live', 'polite');
    statusEl.hidden = true;

    const actions = document.createElement('div');
    actions.className = 'pe-share-card-modal__actions';

    const secondaryActions = document.createElement('div');
    secondaryActions.className = 'pe-share-card-modal__actions-secondary';

    if (supportsFileShare) {
      shareBtn = document.createElement('button');
      shareBtn.type = 'button';
      shareBtn.className = 'pe-share-card-modal__btn pe-share-card-modal__btn--primary';
      shareBtn.innerHTML = `${SHARE_ICON}<span>Bagikan Gambar</span>`;
      shareBtn.addEventListener('click', () => void handleNativeShare());
      actions.appendChild(shareBtn);

      downloadBtn = document.createElement('button');
      downloadBtn.type = 'button';
      downloadBtn.className = 'pe-share-card-modal__btn pe-share-card-modal__btn--ghost';
      downloadBtn.innerHTML = `${DOWNLOAD_ICON}<span>Unduh PNG</span>`;
      downloadBtn.addEventListener('click', () => void handleDownload());
      secondaryActions.appendChild(downloadBtn);
    } else {
      downloadBtn = document.createElement('button');
      downloadBtn.type = 'button';
      downloadBtn.className = 'pe-share-card-modal__btn pe-share-card-modal__btn--primary';
      downloadBtn.innerHTML = `${DOWNLOAD_ICON}<span>Unduh PNG (Siap Upload)</span>`;
      downloadBtn.addEventListener('click', () => void handleDownload());
      actions.appendChild(downloadBtn);
    }

    copyBtn = document.createElement('button');
    copyBtn.type = 'button';
    copyBtn.className = 'pe-share-card-modal__btn pe-share-card-modal__btn--ghost';
    copyBtn.innerHTML = COPY_ICON;
    copyBtnLabel = document.createElement('span');
    copyBtnLabel.textContent = 'Salin tautan acara';
    copyBtn.appendChild(copyBtnLabel);
    copyBtn.addEventListener('click', () => void handleCopyEventUrl());
    secondaryActions.appendChild(copyBtn);
    actions.appendChild(secondaryActions);

    const hint = document.createElement('p');
    hint.className = 'pe-share-card-modal__hint';
    hint.textContent =
      'Resolusi tajam 1080px tanpa QR Code — aman diunggah ke Instagram Story, Feed, atau WhatsApp Status.';

    controls.appendChild(formatGroup);
    controls.appendChild(themeGroup);
    controls.appendChild(errorEl);
    controls.appendChild(statusEl);
    controls.appendChild(actions);
    controls.appendChild(hint);

    body.appendChild(stage);
    body.appendChild(controls);

    dialog.appendChild(head);
    dialog.appendChild(body);
    overlay.appendChild(dialog);

    overlay.addEventListener('mousedown', (event) => {
      if (event.target === overlay) {
        close();
      }
    });

    document.addEventListener('keydown', (event) => {
      if (!overlay || overlay.hidden) {
        return;
      }

      if (event.key === 'Escape') {
        event.preventDefault();
        close();
        return;
      }

      if (event.key !== 'Tab') {
        return;
      }

      const nodes = Array.from(overlay.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR)).filter(
        (el) => el.getClientRects().length > 0,
      );
      const first = nodes[0];
      const last = nodes[nodes.length - 1];
      if (!first || !last) {
        return;
      }

      const active = document.activeElement;
      if (event.shiftKey && (active === first || !overlay.contains(active))) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && active === last) {
        event.preventDefault();
        first.focus();
      }
    });

    const mountRoot = document.querySelector('.penalis-event-root') ?? document.body;
    mountRoot.appendChild(overlay);
  }

  triggerBtn.addEventListener('click', () => {
    if (triggerBtn.disabled) {
      return;
    }
    ensureModal();
    if (!overlay) {
      return;
    }
    setError('');
    setStatus('');
    overlay.hidden = false;
    document.body.style.overflow = 'hidden';
    syncButtons();
    void paint();
    closeBtn?.focus();
  });
}
