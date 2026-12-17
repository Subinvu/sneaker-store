(() => {
    'use strict';

    const getMetaCsrf = () =>
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const getBodyData = (key) => document.body?.dataset?.[key] || '';

    const ensureToastContainer = () => {
        let container = document.getElementById('sh-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'sh-toast-container';
            container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            container.style.zIndex = '1090';
            document.body.appendChild(container);
        }
        return container;
    };

    const showToast = (message, variant = 'dark') => {
        if (!message) {
            return;
        }

        const container = ensureToastContainer();
        const toastEl = document.createElement('div');

        const bgMap = {
            dark: 'text-bg-dark',
            success: 'text-bg-success',
            danger: 'text-bg-danger',
            warning: 'text-bg-warning',
            secondary: 'text-bg-secondary',
        };
        const bgClass = bgMap[variant] || 'text-bg-dark';

        toastEl.className = `toast align-items-center border-0 rounded-3 shadow-sm ${bgClass}`;
        toastEl.setAttribute('role', 'status');
        toastEl.setAttribute('aria-live', 'polite');
        toastEl.setAttribute('aria-atomic', 'true');

        const wrapper = document.createElement('div');
        wrapper.className = 'd-flex';

        const body = document.createElement('div');
        body.className = 'toast-body small fw-medium';
        body.textContent = message;

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = `btn-close ${variant === 'warning' ? '' : 'btn-close-white'} me-2 m-auto`;
        closeBtn.setAttribute('data-bs-dismiss', 'toast');
        closeBtn.setAttribute('aria-label', 'Đóng');

        wrapper.appendChild(body);
        wrapper.appendChild(closeBtn);
        toastEl.appendChild(wrapper);
        container.appendChild(toastEl);

        if (window.bootstrap && window.bootstrap.Toast) {
            const toast = new window.bootstrap.Toast(toastEl, { delay: 3000 });
            toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
            toast.show();
        } else {
            setTimeout(() => toastEl.remove(), 3000);
        }
    };

    window.SneakerHub = window.SneakerHub || {};
    window.SneakerHub.showToast = showToast;
    window.SneakerHub.getCsrfToken = getMetaCsrf;

    const initLiveSearch = () => {
        const input = document.getElementById('live-search-input');
        const dropdown = document.getElementById('live-search-dropdown');
        const searchUrl = getBodyData('searchUrl');
        const catalogUrl = getBodyData('catalogUrl');

        if (!input || !dropdown || !searchUrl) {
            return;
        }

        let debounceTimer = null;
        let activeController = null;

        const hideDropdown = () => {
            dropdown.classList.add('d-none');
        };

        const clearDropdown = () => {
            while (dropdown.firstChild) {
                dropdown.removeChild(dropdown.firstChild);
            }
        };

        const renderMessage = (text) => {
            clearDropdown();
            const box = document.createElement('div');
            box.className = 'p-3 text-center text-muted small';
            box.textContent = text;
            dropdown.appendChild(box);
            dropdown.classList.remove('d-none');
        };

        const renderResults = (items, query) => {
            clearDropdown();

            if (!Array.isArray(items) || items.length === 0) {
                renderMessage('Không tìm thấy mẫu giày phù hợp.');
                return;
            }

            const list = document.createElement('div');
            list.className = 'list-group list-group-flush rounded-3 overflow-hidden';

            items.slice(0, 6).forEach((item) => {
                const row = document.createElement('a');
                row.href = item.url || '#';
                row.className = 'list-group-item list-group-item-action d-flex align-items-center gap-2 py-2 px-3 border-light';

                const thumb = document.createElement('img');
                thumb.src = item.thumb_url || '/images/no-sneaker.svg';
                thumb.alt = item.name || 'Sneaker';
                thumb.width = 44;
                thumb.height = 44;
                thumb.className = 'rounded-2 object-fit-cover flex-shrink-0 bg-light';
                thumb.loading = 'lazy';

                const info = document.createElement('div');
                info.className = 'min-w-0 flex-grow-1';

                const title = document.createElement('div');
                title.className = 'small fw-semibold text-dark text-truncate';
                title.textContent = item.name || '';

                const meta = document.createElement('div');
                meta.className = 'text-muted text-truncate';
                meta.style.fontSize = '0.75rem';
                meta.textContent = [item.brand, item.style_code].filter(Boolean).join(' · ');

                info.appendChild(title);
                info.appendChild(meta);

                const price = document.createElement('div');
                price.className = 'small fw-semibold text-dark text-nowrap ms-2';
                price.textContent = item.price_formatted || '';

                row.appendChild(thumb);
                row.appendChild(info);
                row.appendChild(price);
                list.appendChild(row);
            });

            if (catalogUrl) {
                const footer = document.createElement('a');
                footer.href = `${catalogUrl}?kw=${encodeURIComponent(query)}`;
                footer.className = 'list-group-item list-group-item-action text-center small fw-semibold py-2 bg-light text-dark';
                footer.textContent = `Xem tất cả kết quả cho "${query}"`;
                list.appendChild(footer);
            }

            dropdown.appendChild(list);
            dropdown.classList.remove('d-none');
        };

        input.addEventListener('input', () => {
            const q = input.value.trim();
            clearTimeout(debounceTimer);

            if (q.length === 0) {
                if (activeController) {
                    activeController.abort();
                }
                clearDropdown();
                hideDropdown();
                return;
            }

            debounceTimer = setTimeout(async () => {
                if (activeController) {
                    activeController.abort();
                }
                activeController = new AbortController();

                try {
                    const response = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, {
                        headers: { Accept: 'application/json' },
                        signal: activeController.signal,
                    });

                    if (response.status === 403) {
                        const lockedData = await response.json().catch(() => ({}));
                        if (lockedData?.redirect) {
                            window.location.href = lockedData.redirect;
                            return;
                        }
                    }

                    if (!response.ok) {
                        throw new Error('Search request failed');
                    }

                    const data = await response.json();
                    renderResults(data, q);
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        renderMessage('Không thể tìm kiếm lúc này. Vui lòng thử lại.');
                    }
                }
            }, 300);
        });

        input.addEventListener('focus', () => {
            if (input.value.trim().length > 0 && dropdown.children.length > 0) {
                dropdown.classList.remove('d-none');
            }
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                hideDropdown();
            }
        });

        document.addEventListener('click', (e) => {
            if (!input.contains(e.target) && !dropdown.contains(e.target)) {
                hideDropdown();
            }
        });
    };

    const syncWishlistButtons = (sneakerId, favorited) => {
        const buttons = document.querySelectorAll(
            `.sh-wishlist-btn[data-sneaker-id="${sneakerId}"], [data-wishlist-toggle][data-sneaker-id="${sneakerId}"]`
        );

        buttons.forEach((btn) => {
            btn.setAttribute('aria-pressed', favorited ? 'true' : 'false');
            btn.setAttribute('title', favorited ? 'Bỏ khỏi yêu thích' : 'Lưu vào yêu thích');

            const icon = btn.querySelector('i.bi');
            if (icon) {
                icon.classList.toggle('bi-heart-fill', favorited);
                icon.classList.toggle('text-danger', favorited);
                icon.classList.toggle('bi-heart', !favorited);
            }

            const label = btn.querySelector('[data-wishlist-label]');
            if (label) {
                label.textContent = favorited ? 'Đã yêu thích' : 'Lưu vào yêu thích';
            }
        });
    };

    const handleWishlistPageRemoval = (button, favorited) => {
        if (favorited) {
            return;
        }

        const grid = document.getElementById('wishlist-grid');
        if (!grid) {
            return;
        }

        const card = button.closest('[data-wishlist-card]');
        if (card) {
            card.remove();
        }

        const remaining = grid.querySelectorAll('[data-wishlist-card]').length;
        const countEl = document.querySelector('[data-wishlist-count]');
        if (countEl) {
            const current = parseInt(countEl.textContent || '0', 10);
            const nextCount = Number.isNaN(current) ? remaining : Math.max(0, current - 1);
            countEl.textContent = String(nextCount);
        }

        if (remaining === 0) {
            grid.classList.add('d-none');
            const emptyState = document.getElementById('wishlist-empty-state');
            if (emptyState) {
                emptyState.classList.remove('d-none');
            }
        }
    };

    const initWishlistToggle = () => {
        const toggleTemplateUrl = getBodyData('wishlistToggleUrl');
        const loginUrl = getBodyData('loginUrl') || '/login';

        if (!toggleTemplateUrl) {
            return;
        }

        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('.sh-wishlist-btn, [data-wishlist-toggle]');
            if (!btn) {
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            const sneakerId = btn.dataset.sneakerId;
            if (!sneakerId || btn.dataset.loading === '1') {
                return;
            }

            const url = toggleTemplateUrl.replace(/\/0$/, `/${encodeURIComponent(sneakerId)}`);
            btn.dataset.loading = '1';

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': getMetaCsrf(),
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({}),
                });

                if (response.status === 401) {
                    window.location.href = loginUrl;
                    return;
                }

                if (response.status === 419) {
                    window.location.reload();
                    return;
                }

                const data = await response.json();
                if (response.status === 403 && data?.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                if (!response.ok || !data.ok) {
                    throw new Error(data.message || 'Không thể cập nhật danh sách yêu thích.');
                }

                syncWishlistButtons(sneakerId, Boolean(data.favorited));
                handleWishlistPageRemoval(btn, Boolean(data.favorited));
                showToast(data.message || 'Đã cập nhật danh sách yêu thích.', data.favorited ? 'dark' : 'secondary');
            } catch (err) {
                showToast(err.message || 'Có lỗi xảy ra, vui lòng thử lại.', 'danger');
            } finally {
                delete btn.dataset.loading;
            }
        });
    };

    const initPasswordToggle = () => {
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-toggle-password]');
            if (!btn) {
                return;
            }
            const targetId = btn.getAttribute('data-toggle-password');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) {
                return;
            }
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';

            const icon = btn.querySelector('i.bi');
            if (icon) {
                icon.classList.toggle('bi-eye', !isHidden);
                icon.classList.toggle('bi-eye-slash', isHidden);
            }
            btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        });
    };

    document.addEventListener('DOMContentLoaded', () => {
        initLiveSearch();
        initWishlistToggle();
        initPasswordToggle();
    });
})();
