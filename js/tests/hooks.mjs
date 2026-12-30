// Compiles our TypeScript and JSX, and finds `flarum/…` in core's own source.
import ts from 'typescript';
import { readFileSync, existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
const core = new URL('../../vendor/flarum/core/js/src/', import.meta.url).href;
const file = (base) => ['.ts', '.tsx', '/index.ts'].map((x) => base + x).find((u) => existsSync(fileURLToPath(u)));
export async function resolve(specifier, context, next) {
  if (specifier === 'flarum/forum/app') return { url: 'data:text/javascript,export default globalThis.app', shortCircuit: true };
  const base = specifier.startsWith('flarum/') ? core + specifier.slice(7) : specifier.startsWith('.') ? new URL(specifier, context.parentURL).href : null;
  const found = base && file(base);
  return found ? { url: found, shortCircuit: true } : next(specifier, context);
}
export async function load(url, context, next) {
  if (!/\.tsx?$/.test(url)) return next(url, context);
  const { outputText } = ts.transpileModule(readFileSync(fileURLToPath(url), 'utf8'), {
    fileName: url,
    compilerOptions: { module: 'ESNext', target: 'ES2022', jsx: 'react', jsxFactory: 'm', jsxFragmentFactory: 'm.Fragment', useDefineForClassFields: false },
  });
  return { format: 'module', source: outputText, shortCircuit: true };
}
