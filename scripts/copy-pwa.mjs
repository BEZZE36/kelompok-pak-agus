/**
 * Post-build step: the PWA service worker is registered from the site root
 * (scope '/'), but Vite emits sw.js + the workbox runtime into public/build.
 * Copy them to public/ so Apache serves them as static files at '/'.
 */
import fs from 'node:fs';

const buildDir = 'public/build';

if (!fs.existsSync(buildDir)) {
    process.exit(0);
}

for (const file of fs.readdirSync(buildDir)) {
    if (/^(sw|workbox-.*|registerSW.*)\.js$/.test(file)) {
        fs.copyFileSync(`${buildDir}/${file}`, `public/${file}`);
        console.log(`PWA: copied ${file} to public/`);
    }
}
