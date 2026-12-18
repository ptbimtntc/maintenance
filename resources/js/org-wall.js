// Organization Chart "Wall" view (organization-chart/_wall.blade.php): one
// team per slide. Play advances on a timer; "TV mode" also goes fullscreen,
// keeps the screen awake and hides the idle cursor. Photos load only for the
// current and next slide. The chosen interval is remembered on this device.

const STORE_KEY = 'org-wall-interval';

function loadPhotos(slide) {
    slide?.querySelectorAll('img[data-src]').forEach((img) => {
        img.src = img.dataset.src;
        img.removeAttribute('data-src');
    });
}

function initWall(wall) {
    const slides = [...wall.querySelectorAll('[data-wall-slide]')];
    const $ = (selector) => wall.querySelector(selector);
    const playButton = $('[data-wall-play]');
    const playLabel = $('[data-wall-play-label]');
    const tvLabel = $('[data-wall-tv-label]');
    const intervalSelect = $('[data-wall-interval]');
    const progress = $('[data-wall-progress]');
    const counter = $('[data-wall-current]');

    let index = 0;
    let playing = false;
    let startedAt = 0;
    let frame = null;
    let wakeLock = null;
    let idleTimer = null;

    try {
        const saved = localStorage.getItem(STORE_KEY);
        if (saved && [...intervalSelect.options].some((o) => o.value === saved)) intervalSelect.value = saved;
    } catch (e) { /* storage unavailable */ }

    const intervalMs = () => Number(intervalSelect.value) * 1000;

    function show(next) {
        index = (next + slides.length) % slides.length;
        slides.forEach((slide, i) => {
            slide.hidden = i !== index;
        });
        slides[index].classList.remove('is-entering');
        void slides[index].offsetWidth; // restart the enter animation
        slides[index].classList.add('is-entering');
        loadPhotos(slides[index]);
        loadPhotos(slides[(index + 1) % slides.length]);
        counter.textContent = String(index + 1);
        startedAt = performance.now();
    }

    function tick(now) {
        frame = null;
        if (! playing) return;

        const t = (now - startedAt) / intervalMs();
        if (t >= 1) show(index + 1);
        progress.style.transform = `scaleX(${Math.min(t, 1)})`;
        frame = requestAnimationFrame(tick);
    }

    async function keepAwake(on) {
        try {
            if (on && ! wakeLock && 'wakeLock' in navigator) {
                wakeLock = await navigator.wakeLock.request('screen');
                wakeLock.addEventListener('release', () => { wakeLock = null; });
            } else if (! on && wakeLock) {
                await wakeLock.release();
            }
        } catch (e) { /* not allowed: the TV's own settings decide */ }
    }

    function setPlaying(on) {
        playing = on && slides.length > 1;
        playButton.setAttribute('aria-pressed', String(playing));
        playLabel.textContent = playing ? 'Pause' : 'Play';
        wall.classList.toggle('is-playing', playing);
        progress.style.transform = 'scaleX(0)';
        startedAt = performance.now();
        keepAwake(playing);
        if (playing) frame ??= requestAnimationFrame(tick);
    }

    const isFullscreen = () => document.fullscreenElement === wall;

    async function toggleTv() {
        if (isFullscreen()) {
            await document.exitFullscreen?.();
            return;
        }
        try {
            await wall.requestFullscreen?.();
        } catch (e) { /* fullscreen refused: still play in the page */ }
        setPlaying(true);
    }

    function wakeCursor() {
        wall.classList.remove('is-idle');
        clearTimeout(idleTimer);
        if (isFullscreen()) idleTimer = setTimeout(() => wall.classList.add('is-idle'), 3000);
    }

    $('[data-wall-prev]').addEventListener('click', () => show(index - 1));
    $('[data-wall-next]').addEventListener('click', () => show(index + 1));
    playButton.addEventListener('click', () => setPlaying(! playing));
    $('[data-wall-tv]').addEventListener('click', toggleTv);
    intervalSelect.addEventListener('change', () => {
        try { localStorage.setItem(STORE_KEY, intervalSelect.value); } catch (e) { /* ignore */ }
        startedAt = performance.now();
    });

    document.addEventListener('fullscreenchange', () => {
        wall.classList.toggle('is-tv', isFullscreen());
        tvLabel.textContent = isFullscreen() ? 'Exit TV mode' : 'TV mode';
        wakeCursor();
    });
    wall.addEventListener('pointermove', wakeCursor);

    // The wake lock is dropped whenever the tab is hidden; take it back.
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && playing) keepAwake(true);
    });

    document.addEventListener('keydown', (event) => {
        if (event.target.closest('input, select, textarea')) return;
        if (event.key === 'ArrowRight') show(index + 1);
        else if (event.key === 'ArrowLeft') show(index - 1);
        else if (event.key === ' ' && (isFullscreen() || wall.contains(document.activeElement))) {
            event.preventDefault();
            setPlaying(! playing);
        }
    });

    show(0);
}

document.querySelectorAll('[data-org-wall]').forEach(initWall);
