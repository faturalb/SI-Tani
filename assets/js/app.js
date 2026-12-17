/**
 * Pengendali UI Si-Tani (ES6+ Vanilla JavaScript).
 * Mengelola modal (termasuk Esc & klik di luar modal), toast notification,
 * toggle visibilitas sandi, dan pemuatan notifikasi via Fetch API.
 */

(function () {
    'use strict';

    function getBaseUrl(path) {
        var base = window.SITANI_BASE_URL || '/';
        if (!base.endsWith('/')) {
            base += '/';
        }
        return base + String(path || '').replace(/^\/+/, '');
    }

    window.openModal = function (modalId) {
        var el = document.getElementById(modalId);
        if (!el) return;
        el.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        if (window.lucide) {
            window.lucide.createIcons({ attrs: { 'stroke-width': 1.75 } });
        }
    };

    window.closeModal = function (modalId) {
        var el = document.getElementById(modalId);
        if (!el) return;
        el.classList.add('hidden');

        var stillOpen = document.querySelectorAll('.modal-backdrop:not(.hidden)');
        if (stillOpen.length === 0) {
            document.body.classList.remove('overflow-hidden');
        }
    };

    // Tutup modal dengan tombol Esc atau klik backdrop di luar konten modal
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            var openModals = document.querySelectorAll('.modal-backdrop:not(.hidden)');
            openModals.forEach(function (m) {
                m.classList.add('hidden');
            });
            document.body.classList.remove('overflow-hidden');
        }
    });

    document.addEventListener('click', function (event) {
        if (event.target && event.target.classList && event.target.classList.contains('modal-backdrop')) {
            window.closeModal(event.target.id);
        }
    });

    window.togglePasswordVisibility = function (inputId, buttonEl) {
        var input = document.getElementById(inputId);
        if (!input) return;
        var isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';

        if (buttonEl) {
            buttonEl.innerHTML = isPassword
                ? '<i data-lucide="eye-off" class="w-5 h-5"></i>'
                : '<i data-lucide="eye" class="w-5 h-5"></i>';
            if (window.lucide) {
                window.lucide.createIcons({ attrs: { 'stroke-width': 1.75 } });
            }
        }
    };

    window.showToast = function (type, message) {
        var container = document.getElementById('toastContainer');
        if (!container || !message) return;

        var styles = {
            success: 'bg-white border-emerald-300 text-emerald-900',
            error: 'bg-white border-red-300 text-red-900',
            warning: 'bg-white border-amber-300 text-amber-900',
            info: 'bg-white border-blue-300 text-blue-900'
        };
        var iconNames = {
            success: 'check-circle-2',
            error: 'alert-circle',
            warning: 'alert-triangle',
            info: 'info'
        };
        var iconColors = {
            success: 'text-[#00A859]',
            error: 'text-red-600',
            warning: 'text-amber-600',
            info: 'text-blue-600'
        };

        var t = styles[type] ? type : 'info';
        var toast = document.createElement('div');
        toast.className = 'pointer-events-auto border rounded-xl shadow-lg p-3.5 flex items-start gap-3 transition-opacity duration-300 ' + styles[t];

        var iconWrap = document.createElement('span');
        iconWrap.className = 'shrink-0 mt-0.5 ' + iconColors[t];
        iconWrap.innerHTML = '<i data-lucide="' + iconNames[t] + '" class="w-5 h-5"></i>';

        var textWrap = document.createElement('div');
        textWrap.className = 'text-sm font-medium flex-1';
        textWrap.textContent = message;

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'text-slate-400 hover:text-slate-700 shrink-0';
        closeBtn.setAttribute('aria-label', 'Tutup pemberitahuan');
        closeBtn.innerHTML = '<i data-lucide="x" class="w-4 h-4"></i>';
        closeBtn.onclick = function () {
            toast.remove();
        };

        toast.appendChild(iconWrap);
        toast.appendChild(textWrap);
        toast.appendChild(closeBtn);
        container.appendChild(toast);

        if (window.lucide) {
            window.lucide.createIcons({ attrs: { 'stroke-width': 1.75 } });
        }

        setTimeout(function () {
            toast.classList.add('opacity-0');
            setTimeout(function () {
                if (toast.parentNode) toast.remove();
            }, 300);
        }, 4500);
    };

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function updateNotifBadge(count) {
        var badge = document.getElementById('notifBadge');
        if (!badge) return;
        var num = parseInt(count, 10) || 0;
        if (num > 0) {
            badge.textContent = num > 99 ? '99+' : String(num);
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    }

    window.loadNotifications = function () {
        var listEl = document.getElementById('notifListContainer');
        if (!listEl) return;

        listEl.innerHTML = '<div class="text-center py-8 text-sm text-[#64748B]">Memuat notifikasi...</div>';

        fetch(getBaseUrl('api/notifikasi.php'), { credentials: 'same-origin' })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data || !data.ok) {
                    listEl.innerHTML = '<div class="text-center py-8 text-sm text-red-600">Gagal memuat notifikasi.</div>';
                    return;
                }

                updateNotifBadge(data.unread_count);

                if (!data.items || data.items.length === 0) {
                    listEl.innerHTML = '<div class="bg-white border border-gray-200 rounded-xl p-6 text-center text-sm text-[#64748B]">Belum ada notifikasi untuk Anda.</div>';
                    return;
                }

                listEl.innerHTML = data.items.map(function (item) {
                    var unread = item.status_dibaca === 0;
                    var cardClass = unread
                        ? 'bg-[#ECFDF5] border-emerald-200'
                        : 'bg-white border-gray-200';
                    var dotHtml = unread
                        ? '<span class="w-2.5 h-2.5 rounded-full bg-[#00A859] shrink-0 mt-1"></span>'
                        : '';
                    return '<div class="border rounded-xl p-3.5 ' + cardClass + '" onclick="markSingleNotificationRead(' + item.id_notifikasi + ')">' +
                        '<div class="flex items-start justify-between gap-2">' +
                            '<div class="flex items-start gap-2">' +
                                dotHtml +
                                '<div>' +
                                    '<div class="text-sm font-bold text-[#1E293B]">' + escapeHtml(item.judul) + '</div>' +
                                    '<p class="text-xs text-[#64748B] mt-1 leading-relaxed">' + escapeHtml(item.pesan) + '</p>' +
                                    '<div class="text-[11px] text-[#64748B] mt-1.5">' + escapeHtml(item.waktu_teks) + '</div>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>';
                }).join('');
            })
            .catch(function () {
                listEl.innerHTML = '<div class="text-center py-8 text-sm text-red-600">Terjadi kesalahan jaringan saat memuat notifikasi.</div>';
            });
    };

    window.openNotifModal = function () {
        window.openModal('modalNotifikasi');
        window.loadNotifications();
    };

    window.markSingleNotificationRead = function (idNotif) {
        fetch(getBaseUrl('api/notifikasi.php'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'mark_read', id_notifikasi: idNotif })
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.ok) {
                    updateNotifBadge(data.unread_count);
                    window.loadNotifications();
                }
            });
    };

    window.markAllNotificationsRead = function () {
        fetch(getBaseUrl('api/notifikasi.php'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'mark_all_read' })
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.ok) {
                    updateNotifBadge(data.unread_count);
                    window.loadNotifications();
                    window.showToast('success', 'Seluruh notifikasi telah ditandai sudah dibaca.');
                }
            });
    };

    document.addEventListener('DOMContentLoaded', function () {
        var flashEl = document.getElementById('serverFlashData');
        if (flashEl) {
            var type = flashEl.getAttribute('data-type') || 'info';
            var msg = flashEl.getAttribute('data-message') || '';
            if (msg) {
                window.showToast(type, msg);
            }
        }
    });
})();
