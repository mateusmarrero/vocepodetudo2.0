package com.vocepodetudo.admin.ui;

import android.content.Context;
import android.graphics.Typeface;
import android.os.Bundle;
import android.os.Environment;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.fragment.app.Fragment;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import com.google.android.material.button.MaterialButton;
import com.google.android.material.card.MaterialCardView;
import com.google.android.material.dialog.MaterialAlertDialogBuilder;
import com.google.android.material.textfield.TextInputEditText;
import com.google.android.material.textfield.TextInputLayout;
import com.vocepodetudo.admin.data.ApiClient;
import com.vocepodetudo.admin.data.SecureSessionStore;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.File;
import java.io.FileOutputStream;
import java.nio.charset.StandardCharsets;

public class SystemFragment extends Fragment {

    private SwipeRefreshLayout swipeRefresh;
    private LinearLayout containerBox;
    private SecureSessionStore sessionStore;
    private int currentTab = 0; // 0=Usuários, 1=Logs Auditoria, 2=Backup & Saúde

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container, @Nullable Bundle savedInstanceState) {
        Context ctx = requireContext();
        sessionStore = new SecureSessionStore(ctx);

        LinearLayout root = new LinearLayout(ctx);
        root.setOrientation(LinearLayout.VERTICAL);
        int pad = UiHelpers.dp(ctx, 16);
        root.setPadding(pad, pad, pad, 0);

        root.addView(UiHelpers.createChipGroup(ctx, new String[]{"Usuários", "Auditoria (Logs)", "Backup & Saúde"}, 0, idx -> {
            currentTab = idx;
            loadTab();
        }));

        swipeRefresh = new SwipeRefreshLayout(ctx);
        ScrollView scroll = new ScrollView(ctx);
        containerBox = new LinearLayout(ctx);
        containerBox.setOrientation(LinearLayout.VERTICAL);
        containerBox.setPadding(0, 0, 0, UiHelpers.dp(ctx, 24));
        scroll.addView(containerBox);
        swipeRefresh.addView(scroll);
        root.addView(swipeRefresh, new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, 0, 1f));

        swipeRefresh.setOnRefreshListener(this::loadTab);
        loadTab();
        return root;
    }

    private void loadTab() {
        swipeRefresh.setRefreshing(true);
        String token = sessionStore.getToken();
        if (currentTab == 0) {
            ApiClient.get("admin_users.php?action=list&t=" + System.currentTimeMillis(), token, this::renderUsers);
        } else if (currentTab == 1) {
            ApiClient.get("audit_logs.php?action=list&limit=80&t=" + System.currentTimeMillis(), token, this::renderLogs);
        } else {
            renderBackupAndHealth();
        }
    }

    private void renderUsers(ApiClient.ApiResult res) {
        if (!isAdded()) return;
        Context ctx = requireContext();
        swipeRefresh.setRefreshing(false);
        containerBox.removeAllViews();

        MaterialButton btnNew = UiHelpers.createActionButton(ctx, "+ Criar Novo Administrador", 0xFF002776, 0xFFFFFFFF);
        LinearLayout.LayoutParams blp = new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT);
        blp.bottomMargin = UiHelpers.dp(ctx, 12);
        btnNew.setLayoutParams(blp);
        btnNew.setOnClickListener(v -> showCreateUserDialog());
        containerBox.addView(btnNew);

        if (!res.ok || res.json == null) {
            containerBox.addView(UiHelpers.createBodyText(ctx, "Erro: " + res.errorMessage, false));
            return;
        }
        JSONArray users = res.json.optJSONArray("users");
        if (users == null) users = res.json.optJSONArray("data");
        if (users == null || users.length() == 0) {
            containerBox.addView(UiHelpers.createBodyText(ctx, "Nenhum usuário encontrado.", true));
            return;
        }

        for (int i = 0; i < users.length(); i++) {
            JSONObject u = users.optJSONObject(i);
            if (u == null) continue;
            String id = u.optString("id", "");
            String username = u.optString("username", "");
            String fullName = u.optString("full_name", username);
            String role = u.optString("role", "viewer");
            boolean active = u.optInt("is_active", 1) == 1;
            boolean totp = u.optInt("totp_enabled", 0) == 1;

            MaterialCardView card = UiHelpers.createCard(ctx);
            LinearLayout body = UiHelpers.createCardBody(ctx);

            TextView tvTitle = new TextView(ctx);
            tvTitle.setText(fullName + " (@" + username + ")");
            tvTitle.setTextSize(15f);
            tvTitle.setTypeface(null, Typeface.BOLD);
            body.addView(tvTitle);

            body.addView(UiHelpers.createBodyText(ctx,
                    "Perfil: " + role.toUpperCase() + " • " + (active ? "Ativo" : "Suspenso") + " • 2FA: " + (totp ? "Ativado" : "Desativado"),
                    true));

            LinearLayout actions = new LinearLayout(ctx);
            actions.setPadding(0, UiHelpers.dp(ctx, 8), 0, 0);

            MaterialButton btnStatus = UiHelpers.createActionButton(ctx, active ? "Suspender" : "Ativar", active ? 0xFFD97706 : 0xFF00702A, 0xFFFFFFFF);
            btnStatus.setOnClickListener(v -> userAction("toggle_status", id));

            MaterialButton btnRevoke = UiHelpers.createActionButton(ctx, "Revogar Sessão", 0xFF475569, 0xFFFFFFFF);
            btnRevoke.setOnClickListener(v -> userAction("revoke_sessions", id));

            actions.addView(btnStatus);
            actions.addView(btnRevoke);
            body.addView(actions);
            card.addView(body);
            containerBox.addView(card);
        }
    }

    private void showCreateUserDialog() {
        Context ctx = requireContext();
        LinearLayout form = new LinearLayout(ctx);
        form.setOrientation(LinearLayout.VERTICAL);
        int p = UiHelpers.dp(ctx, 16);
        form.setPadding(p, p, p, 0);

        TextInputEditText etUser = addDialogInput(ctx, form, "Usuário (login)");
        TextInputEditText etName = addDialogInput(ctx, form, "Nome completo");
        TextInputEditText etPass = addDialogInput(ctx, form, "Senha inicial");
        TextInputEditText etRole = addDialogInput(ctx, form, "Cargo (admin, editor, viewer)");
        etRole.setText("editor");

        new MaterialAlertDialogBuilder(ctx)
                .setTitle("Novo Usuário Administrativo")
                .setView(form)
                .setNegativeButton("Cancelar", null)
                .setPositiveButton("Criar", (d, w) -> {
                    try {
                        JSONObject b = new JSONObject();
                        b.put("username", etUser.getText() != null ? etUser.getText().toString().trim() : "");
                        b.put("full_name", etName.getText() != null ? etName.getText().toString().trim() : "");
                        b.put("password", etPass.getText() != null ? etPass.getText().toString() : "");
                        b.put("role", etRole.getText() != null ? etRole.getText().toString().trim() : "editor");
                        ApiClient.post("admin_users.php?action=create", b, sessionStore.getToken(), r -> {
                            UiHelpers.toast(ctx, r.ok ? "Usuário criado!" : r.errorMessage);
                            loadTab();
                        });
                    } catch (Exception ignored) {}
                })
                .show();
    }

    private TextInputEditText addDialogInput(Context ctx, LinearLayout parent, String hint) {
        TextInputLayout til = new TextInputLayout(ctx);
        til.setHint(hint);
        TextInputEditText et = new TextInputEditText(ctx);
        til.addView(et);
        parent.addView(til);
        return et;
    }

    private void userAction(String action, String id) {
        try {
            JSONObject b = new JSONObject();
            b.put("id", id);
            swipeRefresh.setRefreshing(true);
            ApiClient.post("admin_users.php?action=" + action, b, sessionStore.getToken(), r -> {
                swipeRefresh.setRefreshing(false);
                UiHelpers.toast(requireContext(), r.ok ? "Ação executada!" : r.errorMessage);
                loadTab();
            });
        } catch (Exception ignored) {}
    }

    private void renderLogs(ApiClient.ApiResult res) {
        if (!isAdded()) return;
        Context ctx = requireContext();
        swipeRefresh.setRefreshing(false);
        containerBox.removeAllViews();

        if (!res.ok) {
            containerBox.addView(UiHelpers.createBodyText(ctx, "Erro ao carregar logs: " + res.errorMessage, false));
            return;
        }
        JSONArray logs = res.jsonArray;
        if (logs == null && res.json != null) {
            logs = res.json.optJSONArray("logs");
            if (logs == null) logs = res.json.optJSONArray("data");
        }
        if (logs == null || logs.length() == 0) {
            containerBox.addView(UiHelpers.createBodyText(ctx, "Nenhum log de auditoria recente.", true));
            return;
        }

        int max = Math.min(60, logs.length());
        for (int i = 0; i < max; i++) {
            JSONObject l = logs.optJSONObject(i);
            if (l == null) continue;
            MaterialCardView card = UiHelpers.createCard(ctx);
            LinearLayout body = UiHelpers.createCardBody(ctx);

            TextView tvAct = new TextView(ctx);
            tvAct.setText(l.optString("action", "evento") + " • @" + l.optString("admin_username", "sistema"));
            tvAct.setTextSize(14f);
            tvAct.setTypeface(null, Typeface.BOLD);
            body.addView(tvAct);

            body.addView(UiHelpers.createBodyText(ctx,
                    l.optString("created_at", "") + " • IP: " + l.optString("ip_address", "-"),
                    true));
            String details = l.optString("details", "");
            if (!details.isEmpty()) {
                body.addView(UiHelpers.createBodyText(ctx, details, false));
            }
            card.addView(body);
            containerBox.addView(card);
        }
    }

    private void renderBackupAndHealth() {
        if (!isAdded()) return;
        Context ctx = requireContext();
        swipeRefresh.setRefreshing(false);
        containerBox.removeAllViews();

        MaterialCardView backupCard = UiHelpers.createCard(ctx);
        LinearLayout bBody = UiHelpers.createCardBody(ctx);
        TextView bt = new TextView(ctx);
        bt.setText("Backup Completo do Banco MySQL");
        bt.setTextSize(16f);
        bt.setTypeface(null, Typeface.BOLD);
        bBody.addView(bt);
        bBody.addView(UiHelpers.createBodyText(ctx, "Gera e salva o dump SQL diretamente no armazenamento do aparelho.", true));

        MaterialButton btnBackup = UiHelpers.createActionButton(ctx, "Baixar Backup SQL Agora", 0xFF002776, 0xFFFFFFFF);
        btnBackup.setOnClickListener(v -> {
            swipeRefresh.setRefreshing(true);
            ApiClient.get("backup.php?action=dump_mysql", sessionStore.getToken(), r -> {
                swipeRefresh.setRefreshing(false);
                if (r.ok && r.rawBody != null && !r.rawBody.isEmpty()) {
                    try {
                        File dir = ctx.getExternalFilesDir(Environment.DIRECTORY_DOWNLOADS);
                        if (dir != null && !dir.exists()) dir.mkdirs();
                        File out = new File(dir, "backup_vpt_" + System.currentTimeMillis() + ".sql");
                        try (FileOutputStream fos = new FileOutputStream(out)) {
                            fos.write(r.rawBody.getBytes(StandardCharsets.UTF_8));
                        }
                        UiHelpers.toast(ctx, "Backup salvo em: " + out.getName());
                    } catch (Exception e) {
                        UiHelpers.toast(ctx, "Erro ao salvar arquivo: " + e.getMessage());
                    }
                } else {
                    UiHelpers.toast(ctx, "Falha no backup: " + r.errorMessage);
                }
            });
        });
        bBody.addView(btnBackup);
        backupCard.addView(bBody);
        containerBox.addView(backupCard);

        // Saúde SEO & Endpoints
        MaterialCardView healthCard = UiHelpers.createCard(ctx);
        LinearLayout hBody = UiHelpers.createCardBody(ctx);
        TextView ht = new TextView(ctx);
        ht.setText("Saúde do Portal & SEO em Produção");
        ht.setTextSize(16f);
        ht.setTypeface(null, Typeface.BOLD);
        hBody.addView(ht);

        LinearLayout resultsBox = new LinearLayout(ctx);
        resultsBox.setOrientation(LinearLayout.VERTICAL);
        hBody.addView(resultsBox);

        MaterialButton btnCheck = UiHelpers.createActionButton(ctx, "Verificar Endpoints Agora", 0xFF00702A, 0xFFFFFFFF);
        btnCheck.setOnClickListener(v -> {
            resultsBox.removeAllViews();
            String[] urls = {
                    "https://vocepodetudo.com/",
                    "https://vocepodetudo.com/sitemap.xml",
                    "https://vocepodetudo.com/robots.txt",
                    "https://vocepodetudo.com/api/courses.php?action=list",
                    "https://vocepodetudo.com/api/blog.php?action=list&limit=1"
            };
            for (String u : urls) {
                ApiClient.get(u, null, r -> {
                    if (!isAdded()) return;
                    String status = r.statusCode > 0 ? "HTTP " + r.statusCode : "Erro";
                    resultsBox.addView(UiHelpers.createBodyText(ctx, status + " — " + u.replace("https://vocepodetudo.com", ""), false));
                });
            }
        });
        hBody.addView(btnCheck);
        healthCard.addView(hBody);
        containerBox.addView(healthCard);
    }
}
