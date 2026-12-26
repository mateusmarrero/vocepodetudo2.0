package com.vocepodetudo.admin;

import android.content.Intent;
import android.os.Bundle;

import androidx.appcompat.app.AppCompatActivity;
import androidx.appcompat.app.AppCompatDelegate;
import androidx.fragment.app.Fragment;

import com.google.android.material.appbar.MaterialToolbar;
import com.google.android.material.bottomnavigation.BottomNavigationView;
import com.google.android.material.dialog.MaterialAlertDialogBuilder;
import com.vocepodetudo.admin.data.ApiClient;
import com.vocepodetudo.admin.data.SecureSessionStore;
import com.vocepodetudo.admin.ui.CatalogFragment;
import com.vocepodetudo.admin.ui.CommunityFragment;
import com.vocepodetudo.admin.ui.DashboardFragment;
import com.vocepodetudo.admin.ui.MarketingFragment;
import com.vocepodetudo.admin.ui.SystemFragment;

public class MainActivity extends AppCompatActivity {

    private SecureSessionStore sessionStore;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        sessionStore = new SecureSessionStore(this);
        super.onCreate(savedInstanceState);

        if (sessionStore.getToken().isEmpty()) {
            startActivity(new Intent(this, LoginActivity.class));
            finish();
            return;
        }

        ApiClient.setOnUnauthorizedListener(() -> {
            if (isFinishing() || isDestroyed()) return;
            ApiClient.setOnUnauthorizedListener(null);
            sessionStore.clearSessionToken();
            Intent i = new Intent(this, LoginActivity.class);
            i.putExtra("logged_out", true);
            startActivity(i);
            finish();
        });

        setContentView(R.layout.activity_main);

        MaterialToolbar toolbar = findViewById(R.id.topAppBar);
        toolbar.setSubtitle(sessionStore.getFullName() + " • " + sessionStore.getRole().toUpperCase());

        findViewById(R.id.btnToggleTheme).setOnClickListener(v -> {
            boolean nextDark = !sessionStore.isDarkMode();
            sessionStore.setDarkMode(nextDark);
            AppCompatDelegate.setDefaultNightMode(
                    nextDark ? AppCompatDelegate.MODE_NIGHT_YES : AppCompatDelegate.MODE_NIGHT_NO
            );
        });

        findViewById(R.id.btnLogout).setOnClickListener(v -> {
            new MaterialAlertDialogBuilder(this)
                    .setTitle("Sair da Administração")
                    .setMessage("Deseja encerrar a sessão atual? Se marcou 'Lembrar', seu login e senha continuarão salvos com criptografia.")
                    .setNegativeButton("Cancelar", null)
                    .setPositiveButton("Sair", (d, w) -> {
                        sessionStore.clearSessionToken();
                        Intent i = new Intent(this, LoginActivity.class);
                        i.putExtra("logged_out", true);
                        startActivity(i);
                        finish();
                    })
                    .show();
        });

        BottomNavigationView bottomNav = findViewById(R.id.bottomNav);
        bottomNav.setOnItemSelectedListener(item -> {
            int id = item.getItemId();
            Fragment target;
            if (id == R.id.nav_catalog) {
                target = new CatalogFragment();
            } else if (id == R.id.nav_community) {
                target = new CommunityFragment();
            } else if (id == R.id.nav_marketing) {
                target = new MarketingFragment();
            } else if (id == R.id.nav_system) {
                target = new SystemFragment();
            } else {
                target = new DashboardFragment();
            }
            getSupportFragmentManager()
                    .beginTransaction()
                    .replace(R.id.fragmentContainer, target)
                    .commit();
            return true;
        });

        if (savedInstanceState == null) {
            bottomNav.setSelectedItemId(R.id.nav_dashboard);
        }
    }

    @Override
    protected void onDestroy() {
        ApiClient.setOnUnauthorizedListener(null);
        super.onDestroy();
    }
}
