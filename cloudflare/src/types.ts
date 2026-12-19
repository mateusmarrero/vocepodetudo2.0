export interface Env {
  DB: D1Database;
  ASSETS: Fetcher;
  CACHE_KV?: KVNamespace;
  BACKUPS_R2?: R2Bucket;

  // Variáveis públicas / configuração
  SITE_URL?: string;
  APP_TIMEZONE?: string;

  // Segredos (configurados via `wrangler secret put`)
  VPT_JWT_SECRET?: string;
  VPT_CRON_KEY?: string;
  VPT_GOOGLE_CLIENT_ID?: string;
  VPT_RESEND_API_KEY?: string;
  VPT_VAPID_PUBLIC_KEY?: string;
  VPT_VAPID_PRIVATE_KEY?: string;
}
