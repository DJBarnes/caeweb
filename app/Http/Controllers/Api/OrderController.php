<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Orders of items from a vendor (/inventory/api/orders), newest first. */
class OrderController extends Controller
{
    public function index(): Collection
    {
        return Order::with('items')->orderByDesc('id')->get()->map(fn (Order $order) => $this->present($order));
    }

    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'vendor_id' => ['required', 'integer', 'exists:vendor,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:item,id'],
            'items.*.order_qty' => ['required', 'integer', 'min:1'],
        ]);

        $order = DB::transaction(function () use ($input) {
            $order = Order::create(['status' => Order::OPEN]);
            foreach ($input['items'] as $line) {
                $order->items()->create(['item_id' => $line['item_id'], 'order_qty' => $line['order_qty']]);
            }

            return $order;
        });

        $this->emailOrder($order->load('items'));

        return response()->json($this->present($order), 201);
    }

    /** Opens or closes an order (status 1 or 0). */
    public function update(Request $request, Order $order): array
    {
        $input = $request->validate(['status' => ['required', 'integer', 'in:0,1']]);
        $order->update($input);

        return $this->present($order->load('items'));
    }

    /** An order as the page expects it: vendor, item count and lines, and open = yes/no. */
    private function present(Order $order): array
    {
        $items = Item::whereIn('id', $order->items->pluck('item_id'))->get()->keyBy('id');
        $vendorId = $items->first()?->vendor_id;

        return [
            'id' => $order->id,
            'created_at' => $order->created_at?->format('Y-m-d H:i:s'),
            'status' => $order->status,
            'open' => $order->status === Order::OPEN ? 'yes' : 'no',
            'vendor_id' => $vendorId,
            'vendor_name' => Vendor::whereKey($vendorId)->value('name'),
            'item_count' => $order->items->count(),
            'items' => $order->items->map(fn (OrderItem $line) => [
                'item_id' => $line->item_id,
                'name' => $items[$line->item_id]->name ?? '',
                'order_qty' => $line->order_qty,
            ])->all(),
        ];
    }

    /**
     * The original emailed new orders to whoever buys supplies. Set
     * CAEWEB_ORDER_EMAIL to turn this on; mail goes to the log by default.
     */
    private function emailOrder(Order $order): void
    {
        $to = config('caeweb.order_email');
        if (! $to) {
            return;
        }

        $order = $this->present($order);
        $lines = ["Here is a list of items, quantities and associated URLs that need to be ordered.", '',
            "Order Number: {$order['id']}", "Vendor Name: {$order['vendor_name']}", 'Items:'];
        foreach ($order['items'] as $line) {
            $url = Item::whereKey($line['item_id'])->value('item_url');
            $lines[] = "\t".str_pad($line['name'], 20).str_pad((string) $line['order_qty'], 10).$url;
        }

        Mail::raw(implode("\n", $lines), fn ($message) => $message->to($to)->subject('CAE Order Created'));
    }
}
