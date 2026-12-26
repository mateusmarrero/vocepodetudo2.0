package com.vocepodetudo.admin;

import android.content.Intent;
import android.os.Bundle;
import android.view.View;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;
import androidx.appcompat.app.AppCompatDelegate;

import com.google.android.material.button.MaterialButton;
import com.google.android.material.checkbox.MaterialCheckBox;
import com.google.android.material.progressindicator.LinearProgressIndicator;
import com.google.android.material.textfield.TextInputEditText;
import com.google.android.material.textfield.TextInputLayout;
import com.vocepodetudo.admin.data.ApiClient;
import com.vocepodetudo.admin.data.SecureSessionStore;

import org.json.JSONObject;

public class LoginActivity extends AppCompatActivity {

    private SecureSessionStore sessionStore;
    private TextInputEditText etUsername;
    private TextInputEditText etPassword;
    private TextInputEditText etTotp;
    private TextInputLayout tilTotp;
    private TextInputEditText etCaptcha;
    private TextInputLayout tilCaptcha;
    private MaterialButton btnRefreshCaptcha;
    private String captchaToken = "";
    private MaterialCheckBox cbRemember;
    private MaterialButton btnLogin;
    private LinearProgressIndicator progress;
    private TextView tvError;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        sessionStore = new SecureSessionStore(this);
        AppCompatDelegate.setDefaultNightMode(
                sessionStore.isDarkMode() ? AppCompatDelegate.MODE_NIGHT_YES : AppCompatDelegate.MODE_NIGHT_NO
        );
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_login);

        etUsername = findViewById(R.id.etUsername);
        etPassword = findViewById(R.id.etPassword);
        etTotp = findViewById(R.id.etTotp);
        tilTotp = findViewById(R.id.tilTotp);
        etCaptcha = findViewById(R.id.etCaptcha);
        tilCaptcha = findViewById(R.id.tilCaptcha);
        btnRefreshCaptcha = findViewById(R.id.btnRefreshCaptcha);
        cbRemember = findViewById(R.id.cbRemember);
        btnLogin = findViewById(R.id.btnLogin);
        progress = findViewById(R.id.loginProgress);
        tvError = findViewById(R.id.tvLoginError);

        // Preenche credenciais salvas com segurança (campo de senha permite visualizar via ícone de olho)
        if (sessionStore.isRememberEnabled()) {
            cbRemember.setChecked(true);
            etUsername.setText(sessionStore.getSavedUsername());
            etPassword.setText(sessionStore.getSavedPassword());
        }

        btnLogin.setOnClickListener(v -> performLogin());
        if (btnRefreshCaptcha != null) {
            btnRefreshCaptcha.setOnClickListener(v -> loadChallenge());
        }
        loadChallenge();

        // Se já existe token JWT válido salvo, valida em segundo plano e entra direto
        String existingToken = sessionStore.getToken();
        if (!existingToken.isEmpty() && !getIntent().getBooleanExtra("logged_out", false)) {
            setLoading(true);
            ApiClient.get("auth.php?action=verify", existingToken, res -> {
                setLoading(false);
                if (res.ok && res.json != null && res.json.optBoolean("valid", false)) {
                    sessionStore.saveSession(
                            existingToken,
                            res.json.optString("username", sessionStore.getUsername()),
                            res.json.optString("full_name", sessionStore.getFullName()),
                            res.json.optString("role", sessionStore.getRole()),
                            res.json.optJSONObject("permissions") != null
                                    ? res.json.optJSONObject("permissions").toString()
                                    : sessionStore.getPermissionsJson()
                    );
                    openMain();
                } else {
                    sessionStore.clearSessionToken();
                }
            });
        }
    }

    private void loadChallenge() {
        captchaToken = "";
        if (etCaptcha != null) etCaptcha.setText("");
        if (tilCaptcha != null) tilCaptcha.setHint("Carregando verificação...");
        ApiClient.get("auth.php?action=challenge", null, res -> {
            if (res.ok && res.json != null && res.json.optBoolean("success", false)) {
                captchaToken = res.json.optString("challenge_token", "");
                String question = res.json.optString("question", "Responda a verificação");
                if (tilCaptcha != null) tilCaptcha.setHint(question);
            } else {
                if (tilCaptcha != null) tilCaptcha.setHint("Toque em ↻ para carregar verificação");
            }
        });
    }

    private void performLogin() {
        tvError.setVisibility(View.GONE);
        String user = etUsername.getText() != null ? etUsername.getText().toString().trim() : "";
        String pass = etPassword.getText() != null ? etPassword.getText().toString() : "";
        String totp = etTotp.getText() != null ? etTotp.getText().toString().trim() : "";
        String captchaAns = etCaptcha != null && etCaptcha.getText() != null
                ? etCaptcha.getText().toString().trim()
                : "";

        if (user.isEmpty()) {
            user = "admin";
            etUsername.setText(user);
        }
        if (pass.isEmpty()) {
            showError("Informe a senha de acesso.");
            return;
        }
        if (captchaToken.isEmpty()) {
            loadChallenge();
            showError("Aguarde o carregamento da verificação de segurança e tente novamente.");
            return;
        }
        if (captchaAns.isEmpty()) {
            showError("Responda a verificação de segurança antes de entrar.");
            if (etCaptcha != null) etCaptcha.requestFocus();
            return;
        }

        setLoading(true);
        try {
            JSONObject body = new JSONObject();
            body.put("username", user);
            body.put("password", pass);
            body.put("captcha_token", captchaToken);
            body.put("captcha_answer", captchaAns);
            if (!totp.isEmpty()) {
                body.put("totp_code", totp);
            }

            final String finalUser = user;
            ApiClient.post("auth.php?action=login", body, null, res -> {
                setLoading(false);
                if (res.json != null && res.json.optBoolean("requires_2fa", false)) {
                    tilTotp.setVisibility(View.VISIBLE);
                    etTotp.requestFocus();
                    showError("Digite o código 2FA (6 dígitos) do seu autenticador.");
                    return;
                }

                if (res.ok && res.json != null && res.json.optBoolean("success", false)) {
                    String token = res.json.optString("token", "");
                    String username = res.json.optString("username", finalUser);
                    String fullName = res.json.optString("full_name", username);
                    String role = res.json.optString("role", "admin");
                    JSONObject permsObj = res.json.optJSONObject("permissions");
                    String perms = permsObj != null ? permsObj.toString() : "{}";

                    sessionStore.saveSession(token, username, fullName, role, perms);
                    sessionStore.saveCredentials(cbRemember.isChecked(), finalUser, pass);
                    openMain();
                } else {
                    String msg = res.errorMessage != null && !res.errorMessage.isEmpty()
                            ? res.errorMessage
                            : "Usuário ou senha incorretos.";
                    showError(msg);
                    if (res.json != null && res.json.optBoolean("refresh_captcha", false)) {
                        loadChallenge();
                    }
                }
            });
        } catch (Exception e) {
            setLoading(false);
            showError("Erro ao preparar login: " + e.getMessage());
        }
    }

    private void setLoading(boolean loading) {
        btnLogin.setEnabled(!loading);
        progress.setVisibility(loading ? View.VISIBLE : View.GONE);
    }

    private void showError(String msg) {
        tvError.setText(msg);
        tvError.setVisibility(View.VISIBLE);
    }

    private void openMain() {
        Intent intent = new Intent(this, MainActivity.class);
        startActivity(intent);
        finish();
    }
}
