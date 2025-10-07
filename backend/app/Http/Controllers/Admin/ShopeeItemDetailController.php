<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShopeeItem;
use App\Services\Shopee\ShopeeShopContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShopeeItemDetailController extends Controller
{
    public function __construct(private readonly ShopeeShopContext $shopContext)
    {
    }

    public function __invoke(Request $request, string $item_id): View
    {
        $activeShopId = $this->shopContext->getActiveShopId();

        $item = ShopeeItem::query()
            ->when($activeShopId !== null, fn ($q) => $q->where('shop_id', (int) $activeShopId))
            ->where('item_id', $item_id)
            ->with(['models' => function ($q) {
                $q->orderBy(DB::raw("COALESCE(model_name, '')"))->orderBy('model_id');
            }])
            ->firstOrFail();

        [$minPrice, $maxPrice] = $this->priceRange($item->price_info ?? []);
        $stockTotal = $this->stockTotal($item->stock_info ?? []);

        return view('admin.items.show', [
            'item' => $item,
            'models' => $item->models,
            'priceMin' => $minPrice,
            'priceMax' => $maxPrice,
            'stockTotal' => $stockTotal,
            'images' => $item->images ?? [],
        ]);
    }

    private function priceRange(array $priceInfo): array
    {
        $values = [];
        foreach ($priceInfo as $entry) {
            if (!is_array($entry)) continue;
            foreach (['current_price', 'original_price', 'price'] as $key) {
                if (isset($entry[$key]) && is_numeric($entry[$key])) {
                    $values[] = (float) $entry[$key];
                }
            }
        }
        if (empty($values)) {
            return [null, null];
        }
        return [min($values), max($values)];
    }

    private function stockTotal(array $stockInfo): ?int
    {
        $total = 0;
        $found = false;
        foreach ($stockInfo as $entry) {
            if (!is_array($entry)) continue;
            foreach (['available_stock', 'normal_stock', 'stock'] as $key) {
                if (isset($entry[$key]) && is_numeric($entry[$key])) {
                    $total += (int) $entry[$key];
                    $found = true;
                    break;
                }
            }
        }
        return $found ? $total : null;
    }
}

