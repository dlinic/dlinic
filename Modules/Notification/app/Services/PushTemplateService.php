<?php

declare(strict_types=1);

namespace Modules\Notification\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Notification\Models\PushNotificationTemplate;

class PushTemplateService
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        PushNotificationTemplate::seedDefaultTemplates();
        $buildQuery = static function () use ($filters) {
            $query = PushNotificationTemplate::query()
                ->select([
                    'id',
                    'name',
                    'trigger_key',
                    'target_audience',
                    'title_template',
                    'body_template',
                    'variables_hint',
                    'is_active',
                    'created_at',
                ])
                ->latest();

            if (! empty($filters['audience'])) {
                $query->where('target_audience', $filters['audience']);
            }
            if (! empty($filters['status'])) {
                $query->where('is_active', $filters['status'] === 'active');
            }

            return $query;
        };

        $paginator = $buildQuery()->paginate(10)->withQueryString();
        if ($paginator->total() === 0 && empty($filters['audience']) && empty($filters['status'])) {
            PushNotificationTemplate::seedDefaultTemplates(true);
            $paginator = $buildQuery()->paginate(10)->withQueryString();
        }

        return $paginator;
    }

    public function update(PushNotificationTemplate $template, array $data, bool $isActive): void
    {
        $data['is_active'] = $isActive;
        $template->update($data);
    }

    public function toggle(PushNotificationTemplate $template): bool
    {
        $template->update(['is_active' => ! $template->is_active]);

        return (bool) $template->is_active;
    }
}
