"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import {
  Building2,
  CalendarDays,
  CheckSquare,
  ClipboardList,
  FileText,
  FolderKanban,
  Inbox,
  LayoutDashboard,
  Library,
  Layers,
  UserPlus,
  Wallet,
  Upload,
  LogOut,
  Menu,
  Plug2,
  Shield,
  Target,
  ListTodo,
  Paperclip,
  LineChart,
  Star,
  Gauge,
  PieChart,
  MessageCircleQuestion,
  Users,
  X,
} from "lucide-react";
import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { FloatingChat } from "@/components/chat/floating-chat";
import { NotificationsMenu } from "@/components/notifications-menu";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

type NavItem = {
  href: string;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  hod?: boolean;
  admin?: boolean;
  chat?: boolean;
  finance?: boolean;
};

const workNav: NavItem[] = [
  { href: "/dashboard", label: "Dashboard", icon: LayoutDashboard },
  { href: "/goals", label: "Goals", icon: Target },
  { href: "/tasks", label: "Tasks", icon: ListTodo },
  { href: "/assignments", label: "Assignments", icon: UserPlus, hod: true },
  { href: "/buckets", label: "Buckets", icon: Layers, hod: true },
  { href: "/schedule", label: "Schedule", icon: CalendarDays },
  { href: "/routines", label: "Routines", icon: CheckSquare },
  { href: "/reports", label: "Reports", icon: FileText },
];

const performanceNav: NavItem[] = [
  { href: "/dashboards", label: "Team dashboards", icon: PieChart },
  { href: "/ask", label: "Ask", icon: MessageCircleQuestion, chat: true },
  { href: "/evidence", label: "Evidence", icon: Paperclip },
  { href: "/scorecards", label: "Scorecards", icon: LineChart },
  { href: "/appraisals", label: "Appraisals", icon: Star },
  { href: "/kpi", label: "KPI", icon: Gauge },
];

const programmeNav: NavItem[] = [
  { href: "/programmes", label: "Programmes", icon: FolderKanban },
  { href: "/registers", label: "Registers", icon: Library },
  { href: "/programme-templates", label: "Templates", icon: ClipboardList, hod: true },
  { href: "/imports", label: "Import", icon: Upload, hod: true },
  { href: "/approvals", label: "Approvals", icon: Inbox, hod: true },
  { href: "/finance", label: "Finance", icon: Wallet },
];

const adminNav: NavItem[] = [
  { href: "/admin/users", label: "Users", icon: Users, admin: true },
  { href: "/admin/departments", label: "Departments", icon: Building2, admin: true },
  { href: "/admin/periods", label: "Periods", icon: ClipboardList, admin: true },
  {
    href: "/admin/integrations",
    label: "Integrations",
    icon: Plug2,
    admin: true,
  },
  { href: "/admin/audit-log", label: "Audit log", icon: Shield, admin: true },
];

function NavSection({
  title,
  items,
  pathname,
  onNavigate,
}: {
  title: string;
  items: NavItem[];
  pathname: string;
  onNavigate: () => void;
}) {
  if (items.length === 0) return null;

  return (
    <div className="space-y-1">
      <p className="px-3 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-sidebar-foreground/70">
        {title}
      </p>
      {items.map((item) => {
        const Icon = item.icon;
        const active =
          pathname === item.href || pathname.startsWith(`${item.href}/`);
        return (
          <Link
            key={item.href}
            href={item.href}
            aria-current={active ? "page" : undefined}
            onClick={onNavigate}
            className={cn(
              "flex cursor-pointer items-center gap-2.5 rounded-md px-3 py-2 text-sm font-medium transition-colors duration-150",
              active
                ? "bg-sidebar-accent text-white"
                : "text-sidebar-foreground/75 hover:bg-sidebar-muted hover:text-sidebar-foreground",
            )}
          >
            <Icon className="h-4 w-4 shrink-0 opacity-90" />
            <span className="truncate">{item.label}</span>
          </Link>
        );
      })}
    </div>
  );
}

export function AppShell({ children }: { children: React.ReactNode }) {
  const { user, loading, logout, hasRole } = useAuth();
  const pathname = usePathname();
  const router = useRouter();
  const [open, setOpen] = useState(false);
  const menuButton = useRef<HTMLButtonElement>(null);
  const closeButton = useRef<HTMLButtonElement>(null);
  const [logoutError, setLogoutError] = useState(false);
  useEffect(() => {
    if (!open) return;
    closeButton.current?.focus();
    const trigger = menuButton.current;
    const desktop = window.matchMedia("(min-width: 1024px)");
    function dismiss() { setOpen(false); }
    function escape(event: KeyboardEvent) {
      if (event.key === "Escape") dismiss();
    }
    desktop.addEventListener("change", dismiss);
    document.addEventListener("keydown", escape);
    return () => {
      desktop.removeEventListener("change", dismiss);
      document.removeEventListener("keydown", escape);
      trigger?.focus();
    };
  }, [open]);
  const isAdmin = hasRole("admin");
  const isHod = hasRole("hod", "admin");
  const canUseChat = hasRole("hod", "executive", "hr", "admin");
  const canSeeFinance = hasRole(
    "staff",
    "hod",
    "finance",
    "admin",
    "executive",
    "hr",
  );

  const navVisible = useCallback(
    (item: NavItem) => {
      if (item.admin) return isAdmin;
      if (item.hod) return isHod;
      if (item.chat) return canUseChat;
      if (item.href === "/finance") return canSeeFinance;
      return true;
    },
    [isAdmin, isHod, canUseChat, canSeeFinance],
  );

  useEffect(() => {
    if (!loading && !user) {
      router.replace("/sign-in");
    }
  }, [loading, user, router]);

  const work = useMemo(() => workNav.filter(navVisible), [navVisible]);
  const performance = useMemo(
    () => performanceNav.filter(navVisible),
    [navVisible],
  );
  const programmes = useMemo(
    () => programmeNav.filter(navVisible),
    [navVisible],
  );
  const admin = useMemo(() => adminNav.filter(navVisible), [navVisible]);

  const pageLabel =
    [...workNav, ...performanceNav, ...programmeNav, ...adminNav].find(
      (item) => pathname === item.href || pathname.startsWith(`${item.href}/`),
    )?.label ?? "Workspace";

  if (loading || !user) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-background">
        <div className="surface-card flex items-center gap-3 px-5 py-4 text-sm text-muted-foreground">
          <span className="h-2 w-2 animate-pulse rounded-full bg-primary" />
          Loading session…
        </div>
      </div>
    );
  }

  return (
    <div className="flex min-h-screen bg-background text-foreground">
      {open ? (
        <button
          type="button"
          className="fixed inset-0 z-30 bg-foreground/30 lg:hidden"
          aria-label="Close navigation overlay"
          tabIndex={-1}
          onClick={() => setOpen(false)}
        />
      ) : null}

      <aside
        id="workspace-menu"
        className={cn(
          "fixed inset-y-0 left-0 z-40 flex h-dvh w-[15.5rem] shrink-0 flex-col bg-sidebar text-sidebar-foreground transition-transform duration-200 lg:sticky lg:top-0 lg:visible lg:translate-x-0",
          open ? "translate-x-0" : "invisible -translate-x-full",
        )}
      >
        <div className="flex h-14 items-center justify-between border-b border-white/10 px-4">
          <Link href="/dashboard" onClick={() => setOpen(false)} className="group flex items-center gap-2.5">
            <span className="flex h-8 w-8 items-center justify-center rounded-md bg-sidebar-accent text-xs font-extrabold tracking-tight text-white">
              TMS
            </span>
            <span className="leading-tight">
              <span className="block text-sm font-bold tracking-tight">Performance</span>
              <span className="block text-[11px] text-sidebar-foreground/55">
                Workflow Platform
              </span>
            </span>
          </Link>
          <button
            type="button"
            className="cursor-pointer rounded-md p-1.5 text-sidebar-foreground/70 hover:bg-sidebar-muted lg:hidden"
            onClick={() => setOpen(false)}
            aria-label="Close menu"
            ref={closeButton}
          >
            <X className="h-5 w-5" />
          </button>
        </div>

        <nav aria-label="Workspace" className="flex-1 overflow-y-auto overscroll-contain px-2 pb-4">
          <NavSection
            title="Work"
            items={work}
            pathname={pathname}
            onNavigate={() => setOpen(false)}
          />
          <NavSection
            title="Performance"
            items={performance}
            pathname={pathname}
            onNavigate={() => setOpen(false)}
          />
          <NavSection
            title="Programmes"
            items={programmes}
            pathname={pathname}
            onNavigate={() => setOpen(false)}
          />
          <NavSection
            title="Admin"
            items={admin}
            pathname={pathname}
            onNavigate={() => setOpen(false)}
          />
        </nav>

        <div className="border-t border-white/10 p-3">
          <div className="rounded-md bg-sidebar-muted/70 px-3 py-2">
            <p className="truncate text-sm font-semibold">{user.name}</p>
            <p className="truncate text-[11px] text-sidebar-foreground/55">
              {user.department?.name || "No department"}
            </p>
          </div>
        </div>
      </aside>

      <div inert={open} className="flex min-w-0 flex-1 flex-col">
        <header className="sticky top-0 z-20 flex h-14 items-center justify-between border-b border-border bg-card/90 px-4 backdrop-blur md:px-6">
          <div className="flex items-center gap-3">
            <button
              type="button"
              className="cursor-pointer rounded-md p-1.5 text-foreground hover:bg-muted lg:hidden"
              onClick={() => setOpen(true)}
              aria-label="Open menu"
              ref={menuButton}
              aria-controls="workspace-menu"
              aria-expanded={open}
            >
              <Menu className="h-5 w-5" />
            </button>
            <div>
              <p className="text-sm font-semibold tracking-tight">{pageLabel}</p>
              <p className="hidden text-[11px] text-muted-foreground sm:block">
                {user.department?.name || "Organisation"}
              </p>
            </div>
          </div>
          <div className="flex items-center gap-2 sm:gap-3">
            <NotificationsMenu />
            <div className="hidden text-right sm:block">
              <div className="text-sm font-medium leading-tight">{user.name}</div>
              <div className="mt-0.5 flex justify-end gap-1">
                {(user.roles ?? []).slice(0, 2).map((role) => (
                  <Badge key={role} variant="secondary">
                    {role}
                  </Badge>
                ))}
              </div>
            </div>
            <Button
              variant="outline"
              size="sm"
              aria-label="Sign out"
              onClick={async () => {
                try {
                  await logout();
                  router.replace("/sign-in");
                } catch {
                  setLogoutError(true);
                }
              }}
            >
              <LogOut className="h-4 w-4" />
              <span className="hidden sm:inline">Sign out</span>
            </Button>
          </div>
        </header>
        {logoutError && <p role="alert" className="p-3 text-sm text-destructive">Could not sign out. Check your connection and try again.</p>}
        <main className="min-w-0 flex-1 p-4 pb-24 md:p-6 md:pb-24">{children}</main>
        {canUseChat ? <FloatingChat /> : null}
      </div>
    </div>
  );
}
