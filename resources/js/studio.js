import './bootstrap';
import { createApp } from 'vue';
import StudioApp from './studio/StudioApp.vue';

const mountEl = document.getElementById('studio-app');
if (mountEl) {
    let initialBranding = {};
    try {
        if (mountEl.dataset.branding) {
            initialBranding = JSON.parse(mountEl.dataset.branding);
        }
    } catch {
        initialBranding = {};
    }

    createApp(StudioApp, { initialBranding }).mount(mountEl);
}
