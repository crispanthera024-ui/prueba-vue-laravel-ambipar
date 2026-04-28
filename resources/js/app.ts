import { createApp } from 'vue';
import 'leaflet/dist/leaflet.css';
import Toast from 'vue-toastification';
import 'vue-toastification/dist/index.css';
import EmbeddedExample from './components/EmbeddedExample.vue';
import SimpleMap from './components/SimpleMap.vue';
import WelcomeBanner from './components/WelcomeBanner.vue';

const mountElement = document.querySelector<HTMLElement>('[data-vue-embedded]');
const welcomeMountElement = document.querySelector<HTMLElement>('[data-vue-welcome]');
const mapMountElement = document.querySelector<HTMLElement>('[data-vue-map]');

if (mapMountElement) {
    const latitude = Number(mapMountElement.dataset.latitude ?? '4.711');
    const longitude = Number(mapMountElement.dataset.longitude ?? '-74.0721');
    const zoom = Number(mapMountElement.dataset.zoom ?? '12');

    createApp(SimpleMap, {
        latitude,
        longitude,
        zoom,
    })
        .use(Toast)
        .mount(mapMountElement);
}

if (welcomeMountElement) {
    const appName = welcomeMountElement.dataset.appName ?? 'Laravel';

    createApp(WelcomeBanner, {
        appName,
    })
        .use(Toast)
        .mount(welcomeMountElement);
}

if (mountElement) {
    const title = mountElement.dataset.title ?? 'Embedded Vue Component';

    createApp(EmbeddedExample, {
        title,
    })
        .use(Toast)
        .mount(mountElement);
}
