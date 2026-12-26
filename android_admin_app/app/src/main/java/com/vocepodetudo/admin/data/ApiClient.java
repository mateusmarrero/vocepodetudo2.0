package com.vocepodetudo.admin.data;

import android.os.Handler;
import android.os.Looper;

import org.json.JSONArray;
import org.json.JSONObject;
import org.json.JSONTokener;

import java.io.BufferedReader;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public class ApiClient {
    public static final String BASE_URL = "https://vocepodetudo.com/api";
    private static final ExecutorService EXECUTOR = Executors.newFixedThreadPool(4);
    private static final Handler MAIN = new Handler(Looper.getMainLooper());
    private static volatile Runnable onUnauthorizedListener;

    public static void setOnUnauthorizedListener(Runnable listener) {
        onUnauthorizedListener = listener;
    }

    public static class ApiResult {
        public final boolean ok;
        public final int statusCode;
        public final JSONObject json;
        public final JSONArray jsonArray;
        public final String rawBody;
        public final String errorMessage;

        public ApiResult(boolean ok, int statusCode, JSONObject json, JSONArray jsonArray, String rawBody, String errorMessage) {
            this.ok = ok;
            this.statusCode = statusCode;
            this.json = json;
            this.jsonArray = jsonArray;
            this.rawBody = rawBody;
            this.errorMessage = errorMessage;
        }
    }

    public interface Callback {
        void onComplete(ApiResult result);
    }

    public static void get(String endpoint, String token, Callback cb) {
        request("GET", endpoint, null, token, cb);
    }

    public static void post(String endpoint, JSONObject body, String token, Callback cb) {
        request("POST", endpoint, body != null ? body.toString() : "{}", token, cb);
    }

    public static void delete(String endpoint, String token, Callback cb) {
        request("DELETE", endpoint, null, token, cb);
    }

    public static void request(String method, String endpoint, String jsonBody, String token, Callback cb) {
        EXECUTOR.execute(() -> {
            HttpURLConnection conn = null;
            try {
                String fullUrl = endpoint.startsWith("http") ? endpoint : BASE_URL + "/" + endpoint.replaceFirst("^/", "");
                URL url = new URL(fullUrl);
                conn = (HttpURLConnection) url.openConnection();
                conn.setRequestMethod(method);
                conn.setConnectTimeout(15000);
                conn.setReadTimeout(25000);
                conn.setRequestProperty("Accept", "application/json, text/plain, */*");
                conn.setRequestProperty("User-Agent", "VPTAdminAndroid/1.0");
                if (token != null && !token.isEmpty()) {
                    conn.setRequestProperty("Authorization", "Bearer " + token);
                }
                if (jsonBody != null && ("POST".equals(method) || "PUT".equals(method) || "PATCH".equals(method))) {
                    conn.setDoOutput(true);
                    conn.setRequestProperty("Content-Type", "application/json; charset=UTF-8");
                    try (OutputStream os = conn.getOutputStream()) {
                        os.write(jsonBody.getBytes(StandardCharsets.UTF_8));
                    }
                }

                int code = conn.getResponseCode();
                InputStream is = code >= 200 && code < 400 ? conn.getInputStream() : conn.getErrorStream();
                StringBuilder sb = new StringBuilder();
                if (is != null) {
                    try (BufferedReader br = new BufferedReader(new InputStreamReader(is, StandardCharsets.UTF_8))) {
                        String line;
                        while ((line = br.readLine()) != null) {
                            sb.append(line).append('\n');
                        }
                    }
                }
                String raw = sb.toString().trim();
                JSONObject obj = null;
                JSONArray arr = null;
                if (!raw.isEmpty() && (raw.startsWith("{") || raw.startsWith("["))) {
                    Object parsed = new JSONTokener(raw).nextValue();
                    if (parsed instanceof JSONObject) obj = (JSONObject) parsed;
                    else if (parsed instanceof JSONArray) arr = (JSONArray) parsed;
                }

                boolean apiErr = obj != null && obj.optBoolean("error", false);
                boolean ok = code >= 200 && code < 300 && !apiErr;
                String msg = obj != null ? obj.optString("message", "") : "";
                if (!ok && msg.isEmpty()) {
                    msg = "Erro HTTP " + code;
                }
                ApiResult res = new ApiResult(ok, code, obj, arr, raw, msg);
                MAIN.post(() -> {
                    if (code == 401 && token != null && !token.isEmpty()) {
                        Runnable listener = onUnauthorizedListener;
                        if (listener != null) listener.run();
                    }
                    cb.onComplete(res);
                });
            } catch (Exception e) {
                ApiResult res = new ApiResult(false, 0, null, null, "", "Falha de conexão: " + e.getMessage());
                MAIN.post(() -> cb.onComplete(res));
            } finally {
                if (conn != null) conn.disconnect();
            }
        });
    }
}
