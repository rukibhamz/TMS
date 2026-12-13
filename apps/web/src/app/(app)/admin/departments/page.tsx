"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { FormEvent, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { PageHeader } from "@/components/page-header";
import { Button } from "@/components/ui/button";
import { apiFetch, ensureCsrfCookie } from "@/lib/api";
import type { Department, User } from "@/types/api";

type ListResponse<T> = { data: T[] };

type Draft = {
  name: string;
  parent_id: string;
  head_user_id: string;
};

const emptyDraft = (): Draft => ({
  name: "",
  parent_id: "",
  head_user_id: "",
});

export default function AdminDepartmentsPage() {
  const { hasRole } = useAuth();
  const queryClient = useQueryClient();
  const [createForm, setCreateForm] = useState<Draft>(emptyDraft());
  const [editingId, setEditingId] = useState<number | null>(null);
  const [editForm, setEditForm] = useState<Draft>(emptyDraft());
  const [error, setError] = useState<string | null>(null);

  const departmentsQuery = useQuery({
    queryKey: ["departments"],
    queryFn: () => apiFetch<ListResponse<Department>>("/api/v1/departments"),
    enabled: hasRole("admin"),
  });

  const usersQuery = useQuery({
    queryKey: ["users"],
    queryFn: () => apiFetch<ListResponse<User>>("/api/v1/users"),
    enabled: hasRole("admin"),
  });

  const createDepartment = useMutation({
    mutationFn: async (payload: {
      name: string;
      parent_id?: number | null;
      head_user_id?: number | null;
    }) => {
      await ensureCsrfCookie();
      return apiFetch("/api/v1/departments", {
        method: "POST",
        body: JSON.stringify(payload),
      });
    },
    onSuccess: () => {
      setCreateForm(emptyDraft());
      setError(null);
      void queryClient.invalidateQueries({ queryKey: ["departments"] });
    },
    onError: () => setError("Could not create department."),
  });

  const updateDepartment = useMutation({
    mutationFn: async ({
      id,
      ...payload
    }: {
      id: number;
      name: string;
      parent_id?: number | null;
      head_user_id?: number | null;
    }) => {
      await ensureCsrfCookie();
      return apiFetch(`/api/v1/departments/${id}`, {
        method: "PATCH",
        body: JSON.stringify(payload),
      });
    },
    onSuccess: () => {
      setEditingId(null);
      setError(null);
      void queryClient.invalidateQueries({ queryKey: ["departments"] });
    },
    onError: () => setError("Could not update department."),
  });

  if (!hasRole("admin")) {
    return (
      <div className="surface-card p-6">
        <h1 className="text-lg font-semibold">Permission denied</h1>
        <p className="mt-1 text-sm text-muted-foreground">
          Only admins can manage departments.
        </p>
      </div>
    );
  }

  const departments = departmentsQuery.data?.data ?? [];
  const users = usersQuery.data?.data ?? [];

  function payloadFromDraft(draft: Draft, selfId?: number) {
    const parentId = draft.parent_id ? Number(draft.parent_id) : null;
    if (selfId && parentId === selfId) {
      throw new Error("A department cannot be its own parent.");
    }
    return {
      name: draft.name.trim(),
      parent_id: parentId,
      head_user_id: draft.head_user_id ? Number(draft.head_user_id) : null,
    };
  }

  function onCreate(event: FormEvent) {
    event.preventDefault();
    if (!createForm.name.trim()) return;
    try {
      createDepartment.mutate(payloadFromDraft(createForm));
    } catch (err) {
      setError(err instanceof Error ? err.message : "Invalid department.");
    }
  }

  function startEdit(dept: Department) {
    setEditingId(dept.id);
    setEditForm({
      name: dept.name,
      parent_id: dept.parent_id ? String(dept.parent_id) : "",
      head_user_id: dept.head_user_id ? String(dept.head_user_id) : "",
    });
    setError(null);
  }

  function onSaveEdit(event: FormEvent) {
    event.preventDefault();
    if (editingId === null || !editForm.name.trim()) return;
    try {
      updateDepartment.mutate({
        id: editingId,
        ...payloadFromDraft(editForm, editingId),
      });
    } catch (err) {
      setError(err instanceof Error ? err.message : "Invalid department.");
    }
  }

  function deptLabel(id: number | null) {
    if (!id) return "—";
    return departments.find((d) => d.id === id)?.name ?? `#${id}`;
  }

  function userLabel(id: number | null) {
    if (!id) return "—";
    return users.find((u) => u.id === id)?.name ?? `#${id}`;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Departments"
        description="Create and edit departments, parent relationships, and department heads."
      />

      {error ? <p className="text-sm text-destructive">{error}</p> : null}

      <form
        onSubmit={onCreate}
        className="surface-card grid gap-3 p-4 md:grid-cols-4"
      >
        <label className="space-y-1 text-sm md:col-span-2">
          <span className="text-muted-foreground">Name</span>
          <input
            className="field-input"
            value={createForm.name}
            onChange={(e) =>
              setCreateForm((f) => ({ ...f, name: e.target.value }))
            }
            placeholder="Events"
            required
          />
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Parent</span>
          <select
            className="field-input"
            value={createForm.parent_id}
            onChange={(e) =>
              setCreateForm((f) => ({ ...f, parent_id: e.target.value }))
            }
          >
            <option value="">None</option>
            {departments.map((dept) => (
              <option key={dept.id} value={dept.id}>
                {dept.name}
              </option>
            ))}
          </select>
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Head</span>
          <select
            className="field-input"
            value={createForm.head_user_id}
            onChange={(e) =>
              setCreateForm((f) => ({ ...f, head_user_id: e.target.value }))
            }
          >
            <option value="">Unassigned</option>
            {users.map((user) => (
              <option key={user.id} value={user.id}>
                {user.name}
              </option>
            ))}
          </select>
        </label>
        <div className="md:col-span-4">
          <Button type="submit" disabled={createDepartment.isPending}>
            Add department
          </Button>
        </div>
      </form>

      {departmentsQuery.isLoading ? (
        <p className="text-sm text-muted-foreground">Loading…</p>
      ) : null}
      {departmentsQuery.isError ? (
        <p className="text-sm text-destructive">Could not load departments.</p>
      ) : null}

      <ul className="divide-y divide-border surface-card overflow-hidden">
        {departments.map((dept) => (
          <li key={dept.id} className="px-4 py-3 text-sm">
            {editingId === dept.id ? (
              <form
                onSubmit={onSaveEdit}
                className="grid gap-3 md:grid-cols-4"
              >
                <label className="space-y-1 md:col-span-2">
                  <span className="text-muted-foreground">Name</span>
                  <input
                    className="field-input"
                    value={editForm.name}
                    onChange={(e) =>
                      setEditForm((f) => ({ ...f, name: e.target.value }))
                    }
                    required
                  />
                </label>
                <label className="space-y-1">
                  <span className="text-muted-foreground">Parent</span>
                  <select
                    className="field-input"
                    value={editForm.parent_id}
                    onChange={(e) =>
                      setEditForm((f) => ({
                        ...f,
                        parent_id: e.target.value,
                      }))
                    }
                  >
                    <option value="">None</option>
                    {departments
                      .filter((d) => d.id !== dept.id)
                      .map((option) => (
                        <option key={option.id} value={option.id}>
                          {option.name}
                        </option>
                      ))}
                  </select>
                </label>
                <label className="space-y-1">
                  <span className="text-muted-foreground">Head</span>
                  <select
                    className="field-input"
                    value={editForm.head_user_id}
                    onChange={(e) =>
                      setEditForm((f) => ({
                        ...f,
                        head_user_id: e.target.value,
                      }))
                    }
                  >
                    <option value="">Unassigned</option>
                    {users.map((user) => (
                      <option key={user.id} value={user.id}>
                        {user.name}
                      </option>
                    ))}
                  </select>
                </label>
                <div className="flex flex-wrap gap-2 md:col-span-4">
                  <Button type="submit" size="sm" disabled={updateDepartment.isPending}>
                    Save
                  </Button>
                  <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    onClick={() => setEditingId(null)}
                  >
                    Cancel
                  </Button>
                </div>
              </form>
            ) : (
              <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div className="min-w-0">
                  <p className="font-medium">{dept.name}</p>
                  <p className="text-xs text-muted-foreground">
                    #{dept.id} · Parent {deptLabel(dept.parent_id)} · Head{" "}
                    {userLabel(dept.head_user_id)}
                  </p>
                </div>
                <Button
                  size="sm"
                  variant="outline"
                  onClick={() => startEdit(dept)}
                >
                  Edit
                </Button>
              </div>
            )}
          </li>
        ))}
        {departments.length === 0 && !departmentsQuery.isLoading ? (
          <li className="px-4 py-6 text-sm text-muted-foreground">
            No departments yet. Add the first one above.
          </li>
        ) : null}
      </ul>
    </div>
  );
}
