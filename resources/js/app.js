for (const menu of document.querySelectorAll('[data-site-menu]')) {
    const menuTrigger = menu.querySelector('summary');
    menu.addEventListener('toggle', () => menuTrigger.setAttribute('aria-expanded', String(menu.open)));
    menuTrigger.setAttribute('aria-expanded', String(menu.open));
    menu.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            menu.open = false;
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (!menu.contains(event.target)) {
            menu.open = false;
        }
    });
}

const backToTop = document.querySelector('[data-back-to-top]');
if (backToTop) {
    const updateBackToTop = () => { backToTop.hidden = window.scrollY < window.innerHeight * 0.75; };
    window.addEventListener('scroll', updateBackToTop, { passive: true });
    window.addEventListener('resize', updateBackToTop);
    window.addEventListener('pageshow', updateBackToTop);
    updateBackToTop();
    backToTop.addEventListener('click', () => {
        document.querySelector('body > header a')?.focus({ preventScroll: true });
        window.scrollTo({ top: 0 });
    });
}

for (const rail of document.querySelectorAll('[data-reference-rail]')) {
    const track = rail.querySelector('[data-reference-track]');
    const controls = rail.querySelector('[data-reference-controls]');
    const buttons = [...controls.querySelectorAll('[data-reference-step]')];
    const cards = [...track.children];
    let copies = [];
    let cycleWidth = 0;
    let hovered = false;
    let visible = false;
    let lastInteraction = 0;
    let animationFrame = 0;
    let previousFrame = null;
    let distance = 0;
    const move = (direction) => {
        const [first, next] = cards;
        if (next) {
            const step = next.getBoundingClientRect().left - first.getBoundingClientRect().left;
            if (direction < 0 && track.scrollLeft < step && cycleWidth) {
                track.scrollLeft += cycleWidth;
            }
            track.scrollBy({ left: direction * step, behavior: 'smooth' });
        }
    };
    const updateLoop = () => {
        const first = cards[0].getBoundingClientRect();
        const last = cards.at(-1).getBoundingClientRect();
        const overflowing = cards.length > 1 && last.right - first.left > track.clientWidth + 2;
        controls.hidden = !overflowing;
        track.toggleAttribute('data-reference-overflow', overflowing);
        if (!overflowing) {
            copies.forEach(copy => copy.remove());
            copies = [];
            cycleWidth = 0;
            return;
        }
        if (copies.length === 0) {
            copies = cards.map(card => {
                const copy = card.cloneNode(true);
                copy.setAttribute('aria-hidden', 'true');
                copy.querySelectorAll('a').forEach(link => { link.tabIndex = -1; });
                return copy;
            });
            track.append(...copies);
        }
        cycleWidth = copies[0].getBoundingClientRect().left - cards[0].getBoundingClientRect().left;
    };
    for (const button of buttons) {
        button.addEventListener('click', () => {
            lastInteraction = Date.now();
            move(Number(button.dataset.referenceStep));
        });
    }
    track.addEventListener('pointerenter', event => {
        if (event.pointerType === 'mouse') hovered = true;
    });
    track.addEventListener('pointerleave', () => { hovered = false; });
    track.addEventListener('pointerdown', () => { lastInteraction = Date.now(); });
    track.addEventListener('wheel', () => { lastInteraction = Date.now(); }, { passive: true });
    const animate = (now) => {
        if (!visible) return;
        const elapsed = previousFrame === null ? 0 : Math.min(now - previousFrame, 50);
        previousFrame = now;
        if (hovered || document.hidden || !cycleWidth || track.matches(':focus-within')
            || Date.now() - lastInteraction < 2500) {
            distance = 0;
        } else {
            distance += elapsed * 0.035;
            const pixels = Math.floor(distance);
            if (pixels > 0) {
                track.scrollLeft = (track.scrollLeft + pixels) % cycleWidth;
                distance -= pixels;
            }
        }
        animationFrame = requestAnimationFrame(animate);
    };
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        if (visible) {
            animationFrame = requestAnimationFrame(animate);
        } else {
            cancelAnimationFrame(animationFrame);
            previousFrame = null;
            distance = 0;
        }
    }).observe(track);
    new ResizeObserver(updateLoop).observe(track);
    updateLoop();
}

document.querySelector('[data-form-feedback]')?.focus();
document.querySelectorAll('[data-form-feedback] a[href^="#"]').forEach(link => {
    link.addEventListener('click', () => document.querySelector(link.hash)?.focus());
});

const contactForm = document.querySelector('[data-contact-form]');
if (contactForm) {
    const initialSubmitLabel = contactForm.querySelector('[data-submit-label]').textContent;
    contactForm.addEventListener('submit', () => {
        const button = contactForm.querySelector('button[type="submit"]');
        button.disabled = true;
        button.querySelector('[data-submit-label]').textContent = 'Gönderiliyor…';
    });
    window.addEventListener('pageshow', () => {
        const label = contactForm.querySelector('[data-submit-label]');
        if (label.textContent === 'Gönderiliyor…') {
            label.textContent = initialSubmitLabel;
            label.closest('button').disabled = false;
        }
    });
}

const filterPanel = document.querySelector('[data-catalog-filters]');
if (filterPanel) {
    const screen = window.matchMedia('(min-width: 80rem)');
    filterPanel.open = screen.matches || filterPanel.dataset.active === 'true';
    screen.addEventListener('change', event => { filterPanel.open = event.matches || filterPanel.dataset.active === 'true'; });
}

for (const gallery of document.querySelectorAll('[data-gallery]')) {
    const viewer = gallery.querySelector('[data-viewer]');
    const opener = gallery.querySelector('[data-gallery-open]');
    const main = gallery.querySelector('[data-gallery-main]');
    const large = viewer.querySelector('[data-large]');
    const stage = viewer.querySelector('[data-stage]');
    const error = viewer.querySelector('[data-image-error]');
    const loading = viewer.querySelector('[data-image-loading]');
    const retry = viewer.querySelector('[data-image-retry]');
    function beginImageLoad(source) {
        error.hidden = true;
        loading.hidden = false;
        large.hidden = true;
        zoom.disabled = true;
        stage.setAttribute('aria-busy', 'true');
        large.src = source;
        if (large.complete && large.naturalWidth) large.dispatchEvent(new Event('load'));
    }
    retry.addEventListener('click', () => { const source = large.src; large.removeAttribute('src'); beginImageLoad(source); });
    const zoom = viewer.querySelector('[data-zoom]');
    const thumbs = [...gallery.querySelectorAll('[data-slide]')];
    const total = thumbs.length || 1;
    let current = 0;

    for (const thumb of thumbs) {
        viewer.querySelector('[data-viewer-thumbs]').append(thumb.cloneNode(true));
    }

    function setZoom(active) {
        if (active && large.src !== opener.href) {
            beginImageLoad(opener.href);
        }
        stage.classList.toggle('zoomed', active);
        zoom.setAttribute('aria-pressed', String(active));
        zoom.querySelector('span').textContent = active ? 'Uzaklaştır' : 'Yakınlaştır';
        stage.scrollTo((stage.scrollWidth - stage.clientWidth) / 2, (stage.scrollHeight - stage.clientHeight) / 2);
    }

    large.addEventListener('error', () => {
        large.hidden = true;
        error.hidden = false;
        loading.hidden = true;
        stage.setAttribute('aria-busy', 'false');
        zoom.disabled = true;
    });
    large.addEventListener('load', () => {
        large.hidden = false;
        loading.hidden = true;
        stage.setAttribute('aria-busy', 'false');
        error.hidden = true;
        zoom.disabled = false;
    });

    function selectSlide(index) {
        current = (index + total) % total;
        const selected = thumbs[current];
        if (selected) {
            main.width = Number(selected.dataset.width);
            main.height = Number(selected.dataset.height);
            if (selected.dataset.srcset) {
                main.srcset = selected.dataset.srcset;
            } else {
                main.removeAttribute('srcset');
            }
            main.src = selected.href;
            main.alt = selected.querySelector('img').alt;
            opener.href = selected.dataset.full;
        }
        if (viewer.open) {
            beginImageLoad(main.src);
            large.alt = main.alt;
            setZoom(false);
        }
        for (const thumb of gallery.querySelectorAll('[data-slide]')) {
            const active = Number(thumb.dataset.slide) === current;
            thumb.setAttribute('aria-current', String(active));
            if (active && viewer.contains(thumb) === viewer.open) {
                const strip = thumb.parentElement;
                strip.scrollLeft += thumb.getBoundingClientRect().left - strip.getBoundingClientRect().left - (strip.clientWidth - thumb.clientWidth) / 2;
            }
        }
        gallery.querySelectorAll('[data-counter]').forEach(counter => {
            counter.textContent = (current + 1) + ' / ' + total;
        });
    }

    opener.addEventListener('click', event => {
        if (!viewer.showModal) return;
        event.preventDefault();
        viewer.showModal();
        selectSlide(current);
    });
    gallery.addEventListener('click', event => {
        const thumb = event.target.closest('[data-slide]');
        const step = event.target.closest('[data-step]');
        if (thumb) {
            event.preventDefault();
            selectSlide(Number(thumb.dataset.slide));
        }
        if (step) selectSlide(current + Number(step.dataset.step));
    });
    viewer.addEventListener('click', event => {
        if (event.target !== viewer) return;
        const bounds = viewer.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) {
            viewer.close();
        }
    });
    viewer.querySelector('[data-close]').addEventListener('click', () => viewer.close());
    viewer.addEventListener('close', () => {
        selectSlide(current);
        opener.focus({ preventScroll: true });
    });
    gallery.addEventListener('keydown', event => {
        if (!['ArrowLeft', 'ArrowRight'].includes(event.key) || (stage.classList.contains('zoomed') && viewer.open)) return;
        event.preventDefault();
        selectSlide(current + (event.key === 'ArrowRight' ? 1 : -1));
    });
    for (const target of [zoom, large]) {
        target.addEventListener('click', () => setZoom(!stage.classList.contains('zoomed')));
    }
    let touchStart;
    stage.addEventListener('touchstart', event => {
        touchStart = event.touches.length === 1 ? event.touches[0] : null;
    }, { passive: true });
    stage.addEventListener('touchend', event => {
        if (!touchStart || stage.classList.contains('zoomed')) return;
        const dx = event.changedTouches[0].clientX - touchStart.clientX;
        const dy = event.changedTouches[0].clientY - touchStart.clientY;
        if (Math.abs(dx) > Math.max(50, Math.abs(dy))) selectSlide(current + (dx < 0 ? 1 : -1));
    }, { passive: true });
}

for (const slider of document.querySelectorAll('[data-home-slider]')) {
    const slides = [...slider.querySelectorAll('[data-home-slide]')];
    if (slides.length < 2) continue;

    let current = 0;
    function showSlide(index) {
        slides[current].hidden = true;
        current = (index + slides.length) % slides.length;
        slides[current].hidden = false;
        slider.querySelector('[data-current]').textContent = current + 1;
    }

    const selected = slides.findIndex(slide => '#' + slide.id === location.hash);
    if (selected > 0) showSlide(selected);
    slider.querySelector('[data-slide-controls]').hidden = false;
    for (const button of slider.querySelectorAll('[data-move]')) {
        button.addEventListener('click', () => showSlide(current + Number(button.dataset.move)));
    }
    slider.addEventListener('keydown', event => {
        if (event.key === 'ArrowRight') showSlide(current + 1);
        if (event.key === 'ArrowLeft') showSlide(current - 1);
    });
}

const productInfo = document.querySelector('[data-product-info]');
if (productInfo) {
    const copyTimers = new WeakMap();
    const copyText = async (text, container) => {
        if (window.isSecureContext && navigator.clipboard?.writeText) {
            try {
                await navigator.clipboard.writeText(text);
                return true;
            } catch {
                // İzin reddedildiğinde tarayıcının eski kopyalama yöntemi denenir.
            }
        }
        const field = document.createElement('textarea');
        field.value = text;
        field.readOnly = true;
        field.tabIndex = -1;
        field.style.cssText = 'position:fixed;top:0;left:0;width:1px;height:1px;opacity:0;font-size:16px';
        const focused = document.activeElement;
        container.append(field);
        try {
            field.focus({ preventScroll: true });
            field.select();
            field.setSelectionRange(0, field.value.length);
            return document.execCommand('copy');
        } catch {
            return false;
        } finally {
            field.remove();
            focused?.focus({ preventScroll: true });
        }
    };
    const shareDialog = productInfo.querySelector('[data-share-dialog]');
    const shareTrigger = productInfo.querySelector('[data-share-open]');

    shareDialog?.addEventListener('close', () => shareTrigger.focus({ preventScroll: true }));
    shareDialog?.addEventListener('click', (event) => {
        if (event.target === shareDialog) shareDialog.close();
    });

    productInfo.addEventListener('click', async (event) => {
        const button = event.target.closest('button');
        if (!button) return;
        if (button === shareTrigger) {
            if (shareDialog && !shareDialog.open) {
                shareDialog.querySelector('[data-copy-status]').textContent = '';
                shareDialog.showModal();
            }
            return;
        }
        if (button.hasAttribute('data-print')) {
            window.print();
            return;
        }
        if (!button.hasAttribute('data-copy')) return;

        const dialog = button.closest('dialog');
        const status = (dialog || productInfo).querySelector('[data-copy-status]');
        if (await copyText(button.dataset.copy, dialog || productInfo)) {
            status.textContent = '';
            const label = button.querySelector('[data-copy-label]');
            label.dataset.originalText ??= label.textContent;
            clearTimeout(copyTimers.get(button));
            label.textContent = 'Kopyalandı';
            copyTimers.set(button, setTimeout(() => {
                label.textContent = label.dataset.originalText;
                copyTimers.delete(button);
            }, 2500));
        } else {
            dialog?.querySelector('input[readonly]').select();
            status.textContent = dialog ? 'Seçili bağlantıyı elle kopyalayın.' : 'Elle kopyalayın: ' + button.dataset.copy;
        }
    });
}

const catalogFullscreen = document.querySelector('[data-catalog-fullscreen]');
const catalogViewer = document.querySelector('[data-catalog-viewer]');
if (catalogFullscreen && catalogViewer) {
    const exit = catalogViewer.querySelector('[data-catalog-exit] button');
    const blocked = [];
    function isolateCatalog(active) {
        if (active) {
            catalogViewer.setAttribute('role', 'dialog');
            catalogViewer.setAttribute('aria-modal', 'true');
            catalogViewer.setAttribute('aria-label', 'Katalog tam ekran görüntüleyici');
            let current = catalogViewer;
            while (current.parentElement && current !== document.body) {
                for (const sibling of current.parentElement.children) {
                    if (sibling !== current && !sibling.inert) {
                        sibling.inert = true;
                        blocked.push(sibling);
                    }
                }
                current = current.parentElement;
            }
        } else {
            catalogViewer.removeAttribute('role');
            catalogViewer.removeAttribute('aria-modal');
            while (blocked.length) blocked.pop().inert = false;
        }
    }
    catalogFullscreen.addEventListener('click', async (event) => {
        event.preventDefault();
        if (catalogViewer.requestFullscreen && document.fullscreenEnabled) {
            try {
                await catalogViewer.requestFullscreen();
                exit.focus();
                return;
            } catch {
                // Aynı PDF çerçevesi sayfa içinde büyütülebilir.
            }
        }
        isolateCatalog(true);
        catalogViewer.classList.add('catalog-viewer-expanded');
        exit.focus();
    });

    const closeCatalog = () => {
        if (document.fullscreenElement === catalogViewer) {
            document.exitFullscreen();
        } else {
            catalogViewer.classList.remove('catalog-viewer-expanded');
            isolateCatalog(false);
            catalogFullscreen.focus();
        }
    };

    catalogViewer.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab' || !catalogViewer.classList.contains('catalog-viewer-expanded')) return;
        const frame = catalogViewer.querySelector('[data-catalog-frame]');
        if (event.shiftKey && document.activeElement === exit) {
            event.preventDefault();
            frame.focus();
        } else if (!event.shiftKey && document.activeElement === frame) {
            event.preventDefault();
            exit.focus();
        }
    });
    exit.addEventListener('click', closeCatalog);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && catalogViewer.classList.contains('catalog-viewer-expanded')) closeCatalog();
    });
    document.addEventListener('fullscreenchange', () => {
        if (!document.fullscreenElement) catalogFullscreen.focus();
    });
}
