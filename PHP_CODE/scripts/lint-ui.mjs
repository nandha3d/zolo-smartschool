import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '..');

const exceptionsPath = path.join(rootDir, 'docs', 'ui', 'ui-exceptions.json');
const violations = [];

function addViolation(rule, file, detail) {
  violations.push({ rule, file: path.relative(rootDir, file).replace(/\\/g, '/'), detail });
}

function walk(dir, exts, out = []) {
  if (!fs.existsSync(dir)) return out;
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) {
      if (['node_modules', 'vendor', 'storage', 'bootstrap'].includes(entry.name)) continue;
      walk(full, exts, out);
    } else if (exts.some((e) => entry.name.endsWith(e))) {
      out.push(full);
    }
  }
  return out;
}

// UI006: Validate ui-exceptions.json expiry dates
let activeExceptions = new Set();
if (fs.existsSync(exceptionsPath)) {
  try {
    const data = JSON.parse(fs.readFileSync(exceptionsPath, 'utf8'));
    const today = new Date().toISOString().slice(0, 10);
    for (const ex of data.exceptions || []) {
      if (!ex.rule || !ex.path || !ex.rationale || !ex.owner || !ex.expiry || !ex.approved_by) {
        addViolation('UI006', exceptionsPath, `Incomplete exception entry for ${ex.path || 'unknown'}`);
        continue;
      }
      if (ex.expiry < today) {
        addViolation('UI006', exceptionsPath, `Expired exception (${ex.expiry}) for ${ex.rule} on ${ex.path}`);
      } else {
        activeExceptions.add(`${ex.rule}::${ex.path}`);
      }
    }
  } catch (err) {
    addViolation('UI006', exceptionsPath, `Invalid JSON: ${err.message}`);
  }
}

const isExempt = (rule, file) => activeExceptions.has(`${rule}::${path.relative(rootDir, file).replace(/\\/g, '/')}`);

// Scan CSS, Blade, and React TSX/TS files
const cssFiles = walk(path.join(rootDir, 'public', 'assets', 'css'), ['.css'])
  .concat(walk(path.join(rootDir, 'resources', 'css'), ['.css']));
const customJsFiles = walk(path.join(rootDir, 'public', 'assets', 'js', 'custom'), ['.js']);
const reactFiles = walk(path.join(rootDir, 'resources', 'js'), ['.tsx', '.ts']);
const bladeFiles = walk(path.join(rootDir, 'resources', 'views'), ['.blade.php']);

const thickLeftBorderRegex = /(border(?:-(?:top|right|bottom|left|inline-start|inline-end|block-start|block-end))?(?:-width)?:\s*[2-9]px|\bborder-(?:[trblxy]-)?[248]\b)/;
const aiUiRegex = /(ai_assistant|copilot_panel|ask_ai_widget|ai-assistant|ai-copilot)/i;
const unsafeDomRegex = /(\.innerHTML\s*=|dangerouslySetInnerHTML|\beval\s*\()/;
const rawHexInReactRegex = /(#[0-9a-fA-F]{3,8}\b|\b(?:bg|text|border)-\[#|\b(?:bg|text|border)-(?:red|blue|slate|gray|green|amber|purple|emerald|indigo)-\d{2,3}\b)/;

for (const file of [...cssFiles, ...customJsFiles, ...bladeFiles, ...reactFiles]) {
  if (
    file.endsWith('theme.generated.css') ||
    file.endsWith('tokens.generated.ts') ||
    file.endsWith('.min.css') ||
    file.endsWith('daterangepicker.css')
  ) continue;
  const content = fs.readFileSync(file, 'utf8');

  // UI009: Thick borders (>=2px) on any side banned globally
  if (!isExempt('UI009', file) && thickLeftBorderRegex.test(content)) {
    addViolation('UI009', file, 'Banned thick border (>=2px) detected on container/element');
  }

  // UI006: No AI UI
  if (!isExempt('UI006', file) && aiUiRegex.test(content)) {
    addViolation('UI006', file, 'Banned AI UI reference detected');
  }
}

for (const file of reactFiles) {
  if (file.endsWith('tokens.generated.ts')) continue;
  const content = fs.readFileSync(file, 'utf8');
  const rel = path.relative(rootDir, file).replace(/\\/g, '/');

  // UI003: Unsafe DOM & direct sweetalert2 outside design-system/
  if (!isExempt('UI003', file)) {
    if (unsafeDomRegex.test(content)) {
      addViolation('UI003', file, 'Unsafe DOM API (innerHTML / dangerouslySetInnerHTML / eval)');
    }
    if (!rel.startsWith('resources/js/design-system/') && /sweetalert2|Swal\.fire/.test(content)) {
      addViolation('UI003', file, 'Direct sweetalert2 usage outside design-system adapters');
    }
  }

  // UI001 & UI002 in React Pages/Patterns
  if (rel.startsWith('resources/js/Pages/') || rel.startsWith('resources/js/components/patterns/')) {
    if (!isExempt('UI001', file) && rawHexInReactRegex.test(content)) {
      addViolation('UI001', file, 'Raw hex or unapproved Tailwind palette color in React page/pattern');
    }
    if (!isExempt('UI002', file) && /style=\{\{/.test(content)) {
      addViolation('UI002', file, 'Inline JSX style={{...}} forbidden in React pages/patterns');
    }
  }
}

if (violations.length > 0) {
  console.error(`UI Lint failed with ${violations.length} violation(s):`);
  for (const v of violations) {
    console.error(`  [${v.rule}] ${v.file}: ${v.detail}`);
  }
  process.exit(1);
}

console.log('UI Lint passed: UI001, UI002, UI003, UI006, UI009 checks clean.');
