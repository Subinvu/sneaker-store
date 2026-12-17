(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const dataEl = document.getElementById('pdp-data');
        if (!dataEl) {
            return;
        }

        let pdp;
        try {
            pdp = JSON.parse(dataEl.textContent || '{}');
        } catch {
            return;
        }

        const mainImg = document.getElementById('pdp-main-image');
        const mainCaption = document.getElementById('pdp-main-caption');
        const thumbStrip = document.getElementById('pdp-thumbnail-strip');
        const prevBtn = document.getElementById('pdp-gallery-prev');
        const nextBtn = document.getElementById('pdp-gallery-next');

        const colorButtons = document.querySelectorAll('[data-pdp-color-btn]');
        const colorNameEl = document.getElementById('pdp-selected-color-name');
        const sizeGrid = document.getElementById('pdp-size-grid');
        const priceEl = document.getElementById('pdp-price');
        const skuEl = document.getElementById('pdp-sku');
        const stockHintEl = document.getElementById('pdp-stock-hint');

        const qtyInput = document.getElementById('pdp-qty-input');
        const qtyMinusBtn = document.getElementById('pdp-qty-minus');
        const qtyPlusBtn = document.getElementById('pdp-qty-plus');
        const addToCartBtn = document.getElementById('pdp-add-to-cart-btn');

        const allImages = Array.isArray(pdp.images) ? pdp.images : [];
        const allVariants = Array.isArray(pdp.variants) ? pdp.variants : [];

        let selectedColorId = pdp.initial_color_id ?? null;
        let selectedVariantId = null;
        let currentImages = [];
        let currentImageIndex = 0;

        const notify = (msg, variant = 'dark') => {
            if (window.SneakerHub && typeof window.SneakerHub.showToast === 'function') {
                window.SneakerHub.showToast(msg, variant);
            }
        };

        const getVariantsForColor = (colorId) => {
            if (colorId === null || colorId === undefined) {
                return allVariants;
            }
            return allVariants.filter((v) => Number(v.color_id) === Number(colorId));
        };

        const getSelectedVariant = () =>
            allVariants.find((v) => Number(v.id) === Number(selectedVariantId)) || null;

        const setMainImage = (index) => {
            if (!mainImg || currentImages.length === 0) {
                return;
            }

            const safeIndex = ((index % currentImages.length) + currentImages.length) % currentImages.length;
            currentImageIndex = safeIndex;
            const img = currentImages[safeIndex];

            mainImg.src = img.url;
            mainImg.alt = img.caption || 'Sneaker';
            if (mainCaption) {
                mainCaption.textContent = img.caption || '';
                mainCaption.classList.toggle('d-none', !img.caption);
            }

            if (thumbStrip) {
                thumbStrip.querySelectorAll('[data-pdp-thumb-btn]').forEach((btn, idx) => {
                    btn.classList.toggle('border-dark', idx === safeIndex);
                    btn.classList.toggle('border-2', idx === safeIndex);
                    btn.classList.toggle('opacity-75', idx !== safeIndex);
                });
            }
        };

        const renderThumbnails = () => {
            if (!thumbStrip) {
                return;
            }

            while (thumbStrip.firstChild) {
                thumbStrip.removeChild(thumbStrip.firstChild);
            }

            currentImages.forEach((img, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.dataset.pdpThumbBtn = '1';
                btn.className = 'btn p-0 border rounded-3 overflow-hidden bg-light flex-shrink-0';
                btn.style.width = '72px';
                btn.style.height = '72px';
                btn.setAttribute('aria-label', `Ảnh ${idx + 1}`);

                const thumbImg = document.createElement('img');
                thumbImg.src = img.url;
                thumbImg.alt = img.caption || `Ảnh ${idx + 1}`;
                thumbImg.className = 'w-100 h-100 object-fit-cover';

                btn.appendChild(thumbImg);
                btn.addEventListener('click', () => setMainImage(idx));
                thumbStrip.appendChild(btn);
            });

            const showNav = currentImages.length > 1;
            if (prevBtn) {
                prevBtn.classList.toggle('d-none', !showNav);
            }
            if (nextBtn) {
                nextBtn.classList.toggle('d-none', !showNav);
            }

            setMainImage(0);
        };

        const filterImagesByColor = (colorId) => {
            if (colorId === null || colorId === undefined) {
                currentImages = allImages;
            } else {
                const matched = allImages.filter(
                    (img) => Number(img.color_id) === Number(colorId) || img.color_id === null
                );
                currentImages = matched.length > 0 ? matched : allImages;
            }
            renderThumbnails();
        };

        const clampQuantity = () => {
            if (!qtyInput) {
                return 1;
            }
            const variant = getSelectedVariant();
            const maxAllowed = variant && variant.stock > 0 ? Math.min(variant.stock, 10) : 1;
            let val = parseInt(qtyInput.value || '1', 10);
            if (Number.isNaN(val) || val < 1) {
                val = 1;
            }
            if (val > maxAllowed) {
                val = maxAllowed;
            }
            qtyInput.value = String(val);
            qtyInput.max = String(maxAllowed);
            return val;
        };

        const updateVariantDisplay = () => {
            const variant = getSelectedVariant();

            if (priceEl) {
                priceEl.textContent = variant ? variant.price_formatted : pdp.base_price_formatted;
            }

            if (skuEl) {
                skuEl.textContent = variant ? variant.sku : '—';
            }

            if (stockHintEl) {
                stockHintEl.className = 'small mt-2';
                if (pdp.is_out_of_stock) {
                    stockHintEl.classList.add('text-danger', 'fw-medium');
                    stockHintEl.textContent = 'Sản phẩm hiện đang tạm hết hàng.';
                } else if (!variant) {
                    const colorVariants = getVariantsForColor(selectedColorId);
                    const hasAnyStock = colorVariants.some((v) => v.stock > 0);
                    stockHintEl.classList.add(hasAnyStock ? 'text-muted' : 'text-danger');
                    stockHintEl.textContent = hasAnyStock
                        ? 'Vui lòng chọn size EU để kiểm tra tồn kho.'
                        : 'Phối màu này hiện đã hết hàng, vui lòng chọn màu khác.';
                } else if (variant.stock <= 0) {
                    stockHintEl.classList.add('text-danger', 'fw-medium');
                    stockHintEl.textContent = `Size EU ${variant.eu_size} đã hết hàng.`;
                } else if (variant.stock <= 3) {
                    stockHintEl.classList.add('text-warning', 'fw-semibold');
                    stockHintEl.textContent = `Chỉ còn ${variant.stock} đôi size EU ${variant.eu_size}.`;
                } else {
                    stockHintEl.classList.add('text-success');
                    stockHintEl.textContent = `Còn ${variant.stock} đôi size EU ${variant.eu_size} — Sẵn sàng giao hàng.`;
                }
            }

            if (addToCartBtn) {
                const canBuy = !pdp.is_out_of_stock && variant && variant.stock > 0;
                addToCartBtn.disabled = !canBuy;
            }

            clampQuantity();
        };

        const renderSizes = () => {
            if (!sizeGrid) {
                return;
            }

            while (sizeGrid.firstChild) {
                sizeGrid.removeChild(sizeGrid.firstChild);
            }

            const variants = getVariantsForColor(selectedColorId);

            if (variants.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'col-12 text-muted small';
                empty.textContent = 'Chưa có thông tin kích cỡ cho màu này.';
                sizeGrid.appendChild(empty);
                selectedVariantId = null;
                updateVariantDisplay();
                return;
            }

            const stillValid = variants.some((v) => Number(v.id) === Number(selectedVariantId) && v.stock > 0);
            if (!stillValid) {
                const firstInStock = variants.find((v) => v.stock > 0);
                selectedVariantId = firstInStock ? firstInStock.id : null;
            }

            variants.forEach((variant) => {
                const col = document.createElement('div');
                col.className = 'col';

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'sh-size-tile w-100';
                btn.textContent = `EU ${variant.eu_size}`;
                btn.disabled = variant.stock <= 0 || pdp.is_out_of_stock;

                if (Number(variant.id) === Number(selectedVariantId) && !btn.disabled) {
                    btn.classList.add('active');
                }

                if (variant.stock > 0 && variant.stock <= 3) {
                    btn.title = `Chỉ còn ${variant.stock} đôi`;
                } else if (variant.stock <= 0) {
                    btn.title = 'Hết hàng';
                }

                btn.addEventListener('click', () => {
                    if (btn.disabled) {
                        return;
                    }
                    selectedVariantId = variant.id;
                    sizeGrid.querySelectorAll('.sh-size-tile').forEach((tile) => {
                        tile.classList.remove('active');
                    });
                    btn.classList.add('active');
                    updateVariantDisplay();
                });

                col.appendChild(btn);
                sizeGrid.appendChild(col);
            });

            updateVariantDisplay();
        };

        const selectColor = (colorId, colorName) => {
            selectedColorId = colorId;
            selectedVariantId = null;

            colorButtons.forEach((btn) => {
                const isActive = Number(btn.dataset.colorId) === Number(colorId);
                btn.classList.toggle('border-dark', isActive);
                btn.classList.toggle('border-2', isActive);
                btn.classList.toggle('fw-semibold', isActive);
                btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });

            if (colorNameEl && colorName) {
                colorNameEl.textContent = colorName;
            }

            filterImagesByColor(colorId);
            renderSizes();
        };

        colorButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                selectColor(Number(btn.dataset.colorId), btn.dataset.colorName || '');
            });
        });

        if (prevBtn) {
            prevBtn.addEventListener('click', () => setMainImage(currentImageIndex - 1));
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', () => setMainImage(currentImageIndex + 1));
        }

        if (qtyMinusBtn && qtyInput) {
            qtyMinusBtn.addEventListener('click', () => {
                const current = clampQuantity();
                qtyInput.value = String(Math.max(1, current - 1));
            });
        }

        if (qtyPlusBtn && qtyInput) {
            qtyPlusBtn.addEventListener('click', () => {
                const variant = getSelectedVariant();
                const maxAllowed = variant && variant.stock > 0 ? Math.min(variant.stock, 10) : 1;
                const current = clampQuantity();
                qtyInput.value = String(Math.min(maxAllowed, current + 1));
            });
        }

        if (qtyInput) {
            qtyInput.addEventListener('change', clampQuantity);
        }

        if (addToCartBtn) {
            addToCartBtn.addEventListener('click', async () => {
                const variant = getSelectedVariant();
                if (!variant || variant.stock <= 0) {
                    notify('Vui lòng chọn size giày còn hàng.', 'warning');
                    return;
                }

                if (!pdp.cart_add_url) {
                    notify('Không thể thêm vào giỏ hàng lúc này, vui lòng thử lại.', 'warning');
                    return;
                }

                const quantity = clampQuantity();
                const originalHtml = addToCartBtn.innerHTML;
                addToCartBtn.disabled = true;
                addToCartBtn.textContent = 'Đang thêm...';

                try {
                    const csrfToken = window.SneakerHub?.getCsrfToken?.()
                        || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                        || '';

                    const response = await fetch(pdp.cart_add_url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            variant_id: variant.id,
                            quantity,
                        }),
                    });

                    if (response.status === 419) {
                        window.location.reload();
                        return;
                    }

                    const data = await response.json();

                    if ((response.status === 401 || response.status === 403) && data?.redirect) {
                        window.location.href = data.redirect;
                        return;
                    }

                    if (!response.ok || !data.ok) {
                        throw new Error(data.message || 'Không thể thêm vào giỏ hàng.');
                    }

                    const badge = document.getElementById('cart-count-badge');
                    if (badge && data.cart_count !== undefined) {
                        badge.textContent = String(data.cart_count);
                    }

                    notify(data.message || 'Đã thêm vào giỏ hàng!', 'dark');
                } catch (err) {
                    notify(err.message || 'Không thể thêm vào giỏ hàng.', 'danger');
                } finally {
                    addToCartBtn.innerHTML = originalHtml;
                    updateVariantDisplay();
                }
            });
        }

        // Khởi tạo trạng thái ban đầu cho gallery & size
        const initialBtn = Array.from(colorButtons).find(
            (b) => Number(b.dataset.colorId) === Number(selectedColorId)
        );
        selectColor(selectedColorId, initialBtn?.dataset.colorName || '');
    });
})();
