(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	ready(function () {
		// Sidebar (mobile)
		var sidebar = document.getElementById('sidebar');
		var overlay = document.getElementById('sidebarOverlay');
		function setSidebar(open) {
			if (!sidebar) { return; }
			sidebar.classList.toggle('open', open);
			if (overlay) { overlay.classList.toggle('open', open); }
		}
		document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				setSidebar(!sidebar.classList.contains('open'));
			});
		});
		document.querySelectorAll('[data-sidebar-close]').forEach(function (btn) {
			btn.addEventListener('click', function () { setSidebar(false); });
		});

		// Theme toggle
		var themeToggle = document.getElementById('themeToggle');
		if (themeToggle) {
			themeToggle.addEventListener('click', function () {
				var dark = document.documentElement.classList.toggle('dark');
				document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
				try { localStorage.setItem('bluditAdminTheme', dark ? 'dark' : 'light'); } catch (e) {}
			});
		}

		// Dropdown menus
		document.addEventListener('click', function (e) {
			var toggle = e.target.closest('[data-menu-toggle]');
			if (toggle) {
				e.preventDefault();
				var menu = document.getElementById(toggle.getAttribute('data-menu-toggle'));
				var wasOpen = menu && menu.classList.contains('open');
				document.querySelectorAll('.ui-menu.open').forEach(function (m) { m.classList.remove('open'); });
				if (menu && !wasOpen) { menu.classList.add('open'); }
				return;
			}
			if (!e.target.closest('.ui-menu')) {
				document.querySelectorAll('.ui-menu.open').forEach(function (m) { m.classList.remove('open'); });
			}
		});

		// Modals: support both data-bs-toggle/data-bs-target and data-modal-open
		function openModal(id) {
			var el = document.querySelector(id);
			if (el) { el.classList.add('open'); }
		}
		function closeModal(el) {
			if (el) { el.classList.remove('open'); }
		}
		document.addEventListener('click', function (e) {
			var opener = e.target.closest('[data-bs-toggle="modal"]');
			if (opener) {
				var target = opener.getAttribute('data-bs-target');
				if (target) { openModal(target); }
			}
			var closer = e.target.closest('[data-bs-dismiss="modal"]');
			if (closer) {
				closeModal(closer.closest('.ui-modal'));
			}
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				document.querySelectorAll('.ui-modal.open').forEach(closeModal);
			}
		});

		// Tabs: data-tab-group="name" data-tab="id" on triggers and data-tab-panel="id" on panels
		document.addEventListener('click', function (e) {
			var trigger = e.target.closest('[data-tab]');
			if (!trigger) { return; }
			e.preventDefault();
			var group = trigger.getAttribute('data-tab-group');
			var id = trigger.getAttribute('data-tab');
			document.querySelectorAll('[data-tab-group="' + group + '"]').forEach(function (t) {
				if (t.hasAttribute('data-tab')) { t.classList.toggle('active', t === trigger); }
			});
			document.querySelectorAll('[data-tab-panel-group="' + group + '"]').forEach(function (p) {
				p.classList.toggle('active', p.getAttribute('data-tab-panel') === id);
			});
			try { localStorage.setItem('bluditTab_' + group, id); } catch (err) {}
		});
		document.querySelectorAll('[data-tab-panel-group]').forEach(function (panel) {
			var group = panel.getAttribute('data-tab-panel-group');
			if (!document.querySelector('[data-tab-group="' + group + '"].active')) {
				var stored = null;
				try { stored = localStorage.getItem('bluditTab_' + group); } catch (err) {}
				if (stored) {
					var trigger = document.querySelector('[data-tab-group="' + group + '"][data-tab="' + stored + '"]');
					if (trigger) { trigger.click(); }
				}
			}
		});

		// Simple page list filters (content tabs)
		document.querySelectorAll('[data-filter-group]').forEach(function (group) {
			var input = group.querySelector('[data-filter-input]');
			if (!input) { return; }
			input.addEventListener('input', function () {
				var q = input.value.toLowerCase();
				group.querySelectorAll('[data-filter-item]').forEach(function (item) {
					item.style.display = item.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
				});
			});
		});

		// Auto submit on change
		document.querySelectorAll('[data-auto-submit]').forEach(function (el) {
			el.addEventListener('change', function () { el.form.submit(); });
		});
	});

	// Expose helpers used by inline scripts
	window.bluditConfirmSubmit = function (message, form) {
		if (window.confirm(message)) { form.submit(); }
	};
})();
