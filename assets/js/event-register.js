/**
 * Public event registration form handler + accessible QRIS modal controller.
 */
(function () {
	'use strict';

	// QRIS Donation Dialog
	var qrisDialog = document.getElementById('pe-qris-dialog');
	if (qrisDialog && typeof qrisDialog.showModal === 'function') {
		document.querySelectorAll('[data-pe-open-qris]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				qrisDialog.showModal();
			});
		});

		document.querySelectorAll('[data-pe-close-qris]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				qrisDialog.close();
			});
		});

		qrisDialog.addEventListener('click', function (ev) {
			if (ev.target === qrisDialog) {
				qrisDialog.close();
			}
		});
	}

	// Registration Form
	var form = document.getElementById('pe-register-form');
	if (!form) {
		return;
	}

	var alertBox = document.getElementById('pe-form-alert');
	var submitBtn = document.getElementById('pe-submit-btn');
	var defaultBtnText = submitBtn ? submitBtn.textContent : 'Daftar';

	function clearErrors() {
		if (alertBox) {
			alertBox.hidden = true;
			alertBox.textContent = '';
		}
		form.querySelectorAll('.pe-field-error').forEach(function (el) {
			el.hidden = true;
			el.textContent = '';
		});
	}

	function showFieldError(field, message) {
		var el = document.getElementById('pe-error-' + field);
		if (el) {
			el.textContent = message;
			el.hidden = false;
			var input = form.querySelector('[name="' + field + '"]');
			if (input && typeof input.focus === 'function') {
				input.focus();
			}
			return;
		}
		showAlert(message);
	}

	function showAlert(message) {
		if (!alertBox) {
			return;
		}
		alertBox.textContent = message;
		alertBox.hidden = false;
		alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
	}

	function setLoading(loading) {
		if (!submitBtn) {
			return;
		}
		submitBtn.disabled = loading;
		submitBtn.textContent = loading ? 'Memproses pendaftaran...' : defaultBtnText;
	}

	form.addEventListener('submit', function (event) {
		event.preventDefault();
		clearErrors();

		var endpoint = form.getAttribute('data-endpoint') || '';
		var editionId = parseInt(form.getAttribute('data-edition-id') || '0', 10);
		var data = new FormData(form);

		var payload = {
			edition_id: editionId,
			name: String(data.get('name') || '').trim(),
			instagram: String(data.get('instagram') || '').trim(),
			phone: String(data.get('phone') || '').trim(),
			attendance_category: String(data.get('attendance_category') || '').trim(),
			email: String(data.get('email') || '').trim(),
			notes: String(data.get('notes') || '').trim(),
			website: String(data.get('website') || '').trim(),
			privacy_consent: Boolean(data.get('privacy_consent'))
		};

		if (payload.name.length < 2) {
			showFieldError('name', 'Masukkan nama kamu (minimal 2 karakter).');
			return;
		}
		if (!payload.instagram) {
			showFieldError('instagram', 'Username Instagram wajib diisi.');
			return;
		}
		if (!payload.phone) {
			showFieldError('phone', 'Nomor HP / WhatsApp wajib diisi.');
			return;
		}
		if (!payload.privacy_consent) {
			showFieldError('privacy_consent', form.getAttribute('data-consent-error') || 'Centang kotak persetujuan sebelum mendaftar.');
			return;
		}

		setLoading(true);

		fetch(endpoint, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'Accept': 'application/json'
			},
			body: JSON.stringify(payload)
		})
			.then(function (response) {
				return response.json().catch(function () {
					return { ok: false, message: 'Terjadi kesalahan pada server.' };
				}).then(function (json) {
					return { status: response.status, body: json };
				});
			})
			.then(function (res) {
				if (res.body && res.body.ok && res.body.ticketUrl) {
					window.location.assign(res.body.ticketUrl + '#pendaftaran-berhasil');
					return;
				}

				setLoading(false);
				var message = (res.body && res.body.message) ? res.body.message : 'Gagal mengirim pendaftaran. Silakan coba lagi.';
				if (res.body && res.body.field) {
					showFieldError(res.body.field, message);
				} else {
					showAlert(message);
				}
			})
			.catch(function () {
				setLoading(false);
				showAlert('Koneksi terganggu. Periksa jaringanmu dan silakan coba lagi.');
			});
	});
})();
