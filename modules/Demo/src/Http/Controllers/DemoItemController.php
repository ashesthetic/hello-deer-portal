<?php

declare(strict_types=1);

namespace Modules\Demo\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Core\Http\Controllers\Controller;
use Modules\Demo\Http\Requests\StoreDemoItemRequest;
use Modules\Demo\Http\Requests\UpdateDemoItemRequest;
use Modules\Demo\Models\DemoItem;
use Modules\Demo\Services\DemoItemService;

final class DemoItemController extends Controller
{
    public function __construct(private readonly DemoItemService $items) {}

    public function index(): View
    {
        $this->authorize('viewAny', DemoItem::class);

        return view('demo::index', [
            'items' => DemoItem::query()->latest()->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', DemoItem::class);

        return view('demo::create');
    }

    public function store(StoreDemoItemRequest $request): RedirectResponse
    {
        $this->authorize('create', DemoItem::class);

        $this->items->create($request->validated());

        return redirect()->route('demo.items.index')->with('success', 'Item created.');
    }

    public function edit(DemoItem $demoItem): View
    {
        $this->authorize('update', $demoItem);

        return view('demo::edit', ['item' => $demoItem]);
    }

    public function update(UpdateDemoItemRequest $request, DemoItem $demoItem): RedirectResponse
    {
        $this->authorize('update', $demoItem);

        $this->items->update($demoItem, $request->validated());

        return redirect()->route('demo.items.index')->with('success', 'Item updated.');
    }

    public function destroy(DemoItem $demoItem): RedirectResponse
    {
        $this->authorize('delete', $demoItem);

        $this->items->delete($demoItem);

        return redirect()->route('demo.items.index')->with('success', 'Item deleted.');
    }
}
