import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const CF_DIR = path.resolve(__dirname, '..');
const ROOT_DIR = path.resolve(CF_DIR, '..');

const LIVE_DUMP_PATH = path.join(ROOT_DIR, 'scratch', 'live_mysql_dump.sql');
const FALLBACK_SQL_PATH = path.join(ROOT_DIR, 'database.sql');
const OUTPUT_PATH = path.join(CF_DIR, 'migrations', '0002_seed_data.sql');

/**
 * Converte escapes MySQL para SQLite dentro de um statement INSERT
 * e divide múltiplas tuplas VALUES (...), (...) em INSERTs individuais
 * para respeitar o limite de tamanho de statement do Cloudflare D1 (SQLITE_TOOBIG).
 */
function convertAndSplitInsert(stmt) {
  const normalized = stmt
    .replace(/^INSERT\s+IGNORE\s+INTO\s+/i, 'INSERT OR IGNORE INTO ')
    .replace(/^INSERT\s+INTO\s+/i, 'INSERT OR IGNORE INTO ');

  // 1. Converter crases fora de aspas e escapes MySQL dentro de aspas simples
  let converted = '';
  let inQuote = false;
  for (let i = 0; i < normalized.length; i++) {
    const ch = normalized[i];
    if (!inQuote) {
      if (ch === "'") {
        inQuote = true;
        converted += ch;
      } else if (ch === '`') {
        continue;
      } else {
        converted += ch;
      }
    } else {
      if (ch === '\\' && i + 1 < normalized.length) {
        const next = normalized[i + 1];
        if (next === "'") {
          converted += "''";
          i++;
        } else if (next === '"') {
          converted += '"';
          i++;
        } else if (next === 'n') {
          converted += '\n';
          i++;
        } else if (next === 'r') {
          converted += '\r';
          i++;
        } else if (next === 't') {
          converted += '\t';
          i++;
        } else if (next === '\\') {
          converted += '\\';
          i++;
        } else {
          converted += next;
          i++;
        }
      } else if (ch === "'" && normalized[i + 1] === "'") {
        converted += "''";
        i++;
      } else if (ch === "'") {
        inQuote = false;
        converted += ch;
      } else {
        converted += ch;
      }
    }
  }

  // 2. Separar prefixo "INSERT OR IGNORE INTO tabela (...)? VALUES" das tuplas
  const valuesMatch = converted.match(/^(INSERT OR IGNORE INTO\s+[^\s(]+(?:\s*\([^)]*\))?\s+VALUES)\s*/i);
  if (!valuesMatch) {
    return [converted];
  }

  const prefix = valuesMatch[1];
  const rest = converted.slice(valuesMatch[0].length).replace(/;\s*$/, '');

  // 3. Extrair cada tupla (...) respeitando aspas simples e parênteses aninhados
  const tuples = [];
  let depth = 0;
  let q = false;
  let tupleStart = -1;

  for (let i = 0; i < rest.length; i++) {
    const ch = rest[i];
    if (q) {
      if (ch === "'" && rest[i + 1] === "'") {
        i++;
      } else if (ch === "'") {
        q = false;
      }
      continue;
    }

    if (ch === "'") {
      q = true;
    } else if (ch === '(') {
      if (depth === 0) tupleStart = i;
      depth++;
    } else if (ch === ')') {
      depth--;
      if (depth === 0 && tupleStart !== -1) {
        tuples.push(rest.slice(tupleStart, i + 1));
        tupleStart = -1;
      }
    }
  }

  if (tuples.length === 0) {
    return [converted];
  }

  return tuples.map((tuple) => `${prefix} ${tuple};`);
}

function extractInsertStatements(sqlText) {
  const rawStatements = [];
  const lines = sqlText.split(/\r?\n/);

  let buffer = '';
  let capturing = false;

  for (const line of lines) {
    const trimmed = line.trim();
    if (!capturing) {
      if (/^INSERT\s+(IGNORE\s+)?INTO\s+/i.test(trimmed)) {
        capturing = true;
        buffer = line;
      }
    } else {
      buffer += '\n' + line;
    }

    if (capturing && trimmed.endsWith(';')) {
      rawStatements.push(buffer);
      buffer = '';
      capturing = false;
    }
  }

  return rawStatements.flatMap(convertAndSplitInsert);
}

function main() {
  const inputPath = process.argv[2]
    ? path.resolve(process.argv[2])
    : fs.existsSync(LIVE_DUMP_PATH)
      ? LIVE_DUMP_PATH
      : FALLBACK_SQL_PATH;

  if (!fs.existsSync(inputPath)) {
    console.error(`[convert-dump] Arquivo SQL não encontrado: ${inputPath}`);
    process.exit(1);
  }

  const rawSql = fs.readFileSync(inputPath, 'utf8');
  const statements = extractInsertStatements(rawSql);

  const header = [
    '-- =============================================================================',
    `-- Seed D1 gerado automaticamente a partir de: ${path.basename(inputPath)}`,
    `-- Total de registros INSERT individuais: ${statements.length}`,
    '-- =============================================================================',
    'PRAGMA foreign_keys = OFF;',
    '',
  ].join('\n');

  const footer = '\nPRAGMA foreign_keys = ON;\n';
  fs.writeFileSync(OUTPUT_PATH, header + statements.join('\n') + footer, 'utf8');

  console.log(
    `[convert-dump] ${statements.length} registros INSERT individuais gerados de ${path.basename(inputPath)} -> cloudflare/migrations/0002_seed_data.sql`
  );
}

main();
