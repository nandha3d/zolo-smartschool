import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '..');

const registryPath = path.join(rootDir, 'docs', 'ui', 'component-registry.csv');
const provenancePath = path.join(rootDir, 'docs', 'ui', 'registry-provenance.csv');

function parseCsv(filePath) {
  const lines = fs.readFileSync(filePath, 'utf8').trim().split(/\r?\n/).filter(Boolean);
  if (lines.length < 1) return [];
  const headers = lines[0].split(',').map((h) => h.trim());
  return lines.slice(1).map((line) => {
    const vals = line.split(',').map((v) => v.trim());
    const obj = {};
    headers.forEach((h, i) => { obj[h] = vals[i] || ''; });
    return obj;
  });
}

const registryRows = parseCsv(registryPath);
const provenanceRows = parseCsv(provenancePath);
const registeredPaths = new Set(registryRows.map((r) => r.path));
const provenanceKeys = new Set(provenanceRows.map((r) => r.component_key));

const uiDirs = [
  path.join(rootDir, 'resources', 'js', 'components', 'ui'),
  path.join(rootDir, 'resources', 'js', 'components', 'patterns'),
];

for (const dir of uiDirs) {
  if (!fs.existsSync(dir)) continue;
  for (const file of fs.readdirSync(dir)) {
    if (!file.endsWith('.tsx')) continue;
    const rel = path.relative(rootDir, path.join(dir, file)).replace(/\\/g, '/');
    if (!registeredPaths.has(rel)) {
      console.error(`[UI005] Unregistered React component: ${rel}`);
      process.exit(1);
    }
  }
}

for (const row of registryRows) {
  if (!provenanceKeys.has(row.component_key)) {
    console.error(`[UI007] Component ${row.component_key} missing from registry-provenance.csv`);
    process.exit(1);
  }
}

console.log(`Component registry check passed (UI005/UI007): ${registryRows.length} registered component(s).`);
