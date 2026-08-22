<?php

declare(strict_types=1);

namespace Modules\Demo\Services;

use Modules\Core\Services\Service;
use Modules\Core\ValueObjects\Money;
use Modules\Demo\Models\DemoItem;

/**
 * Business logic lives here, not in the controller — the pattern every
 * future module's services should follow.
 */
final class DemoItemService extends Service
{
    /**
     * @param  array{name: string, quantity: int, unit_price: string|float, notes: string|null}  $data
     */
    public function create(array $data): DemoItem
    {
        return DemoItem::query()->create($this->mapAttributes($data));
    }

    /**
     * @param  array{name: string, quantity: int, unit_price: string|float, notes: string|null}  $data
     */
    public function update(DemoItem $demoItem, array $data): DemoItem
    {
        $demoItem->update($this->mapAttributes($data));

        return $demoItem;
    }

    public function delete(DemoItem $demoItem): void
    {
        $demoItem->delete();
    }

    /**
     * @param  array{name: string, quantity: int, unit_price: string|float, notes: string|null}  $data
     * @return array{name: string, quantity: int, unit_price_cents: Money, notes: string|null}
     */
    private function mapAttributes(array $data): array
    {
        return [
            'name' => $data['name'],
            'quantity' => $data['quantity'],
            'unit_price_cents' => Money::fromDollars($data['unit_price']),
            'notes' => $data['notes'] ?? null,
        ];
    }
}
