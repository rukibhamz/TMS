"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { FormEvent, useMemo, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { Button } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import type { Department } from "@/types/api";
import type {
  ProgrammeTemplate,
  ProgrammeType,
  TemplateItem,
  TemplatePhase,
} from "@/types/programmes";

type ListResponse<T> = { data: T[] };
type Wrapped<T> = { data: T };

const TYPES: ProgrammeType[] = ["event", "campaign", "project", "cycle"];

type PhaseDraft = {
  phase_no: number;
  name: string;
  window_start_days: number;
  window_end_days: number;
  day_band: string;
};

type ItemDraft = {
  ref: string;
  title: string;
  phase_no: number;
  area_key: string;
  owner_role: string;
  offset_days: number;
};

export default function ProgrammeTemplatesPage() {
  const { user, hasRole } = useAuth();
  const queryClient = useQueryClient();
  const allowed = hasRole("hod", "admin");

  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [createForm, setCreateForm] = useState({
    name: "",
    type: "event" as ProgrammeType,
    department_id: "",
  });
  const [phaseDraft, setPhaseDraft] = useState<PhaseDraft>({
    phase_no: 1,
    name: "",
    window_start_days: -30,
    window_end_days: 0,
    day_band: "",
  });
  const [itemDraft, setItemDraft] = useState<ItemDraft>({
    ref: "",
    title: "",
    phase_no: 1,
    area_key: "",
    owner_role: "",
    offset_days: 0,
  });

  const templatesQuery = useQuery({
    queryKey: ["programme-templates"],
    queryFn: () =>
      apiFetch<ListResponse<ProgrammeTemplate>>(
        "/api/v1/programme-templates",
      ),
    enabled: allowed,
  });

  const detailQuery = useQuery({
    queryKey: ["programme-template", selectedId],
    enabled: allowed && selectedId !== null,
    queryFn: async () => {
      const res = await apiFetch<Wrapped<ProgrammeTemplate> | ProgrammeTemplate>(
        `/api/v1/programme-templates/${selectedId}`,
      );
      return "data" in res ? res.data : res;
    },
  });

  const departmentsQuery = useQuery({
    queryKey: ["departments"],
    queryFn: () => apiFetch<ListResponse<Department>>("/api/v1/departments"),
    enabled: allowed && hasRole("admin"),
  });

  const createTemplate = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      apiFetch("/api/v1/programme-templates", {
        method: "POST",
        body: JSON.stringify(payload),
      }),
    onSuccess: () => {
      setCreateForm({ name: "", type: "event", department_id: "" });
      queryClient.invalidateQueries({ queryKey: ["programme-templates"] });
    },
  });

  const updateTemplate = useMutation({
    mutationFn: ({
      id,
      payload,
    }: {
      id: number;
      payload: Record<string, unknown>;
    }) =>
      apiFetch(`/api/v1/programme-templates/${id}`, {
        method: "PATCH",
        body: JSON.stringify(payload),
      }),
    onSuccess: (_data, vars) => {
      queryClient.invalidateQueries({ queryKey: ["programme-templates"] });
      queryClient.invalidateQueries({
        queryKey: ["programme-template", vars.id],
      });
      setPhaseDraft((d) => ({
        ...d,
        name: "",
        phase_no: d.phase_no + 1,
      }));
      setItemDraft((d) => ({ ...d, ref: "", title: "" }));
    },
  });

  const templates = templatesQuery.data?.data ?? [];
  const selected = detailQuery.data;
  const departments = departmentsQuery.data?.data ?? [];

  const phases = useMemo(() => selected?.phases ?? [], [selected?.phases]);
  const items = selected?.items ?? [];

  const phaseNumbers = useMemo(
    () => phases.map((p) => p.phase_no).sort((a, b) => a - b),
    [phases],
  );

  if (!allowed) {
    return (
      <div className="rounded-lg border border-border bg-card p-6">
        <h1 className="text-lg font-semibold">Permission denied</h1>
        <p className="mt-1 text-sm text-muted-foreground">
          Only admins and HODs can manage programme templates.
        </p>
      </div>
    );
  }

  function onCreateSubmit(event: FormEvent) {
    event.preventDefault();
    if (!user || !createForm.name.trim()) return;
    const departmentId =
      createForm.department_id ||
      (user.department_id ? String(user.department_id) : "");
    if (!departmentId) return;
    createTemplate.mutate({
      department_id: Number(departmentId),
      name: createForm.name.trim(),
      type: createForm.type,
    });
  }

  function buildPhasesPayload(
    current: TemplatePhase[],
    extra?: PhaseDraft,
  ): PhaseDraft[] {
    const base = current.map((p) => ({
      phase_no: p.phase_no,
      name: p.name,
      window_start_days: p.window_start_days,
      window_end_days: p.window_end_days,
      day_band: p.day_band ?? "",
    }));
    if (extra && extra.name.trim()) {
      base.push({
        phase_no: extra.phase_no,
        name: extra.name.trim(),
        window_start_days: extra.window_start_days,
        window_end_days: extra.window_end_days,
        day_band: extra.day_band || "",
      });
    }
    return base.sort((a, b) => a.phase_no - b.phase_no);
  }

  function buildItemsPayload(
    current: TemplateItem[],
    phasesPayload: PhaseDraft[],
    extra?: ItemDraft,
  ): Array<Record<string, unknown>> {
    const list = current.map((i) => {
      const phase = phases.find((p) => p.id === i.phase_id);
      return {
        ref: i.ref,
        title: i.title,
        phase_no: phase?.phase_no ?? 1,
        area_key: i.area_key,
        owner_role: i.owner_role,
        offset_days: i.offset_days,
      };
    });
    if (extra && extra.ref.trim() && extra.title.trim()) {
      list.push({
        ref: extra.ref.trim(),
        title: extra.title.trim(),
        phase_no: extra.phase_no,
        area_key: extra.area_key || null,
        owner_role: extra.owner_role || null,
        offset_days: extra.offset_days,
      });
    }
    if (phasesPayload.length === 0 && list.length > 0) {
      return list;
    }
    return list;
  }

  function addPhase(event: FormEvent) {
    event.preventDefault();
    if (!selected || !phaseDraft.name.trim()) return;
    const phasesPayload = buildPhasesPayload(phases, phaseDraft);
    const itemsPayload = buildItemsPayload(items, phasesPayload);
    updateTemplate.mutate({
      id: selected.id,
      payload: { phases: phasesPayload, items: itemsPayload },
    });
  }

  function addItem(event: FormEvent) {
    event.preventDefault();
    if (!selected || !itemDraft.ref.trim() || !itemDraft.title.trim()) return;
    const phasesPayload = buildPhasesPayload(phases);
    const itemsPayload = buildItemsPayload(items, phasesPayload, itemDraft);
    updateTemplate.mutate({
      id: selected.id,
      payload: { phases: phasesPayload, items: itemsPayload },
    });
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold tracking-tight">
            Programme templates
          </h1>
          <p className="text-sm text-muted-foreground">
            Phases and checklist items used to generate programme tasks.
          </p>
        </div>
        <Link href="/programmes">
          <Button variant="outline" size="sm">
            Programmes
          </Button>
        </Link>
      </div>

      <form
        onSubmit={onCreateSubmit}
        className="grid gap-3 rounded-lg border border-border bg-card p-4 md:grid-cols-3"
      >
        <label className="space-y-1 text-sm md:col-span-2">
          <span className="text-muted-foreground">New template name</span>
          <input
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={createForm.name}
            onChange={(e) =>
              setCreateForm((f) => ({ ...f, name: e.target.value }))
            }
            required
          />
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Type</span>
          <select
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={createForm.type}
            onChange={(e) =>
              setCreateForm((f) => ({
                ...f,
                type: e.target.value as ProgrammeType,
              }))
            }
          >
            {TYPES.map((t) => (
              <option key={t} value={t}>
                {t}
              </option>
            ))}
          </select>
        </label>
        {hasRole("admin") && (
          <label className="space-y-1 text-sm md:col-span-2">
            <span className="text-muted-foreground">Department</span>
            <select
              className="block h-10 w-full rounded-md border border-border bg-background px-3"
              value={createForm.department_id}
              onChange={(e) =>
                setCreateForm((f) => ({ ...f, department_id: e.target.value }))
              }
            >
              <option value="">Default to my department</option>
              {departments.map((d) => (
                <option key={d.id} value={d.id}>
                  {d.name}
                </option>
              ))}
            </select>
          </label>
        )}
        <div className="flex items-end">
          <Button type="submit" disabled={createTemplate.isPending}>
            Create template
          </Button>
        </div>
      </form>

      <div className="grid gap-4 lg:grid-cols-[1fr_1.2fr]">
        <div className="overflow-x-auto rounded-lg border border-border">
          <table className="min-w-full text-left text-sm">
            <thead className="bg-muted/60 text-muted-foreground">
              <tr>
                <th className="px-3 py-2 font-medium">Name</th>
                <th className="px-3 py-2 font-medium">Type</th>
              </tr>
            </thead>
            <tbody>
              {templates.map((t) => (
                <tr
                  key={t.id}
                  className={`cursor-pointer border-t border-border ${
                    selectedId === t.id ? "bg-muted/40" : ""
                  }`}
                  onClick={() => setSelectedId(t.id)}
                >
                  <td className="px-3 py-2">{t.name}</td>
                  <td className="px-3 py-2">{t.type}</td>
                </tr>
              ))}
            </tbody>
          </table>
          {templates.length === 0 && !templatesQuery.isLoading && (
            <p className="px-4 py-6 text-sm text-muted-foreground">
              No templates yet.
            </p>
          )}
        </div>

        <div className="space-y-4 rounded-lg border border-border bg-card p-4">
          {!selected && (
            <p className="text-sm text-muted-foreground">
              Select a template to edit phases and checklist items.
            </p>
          )}
          {selected && detailQuery.isLoading && (
            <p className="text-sm text-muted-foreground">Loading template…</p>
          )}
          {selected && !detailQuery.isLoading && (
            <>
              <h2 className="text-lg font-semibold">{selected.name}</h2>

              <form onSubmit={addPhase} className="grid gap-2 border-t border-border pt-3">
                <div className="text-sm font-medium">Add phase</div>
                <div className="grid gap-2 md:grid-cols-2">
                  <input
                    type="number"
                    min={1}
                    placeholder="Phase no"
                    className="h-10 rounded-md border border-border bg-background px-3 text-sm"
                    value={phaseDraft.phase_no}
                    onChange={(e) =>
                      setPhaseDraft((d) => ({
                        ...d,
                        phase_no: Number(e.target.value),
                      }))
                    }
                  />
                  <input
                    placeholder="Phase name"
                    className="h-10 rounded-md border border-border bg-background px-3 text-sm"
                    value={phaseDraft.name}
                    onChange={(e) =>
                      setPhaseDraft((d) => ({ ...d, name: e.target.value }))
                    }
                    required
                  />
                  <input
                    type="number"
                    placeholder="Window start days"
                    className="h-10 rounded-md border border-border bg-background px-3 text-sm"
                    value={phaseDraft.window_start_days}
                    onChange={(e) =>
                      setPhaseDraft((d) => ({
                        ...d,
                        window_start_days: Number(e.target.value),
                      }))
                    }
                  />
                  <input
                    type="number"
                    placeholder="Window end days"
                    className="h-10 rounded-md border border-border bg-background px-3 text-sm"
                    value={phaseDraft.window_end_days}
                    onChange={(e) =>
                      setPhaseDraft((d) => ({
                        ...d,
                        window_end_days: Number(e.target.value),
                      }))
                    }
                  />
                </div>
                <Button type="submit" size="sm" disabled={updateTemplate.isPending}>
                  Add phase
                </Button>
              </form>

              <form onSubmit={addItem} className="grid gap-2 border-t border-border pt-3">
                <div className="text-sm font-medium">Add checklist item</div>
                <div className="grid gap-2 md:grid-cols-2">
                  <input
                    placeholder="Ref"
                    className="h-10 rounded-md border border-border bg-background px-3 text-sm font-mono"
                    value={itemDraft.ref}
                    onChange={(e) =>
                      setItemDraft((d) => ({ ...d, ref: e.target.value }))
                    }
                    required
                  />
                  <input
                    placeholder="Title"
                    className="h-10 rounded-md border border-border bg-background px-3 text-sm"
                    value={itemDraft.title}
                    onChange={(e) =>
                      setItemDraft((d) => ({ ...d, title: e.target.value }))
                    }
                    required
                  />
                  <select
                    className="h-10 rounded-md border border-border bg-background px-3 text-sm"
                    value={itemDraft.phase_no}
                    onChange={(e) =>
                      setItemDraft((d) => ({
                        ...d,
                        phase_no: Number(e.target.value),
                      }))
                    }
                  >
                    {(phaseNumbers.length ? phaseNumbers : [1]).map((n) => (
                      <option key={n} value={n}>
                        Phase {n}
                      </option>
                    ))}
                  </select>
                  <input
                    type="number"
                    placeholder="Offset days"
                    className="h-10 rounded-md border border-border bg-background px-3 text-sm"
                    value={itemDraft.offset_days}
                    onChange={(e) =>
                      setItemDraft((d) => ({
                        ...d,
                        offset_days: Number(e.target.value),
                      }))
                    }
                  />
                </div>
                <Button type="submit" size="sm" disabled={updateTemplate.isPending}>
                  Add item
                </Button>
              </form>

              <div className="border-t border-border pt-3 text-xs text-muted-foreground">
                {phases.length} phase(s), {items.length} item(s)
              </div>
            </>
          )}
        </div>
      </div>
    </div>
  );
}