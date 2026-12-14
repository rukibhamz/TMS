import { expect, test } from "@playwright/test";

test.beforeEach(async ({ page }) => {
  const person = {
    id: 7,
    name: "Ada Ejike",
    roles: ["hod"],
    department_id: 1,
    department: { name: "Operations" },
  };
  const task = {
    id: 1,
    title: "Prepare meeting agenda",
    due_date: "2026-12-14",
    baseline_due_date: "2026-12-14",
    status: "in_progress",
    priority: "high",
    goal_id: 1,
    assignee_name: person.name,
    assignee_id: person.id,
    can_update: true,
    can_extend: true,
  };
  const chart = {
    id: 1,
    title: "Workload",
    definition: { measure: "tasks_by_status", chart_type: "bar" },
  };
  await page.clock.setFixedTime(new Date("2026-12-13T23:15:00Z"));
  await page.route("**/*", async (route) => {
    const request = route.request();
    const url = new URL(request.url());
    if (
      !url.pathname.startsWith("/api/") &&
      !url.pathname.startsWith("/sanctum/")
    )
      return route.continue();
    const path = url.pathname.replace("/api/v1/", "");
    let json: unknown = { data: [] };
    if (path === "me") json = { data: person };
    if (path === "tasks")
      json =
        url.searchParams.get("page") === "2"
          ? {
              data: [
                {
                  ...task,
                  id: 2,
                  title: "Check venue availability",
                  status: "blocked",
                  priority: "low",
                  due_date: "2026-12-11",
                },
              ],
            }
          : { data: [task], meta: { last_page: 2 } };
    if (path === "users") json = { data: [person] };
    if (path === "goals")
      json = {
        data: [{ id: 1, title: "Deliver annual meeting", progress: "0.75" }],
      };
    if (path === "tasks/1/complete") {
      task.status = "done";
      json = { data: task };
    }
    if (path === "schedule-items")
      json = {
        data: [
          {
            id: 1,
            date: "2026-12-14",
            start_time: "10:00",
            end_time: "11:00",
            status: "planned",
            description: "Agenda review",
            task_id: 1,
          },
        ],
      };
    if (path === "charts")
      json = { data: request.method() === "POST" ? chart : [chart] };
    if (path === "charts/query" && request.method() === "POST") {
      const key = request.postDataJSON().metric_key;
      json = {
        data:
          key === "kpi_user"
            ? { value: "82.50" }
            : {
                metric_key: key,
                type: "series",
                series:
                  key === "evidence_by_status"
                    ? [
                        { label: "pending", value: "2" },
                        { label: "verified", value: "3" },
                        { label: "returned", value: "1" },
                      ]
                    : [
                        { label: task.status, value: "1" },
                        { label: "blocked", value: "1" },
                      ],
              },
      };
    }
    if (path === "dashboards/1")
      json = { data: { id: 1, name: "Team dashboard" } };
    if (path === "dashboards/1/data")
      json = {
        widgets: [
          {
            id: 1,
            type: "tile",
            title: "Tasks to verify",
            metric: { type: "scalar", value: 17 },
          },
          {
            id: 2,
            type: "rag_table",
            title: "Delivery",
            metric: {
              type: "table",
              columns: ["programme_name", "rag"],
              rows: [{ programme_name: "Annual meeting", rag: "green" }],
            },
          },
        ],
      };
    await route.fulfill({
      json,
      headers: {
        "access-control-allow-origin": "http://127.0.0.1:3179",
        "access-control-allow-credentials": "true",
        "access-control-allow-methods": "OPTIONS,GET,PATCH,POST",
        "access-control-allow-headers": "content-type,accept,x-xsrf-token",
      },
    });
  });
});

for (const width of [375, 768, 1024, 1440]) {
  test(`dashboard, board and schedule at ${width}px`, async ({
    page,
  }, testInfo) => {
    const errors: string[] = [];
    page.on("pageerror", (error) => errors.push(error.message));
    await page.setViewportSize({ width, height: 900 });
    async function checkWidth() {
      expect(
        await page.evaluate(() => document.documentElement.scrollWidth),
      ).toBeLessThanOrEqual(width);
    }
    await page.goto("/dashboard");
    await expect(page.getByText("Agenda review")).toBeVisible();
    await expect(page.getByText("82.50")).toBeVisible();
    await checkWidth();
    await page.screenshot({ path: testInfo.outputPath("dashboard.png") });
    if (width < 1024) {
      const menu = page.getByRole("button", { name: "Open menu" });
      await menu.click();
      await expect(
        page.getByRole("navigation", { name: "Workspace" }),
      ).toBeVisible();
      await page.keyboard.press("Escape");
      await expect(menu).toBeFocused();
    }
    await page.getByRole("link", { name: "Open tasks" }).click();
    await expect(page.getByText("Check venue availability")).toBeVisible();
    if (width < 640)
      await expect(page.getByText("Prepare meeting agenda")).toBeInViewport();
    await checkWidth();
    await page.screenshot({ path: testInfo.outputPath("tasks.png") });
    await page.getByLabel("Search tasks").fill("agenda");
    await page.getByRole("button", { name: "Table" }).click();
    await expect(page.getByText("Check venue availability")).toHaveCount(0);
    await page.getByText("Prepare meeting agenda").click();
    const panel = page.getByRole("dialog");
    await expect(panel.getByText("Original due date")).toBeVisible();
    await panel.getByText("Mark done").click();
    await expect(panel.getByText("Task completed.")).toBeVisible();
    await page.keyboard.press("Escape");
    await expect(panel).toBeHidden();
    await page.goto("/schedule");
    await expect(page.getByText("Agenda review")).toBeVisible();
    await expect(page.getByLabel("Date", { exact: true })).toHaveValue(
      "2026-12-14",
    );
    await checkWidth();
    await page.getByRole("button", { name: "Next week" }).click();
    await expect(page.getByLabel("Date", { exact: true })).toHaveValue(
      "2026-12-21",
    );
    expect(errors).toEqual([]);
  });
}

test("dashboard widgets, chart preview, export and save", async ({ page }) => {
  await page.goto("/dashboards/1");
  await expect(page.getByText("17", { exact: true })).toBeVisible();
  await expect(page.getByText("Annual meeting")).toBeVisible();
  await page.goto("/dashboards/charts");
  await expect(page.getByText("Workload")).toBeVisible();
  await page.getByText("Run query").click();
  await expect(page.getByRole("link", { name: "Export CSV" })).toHaveAttribute(
    "href",
    /charts\/export.csv\?metric_key=tasks_by_status/,
  );
  await page.getByPlaceholder("Chart name").fill("Weekly view");
  const request = page.waitForRequest(
    (req) => req.method() === "POST" && req.url().endsWith("/api/v1/charts"),
  );
  await page.getByRole("button", { name: /save chart/i }).click();
  expect((await request).postDataJSON()).toMatchObject({
    title: "Weekly view",
    definition: { measure: "tasks_by_status", chart_type: "bar" },
  });
});
