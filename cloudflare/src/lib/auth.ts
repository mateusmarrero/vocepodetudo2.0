import bcrypt from 'bcryptjs';
import type { Context } from 'hono';
import type { Env } from '../types';
import { nowBrasiliaSql } from './helpers';
import { getClientIp } from './rate-limit';

export interface AdminUserRow {
  id: number;
  username: string;
  full_name: string | null;
  email: string | null;
  password_hash: string;
  role: string;
  permissions: string | null;
  is_active: number;
  expires_at: string | null;
  must_change_password: number;
  token_version: number;
  totp_secret: string | null;
  totp_enabled: number;
}

export interface StudentRow {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  password_hash: string;
  is_active: number;
  avatar_color: string;
  goal: string;
  device_preference: string;
  weekly_hours: string;
  created_at: string;
  last_login_at: string | null;
}

// ============================================================================
// Senhas (compatível com hashes $2y$ do PHP password_hash BCRYPT)
// ============================================================================
export async function hashPassword(plain: string): Promise<string> {
  return bcrypt.hash(plain, 10);
}

export async function verifyPassword(plain: string, storedHash: string): Promise<boolean> {
  if (!storedHash || !plain) return false;
  // PHP usa $2y$, bcryptjs aceita $2a$ (idêntico criptograficamente)
  const normalized = storedHash.startsWith('$2y$') ? '$2a$' + storedHash.slice(4) : storedHash;
  try {
    return await bcrypt.compare(plain, normalized);
  } catch {
    return false;
  }
}

// ============================================================================
// JWT HS256 (Web Crypto API)
// ============================================================================
function base64UrlEncode(data: Uint8Array | string): string {
  const bytes = typeof data === 'string' ? new TextEncoder().encode(data) : data;
  let bin = '';
  for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
  return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
}

function base64UrlDecode(str: string): Uint8Array {
  const pad = str.length % 4 === 0 ? '' : '='.repeat(4 - (str.length % 4));
  const b64 = str.replace(/-/g, '+').replace(/_/g, '/') + pad;
  const bin = atob(b64);
  const bytes = new Uint8Array(bin.length);
  for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
  return bytes;
}

function getJwtSecret(env: Env): string {
  const secret = (env.VPT_JWT_SECRET || '').trim();
  if (secret.length < 16) {
    throw new Error('VPT_JWT_SECRET is missing or too short (minimum 16 characters).');
  }
  return secret;
}

export async function signJwt(
  payload: Record<string, unknown>,
  env: Env,
  ttlSeconds = 60 * 60 * 24 * 7
): Promise<string> {
  const header = base64UrlEncode(JSON.stringify({ alg: 'HS256', typ: 'JWT' }));
  const now = Math.floor(Date.now() / 1000);
  const body = base64UrlEncode(JSON.stringify({ ...payload, iat: now, exp: now + ttlSeconds }));
  const signingInput = `${header}.${body}`;

  const key = await crypto.subtle.importKey(
    'raw',
    new TextEncoder().encode(getJwtSecret(env)),
    { name: 'HMAC', hash: 'SHA-256' },
    false,
    ['sign']
  );
  const sig = await crypto.subtle.sign('HMAC', key, new TextEncoder().encode(signingInput));
  return `${signingInput}.${base64UrlEncode(new Uint8Array(sig))}`;
}

export async function verifyJwt(
  token: string,
  env: Env
): Promise<Record<string, unknown> | null> {
  const parts = token.split('.');
  if (parts.length !== 3) return null;
  const [header, body, sig] = parts;

  try {
    const key = await crypto.subtle.importKey(
      'raw',
      new TextEncoder().encode(getJwtSecret(env)),
      { name: 'HMAC', hash: 'SHA-256' },
      false,
      ['verify']
    );
    const valid = await crypto.subtle.verify(
      'HMAC',
      key,
      base64UrlDecode(sig),
      new TextEncoder().encode(`${header}.${body}`)
    );
    if (!valid) return null;

    const payload = JSON.parse(new TextDecoder().decode(base64UrlDecode(body))) as Record<
      string,
      unknown
    >;
    const now = Math.floor(Date.now() / 1000);
    if (typeof payload.exp === 'number' && payload.exp < now) {
      return null;
    }
    return payload;
  } catch {
    return null;
  }
}

// ============================================================================
// 2FA TOTP (RFC 6238 - HMAC-SHA1)
// ============================================================================
const BASE32_CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

export function generateBase32Secret(length = 16): string {
  const bytes = new Uint8Array(length);
  crypto.getRandomValues(bytes);
  let out = '';
  for (let i = 0; i < length; i++) {
    out += BASE32_CHARS[bytes[i] % BASE32_CHARS.length];
  }
  return out;
}

function base32Decode(b32: string): Uint8Array {
  const clean = b32.toUpperCase().replace(/[^A-Z2-7]/g, '');
  let bits = '';
  for (const ch of clean) {
    const idx = BASE32_CHARS.indexOf(ch);
    if (idx >= 0) bits += idx.toString(2).padStart(5, '0');
  }
  const out = new Uint8Array(Math.floor(bits.length / 8));
  for (let i = 0; i < out.length; i++) {
    out[i] = parseInt(bits.slice(i * 8, i * 8 + 8), 2);
  }
  return out;
}

export async function verifyTotp(secretBase32: string, code: string, discrepancy = 1): Promise<boolean> {
  const secretBytes = base32Decode(secretBase32);
  if (!secretBytes.length) return false;
  const inputCode = code.trim().padStart(6, '0');
  const currentStep = Math.floor(Date.now() / 1000 / 30);

  const key = await crypto.subtle.importKey(
    'raw',
    secretBytes,
    { name: 'HMAC', hash: 'SHA-1' },
    false,
    ['sign']
  );

  for (let i = -discrepancy; i <= discrepancy; i++) {
    const step = currentStep + i;
    const buf = new ArrayBuffer(8);
    const view = new DataView(buf);
    view.setUint32(0, Math.floor(step / 0x100000000), false);
    view.setUint32(4, step >>> 0, false);

    const hash = new Uint8Array(await crypto.subtle.sign('HMAC', key, buf));
    const offset = hash[hash.length - 1] & 0x0f;
    const binary =
      ((hash[offset] & 0x7f) << 24) |
      ((hash[offset + 1] & 0xff) << 16) |
      ((hash[offset + 2] & 0xff) << 8) |
      (hash[offset + 3] & 0xff);
    const otp = String(binary % 1_000_000).padStart(6, '0');
    if (otp === inputCode) return true;
  }
  return false;
}

// ============================================================================
// Extração e Validação de Sessões (Admin e Aluno)
// ============================================================================
export function getBearerToken(c: Context<{ Bindings: Env }>): string | null {
  const auth = c.req.header('Authorization') || '';
  if (auth.toLowerCase().startsWith('bearer ')) {
    return auth.slice(7).trim();
  }
  return null;
}

export async function getAuthenticatedAdmin(
  c: Context<{ Bindings: Env }>
): Promise<AdminUserRow | null> {
  const token = getBearerToken(c);
  if (!token) return null;
  const payload = await verifyJwt(token, c.env);
  if (!payload || payload.scope !== 'admin' || !payload.sub) return null;

  const admin = await c.env.DB.prepare(`SELECT * FROM admin_users WHERE id = ? LIMIT 1`)
    .bind(Number(payload.sub))
    .first<AdminUserRow>();

  if (!admin || admin.is_active !== 1) return null;
  if (typeof payload.tv === 'number' && admin.token_version !== payload.tv) return null;
  if (admin.expires_at && admin.expires_at < nowBrasiliaSql()) return null;

  return admin;
}

// ============================================================================
// RBAC Granular (Paridade com api/permissions.php)
// ============================================================================
export type PermissionMatrix = Record<string, Record<string, boolean>>;

const ROLE_PRESETS: Record<string, PermissionMatrix> = {
  admin: {
    overview: { view: true },
    mediakit: { view: true, create_edit: true },
    seo: { view: true, create_edit: true },
    banners: { view: true, create_edit: true, delete: true },
    courses: { view: true, create_edit: true, delete: true },
    curation: { view: true, create_edit: true, delete: true },
    blog: { view: true, create_edit: true, delete: true, export: true },
    quiz: { view: true, create_edit: true, delete: true },
    students: { view: true, create_edit: true, delete: true, export: true },
    jobs: { view: true, create_edit: true, delete: true },
    resumes: { view: true, delete: true, export: true },
    announcement: { view: true, create_edit: true, delete: true },
    newsletter: { view: true, create_edit: true, delete: true, export: true },
    push: { view: true, create_edit: true, delete: true },
    social: { view: true, create_edit: true },
    messages: { view: true, create_edit: true, delete: true },
    ratings: { view: true, create_edit: true, delete: true },
    audit: { view: true },
    system: { view: true, create_edit: true, backup: true },
    users: { view: false, create_edit: false, delete: false },
  },
  editor: {
    overview: { view: true },
    mediakit: { view: true, create_edit: true },
    seo: { view: true, create_edit: true },
    banners: { view: true, create_edit: true },
    courses: { view: true, create_edit: true },
    curation: { view: true, create_edit: true },
    blog: { view: true, create_edit: true },
    quiz: { view: true, create_edit: true },
    jobs: { view: true, create_edit: true },
    announcement: { view: true, create_edit: true },
    social: { view: true, create_edit: true },
  },
  moderator: {
    overview: { view: true },
    students: { view: true, create_edit: true },
    curation: { view: true, create_edit: true },
    jobs: { view: true, create_edit: true },
    resumes: { view: true },
    messages: { view: true, create_edit: true },
    ratings: { view: true, create_edit: true },
    newsletter: { view: true, create_edit: true },
  },
  viewer: {
    overview: { view: true },
    mediakit: { view: true },
    seo: { view: true },
    banners: { view: true },
    courses: { view: true },
    curation: { view: true },
    blog: { view: true },
    quiz: { view: true },
    students: { view: true },
    jobs: { view: true },
    resumes: { view: true },
    announcement: { view: true },
    newsletter: { view: true },
    push: { view: true },
    social: { view: true },
    messages: { view: true },
    ratings: { view: true },
    audit: { view: true },
    system: { view: true },
  },
};

export function resolveAdminPermissions(admin: AdminUserRow): PermissionMatrix | null {
  if (admin.username === 'admin' || admin.role === 'super_admin') {
    return null; // Full wildcard access
  }
  if (admin.permissions) {
    try {
      const parsed = JSON.parse(admin.permissions) as unknown;
      if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
        return parsed as PermissionMatrix;
      }
    } catch {
      // Fallback to role preset if stored JSON is malformed
    }
  }
  return ROLE_PRESETS[admin.role] || {};
}

export function hasAdminPermission(
  admin: AdminUserRow,
  module: string,
  action = 'view'
): boolean {
  if (admin.username === 'admin' || admin.role === 'super_admin') {
    return true;
  }
  const matrix = resolveAdminPermissions(admin);
  if (!matrix) return true;
  return Boolean(matrix[module]?.[action]);
}

export async function getAuthenticatedStudent(
  c: Context<{ Bindings: Env }>
): Promise<StudentRow | null> {
  const token = getBearerToken(c);
  if (!token) return null;
  const payload = await verifyJwt(token, c.env);
  if (!payload || payload.scope !== 'student' || !payload.sub) return null;

  const student = await c.env.DB.prepare(`SELECT * FROM students WHERE id = ? LIMIT 1`)
    .bind(Number(payload.sub))
    .first<StudentRow>();

  if (!student || student.is_active !== 1) return null;
  return student;
}

export async function recordAuditLog(
  c: Context<{ Bindings: Env }>,
  username: string,
  action: string,
  details: unknown = ''
): Promise<void> {
  try {
    const detailsStr = typeof details === 'string' ? details : JSON.stringify(details);
    await c.env.DB.prepare(
      `INSERT INTO admin_audit_logs (admin_username, action, details, ip_address, user_agent, created_at)
       VALUES (?, ?, ?, ?, ?, ?)`
    )
      .bind(
        username,
        action,
        detailsStr.slice(0, 2000),
        getClientIp(c),
        (c.req.header('User-Agent') || '').slice(0, 255),
        nowBrasiliaSql()
      )
      .run();
  } catch {
    // Auditoria não deve derrubar a operação principal
  }
}
