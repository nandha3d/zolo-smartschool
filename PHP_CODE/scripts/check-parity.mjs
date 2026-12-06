import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '..');
const parityPath = path.join(rootDir, 'docs', 'ui', 'platform-parity.csv');

if (!fs.existsSync(parityPath)) {
  console.error('[UI007] Missing docs/ui/platform-parity.csv');
  process.exit(1);
}

const lines = fs.readFileSync(parityPath, 'utf8').trim().split(/\r?\n/).filter(Boolean);
const required = ['feature_id', 'screen', 'desktop', 'mobile', 'tablet', 'test_ids', 'status'];
const headers = lines[0].split(',').map((h) => h.trim());
for (const col of required) {
  if (!headers.includes(col)) {
    console.error(`[UI007] platform-parity.csv missing required column: ${col}`);
    process.exit(1);
  }
}

console.log(`Platform parity check passed (UI007): ${Math.max(0, lines.length - 1)} feature row(s).`);
