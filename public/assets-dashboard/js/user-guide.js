export function placeGuidePanel(hole, panel, viewport) {
    const margin = 12;
    const gap = 30;
    const clamp = (value, min, max) => Math.min(Math.max(value, min), max);
    const centerX = (hole.left + hole.right) / 2;
    const centerY = (hole.top + hole.bottom) / 2;
    const x = clamp(centerX - panel.width / 2, margin, viewport.width - panel.width - margin);
    const y = clamp(centerY - panel.height / 2, margin, viewport.height - panel.height - margin);
    const candidates = [
        { side: 'right', left: hole.right + gap, top: y },
        { side: 'left', left: hole.left - gap - panel.width, top: y },
        { side: 'below', left: x, top: hole.bottom + gap },
        { side: 'above', left: x, top: hole.top - gap - panel.height },
    ].filter(({ left, top }) => left >= margin && top >= margin
        && left + panel.width <= viewport.width - margin
        && top + panel.height <= viewport.height - margin);

    const distance = ({ left, top }) => Math.hypot(
        left + panel.width / 2 - viewport.width / 2,
        top + panel.height / 2 - viewport.height / 2,
    );
    const best = candidates.sort((a, b) => distance(a) - distance(b))[0];

    if (best) return best;

    const above = hole.top - gap - margin;
    const below = viewport.height - margin - hole.bottom - gap;
    if (Math.max(above, below) < 56) return null;

    return above > below
        ? { side: 'above', left: x, top: margin, maxHeight: above }
        : { side: 'below', left: x, top: hole.bottom + gap, maxHeight: below };
}

function startGuideSpotlight(panel, spotlight) {
    const target = document.querySelector(panel.dataset.guideTarget);
    const missing = panel.querySelector('[data-guide-missing]');
    const arrow = spotlight.querySelector('line');
    let frame = 0;

    function render() {
        frame = 0;
        panel.style.removeProperty('--guide-panel-height');
        missing.hidden = true;

        const viewport = { width: document.documentElement.clientWidth, height: window.innerHeight };
        const bounds = target?.getBoundingClientRect();
        const visible = bounds && bounds.width > 0 && bounds.height > 0
            && bounds.bottom > 0 && bounds.top < viewport.height
            && bounds.right > 0 && bounds.left < viewport.width
            && getComputedStyle(target).visibility === 'visible';
        const hole = visible ? {
            left: Math.max(0, bounds.left - 5),
            right: Math.min(viewport.width, bounds.right + 5),
            top: Math.max(0, bounds.top - 5),
            bottom: Math.min(viewport.height, bounds.bottom + 5),
        } : null;
        const placement = hole && placeGuidePanel(hole, panel.getBoundingClientRect(), viewport);

        spotlight.hidden = !placement;
        if (!placement) {
            panel.style.removeProperty('--guide-panel-left');
            panel.style.removeProperty('--guide-panel-top');
            panel.style.removeProperty('--guide-panel-transform');
            missing.hidden = false;
            return;
        }

        panel.style.setProperty('--guide-panel-left', `${placement.left}px`);
        panel.style.setProperty('--guide-panel-top', `${placement.top}px`);
        panel.style.setProperty('--guide-panel-transform', 'none');
        if (placement.maxHeight) {
            panel.style.setProperty('--guide-panel-height', `${placement.maxHeight}px`);
        }
        for (const [edge, value] of Object.entries(hole)) {
            spotlight.style.setProperty(`--guide-hole-${edge}`, `${value}px`);
        }

        const card = panel.getBoundingClientRect();
        const midX = (hole.left + hole.right) / 2;
        const midY = (hole.top + hole.bottom) / 2;
        const cardX = Math.min(Math.max(midX, card.left + 12), card.right - 12);
        const cardY = Math.min(Math.max(midY, card.top + 12), card.bottom - 12);
        const points = {
            right: [card.left - 3, cardY, hole.right + 2, midY],
            left: [card.right + 3, cardY, hole.left - 2, midY],
            below: [cardX, card.top - 3, midX, hole.bottom + 2],
            above: [cardX, card.bottom + 3, midX, hole.top - 2],
        };
        ['x1', 'y1', 'x2', 'y2'].forEach((name, index) => {
            arrow.setAttribute(name, points[placement.side][index]);
        });
    }

    function schedule() {
        if (!frame) frame = requestAnimationFrame(render);
    }

    target?.scrollIntoView({ block: 'center', inline: 'nearest' });
    render();
    panel.focus({ preventScroll: true });

    window.addEventListener('scroll', schedule, { capture: true, passive: true });
    window.addEventListener('resize', schedule);
    document.addEventListener('transitionend', schedule);
    if (target && typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver(schedule);
        observer.observe(target);
        observer.observe(panel);
    }
}

if (typeof document !== 'undefined') {
    const guidePanel = document.getElementById('guide-walkthrough');
    const guideSpotlight = document.getElementById('guide-spotlight');
    if (guidePanel && guideSpotlight) startGuideSpotlight(guidePanel, guideSpotlight);
}
