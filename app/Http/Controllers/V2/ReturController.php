<?php

namespace App\Http\Controllers\V2;

use App\Http\Controllers\Controller;
use App\Models\ReturnOrder;
use App\Models\ReturnOrderItem;
use App\Models\Store;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Channel;
use App\Models\MasterProduct;
use App\Models\MarketplaceProduct;
use App\Jobs\PullReturnsFromShopee;
use App\Jobs\PullReturnsFromTiktok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReturController extends Controller
{
    /**
     * Halaman Scanner Penerimaan Retur Gudang V2.
     */
    public function scanIndex(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;

        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        // Retur yang di-scan / di-update hari ini
        $todayReturns = ReturnOrder::with(['store.channel', 'order.customer', 'checkedBy', 'items.orderItem'])
            ->where('tenant_id', $tenantId)
            ->where('is_restocked', true)
            ->whereBetween('updated_at', [$todayStart, $todayEnd])
            ->orderByDesc('updated_at')
            ->limit(20)
            ->get();

        $todayCount = ReturnOrder::where('tenant_id', $tenantId)
            ->where('is_restocked', true)
            ->whereBetween('updated_at', [$todayStart, $todayEnd])
            ->count();

        $todayGoodCount = ReturnOrder::where('tenant_id', $tenantId)
            ->where('is_restocked', true)
            ->where('inspection_status', 'GOOD')
            ->whereBetween('updated_at', [$todayStart, $todayEnd])
            ->count();

        $todayDefectiveCount = ReturnOrder::where('tenant_id', $tenantId)
            ->where('is_restocked', true)
            ->where('inspection_status', 'DEFECTIVE')
            ->whereBetween('updated_at', [$todayStart, $todayEnd])
            ->count();

        $pendingQcCount = ReturnOrder::where('tenant_id', $tenantId)
            ->where('is_restocked', false)
            ->count();

        return view('v2.retur.scan', compact(
            'todayReturns',
            'todayCount',
            'todayGoodCount',
            'todayDefectiveCount',
            'pendingQcCount'
        ));
    }

    /**
     * Cari retur berdasarkan Resi Retur / Return SN / Resi Pesanan / Invoice (AJAX).
     */
    public function scanLookup(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;
        $query = trim($request->input('q', ''));

        if (empty($query)) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan masukkan atau scan barcode nomor resi retur / pesanan.'
            ], 400);
        }

        // 1. Cari ReturnOrder yang cocok
        $returnOrder = ReturnOrder::with([
                'store.channel',
                'order.customer',
                'checkedBy',
                'items.orderItem.marketplaceProduct',
                'items.orderItem.masterProduct'
            ])
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($query) {
                $q->where('return_tracking_number', $query)
                  ->orWhere('return_sn', $query)
                  ->orWhereHas('order', function ($o) use ($query) {
                      $o->where('tracking_number', $query)
                        ->orWhere('order_marketplace_id', $query)
                        ->orWhere('invoice_number', $query)
                        ->orWhere('package_id', $query);
                  });
            })
            ->first();

        // Fallback partial match jika tidak ketemu exact
        if (!$returnOrder) {
            $returnOrder = ReturnOrder::with([
                    'store.channel',
                    'order.customer',
                    'checkedBy',
                    'items.orderItem.marketplaceProduct',
                    'items.orderItem.masterProduct'
                ])
                ->where('tenant_id', $tenantId)
                ->where(function ($q) use ($query) {
                    $q->where('return_tracking_number', 'like', "%{$query}%")
                      ->orWhere('return_sn', 'like', "%{$query}%")
                      ->orWhereHas('order', function ($o) use ($query) {
                          $o->where('tracking_number', 'like', "%{$query}%")
                            ->orWhere('order_marketplace_id', 'like', "%{$query}%")
                            ->orWhere('invoice_number', 'like', "%{$query}%");
                      });
                })
                ->first();
        }

        if ($returnOrder) {
            $items = [];
            foreach ($returnOrder->items as $rItem) {
                $orderItem = $rItem->orderItem;
                $masterProduct = $orderItem?->masterProduct 
                    ?? ($orderItem?->marketplaceProduct?->masterProduct ?? null);

                if (!$masterProduct && $orderItem?->master_product_id) {
                    $masterProduct = MasterProduct::where('tenant_id', $tenantId)->find($orderItem->master_product_id);
                }

                $productImage = $orderItem?->product_image;
                if (!$productImage && $masterProduct) {
                    $productImage = $masterProduct->primary_image_url;
                }

                $items[] = [
                    'id' => $rItem->id,
                    'order_item_id' => $rItem->order_item_id,
                    'product_name' => $orderItem?->product_name ?? 'Produk Retur',
                    'sku' => $orderItem?->sku ?: ($masterProduct?->sku ?? '-'),
                    'quantity' => (int) $rItem->quantity,
                    'price' => (float) ($orderItem?->price ?? 0),
                    'product_image' => $productImage ?: asset('images/no-image.png'),
                    'inspection_status' => $rItem->inspection_status,
                    'inspection_notes' => $rItem->inspection_notes,
                    'current_stock' => $masterProduct ? (int)$masterProduct->stock : null,
                    'master_product_id' => $masterProduct?->id,
                ];
            }

            return response()->json([
                'success' => true,
                'type' => 'return_order',
                'data' => [
                    'id' => $returnOrder->id,
                    'return_sn' => $returnOrder->return_sn,
                    'return_tracking_number' => $returnOrder->return_tracking_number ?: '-',
                    'shipping_provider' => $returnOrder->shipping_provider ?: ($returnOrder->order?->courier ?: '-'),
                    'status' => $returnOrder->status,
                    'reason' => $returnOrder->formatted_reason ?: ($returnOrder->reason ?: 'Tidak ada keterangan alasan'),
                    'raw_reason' => $returnOrder->reason,
                    'refund_amount' => (float) $returnOrder->refund_amount,
                    'is_restocked' => (bool) $returnOrder->is_restocked,
                    'inspection_status' => $returnOrder->inspection_status,
                    'inspection_notes' => $returnOrder->inspection_notes,
                    'checked_by_name' => $returnOrder->checkedBy?->name,
                    'checked_at' => $returnOrder->updated_at ? $returnOrder->updated_at->format('d/m/Y H:i') : null,
                    'store_name' => $returnOrder->store?->store_name ?? '-',
                    'channel_code' => $returnOrder->store?->channel?->code ?? 'other',
                    'channel_name' => $returnOrder->store?->channel?->name ?? 'Marketplace',
                    'order_marketplace_id' => $returnOrder->order?->order_marketplace_id ?? '-',
                    'invoice_number' => $returnOrder->order?->invoice_number ?? '-',
                    'original_tracking_number' => $returnOrder->order?->tracking_number ?? '-',
                    'buyer_name' => $returnOrder->order?->buyer_name ?? ($returnOrder->order?->customer?->name ?? '-'),
                    'buyer_phone' => $returnOrder->order?->buyer_phone ?? '-',
                    'items' => $items,
                ]
            ]);
        }

        // 2. Jika tidak ada di ReturnOrder, cari di Order (Pesanan Asli)
        $order = Order::with(['items.masterProduct', 'items.marketplaceProduct', 'store.channel', 'customer'])
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($query) {
                $q->where('tracking_number', $query)
                  ->orWhere('invoice_number', $query)
                  ->orWhere('order_marketplace_id', $query)
                  ->orWhere('package_id', $query);
            })
            ->first();

        if (!$order) {
            $order = Order::with(['items.masterProduct', 'items.marketplaceProduct', 'store.channel', 'customer'])
                ->where('tenant_id', $tenantId)
                ->where(function ($q) use ($query) {
                    $q->where('tracking_number', 'like', "%{$query}%")
                      ->orWhere('invoice_number', 'like', "%{$query}%")
                      ->orWhere('order_marketplace_id', 'like', "%{$query}%");
                })
                ->first();
        }

        if ($order) {
            $items = [];
            foreach ($order->items as $item) {
                $masterProduct = $item->masterProduct 
                    ?? ($item->marketplaceProduct?->masterProduct ?? null);

                $productImage = $item->product_image;
                if (!$productImage && $masterProduct) {
                    $productImage = $masterProduct->primary_image_url;
                }

                $items[] = [
                    'id' => $item->id,
                    'order_item_id' => $item->id,
                    'product_name' => $item->product_name,
                    'sku' => $item->sku ?: ($masterProduct?->sku ?? '-'),
                    'quantity' => (int) $item->quantity,
                    'price' => (float) $item->price,
                    'product_image' => $productImage ?: asset('images/no-image.png'),
                    'current_stock' => $masterProduct ? (int)$masterProduct->stock : null,
                    'master_product_id' => $masterProduct?->id,
                ];
            }

            return response()->json([
                'success' => true,
                'type' => 'order_only',
                'data' => [
                    'order_id' => $order->id,
                    'order_marketplace_id' => $order->order_marketplace_id ?: '-',
                    'invoice_number' => $order->invoice_number ?: '-',
                    'original_tracking_number' => $order->tracking_number ?: '-',
                    'scanned_tracking' => $query,
                    'store_name' => $order->store?->store_name ?? '-',
                    'channel_code' => $order->store?->channel?->code ?? 'other',
                    'channel_name' => $order->store?->channel?->name ?? 'Marketplace',
                    'buyer_name' => $order->buyer_name ?? ($order->customer?->name ?? '-'),
                    'buyer_phone' => $order->buyer_phone ?? '-',
                    'total_amount' => (float) $order->total_amount,
                    'items' => $items,
                ],
                'message' => 'Pesanan ditemukan di sistem, namun data retur belum ditarik dari marketplace. Anda dapat langsung membuat penerimaan retur.'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => "Data tidak ditemukan untuk barcode: '{$query}'. Pastikan resi retur atau no. pesanan sudah sesuai."
        ], 404);
    }

    /**
     * Proses Penerimaan Retur dari Hasil Scan (AJAX).
     */
    public function scanProcess(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;

        $request->validate([
            'return_order_id' => 'required|integer',
            'overall_status'  => 'required|in:GOOD,DEFECTIVE,MIXED',
            'notes'           => 'nullable|string|max:1000',
            'items'           => 'required|array',
            'items.*.status'  => 'required|in:GOOD,DEFECTIVE',
            'items.*.notes'   => 'nullable|string|max:1000',
        ]);

        $returnOrder = ReturnOrder::where('tenant_id', $tenantId)->findOrFail($request->return_order_id);

        try {
            DB::transaction(function () use ($request, $returnOrder, $tenantId) {
                $retOrder = ReturnOrder::where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->findOrFail($returnOrder->id);

                $retOrder->load(['items.orderItem.marketplaceProduct', 'items.orderItem.masterProduct']);
                $itemsInput = $request->input('items', []);
                $hasGood = false;
                $hasDefective = false;

                foreach ($retOrder->items as $rItem) {
                    $itemData = $itemsInput[$rItem->id] ?? null;
                    $status = $itemData['status'] ?? $request->input('overall_status');
                    if ($status === 'MIXED') {
                        $status = 'GOOD';
                    }
                    $notes = $itemData['notes'] ?? $request->input('notes');

                    if ($status === 'GOOD') {
                        $hasGood = true;
                    } else {
                        $hasDefective = true;
                    }

                    $rItem->update([
                        'inspection_status' => $status,
                        'inspection_notes'  => $notes,
                    ]);

                    // Jika kondisi LAYAK JUAL (GOOD) dan sebelumnya BELUM pernah di-restock
                    if ($status === 'GOOD' && !$retOrder->is_restocked) {
                        $masterProduct = null;
                        if ($rItem->orderItem) {
                            $masterProduct = $rItem->orderItem->masterProduct 
                                ?? ($rItem->orderItem->marketplaceProduct->masterProduct ?? null);

                            if (!$masterProduct && $rItem->orderItem->master_product_id) {
                                $masterProduct = MasterProduct::where('tenant_id', $tenantId)->find($rItem->orderItem->master_product_id);
                            }
                            if (!$masterProduct && $rItem->orderItem->marketplace_product_id) {
                                $mp = MarketplaceProduct::where('tenant_id', $tenantId)->find($rItem->orderItem->marketplace_product_id);
                                if ($mp && $mp->master_product_id) {
                                    $masterProduct = MasterProduct::where('tenant_id', $tenantId)->find($mp->master_product_id);
                                }
                            }
                        }

                        if ($masterProduct) {
                            $masterProduct->recordStockMovement(
                                (int)$rItem->quantity,
                                'in',
                                'Terima Retur Scan (Layak Jual): ' . $retOrder->return_sn . ($notes ? ' - ' . $notes : ''),
                                Auth::id()
                            );
                        }
                    }
                }

                $calculatedOverall = ($hasGood && !$hasDefective) ? 'GOOD' : (($hasDefective && !$hasGood) ? 'DEFECTIVE' : 'GOOD');

                $retOrder->update([
                    'is_restocked'      => true,
                    'inspection_status' => $calculatedOverall,
                    'inspection_notes'  => $request->input('notes'),
                    'checked_by'        => Auth::id(),
                    'status'            => in_array($retOrder->status, ['CLOSED', 'COMPLETED']) ? $retOrder->status : 'COMPLETED',
                ]);
            });

            $returnOrder->refresh()->load(['store.channel', 'checkedBy']);

            return response()->json([
                'success' => true,
                'message' => "Penerimaan retur {$returnOrder->return_sn} berhasil dicatat (" . ($returnOrder->inspection_status === 'GOOD' ? 'Stok produk bertambah' : 'Kondisi rusak/afkir') . ").",
                'data' => [
                    'id'                     => $returnOrder->id,
                    'return_sn'              => $returnOrder->return_sn,
                    'return_tracking_number' => $returnOrder->return_tracking_number,
                    'inspection_status'      => $returnOrder->inspection_status,
                    'store_name'             => $returnOrder->store?->store_name ?? '-',
                    'checked_by_name'        => Auth::user()->name,
                    'checked_at'             => now()->format('H:i:s'),
                ]
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses penerimaan retur: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Buat Retur Manual dari Scan Pesanan Asli (AJAX).
     */
    public function scanCreateManual(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;

        $request->validate([
            'order_id'               => 'required|integer',
            'condition'              => 'required|in:GOOD,DEFECTIVE',
            'notes'                  => 'nullable|string|max:1000',
            'return_tracking_number' => 'nullable|string|max:100',
        ]);

        $order = Order::with('items')->where('tenant_id', $tenantId)->findOrFail($request->order_id);

        try {
            $retOrder = DB::transaction(function () use ($request, $order, $tenantId) {
                $uniqueCode = substr(preg_replace('/[^A-Za-z0-9]/', '', $order->order_marketplace_id ?: $order->invoice_number), -6);
                $returnSn = 'RET-' . date('Ymd') . '-' . ($uniqueCode ?: rand(1000, 9999));

                $suffix = 1;
                while (ReturnOrder::where('tenant_id', $tenantId)->where('return_sn', $returnSn)->exists()) {
                    $returnSn = 'RET-' . date('Ymd') . '-' . ($uniqueCode ?: rand(1000, 9999)) . '-' . $suffix++;
                }

                $returnOrder = ReturnOrder::create([
                    'tenant_id'              => $tenantId,
                    'store_id'               => $order->store_id,
                    'order_id'               => $order->id,
                    'return_sn'              => $returnSn,
                    'return_tracking_number' => $request->return_tracking_number ?: ($order->tracking_number ?: $returnSn),
                    'shipping_provider'      => $order->courier ?: 'Manual Retur',
                    'reason'                 => 'Retur Manual Gudang (' . ($request->notes ?: 'Diterima di gudang') . ')',
                    'status'                 => 'COMPLETED',
                    'refund_amount'          => $order->total_amount,
                    'is_restocked'           => true,
                    'inspection_status'      => $request->condition,
                    'inspection_notes'       => $request->notes,
                    'checked_by'             => Auth::id(),
                ]);

                foreach ($order->items as $oItem) {
                    ReturnOrderItem::create([
                        'return_order_id'   => $returnOrder->id,
                        'order_item_id'     => $oItem->id,
                        'quantity'          => $oItem->quantity,
                        'inspection_status' => $request->condition,
                        'inspection_notes'  => $request->notes,
                    ]);

                    if ($request->condition === 'GOOD') {
                        $masterProduct = $oItem->masterProduct 
                            ?? ($oItem->marketplaceProduct?->masterProduct ?? null);

                        if ($masterProduct) {
                            $masterProduct->recordStockMovement(
                                (int)$oItem->quantity,
                                'in',
                                'Terima Retur Manual (Layak Jual): ' . $returnSn . ($request->notes ? ' - ' . $request->notes : ''),
                                Auth::id()
                            );
                        }
                    }
                }

                return $returnOrder;
            });

            $retOrder->load(['store.channel', 'checkedBy']);

            return response()->json([
                'success' => true,
                'message' => "Retur manual {$retOrder->return_sn} berhasil dibuat dan diterima (" . ($request->condition === 'GOOD' ? 'Stok otomatis bertambah' : 'Kondisi rusak') . ").",
                'data' => [
                    'id'                     => $retOrder->id,
                    'return_sn'              => $retOrder->return_sn,
                    'return_tracking_number' => $retOrder->return_tracking_number,
                    'inspection_status'      => $retOrder->inspection_status,
                    'store_name'             => $retOrder->store?->store_name ?? '-',
                    'checked_by_name'        => Auth::user()->name,
                    'checked_at'             => now()->format('H:i:s'),
                ]
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat retur manual: ' . $e->getMessage()
            ], 500);
        }
    }

    public function index(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;
        $search = $request->query('search');
        $channelId = $request->query('channel_id');
        $storeId = $request->query('store_id');
        $status = $request->query('status');
        $isRestocked = $request->query('is_restocked');

        $query = ReturnOrder::with(['order.customer', 'store.channel', 'items.orderItem.marketplaceProduct.masterProduct'])
            ->where('tenant_id', $tenantId);

        // Filter Search
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('return_sn', 'like', "%{$search}%")
                  ->orWhereHas('order', function ($o) use ($search) {
                      $o->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('order_marketplace_id', 'like', "%{$search}%");
                  });
            });
        }

        // Filter Channel
        if ($channelId) {
            $query->whereHas('store', function ($q) use ($channelId) {
                $q->where('channel_id', $channelId);
            });
        }

        // Filter Toko
        if ($storeId) {
            $query->where('store_id', $storeId);
        }

        // Filter Status Retur
        if ($status) {
            $query->where('status', $status);
        }

        // Filter Inspeksi Gudang (is_restocked)
        if ($isRestocked !== null && $isRestocked !== '') {
            $query->where('is_restocked', $isRestocked);
        }

        $returns = $query->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        // Support data for filters
        $channels = Channel::all();
        $stores = Store::where('tenant_id', $tenantId)->get();
        $statuses = ReturnOrder::where('tenant_id', $tenantId)
            ->whereNotNull('status')
            ->distinct()
            ->pluck('status');

        // Base query for dynamic counts based on applied filters (except status/restocked)
        $baseQuery = ReturnOrder::where('tenant_id', $tenantId);
        if ($search) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('return_sn', 'like', "%{$search}%")
                  ->orWhereHas('order', function ($o) use ($search) {
                      $o->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('order_marketplace_id', 'like', "%{$search}%");
                  });
            });
        }
        if ($channelId) {
            $baseQuery->whereHas('store', function ($q) use ($channelId) {
                $q->where('channel_id', $channelId);
            });
        }
        if ($storeId) {
            $baseQuery->where('store_id', $storeId);
        }

        $totalReturns = (clone $baseQuery)->count();
        $pendingQc = (clone $baseQuery)->where('is_restocked', false)->count();
        $alreadyQc = (clone $baseQuery)->where('is_restocked', true)->count();
        $newRequested = (clone $baseQuery)->where('status', 'REQUESTED')->count();
        $completedClosed = (clone $baseQuery)->where(function ($q) {
            $q->whereIn('status', ['CLOSED', 'COMPLETED', 'SUCCESS', 'REFUNDED'])
              ->orWhere('status', 'like', '%CLOSED%')
              ->orWhere('status', 'like', '%COMPLETED%')
              ->orWhere('status', 'like', '%SUCCESS%')
              ->orWhere('status', 'like', '%REFUNDED%');
        })->count();

        $reasonsStats = ReturnOrder::where('tenant_id', $tenantId)
            ->whereNotNull('reason')
            ->selectRaw('reason, count(*) as count')
            ->groupBy('reason')
            ->orderByDesc('count')
            ->limit(5)
            ->get();

        return view('v2.retur.index', compact(
            'returns',
            'search',
            'channels',
            'stores',
            'statuses',
            'channelId',
            'storeId',
            'status',
            'isRestocked',
            'totalReturns',
            'pendingQc',
            'alreadyQc',
            'newRequested',
            'completedClosed',
            'reasonsStats'
        ));
    }

    public function export(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;
        $search = $request->query('search');
        $channelId = $request->query('channel_id');
        $storeId = $request->query('store_id');
        $status = $request->query('status');
        $isRestocked = $request->query('is_restocked');

        $query = ReturnOrder::with(['order', 'store.channel', 'items.orderItem'])
            ->where('tenant_id', $tenantId);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('return_sn', 'like', "%{$search}%")
                  ->orWhereHas('order', function ($o) use ($search) {
                      $o->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('order_marketplace_id', 'like', "%{$search}%");
                  });
            });
        }
        if ($channelId) {
            $query->whereHas('store', function ($q) use ($channelId) {
                $q->where('channel_id', $channelId);
            });
        }
        if ($storeId) {
            $query->where('store_id', $storeId);
        }
        if ($status) {
            $query->where('status', $status);
        }
        if ($isRestocked !== null && $isRestocked !== '') {
            $query->where('is_restocked', $isRestocked);
        }

        $returns = $query->orderByDesc('created_at')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="data_retur_pesanan_' . date('Ymd_His') . '.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($returns) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, [
                'WAKTU DIBUAT',
                'SN RETUR',
                'CHANNEL',
                'TOKO',
                'INVOICE ASLI',
                'MARKETPLACE ORDER ID',
                'PEMBELI',
                'BARANG YANG DIRETUR',
                'ALASAN RETUR',
                'STATUS RETUR',
                'NOMINAL REFUND',
                'STATUS INSPEKSI GUDANG',
                'CATATAN INSPEKSI'
            ]);

            foreach ($returns as $ret) {
                $itemsStr = '';
                foreach ($ret->items as $rItem) {
                    $itemsStr .= $rItem->quantity . 'x ' . ($rItem->orderItem->product_name ?? 'Item') . '; ';
                }
                $itemsStr = rtrim($itemsStr, '; ');

                $qcStatus = 'Belum QC';
                if ($ret->is_restocked) {
                    $qcStatus = $ret->inspection_status === 'GOOD' ? 'Layak Jual' : 'Rusak / Cacat';
                }

                fputcsv($file, [
                    $ret->created_at ? $ret->created_at->format('Y-m-d H:i:s') : '-',
                    $ret->return_sn,
                    $ret->store->channel->name ?? '-',
                    $ret->store->store_name ?? '-',
                    $ret->order->invoice_number ?? '-',
                    $ret->order->order_marketplace_id ?? '-',
                    $ret->order->buyer_name ?? '-',
                    $itemsStr,
                    $ret->reason ?? '-',
                    $ret->status ?? '-',
                    $ret->refund_amount,
                    $qcStatus,
                    $ret->inspection_notes ?? '-'
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function sync()
    {
        $tenantId = Auth::user()->tenant_id;
        $stores = Store::where('tenant_id', $tenantId)->where('status', 'connected')->get();

        if ($stores->isEmpty()) {
            return back()->with('error', 'Tidak ada toko yang terhubung untuk sinkronisasi retur.');
        }

        foreach ($stores as $store) {
            if ($store->channel && $store->channel->code === 'shopee') {
                PullReturnsFromShopee::dispatchSync($store);
            } elseif ($store->channel && $store->channel->code === 'tiktok') {
                PullReturnsFromTiktok::dispatchSync($store);
            }
        }

        return back()->with('success', 'Berhasil menarik data retur terbaru dari Marketplace.');
    }

    public function restock(Request $request, ReturnOrder $returnOrder)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($returnOrder->tenant_id === $tenantId, 403);

        $request->validate([
            'items' => 'required|array',
            'items.*.inspection_status' => 'required|in:GOOD,DEFECTIVE',
            'items.*.inspection_notes' => 'nullable|string|max:1000',
            'items.*.photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        try {
            DB::transaction(function () use ($request, $returnOrder, $tenantId) {
                $retOrder = ReturnOrder::where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->findOrFail($returnOrder->id);

                if ($retOrder->is_restocked) {
                    throw new \Exception('Barang retur ini sudah dikembalikan ke stok gudang sebelumnya.');
                }

                $retOrder->load(['items.orderItem.marketplaceProduct', 'items.orderItem.masterProduct']);
                $itemInputs = $request->input('items');
                $hasGood = false;

                foreach ($retOrder->items as $rItem) {
                    $input = $itemInputs[$rItem->id] ?? null;
                    if (!$input) continue;

                    $status = $input['inspection_status'];
                    $notes = $input['inspection_notes'] ?? null;

                    $photoPath = null;
                    if ($request->hasFile("items.{$rItem->id}.photo")) {
                        $file = $request->file("items.{$rItem->id}.photo");
                        $photoPath = $file->store('returns', 'public');
                    }

                    $updateData = [
                        'inspection_status' => $status,
                        'inspection_notes' => $notes,
                    ];

                    if ($photoPath) {
                        $updateData['inspection_photo'] = $photoPath;
                    }

                    $rItem->update($updateData);

                    if ($status === 'GOOD') {
                        $hasGood = true;
                        $masterProduct = null;
                        if ($rItem->orderItem) {
                            $masterProduct = $rItem->orderItem->masterProduct 
                                ?? ($rItem->orderItem->marketplaceProduct->masterProduct ?? null);

                            if (!$masterProduct && $rItem->orderItem->master_product_id) {
                                $masterProduct = MasterProduct::where('tenant_id', $tenantId)->find($rItem->orderItem->master_product_id);
                            }
                            if (!$masterProduct && $rItem->orderItem->marketplace_product_id) {
                                $mp = MarketplaceProduct::where('tenant_id', $tenantId)->find($rItem->orderItem->marketplace_product_id);
                                if ($mp && $mp->master_product_id) {
                                    $masterProduct = MasterProduct::where('tenant_id', $tenantId)->find($mp->master_product_id);
                                }
                            }
                        }

                        if ($masterProduct) {
                            $masterProduct->recordStockMovement(
                                (int)$rItem->quantity,
                                'in',
                                'Terima Retur (Layak Jual): ' . $retOrder->return_sn . ($notes ? ' - ' . $notes : ''),
                                Auth::id()
                            );
                        }
                    }
                }

                $overallStatus = $hasGood ? 'GOOD' : 'DEFECTIVE';
                $retOrder->update([
                    'is_restocked' => true,
                    'inspection_status' => $overallStatus,
                    'checked_by' => Auth::id(),
                ]);
            });

            return back()->with('success', 'Hasil pemeriksaan fisik barang retur berhasil disimpan.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function createReplacementOrder(Request $request, ReturnOrder $returnOrder)
    {
        abort_unless($returnOrder->tenant_id === Auth::user()->tenant_id, 403);

        if ($returnOrder->replacement_order_id) {
            return back()->with('error', 'Pesanan pengganti untuk retur ini sudah dibuat sebelumnya.');
        }

        if (!$returnOrder->is_restocked) {
            return back()->with('error', 'Silakan selesaikan pemeriksaan QC terlebih dahulu sebelum mengirim barang pengganti.');
        }

        $originalOrder = $returnOrder->order;
        if (!$originalOrder) {
            return back()->with('error', 'Pesanan asli tidak ditemukan.');
        }

        $replInvoice = 'REPL-' . ($originalOrder->invoice_number ?: $originalOrder->id) . '-' . time();
        $replMarketplaceId = 'REPL-' . ($originalOrder->order_marketplace_id ?: $originalOrder->id);

        $replacementOrder = Order::create([
            'tenant_id' => $returnOrder->tenant_id,
            'store_id' => $returnOrder->store_id,
            'customer_id' => $originalOrder->customer_id,
            'order_marketplace_id' => $replMarketplaceId,
            'invoice_number' => $replInvoice,
            'order_status' => Order::STATUS_READY_TO_SHIP,
            'packing_status' => 'PENDING',
            'buyer_name' => $originalOrder->buyer_name,
            'buyer_phone' => $originalOrder->buyer_phone,
            'shipping_address' => $originalOrder->shipping_address,
            'total_amount' => 0.00,
            'shipping_fee' => 0.00,
            'discount_amount' => 0.00,
            'marketplace_fee' => 0.00,
            'net_amount' => 0.00,
            'courier' => $originalOrder->courier,
            'order_date' => now(),
            'is_stock_deducted' => true,
            'recon_status' => 'resolved',
            'recon_notes' => 'Replacement order for return ' . $returnOrder->return_sn,
        ]);

        foreach ($returnOrder->items as $rItem) {
            $origOrderItem = $rItem->orderItem;
            if (!$origOrderItem) continue;

            $masterProductId = $origOrderItem->master_product_id;
            if (!$masterProductId && $origOrderItem->marketplace_product_id) {
                $mp = MarketplaceProduct::find($origOrderItem->marketplace_product_id);
                if ($mp) {
                    $masterProductId = $mp->master_product_id;
                }
            }

            $newOrderItem = OrderItem::create([
                'order_id' => $replacementOrder->id,
                'marketplace_product_id' => $origOrderItem->marketplace_product_id,
                'master_product_id' => $masterProductId,
                'product_name' => '[PENGGANTI] ' . $origOrderItem->product_name,
                'quantity' => $rItem->quantity,
                'price' => 0.00,
                'total_price' => 0.00,
            ]);

            $masterProduct = $newOrderItem->masterProduct;
            if ($masterProduct) {
                $masterProduct->recordStockMovement(
                    $rItem->quantity,
                    'out',
                    'Kirim Barang Pengganti Retur: ' . $returnOrder->return_sn,
                    Auth::id()
                );
            }
        }

        $returnOrder->update([
            'replacement_order_id' => $replacementOrder->id,
        ]);

        return back()->with('success', 'Pesanan pengganti berhasil dibuat (' . $replInvoice . ') dan otomatis masuk ke antrean pengemasan.');
    }
}
