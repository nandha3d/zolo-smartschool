import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '..');

const tokensPath = path.join(rootDir, 'resources', 'design-system', 'tokens.json');
const themesPath = path.join(rootDir, 'resources', 'design-system', 'themes.json');
const outCssPath = path.join(rootDir, 'public', 'assets', 'css', 'theme.generated.css');
const outTsPath = path.join(rootDir, 'resources', 'js', 'design-system', 'tokens.generated.ts');

const tokens = JSON.parse(fs.readFileSync(tokensPath, 'utf8'));
const themes = JSON.parse(fs.readFileSync(themesPath, 'utf8'));

export function buildThemeCss(t, th) {
  const c = t.colors;
  const lines = [
    '/* AUTO-GENERATED FILE — DO NOT EDIT DIRECTLY. Run: npm run generate:theme */',
    ':root {',
    `  --zolo-accent: var(--theme-color, ${c.accent});`,
    `  --zolo-accent-hover: color-mix(in srgb, var(--theme-color, ${c.accent}) 80%, #000000);`,
    `  --zolo-accent-soft: color-mix(in srgb, var(--theme-color, ${c.accent}) 9%, transparent);`,
    `  --zolo-accent-soft-border: color-mix(in srgb, var(--theme-color, ${c.accent}) 28%, transparent);`,
    `  --zolo-ink: ${c.ink};`,
    `  --zolo-ink-2: ${c.ink2};`,
    `  --zolo-muted: ${c.muted};`,
    `  --zolo-muted-2: ${c.muted2};`,
    `  --zolo-muted-3: ${c.muted3};`,
    `  --zolo-label: ${c.label};`,
    `  --zolo-bg: ${c.bg};`,
    `  --zolo-surface: ${c.surface};`,
    `  --zolo-border: ${c.border};`,
    `  --zolo-border-soft: ${c.borderSoft};`,
    `  --zolo-border-soft-2: ${c.borderSoft2};`,
    `  --zolo-ok-ink: ${c.semantics.ok.ink};`,
    `  --zolo-ok-bg: ${c.semantics.ok.bg};`,
    `  --zolo-ok-border: ${c.semantics.ok.border};`,
    `  --zolo-bad-ink: ${c.semantics.bad.ink};`,
    `  --zolo-bad-bg: ${c.semantics.bad.bg};`,
    `  --zolo-bad-border: ${c.semantics.bad.border};`,
    `  --zolo-warn-ink: ${c.semantics.warn.ink};`,
    `  --zolo-warn-bg: ${c.semantics.warn.bg};`,
    `  --zolo-warn-border: ${c.semantics.warn.border};`,
    `  --zolo-info-ink: ${c.semantics.info.ink};`,
    `  --zolo-info-bg: ${c.semantics.info.bg};`,
    `  --zolo-info-border: ${c.semantics.info.border};`,
    `  --zolo-flat-ink: ${c.semantics.flat.ink};`,
    `  --zolo-flat-bg: ${c.semantics.flat.bg};`,
    `  --zolo-flat-border: ${c.semantics.flat.border};`,
    `  --zolo-radius-sm: ${t.radii.sm};`,
    `  --zolo-radius: ${t.radii.default};`,
    `  --zolo-radius-lg: ${t.radii.lg};`,
    `  --zolo-radius-pill: ${t.radii.pill};`,
    `  --zolo-shadow-modal: ${t.shadows.modal};`,
    `  --zolo-font-heading: ${t.typography.fontHeading};`,
    `  --zolo-font-body: ${t.typography.fontBody};`,
    `  --zolo-touch-min: ${t.controls.touchMin};`,
    `  --zolo-focus-width: ${t.controls.focusWidth};`,
    `  --zolo-focus-offset: ${t.controls.focusOffset};`,
    `  --zolo-motion-fast: ${t.motion.fast};`,
    `  --zolo-motion-normal: ${t.motion.normal};`,
    `  --zolo-motion-easing: ${t.motion.easing};`,
    '}',
    '',
    '@media (prefers-reduced-motion: reduce) {',
    '  :root {',
    '    --zolo-motion-fast: 0ms;',
    '    --zolo-motion-normal: 0ms;',
    '  }',
    '}',
    ''
  ];

  const allPresets = [...th.presets.light, ...th.presets.darkSidebar];
  for (const preset of allPresets) {
    lines.push(`[data-theme="${preset.id}"][data-mode="light"] { --theme-color: ${preset.hex}; }`);
  }
  lines.push('');
  return lines.join('\n');
}

export function buildTokensTs(t, th) {
  return [
    '// AUTO-GENERATED FILE — DO NOT EDIT DIRECTLY. Run: npm run generate:theme',
    `export const zoloTokens = ${JSON.stringify(t, null, 2)} as const;`,
    `export const zoloThemes = ${JSON.stringify(th, null, 2)} as const;`,
    ''
  ].join('\n');
}

fs.mkdirSync(path.dirname(outCssPath), { recursive: true });
fs.mkdirSync(path.dirname(outTsPath), { recursive: true });
fs.writeFileSync(outCssPath, buildThemeCss(tokens, themes), 'utf8');
fs.writeFileSync(outTsPath, buildTokensTs(tokens, themes), 'utf8');
console.log('Generated:', path.relative(rootDir, outCssPath), 'and', path.relative(rootDir, outTsPath));
