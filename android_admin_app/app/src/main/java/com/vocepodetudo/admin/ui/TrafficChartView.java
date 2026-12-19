package com.vocepodetudo.admin.ui;

import android.content.Context;
import android.graphics.Canvas;
import android.graphics.Paint;
import android.graphics.RectF;
import android.util.AttributeSet;
import android.view.View;

import java.util.ArrayList;
import java.util.List;

public class TrafficChartView extends View {
    private final List<String> labels = new ArrayList<>();
    private final List<Integer> views = new ArrayList<>();
    private final List<Integer> clicks = new ArrayList<>();

    private final Paint gridPaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Paint viewBarPaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Paint clickBarPaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Paint textPaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final RectF rect = new RectF();

    public TrafficChartView(Context context) {
        super(context);
        init();
    }

    public TrafficChartView(Context context, AttributeSet attrs) {
        super(context, attrs);
        init();
    }

    private void init() {
        float dp = getResources().getDisplayMetrics().density;
        float sp = getResources().getDisplayMetrics().scaledDensity;

        gridPaint.setColor(0x3394A3B8);
        gridPaint.setStrokeWidth(1f * dp);

        viewBarPaint.setColor(0xFF002776);
        clickBarPaint.setColor(0xFF009639);

        textPaint.setColor(0xFF64748B);
        textPaint.setTextSize(10f * sp);
        textPaint.setTextAlign(Paint.Align.CENTER);
    }

    public void setData(List<String> newLabels, List<Integer> newViews, List<Integer> newClicks) {
        labels.clear();
        views.clear();
        clicks.clear();
        if (newLabels != null) labels.addAll(newLabels);
        if (newViews != null) views.addAll(newViews);
        if (newClicks != null) clicks.addAll(newClicks);
        invalidate();
    }

    @Override
    protected void onDraw(Canvas canvas) {
        super.onDraw(canvas);
        int w = getWidth();
        int h = getHeight();
        if (w <= 0 || h <= 0 || views.isEmpty()) return;

        float dp = getResources().getDisplayMetrics().density;
        float padTop = 12f * dp;
        float padBottom = 26f * dp;
        float padSide = 8f * dp;
        float chartH = h - padTop - padBottom;
        if (chartH <= 0) return;

        int maxVal = 1;
        for (int v : views) if (v > maxVal) maxVal = v;
        for (int c : clicks) if (c > maxVal) maxVal = c;

        // 3 grid lines
        for (int i = 0; i <= 2; i++) {
            float y = padTop + (chartH * i / 2f);
            canvas.drawLine(padSide, y, w - padSide, y, gridPaint);
        }

        int count = views.size();
        float slotW = (w - 2f * padSide) / count;
        float barW = Math.max(4f * dp, Math.min(18f * dp, slotW * 0.34f));
        float radius = 4f * dp;
        int labelStep = Math.max(1, count / 6);

        for (int i = 0; i < count; i++) {
            float centerX = padSide + i * slotW + slotW / 2f;
            int v = views.get(i);
            int c = i < clicks.size() ? clicks.get(i) : 0;

            float vh = (v / (float) maxVal) * chartH;
            float ch = (c / (float) maxVal) * chartH;

            // Views bar
            rect.set(centerX - barW - 1f * dp, padTop + chartH - vh, centerX - 1f * dp, padTop + chartH);
            canvas.drawRoundRect(rect, radius, radius, viewBarPaint);

            // Clicks bar
            rect.set(centerX + 1f * dp, padTop + chartH - ch, centerX + barW + 1f * dp, padTop + chartH);
            canvas.drawRoundRect(rect, radius, radius, clickBarPaint);

            if (i % labelStep == 0 && i < labels.size()) {
                String lbl = labels.get(i);
                if (lbl.length() > 5) lbl = lbl.substring(lbl.length() - 5);
                canvas.drawText(lbl, centerX, h - 6f * dp, textPaint);
            }
        }
    }
}
