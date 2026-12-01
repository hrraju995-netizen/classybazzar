import { apiFetch, getToken, setToken } from "./client";

const USER_KEY = "classybazar-user";
const API_BASE_URL =
  process.env.NEXT_PUBLIC_API_URL || "https://api.classybazarbd.com/api";

export function getStoredUser() {
  if (typeof window === "undefined") return null;
  try {
    const raw = window.localStorage.getItem(USER_KEY);
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
}

export function setStoredUser(user) {
  if (typeof window === "undefined") return;
  try {
    if (user) {
      window.localStorage.setItem(USER_KEY, JSON.stringify(user));
    } else {
      window.localStorage.removeItem(USER_KEY);
    }
    window.dispatchEvent(new Event("classybazar-auth-change"));
  } catch {
    // Ignore storage errors
  }
}

export function isAuthenticated() {
  return Boolean(getToken());
}

/** Send a 6-digit OTP to an email address or Bangladeshi mobile number. */
export function sendOtp({ identifier, purpose = "register" }) {
  return apiFetch("/auth/send-otp", {
    method: "POST",
    body: { identifier, purpose },
  });
}

export async function register(payload) {
  const data = await apiFetch("/auth/register", {
    method: "POST",
    body: payload,
  });
  setToken(data.token);
  setStoredUser(data.user);
  return data.user;
}

/** `identifier` accepts either an email address or a phone number. */
export async function login(identifier, password) {
  const data = await apiFetch("/auth/login", {
    method: "POST",
    body: { email: identifier, password },
  });
  setToken(data.token);
  setStoredUser(data.user);
  return data.user;
}

/** Sign in or register using a Bangladeshi mobile phone number (+ OTP when enabled). */
export async function phoneLogin({ phone, name, password, otp_code } = {}) {
  const data = await apiFetch("/auth/phone", {
    method: "POST",
    body: { phone, name, password, otp_code },
  });
  setToken(data.token);
  setStoredUser(data.user);
  return data.user;
}

/** 1-Click redirect to Google OAuth 2.0 (no popup form). */
export function getGoogleRedirectUrl(mode = "login") {
  const base = API_BASE_URL.replace(/\/+$/, "");
  return `${base}/auth/google/redirect?mode=${encodeURIComponent(mode)}`;
}

/** Complete sign-in after Google OAuth callback returns a Sanctum token. */
export async function completeOAuthToken(token) {
  setToken(token);
  return me();
}

/** Verify a Google Identity Services (GIS) JWT credential if used. */
export async function googleLogin({ credential } = {}) {
  const data = await apiFetch("/auth/google", {
    method: "POST",
    body: { credential },
  });
  setToken(data.token);
  setStoredUser(data.user);
  return data.user;
}

export async function logout() {
  try {
    await apiFetch("/auth/logout", { method: "POST", auth: true });
  } catch {
    // Ignore network/token errors on logout
  } finally {
    setToken(null);
    setStoredUser(null);
  }
}

export async function me() {
  const data = await apiFetch("/auth/me", { auth: true, cache: "no-store" });
  setStoredUser(data.user);
  return data.user;
}

export async function updateProfile(payload) {
  const data = await apiFetch("/auth/profile", {
    method: "PATCH",
    body: payload,
    auth: true,
  });
  setStoredUser(data.user);
  return data.user;
}

export function changePassword(currentPassword, password, passwordConfirmation) {
  return apiFetch("/auth/change-password", {
    method: "POST",
    auth: true,
    body: {
      current_password: currentPassword,
      password,
      password_confirmation: passwordConfirmation,
    },
  });
}
