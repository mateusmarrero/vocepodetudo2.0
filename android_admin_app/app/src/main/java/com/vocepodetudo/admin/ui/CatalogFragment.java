package com.vocepodetudo.admin.ui;

import android.content.Context;
import android.graphics.Typeface;
import android.os.Bundle;
import android.text.Editable;
import android.text.TextWatcher;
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

public class CatalogFragment extends Fragment {

    private SwipeRefreshLayout swipeRefresh;
    private LinearLayout listContainer;
    private SecureSessionStore sessionStore;
    private int currentTab = 0; // 0=Cursos, 1=Vagas, 2=Curadoria
    private String searchQuery = "";
    private JSONArray currentItems = new JSONArray();

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container, @Nullable Bundle savedInstanceState) {
        Context ctx = requireContext();
        sessionStore = new SecureSessionStore(ctx);

        LinearLayout root = new LinearLayout(ctx);
        root.setOrientation(LinearLayout.VERTICAL);
        int pad = UiHelpers.dp(ctx, 16);
        root.setPadding(pad, pad, pad, 0);

        root.addView(UiHelpers.createChipGroup(ctx, new String[]{"Cursos", "Vagas", "Curadoria"}, 0, idx -> {
            currentTab = idx;
            loadTab();
        }));

        TextInputLayout tilSearch = new TextInputLayout(ctx);
        tilSearch.setHint("Buscar por título, empresa ou instituição...");
        tilSearch.setBoxBackgroundMode(TextInputLayout.BOX_BACKGROUND_OUTLINE);
        LinearLayout.LayoutParams slp = new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT);
        slp.bottomMargin = UiHelpers.dp(ctx, 10);
        tilSearch.setLayoutParams(slp);

        TextInputEditText etSearch = new TextInputEditText(ctx);
        etSearch.addTextChangedListener(new TextWatcher() {
            @Override public void beforeTextChanged(CharSequence s, int start, int count, int after) {}
            @Override public void onTextChanged(CharSequence s, int start, int before, int count) {
                searchQuery = s != null ? s.toString().trim().toLowerCase() : "";
                renderList();
            }
            @Override public void afterTextChanged(Editable s) {}
        });
        tilSearch.addView(etSearch);
        root.addView(tilSearch);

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
        if (currentTab == 0) {
            ApiClient.get("courses.php?action=list&admin=1&t=" + System.currentTimeMillis(), token, res -> handleLoad(res, "courses"));
        } else if (currentTab == 1) {
            ApiClient.get("jobs.php?status=all&limit=100&t=" + System.currentTimeMillis(), token, res -> handleLoad(res, "jobs"));
        } else {
            ApiClient.get("curation.php?action=pending&t=" + System.currentTimeMillis(), token, res -> handleLoad(res, "items"));
        }
    }

    private void handleLoad(ApiClient.ApiResult res, String arrayKey) {
        if (!isAdded()) return;
        swipeRefresh.setRefreshing(false);
        if (!res.ok) {
            listContainer.removeAllViews();
            listContainer.addView(UiHelpers.createBodyText(requireContext(), "Erro: " + res.errorMessage, false));
            return;
        }
        if (res.jsonArray != null) {
            currentItems = res.jsonArray;
        } else if (res.json != null) {
            JSONArray arr = res.json.optJSONArray(arrayKey);
            if (arr == null) arr = res.json.optJSONArray("data");
            if (arr == null) arr = res.json.optJSONArray("pending");
            currentItems = arr != null ? arr : new JSONArray();
        } else {
            currentItems = new JSONArray();
        }
        renderList();
    }

    private void renderList() {
        if (!isAdded()) return;
        Context ctx = requireContext();
        listContainer.removeAllViews();

        if (currentTab == 1) {
            MaterialButton syncBtn = UiHelpers.createActionButton(ctx, "Sincronizar Vagas Agora", 0xFF00702A, 0xFFFFFFFF);
            LinearLayout.LayoutParams blp = new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT);
            blp.bottomMargin = UiHelpers.dp(ctx, 12);
            syncBtn.setLayoutParams(blp);
            syncBtn.setOnClickListener(v -> {
                swipeRefresh.setRefreshing(true);
                ApiClient.post("jobs_sync.php", new JSONObject(), sessionStore.getToken(), r -> {
                    swipeRefresh.setRefreshing(false);
                    UiHelpers.toast(ctx, r.ok ? "Vagas sincronizadas!" : r.errorMessage);
                    loadTab();
                });
            });
            listContainer.addView(syncBtn);
        }

        int shown = 0;
        for (int i = 0; i < currentItems.length(); i++) {
            JSONObject item = currentItems.optJSONObject(i);
            if (item == null) continue;
            String title = item.optString("title", item.optString("name", "Sem título"));
            String sub = item.optString("provider", item.optString("company", item.optString("source", "")));
            if (!searchQuery.isEmpty() && !(title + " " + sub).toLowerCase().contains(searchQuery)) continue;
            shown++;
            if (shown > 60) break;

            MaterialCardView card = UiHelpers.createCard(ctx);
            LinearLayout body = UiHelpers.createCardBody(ctx);

            TextView tvTitle = new TextView(ctx);
            tvTitle.setText(title);
            tvTitle.setTextSize(15f);
            tvTitle.setTypeface(null, Typeface.BOLD);
            body.addView(tvTitle);

            String meta = sub;
            String cat = item.optString("category", item.optString("location", ""));
            if (!cat.isEmpty()) meta += (meta.isEmpty() ? "" : " • ") + cat;
            if (!meta.isEmpty()) body.addView(UiHelpers.createBodyText(ctx, meta, true));

            LinearLayout actions = new LinearLayout(ctx);
            actions.setOrientation(LinearLayout.HORIZONTAL);
            actions.setPadding(0, UiHelpers.dp(ctx, 10), 0, 0);

            if (currentTab == 2) {
                String itemId = item.optString("id", "");
                MaterialButton btnApprove = UiHelpers.createActionButton(ctx, "Aprovar", 0xFF00702A, 0xFFFFFFFF);
                btnApprove.setOnClickListener(v -> curateItem("approve", itemId));
                MaterialButton btnReject = UiHelpers.createActionButton(ctx, "Rejeitar", 0xFFDC2626, 0xFFFFFFFF);
                btnReject.setOnClickListener(v -> curateItem("reject", itemId));
                actions.addView(btnApprove);
                actions.addView(btnReject);
            } else {
                String id = item.optString("id", "");
                boolean active = item.optInt("active", item.optBoolean("is_active", true) ? 1 : 0) == 1
                        || "active".equalsIgnoreCase(item.optString("status", "active"));
                String endpointPrefix = currentTab == 0 ? "courses.php" : "jobs.php";

                MaterialButton btnToggle = UiHelpers.createActionButton(
                        ctx,
                        active ? "Desativar" : "Ativar",
                        active ? 0xFFD97706 : 0xFF00702A,
                        0xFFFFFFFF
                );
                btnToggle.setOnClickListener(v -> toggleItem(endpointPrefix, id));

                MaterialButton btnDel = UiHelpers.createActionButton(ctx, "Excluir", 0xFFDC2626, 0xFFFFFFFF);
                btnDel.setOnClickListener(v -> confirmDelete(endpointPrefix, id, title));

                actions.addView(btnToggle);
                actions.addView(btnDel);
            }

            body.addView(actions);
            card.addView(body);
            listContainer.addView(card);
        }

        if (shown == 0) {
            listContainer.addView(UiHelpers.createBodyText(ctx, "Nenhum registro encontrado.", true));
        }
    }

    private void curateItem(String action, String id) {
        try {
            JSONObject body = new JSONObject();
            body.put("id", id);
            swipeRefresh.setRefreshing(true);
            ApiClient.post("curation.php?action=" + action, body, sessionStore.getToken(), r -> {
                swipeRefresh.setRefreshing(false);
                UiHelpers.toast(requireContext(), r.ok ? "Atualizado com sucesso!" : r.errorMessage);
                loadTab();
            });
        } catch (Exception ignored) {}
    }

    private void toggleItem(String endpoint, String id) {
        try {
            JSONObject body = new JSONObject();
            body.put("id", id);
            swipeRefresh.setRefreshing(true);
            ApiClient.post(endpoint + "?action=toggle", body, sessionStore.getToken(), r -> {
                swipeRefresh.setRefreshing(false);
                UiHelpers.toast(requireContext(), r.ok ? "Status alterado!" : r.errorMessage);
                loadTab();
            });
        } catch (Exception ignored) {}
    }

    private void confirmDelete(String endpoint, String id, String title) {
        new MaterialAlertDialogBuilder(requireContext())
                .setTitle("Confirmar exclusão")
                .setMessage("Deseja excluir \"" + title + "\"?")
                .setNegativeButton("Cancelar", null)
                .setPositiveButton("Excluir", (d, w) -> {
                    try {
                        JSONObject body = new JSONObject();
                        body.put("id", id);
                        swipeRefresh.setRefreshing(true);
                        ApiClient.post(endpoint + "?action=delete", body, sessionStore.getToken(), r -> {
                            swipeRefresh.setRefreshing(false);
                            UiHelpers.toast(requireContext(), r.ok ? "Excluído!" : r.errorMessage);
                            loadTab();
                        });
                    } catch (Exception ignored) {}
                })
                .show();
    }
}
