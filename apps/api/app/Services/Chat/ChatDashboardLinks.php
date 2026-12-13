<?php

namespace App\Services\Chat;

class ChatDashboardLinks
{
    /**
     * @return list<array{label: string, path: string}>
     */
    public static function forTool(string $toolName, array $args, array $result): array
    {
        $links = match ($toolName) {
            'get_department_summary' => [
                self::link('Department KPI', '/dashboards'),
                isset($args['department_id'])
                    ? self::link('Department KPI detail', '/api/v1/kpi/departments/'.$args['department_id'])
                    : null,
            ],
            'get_staff_kpi' => isset($args['user_id'])
                ? [self::link('Staff KPI', '/kpi/users/'.$args['user_id'])]
                : [],
            'rank_staff' => [
                self::link('Charts', '/dashboards/charts'),
            ],
            'rank_departments' => [
                self::link('Organization dashboard', '/dashboards'),
            ],
            'compare_periods' => [
                self::link('Charts', '/dashboards/charts'),
            ],
            'get_kpi_drivers' => [
                self::link('Charts', '/dashboards/charts'),
            ],
            'list_overdue_tasks' => [
                self::link('Tasks', '/tasks'),
            ],
            'get_goal_progress' => isset($args['goal_id'])
                ? [self::link('Goal', '/goals/'.$args['goal_id'])]
                : [],
            'get_programme_readiness' => isset($args['programme_id'])
                ? [self::link('Programme', '/programmes/'.$args['programme_id'])]
                : [],
            'list_programmes_at_risk' => [
                self::link('Programmes', '/programmes'),
            ],
            'get_scorecard' => isset($args['user_id'])
                ? [self::link('Scorecards', '/scorecards')]
                : [],
            default => [],
        };

        if (isset($result['dashboard_path'])) {
            $links[] = self::link('Related view', (string) $result['dashboard_path']);
        }

        return array_values(array_filter($links));
    }

    /**
     * @return array{label: string, path: string}
     */
    private static function link(string $label, string $path): array
    {
        return ['label' => $label, 'path' => $path];
    }

    /**
     * @param  list<array{label: string, path: string}>  $links
     * @return list<array{label: string, url: string}>
     */
    public static function withBaseUrl(array $links): array
    {
        $base = rtrim((string) config('app.frontend_url', config('app.url')), '/');

        return array_map(
            fn (array $link): array => [
                'label' => $link['label'],
                'url' => str_starts_with($link['path'], 'http')
                    ? $link['path']
                    : $base.$link['path'],
            ],
            $links,
        );
    }
}