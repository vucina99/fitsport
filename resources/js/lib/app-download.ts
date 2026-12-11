/** Window event that opens the GoFitness app dialog (home hero, menu and One Pass page dispatch it). */
export const OPEN_APP_EVENT = 'fs:app-download';

/** Ask the app dialog (mounted once by the public layout) to open. Safe to import during SSR. */
export function openAppDownload(): void {
    if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent(OPEN_APP_EVENT));
    }
}
