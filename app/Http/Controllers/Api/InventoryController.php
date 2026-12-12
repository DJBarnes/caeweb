<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\TransLog;
use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Inventory items (/inventory/api/items), vendors and the change log. */
class InventoryController extends Controller
{
    public function index(): Collection
    {
        return Item::where('active', true)->orderBy('name')->get()->map(fn (Item $item) => $this->present($item));
    }

    public function store(Request $request): JsonResponse
    {
        $input = $request->validate($this->rules() + ['quantity' => ['required', 'integer', 'min:0']]);

        $item = Item::create($this->withDefaults($input) + ['active' => true]);

        return response()->json($this->present($item), 201);
    }

    /** Edits an item. adjustmentQty is added to (or taken from) the quantity. */
    public function update(Request $request, Item $item): array
    {
        $input = $request->validate($this->rules() + ['adjustmentQty' => ['nullable', 'integer']]);

        $quantity = max(0, $item->quantity + (int) ($input['adjustmentQty'] ?? 0));
        $item->update(['quantity' => $quantity] + $this->withDefaults(collect($input)->except('adjustmentQty')->all()));

        return $this->present($item);
    }

    /** Hides an item; old orders keep showing it. */
    public function destroy(Item $item): array
    {
        $item->update(['active' => false]);

        return $this->present($item);
    }

    public function vendors(): Collection
    {
        return Vendor::orderBy('name')->get();
    }

    public function log(): Collection
    {
        return TransLog::orderBy('created_at')->get();
    }

    public function storeLog(Request $request): JsonResponse
    {
        $input = $request->validate([
            'itemname' => ['required', 'string', 'max:25'],
            'action' => ['required', 'string', 'max:255'],
        ]);

        $entry = TransLog::create($input + ['username' => mb_substr($request->user()->fullname, 0, 30)]);

        return response()->json($entry, 201);
    }

    /** Blank optional fields become '' or 0, as the table needs. */
    private function withDefaults(array $input): array
    {
        return array_merge($input, [
            'description' => $input['description'] ?? '',
            'item_url' => $input['item_url'] ?? '',
            'on_order_quantity' => $input['on_order_quantity'] ?? 0,
        ]);
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:25'],
            'description' => ['nullable', 'string', 'max:100'],
            'vendor_id' => ['required', 'integer', 'exists:vendor,id'],
            'email_threshold' => ['required', 'integer', 'min:0'],
            'item_url' => ['nullable', 'url:http,https', 'max:150'],
            'on_order_quantity' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /** An item as the page expects it: with its vendor's name and a zero adjustment. */
    private function present(Item $item): array
    {
        return $item->only(['id', 'name', 'description', 'quantity', 'vendor_id', 'email_threshold', 'item_url', 'on_order_quantity'])
            + ['vendor_name' => Vendor::whereKey($item->vendor_id)->value('name'), 'adjustmentQty' => 0];
    }
}
