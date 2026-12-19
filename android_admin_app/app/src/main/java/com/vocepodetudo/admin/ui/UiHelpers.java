package com.vocepodetudo.admin.ui;

import android.content.Context;
import android.graphics.Typeface;
import android.view.Gravity;
import android.view.View;
import android.widget.LinearLayout;
import android.widget.TextView;
import android.widget.Toast;

import com.google.android.material.button.MaterialButton;
import com.google.android.material.card.MaterialCardView;
import com.google.android.material.chip.Chip;
import com.google.android.material.chip.ChipGroup;

public class UiHelpers {

    public static int dp(Context ctx, int value) {
        return Math.round(value * ctx.getResources().getDisplayMetrics().density);
    }

    public static MaterialCardView createCard(Context ctx) {
        MaterialCardView card = new MaterialCardView(ctx);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT,
                LinearLayout.LayoutParams.WRAP_CONTENT
        );
        lp.bottomMargin = dp(ctx, 12);
        card.setLayoutParams(lp);
        card.setRadius(dp(ctx, 20));
        card.setCardElevation(dp(ctx, 1));
        card.setStrokeWidth(dp(ctx, 1));
        card.setStrokeColor(0x2264748B);
        return card;
    }

    public static LinearLayout createCardBody(Context ctx) {
        LinearLayout box = new LinearLayout(ctx);
        box.setOrientation(LinearLayout.VERTICAL);
        int p = dp(ctx, 16);
        box.setPadding(p, p, p, p);
        return box;
    }

    public static TextView createSectionTitle(Context ctx, String text) {
        TextView tv = new TextView(ctx);
        tv.setText(text);
        tv.setTextSize(16f);
        tv.setTypeface(null, Typeface.BOLD);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT,
                LinearLayout.LayoutParams.WRAP_CONTENT
        );
        lp.topMargin = dp(ctx, 8);
        lp.bottomMargin = dp(ctx, 8);
        tv.setLayoutParams(lp);
        return tv;
    }

    public static TextView createBodyText(Context ctx, String text, boolean muted) {
        TextView tv = new TextView(ctx);
        tv.setText(text);
        tv.setTextSize(muted ? 12.5f : 14f);
        if (muted) tv.setAlpha(0.72f);
        return tv;
    }

    public static TextView createBadge(Context ctx, String text, int bgColor, int textColor) {
        TextView tv = new TextView(ctx);
        tv.setText(text);
        tv.setTextSize(11f);
        tv.setTypeface(null, Typeface.BOLD);
        tv.setTextColor(textColor);
        tv.setBackgroundColor(bgColor);
        tv.setPadding(dp(ctx, 8), dp(ctx, 3), dp(ctx, 8), dp(ctx, 3));
        return tv;
    }

    public static MaterialButton createActionButton(Context ctx, String text, int bgColor, int textColor) {
        MaterialButton btn = new MaterialButton(ctx);
        btn.setText(text);
        btn.setTextSize(12f);
        btn.setAllCaps(false);
        btn.setCornerRadius(dp(ctx, 12));
        btn.setBackgroundColor(bgColor);
        btn.setTextColor(textColor);
        btn.setMinHeight(dp(ctx, 42));
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.WRAP_CONTENT,
                LinearLayout.LayoutParams.WRAP_CONTENT
        );
        lp.setMarginEnd(dp(ctx, 8));
        btn.setLayoutParams(lp);
        return btn;
    }

    public static ChipGroup createChipGroup(Context ctx, String[] labels, int defaultIndex, OnChipSelected listener) {
        ChipGroup group = new ChipGroup(ctx);
        group.setSingleSelection(true);
        group.setSelectionRequired(true);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT,
                LinearLayout.LayoutParams.WRAP_CONTENT
        );
        lp.bottomMargin = dp(ctx, 12);
        group.setLayoutParams(lp);

        for (int i = 0; i < labels.length; i++) {
            final int idx = i;
            Chip chip = new Chip(ctx);
            chip.setId(View.generateViewId());
            chip.setText(labels[i]);
            chip.setCheckable(true);
            chip.setChecked(i == defaultIndex);
            chip.setOnClickListener(v -> listener.onSelected(idx));
            group.addView(chip);
        }
        return group;
    }

    public static LinearLayout createKpiRow(Context ctx, String label1, String val1, String label2, String val2) {
        LinearLayout row = new LinearLayout(ctx);
        row.setOrientation(LinearLayout.HORIZONTAL);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT,
                LinearLayout.LayoutParams.WRAP_CONTENT
        );
        lp.bottomMargin = dp(ctx, 10);
        row.setLayoutParams(lp);

        row.addView(createKpiTile(ctx, label1, val1, dp(ctx, 5), 0));
        row.addView(createKpiTile(ctx, label2, val2, 0, dp(ctx, 5)));
        return row;
    }

    private static MaterialCardView createKpiTile(Context ctx, String label, String val, int marginEnd, int marginStart) {
        MaterialCardView card = new MaterialCardView(ctx);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f);
        lp.setMarginEnd(marginEnd);
        lp.setMarginStart(marginStart);
        card.setLayoutParams(lp);
        card.setRadius(dp(ctx, 18));
        card.setCardElevation(dp(ctx, 1));
        card.setStrokeWidth(dp(ctx, 1));
        card.setStrokeColor(0x2264748B);

        LinearLayout inner = createCardBody(ctx);
        inner.setGravity(Gravity.START);
        TextView tvVal = new TextView(ctx);
        tvVal.setText(val);
        tvVal.setTextSize(22f);
        tvVal.setTypeface(null, Typeface.BOLD);
        tvVal.setTextColor(0xFF002776);

        TextView tvLbl = createBodyText(ctx, label, true);
        inner.addView(tvVal);
        inner.addView(tvLbl);
        card.addView(inner);
        return card;
    }

    public static void toast(Context ctx, String msg) {
        if (ctx != null) Toast.makeText(ctx, msg, Toast.LENGTH_SHORT).show();
    }

    public interface OnChipSelected {
        void onSelected(int index);
    }
}
