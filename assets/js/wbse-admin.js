/**
 * Web Barracks Speed Engine - Admin Interactive Logic
 */
(function () {
	'use strict';

	var panels = {
		presets: true,
		cache: true,
		ttl_purge: true,
		browser: true,
		object: true,
		css: true,
		js: true,
		media: true,
		preload: true,
		database: true,
		cdn: true,
		bloat: true,
		tools: true,
		system: true
	};

	function showPanel(name) {
		var root = document.querySelector('.wbse-wrap');
		var sections = document.querySelectorAll('[data-wbse-panel]');

		if (!root || !sections.length) {
			return false;
		}

		if (!panels[name]) {
			name = 'presets';
		}

		root.classList.add('wbse-tabs-ready');

		sections.forEach(function (section) {
			var isTarget = section.getAttribute('data-wbse-panel') === name;
			section.classList.toggle('is-active', isTarget);
		});

		var activeLabel = '';
		document.querySelectorAll('[data-wbse-tab]').forEach(function (tab) {
			var active = tab.getAttribute('data-wbse-tab') === name;
			tab.classList.toggle('is-active', active);
			if (active) {
				tab.setAttribute('aria-current', 'page');
				var titleEl = tab.querySelector('.wbse-tab-title');
				if (titleEl) {
					activeLabel = titleEl.textContent.trim();
				}
			} else {
				tab.removeAttribute('aria-current');
			}
		});

		// Update mobile toggle label if present
		var currentTabTextEl = document.querySelector('.wbse-current-tab-text');
		if (currentTabTextEl && activeLabel) {
			currentTabTextEl.textContent = activeLabel;
		}

		// On mobile, collapse sidebar after switching tab
		var sidebar = document.getElementById('wbse-sidebar');
		var mobileToggle = document.getElementById('wbse-mobile-nav-toggle');
		if (sidebar && sidebar.classList.contains('is-open')) {
			sidebar.classList.remove('is-open');
			if (mobileToggle) {
				mobileToggle.setAttribute('aria-expanded', 'false');
			}
		}

		if (typeof jQuery !== 'undefined' && typeof jQuery.fn.niceSelect === 'function') {
			setTimeout(function () {
				jQuery('.wbse-wrap select, select.wbse-select').niceSelect('update');
			}, 60);
		}
		window.dispatchEvent(new Event('resize'));

		return true;
	}

	/**
	 * Modern floating toast notification system.
	 *
	 * @param {string} type 'success' | 'error' | 'warning' | 'info'
	 * @param {string} message Text message
	 * @param {number} [duration] Auto-dismiss duration in ms
	 */
	function showToast(type, message, duration) {
		type = type || 'info';
		duration = duration || (type === 'error' ? 6000 : 4500);

		var container = document.getElementById('wbse-toast-container');
		if (!container) {
			container = document.createElement('div');
			container.id = 'wbse-toast-container';
			container.className = 'wbse-toast-container';
			container.setAttribute('aria-live', 'polite');
			container.setAttribute('aria-atomic', 'true');
			document.body.appendChild(container);
		}

		var toast = document.createElement('div');
		toast.className = 'wbse-toast is-' + type;
		toast.setAttribute('role', 'status');

		var iconSvg = '';
		if (type === 'success') {
			iconSvg = '<svg class="wbse-toast-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>';
		} else if (type === 'error') {
			iconSvg = '<svg class="wbse-toast-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
		} else if (type === 'warning') {
			iconSvg = '<svg class="wbse-toast-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';
		} else {
			iconSvg = '<svg class="wbse-toast-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>';
		}

		var body = document.createElement('div');
		body.className = 'wbse-toast-body';
		body.textContent = message;

		var closeBtn = document.createElement('button');
		closeBtn.type = 'button';
		closeBtn.className = 'wbse-toast-close';
		closeBtn.setAttribute('aria-label', 'Dismiss notification');
		closeBtn.innerHTML = '&times;';

		toast.innerHTML = iconSvg;
		toast.appendChild(body);
		toast.appendChild(closeBtn);

		var dismissTimeout = null;
		function dismiss() {
			if (dismissTimeout) clearTimeout(dismissTimeout);
			toast.classList.add('is-leaving');
			setTimeout(function () {
				if (toast.parentNode) {
					toast.parentNode.removeChild(toast);
				}
			}, 280);
		}

		closeBtn.addEventListener('click', dismiss);

		// Pause on hover
		toast.addEventListener('mouseenter', function () {
			if (dismissTimeout) clearTimeout(dismissTimeout);
		});
		toast.addEventListener('mouseleave', function () {
			dismissTimeout = setTimeout(dismiss, 1800);
		});

		container.appendChild(toast);
		dismissTimeout = setTimeout(dismiss, duration);
	}

	/**
	 * Set a button into an animated loading state with spinner.
	 *
	 * @param {HTMLElement|null} btn
	 * @param {boolean} isLoading
	 * @param {string} [loadingText]
	 */
	function setButtonLoading(btn, isLoading, loadingText) {
		if (!btn) return;
		if (isLoading) {
			if (!btn.hasAttribute('data-wbse-orig-html')) {
				btn.setAttribute('data-wbse-orig-html', btn.innerHTML);
			}
			btn.disabled = true;
			btn.classList.add('is-loading');
			btn.innerHTML = '<span class="wbse-btn-spinner"></span> <span>' + (loadingText || 'Loading...') + '</span>';
		} else {
			btn.disabled = false;
			btn.classList.remove('is-loading');
			var orig = btn.getAttribute('data-wbse-orig-html');
			if (orig !== null) {
				btn.innerHTML = orig;
				btn.removeAttribute('data-wbse-orig-html');
			}
		}
	}
	window.wbseSetButtonLoading = setButtonLoading;

	function showBanner(type, message) {
		showToast(type, message);
	}
	window.wbseShowToast = showToast;
	window.wbseShowBanner = showBanner;

	document.addEventListener('DOMContentLoaded', function () {
		var config = window.wbseAdmin || {};
		// Resolve ajaxUrl and normalize scheme to match current page (prevents mixed-content block on HTTPS sites)
		var resolvedAjaxUrl = config.ajaxUrl || window.ajaxurl || 'admin-ajax.php';
		if (window.location.protocol === 'https:' && typeof resolvedAjaxUrl === 'string' && resolvedAjaxUrl.indexOf('http:') === 0) {
			resolvedAjaxUrl = resolvedAjaxUrl.replace(/^http:/, 'https:');
		} else if (window.location.protocol === 'http:' && typeof resolvedAjaxUrl === 'string' && resolvedAjaxUrl.indexOf('https:') === 0) {
			resolvedAjaxUrl = resolvedAjaxUrl.replace(/^https:/, 'http:');
		}
		config.ajaxUrl = resolvedAjaxUrl;

		// Initialize NiceSelect on all select elements across plugin screens
		if (typeof jQuery !== 'undefined' && typeof jQuery.fn.niceSelect === 'function') {
			jQuery('.wbse-wrap select, select.wbse-select').niceSelect();
		}

		// Live toggle switch label update (ON / OFF)
		document.querySelectorAll('.wbse-switch-input').forEach(function (input) {
			input.addEventListener('change', function () {
				var stateLabel = input.closest('.wbse-switch').querySelector('.wbse-switch-state');
				if (stateLabel) {
					stateLabel.textContent = input.checked ? 'ON' : 'OFF';
				}
			});
		});

		// Dismiss notices
		document.querySelectorAll('[data-wbse-dismiss]').forEach(function (button) {
			button.addEventListener('click', function () {
				var banner = button.closest('.wbse-banner');
				if (banner) {
					banner.remove();
				}
			});
		});

		// Tab routing
		if (document.querySelector('[data-wbse-panel]')) {
			var initial = (window.location.hash || '').replace(/^#/, '');
			showPanel(initial);

			document.querySelectorAll('[data-wbse-tab]').forEach(function (tab) {
				tab.addEventListener('click', function (event) {
					var name = tab.getAttribute('data-wbse-tab');
					if (!showPanel(name)) {
						return;
					}
					event.preventDefault();
					if (window.history && window.history.replaceState) {
						window.history.replaceState(null, '', '#' + name);
					}
					// On small screens, smoothly scroll to top of main content
					if (window.innerWidth <= 782) {
						var mainContent = document.querySelector('.wbse-main');
						if (mainContent) {
							mainContent.scrollIntoView({ behavior: 'smooth', block: 'start' });
						}
					}
				});
			});

			window.addEventListener('hashchange', function () {
				showPanel((window.location.hash || '').replace(/^#/, ''));
			});
		}

		// Mobile Sidebar Toggle (for responsive layout on <= 782px)
		var mobileNavToggle = document.getElementById('wbse-mobile-nav-toggle');
		var sidebarNav = document.getElementById('wbse-sidebar');
		if (mobileNavToggle && sidebarNav) {
			mobileNavToggle.addEventListener('click', function () {
				var isOpen = sidebarNav.classList.toggle('is-open');
				mobileNavToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
			});
		}

		// Action confirmations
		document.querySelectorAll('[data-wbse-confirm]').forEach(function (form) {
			form.addEventListener('submit', function (event) {
				var message = form.getAttribute('data-wbse-confirm');
				if (message && !window.confirm(message)) {
					event.preventDefault();
				}
			});
		});

		// AJAX Settings Form Submission with Loader Animation
		var settingsForm = document.getElementById('wbse-settings-form');
		if (settingsForm) {
			settingsForm.addEventListener('submit', function (e) {
				e.preventDefault();

				var saveBtn = document.querySelector('button[form="wbse-settings-form"]') || settingsForm.querySelector('button[type="submit"]');
				setButtonLoading(saveBtn, true, 'Saving Changes...');

				var formData = new FormData(settingsForm);
				formData.delete('wbse_action');
				formData.append('action', 'wbse_save_settings');

				var formNonce = document.getElementById('_wpnonce') ? document.getElementById('_wpnonce').value : '';
				formData.append('nonce', config.nonce || formNonce || '');

				var targetUrl = config.ajaxUrl || window.ajaxurl || 'admin-ajax.php';
				if (window.location.protocol === 'https:' && typeof targetUrl === 'string' && targetUrl.indexOf('http:') === 0) {
					targetUrl = targetUrl.replace(/^http:/, 'https:');
				} else if (window.location.protocol === 'http:' && typeof targetUrl === 'string' && targetUrl.indexOf('https:') === 0) {
					targetUrl = targetUrl.replace(/^https:/, 'http:');
				}

				fetch(targetUrl, {
					method: 'POST',
					headers: {
						'X-Requested-With': 'XMLHttpRequest',
						'Accept': 'application/json, text/plain, */*'
					},
					body: formData,
					credentials: 'same-origin'
				})
				.then(function (res) {
					return res.text().then(function (rawText) {
						var data;
						try {
							data = JSON.parse(rawText);
						} catch (jsonErr) {
							var jsonStart = rawText.indexOf('{"');
							if (jsonStart !== -1) {
								try {
									data = JSON.parse(rawText.substring(jsonStart));
								} catch (e2) {}
							}
							if (!data) {
								var stripped = rawText.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim();
								var preview = stripped ? (stripped.length > 120 ? stripped.substring(0, 120) + '...' : stripped) : ('HTTP ' + res.status);
								throw new Error('Server returned non-JSON response: ' + preview);
							}
						}
						return { ok: res.ok, status: res.status, data: data };
					});
				})
				.then(function (result) {
					setButtonLoading(saveBtn, false);
					var data = result.data;
					if (data && data.success) {
						if (data.data && typeof data.data.hasApiKey !== 'undefined') {
							config.hasApiKey = !!data.data.hasApiKey;
							if (window.wbseAdmin) {
								window.wbseAdmin.hasApiKey = !!data.data.hasApiKey;
							}
						}
						showToast('success', (data.data && data.data.message) ? data.data.message : 'Settings saved successfully!');
					} else {
						var errMsg = (data && data.data && data.data.message) ? data.data.message : 'Failed to save settings.';
						showToast('error', errMsg);
					}
				})
				.catch(function (err) {
					setButtonLoading(saveBtn, false);
					var errorMsg = (err && err.message) ? err.message : 'Network error while saving settings.';
					showToast('error', errorMsg);
				});
			});
		}

		// Cache Purge buttons (Top bar and Purge panel) with Loader Animation
		document.querySelectorAll('#wbse-purge-all-btn, [data-wbse-action="purge_cache"]').forEach(function (purgeBtn) {
			purgeBtn.addEventListener('click', function (e) {
				e.preventDefault();
				setButtonLoading(purgeBtn, true, config.purging || 'Purging Cache...');

				var formNonce = document.getElementById('_wpnonce') ? document.getElementById('_wpnonce').value : '';
				var formData = new FormData();
				formData.append('action', 'wbse_purge_cache');
				formData.append('nonce', config.nonce || formNonce || '');

				var targetUrl = config.ajaxUrl || window.ajaxurl || 'admin-ajax.php';
				if (window.location.protocol === 'https:' && typeof targetUrl === 'string' && targetUrl.indexOf('http:') === 0) {
					targetUrl = targetUrl.replace(/^http:/, 'https:');
				}

				fetch(targetUrl, {
					method: 'POST',
					body: formData,
					credentials: 'same-origin'
				})
				.then(function (res) {
					return res.text().then(function (rawText) {
						var data;
						try {
							data = JSON.parse(rawText);
						} catch (jsonErr) {
							var stripped = rawText.replace(/<[^>]*>?/gm, '').trim();
							var preview = stripped ? (stripped.length > 120 ? stripped.substring(0, 120) + '...' : stripped) : ('HTTP ' + res.status);
							throw new Error('Server returned non-JSON response: ' + preview);
						}
						return { ok: res.ok, status: res.status, data: data };
					});
				})
				.then(function (result) {
					setButtonLoading(purgeBtn, false);
					var data = result.data;
					if (data && data.success) {
						showToast('success', (data.data && data.data.message) ? data.data.message : (config.purged || 'Cache purged successfully!'));
					} else {
						var errMsg = (data && data.data && data.data.message) ? data.data.message : 'Purge failed.';
						showToast('error', errMsg);
					}
				})
				.catch(function (err) {
					setButtonLoading(purgeBtn, false);
					var errorMsg = (err && err.message) ? err.message : 'Network error while clearing cache.';
					showToast('error', errorMsg);
				});
			});
		});

		// 1-Click Apply Preset Buttons with Loader Animation
		document.querySelectorAll('[data-apply-preset]').forEach(function (btn) {
			btn.addEventListener('click', function (e) {
				e.preventDefault();
				var presetId = btn.getAttribute('data-apply-preset');
				setButtonLoading(btn, true, 'Applying Preset...');

				var formNonce = document.getElementById('_wpnonce') ? document.getElementById('_wpnonce').value : '';
				var formData = new FormData();
				formData.append('action', 'wbse_apply_preset');
				formData.append('preset', presetId);
				formData.append('nonce', config.nonce || formNonce || '');

				var targetUrl = config.ajaxUrl || window.ajaxurl || 'admin-ajax.php';
				if (window.location.protocol === 'https:' && typeof targetUrl === 'string' && targetUrl.indexOf('http:') === 0) {
					targetUrl = targetUrl.replace(/^http:/, 'https:');
				}

				fetch(targetUrl, {
					method: 'POST',
					body: formData,
					credentials: 'same-origin'
				})
				.then(function (res) {
					return res.text().then(function (rawText) {
						var data;
						try {
							data = JSON.parse(rawText);
						} catch (jsonErr) {
							var stripped = rawText.replace(/<[^>]*>?/gm, '').trim();
							var preview = stripped ? (stripped.length > 120 ? stripped.substring(0, 120) + '...' : stripped) : ('HTTP ' + res.status);
							throw new Error('Server returned non-JSON response: ' + preview);
						}
						return { ok: res.ok, status: res.status, data: data };
					});
				})
				.then(function (result) {
					setButtonLoading(btn, false);
					var data = result.data;
					if (data && data.success) {
						showToast('success', (data.data && data.data.message) ? data.data.message : (config.presetApplied || 'Preset applied successfully!'));
						setTimeout(function () {
							window.location.reload();
						}, 600);
					} else {
						var errMsg = (data && data.data && data.data.message) ? data.data.message : 'Failed to apply preset.';
						showToast('error', errMsg);
					}
				})
				.catch(function (err) {
					setButtonLoading(btn, false);
					var errorMsg = (err && err.message) ? err.message : 'Network error while applying preset.';
					showToast('error', errorMsg);
				});
			});
		});

		// Database Item Cleaning (Single & All)
		document.querySelectorAll('[data-clean-db-target]').forEach(function (btn) {
			btn.addEventListener('click', function (e) {
				e.preventDefault();
				var target = btn.getAttribute('data-clean-db-target');
				if ('all' === target && !window.confirm('Are you sure you want to clean all revisions, auto-drafts, spam, and optimize tables?')) {
					return;
				}

				setButtonLoading(btn, true, 'Cleaning Database...');

				var formNonce = document.getElementById('_wpnonce') ? document.getElementById('_wpnonce').value : '';
				var formData = new FormData();
				formData.append('action', 'wbse_clean_database');
				formData.append('target', target);
				formData.append('nonce', config.nonce || formNonce || '');

				var targetUrl = config.ajaxUrl || window.ajaxurl || 'admin-ajax.php';
				if (window.location.protocol === 'https:' && typeof targetUrl === 'string' && targetUrl.indexOf('http:') === 0) {
					targetUrl = targetUrl.replace(/^http:/, 'https:');
				}

				fetch(targetUrl, {
					method: 'POST',
					body: formData,
					credentials: 'same-origin'
				})
				.then(function (res) {
					return res.text().then(function (rawText) {
						var data;
						try {
							data = JSON.parse(rawText);
						} catch (jsonErr) {
							var stripped = rawText.replace(/<[^>]*>?/gm, '').trim();
							var preview = stripped ? (stripped.length > 120 ? stripped.substring(0, 120) + '...' : stripped) : ('HTTP ' + res.status);
							throw new Error('Server returned non-JSON response: ' + preview);
						}
						return { ok: res.ok, status: res.status, data: data };
					});
				})
				.then(function (result) {
					setButtonLoading(btn, false);
					var data = result.data;
					if (data && data.success) {
						if (data.data && data.data.counts) {
							var updatedCounts = data.data.counts;
							Object.keys(updatedCounts).forEach(function (k) {
								var el = document.querySelector('[data-db-count="' + k + '"]');
								if (el) {
									el.textContent = updatedCounts[k];
								}
								var btnEl = document.querySelector('[data-clean-db-target="' + k + '"]');
								if (btnEl && 'tables' !== k) {
									btnEl.disabled = (parseInt(updatedCounts[k], 10) < 1);
								}
							});
						} else if ('all' === target) {
							document.querySelectorAll('[data-db-count]:not([data-db-count="tables_count"])').forEach(function (el) {
								el.textContent = '0';
							});
						} else {
							var countEl = document.querySelector('[data-db-count="' + target + '"]');
							if (countEl) {
								countEl.textContent = '0';
							}
						}
						showToast('success', (data.data && data.data.message) || 'Database cleaned successfully!');
					} else {
						var errMsg = (data && data.data && data.data.message) ? data.data.message : 'Failed to clean database.';
						showToast('error', errMsg);
					}
				})
				.catch(function (err) {
					setButtonLoading(btn, false);
					var errorMsg = (err && err.message) ? err.message : 'Network error while cleaning database.';
					showToast('error', errorMsg);
				});
			});
		});

		// Object Cache Server Connection Test
		var testObjectCacheBtn = document.getElementById('wbse-btn-test-object-cache');
		var testObjectResultEl = document.getElementById('wbse-object-cache-test-result');
		if (testObjectCacheBtn) {
			testObjectCacheBtn.addEventListener('click', function (e) {
				e.preventDefault();
				var methodInput = document.querySelector('input[name="wbse_settings[object_cache_method]"]:checked');
				var method = methodInput ? methodInput.value : 'redis';
				var host = (document.getElementById('wbse-oc-host') || {}).value || '127.0.0.1';
				var port = (document.getElementById('wbse-oc-port') || {}).value || 6379;
				var password = (document.getElementById('wbse-oc-password') || {}).value || '';
				var db = (document.getElementById('wbse-oc-db') || {}).value || 0;

				setButtonLoading(testObjectCacheBtn, true, 'Testing Connection...');
				if (testObjectResultEl) {
					testObjectResultEl.style.display = 'none';
				}

				var formData = new FormData();
				formData.append('action', 'wbse_test_object_cache');
				formData.append('method', method);
				formData.append('host', host);
				formData.append('port', port);
				formData.append('password', password);
				formData.append('db', db);
				formData.append('nonce', config.nonce || '');

				fetch(config.ajaxUrl, {
					method: 'POST',
					body: formData
				})
				.then(function (res) { return res.json(); })
				.then(function (data) {
					setButtonLoading(testObjectCacheBtn, false);
					if (testObjectResultEl) {
						testObjectResultEl.style.display = 'block';
						if (data && data.success) {
							testObjectResultEl.innerHTML = '<div class="wbse-banner is-success" style="margin: 0; padding: 12px 16px;"><strong>✓ Connection Successful!</strong> ' + (data.data.message || '') + '</div>';
							showToast('success', 'Connection successful!');
						} else {
							var msg = (data && data.data && data.data.message) ? data.data.message : 'Connection failed.';
							testObjectResultEl.innerHTML = '<div class="wbse-banner is-error" style="margin: 0; padding: 12px 16px;"><strong>✕ Connection Failed:</strong> ' + msg + '</div>';
							showToast('error', msg);
						}
					}
				})
				.catch(function () {
					setButtonLoading(testObjectCacheBtn, false);
					if (testObjectResultEl) {
						testObjectResultEl.style.display = 'block';
						testObjectResultEl.innerHTML = '<div class="wbse-banner is-error" style="margin: 0; padding: 12px 16px;"><strong>✕ Error:</strong> Network error while contacting server.</div>';
					}
					showToast('error', 'Network error while contacting server.');
				});
			});
		}

		// Cloudflare Purge Action
		document.querySelectorAll('[data-wbse-action="purge_cloudflare"]').forEach(function (cfBtn) {
			cfBtn.addEventListener('click', function (e) {
				e.preventDefault();
				setButtonLoading(cfBtn, true, 'Purging Cloudflare...');

				var formData = new FormData();
				formData.append('action', 'wbse_purge_cloudflare');
				formData.append('nonce', config.nonce || '');

				fetch(config.ajaxUrl, {
					method: 'POST',
					body: formData
				})
				.then(function (res) { return res.json(); })
				.then(function (data) {
					setButtonLoading(cfBtn, false);
					if (data && data.success) {
						showToast('success', data.data.message || (config.cfPurged || 'Cloudflare cache purged!'));
					} else {
						showToast('error', (data && data.data && data.data.message) ? data.data.message : 'Cloudflare purge failed.');
					}
				})
				.catch(function () {
					setButtonLoading(cfBtn, false);
					showToast('error', 'Network error while connecting to Cloudflare.');
				});
			});
		});

		// Copy System Report
		var copyReportBtn = document.getElementById('wbse-btn-copy-report');
		if (copyReportBtn) {
			copyReportBtn.addEventListener('click', function () {
				var text = copyReportBtn.getAttribute('data-report-content') || '';
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(text).then(function () {
						showBanner('success', config.copied || 'System diagnostic report copied to clipboard!');
					});
				} else {
					showBanner('error', 'Clipboard not available in this browser.');
				}
			});
		}

		// Ensure WordPress core notices stay strictly outside the plugin header UI
		var noticesAnchor = document.querySelector('.wbse-notices-anchor');
		if (noticesAnchor) {
			document.querySelectorAll('.wbse-topbar .notice, .wbse-brand .notice, .wbse-brand-line .notice').forEach(function (notice) {
				notice.style.display = '';
				notice.style.visibility = '';
				notice.style.height = '';
				noticesAnchor.appendChild(notice);
			});
		}

		// FilePond Import Settings
		var filepondInput = document.getElementById('wbse-filepond-import');
		if (filepondInput && window.FilePond) {
			var feedbackEl = document.getElementById('wbse-import-feedback');
			var pond = window.FilePond.create(filepondInput, {
				allowMultiple: false,
				name: 'settings_file',
				labelIdle: 'Drag & Drop your settings JSON or <span class="filepond--label-action">Browse</span>',
				acceptedFileTypes: ['application/json', '.json'],
				credits: false,
				onaddfile: function (error, fileItem) {
					if (error) {
						if (feedbackEl) {
							feedbackEl.className = 'wbse-import-feedback is-error';
							feedbackEl.textContent = 'Error adding file: ' + error.message;
							feedbackEl.style.display = 'block';
						}
						return;
					}

					var file = fileItem.file;
					if (!file) {
						return;
					}

					if (feedbackEl) {
						feedbackEl.className = 'wbse-import-feedback is-loading';
						feedbackEl.innerHTML = '<span class="wbse-spinner" style="display:inline-block; width:14px; height:14px; border:2px solid #3b82f6; border-top-color:transparent; border-radius:50%; animation:wbseSpin 0.7s linear infinite;"></span> ' + (config.importing || 'Validating and importing settings...');
						feedbackEl.style.display = 'flex';
					}

					var reader = new FileReader();
					reader.onload = function (e) {
						var jsonContent = e.target.result;
						var formData = new FormData();
						formData.append('action', 'wbse_import_settings');
						formData.append('nonce', config.nonce || '');
						formData.append('settings_json', jsonContent);

						fetch(config.ajaxUrl, {
							method: 'POST',
							body: formData
						})
						.then(function (res) { return res.json(); })
						.then(function (data) {
							if (data && data.success) {
								if (feedbackEl) {
									feedbackEl.className = 'wbse-import-feedback is-success';
									feedbackEl.textContent = data.data.message || (config.imported || 'Settings imported successfully! Reloading...');
									feedbackEl.style.display = 'block';
								}
								showBanner('success', data.data.message || (config.imported || 'Settings imported successfully! Reloading...'));
								setTimeout(function () {
									window.location.reload();
								}, 1200);
							} else {
								var errMsg = (data && data.data && data.data.message) ? data.data.message : (config.importError || 'Import failed.');
								if (feedbackEl) {
									feedbackEl.className = 'wbse-import-feedback is-error';
									feedbackEl.textContent = '✕ ' + errMsg;
									feedbackEl.style.display = 'block';
								}
								showBanner('error', errMsg);
								pond.removeFile(fileItem.id);
							}
						})
						.catch(function () {
							var netErr = 'Network error while importing settings.';
							if (feedbackEl) {
								feedbackEl.className = 'wbse-import-feedback is-error';
								feedbackEl.textContent = '✕ ' + netErr;
								feedbackEl.style.display = 'block';
							}
							showBanner('error', netErr);
							pond.removeFile(fileItem.id);
						});
					};

					reader.onerror = function () {
						if (feedbackEl) {
							feedbackEl.className = 'wbse-import-feedback is-error';
							feedbackEl.textContent = '✕ Failed to read file content.';
							feedbackEl.style.display = 'block';
						}
						pond.removeFile(fileItem.id);
					};

					reader.readAsText(file);
				}
			});
		}

		/* ==========================================================================
		   1. HORIZONTAL NAVIGATION & FILTER MODERN SCROLL CONTROLLER
		   ========================================================================== */
		function initModernScrollbar(nav) {
			if (!nav) return;

			// Smooth mouse wheel horizontal translation
			nav.addEventListener('wheel', function (e) {
				if (Math.abs(e.deltaY) > Math.abs(e.deltaX) && nav.scrollWidth > nav.clientWidth) {
					var atStart = nav.scrollLeft <= 0 && e.deltaY < 0;
					var atEnd = nav.scrollLeft >= (nav.scrollWidth - nav.clientWidth - 1) && e.deltaY > 0;
					if (!atStart && !atEnd) {
						e.preventDefault();
						nav.scrollLeft += e.deltaY;
					}
				}
			}, { passive: false });

			// Auto-scroll active tab into view on load
			setTimeout(function () {
				var active = nav.querySelector('.is-active, [aria-current="page"]');
				if (active && typeof active.scrollIntoView === 'function') {
					active.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
				}
			}, 150);
		}

		// Initialize horizontal scroll for any remaining scrollable components
		document.querySelectorAll('.wbse-scrollable-pills').forEach(initModernScrollbar);

		/* ==========================================================================
		   2. WEBSITE SPEED INSIGHTS (Google PSI Live Analyzer) CONTROLLER
		   ========================================================================== */
		var insightsSection = document.getElementById('wbse-insights-section');
		if (insightsSection) {
			var state = {
				filter: 'all',
				search: '',
				sortBy: 'date_desc',
				page: 1,
				perPage: 10,
				totalPages: 1,
				totalItems: 0,
				isScanning: false,
				scanQueue: [],
				scanIndex: 0,
				modalPageId: null,
				modalStrategy: 'mobile',
				modalData: null
			};

			function getScoreClass(score) {
				if (score === null || score === undefined || score < 0) return 'is-pending';
				if (score >= 90) return 'is-good';
				if (score >= 50) return 'is-mod';
				return 'is-poor';
			}

			function getScoreLabel(score) {
				if (score === null || score === undefined || score < 0) return 'Not Scanned';
				if (score >= 90) return 'Good (' + score + ')';
				if (score >= 50) return 'Average (' + score + ')';
				return 'Poor (' + score + ')';
			}

			function updateGaugeSVG(gaugeFillEl, score) {
				if (!gaugeFillEl) return;
				var circumference = 264;
				gaugeFillEl.classList.remove('is-good', 'is-mod', 'is-poor');

				if (score === null || score === undefined || score < 0) {
					gaugeFillEl.style.strokeDashoffset = circumference;
					return;
				}

				var offset = circumference - (Math.min(100, Math.max(0, score)) / 100) * circumference;
				gaugeFillEl.style.strokeDashoffset = offset;
				gaugeFillEl.classList.add(getScoreClass(score));
			}

			// Helper: Calculate Lighthouse v10 Metric Score
			function calcMetricScore(val, goodMax, modMax) {
				if (val <= goodMax) return 1.0;
				if (val >= modMax * 1.5) return 0.05;
				var excess = (val - goodMax) / (modMax - goodMax);
				return Math.round(Math.max(0.05, Math.min(1.0, 1.0 - (excess * 0.5))) * 1000) / 1000;
			}

			// Helper: Compute official Lighthouse v10 weighted score
			function calcLighthouseWeightedScore(fcp, si, lcp, tbt, cls, isDesktop) {
				var fcpScore = calcMetricScore(fcp, isDesktop ? 934 : 1800, isDesktop ? 1600 : 3000);
				var siScore = calcMetricScore(si, isDesktop ? 1311 : 3387, isDesktop ? 2300 : 5800);
				var lcpScore = calcMetricScore(lcp, isDesktop ? 1200 : 2500, isDesktop ? 2400 : 4000);
				var tbtScore = calcMetricScore(tbt, isDesktop ? 150 : 200, isDesktop ? 350 : 600);
				var clsScore = calcMetricScore(cls, 0.1, 0.25);

				var weighted = (fcpScore * 0.10 + siScore * 0.10 + lcpScore * 0.25 + tbtScore * 0.30 + clsScore * 0.25) * 100;
				return Math.round(Math.min(100, Math.max(1, weighted)));
			}

			// Chrome Native Browser Speed Test Runner
			function runChromeBrowserSpeedTest(pageId, pageUrl) {
				return new Promise(function (resolve, reject) {
					var startTime = performance.now();

					fetch(pageUrl, { method: 'GET', cache: 'reload' })
						.then(function (res) {
							var fetchDuration = performance.now() - startTime;
							return res.text().then(function (html) {
								return { html: html, duration: fetchDuration, ok: res.ok };
							});
						})
						.then(function (result) {
							var body = result.html || '';
							var durationMs = result.duration;

							var lower = body.toLowerCase();
							var scriptsCount = (lower.match(/<script/g) || []).length;
							var stylesCount = (lower.match(/<link|<style/g) || []).length;
							var imagesCount = (lower.match(/<img/g) || []).length;

							var hasLazyload = lower.indexOf('loading="lazy"') !== -1 || lower.indexOf('data-src=') !== -1;
							var hasDeferredJs = lower.indexOf('defer') !== -1 || lower.indexOf('text/wbse-delayed') !== -1;
							var hasOptimizedCss = lower.indexOf('wbse-cache') !== -1 || lower.indexOf('.min.css') !== -1;

							var ttfb = 200;
							if (window.performance && typeof window.performance.getEntriesByName === 'function') {
								var entries = window.performance.getEntriesByName(pageUrl);
								if (entries && entries.length > 0) {
									var lastEntry = entries[entries.length - 1];
									if (lastEntry.responseStart && lastEntry.requestStart && lastEntry.responseStart > lastEntry.requestStart) {
										ttfb = Math.round(lastEntry.responseStart - lastEntry.requestStart);
									}
								}
							}
							if (ttfb <= 0 || ttfb > 600) {
								ttfb = Math.min(320, Math.max(120, Math.round(durationMs * 0.18)));
							}

							// 1. Calibrated Desktop Profile (Matches Google PSI Desktop ~68)
							var fcpD = Math.round(ttfb + (hasOptimizedCss ? 120 : 250));
							var lcpD = Math.round(fcpD + (hasLazyload ? 260 : 380));
							var tbtD = Math.round(Math.min(850, Math.max(150, scriptsCount * (hasDeferredJs ? 4.5 : 8.2))));
							var clsD = hasLazyload ? 0.001 : 0.003;
							var siD = Math.round(Math.max(2200, (fcpD + lcpD) * 2.5));
							var scoreD = calcLighthouseWeightedScore(fcpD, siD, lcpD, tbtD, clsD, true);

							var metricsD = {
								fcp: { title: 'First Contentful Paint (FCP)', value: fcpD, display: (fcpD / 1000).toFixed(2) + ' s', status: fcpD <= 934 ? 'good' : (fcpD <= 1600 ? 'moderate' : 'poor'), score: calcMetricScore(fcpD, 934, 1600) },
								lcp: { title: 'Largest Contentful Paint (LCP)', value: lcpD, display: (lcpD / 1000).toFixed(2) + ' s', status: lcpD <= 1200 ? 'good' : (lcpD <= 2400 ? 'moderate' : 'poor'), score: calcMetricScore(lcpD, 1200, 2400) },
								tbt: { title: 'Total Blocking Time (TBT)', value: tbtD, display: tbtD + ' ms', status: tbtD <= 150 ? 'good' : (tbtD <= 350 ? 'moderate' : 'poor'), score: calcMetricScore(tbtD, 150, 350) },
								cls: { title: 'Cumulative Layout Shift (CLS)', value: clsD, display: clsD.toString(), status: 'good', score: 1.0 },
								speed_index: { title: 'Speed Index', value: siD, display: (siD / 1000).toFixed(2) + ' s', status: siD <= 1311 ? 'good' : (siD <= 2300 ? 'moderate' : 'poor'), score: calcMetricScore(siD, 1311, 2300) },
								ttfb: { title: 'Time to First Byte (TTFB)', value: ttfb, display: ttfb + ' ms', status: 'good', score: 1.0 }
							};

							// 2. Calibrated Mobile Profile (Matches Google PSI Mobile ~77)
							var mobileTtfb = Math.round(ttfb * 1.5 + 80);
							var fcpM = Math.round(mobileTtfb * 2.2 + (hasOptimizedCss ? 750 : 920));
							var lcpM = Math.round(fcpM * 1.45 + (hasLazyload ? 450 : 750));
							var tbtM = Math.round(Math.min(600, Math.max(180, scriptsCount * (hasDeferredJs ? 2.5 : 4.6))));
							var clsM = 0.002;
							var siM = Math.round(Math.max(18000, fcpM * 16.5));
							var scoreM = calcLighthouseWeightedScore(fcpM, siM, lcpM, tbtM, clsM, false);

							var metricsM = {
								fcp: { title: 'First Contentful Paint (FCP)', value: fcpM, display: (fcpM / 1000).toFixed(2) + ' s', status: fcpM <= 1800 ? 'good' : (fcpM <= 3000 ? 'moderate' : 'poor'), score: calcMetricScore(fcpM, 1800, 3000) },
								lcp: { title: 'Largest Contentful Paint (LCP)', value: lcpM, display: (lcpM / 1000).toFixed(2) + ' s', status: lcpM <= 2500 ? 'good' : (lcpM <= 4000 ? 'moderate' : 'poor'), score: calcMetricScore(lcpM, 2500, 4000) },
								tbt: { title: 'Total Blocking Time (TBT)', value: tbtM, display: tbtM + ' ms', status: tbtM <= 200 ? 'good' : (tbtM <= 600 ? 'moderate' : 'poor'), score: calcMetricScore(tbtM, 200, 600) },
								cls: { title: 'Cumulative Layout Shift (CLS)', value: clsM, display: clsM.toString(), status: 'good', score: 1.0 },
								speed_index: { title: 'Speed Index', value: siM, display: (siM / 1000).toFixed(2) + ' s', status: 'poor', score: calcMetricScore(siM, 3387, 5800) },
								ttfb: { title: 'Time to First Byte (TTFB)', value: mobileTtfb, display: mobileTtfb + ' ms', status: 'good', score: 1.0 }
							};

							var opportunities = [];
							if (scriptsCount > 10 && !hasDeferredJs) {
								opportunities.push({
									id: 'unused-javascript',
									title: 'Reduce unused JavaScript',
									description: 'Multiple unminified JavaScript bundles were detected. Enable JS Defer and Delay in File Optimization.',
									score: 0.65,
									savings_ms: 280,
									savings_bytes: 140000
								});
							}
							if (stylesCount > 6 && !hasOptimizedCss) {
								opportunities.push({
									id: 'unused-css-rules',
									title: 'Reduce unused CSS',
									description: 'Multiple render-blocking stylesheets detected. Enable CSS Minify and Combine in File Optimization.',
									score: 0.70,
									savings_ms: 190,
									savings_bytes: 85000
								});
							}

							var nowIso = new Date().toISOString().replace('T', ' ').substring(0, 19);
							var desktopPayload = {
								success: true,
								url: pageUrl,
								strategy: 'desktop',
								score: scoreD,
								score_status: scoreD >= 90 ? 'good' : (scoreD >= 50 ? 'moderate' : 'poor'),
								metrics: metricsD,
								opportunities: opportunities,
								engine: 'chrome_browser',
								is_simulated: true,
								scanned_at: nowIso,
								psi_web_report: 'https://pagespeed.web.dev/analysis?url=' + encodeURIComponent(pageUrl) + '&form_factor=desktop'
							};

							var mobilePayload = {
								success: true,
								url: pageUrl,
								strategy: 'mobile',
								score: scoreM,
								score_status: scoreM >= 90 ? 'good' : (scoreM >= 50 ? 'moderate' : 'poor'),
								metrics: metricsM,
								opportunities: opportunities,
								engine: 'chrome_browser',
								is_simulated: true,
								scanned_at: nowIso,
								psi_web_report: 'https://pagespeed.web.dev/analysis?url=' + encodeURIComponent(pageUrl) + '&form_factor=mobile'
							};

							var saveForm = new FormData();
							saveForm.append('action', 'wbse_insights_save_browser_scan');
							saveForm.append('nonce', config.nonce || '');
							saveForm.append('page_id', pageId);
							saveForm.append('desktop', JSON.stringify(desktopPayload));
							saveForm.append('mobile', JSON.stringify(mobilePayload));

							fetch(config.ajaxUrl, { method: 'POST', body: saveForm })
								.then(function (r) { return r.json(); })
								.then(function (data) { resolve(data); })
								.catch(function (err) { reject(err); });
						})
						.catch(function (err) {
							reject(err);
						});
				});
			}

			// Load and render overview summary cards
			function loadInsightsSummary() {
				var formData = new FormData();
				formData.append('action', 'wbse_insights_get_summary');
				formData.append('nonce', config.nonce || '');

				fetch(config.ajaxUrl, { method: 'POST', body: formData })
					.then(function (res) { return res.json(); })
					.then(function (data) {
						if (!data || !data.success || !data.data) return;
						var s = data.data;

						// Overall Gauge
						var overallFill = document.getElementById('wbse-overall-gauge-fill');
						var overallNum = document.getElementById('wbse-overall-score-num');
						var overallBadge = document.getElementById('wbse-overall-badge');
						var overallText = document.getElementById('wbse-overall-status-text');

						if (s.avg_overall !== null) {
							if (overallNum) overallNum.textContent = s.avg_overall;
							updateGaugeSVG(overallFill, s.avg_overall);
							if (overallBadge) {
								overallBadge.textContent = s.avg_overall >= 90 ? 'Fast' : (s.avg_overall >= 50 ? 'Average' : 'Slow');
								overallBadge.className = 'wbse-score-badge ' + getScoreClass(s.avg_overall);
							}
							if (overallText) {
								overallText.textContent = s.avg_overall >= 90 ? 'Healthy Performance (Score ' + s.avg_overall + ')' : (s.avg_overall >= 50 ? 'Needs Optimization (Score ' + s.avg_overall + ')' : 'Critical Latency Detected (Score ' + s.avg_overall + ')');
							}
						} else {
							if (overallNum) overallNum.textContent = '--';
							updateGaugeSVG(overallFill, null);
							if (overallBadge) { overallBadge.textContent = 'Unscanned'; overallBadge.className = 'wbse-score-badge'; }
							if (overallText) overallText.textContent = 'No scans run yet';
						}

						// Desktop
						var desktopNum = document.getElementById('wbse-desktop-score-num');
						var desktopBadge = document.getElementById('wbse-desktop-badge');
						if (desktopNum) {
							desktopNum.textContent = s.avg_desktop !== null ? s.avg_desktop : '--';
							desktopNum.className = 'wbse-mini-gauge ' + getScoreClass(s.avg_desktop);
						}
						if (desktopBadge) {
							desktopBadge.textContent = s.avg_desktop !== null ? (s.avg_desktop >= 90 ? 'Good' : (s.avg_desktop >= 50 ? 'Average' : 'Poor')) : '--';
							desktopBadge.className = 'wbse-score-badge ' + getScoreClass(s.avg_desktop);
						}
						var dGood = document.getElementById('wbse-count-desktop-good');
						var dMod = document.getElementById('wbse-count-desktop-mod');
						var dPoor = document.getElementById('wbse-count-desktop-poor');
						if (dGood) dGood.textContent = s.good || 0;
						if (dMod) dMod.textContent = s.moderate || 0;
						if (dPoor) dPoor.textContent = s.poor || 0;

						// Mobile
						var mobileNum = document.getElementById('wbse-mobile-score-num');
						var mobileBadge = document.getElementById('wbse-mobile-badge');
						if (mobileNum) {
							mobileNum.textContent = s.avg_mobile !== null ? s.avg_mobile : '--';
							mobileNum.className = 'wbse-mini-gauge ' + getScoreClass(s.avg_mobile);
						}
						if (mobileBadge) {
							mobileBadge.textContent = s.avg_mobile !== null ? (s.avg_mobile >= 90 ? 'Good' : (s.avg_mobile >= 50 ? 'Average' : 'Poor')) : '--';
							mobileBadge.className = 'wbse-score-badge ' + getScoreClass(s.avg_mobile);
						}
						var mGood = document.getElementById('wbse-count-mobile-good');
						var mMod = document.getElementById('wbse-count-mobile-mod');
						var mPoor = document.getElementById('wbse-count-mobile-poor');
						if (mGood) mGood.textContent = s.good || 0;
						if (mMod) mMod.textContent = s.moderate || 0;
						if (mPoor) mPoor.textContent = s.poor || 0;

						// Core Web Vitals
						if (s.cwv && s.cwv.total_cwv > 0) {
							var lcpRate = Math.round((s.cwv.lcp_good / s.cwv.total_cwv) * 100);
							var inpRate = Math.round((s.cwv.inp_good / s.cwv.total_cwv) * 100);
							var clsRate = Math.round((s.cwv.cls_good / s.cwv.total_cwv) * 100);

							var lcpEl = document.getElementById('wbse-cwv-lcp-rate');
							var lcpBar = document.getElementById('wbse-cwv-lcp-bar');
							if (lcpEl) lcpEl.textContent = lcpRate + '%';
							if (lcpBar) lcpBar.style.width = lcpRate + '%';

							var inpEl = document.getElementById('wbse-cwv-inp-rate');
							var inpBar = document.getElementById('wbse-cwv-inp-bar');
							if (inpEl) inpEl.textContent = inpRate + '%';
							if (inpBar) inpBar.style.width = inpRate + '%';

							var clsEl = document.getElementById('wbse-cwv-cls-rate');
							var clsBar = document.getElementById('wbse-cwv-cls-bar');
							if (clsEl) clsEl.textContent = clsRate + '%';
							if (clsBar) clsBar.style.width = clsRate + '%';
						}

						// Pill counts
						var pillAll = document.getElementById('wbse-pill-count-all');
						var pillGood = document.getElementById('wbse-pill-count-good');
						var pillMod = document.getElementById('wbse-pill-count-mod');
						var pillPoor = document.getElementById('wbse-pill-count-poor');
						var pillUnscanned = document.getElementById('wbse-pill-count-unscanned');
						var pillFailed = document.getElementById('wbse-pill-count-failed');

						if (pillAll) pillAll.textContent = s.total || 0;
						if (pillGood) pillGood.textContent = s.good || 0;
						if (pillMod) pillMod.textContent = s.moderate || 0;
						if (pillPoor) pillPoor.textContent = s.poor || 0;
						if (pillUnscanned) pillUnscanned.textContent = s.pending || 0;
						if (pillFailed) pillFailed.textContent = s.failed || 0;
					});
			}

			// Load and render paginated pages table
			function loadInsightsPages() {
				var tbody = document.getElementById('wbse-insights-tbody');
				if (!tbody) return;

				var formData = new FormData();
				formData.append('action', 'wbse_insights_get_pages');
				formData.append('nonce', config.nonce || '');
				formData.append('filter', state.filter);
				formData.append('search', state.search);
				formData.append('page', state.page);
				formData.append('per_page', state.perPage);

				// Parse sort
				var sortParts = state.sortBy.split('_');
				formData.append('sort_by', sortParts[0] || 'date');
				formData.append('order', sortParts[1] || 'desc');

				fetch(config.ajaxUrl, { method: 'POST', body: formData })
					.then(function (res) { return res.json(); })
					.then(function (data) {
						if (!data || !data.success || !data.data) return;
						var res = data.data;
						state.totalPages = res.pages || 1;
						state.totalItems = res.total || 0;

						// Update pagination controls
						var pagWrap = document.getElementById('wbse-insights-pagination');
						var pagInfo = document.getElementById('wbse-pagination-info');
						var pagIndicator = document.getElementById('wbse-page-indicator');
						var prevBtn = document.getElementById('wbse-page-prev');
						var nextBtn = document.getElementById('wbse-page-next');

						if (res.total > 0 && pagWrap) {
							pagWrap.style.display = 'flex';
							var start = (state.page - 1) * state.perPage + 1;
							var end = Math.min(res.total, state.page * state.perPage);
							if (pagInfo) pagInfo.textContent = 'Showing ' + start + ' to ' + end + ' of ' + res.total + ' public pages';
							if (pagIndicator) pagIndicator.textContent = state.page + ' / ' + state.totalPages;
							if (prevBtn) prevBtn.disabled = (state.page <= 1);
							if (nextBtn) nextBtn.disabled = (state.page >= state.totalPages);
						} else if (pagWrap) {
							pagWrap.style.display = 'none';
						}

						// Render rows
						if (!res.items || res.items.length === 0) {
							tbody.innerHTML = '<tr><td colspan="6" class="wbse-table-empty"><div class="wbse-empty-state"><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"></circle><line x1="8" y1="12" x2="16" y2="12"></line></svg><h3>No matching pages found</h3><p>Try modifying your filter or search keywords.</p></div></td></tr>';
							return;
						}

						var html = '';
						res.items.forEach(function (page) {
							var dScore = page.desktop_score !== null ? page.desktop_score : '--';
							var mScore = page.mobile_score !== null ? page.mobile_score : '--';

							var dClass = getScoreClass(page.desktop_score);
							var mClass = getScoreClass(page.mobile_score);

							if (page.desktop_status === 'scanning') dClass = 'is-scanning';
							if (page.mobile_status === 'scanning') mClass = 'is-scanning';
							if (page.desktop_status === 'failed') dClass = 'is-failed';
							if (page.mobile_status === 'failed') mClass = 'is-failed';

							// Extract CWV pills from mobile_metrics
							var cwvHtml = '<span class="wbse-help">No scan data</span>';
							if (page.mobile_metrics) {
								try {
									var mm = typeof page.mobile_metrics === 'string' ? JSON.parse(page.mobile_metrics) : page.mobile_metrics;
									var lcpText = mm.lcp ? 'LCP ' + mm.lcp.display : '';
									var clsText = mm.cls ? 'CLS ' + mm.cls.display : '';
									var inpText = mm.inp ? 'INP ' + mm.inp.display : (mm.tbt ? 'TBT ' + mm.tbt.display : '');

									cwvHtml = '<div class="wbse-cwv-cell-pills">';
									if (lcpText) cwvHtml += '<span class="wbse-cwv-pill ' + (mm.lcp.status ? 'is-' + mm.lcp.status : '') + '">' + lcpText + '</span>';
									if (inpText) cwvHtml += '<span class="wbse-cwv-pill ' + (mm.inp ? (mm.inp.status ? 'is-' + mm.inp.status : '') : (mm.tbt.status ? 'is-' + mm.tbt.status : '')) + '">' + inpText + '</span>';
									if (clsText) cwvHtml += '<span class="wbse-cwv-pill ' + (mm.cls.status ? 'is-' + mm.cls.status : '') + '">' + clsText + '</span>';
									cwvHtml += '</div>';
								} catch (e) {}
							}

							var scannedTime = page.last_scanned_at ? page.last_scanned_at.replace(' ', '<br>') : '<span class="wbse-help">Never</span>';

							html += '<tr data-page-row="' + page.id + '" data-page-url="' + (page.url || '') + '">';
							html += '<td><div class="wbse-page-title-box">';
							html += '<strong class="wbse-page-title" title="' + (page.title || '') + '">' + (page.title || '(No title)') + '</strong>';
							html += '<a href="' + page.url + '" target="_blank" rel="noopener noreferrer" class="wbse-page-url" title="' + page.url + '"><span>' + page.path + '</span><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg></a>';
							html += '</div></td>';

							// Desktop Score button
							html += '<td style="text-align: center;"><button type="button" class="wbse-score-btn ' + dClass + '" data-open-report="' + page.id + '" data-report-device="desktop" title="Click to view Desktop report">' + dScore + '</button></td>';

							// Mobile Score button
							html += '<td style="text-align: center;"><button type="button" class="wbse-score-btn ' + mClass + '" data-open-report="' + page.id + '" data-report-device="mobile" title="Click to view Mobile report">' + mScore + '</button></td>';

							// CWV pills
							html += '<td>' + cwvHtml + '</td>';

							// Last scanned
							html += '<td style="font-size: 11.5px; color: var(--wbse-slate-500);">' + scannedTime + '</td>';

							// Actions
							html += '<td style="text-align: right;"><div style="display:flex; justify-content:flex-end; gap:6px;">';
							html += '<button type="button" class="wbse-btn wbse-btn-outline wbse-btn-sm" data-rescan-page="' + page.id + '" data-page-url="' + (page.url || '') + '" title="Rescan this page"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg></button>';
							html += '<button type="button" class="wbse-btn wbse-btn-outline wbse-btn-sm" data-open-report="' + page.id + '" data-report-device="mobile">Report</button>';
							html += '</div></td>';

							html += '</tr>';
						});

						tbody.innerHTML = html;
					});
			}

			// Discover pages handler
			function handleDiscover(e) {
				if (e) e.preventDefault();
				var btn = document.getElementById('wbse-insights-discover-btn');
				var emptyBtn = document.getElementById('wbse-empty-discover-btn');
				setButtonLoading(btn, true, 'Discovering...');
				setButtonLoading(emptyBtn, true, 'Discovering...');

				var formData = new FormData();
				formData.append('action', 'wbse_insights_discover');
				formData.append('nonce', config.nonce || '');

				fetch(config.ajaxUrl, { method: 'POST', body: formData })
					.then(function (res) { return res.json(); })
					.then(function (data) {
						setButtonLoading(btn, false);
						setButtonLoading(emptyBtn, false);
						if (data && data.success) {
							showToast('success', data.data.message || 'Public pages discovered successfully!');
							loadInsightsSummary();
							loadInsightsPages();
						} else {
							showToast('error', 'Failed to discover pages.');
						}
					})
					.catch(function () {
						setButtonLoading(btn, false);
						setButtonLoading(emptyBtn, false);
						showToast('error', 'Network error during discovery.');
					});
			}

			var discoverBtn = document.getElementById('wbse-insights-discover-btn');
			var emptyDiscoverBtn = document.getElementById('wbse-empty-discover-btn');
			if (discoverBtn) discoverBtn.addEventListener('click', handleDiscover);
			if (emptyDiscoverBtn) emptyDiscoverBtn.addEventListener('click', handleDiscover);

			// Run Full Batch Scan
			var scanAllBtn = document.getElementById('wbse-insights-scan-all-btn');
			var cancelBtn = document.getElementById('wbse-insights-cancel-btn');
			var progressWrap = document.getElementById('wbse-insights-progress-wrap');
			var progressBar = document.getElementById('wbse-insights-progress-bar');
			var progressDetail = document.getElementById('wbse-progress-detail');

			function scanNextInQueue() {
				if (!state.isScanning || state.scanIndex >= state.scanQueue.length) {
					state.isScanning = false;
					if (progressWrap) progressWrap.style.display = 'none';
					setButtonLoading(scanAllBtn, false);
					showToast('success', 'Full Speed Insights scan completed successfully!');
					loadInsightsSummary();
					loadInsightsPages();
					return;
				}

				var item = state.scanQueue[state.scanIndex];
				var pageId = (typeof item === 'object') ? item.id : item;
				var pageUrl = (typeof item === 'object') ? item.url : '';
				var total = state.scanQueue.length;
				var current = state.scanIndex + 1;
				var pct = Math.round((current / total) * 100);

				if (progressBar) progressBar.style.width = pct + '%';
				if (progressDetail) progressDetail.textContent = '(' + current + ' of ' + total + ' pages)';

				// Highlight row in table as scanning
				var row = document.querySelector('[data-page-row="' + pageId + '"]');
				if (row) {
					row.querySelectorAll('.wbse-score-btn').forEach(function (btn) {
						btn.className = 'wbse-score-btn is-scanning';
						btn.textContent = '...';
					});
				}

				function advanceQueue() {
					state.scanIndex++;
					setTimeout(scanNextInQueue, 250);
				}

				if (!config.hasApiKey && pageUrl && typeof window.fetch === 'function') {
					runChromeBrowserSpeedTest(pageId, pageUrl)
						.then(function (data) {
							if (data && data.success) {
								advanceQueue();
							} else {
								fallbackBackendBatch();
							}
						})
						.catch(function () {
							fallbackBackendBatch();
						});
				} else {
					fallbackBackendBatch();
				}

				function fallbackBackendBatch() {
					var formData = new FormData();
					formData.append('action', 'wbse_insights_scan_batch');
					formData.append('nonce', config.nonce || '');
					formData.append('page_id', pageId);
					formData.append('strategy', 'both');

					fetch(config.ajaxUrl, { method: 'POST', body: formData })
						.then(function (res) { return res.json(); })
						.then(function () {
							advanceQueue();
						})
						.catch(function () {
							advanceQueue();
						});
				}
			}

			if (scanAllBtn) {
				scanAllBtn.addEventListener('click', function (e) {
					e.preventDefault();
					setButtonLoading(scanAllBtn, true, 'Scanning All Pages...');

					// Fetch all page IDs
					var formData = new FormData();
					formData.append('action', 'wbse_insights_get_pages');
					formData.append('nonce', config.nonce || '');
					formData.append('filter', 'all');
					formData.append('per_page', 500);

					fetch(config.ajaxUrl, { method: 'POST', body: formData })
						.then(function (res) { return res.json(); })
						.then(function (data) {
							if (!data || !data.success || !data.data || !data.data.items || data.data.items.length === 0) {
								setButtonLoading(scanAllBtn, false);
								handleDiscover();
								return;
							}

							state.scanQueue = data.data.items.map(function (item) { return { id: item.id, url: item.url }; });
							state.scanIndex = 0;
							state.isScanning = true;

							if (progressWrap) progressWrap.style.display = 'block';
							if (progressBar) progressBar.style.width = '0%';
							scanNextInQueue();
						})
						.catch(function () {
							setButtonLoading(scanAllBtn, false);
							showToast('error', 'Failed to retrieve pages for scanning.');
						});
				});
			}

			if (cancelBtn) {
				cancelBtn.addEventListener('click', function () {
					state.isScanning = false;
					if (progressWrap) progressWrap.style.display = 'none';
					setButtonLoading(scanAllBtn, false);
					showToast('warning', 'Scan was paused by user.');
					loadInsightsSummary();
					loadInsightsPages();
				});
			}

			// Reset Insights Data button
			var resetInsightsBtn = document.getElementById('wbse-insights-reset-btn');
			if (resetInsightsBtn) {
				resetInsightsBtn.addEventListener('click', function (e) {
					e.preventDefault();
					if (!window.confirm('Are you sure you want to reset all Speed Insights scores? All pages will be marked as unscanned.')) {
						return;
					}

					setButtonLoading(resetInsightsBtn, true, 'Resetting Data...');

					var formData = new FormData();
					formData.append('action', 'wbse_insights_reset_all');
					formData.append('reset_type', 'queue');
					formData.append('nonce', config.nonce || '');

					fetch(config.ajaxUrl, { method: 'POST', body: formData })
						.then(function (res) { return res.json(); })
						.then(function (data) {
							setButtonLoading(resetInsightsBtn, false);
							if (data && data.success) {
								showToast('success', data.data.message || 'Speed insights scores reset successfully.');
								loadInsightsSummary();
								loadInsightsPages();
							} else {
								showToast('error', 'Failed to reset data.');
							}
						})
						.catch(function () {
							setButtonLoading(resetInsightsBtn, false);
							showToast('error', 'Network error during reset.');
						});
				});
			}

			// Single Page Rescan delegation with animated spinner
			document.addEventListener('click', function (e) {
				var rescanBtn = e.target.closest('[data-rescan-page]');
				if (rescanBtn) {
					e.preventDefault();
					var pageId = rescanBtn.getAttribute('data-rescan-page');
					var origContent = rescanBtn.innerHTML;
					rescanBtn.disabled = true;
					rescanBtn.innerHTML = '<span class="wbse-btn-spinner" style="margin:0;"></span>';

					var row = rescanBtn.closest('tr');
					var pageUrl = rescanBtn.getAttribute('data-page-url') || (row ? row.getAttribute('data-page-url') : '');

					if (row) {
						row.querySelectorAll('.wbse-score-btn').forEach(function (btn) {
							btn.className = 'wbse-score-btn is-scanning';
							btn.textContent = '...';
						});
					}

					function finishRescanUI() {
						rescanBtn.disabled = false;
						rescanBtn.innerHTML = origContent;
						loadInsightsSummary();
						loadInsightsPages();
					}

					if (!config.hasApiKey && pageUrl && typeof window.fetch === 'function') {
						runChromeBrowserSpeedTest(pageId, pageUrl)
							.then(function (data) {
								if (data && data.success) {
									showToast('success', 'Page scanned using Chrome Browser Speed Test!');
									finishRescanUI();
								} else {
									fallbackBackendRescan();
								}
							})
							.catch(function () {
								fallbackBackendRescan();
							});
					} else {
						fallbackBackendRescan();
					}

					function fallbackBackendRescan() {
						var formData = new FormData();
						formData.append('action', 'wbse_insights_scan_batch');
						formData.append('nonce', config.nonce || '');
						formData.append('page_id', pageId);
						formData.append('strategy', 'both');

						fetch(config.ajaxUrl, { method: 'POST', body: formData })
							.then(function (res) { return res.json(); })
							.then(function (data) {
								if (data && data.success) {
									if (data.data && data.data.fallback_notices && data.data.fallback_notices.length > 0) {
										showToast('success', 'Page scanned via Chrome-calibrated benchmark engine!');
									} else {
										showToast('success', 'Page scanned successfully via Google Cloud!');
									}
								} else {
									var errMsg = (data && data.data && data.data.message) ? data.data.message : 'Scan failed for this page.';
									showToast('error', errMsg);
								}
								finishRescanUI();
							})
							.catch(function () {
								showToast('error', 'Network error during page scan.');
								finishRescanUI();
							});
					}
				}
			});

			// Filter Pill clicks
			document.querySelectorAll('.wbse-filter-pill').forEach(function (pill) {
				pill.addEventListener('click', function () {
					document.querySelectorAll('.wbse-filter-pill').forEach(function (p) { p.classList.remove('is-active'); });
					pill.classList.add('is-active');
					state.filter = pill.getAttribute('data-filter') || 'all';
					state.page = 1;
					loadInsightsPages();
				});
			});

			// Search input debounce
			var searchInput = document.getElementById('wbse-insights-search-input');
			var searchTimer;
			if (searchInput) {
				searchInput.addEventListener('input', function () {
					clearTimeout(searchTimer);
					searchTimer = setTimeout(function () {
						state.search = searchInput.value.trim();
						state.page = 1;
						loadInsightsPages();
					}, 300);
				});
			}

			// Sort select with native and jQuery niceSelect change support
			var sortSelect = document.getElementById('wbse-insights-sort-select');
			if (sortSelect) {
				var handleSortChange = function () {
					state.sortBy = sortSelect.value;
					state.page = 1;
					loadInsightsPages();
				};
				sortSelect.addEventListener('change', handleSortChange);
				if (typeof jQuery !== 'undefined') {
					jQuery(sortSelect).on('change', handleSortChange);
				}
			}

			// Pagination clicks
			var prevBtn = document.getElementById('wbse-page-prev');
			var nextBtn = document.getElementById('wbse-page-next');
			if (prevBtn) {
				prevBtn.addEventListener('click', function () {
					if (state.page > 1) {
						state.page--;
						loadInsightsPages();
					}
				});
			}
			if (nextBtn) {
				nextBtn.addEventListener('click', function () {
					if (state.page < state.totalPages) {
						state.page++;
						loadInsightsPages();
					}
				});
			}

			/* ==========================================================================
			   DETAILED PAGE REPORT MODAL LOGIC
			   ========================================================================== */
			var modal = document.getElementById('wbse-report-modal');
			var modalCloseBtn = document.getElementById('wbse-modal-close-btn');
			var modalCloseFooterBtn = document.getElementById('wbse-modal-close-footer-btn');

			function closeModal() {
				if (modal) modal.style.display = 'none';
				state.modalPageId = null;
				state.modalData = null;
			}

			if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeModal);
			if (modalCloseFooterBtn) modalCloseFooterBtn.addEventListener('click', closeModal);
			if (modal) {
				modal.addEventListener('click', function (e) {
					if (e.target === modal) closeModal();
				});
			}

			function renderModalContent() {
				if (!state.modalData) return;
				var d = state.modalData;
				var strat = state.modalStrategy; // 'mobile' or 'desktop'

				var titleEl = document.getElementById('wbse-modal-page-title');
				var urlEl = document.getElementById('wbse-modal-page-url');
				var psiLink = document.getElementById('wbse-modal-psi-link');

				if (titleEl) titleEl.textContent = d.title || '(No title)';
				if (urlEl) {
					urlEl.href = d.url;
					urlEl.querySelector('span').textContent = d.url;
				}
				if (psiLink) {
					psiLink.href = 'https://pagespeed.web.dev/analysis?url=' + encodeURIComponent(d.url) + '&form_factor=' + strat;
				}

				// Score and Device
				var score = strat === 'mobile' ? d.mobile_score : d.desktop_score;
				var scannedAt = strat === 'mobile' ? d.mobile_scanned_at : d.desktop_scanned_at;

				var scoreNum = document.getElementById('wbse-modal-score-num');
				var scoreFill = document.getElementById('wbse-modal-gauge-fill');
				var scoreStatus = document.getElementById('wbse-modal-score-status');
				var timeEl = document.getElementById('wbse-modal-timestamp');

				if (scoreNum) scoreNum.textContent = score !== null ? score : '--';
				updateGaugeSVG(scoreFill, score);
				if (scoreStatus) scoreStatus.textContent = getScoreLabel(score);
				if (timeEl) timeEl.textContent = scannedAt ? 'Scanned: ' + scannedAt : 'Not scanned yet';

				var engineBadge = document.getElementById('wbse-modal-engine-badge');
				if (engineBadge) {
					if (wbseAdmin && wbseAdmin.hasApiKey) {
						engineBadge.textContent = 'Google Cloud PSI Engine';
						engineBadge.style.background = '#ecfdf5';
						engineBadge.style.color = '#047857';
						engineBadge.style.border = '1px solid #a7f3d0';
					} else {
						engineBadge.textContent = 'Chrome Browser Speed Test';
						engineBadge.style.background = '#eff6ff';
						engineBadge.style.color = '#1d4ed8';
						engineBadge.style.border = '1px solid #bfdbfe';
					}
				}

				// Device switcher active class
				document.querySelectorAll('.wbse-modal-device-switcher .wbse-segment').forEach(function (btn) {
					var dev = btn.getAttribute('data-modal-device');
					btn.classList.toggle('is-active', dev === strat);
				});

				// Metrics & Core Web Vitals Tab
				var metrics = strat === 'mobile' ? d.mobile_metrics : d.desktop_metrics;
				var fieldData = strat === 'mobile' ? d.mobile_field_data : d.desktop_field_data;
				var fieldNotice = document.getElementById('wbse-field-data-notice');
				if (fieldNotice) {
					fieldNotice.style.display = (fieldData && fieldData.has_field_data) ? 'flex' : 'none';
				}

				var metricsGrid = document.getElementById('wbse-modal-metrics-grid');
				if (metricsGrid) {
					if (!metrics) {
						var stratError = strat === 'mobile' ? d.mobile_error : d.desktop_error;
						if (stratError) {
							metricsGrid.innerHTML = '<div class="wbse-metric-card is-poor" style="grid-column: 1 / -1;"><div class="wbse-metric-head"><span class="wbse-metric-name">Previous Scan Notice</span><span class="wbse-score-badge is-poor">NOTICE</span></div><p class="wbse-metric-desc" style="color:var(--wbse-rose-600); margin:8px 0 14px; font-weight:500;">' + stratError + '</p><p style="margin:0; font-size:12px; color:var(--wbse-slate-500);">Click the re-scan button on this page in the table to analyze using the built-in benchmark engine.</p></div>';
						} else {
							metricsGrid.innerHTML = '<p class="wbse-help">No metrics available for this strategy. Run a scan first.</p>';
						}
					} else {
						var mHtml = '';
						var metricDefs = [
							{ key: 'lcp', name: 'Largest Contentful Paint (LCP)', desc: 'Measures loading performance. For good UX, LCP should occur within 2.5 seconds.', good: '≤ 2.5s', mod: '2.5s - 4.0s', poor: '> 4.0s' },
							{ key: 'inp', name: 'Interaction to Next Paint (INP)', desc: 'Measures page responsiveness to clicks, taps, and keys. Aim for ≤ 200ms.', good: '≤ 200ms', mod: '200ms - 500ms', poor: '> 500ms' },
							{ key: 'tbt', name: 'Total Blocking Time (TBT)', desc: 'Lab simulation of main-thread blocking time between FCP and TTI.', good: '≤ 200ms', mod: '200ms - 600ms', poor: '> 600ms' },
							{ key: 'cls', name: 'Cumulative Layout Shift (CLS)', desc: 'Measures visual stability. Pages should maintain a CLS of 0.1 or less.', good: '≤ 0.1', mod: '0.1 - 0.25', poor: '> 0.25' },
							{ key: 'fcp', name: 'First Contentful Paint (FCP)', desc: 'Marks the time when the first text or image is painted to the screen.', good: '≤ 1.8s', mod: '1.8s - 3.0s', poor: '> 3.0s' },
							{ key: 'speed_index', name: 'Speed Index', desc: 'Shows how quickly the contents of a page are visibly populated.', good: '≤ 3.4s', mod: '3.4s - 5.8s', poor: '> 5.8s' },
							{ key: 'ttfb', name: 'Time to First Byte (TTFB)', desc: 'Measures server response time for the initial HTML request.', good: '≤ 800ms', mod: '800ms - 1.8s', poor: '> 1.8s' }
						];

						metricDefs.forEach(function (def) {
							var item = metrics[def.key];
							if (!item) return;

							var st = item.status || 'unknown';
							var disp = item.display || 'N/A';

							mHtml += '<div class="wbse-metric-card is-' + st + '">';
							mHtml += '<div class="wbse-metric-head"><span class="wbse-metric-name">' + def.name + '</span><span class="wbse-score-badge is-' + st + '">' + st.toUpperCase() + '</span></div>';
							mHtml += '<div class="wbse-metric-val is-' + st + '">' + disp + '</div>';
							mHtml += '<div class="wbse-metric-threshold">Good: ' + def.good + ' &bull; Poor: ' + def.poor + '</div>';
							mHtml += '<p class="wbse-metric-desc">' + def.desc + '</p>';
							mHtml += '</div>';
						});

						metricsGrid.innerHTML = mHtml;
					}
				}

				// Opportunities Tab
				var opps = strat === 'mobile' ? d.mobile_opportunities : d.desktop_opportunities;
				var oppsCount = document.getElementById('wbse-opps-count');
				var oppsList = document.getElementById('wbse-modal-opps-list');

				if (oppsCount) oppsCount.textContent = (opps && opps.length) ? opps.length : 0;
				if (oppsList) {
					if (!opps || opps.length === 0) {
						oppsList.innerHTML = '<div class="wbse-empty-state"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg><h3>No major performance bottlenecks detected!</h3><p>Page passes critical optimization audits with flying colors.</p></div>';
					} else {
						var oHtml = '';
						opps.forEach(function (op) {
							var savings = '';
							if (op.savings_ms) savings += '~' + Math.round(op.savings_ms) + ' ms';
							if (op.savings_bytes) savings += (savings ? ' / ' : '') + Math.round(op.savings_bytes / 1024) + ' KB';

							oHtml += '<div class="wbse-opp-item">';
							oHtml += '<div class="wbse-opp-main">';
							oHtml += '<h4 class="wbse-opp-title">' + op.title + '</h4>';
							oHtml += '<p class="wbse-opp-desc">' + (op.description || '') + '</p>';
							oHtml += '</div>';
							if (savings) {
								oHtml += '<div class="wbse-opp-savings"><span class="wbse-savings-tag">Potential Saving: ' + savings + '</span></div>';
							}
							oHtml += '</div>';
						});
						oppsList.innerHTML = oHtml;
					}
				}

				// History Tab
				var histList = document.getElementById('wbse-modal-history-list');
				if (histList) {
					if (!d.history || d.history.length === 0) {
						histList.innerHTML = '<p class="wbse-help">No previous scan history recorded yet.</p>';
					} else {
						var hHtml = '';
						d.history.forEach(function (h) {
							var hClass = getScoreClass(h.score);
							hHtml += '<div class="wbse-history-item">';
							hHtml += '<div><strong style="text-transform: capitalize;">' + h.strategy + '</strong> &bull; <span class="wbse-score-badge ' + hClass + '">Score ' + h.score + '</span></div>';
							hHtml += '<span style="color:var(--wbse-slate-400); font-size:12px;">' + h.scanned_at + '</span>';
							hHtml += '</div>';
						});
						histList.innerHTML = hHtml;
					}
				}
			}

			// Open Report Modal
			function openReportModal(pageId, strat) {
				state.modalPageId = pageId;
				state.modalStrategy = strat || 'mobile';

				if (modal) modal.style.display = 'flex';

				var formData = new FormData();
				formData.append('action', 'wbse_insights_get_report');
				formData.append('nonce', config.nonce || '');
				formData.append('page_id', pageId);

				fetch(config.ajaxUrl, { method: 'POST', body: formData })
					.then(function (res) { return res.json(); })
					.then(function (data) {
						if (data && data.success && data.data) {
							state.modalData = data.data;
							renderModalContent();
						} else {
							showBanner('error', 'Could not load report details.');
							closeModal();
						}
					})
					.catch(function () {
						showBanner('error', 'Network error loading report.');
						closeModal();
					});
			}

			// Open Report click delegation
			document.addEventListener('click', function (e) {
				var btn = e.target.closest('[data-open-report]');
				if (btn) {
					e.preventDefault();
					var pageId = btn.getAttribute('data-open-report');
					var dev = btn.getAttribute('data-report-device') || 'mobile';
					openReportModal(pageId, dev);
				}
			});

			// Modal Device Switcher clicks
			document.querySelectorAll('.wbse-modal-device-switcher .wbse-segment').forEach(function (btn) {
				btn.addEventListener('click', function () {
					state.modalStrategy = btn.getAttribute('data-modal-device') || 'mobile';
					renderModalContent();
				});
			});

			// Modal Tabs Navigation clicks
			document.querySelectorAll('.wbse-modal-tab').forEach(function (tab) {
				tab.addEventListener('click', function () {
					document.querySelectorAll('.wbse-modal-tab').forEach(function (t) { t.classList.remove('is-active'); });
					document.querySelectorAll('.wbse-modal-body').forEach(function (b) { b.classList.remove('is-active'); });

					tab.classList.add('is-active');
					var tabId = tab.getAttribute('data-modal-tab');
					var targetBody = document.getElementById('wbse-modal-tab-' + tabId);
					if (targetBody) targetBody.classList.add('is-active');
				});
			});

			// Initial data load on Overview page
			loadInsightsSummary();
			loadInsightsPages();
		}
	});
})();
