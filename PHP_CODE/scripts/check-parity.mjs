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

const rows = lines.slice(1);
if (rows.length < 15) {
  console.error(`[UI007] platform-parity.csv must inventory full feature coverage (>=15 rows), found ${rows.length}.`);
  process.exit(1);
}

const validFlags = new Set(['yes', 'no', 'na']);
const validStatuses = new Set(['active', 'planned', 'deprecated', 'blocked']);
const seenIds = new Set();

for (let idx = 0; idx < rows.length; idx++) {
  const vals = rows[idx].split(',').map((v) => v.trim());
  if (vals.length !== headers.length) {
    console.error(`[UI007] Row ${idx + 2} column count mismatch (expected ${headers.length}, got ${vals.length}).`);
    process.exit(1);
  }

  const row = {};
  headers.forEach((h, i) => { row[h] = vals[i]; });

  if (!row.feature_id || seenIds.has(row.feature_id)) {
    console.error(`[UI007] Row ${idx + 2} invalid or duplicate feature_id: "${row.feature_id}"`);
    process.exit(1);
  }
  seenIds.add(row.feature_id);

  if (!row.screen) {
    console.error(`[UI007] Row ${idx + 2} (${row.feature_id}) missing screen description.`);
    process.exit(1);
  }

  for (const plat of ['desktop', 'mobile', 'tablet']) {
    if (!validFlags.has(row[plat])) {
      console.error(`[UI007] Row ${idx + 2} (${row.feature_id}) invalid ${plat} flag: "${row[plat]}"`);
      process.exit(1);
    }
  }

  if (!validStatuses.has(row.status)) {
    console.error(`[UI007] Row ${idx + 2} (${row.feature_id}) invalid status: "${row.status}"`);
    process.exit(1);
  }

  if (row.status === 'active' && (!row.test_ids || /^(tbd|pending|none|-)$/i.test(row.test_ids))) {
    console.error(`[UI007] Active feature ${row.feature_id} must reference non-placeholder test_ids.`);
    process.exit(1);
  }
}

console.log(`Platform parity check passed (UI007): ${rows.length} unique feature row(s) validated.`);
