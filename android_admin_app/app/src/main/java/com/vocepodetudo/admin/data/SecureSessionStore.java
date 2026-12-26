package com.vocepodetudo.admin.data;

import android.content.Context;
import android.content.SharedPreferences;

import androidx.security.crypto.EncryptedSharedPreferences;
import androidx.security.crypto.MasterKey;

public class SecureSessionStore {
    private static final String PREF_NAME = "vpt_admin_secure_prefs";
    private static final String KEY_TOKEN = "jwt_token";
    private static final String KEY_USERNAME = "username";
    private static final String KEY_FULL_NAME = "full_name";
    private static final String KEY_ROLE = "role";
    private static final String KEY_PERMISSIONS = "permissions";
    private static final String KEY_REMEMBER = "remember_credentials";
    private static final String KEY_SAVED_USER = "saved_username";
    private static final String KEY_SAVED_PASS = "saved_password";
    private static final String KEY_DARK_MODE = "dark_mode";

    private final SharedPreferences prefs;
    private final boolean encrypted;

    public SecureSessionStore(Context context) {
        SharedPreferences p;
        boolean isEnc = false;
        try {
            MasterKey masterKey = new MasterKey.Builder(context.getApplicationContext())
                    .setKeyScheme(MasterKey.KeyScheme.AES256_GCM)
                    .build();
            p = EncryptedSharedPreferences.create(
                    context.getApplicationContext(),
                    PREF_NAME,
                    masterKey,
                    EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
                    EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
            );
            isEnc = true;
            // Clear any legacy plaintext password fallback if it existed
            context.getApplicationContext()
                    .getSharedPreferences(PREF_NAME + "_fb", Context.MODE_PRIVATE)
                    .edit()
                    .remove(KEY_SAVED_PASS)
                    .remove(KEY_TOKEN)
                    .apply();
        } catch (Exception e) {
            p = context.getApplicationContext().getSharedPreferences(PREF_NAME + "_fb", Context.MODE_PRIVATE);
            // Fail closed: never keep plaintext passwords in unencrypted fallback storage
            p.edit().remove(KEY_SAVED_PASS).apply();
        }
        this.prefs = p;
        this.encrypted = isEnc;
    }

    public void saveSession(String token, String username, String fullName, String role, String permissionsJson) {
        prefs.edit()
                .putString(KEY_TOKEN, token)
                .putString(KEY_USERNAME, username)
                .putString(KEY_FULL_NAME, fullName)
                .putString(KEY_ROLE, role)
                .putString(KEY_PERMISSIONS, permissionsJson)
                .apply();
    }

    public void saveCredentials(boolean remember, String username, String password) {
        SharedPreferences.Editor ed = prefs.edit().putBoolean(KEY_REMEMBER, remember);
        if (remember) {
            ed.putString(KEY_SAVED_USER, username);
            // Only persist password when hardware/Keystore encryption is active
            if (encrypted) {
                ed.putString(KEY_SAVED_PASS, password);
            } else {
                ed.remove(KEY_SAVED_PASS);
            }
        } else {
            ed.remove(KEY_SAVED_USER);
            ed.remove(KEY_SAVED_PASS);
        }
        ed.apply();
    }

    public void clearSessionToken() {
        prefs.edit()
                .remove(KEY_TOKEN)
                .remove(KEY_USERNAME)
                .remove(KEY_FULL_NAME)
                .remove(KEY_ROLE)
                .remove(KEY_PERMISSIONS)
                .apply();
    }

    public String getToken() { return prefs.getString(KEY_TOKEN, ""); }
    public String getUsername() { return prefs.getString(KEY_USERNAME, ""); }
    public String getFullName() { return prefs.getString(KEY_FULL_NAME, "Administrador"); }
    public String getRole() { return prefs.getString(KEY_ROLE, "admin"); }
    public String getPermissionsJson() { return prefs.getString(KEY_PERMISSIONS, "{}"); }

    public boolean isRememberEnabled() { return prefs.getBoolean(KEY_REMEMBER, false); }
    public String getSavedUsername() { return prefs.getString(KEY_SAVED_USER, ""); }
    public String getSavedPassword() { return encrypted ? prefs.getString(KEY_SAVED_PASS, "") : ""; }
    public boolean isEncryptedStorage() { return encrypted; }

    public boolean isDarkMode() { return prefs.getBoolean(KEY_DARK_MODE, false); }
    public void setDarkMode(boolean dark) { prefs.edit().putBoolean(KEY_DARK_MODE, dark).apply(); }
}
