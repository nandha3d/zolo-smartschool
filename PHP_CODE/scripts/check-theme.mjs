import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { buildThemeCss, buildTokensTs } from './generate-theme.mjs';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '..');

const tokens = JSON.parse(fs.readFileSync(path.join(rootDir, 'resources', 'design-system', 'tokens.json'), 'utf8'));
const themes = JSON.parse(fs.readFileSync(path.join(rootDir, 'resources', 'design-system', 'themes.json'), 'utf8'));

const currentCss = fs.readFileSync(path.join(rootDir, 'public', 'assets', 'css', 'theme.generated.css'), 'utf8');
const expectedCss = buildThemeCss(tokens, themes);
if (currentCss !== expectedCss) {
  console.error('[UI004] theme.generated.css is out of sync with tokens.json/themes.json. Run: npm run generate:theme');
  process.exit(1);
}

const currentTs = fs.readFileSync(path.join(rootDir, 'resources', 'js', 'design-system', 'tokens.generated.ts'), 'utf8');
const expectedTs = buildTokensTs(tokens, themes);
if (currentTs !== expectedTs) {
  console.error('[UI004] tokens.generated.ts is out of sync with tokens.json/themes.json. Run: npm run generate:theme');
  process.exit(1);
}

// Verify every preset selector exists
for (const preset of [...themes.presets.light, ...themes.presets.darkSidebar]) {
  if (!currentCss.includes(`[data-theme="${preset.id}"][data-mode="light"]`)) {
    console.error(`[UI004] Missing theme selector for preset: ${preset.id}`);
    process.exit(1);
  }
}

console.log('Theme check passed (UI004): 20 presets and generated CSS/TS match tokens.json.');
