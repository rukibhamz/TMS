"use client";

import {
  Bar,
  BarChart,
  CartesianGrid,
  Legend,
  Line,
  LineChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import { cn } from "@/lib/utils";
import {
  CHART_PALETTE,
  CHART_TEAL,
  inferSeriesKeys,
} from "@/lib/dashboard-utils";
import type { ChartSeriesPoint, ChartVisualType } from "@/types/dashboards";

export function MetricChart({
  series: points,
  type = "bar",
  className,
  height = 280,
}: {
  series: ChartSeriesPoint[];
  type?: ChartVisualType;
  className?: string;
  height?: number;
}) {
  const series = points.map(point => ({
    ...point,
    name: String(point.name ?? point.label ?? "").replaceAll("_", " "),
    value: Number(point.value ?? 0),
  }));
  if (!series.length) {
    return (
      <p className="text-sm text-muted-foreground">
        No series data to chart yet.
      </p>
    );
  }

  const extraKeys = inferSeriesKeys(series);
  const integers = series.every(point => Number.isInteger(point.value));
  const valueKey = extraKeys.length > 0 ? null : "value";

  return (
    <div className={cn("w-full", className)} style={{ minHeight: height }}>
      <ResponsiveContainer width="100%" height={height}>
        {type === "line" ? (
          <LineChart data={series} margin={{ top: 8, right: 8, left: 0, bottom: 0 }}>
            <CartesianGrid strokeDasharray="3 3" className="stroke-border/60" />
            <XAxis
              dataKey="name"
              tick={{ fontSize: 11 }}
              tickLine={false}
              axisLine={false}
            />
            <YAxis allowDecimals={!integers} width={44} tick={{ fontSize: 11 }} tickLine={false} axisLine={false} />
            <Tooltip
              contentStyle={{
                borderRadius: 8,
                border: "1px solid hsl(var(--border))",
                fontSize: 12,
              }}
            />
            {extraKeys.length > 0 ? (
              <>
                <Legend wrapperStyle={{ fontSize: 11 }} />
                {extraKeys.map((key, i) => (
                  <Line
                    key={key}
                    type="monotone"
                    dataKey={key}
                    stroke={CHART_PALETTE[i % CHART_PALETTE.length]}
                    strokeWidth={2}
                    dot={{ r: 3 }}
                  />
                ))}
              </>
            ) : (
              <Line
                type="monotone"
                dataKey={valueKey ?? "value"}
                stroke={CHART_TEAL}
                strokeWidth={2}
                dot={{ r: 3 }}
              />
            )}
          </LineChart>
        ) : (
          <BarChart data={series} margin={{ top: 8, right: 8, left: 0, bottom: 0 }}>
            <CartesianGrid strokeDasharray="3 3" className="stroke-border/60" />
            <XAxis
              dataKey="name"
              tick={{ fontSize: 11 }}
              tickLine={false}
              axisLine={false}
            />
            <YAxis allowDecimals={!integers} width={44} tick={{ fontSize: 11 }} tickLine={false} axisLine={false} />
            <Tooltip
              contentStyle={{
                borderRadius: 8,
                border: "1px solid hsl(var(--border))",
                fontSize: 12,
              }}
            />
            {extraKeys.length > 0 ? (
              <>
                <Legend wrapperStyle={{ fontSize: 11 }} />
                {extraKeys.map((key, i) => (
                  <Bar
                    key={key}
                    dataKey={key}
                    fill={CHART_PALETTE[i % CHART_PALETTE.length]}
                    radius={[4, 4, 0, 0]}
                  />
                ))}
              </>
            ) : (
              <Bar
                dataKey={valueKey ?? "value"}
                fill={CHART_TEAL}
                maxBarSize={56}
                radius={[4, 4, 0, 0]}
              />
            )}
          </BarChart>
        )}
      </ResponsiveContainer>
    </div>
  );
}
