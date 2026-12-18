

import Alpine from 'alpinejs';
import './motion';
import './page-progress';
import './table-scroll';
import './dashboard-charts';
import './qrcode-canvas';
import './qr-base-url';
import { registerUi } from './ui';
import { registerSidebar } from './sidebar';
import { registerFloatingFilter } from './floating-filter';

// face-login.js pulls in face-api.js/TensorFlow.js, a large dependency -
// dynamically imported so pages that never touch Face Login (i.e. almost
// all of them) don't pay for it.
if (document.getElementById('face-login-panel') || document.getElementById('face-login-enroll-panel')) {
    import('./face-login');
}

if (document.getElementById('training-checkin-panel')) {
    import('./training-checkin');
}

if (document.querySelector('[data-people-gallery]')) {
    import('./employee-gallery');
}

if (document.querySelector('[data-org-viewer]')) {
    import('./org-chart');
}

if (document.querySelector('[data-org-wall]')) {
    import('./org-wall');
}

if (document.getElementById('task-board')) {
    import('./task-board');
}

if (document.querySelector('.lototo-page, .lototo-activity-page, .lototo-boards-page, .lototo-settings-page, [aria-label="Formulir pemeriksaan LOTOTO"]')) {
    import('./lototo');
}

if (document.querySelector('trix-editor')) {
    import('./news-editor');
}

window.Alpine = Alpine;
registerUi(Alpine);
registerSidebar(Alpine);
registerFloatingFilter(Alpine);

Alpine.start();
