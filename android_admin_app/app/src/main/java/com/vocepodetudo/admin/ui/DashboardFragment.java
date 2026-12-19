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

import com.google.android.material.card.MaterialCardView;
import com.vocepodetudo.admin.data.ApiClient;
import com.vocepodetudo.admin.data.SecureSessionStore;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;

public class DashboardFragment extends Fragment {

    private SwipeRefreshLayout swipeRefresh;
    private LinearLayout contentBox;
    private SecureSessionStore sessionStore;
    private JSONObject cachedStats;
    private String currentPeriod = "7d";

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container, @Nullable Bundle savedInstanceState) {
        Context ctx = requireContext();
        sessionStore = new SecureSessionStore(ctx);

        swipeRefresh = new SwipeRefreshLayout(ctx);
        ScrollView scroll = new ScrollView(ctx);
        contentBox = new LinearLayout(ctx);
        contentBox.setOrientation(LinearLayout.VERTICAL);
        int pad = UiHelpers.dp(ctx, 16);
        contentBox.setPadding(pad, pad, pad, UiHelpers.dp(ctx, 24));
        scroll.addView(contentBox);
        swipeRefresh.addView(scroll);

        swipeRefresh.setOnRefreshListener(this::loadStats);
        loadStats();
        return swipeRefresh;
    }

    private void loadStats() {
        swipeRefresh.setRefreshing(true);
        ApiClient.get("analytics.php?action=stats&t=" + System.currentTimeMillis(), sessionStore.getToken(), res -> {
            if (!isAdded()) return;
            swipeRefresh.setRefreshing(false);
            if (res.ok && res.json != null) {
                cachedStats = res.json;
                renderStats();
            } else {
                contentBox.removeAllViews();
                contentBox.addView(UiHelpers.createBodyText(requireContext(), "Erro ao carregar analytics: " + res.errorMessage, false));
            }
        });
    }

    private void renderStats() {
        if (!isAdded() || cachedStats == null) return;
        Context ctx = requireContext();
        contentBox.removeAllViews();

        JSONObject summary = cachedStats.optJSONObject("summary");
        if (summary == null) summary = new JSONObject();

        String totalViews = String.valueOf(summary.optInt("total_views", summary.optInt("views", 0)));
        String totalClicks = String.valueOf(summary.optInt("total_clicks", summary.optInt("clicks", 0)));
        String todayViews = String.valueOf(summary.optInt("today_views", 0));
        String todayClicks = String.valueOf(summary.optInt("today_clicks", 0));

        contentBox.addView(UiHelpers.createSectionTitle(ctx, "Métricas em Tempo Real"));
        contentBox.addView(UiHelpers.createKpiRow(ctx, "Visualizações Totais", totalViews, "Cliques em Cursos", totalClicks));
        contentBox.addView(UiHelpers.createKpiRow(ctx, "Visitas Hoje", todayViews, "Cliques Hoje", todayClicks));

        // Dispositivos
        JSONObject dev = cachedStats.optJSONObject("device_summary");
        if (dev != null) {
            MaterialCardView devCard = UiHelpers.createCard(ctx);
            LinearLayout devBody = UiHelpers.createCardBody(ctx);
            TextView dt = new TextView(ctx);
            dt.setText("Dispositivos dos Visitantes");
            dt.setTypeface(null, Typeface.BOLD);
            dt.setTextSize(14f);
            devBody.addView(dt);
            devBody.addView(UiHelpers.createBodyText(ctx,
                    "Mobile: " + dev.optInt("mobile_percent", 0) + "%  •  Desktop: " + dev.optInt("desktop_percent", 0) + "%  (Total: " + dev.optInt("total", 0) + ")",
                    true));
            devCard.addView(devBody);
            contentBox.addView(devCard);
        }

        // Gráfico Nativo de Tráfego
        contentBox.addView(UiHelpers.createSectionTitle(ctx, "Tendência de Tráfego (Azul = Visitas • Verde = Cliques)"));
        int defIdx = "24h".equals(currentPeriod) ? 0 : ("30d".equals(currentPeriod) ? 2 : 1);
        contentBox.addView(UiHelpers.createChipGroup(ctx, new String[]{"24 Horas", "7 Dias", "30 Dias"}, defIdx, idx -> {
            currentPeriod = idx == 0 ? "24h" : (idx == 2 ? "30d" : "7d");
            renderStats();
        }));

        MaterialCardView chartCard = UiHelpers.createCard(ctx);
        LinearLayout chartBody = UiHelpers.createCardBody(ctx);
        TrafficChartView chart = new TrafficChartView(ctx);
        chart.setLayoutParams(new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, UiHelpers.dp(ctx, 180)));

        JSONObject seriesRoot = cachedStats.optJSONObject("traffic_series");
        JSONObject periodObj = seriesRoot != null ? seriesRoot.optJSONObject(currentPeriod) : null;
        if (periodObj != null) {
            chart.setData(
                    toStringList(periodObj.optJSONArray("labels")),
                    toIntList(periodObj.optJSONArray("views")),
                    toIntList(periodObj.optJSONArray("clicks"))
            );
        }
        chartBody.addView(chart);
        chartCard.addView(chartBody);
        contentBox.addView(chartCard);

        // Top Cursos
        renderKeyValueCard("Top Cursos Mais Acessados", cachedStats.optJSONArray("top_courses"), "title", "clicks", "cliques");
        // Top Estados
        renderKeyValueCard("Principais Estados (Brasil)", cachedStats.optJSONArray("locations_brazil_states"), "name", "count", "acessos");
        // Fontes de Tráfego
        renderKeyValueCard("Origens de Tráfego", cachedStats.optJSONArray("traffic_sources"), "source", "count", "visitas");

        String updated = cachedStats.optString("last_updated", "");
        if (!updated.isEmpty()) {
            contentBox.addView(UiHelpers.createBodyText(ctx, "Atualizado em: " + updated, true));
        }
    }

    private void renderKeyValueCard(String title, JSONArray arr, String nameKey, String countKey, String unit) {
        if (arr == null || arr.length() == 0) return;
        Context ctx = requireContext();
        MaterialCardView card = UiHelpers.createCard(ctx);
        LinearLayout body = UiHelpers.createCardBody(ctx);
        TextView tvTitle = new TextView(ctx);
        tvTitle.setText(title);
        tvTitle.setTextSize(14f);
        tvTitle.setTypeface(null, Typeface.BOLD);
        body.addView(tvTitle);

        int limit = Math.min(6, arr.length());
        for (int i = 0; i < limit; i++) {
            JSONObject item = arr.optJSONObject(i);
            if (item == null) continue;
            String label = item.optString(nameKey, item.optString("label", item.optString("id", "Item")));
            int count = item.optInt(countKey, item.optInt("views", item.optInt("total", 0)));
            TextView row = UiHelpers.createBodyText(ctx, (i + 1) + ". " + label + " — " + count + " " + unit, false);
            row.setPadding(0, UiHelpers.dp(ctx, 4), 0, 0);
            body.addView(row);
        }
        card.addView(body);
        contentBox.addView(card);
    }

    private List<String> toStringList(JSONArray arr) {
        List<String> list = new ArrayList<>();
        if (arr != null) for (int i = 0; i < arr.length(); i++) list.add(arr.optString(i, ""));
        return list;
    }

    private List<Integer> toIntList(JSONArray arr) {
        List<Integer> list = new ArrayList<>();
        if (arr != null) for (int i = 0; i < arr.length(); i++) list.add(arr.optInt(i, 0));
        return list;
    }
}
