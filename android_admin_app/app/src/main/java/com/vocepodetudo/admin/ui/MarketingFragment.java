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
import com.google.android.material.materialswitch.MaterialSwitch;
import com.google.android.material.textfield.TextInputEditText;
import com.google.android.material.textfield.TextInputLayout;
import com.vocepodetudo.admin.data.ApiClient;
import com.vocepodetudo.admin.data.SecureSessionStore;

import org.json.JSONArray;
import org.json.JSONObject;

public class MarketingFragment extends Fragment {

    private SwipeRefreshLayout swipeRefresh;
    private LinearLayout containerBox;
    private SecureSessionStore sessionStore;
    private int currentTab = 0; // 0=Push, 1=Newsletter, 2=Aviso Global

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container, @Nullable Bundle savedInstanceState) {
        Context ctx = requireContext();
        sessionStore = new SecureSessionStore(ctx);

        LinearLayout root = new LinearLayout(ctx);
        root.setOrientation(LinearLayout.VERTICAL);
        int pad = UiHelpers.dp(ctx, 16);
        root.setPadding(pad, pad, pad, 0);

        root.addView(UiHelpers.createChipGroup(ctx, new String[]{"Push", "Newsletter", "Aviso Global"}, 0, idx -> {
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
            ApiClient.get("push.php?t=" + System.currentTimeMillis(), token, r -> renderPush(r));
        } else if (currentTab == 1) {
            ApiClient.get("newsletter.php?t=" + System.currentTimeMillis(), token, r -> renderNewsletter(r));
        } else {
            ApiClient.get("announcement.php?t=" + System.currentTimeMillis(), token, r -> renderAnnouncement(r));
        }
    }

    private void renderPush(ApiClient.ApiResult res) {
        if (!isAdded()) return;
        Context ctx = requireContext();
        swipeRefresh.setRefreshing(false);
        containerBox.removeAllViews();

        int subs = res.json != null ? res.json.optInt("subscribers_count", res.json.optInt("count", 0)) : 0;
        containerBox.addView(UiHelpers.createKpiRow(ctx, "Inscritos Push", String.valueOf(subs), "Canal", "Web Push"));

        MaterialCardView card = UiHelpers.createCard(ctx);
        LinearLayout body = UiHelpers.createCardBody(ctx);
        TextView title = new TextView(ctx);
        title.setText("Enviar Notificação Push");
        title.setTextSize(16f);
        title.setTypeface(null, Typeface.BOLD);
        body.addView(title);

        TextInputEditText etTitle = addInput(ctx, body, "Título da notificação");
        TextInputEditText etBody = addInput(ctx, body, "Mensagem");
        TextInputEditText etUrl = addInput(ctx, body, "URL de destino (ex.: https://vocepodetudo.com/)");

        MaterialButton btnSend = UiHelpers.createActionButton(ctx, "Disparar Push Agora", 0xFF002776, 0xFFFFFFFF);
        btnSend.setOnClickListener(v -> {
            try {
                JSONObject payload = new JSONObject();
                payload.put("title", textOf(etTitle));
                payload.put("body", textOf(etBody));
                payload.put("url", textOf(etUrl).isEmpty() ? "https://vocepodetudo.com/" : textOf(etUrl));
                swipeRefresh.setRefreshing(true);
                ApiClient.post("push.php?action=send", payload, sessionStore.getToken(), r -> {
                    swipeRefresh.setRefreshing(false);
                    UiHelpers.toast(ctx, r.ok ? "Push enviado!" : r.errorMessage);
                });
            } catch (Exception ignored) {}
        });
        body.addView(btnSend);
        card.addView(body);
        containerBox.addView(card);
    }

    private void renderNewsletter(ApiClient.ApiResult res) {
        if (!isAdded()) return;
        Context ctx = requireContext();
        swipeRefresh.setRefreshing(false);
        containerBox.removeAllViews();

        JSONArray arr = res.jsonArray != null ? res.jsonArray : (res.json != null ? res.json.optJSONArray("subscribers") : null);
        int total = arr != null ? arr.length() : (res.json != null ? res.json.optInt("total", 0) : 0);
        containerBox.addView(UiHelpers.createKpiRow(ctx, "Inscritos Newsletter", String.valueOf(total), "Status", "Ativo"));

        MaterialCardView card = UiHelpers.createCard(ctx);
        LinearLayout body = UiHelpers.createCardBody(ctx);
        TextView title = new TextView(ctx);
        title.setText("Enviar Comunicado por E-mail");
        title.setTextSize(16f);
        title.setTypeface(null, Typeface.BOLD);
        body.addView(title);

        TextInputEditText etSubject = addInput(ctx, body, "Assunto do e-mail");
        TextInputEditText etMsg = addInput(ctx, body, "Conteúdo da mensagem");
        MaterialButton btnSend = UiHelpers.createActionButton(ctx, "Enviar Broadcast", 0xFF00702A, 0xFFFFFFFF);
        btnSend.setOnClickListener(v -> {
            try {
                JSONObject payload = new JSONObject();
                payload.put("subject", textOf(etSubject));
                payload.put("message", textOf(etMsg));
                swipeRefresh.setRefreshing(true);
                ApiClient.post("newsletter.php?action=broadcast", payload, sessionStore.getToken(), r -> {
                    swipeRefresh.setRefreshing(false);
                    UiHelpers.toast(ctx, r.ok ? "Newsletter enviada!" : r.errorMessage);
                });
            } catch (Exception ignored) {}
        });
        body.addView(btnSend);
        card.addView(body);
        containerBox.addView(card);
    }

    private void renderAnnouncement(ApiClient.ApiResult res) {
        if (!isAdded()) return;
        Context ctx = requireContext();
        swipeRefresh.setRefreshing(false);
        containerBox.removeAllViews();

        JSONObject ann = res.json != null ? res.json : new JSONObject();
        MaterialCardView card = UiHelpers.createCard(ctx);
        LinearLayout body = UiHelpers.createCardBody(ctx);
        TextView title = new TextView(ctx);
        title.setText("Aviso Global no Topo do Portal");
        title.setTextSize(16f);
        title.setTypeface(null, Typeface.BOLD);
        body.addView(title);

        MaterialSwitch swActive = new MaterialSwitch(ctx);
        swActive.setText("Exibir aviso global no site");
        swActive.setChecked(ann.optBoolean("active", false));
        body.addView(swActive);

        TextInputEditText etMsg = addInput(ctx, body, "Texto do aviso");
        etMsg.setText(ann.optString("message", ann.optString("text", "")));
        TextInputEditText etLink = addInput(ctx, body, "Link opcional");
        etLink.setText(ann.optString("link", ""));

        MaterialButton btnSave = UiHelpers.createActionButton(ctx, "Salvar Aviso Global", 0xFF002776, 0xFFFFFFFF);
        btnSave.setOnClickListener(v -> {
            try {
                JSONObject payload = new JSONObject();
                payload.put("active", swActive.isChecked());
                payload.put("message", textOf(etMsg));
                payload.put("text", textOf(etMsg));
                payload.put("link", textOf(etLink));
                swipeRefresh.setRefreshing(true);
                ApiClient.post("announcement.php", payload, sessionStore.getToken(), r -> {
                    swipeRefresh.setRefreshing(false);
                    UiHelpers.toast(ctx, r.ok ? "Aviso atualizado!" : r.errorMessage);
                });
            } catch (Exception ignored) {}
        });
        body.addView(btnSave);
        card.addView(body);
        containerBox.addView(card);
    }

    private TextInputEditText addInput(Context ctx, LinearLayout parent, String hint) {
        TextInputLayout til = new TextInputLayout(ctx);
        til.setHint(hint);
        til.setBoxBackgroundMode(TextInputLayout.BOX_BACKGROUND_OUTLINE);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT);
        lp.topMargin = UiHelpers.dp(ctx, 10);
        lp.bottomMargin = UiHelpers.dp(ctx, 6);
        til.setLayoutParams(lp);
        TextInputEditText et = new TextInputEditText(ctx);
        til.addView(et);
        parent.addView(til);
        return et;
    }

    private String textOf(TextInputEditText et) {
        return et.getText() != null ? et.getText().toString().trim() : "";
    }
}
