"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useAuth } from "@/components/auth-provider";
import { Button } from "@/components/ui/button";
import { allPages, apiFetch } from "@/lib/api";
import type { Department, RoleName, User } from "@/types/api";


const ROLES: RoleName[] = ["staff", "hod", "executive", "hr", "finance", "admin"];

export default function AdminUsersPage() {
  const { hasRole } = useAuth();
  const queryClient = useQueryClient();

  const usersQuery = useQuery({
    queryKey: ["users"],
    queryFn: () => allPages<User>("/api/v1/users"),
    enabled: hasRole("admin"),
  });

  const departmentsQuery = useQuery({
    queryKey: ["departments"],
    queryFn: () => allPages<Department>("/api/v1/departments"),
    enabled: hasRole("admin"),
  });

  const updateUser = useMutation({
    mutationFn: ({
      id,
      ...body
    }: {
      id: number;
      department_id?: number | null;
      roles?: RoleName[];
      status?: string;
    }) =>
      apiFetch(`/api/v1/users/${id}`, {
        method: "PATCH",
        body: JSON.stringify(body),
      }),
    onSuccess: () => Promise.all(["users", "users-for-assign", "tasks"].map(key =>
      queryClient.invalidateQueries({ queryKey: [key] }))),
  });

  if (!hasRole("admin")) {
    return <PermissionDenied />;
  }

  if (usersQuery.isLoading) {
    return <p className="text-sm text-muted-foreground">Loading users…</p>;
  }

  if (usersQuery.isError) {
    return <p className="text-sm text-destructive">Could not load users.</p>;
  }

  const users = usersQuery.data?.data ?? [];
  const departments = departmentsQuery.data?.data ?? [];

  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-2xl font-semibold tracking-tight">Users</h1>
        <p className="text-sm text-muted-foreground">
          Assign department and primary role after Entra sign-in.
        </p>
      </div>
      <div className="overflow-x-auto rounded-lg border border-border">
        <table className="min-w-full text-left text-sm">
          <thead className="bg-muted/60 text-muted-foreground">
            <tr>
              <th className="px-3 py-2 font-medium">Name</th>
              <th className="px-3 py-2 font-medium">Email</th>
              <th className="px-3 py-2 font-medium">Department</th>
              <th className="px-3 py-2 font-medium">Role</th>
              <th className="px-3 py-2 font-medium">Status</th>
              <th className="px-3 py-2 font-medium" />
            </tr>
          </thead>
          <tbody>
            {users.map((user) => (
              <UserRow
                key={user.id}
                user={user}
                departments={departments}
                busy={updateUser.isPending}
                onSave={(payload) => updateUser.mutate({ id: user.id, ...payload })}
              />
            ))}
          </tbody>
        </table>
      </div>
      {users.length === 0 && (
        <p className="text-sm text-muted-foreground">
          No users yet. Sign in with Microsoft once to provision the first account.
        </p>
      )}
    </div>
  );
}

function UserRow({
  user,
  departments,
  busy,
  onSave,
}: {
  user: User;
  departments: Department[];
  busy: boolean;
  onSave: (payload: {
    department_id: number | null;
    roles: RoleName[];
    status: string;
  }) => void;
}) {
  return (
    <tr className="border-t border-border">
      <td className="px-3 py-2">{user.name}</td>
      <td className="px-3 py-2">{user.email}</td>
      <td className="px-3 py-2">
        <select
          className="h-9 rounded-md border border-border bg-background px-2"
          defaultValue={user.department_id ?? ""}
          id={`dept-${user.id}`}
        >
          <option value="">Unassigned</option>
          {departments.map((dept) => (
            <option key={dept.id} value={dept.id}>
              {dept.name}
            </option>
          ))}
        </select>
      </td>
      <td className="px-3 py-2">
        <select
          className="h-9 rounded-md border border-border bg-background px-2"
          defaultValue={user.roles?.[0] ?? "staff"}
          id={`role-${user.id}`}
        >
          {ROLES.map((role) => (
            <option key={role} value={role}>
              {role}
            </option>
          ))}
        </select>
      </td>
      <td className="px-3 py-2">
        <select
          className="h-9 rounded-md border border-border bg-background px-2"
          defaultValue={user.status}
          id={`status-${user.id}`}
        >
          <option value="active">active</option>
          <option value="deactivated">deactivated</option>
        </select>
      </td>
      <td className="px-3 py-2">
        <Button
          size="sm"
          variant="secondary"
          disabled={busy}
          onClick={() => {
            const dept = (
              document.getElementById(`dept-${user.id}`) as HTMLSelectElement
            ).value;
            const role = (
              document.getElementById(`role-${user.id}`) as HTMLSelectElement
            ).value as RoleName;
            const status = (
              document.getElementById(`status-${user.id}`) as HTMLSelectElement
            ).value;
            onSave({
              department_id: dept ? Number(dept) : null,
              roles: [role],
              status,
            });
          }}
        >
          Save
        </Button>
      </td>
    </tr>
  );
}

function PermissionDenied() {
  return (
    <div className="rounded-lg border border-border bg-card p-6">
      <h1 className="text-lg font-semibold">Permission denied</h1>
      <p className="mt-1 text-sm text-muted-foreground">
        Only admins can manage users.
      </p>
    </div>
  );
}
