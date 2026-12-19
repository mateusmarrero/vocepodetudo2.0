package com.vocepodetudo.admin.ui;

import android.content.Context;
import android.graphics.Typeface;
import android.os.Bundle;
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
import com.vocepodetudo.admin.data.ApiClient;
import com.vocepodetudo.admin.data.SecureSessionStore;

import org.json.JSONArray;
import org.json.JSONObject;

public class CommunityFragment extends Fragment {

    private SwipeRefreshLayout swipeRefresh;
    private LinearLayout listContainer;
    private SecureSessionStore sessionStore;
    private int currentTab = 0; // 0=Blog, 1=Alunos, 2=Currículos, 3=Mensagens, 4=Avaliações

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container, @Nullable Bundle savedInstanceState) {
        Context ctx = requireContext();
        sessionStore = new SecureSessionStore(ctx);

        LinearLayout root = new LinearLayout(ctx);
        root.setOrientation(LinearLayout.VERTICAL);
        int pad = UiHelpers.dp(ctx, 16);
        root.setPadding(pad, pad, pad, 0);

        root.addView(UiHelpers.createChipGroup(ctx, new String[]{"Blog", "Alunos", "Currículos", "Mensagens", "Avaliações"}, 0, idx -> {
            currentTab = idx;
            loadTab();
        }));

        swipeRefresh = new SwipeRefreshLayout(ctx);
        ScrollView scroll = new ScrollView(ctx);
        listContainer = new LinearLayout(ctx);
        listContainer.setOrientation(LinearLayout.VERTICAL);
        listContainer.setPadding(0, 0, 0, UiHelpers.dp(ctx, 24));
        scroll.addView(listContainer);
        swipeRefresh.addView(scroll);
        root.addView(swipeRefresh, new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, 0, 1f));

        swipeRefresh.setOnRefreshListener(this::loadTab);
        loadTab();
        return root;
    }

    private void loadTab() {
        swipeRefresh.setRefreshing(true);
        String token = sessionStore.getToken();
        long t = System.currentTimeMillis();
        switch (currentTab) {
            case 0:
                ApiClient.get("blog.php?action=list&include_drafts=1&limit=60&t=" + t, token, r -> renderArray(r, "posts"));
                break;
            case 1:
                ApiClient.get("student.php?action=list_all&t=" + t, token, r -> renderArray(r, "students"));
                break;
            case 2:
                ApiClient.get("resumes.php?action=list&page=1&limit=40&t=" + t, token, r -> renderArray(r, "resumes"));
                break;
            case 3:
                ApiClient.get("contact.php?action=list&t=" + t, token, r -> renderArray(r, "messages"));
                break;
            case 4:
                ApiClient.get("ratings.php?action=admin_list&t=" + t, token, r -> renderArray(r, "ratings"));
                break;
        }
    }

    private void renderArray(ApiClient.ApiResult res, String key) {
        if (!isAdded()) return;
        Context ctx = requireContext();
        swipeRefresh.setRefreshing(false);
        listContainer.removeAllViews();

        if (!res.ok) {
            listContainer.addView(UiHelpers.createBodyText(ctx, "Erro ao carregar: " + res.errorMessage, false));
            return;
        }

        JSONArray arr = res.jsonArray;
        if (arr == null && res.json != null) {
            arr = res.json.optJSONArray(key);
            if (arr == null) arr = res.json.optJSONArray("data");
            if (arr == null) arr = res.json.optJSONArray("items");
        }
        if (arr == null || arr.length() == 0) {
            listContainer.addView(UiHelpers.createBodyText(ctx, "Nenhum registro encontrado nesta aba.", true));
            return;
        }

        int max = Math.min(50, arr.length());
        for (int i = 0; i < max; i++) {
            JSONObject item = arr.optJSONObject(i);
            if (item == null) continue;

            MaterialCardView card = UiHelpers.createCard(ctx);
            LinearLayout body = UiHelpers.createCardBody(ctx);

            if (currentTab == 0) {
                String id = item.optString("id", "");
                String title = item.optString("title", "Artigo");
                boolean published = "published".equalsIgnoreCase(item.optString("status", "published")) || item.optInt("is_published", 1) == 1;
                TextView tvT = new TextView(ctx);
                tvT.setText(title);
                tvT.setTextSize(15f);
                tvT.setTypeface(null, Typeface.BOLD);
                body.addView(tvT);
                body.addView(UiHelpers.createBodyText(ctx,
                        (published ? "Publicado" : "Rascunho") + " • " + item.optInt("views", 0) + " leituras • " + item.optString("category", ""),
                        true));

                LinearLayout row = new LinearLayout(ctx);
                row.setPadding(0, UiHelpers.dp(ctx, 8), 0, 0);
                MaterialButton btnTog = UiHelpers.createActionButton(ctx, published ? "Ocultar" : "Publicar", published ? 0xFFD97706 : 0xFF00702A, 0xFFFFFFFF);
                btnTog.setOnClickListener(v -> postAction("blog.php?action=toggle", id));
                MaterialButton btnDel = UiHelpers.createActionButton(ctx, "Excluir", 0xFFDC2626, 0xFFFFFFFF);
                btnDel.setOnClickListener(v -> confirmPostDelete("blog.php?action=delete", id, title));
                row.addView(btnTog);
                row.addView(btnDel);
                body.addView(row);
            } else if (currentTab == 1) {
                TextView tvT = new TextView(ctx);
                tvT.setText(item.optString("name", item.optString("full_name", "Aluno")));
                tvT.setTextSize(15f);
                tvT.setTypeface(null, Typeface.BOLD);
                body.addView(tvT);
                body.addView(UiHelpers.createBodyText(ctx,
                        item.optString("email", "") + " • " + item.optString("created_at", ""),
                        true));
            } else if (currentTab == 2) {
                String id = item.optString("id", "");
                String name = item.optString("full_name", item.optString("name", "Currículo #" + id));
                TextView tvT = new TextView(ctx);
                tvT.setText(name);
                tvT.setTextSize(15f);
                tvT.setTypeface(null, Typeface.BOLD);
                body.addView(tvT);
                body.addView(UiHelpers.createBodyText(ctx,
                        item.optString("target_role", item.optString("profession", "")) + " • Modelo: " + item.optString("template", "padrão"),
                        true));
                LinearLayout row = new LinearLayout(ctx);
                row.setPadding(0, UiHelpers.dp(ctx, 8), 0, 0);
                MaterialButton btnDel = UiHelpers.createActionButton(ctx, "Excluir Currículo", 0xFFDC2626, 0xFFFFFFFF);
                btnDel.setOnClickListener(v -> {
                    swipeRefresh.setRefreshing(true);
                    ApiClient.get("resumes.php?action=delete&id=" + id, sessionStore.getToken(), r -> {
                        swipeRefresh.setRefreshing(false);
                        UiHelpers.toast(ctx, r.ok ? "Currículo removido!" : r.errorMessage);
                        loadTab();
                    });
                });
                row.addView(btnDel);
                body.addView(row);
            } else if (currentTab == 3) {
                String id = item.optString("id", "");
                String name = item.optString("name", "Contato");
                TextView tvT = new TextView(ctx);
                tvT.setText(name + " — " + item.optString("subject", "Mensagem"));
                tvT.setTextSize(14.5f);
                tvT.setTypeface(null, Typeface.BOLD);
                body.addView(tvT);
                body.addView(UiHelpers.createBodyText(ctx, item.optString("email", "") + " • Status: " + item.optString("status", "novo"), true));
                body.addView(UiHelpers.createBodyText(ctx, item.optString("message", ""), false));
                LinearLayout row = new LinearLayout(ctx);
                row.setPadding(0, UiHelpers.dp(ctx, 8), 0, 0);
                MaterialButton btnDone = UiHelpers.createActionButton(ctx, "Marcar Lida", 0xFF00702A, 0xFFFFFFFF);
                btnDone.setOnClickListener(v -> {
                    try {
                        JSONObject b = new JSONObject();
                        b.put("id", id);
                        b.put("status", "replied");
                        ApiClient.post("contact.php?action=update_status", b, sessionStore.getToken(), r -> loadTab());
                    } catch (Exception ignored) {}
                });
                MaterialButton btnDel = UiHelpers.createActionButton(ctx, "Excluir", 0xFFDC2626, 0xFFFFFFFF);
                btnDel.setOnClickListener(v -> confirmPostDelete("contact.php?action=delete", id, name));
                row.addView(btnDone);
                row.addView(btnDel);
                body.addView(row);
            } else {
                String id = item.optString("id", "");
                int stars = item.optInt("rating", 5);
                TextView tvT = new TextView(ctx);
                tvT.setText("★ " + stars + "/5 — " + item.optString("user_name", item.optString("course_id", "Avaliação")));
                tvT.setTextSize(14.5f);
                tvT.setTypeface(null, Typeface.BOLD);
                body.addView(tvT);
                body.addView(UiHelpers.createBodyText(ctx, item.optString("comment", ""), false));
                LinearLayout row = new LinearLayout(ctx);
                row.setPadding(0, UiHelpers.dp(ctx, 8), 0, 0);
                MaterialButton btnApp = UiHelpers.createActionButton(ctx, "Aprovar", 0xFF00702A, 0xFFFFFFFF);
                btnApp.setOnClickListener(v -> {
                    try {
                        JSONObject b = new JSONObject();
                        b.put("id", id);
                        b.put("status", "approved");
                        ApiClient.post("ratings.php?action=moderate", b, sessionStore.getToken(), r -> loadTab());
                    } catch (Exception ignored) {}
                });
                MaterialButton btnDel = UiHelpers.createActionButton(ctx, "Excluir", 0xFFDC2626, 0xFFFFFFFF);
                btnDel.setOnClickListener(v -> confirmPostDelete("ratings.php?action=delete", id, "Avaliação #" + id));
                row.addView(btnApp);
                row.addView(btnDel);
                body.addView(row);
            }

            card.addView(body);
            listContainer.addView(card);
        }
    }

    private void postAction(String endpoint, String id) {
        try {
            JSONObject b = new JSONObject();
            b.put("id", id);
            swipeRefresh.setRefreshing(true);
            ApiClient.post(endpoint, b, sessionStore.getToken(), r -> {
                swipeRefresh.setRefreshing(false);
                UiHelpers.toast(requireContext(), r.ok ? "Atualizado!" : r.errorMessage);
                loadTab();
            });
        } catch (Exception ignored) {}
    }

    private void confirmPostDelete(String endpoint, String id, String label) {
        new MaterialAlertDialogBuilder(requireContext())
                .setTitle("Confirmar exclusão")
                .setMessage("Deseja remover \"" + label + "\"?")
                .setNegativeButton("Cancelar", null)
                .setPositiveButton("Excluir", (d, w) -> postAction(endpoint, id))
                .show();
    }
}
