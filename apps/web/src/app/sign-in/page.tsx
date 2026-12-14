"use client";

import { useRouter } from "next/navigation";
import { useEffect } from "react";
import { useAuth } from "@/components/auth-provider";
import { Button } from "@/components/ui/button";
import { apiUrl, microsoftLoginUrl } from "@/lib/api";

const allowLocalLogin =
  process.env.NEXT_PUBLIC_ALLOW_LOCAL_LOGIN === "true";

export default function SignInPage() {
  const { user, loading, error, refresh } = useAuth();
  const router = useRouter();

  useEffect(() => {
    if (!loading && user) {
      router.replace("/dashboard");
    }
  }, [loading, user, router]);

  return (
    <div className="grid min-h-screen bg-background lg:grid-cols-[42%_1fr]">
      <aside className="relative hidden overflow-hidden bg-sidebar text-sidebar-foreground lg:flex lg:flex-col lg:justify-between lg:p-10">
        <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(20,184,166,0.35),transparent_45%),radial-gradient(circle_at_80%_80%,rgba(234,88,12,0.18),transparent_40%)]" />
        <div className="relative">
          <div className="flex h-10 w-10 items-center justify-center rounded-md bg-sidebar-accent text-sm font-extrabold text-white">
            TMS
          </div>
          <h1 className="mt-10 max-w-sm text-3xl font-bold leading-tight tracking-tight">
            Plan the week and track progress.
          </h1>
          <p className="mt-4 max-w-sm text-sm leading-relaxed text-sidebar-foreground/70">
            Connect daily work to department goals, share evidence and review results.
          </p>
        </div>
        <p className="relative text-xs text-sidebar-foreground/45">
          Sign in with your organisation’s Microsoft account.
        </p>
      </aside>

      <div className="relative flex items-center justify-center px-4 py-10">
        <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top,_rgba(13,148,136,0.12),_transparent_55%)] lg:hidden" />
        <div className="surface-card relative w-full max-w-md p-8">
          <div className="mb-8 space-y-2 text-center lg:text-left">
            <p className="section-label text-primary">TMS</p>
            <h2 className="text-2xl font-bold tracking-tight">Welcome back</h2>
            <p className="text-sm text-muted-foreground">
              Continue to your goals, tasks and programme readiness.
            </p>
          </div>

          <Button
            size="lg"
            variant="accent"
            className="w-full"
            onClick={() => {
              window.location.href = microsoftLoginUrl();
            }}
          >
            Sign in with Microsoft
          </Button>

          {error && <p role="alert" className="mt-4 text-sm text-destructive">{error} <button onClick={refresh} className="underline">Retry</button></p>}
          {allowLocalLogin && (
            <div className="mt-6 space-y-3 border-t border-border pt-5">
              <p className="text-center text-xs font-medium text-muted-foreground">
                Local development only
              </p>
              <div className="grid grid-cols-2 gap-2">
                {(["admin", "hod", "staff", "finance"] as const).map((role) => (
                  <Button
                    key={role}
                    variant="outline"
                    size="sm"
                    className="capitalize"
                    onClick={() => {
                      window.location.href = apiUrl(`/auth/local?role=${role}`);
                    }}
                  >
                    {role}
                  </Button>
                ))}
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
