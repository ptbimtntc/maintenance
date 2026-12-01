// Organization Chart viewer: Fit to screen, zoom and drag-to-pan for the CSS tree.
//
// Scaling uses CSS `zoom`, so the scroll area follows the scaled size and the
// native scrollbars / touch panning keep working. The tree itself (nodes,
// hierarchy, expand/collapse) is untouched.

const MIN = 0.2;
const MAX = 1.6;
const STEP = 1.2;
const FIT_FLOOR = 0.4; // Fit never shrinks further: text would be unreadable.
const PAD = 24;
const MIN_HEIGHT = 416;

const clamp = (v, min, max) => Math.min(Math.max(v, min), max);

function initViewer(viewer) {
    const canvas = viewer.querySelector('[data-org-canvas]');
    const tree = viewer.querySelector('.org-chart-tree');
    const label = viewer.querySelector('[data-org-level]');
    const note = viewer.querySelector('[data-org-note]');
    let scale = 1;
    let fitting = true; // refit on resize / expand until the user zooms by hand

    const scroller = viewer.closest('main') ?? document.documentElement;

    // On open the canvas ends at the bottom of the window, so the fitted chart is
    // entirely on screen. "Fit to screen" uses the whole window height instead.
    function size(full) {
        const top = full
            ? 0
            : viewer.getBoundingClientRect().top - scroller.getBoundingClientRect().top + scroller.scrollTop;

        canvas.style.height = `${Math.max(MIN_HEIGHT, scroller.clientHeight - top - 16)}px`;
    }

    let full = false;

    const centre = () => {
        canvas.scrollLeft = (canvas.scrollWidth - canvas.clientWidth) / 2;
    };

    // Zooms around the middle of the visible area.
    function apply(next) {
        const ratio = next / scale;
        const x = (canvas.scrollLeft + canvas.clientWidth / 2) * ratio;
        const y = (canvas.scrollTop + canvas.clientHeight / 2) * ratio;

        scale = next;
        tree.style.zoom = String(next);
        canvas.scrollLeft = x - canvas.clientWidth / 2;
        canvas.scrollTop = y - canvas.clientHeight / 2;
        label.textContent = `${Math.round(next * 100)}%`;
    }

    function fit() {
        fitting = true;
        size(full);
        tree.style.zoom = '1';
        const width = tree.offsetWidth;
        const height = tree.offsetHeight;
        tree.style.zoom = String(scale);

        if (! width || ! height) {
            return;
        }

        const style = getComputedStyle(canvas);
        const roomY = canvas.clientHeight - parseFloat(style.paddingTop) - parseFloat(style.paddingBottom);
        const wanted = Math.min((canvas.clientWidth - PAD * 2) / width, roomY / height, 1);

        apply(Math.max(wanted, FIT_FLOOR));

        // Zoomed text rounds to whole pixels, so trim whatever still sticks out.
        const over = canvas.scrollHeight - canvas.clientHeight;

        if (wanted >= FIT_FLOOR && over > 0) {
            apply(Math.max(scale * (1 - (over + 2) / tree.getBoundingClientRect().height), FIT_FLOOR));
        }
        canvas.scrollTop = 0;
        centre();
        note.hidden = wanted >= FIT_FLOOR;
    }

    function zoomTo(next) {
        fitting = false;
        note.hidden = true;
        apply(clamp(next, MIN, MAX));
    }

    viewer.addEventListener('click', (event) => {
        const action = event.target.closest('[data-org-action]')?.dataset.orgAction;

        if (action === 'fit') {
            full = true;
            fit();
            viewer.scrollIntoView({ block: 'start', behavior: 'smooth' });
        }
        if (action === 'in') zoomTo(scale * STEP);
        if (action === 'out') zoomTo(scale / STEP);
        if (action === 'reset') {
            zoomTo(1);
            canvas.scrollTop = 0;
            centre();
        }
    });

    // Export (PNG, JPG, PDF, SVG, Word): the code is only loaded when someone asks for a file.
    const status = viewer.querySelector('[data-org-status]');
    let exporting = false;
    let statusTimer = null;

    const say = (text, hideAfter = 0) => {
        clearTimeout(statusTimer);
        status.textContent = text;
        status.hidden = false;
        if (hideAfter) statusTimer = setTimeout(() => { status.hidden = true; }, hideAfter);
    };

    viewer.addEventListener('click', async (event) => {
        const format = event.target.closest('[data-org-export]')?.dataset.orgExport;

        if (! format || exporting) return;

        exporting = true;
        say(`Menyiapkan file ${format.toUpperCase()}…`);

        try {
            const { exportChart } = await import('./org-chart-export');
            const result = await exportChart(viewer, format);
            say(`${format.toUpperCase()} diunduh: ${result.count} orang.${result.reduced ? ' Bagan sangat besar, resolusi gambar diturunkan; pakai SVG untuk hasil paling tajam.' : ''}`, 7000);
        } catch (error) {
            console.warn(error);
            say(`Gagal membuat file ${format.toUpperCase()}. Coba SVG, atau persempit bagan dengan filter.`, 9000);
        } finally {
            exporting = false;
            if (fitting) fit();
        }
    });

    // Expanding or collapsing a team changes the tree size.
    const refit = () => setTimeout(() => fitting && fit(), 60);
    tree.addEventListener('click', (event) => event.target.closest('button') && refit());
    window.addEventListener('org-expand-all', refit);
    window.addEventListener('org-collapse-all', refit);
    window.addEventListener('resize', refit, { passive: true });

    // Mouse drag pans; touch screens already pan natively. Links and buttons keep their clicks.
    let drag = null;

    canvas.addEventListener('pointerdown', (event) => {
        if (event.pointerType !== 'mouse' || event.button !== 0 || event.target.closest('a, button')) {
            return;
        }

        drag = { x: event.clientX, y: event.clientY, left: canvas.scrollLeft, top: canvas.scrollTop };
        canvas.setPointerCapture(event.pointerId);
        canvas.classList.add('is-panning');
    });

    canvas.addEventListener('pointermove', (event) => {
        if (! drag) return;
        canvas.scrollLeft = drag.left - (event.clientX - drag.x);
        canvas.scrollTop = drag.top - (event.clientY - drag.y);
    });

    const stop = () => {
        drag = null;
        canvas.classList.remove('is-panning');
    };

    canvas.addEventListener('pointerup', stop);
    canvas.addEventListener('pointercancel', stop);

    // Wait for Alpine to settle the collapsed teams (and web fonts) before measuring.
    const start = () => requestAnimationFrame(() => requestAnimationFrame(fit));

    if (document.readyState === 'complete') {
        start();
    } else {
        window.addEventListener('load', start, { once: true });
    }
}

document.querySelectorAll('[data-org-viewer]').forEach(initViewer);
