import '@fontsource-variable/archivo/wdth.css';
import '@fontsource/michroma/latin.css';
import '@fontsource/michroma/latin-ext.css';
import '../css/vendor/bootstrap.scss';
import '../css/tokens.css';
import '../css/base.css';
import '../css/layout.css';
import '../css/components.css';
import '../css/pages.css';
import '../css/onepass.css';
import '../css/content.css';
import '../css/consent.css';
import { createInertiaApp } from '@inertiajs/vue3';
import { createSSRApp, h, type DefineComponent } from 'vue';
import fitsport from './plugins/fitsport';
import { resolvePage } from './lib/pages';

createInertiaApp({
    title: (title) => title,
    resolve: (name) => resolvePage(name, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        createSSRApp({ render: () => h(App, props) })
            .use(plugin)
            .use(fitsport)
            .mount(el);
    },
    progress: { color: '#F47920', showSpinner: false },
});
