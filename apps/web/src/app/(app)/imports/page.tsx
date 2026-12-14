"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { FormEvent, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { Button } from "@/components/ui/button";
import { allPages, apiFetch, ensureCsrfCookie } from "@/lib/api";
import type { Department } from "@/types/api";
import type {
  ImportJob,
  ImportMappingField,
  ImportPreviewResponse,
  Programme,
} from "@/types/programmes";
import { useQuery } from "@tanstack/react-query";

type Wrapped<T> = { data: T };

const MAPPING_FIELDS: ImportMappingField[] = [
  "ref",
  "title",
  "area_key",
  "owner_role",
  "offset_days",
  "due_date",
  "status",
  "programme_name",
];

function emptyMapping(): Record<ImportMappingField, string> {
  return Object.fromEntries(MAPPING_FIELDS.map((f) => [f, f])) as Record<
    ImportMappingField,
    string
  >;
}

export default function ImportsPage() {
  const { user, hasRole } = useAuth();
  const allowed = hasRole("hod", "admin");
  const queryClient = useQueryClient();
  const [source, setSource] = useState("workbook");

  const [file, setFile] = useState<File | null>(null);
  const [departmentId, setDepartmentId] = useState("");
  const [mapping, setMapping] = useState(emptyMapping);
  const [programmeId, setProgrammeId] = useState("");
  const [programmeName, setProgrammeName] = useState("");
  const [importJob, setImportJob] = useState<ImportJob | null>(null);
  const [preview, setPreview] = useState<ImportPreviewResponse | null>(null);
  const [commitSummary, setCommitSummary] = useState<Record<
    string,
    number
  > | null>(null);
  const [error, setError] = useState<string | null>(null);

  const departmentsQuery = useQuery({
    queryKey: ["departments"],
    queryFn: () => allPages<Department>("/api/v1/departments"),
    enabled: allowed && hasRole("admin"),
  });

  const programmesQuery = useQuery({
    queryKey: ["programmes"],
    queryFn: () => allPages<Programme>("/api/v1/programmes"),
    enabled: allowed,
  });

  const upload = useMutation({
    mutationFn: async () => {
      if (!file || !user) throw new Error("Missing file");
      const dept =
        departmentId || (user.department_id ? String(user.department_id) : "");
      if (!dept) throw new Error("Department required");

      await ensureCsrfCookie();
      const body = new FormData();
      body.append("file", file);
      body.append("department_id", dept);
      body.append("source_type", source);

      const res = await apiFetch<Wrapped<ImportJob> | ImportJob>(
        "/api/v1/imports",
        { method: "POST", body },
      );
      return "data" in res ? res.data : res;
    },
    onSuccess: (job) => {
      setImportJob(job);
      setProgrammeId("");
      setProgrammeName("");
      setPreview(null);
      setCommitSummary(null);
      setError(null);
    },
    onError: (error) => setError(error.message),
  });

  const runPreview = useMutation({
    mutationFn: async () => {
      if (!importJob) throw new Error("No import job");
      const payload: Record<string, unknown> = {
        mapping: buildMappingPayload(),
      };
      if (programmeId) payload.programme_id = Number(programmeId);
      if (programmeName.trim()) payload.programme_name = programmeName.trim();

      return apiFetch<ImportPreviewResponse>(
        `/api/v1/imports/${importJob.id}/preview`,
        {
          method: "POST",
          body: JSON.stringify(payload),
        },
      );
    },
    onSuccess: (data) => {
      setPreview(data);
      setImportJob(data.import_job);
      setCommitSummary(null);
      setError(null);
    },
    onError: () => setError("Preview failed. Check column mapping."),
  });

  const runCommit = useMutation({
    mutationFn: async () => {
      if (!importJob) throw new Error("No import job");
      const payload: Record<string, unknown> = {
        mapping: buildMappingPayload(),
      };
      if (programmeId) payload.programme_id = Number(programmeId);
      if (programmeName.trim()) payload.programme_name = programmeName.trim();

      return apiFetch<{
        import_job: ImportJob;
        summary: Record<string, number>;
      }>(`/api/v1/imports/${importJob.id}/commit`, {
        method: "POST",
        body: JSON.stringify(payload),
      });
    },
    onSuccess: (data) => {
      setImportJob(data.import_job);
      setCommitSummary(data.summary);
      for (const key of [
        "tasks",
        "programme-readiness",
        "assignment-queue",
        "programmes",
        "schedule-items",
      ]) {
        void queryClient.invalidateQueries({ queryKey: [key] });
      }
      setError(null);
    },
    onError: (error) => setError(error.message),
  });

  function buildMappingPayload(): Record<string, string | null> {
    const out: Record<string, string | null> = {};
    for (const field of MAPPING_FIELDS) {
      const col = mapping[field]?.trim();
      out[field] = col ? col : null;
    }
    return out;
  }

  function onUploadSubmit(event: FormEvent) {
    event.preventDefault();
    upload.mutate();
  }

  if (!allowed) {
    return (
      <div className="rounded-lg border border-border bg-card p-6">
        <h1 className="text-lg font-semibold">Permission denied</h1>
        <p className="mt-1 text-sm text-muted-foreground">
          Only admins and HODs can import programme workbooks.
        </p>
      </div>
    );
  }

  const departments = departmentsQuery.data?.data ?? [];
  const programmes = programmesQuery.data?.data ?? [];

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-semibold tracking-tight">Import</h1>
        <p className="text-sm text-muted-foreground">
          Map a CSV or Excel file to a programme. Existing references keep their
          status and due dates.
        </p>
      </div>

      {error && (
        <p className="rounded-md bg-red-50 px-3 py-2 text-sm text-red-800">
          {error}
        </p>
      )}

      <form
        onSubmit={onUploadSubmit}
        className="grid gap-3 rounded-lg border border-border bg-card p-4 md:grid-cols-3"
      >
        <label className="space-y-1 text-sm md:col-span-2">
          <span className="text-muted-foreground">CSV / XLSX file</span>
          <input
            type="file"
            accept=".csv,.txt,.xlsx"
            className="block w-full text-sm"
            onChange={(e) => {
              setFile(e.target.files?.[0] ?? null);
              setImportJob(null);
              setPreview(null);
              setCommitSummary(null);
            }}
            required
          />
        </label>
        <label className="text-sm">
          Source
          <select
            className="field-input"
            value={source}
            onChange={(e) => {
              setSource(e.target.value);
              setMapping(
                e.target.value === "planner"
                  ? {
                      ref: "Task ID",
                      title: "Task Name",
                      area_key: "Bucket Name",
                      owner_role: "",
                      due_date: "Due Date",
                      status: "Progress",
                      programme_name: "",
                      offset_days: "",
                    }
                  : emptyMapping(),
              );
              setImportJob(null);
              setPreview(null);
            }}
          >
            <option value="workbook">Department workbook</option>
            <option value="planner">Microsoft Planner</option>
          </select>
        </label>
        {hasRole("admin") && (
          <label className="space-y-1 text-sm">
            <span className="text-muted-foreground">Department</span>
            <select
              className="block h-10 w-full rounded-md border border-border bg-background px-3"
              value={departmentId}
              onChange={(e) => {
                setDepartmentId(e.target.value);
                setImportJob(null);
                setPreview(null);
                setCommitSummary(null);
              }}
            >
              <option value="">My department</option>
              {departments.map((d) => (
                <option key={d.id} value={d.id}>
                  {d.name}
                </option>
              ))}
            </select>
          </label>
        )}
        <div className="flex items-end md:col-span-3">
          <Button type="submit" disabled={upload.isPending || !file}>
            Upload
          </Button>
        </div>
      </form>

      {importJob && (
        <section className="space-y-4 rounded-lg border border-border bg-card p-4">
          <div className="text-sm">
            <span className="text-muted-foreground">File:</span>{" "}
            <span className="font-medium">{importJob.file_name}</span>
            <span className="ml-3 text-muted-foreground">Status:</span>{" "}
            {importJob.status}
          </div>

          <div className="grid gap-3 md:grid-cols-2">
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Target programme</span>
              <select
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                value={programmeId}
                onChange={(e) => {
                  setProgrammeId(e.target.value);
                  setPreview(null);
                }}
              >
                <option value="">Create / use name below</option>
                {programmes
                  .filter((p) => p.department_id === importJob.department_id)
                  .map((p) => (
                    <option key={p.id} value={p.id}>
                      {p.name}
                    </option>
                  ))}
              </select>
            </label>
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">
                Programme name (if new)
              </span>
              <input
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                value={programmeName}
                onChange={(e) => {
                  setProgrammeName(e.target.value);
                  setPreview(null);
                }}
                disabled={!!programmeId}
                placeholder="From programme_name column or type here"
              />
            </label>
          </div>

          <div className="overflow-x-auto rounded-md border border-border">
            <table className="min-w-full text-left text-sm">
              <thead className="bg-muted/60 text-muted-foreground">
                <tr>
                  <th className="px-3 py-2 font-medium">Field</th>
                  <th className="px-3 py-2 font-medium">CSV column header</th>
                </tr>
              </thead>
              <tbody>
                {MAPPING_FIELDS.map((field) => (
                  <tr key={field} className="border-t border-border">
                    <td className="px-3 py-2 font-mono text-xs">{field}</td>
                    <td className="px-3 py-2">
                      <input
                        className="h-9 w-full rounded-md border border-border bg-background px-2 text-sm"
                        value={mapping[field]}
                        aria-label={`Spreadsheet column for ${field}`}
                        onChange={(e) => {
                          setPreview(null);
                          setMapping((m) => ({
                            ...m,
                            [field]: e.target.value,
                          }));
                        }}
                      />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <div className="flex flex-wrap gap-2">
            <Button
              type="button"
              variant="secondary"
              disabled={runPreview.isPending}
              onClick={() => runPreview.mutate()}
            >
              Preview
            </Button>
            <Button
              type="button"
              disabled={
                runCommit.isPending ||
                runPreview.isPending ||
                !preview?.rows.length ||
                importJob.status !== "previewed"
              }
              onClick={() => runCommit.mutate()}
            >
              Commit import
            </Button>
          </div>
        </section>
      )}

      {preview && (
        <section className="space-y-3">
          <h2 className="font-semibold">
            Preview · {preview.rows.length} rows
          </h2>
          <div className="surface-card max-h-80 overflow-auto">
            <table className="data-table">
              <thead>
                <tr>
                  <th>Row</th>
                  <th>Reference</th>
                  <th>Title</th>
                  <th>Due date</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                {preview.rows.map(({ row, data }) => (
                  <tr key={row}>
                    <td>{row}</td>
                    <td>{data.ref || "—"}</td>
                    <td>{data.title || "—"}</td>
                    <td>
                      {data.due_date ||
                        (data.offset_days ? "Offset " + data.offset_days : "—")}
                    </td>
                    <td>{data.status || "—"}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <h2 className="text-sm font-medium uppercase tracking-wide text-muted-foreground">
            Problems ({preview.problems.length})
          </h2>
          <div className="overflow-x-auto rounded-lg border border-border">
            <table className="min-w-full text-left text-sm">
              <thead className="bg-muted/60 text-muted-foreground">
                <tr>
                  <th className="px-3 py-2 font-medium">Row</th>
                  <th className="px-3 py-2 font-medium">Code</th>
                  <th className="px-3 py-2 font-medium">Message</th>
                </tr>
              </thead>
              <tbody>
                {preview.problems.map((p, idx) => (
                  <tr
                    key={`${p.row}-${p.code}-${idx}`}
                    className="border-t border-border"
                  >
                    <td className="px-3 py-2">{p.row}</td>
                    <td className="px-3 py-2 font-mono text-xs">{p.code}</td>
                    <td className="px-3 py-2">{p.message}</td>
                  </tr>
                ))}
              </tbody>
            </table>
            {preview.problems.length === 0 && (
              <p className="px-4 py-4 text-sm text-muted-foreground">
                No problems reported for mapped rows.
              </p>
            )}
          </div>
        </section>
      )}

      {commitSummary && (
        <div className="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
          Import committed — created {commitSummary.created}, updated{" "}
          {commitSummary.updated}, skipped {commitSummary.skipped}.
        </div>
      )}
    </div>
  );
}
