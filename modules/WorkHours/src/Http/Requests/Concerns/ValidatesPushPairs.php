<?php

declare(strict_types=1);

namespace Modules\WorkHours\Http\Requests\Concerns;

/**
 * Shared between PreviewWorkHoursPushRequest and
 * ApplyWorkHoursPushRequest — the request shape both endpoints share
 * (a schedule id plus the selected employee/date checkboxes from the
 * schedule page's grid).
 */
trait ValidatesPushPairs
{
    /**
     * @return array<string, mixed>
     */
    protected function pushPairRules(): array
    {
        return [
            'schedule_id' => ['required', 'integer'],
            'pairs' => ['required', 'array', 'min:1'],
            'pairs.*.user_id' => ['required', 'integer'],
            'pairs.*.date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return list<array{user_id: int, date: string}>
     */
    public function pairs(): array
    {
        return collect($this->input('pairs', []))
            ->map(fn (array $pair): array => [
                'user_id' => (int) $pair['user_id'],
                'date' => (string) $pair['date'],
            ])
            ->all();
    }
}
