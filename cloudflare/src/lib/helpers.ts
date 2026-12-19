import type { Context } from 'hono';
import type { Env } from '../types';

/**
 * Retorna data/hora atual no fuso de Brasília (UTC-3) no formato SQLite: YYYY-MM-DD HH:MM:SS
 */
export function nowBrasiliaSql(): string {
  const now = new Date();
  const brt = new Date(now.getTime() - 3 * 60 * 60 * 1000);
  return brt.toISOString().slice(0, 19).replace('T', ' ');
}

export function todayBrasiliaIso(): string {
  return nowBrasiliaSql().slice(0, 10);
}

/**
 * URL base dinâmica: usa SITE_URL se configurada, senão usa a origem da requisição atual
 * (funciona automaticamente em *.workers.dev, localhost e vocepodetudo.com).
 */
export function getBaseUrl(c: Context<{ Bindings: Env }>): string {
  const configured = (c.env.SITE_URL || '').trim().replace(/\/+$/, '');
  if (configured) return configured;
  const u = new URL(c.req.url);
  return `${u.protocol}//${u.host}`;
}

export function escapeXml(str: string): string {
  return str
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&apos;');
}

export function escapeHtml(str: string): string {
  return str
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

export function formatRssDate(sqlDate?: string | null): string {
  if (!sqlDate) return new Date().toUTCString();
  // Interpreta timestamp armazenado em horário de Brasília (UTC-3)
  const iso = sqlDate.includes('T') ? sqlDate : `${sqlDate.replace(' ', 'T')}-03:00`;
  const d = new Date(iso);
  return Number.isNaN(d.getTime()) ? new Date().toUTCString() : d.toUTCString();
}

export function toDateOnly(sqlDate?: string | null): string {
  if (!sqlDate) return todayBrasiliaIso();
  const m = String(sqlDate).match(/^(\d{4}-\d{2}-\d{2})/);
  return m ? m[1] : todayBrasiliaIso();
}
