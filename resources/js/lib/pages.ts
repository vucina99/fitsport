import type { DefineComponent } from 'vue';

type Loader = () => Promise<DefineComponent>;

/** Resolve "public/Home" style names to lazily loaded page modules. */
export async function resolvePage(name: string, pages: Record<string, Loader>): Promise<DefineComponent> {
    const loader = pages[`./pages/${name}.vue`];
    if (!loader) {
        throw new Error(`Inertia page not found: ${name}`);
    }
    const module = (await loader()) as unknown as { default: DefineComponent };
    return module.default;
}
