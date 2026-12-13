"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
} from "react";
import { apiFetch, ensureCsrfCookie } from "@/lib/api";
import type { RoleName, User } from "@/types/api";

interface AuthContextValue {
  user: User | null;
  loading: boolean;
  error: string | null;
  refresh: () => Promise<void>;
  logout: () => Promise<void>;
  hasRole: (...roles: RoleName[]) => boolean;
}

const AuthContext = createContext<AuthContextValue | null>(null);

type MeResponse = { data: User } | User;

function unwrapUser(payload: MeResponse): User {
  return "data" in payload ? payload.data : payload;
}

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const refresh = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      await ensureCsrfCookie();
      const payload = await apiFetch<MeResponse>("/api/v1/me");
      setUser(unwrapUser(payload));
    } catch (err) {
      setUser(null);
      const status = (err as { status?: number }).status;
      if (status && status !== 401) {
        setError("Unable to load your session.");
      }
    } finally {
      setLoading(false);
    }
  }, []);

  const logout = useCallback(async () => {
    await ensureCsrfCookie();
    await apiFetch("/auth/logout", { method: "POST" });
    setUser(null);
  }, []);

  useEffect(() => {
    void refresh();
  }, [refresh]);

  const value = useMemo<AuthContextValue>(
    () => ({
      user,
      loading,
      error,
      refresh,
      logout,
      hasRole: (...roles) =>
        !!user?.roles?.some((role) => roles.includes(role)),
    }),
    [user, loading, error, refresh, logout],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error("useAuth must be used within AuthProvider");
  }
  return ctx;
}
