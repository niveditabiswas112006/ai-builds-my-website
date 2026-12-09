import 'bootstrap/dist/js/bootstrap.bundle.min.js';

document.addEventListener('DOMContentLoaded', () => {
    initAccessibleFormValidation();
    initMultiStepWizard();
    initFileUploadPreviews();
    initCopyButtons();
    initEditorRepeaters();
    initPreviewViewportSwitcher();
    initSubmitSpinners();
    initScrollBirdCompanion();
});

function initAccessibleFormValidation() {
    const announcer = document.createElement('div');
    announcer.setAttribute('aria-live', 'polite');
    announcer.classList.add('visually-hidden');
    document.body.append(announcer);

    const syncAria = (el) => {
        if (!el.matches?.('input, select, textarea')) return;
        const invalid = el.matches(':user-invalid') || el.classList.contains('user-invalid-fallback');
        el.setAttribute('aria-invalid', invalid ? 'true' : 'false');
    };

    document.querySelectorAll('input, select, textarea').forEach(syncAria);
    document.addEventListener('blur', (e) => syncAria(e.target), true);
    document.addEventListener('input', (e) => syncAria(e.target));
    document.addEventListener('invalid', (e) => {
        if (!CSS.supports('selector(:user-invalid)')) {
            e.target.classList.add('user-invalid-fallback');
        }
        syncAria(e.target);
    }, true);
}

function initMultiStepWizard() {
    const wizard = document.querySelector('[data-wizard-form]');
    if (!wizard) return;

    const steps = Array.from(wizard.querySelectorAll('[data-wizard-step]'));
    const indicators = Array.from(document.querySelectorAll('[data-step-indicator]'));
    let currentIndex = Number.parseInt(wizard.dataset.initialStep || '0', 10) || 0;

    // Auto-normalize URLs like "www.example.com" -> "https://www.example.com" on blur
    wizard.querySelectorAll('[data-url-normalize]').forEach((input) => {
        input.addEventListener('blur', () => {
            const val = input.value.trim();
            if (!val || ['none', 'na', 'n/a', 'nil', '-'].includes(val.toLowerCase())) {
                input.value = '';
                return;
            }
            if (!val.includes('://') && /^[A-Za-z0-9.-]+\.[A-Za-z]{2,}(\/.*)?$/.test(val)) {
                input.value = `https://${val}`;
            }
        });
    });

    const showStep = (idx) => {
        currentIndex = Math.max(0, Math.min(idx, steps.length - 1));
        steps.forEach((stepEl, i) => {
            if (i === currentIndex) {
                stepEl.hidden = false;
                const heading = stepEl.querySelector('h2, h3');
                if (heading) {
                    heading.setAttribute('tabindex', '-1');
                    heading.focus({ preventScroll: false });
                }
            } else {
                stepEl.hidden = true;
            }
        });

        indicators.forEach((ind, i) => {
            ind.setAttribute('aria-current', i === currentIndex ? 'step' : 'false');
            ind.dataset.state = i < currentIndex ? 'done' : (i === currentIndex ? 'active' : 'pending');
        });
    };

    wizard.querySelectorAll('[data-wizard-next]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const currentStepEl = steps[currentIndex];
            const requiredInputs = Array.from(currentStepEl.querySelectorAll('input, select, textarea'));
            for (const input of requiredInputs) {
                if (!input.checkValidity()) {
                    input.reportValidity();
                    return;
                }
            }
            showStep(currentIndex + 1);
        });
    });

    wizard.querySelectorAll('[data-wizard-prev]').forEach((btn) => {
        btn.addEventListener('click', () => showStep(currentIndex - 1));
    });

    indicators.forEach((ind, i) => {
        ind.addEventListener('click', () => {
            if (i <= currentIndex) {
                showStep(i);
            }
        });
    });

    showStep(currentIndex);
}

function initFileUploadPreviews() {
    document.querySelectorAll('[data-file-preview-input]').forEach((input) => {
        const previewContainer = document.getElementById(input.dataset.filePreviewInput);
        if (!previewContainer) return;

        input.addEventListener('change', () => {
            previewContainer.innerHTML = '';
            const files = Array.from(input.files || []);
            if (files.length === 0) return;

            files.forEach((file) => {
                const chip = document.createElement('div');
                chip.className = 'flex items-center gap-3 p-2.5 rounded-xl border border-purple-200 bg-white/90 text-sm';

                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.className = 'w-11 h-11 rounded-lg object-cover border border-purple-100 shrink-0';
                    img.alt = file.name;
                    img.src = URL.createObjectURL(file);
                    img.onload = () => URL.revokeObjectURL(img.src);
                    chip.appendChild(img);
                } else {
                    const badge = document.createElement('span');
                    badge.className = 'px-2 py-1 rounded-lg bg-purple-100 text-purple-800 font-mono text-xs font-semibold shrink-0';
                    badge.textContent = (file.name.split('.').pop() || 'DOC').toUpperCase();
                    chip.appendChild(badge);
                }

                const meta = document.createElement('div');
                meta.className = 'min-w-0 flex-1';
                const nameEl = document.createElement('p');
                nameEl.className = 'font-medium text-slate-900 truncate m-0';
                nameEl.textContent = file.name;
                const sizeEl = document.createElement('p');
                sizeEl.className = 'text-xs text-slate-500 m-0';
                sizeEl.textContent = `${(file.size / 1024).toFixed(1)} KB`;

                meta.appendChild(nameEl);
                meta.appendChild(sizeEl);
                chip.appendChild(meta);
                previewContainer.appendChild(chip);
            });
        });
    });
}

function initCopyButtons() {
    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.dataset.copyText;
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                const original = btn.textContent;
                btn.textContent = 'Copied URL';
                setTimeout(() => {
                    btn.textContent = original;
                }, 1800);
            } catch {
                // Fallback ignored if clipboard blocked
            }
        });
    });
}

function initEditorRepeaters() {
    document.querySelectorAll('[data-add-repeater-row]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const containerId = btn.dataset.addRepeaterRow;
            const templateId = btn.dataset.repeaterTemplate;
            const container = document.getElementById(containerId);
            const tpl = document.getElementById(templateId);
            if (!container || !tpl) return;

            const idx = container.querySelectorAll('[data-repeater-row]').length;
            const html = tpl.innerHTML.replace(/__INDEX__/g, String(idx));
            const wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            const row = wrapper.firstElementChild;
            if (row) {
                container.appendChild(row);
                bindRemoveRow(row);
            }
        });
    });

    document.querySelectorAll('[data-repeater-row]').forEach(bindRemoveRow);
}

function bindRemoveRow(row) {
    const removeBtn = row.querySelector('[data-remove-repeater-row]');
    if (!removeBtn) return;
    removeBtn.addEventListener('click', () => row.remove());
}

function initPreviewViewportSwitcher() {
    const frame = document.getElementById('preview-iframe');
    const buttons = document.querySelectorAll('[data-viewport-width]');
    if (!frame || buttons.length === 0) return;

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const width = btn.dataset.viewportWidth;
            frame.style.maxWidth = width;
            buttons.forEach((b) => {
                b.dataset.active = b === btn ? 'true' : 'false';
                b.classList.toggle('bg-violet-600', b === btn);
                b.classList.toggle('text-white', b === btn);
                b.classList.toggle('bg-white', b !== btn);
                b.classList.toggle('text-slate-700', b !== btn);
            });
        });
    });
}

function initSubmitSpinners() {
    document.querySelectorAll('form[data-loading-text]').forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.dataset.originalText = btn.textContent;
                btn.textContent = form.dataset.loadingText;
            }
        });
    });
}

function initScrollBirdCompanion() {
    const bird = document.getElementById('scroll-story-bird');
    const trailLayer = document.getElementById('scroll-bird-trail-layer');
    if (!bird) return;

    const sections = Array.from(document.querySelectorAll('[data-bird-section]'));
    if (sections.length === 0) return;

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const firstPerch = sections[0].querySelector('[data-bird-perch]') || sections[0];
    const firstRect = firstPerch.getBoundingClientRect();

    let curX = Math.max(24, Math.min(window.innerWidth - 96, firstRect.right + 18));
    let curY = Math.max(76, firstRect.top - 18);
    let targetX = curX;
    let targetY = curY;
    let activeKey = 'hero';
    let lastVisibleKey = 'hero';
    let lastScrollY = window.scrollY;
    let lastScrollTime = performance.now();
    let visible = true;
    let lastArrowX = curX;
    let lastArrowY = curY;
    let lastFootTime = 0;
    let footStepIndex = 0;
    let prevState = 'flying';

    const spawnArrowTrail = (x, y, angleDeg) => {
        if (!trailLayer || reduceMotion) return;
        const el = document.createElement('div');
        el.className = 'bird-trail-arrow';
        el.style.setProperty('--tx', `${Math.round(x + 24)}px`);
        el.style.setProperty('--ty', `${Math.round(y + 24)}px`);
        el.style.setProperty('--rot', `${angleDeg.toFixed(1)}deg`);
        el.innerHTML = `<svg viewBox="0 0 24 24" class="w-full h-full text-fuchsia-500/80 drop-shadow-sm" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h12"/><path d="M13 6l6 6-6 6"/></svg>`;
        trailLayer.appendChild(el);
        setTimeout(() => el.remove(), 1850);
    };

    const spawnFootprint = (x, y, facingRight) => {
        if (!trailLayer || reduceMotion) return;
        const el = document.createElement('div');
        el.className = 'bird-trail-footprint';
        const sideOffset = (footStepIndex % 2 === 0 ? -5 : 5);
        const stepShift = (footStepIndex % 3) * (facingRight ? -9 : 9);
        footStepIndex++;
        el.style.setProperty('--tx', `${Math.round(x + 28 + stepShift)}px`);
        el.style.setProperty('--ty', `${Math.round(y + 56 + sideOffset)}px`);
        el.style.setProperty('--rot', `${facingRight ? 25 : -25}deg`);
        el.innerHTML = `<svg viewBox="0 0 20 20" class="w-full h-full text-violet-600/75" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 15V5"/><path d="M10 9L5 6"/><path d="M10 9L15 6"/><path d="M10 15L8 18"/></svg>`;
        trailLayer.appendChild(el);
        setTimeout(() => el.remove(), 2450);
    };

    const computeTarget = () => {
        const vh = window.innerHeight;
        const vw = window.innerWidth;
        let matched = null;

        for (const sec of sections) {
            const rect = sec.getBoundingClientRect();
            const key = sec.dataset.birdSection;

            if (key === 'hero') {
                if (rect.top <= vh * 0.5 && rect.bottom >= vh * 0.62) {
                    matched = sec;
                    break;
                }
                continue;
            }

            const isFaq = key === 'faq';
            const enterTop = isFaq ? vh * 0.70 : vh * 0.56;
            const exitBottom = isFaq ? vh * 0.16 : vh * 0.65;

            if (rect.top <= enterTop && rect.bottom >= exitBottom) {
                matched = sec;
                break;
            }
        }

        if (!matched) {
            visible = false;
            bird.dataset.birdState = 'flying';
            bird.style.opacity = '0';
            targetY = Math.max(40, curY - 46);
            activeKey = null;
            return;
        }

        const key = matched.dataset.birdSection;
        const perch = matched.querySelector('[data-bird-perch]') || matched;
        const pRect = perch.getBoundingClientRect();

        const nextX = Math.max(16, Math.min(vw - 88, pRect.right + 16));
        const nextY = key === 'hero'
            ? Math.max(74, Math.min(vh * 0.45, pRect.top - 16))
            : Math.max(72, Math.min(vh - 96, pRect.top - 52));

        if (activeKey === null && lastVisibleKey !== key) {
            const fromRight = key === 'aesthetics' || key === 'faq';
            curX = fromRight ? vw - 30 : 12;
            curY = Math.max(64, nextY - 90);
            lastArrowX = curX;
            lastArrowY = curY;
        }

        activeKey = key;
        lastVisibleKey = key;
        visible = true;
        bird.style.opacity = '1';
        targetX = nextX;
        targetY = nextY;
    };

    window.addEventListener('scroll', () => {
        if (Math.abs(window.scrollY - lastScrollY) > 1) {
            lastScrollTime = performance.now();
            lastScrollY = window.scrollY;
        }
        computeTarget();
    }, { passive: true });

    window.addEventListener('resize', computeTarget, { passive: true });

    const tick = (now) => {
        let currentState = 'flying';

        if (activeKey === 'hero') {
            const t = now * 0.0022;
            const hoverX = targetX + Math.sin(t) * 18;
            const hoverY = targetY + Math.sin(t * 2) * 8;
            const dx = hoverX - curX;
            const dy = hoverY - curY;
            curX += dx * 0.085;
            curY += dy * 0.085;

            currentState = 'flying';
            bird.dataset.birdState = currentState;
            bird.dataset.birdFacing = Math.cos(t) >= 0 ? 'right' : 'left';
            const tilt = Math.max(-14, Math.min(14, dy * 0.6));
            bird.style.transform = `translate3d(${curX.toFixed(1)}px, ${curY.toFixed(1)}px, 0) rotate(${tilt.toFixed(1)}deg)`;
        } else {
            const dx = targetX - curX;
            const dy = targetY - curY;
            const dist = Math.hypot(dx, dy);
            const prevX = curX;
            const prevY = curY;

            curX += dx * 0.095;
            curY += dy * 0.095;

            if (Math.abs(dx) > 3) {
                bird.dataset.birdFacing = dx > 0 ? 'right' : 'left';
            }

            const recentlyScrolled = (now - lastScrollTime) < 260;
            if (!visible || dist > 10 || recentlyScrolled) {
                currentState = 'flying';
            } else {
                currentState = activeKey === 'faq' ? 'curious' : 'perched';
            }
            bird.dataset.birdState = currentState;

            const arcOffset = dist > 12 ? -Math.min(18, dist * 0.09) : 0;
            const tilt = dist > 6 ? Math.max(-16, Math.min(16, dx * 0.08)) : 0;
            bird.style.transform = `translate3d(${curX.toFixed(1)}px, ${(curY + arcOffset).toFixed(1)}px, 0) rotate(${tilt.toFixed(1)}deg)`;

            // Emit directional arrow trail behind the bird while flying between sections (up OR down)
            if (visible && currentState === 'flying' && Math.hypot(curX - lastArrowX, curY - lastArrowY) > 34) {
                const moveDx = curX - prevX;
                const moveDy = curY - prevY;
                if (Math.hypot(moveDx, moveDy) > 0.6) {
                    const angleDeg = (Math.atan2(moveDy, moveDx) * 180) / Math.PI;
                    spawnArrowTrail(prevX, prevY, angleDeg);
                    lastArrowX = curX;
                    lastArrowY = curY;
                }
            }

            // Leave alternating bird leg-marks when landing or hopping on a section, fading out after ~2.4s
            const justLanded = prevState === 'flying' && (currentState === 'perched' || currentState === 'curious');
            const hoppingStep = currentState === 'curious' && (now - lastFootTime) > 850;
            if (visible && justLanded) {
                const facingRight = bird.dataset.birdFacing === 'right';
                spawnFootprint(curX, curY, facingRight);
                setTimeout(() => spawnFootprint(curX, curY, facingRight), 180);
                setTimeout(() => spawnFootprint(curX, curY, facingRight), 360);
                lastFootTime = now;
            } else if (visible && hoppingStep) {
                spawnFootprint(curX, curY, bird.dataset.birdFacing === 'right');
                lastFootTime = now;
            }
        }

        prevState = currentState;

        if (!reduceMotion) {
            requestAnimationFrame(tick);
        } else {
            bird.dataset.birdState = activeKey === 'faq' ? 'curious' : 'perched';
            bird.style.transform = `translate3d(${Math.round(targetX)}px, ${Math.round(targetY)}px, 0)`;
        }
    };

    computeTarget();
    requestAnimationFrame(tick);
}
