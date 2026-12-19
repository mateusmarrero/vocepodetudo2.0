import type { Context } from 'hono';
import type { Env } from '../types';

export function getClientIp(c: Context<{ Bindings: Env }>): string {
  return (
    c.req.header('CF-Connecting-IP') ||
    c.req.header('X-Forwarded-For')?.split(',')[0]?.trim() ||
    '127.0.0.1'
  );
}

/**
 * Rate limiter distribuído na edge usando Cloudflare KV.
 * Retorna true se permitido, ou false se excedeu o limite.
 */
export async function checkRateLimit(
  env: Env,
  scope: string,
  identifier: string,
  maxHits: number,
  windowSeconds: number
): Promise<{ allowed: boolean; retryAfter: number }> {
  if (!env.CACHE_KV) {
    return { allowed: true, retryAfter: 0 };
  }

  const key = `rl:${scope}:${identifier}`;
  const now = Math.floor(Date.now() / 1000);

  try {
    const raw = await env.CACHE_KV.get(key);
    let timestamps: number[] = raw ? JSON.parse(raw) : [];
    timestamps = timestamps.filter((ts) => typeof ts === 'number' && now - ts < windowSeconds);

    if (timestamps.length >= maxHits) {
      const oldest = Math.min(...timestamps);
      return { allowed: false, retryAfter: Math.max(1, windowSeconds - (now - oldest)) };
    }

    timestamps.push(now);
    await env.CACHE_KV.put(key, JSON.stringify(timestamps), {
      expirationTtl: Math.max(60, windowSeconds),
    });
    return { allowed: true, retryAfter: 0 };
  } catch {
    return { allowed: true, retryAfter: 0 };
  }
}
