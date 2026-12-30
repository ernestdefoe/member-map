// Our components under plain Node, with Flarum's real Component and Mithril's real
// redraws in jsdom: TypeScript and JSX are compiled as they are imported.
import { register } from 'node:module';
import { JSDOM } from 'jsdom';

register('./hooks.mjs', import.meta.url);

const { window } = new JSDOM('<div id="app"></div>', { pretendToBeVisual: true });
Object.assign(globalThis, { window, document: window.document, requestAnimationFrame: window.requestAnimationFrame, app: {} });
globalThis.m = (await import('mithril')).default;
