import { BrowserQRCodeReader, IScannerControls } from '@zxing/browser';

interface CheckinConfig {
  endpoint: string;
  manualEndpoint: string;
  nonce: string;
}

interface CheckinParticipant {
  name: string;
  instagram?: string;
  attendanceCategory: string;
  ticketCode: string;
  eventTitle: string;
  checkedInAt?: string;
}

interface CheckinResponse {
  ok: boolean;
  code: 'checked_in' | 'already_checked_in' | 'cancelled' | 'invalid' | string;
  message: string;
  participant?: CheckinParticipant;
  confirmation?: string;
}

interface ManualConfirmation {
  ticket_code: string;
  confirmation: string;
}

function loadConfig(): CheckinConfig | null {
  const el = document.getElementById('penalis-event-checkin-data');
  if (!el || !el.textContent) {
    return null;
  }
  try {
    return JSON.parse(el.textContent) as CheckinConfig;
  } catch {
    return null;
  }
}

function playBeep(kind: 'success' | 'warn' | 'error'): void {
  try {
    const AudioCtx = window.AudioContext || (window as unknown as { webkitAudioContext: typeof AudioContext }).webkitAudioContext;
    if (!AudioCtx) {
      return;
    }
    const ctx = new AudioCtx();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.connect(gain);
    gain.connect(ctx.destination);

    if (kind === 'success') {
      osc.type = 'sine';
      osc.frequency.setValueAtTime(784, ctx.currentTime);
      osc.frequency.setValueAtTime(1046, ctx.currentTime + 0.08);
      gain.gain.setValueAtTime(0.14, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.24);
      osc.start();
      osc.stop(ctx.currentTime + 0.25);
    } else {
      osc.type = 'triangle';
      osc.frequency.setValueAtTime(kind === 'warn' ? 440 : 280, ctx.currentTime);
      gain.gain.setValueAtTime(0.16, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.28);
      osc.start();
      osc.stop(ctx.currentTime + 0.3);
    }
  } catch {
    // Audio feedback is optional
  }
}

function escapeHtml(value: string): string {
  return value
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

async function requestCheckin(endpoint: string, nonce: string, params: Record<string, string>): Promise<CheckinResponse> {
  const response = await fetch(endpoint, {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-WP-Nonce': nonce,
    },
    body: JSON.stringify(params),
  });

  return response.json().catch(() => ({
    ok: false,
    code: 'invalid',
    message: 'Respons server tidak valid.',
  })) as Promise<CheckinResponse>;
}

function initCheckinScanner(): void {
  const config = loadConfig();
  if (!config) {
    return;
  }

  const videoEl = document.getElementById('pe-scanner-video') as HTMLVideoElement | null;
  const statusEl = document.getElementById('pe-scanner-status');
  const toggleBtn = document.getElementById('pe-scanner-toggle-btn') as HTMLButtonElement | null;
  const cameraSelect = document.getElementById('pe-camera-select') as HTMLSelectElement | null;
  const cameraModeBtn = document.getElementById('pe-mode-camera') as HTMLButtonElement | null;
  const usbModeBtn = document.getElementById('pe-mode-usb') as HTMLButtonElement | null;
  const cameraPanel = document.getElementById('pe-camera-panel');
  const usbPanel = document.getElementById('pe-usb-panel');
  const usbForm = document.getElementById('pe-usb-checkin-form') as HTMLFormElement | null;
  const usbInput = document.getElementById('pe-usb-ticket') as HTMLInputElement | null;
  const usbSubmit = document.getElementById('pe-usb-submit') as HTMLButtonElement | null;
  const resultEl = document.getElementById('pe-checkin-result');
  const manualForm = document.getElementById('pe-manual-checkin-form') as HTMLFormElement | null;
  const manualInput = document.getElementById('pe-manual-ticket-code') as HTMLInputElement | null;
  const manualBtn = document.getElementById('pe-manual-submit-btn') as HTMLButtonElement | null;
  const manualResult = document.getElementById('pe-manual-result');
  const manualActions = document.getElementById('pe-manual-actions');
  const manualConfirm = document.getElementById('pe-manual-confirm-btn') as HTMLButtonElement | null;
  const historyList = document.getElementById('pe-history-list');
  const historyCount = document.getElementById('pe-history-count');

  const reader = new BrowserQRCodeReader();
  let controls: IScannerControls | null = null;
  let mode: 'camera' | 'usb' = 'camera';
  let cameraAttempt = 0;
  let cameraStarting = false;
  let scanning = false;
  let inFlight = false;
  let lastToken = '';
  let lastTokenAt = 0;
  let totalAttempts = 0;
  const cameraReady = 'Kamera aktif — arahkan ke QR Code tiket peserta';
  const usbReady = 'Scanner USB siap — arahkan QR Code tiket ke scanner';

  const setStatus = (text: string) => {
    if (statusEl) {
      statusEl.textContent = text;
    }
  };

  const appendHistory = (res: CheckinResponse) => {
    if (!historyList) {
      return;
    }
    if (totalAttempts === 0) {
      historyList.innerHTML = '';
    }
    totalAttempts += 1;
    if (historyCount) {
      historyCount.textContent = `${totalAttempts} percobaan`;
    }

    const now = new Date();
    const timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    const badgeClass =
      res.code === 'checked_in'
        ? 'pe-badge--open'
        : res.code === 'already_checked_in'
          ? 'pe-badge--full'
          : 'pe-badge--cancelled';
    const badgeLabel =
      res.code === 'checked_in'
        ? 'Hadir'
        : res.code === 'already_checked_in'
          ? 'Sudah Hadir'
          : 'Ditolak';

    const title = res.participant
      ? `${res.participant.name} (${res.participant.ticketCode})`
      : res.message;

    const li = document.createElement('li');
    li.className = 'pe-history-item';
    li.innerHTML = `
      <div>
        <strong>${escapeHtml(title)}</strong>
        <div class="pe-muted">${escapeHtml(timeStr)}${res.participant ? ` &middot; ${escapeHtml(res.participant.attendanceCategory)}` : ''}</div>
      </div>
      <span class="pe-badge ${badgeClass}">${badgeLabel}</span>
    `;
    historyList.prepend(li);
  };

  const renderResult = (target: HTMLElement | null, res: CheckinResponse) => {
    if (!target) {
      return;
    }
    const tone =
      res.ok && res.code === 'checked_in'
        ? 'success'
        : res.code === 'already_checked_in'
          ? 'warning'
          : res.code === 'ready'
            ? 'info'
            : 'danger';

    target.className = `pe-checkin-result pe-checkin-result--${tone}`;
    target.hidden = false;

    const p = res.participant;
    const metaHtml = p
      ? `<p class="pe-checkin-result__meta">
          <strong>${escapeHtml(p.name)}</strong>${p.instagram ? ` (${escapeHtml(p.instagram)})` : ''}<br>
          ${escapeHtml(p.attendanceCategory)} &middot; <code>${escapeHtml(p.ticketCode)}</code><br>
          <span>${escapeHtml(p.eventTitle)}</span>
        </p>`
      : '';

    target.innerHTML = `
      <p class="pe-checkin-result__title">${escapeHtml(res.message)}</p>
      ${metaHtml}
    `;
  };

  const submitToken = async (rawValue: string): Promise<void> => {
    const trimmed = rawValue.trim();
    if (!trimmed) {
      return;
    }

    const now = Date.now();
    if (trimmed === lastToken && now - lastTokenAt < 3500) {
      return;
    }
    if (inFlight) {
      return;
    }

    inFlight = true;
    const source = mode;
    lastToken = trimmed;
    lastTokenAt = now;
    if (usbInput && usbSubmit) {
      usbInput.readOnly = true;
      usbSubmit.disabled = true;
    }
    setStatus('Memverifikasi tiket...');

    try {
      const data = await requestCheckin(config.endpoint, config.nonce, { token: trimmed });
      renderResult(resultEl, data);
      appendHistory(data);

      if (data.ok && data.code === 'checked_in') {
        playBeep('success');
      } else if (data.code === 'already_checked_in') {
        playBeep('warn');
      } else {
        playBeep('error');
      }
    } catch {
      if (source === 'usb') {
        lastToken = '';
      }
      const errRes: CheckinResponse = {
        ok: false,
        code: 'network_error',
        message: 'Koneksi gagal. Periksa jaringan lalu coba pindai lagi.',
      };
      renderResult(resultEl, errRes);
      playBeep('error');
    } finally {
      inFlight = false;
      if (usbInput && usbSubmit) {
        usbInput.readOnly = false;
        usbSubmit.disabled = false;
      }
      if (mode === 'usb') {
        setStatus(usbReady);
      } else if (scanning) {
        setStatus(cameraReady);
      }
    }
  };

  const stopCamera = () => {
    cameraAttempt += 1;
    if (controls) {
      controls.stop();
      controls = null;
    }
    scanning = false;
    if (toggleBtn) {
      toggleBtn.textContent = 'Aktifkan Kamera';
    }
    setStatus('Kamera nonaktif. Klik Aktifkan Kamera untuk mulai memindai.');
  };

  const startCamera = async (preferredDeviceId?: string) => {
    if (!videoEl || mode !== 'camera' || cameraStarting) {
      return;
    }
    stopCamera();
    const attempt = cameraAttempt;
    cameraStarting = true;
    if (toggleBtn) {
      toggleBtn.disabled = true;
    }
    setStatus('Meminta izin akses kamera...');

    try {
      const devices = await BrowserQRCodeReader.listVideoInputDevices();
      if (attempt !== cameraAttempt) {
        return;
      }
      if (cameraSelect && devices.length > 0) {
        cameraSelect.innerHTML = '';
        devices.forEach((dev, idx) => {
          const opt = document.createElement('option');
          opt.value = dev.deviceId;
          opt.textContent = dev.label || `Kamera ${idx + 1}`;
          cameraSelect.appendChild(opt);
        });
        cameraSelect.hidden = devices.length <= 1;
      }

      let deviceId = preferredDeviceId;
      if (!deviceId && devices.length > 0) {
        const rear = devices.find((d) => /back|rear|environment/i.test(d.label));
        deviceId = rear ? rear.deviceId : devices[0].deviceId;
      }
      if (cameraSelect && deviceId) {
        cameraSelect.value = deviceId;
      }

      const newControls = await reader.decodeFromVideoDevice(deviceId, videoEl, (result) => {
        if (result && attempt === cameraAttempt) {
          void submitToken(result.getText());
        }
      });
      if (attempt !== cameraAttempt) {
        newControls.stop();
        return;
      }
      controls = newControls;

      scanning = true;
      if (toggleBtn) {
        toggleBtn.textContent = 'Hentikan Kamera';
      }
      if (!inFlight) {
        setStatus(cameraReady);
      }
    } catch {
      if (attempt === cameraAttempt) {
        scanning = false;
        if (toggleBtn) {
          toggleBtn.textContent = 'Coba Aktifkan Kamera';
        }
        setStatus('Kamera tidak tersedia atau izin ditolak. Gunakan Scanner USB atau Input Manual.');
      }
    } finally {
      cameraStarting = false;
      if (toggleBtn) {
        toggleBtn.disabled = false;
      }
    }
  };

  if (toggleBtn) {
    toggleBtn.disabled = false;
    toggleBtn.addEventListener('click', () => {
      if (scanning) {
        stopCamera();
      } else {
        void startCamera(cameraSelect?.value || undefined);
      }
    });
  }

  if (cameraSelect) {
    cameraSelect.addEventListener('change', () => {
      if (scanning) {
        void startCamera(cameraSelect.value);
      }
    });
  }

  if (cameraModeBtn && usbModeBtn && cameraPanel && usbPanel && usbForm && usbInput && usbSubmit) {
    const changeMode = (nextMode: typeof mode) => {
      if (nextMode !== mode) {
        stopCamera();
        mode = nextMode;
        const useUsb = mode === 'usb';
        cameraModeBtn.setAttribute('aria-pressed', String(!useUsb));
        usbModeBtn.setAttribute('aria-pressed', String(useUsb));
        cameraPanel.hidden = useUsb;
        usbPanel.hidden = !useUsb;
        usbInput.value = '';
        if (useUsb) {
          setStatus(inFlight ? 'Memverifikasi tiket...' : usbReady);
        }
      }
      if (mode === 'usb') {
        usbInput.focus();
      }
    };
    cameraModeBtn.addEventListener('click', () => changeMode('camera'));
    usbModeBtn.addEventListener('click', () => changeMode('usb'));
    usbForm.addEventListener('submit', (event) => {
      event.preventDefault();
      if (mode !== 'usb' || inFlight || !usbInput.value.trim()) {
        return;
      }
      const value = usbInput.value;
      usbInput.value = '';
      usbInput.focus();
      void submitToken(value);
    });
    usbForm.closest('.penalis-event-root')?.addEventListener('click', (event) => {
      const target = event.target;
      if (mode !== 'usb' || !(event instanceof MouseEvent) || event.detail === 0 || event.defaultPrevented || !(target instanceof Element)) {
        return;
      }
      // Leave intentional interactions and text selection alone.
      if (target.closest('a, button, input, select, textarea, label, summary, [contenteditable], [tabindex], [role="button"], [role="link"]') || window.getSelection()?.isCollapsed === false) {
        return;
      }
      usbInput.focus({ preventScroll: true });
    });
    cameraModeBtn.disabled = false;
    usbModeBtn.disabled = false;
    usbSubmit.disabled = false;
  }

  if (manualForm && manualInput && manualBtn && manualResult && manualActions && manualConfirm) {
    let pending: ManualConfirmation | null = null;

    const submitManual = async (confirmation?: ManualConfirmation): Promise<void> => {
      const code = confirmation?.ticket_code ?? manualInput.value.trim();
      if (!code || manualBtn.disabled) {
        return;
      }
      pending = null;
      manualBtn.disabled = true;
      manualConfirm.disabled = true;
      manualInput.readOnly = true;
      const actionBtn = confirmation ? manualConfirm : manualBtn;
      const actionLabel = actionBtn.textContent;
      actionBtn.textContent = confirmation ? 'Mencatat...' : 'Mencari...';

      try {
        const data = await requestCheckin(config.manualEndpoint, config.nonce, {
          ticket_code: code,
          ...(confirmation ? { confirmation: confirmation.confirmation } : {}),
        });
        renderResult(manualResult, data);
        if (!confirmation && data.ok && data.code === 'ready' && data.participant && data.confirmation) {
          pending = { ticket_code: data.participant.ticketCode, confirmation: data.confirmation };
        }
        if (confirmation) {
          appendHistory(data);
          if (data.code === 'checked_in') {
            manualInput.value = '';
            playBeep('success');
          } else {
            playBeep(data.code === 'already_checked_in' ? 'warn' : 'error');
          }
        }
      } catch {
        renderResult(manualResult, {
          ok: false,
          code: 'network_error',
          message: 'Koneksi gagal. Periksa jaringan lalu cari tiket lagi.',
        });
      } finally {
        actionBtn.textContent = actionLabel;
        manualBtn.disabled = false;
        manualConfirm.disabled = false;
        manualInput.readOnly = false;
        manualActions.hidden = !pending;
        if (pending) {
          manualResult.focus();
        } else {
          manualInput.focus();
        }
      }
    };

    manualInput.addEventListener('input', () => {
      pending = null;
      manualActions.hidden = true;
      manualResult.hidden = true;
    });
    manualForm.addEventListener('submit', (event) => {
      event.preventDefault();
      void submitManual();
    });
    manualConfirm.addEventListener('click', () => {
      if (pending) {
        void submitManual(pending);
      }
    });
    manualBtn.disabled = false;
  }
}

initCheckinScanner();
