<?php

namespace App\Http\Controllers\V2;

use App\Http\Controllers\Controller;
use App\Models\DropshipOrder;
use App\Models\DropshipOrderItem;
use App\Models\DropshipOrderPayment;
use App\Models\MasterProduct;
use App\Models\BankAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DropshipOrderController extends Controller
{
    /**
     * Pastikan tabel dropship_orders dan dropship_order_items sudah dibuat di database.
     */
    protected function ensureTableExists(): void
    {
        if (!Schema::hasTable('dropship_orders')) {
            try {
                \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            } catch (\Throwable $e) {}

            if (!Schema::hasTable('dropship_orders')) {
                DB::statement("CREATE TABLE IF NOT EXISTS `dropship_orders` (
                    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                    `tenant_id` bigint(20) unsigned NOT NULL,
                    `user_id` bigint(20) unsigned DEFAULT NULL,
                    `order_number` varchar(50) NOT NULL,
                    `channel_type` varchar(30) NOT NULL DEFAULT 'dropship',
                    `order_date` date NOT NULL,
                    `customer_name` varchar(150) NOT NULL,
                    `customer_phone` varchar(50) DEFAULT NULL,
                    `notes` text DEFAULT NULL,
                    `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
                    `paid_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
                    `payment_status` varchar(30) NOT NULL DEFAULT 'unpaid',
                    `payment_method` varchar(50) DEFAULT NULL,
                    `total_qty` int(11) NOT NULL DEFAULT 0,
                    `status` varchar(30) NOT NULL DEFAULT 'completed',
                    `created_at` timestamp NULL DEFAULT NULL,
                    `updated_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `dropship_orders_order_number_unique` (`order_number`),
                    KEY `dropship_orders_tenant_id_order_date_index` (`tenant_id`,`order_date`),
                    KEY `dropship_orders_tenant_id_channel_type_index` (`tenant_id`,`channel_type`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            }
        }

        if (Schema::hasTable('dropship_orders')) {
            if (!Schema::hasColumn('dropship_orders', 'paid_amount')) {
                try {
                    DB::statement("ALTER TABLE `dropship_orders` ADD COLUMN `paid_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `total_amount`");
                } catch (\Throwable $e) {}
            }
            if (!Schema::hasColumn('dropship_orders', 'payment_status')) {
                try {
                    DB::statement("ALTER TABLE `dropship_orders` ADD COLUMN `payment_status` VARCHAR(30) NOT NULL DEFAULT 'unpaid' AFTER `paid_amount`");
                } catch (\Throwable $e) {}
            }
            if (!Schema::hasColumn('dropship_orders', 'payment_method')) {
                try {
                    DB::statement("ALTER TABLE `dropship_orders` ADD COLUMN `payment_method` VARCHAR(50) NULL AFTER `payment_status`");
                } catch (\Throwable $e) {}
            }
        }

        if (!Schema::hasTable('dropship_order_items')) {
            DB::statement("CREATE TABLE IF NOT EXISTS `dropship_order_items` (
                `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                `dropship_order_id` bigint(20) unsigned NOT NULL,
                `master_product_id` bigint(20) unsigned DEFAULT NULL,
                `product_name` varchar(255) NOT NULL,
                `sku` varchar(100) DEFAULT NULL,
                `quantity` int(11) NOT NULL DEFAULT 1,
                `unit_price` decimal(15,2) NOT NULL DEFAULT 0.00,
                `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
                `created_at` timestamp NULL DEFAULT NULL,
                `updated_at` timestamp NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `dropship_order_items_dropship_order_id_index` (`dropship_order_id`),
                KEY `dropship_order_items_master_product_id_index` (`master_product_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (!Schema::hasTable('dropship_order_payments')) {
            try {
                DB::statement("CREATE TABLE IF NOT EXISTS `dropship_order_payments` (
                    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                    `tenant_id` bigint(20) unsigned NOT NULL,
                    `dropship_order_id` bigint(20) unsigned NOT NULL,
                    `payment_number` varchar(50) NOT NULL,
                    `payment_date` date NOT NULL,
                    `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
                    `payment_method` varchar(50) NOT NULL DEFAULT 'tunai',
                    `payment_destination` varchar(100) DEFAULT NULL,
                    `reference_number` varchar(100) DEFAULT NULL,
                    `notes` text DEFAULT NULL,
                    `created_by` bigint(20) unsigned DEFAULT NULL,
                    `created_at` timestamp NULL DEFAULT NULL,
                    `updated_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    KEY `dropship_order_payments_tenant_id_dropship_order_id_index` (`tenant_id`,`dropship_order_id`),
                    KEY `dropship_order_payments_payment_number_index` (`payment_number`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            } catch (\Throwable $e) {}
        }
    }

    /**
     * Daftar Pesanan Dropship / Lazada.
     */
    public function index(Request $request)
    {
        $this->ensureTableExists();
        $tenantId = Auth::user()->tenant_id;

        $channelType = $request->input('channel_type', 'all');
        $paymentStatus = $request->input('payment_status', 'all');

        $query = DropshipOrder::with(['items.masterProduct', 'user', 'payments'])
            ->where('tenant_id', $tenantId)
            ->orderByDesc('order_date')
            ->orderByDesc('id');

        if ($channelType !== 'all' && !empty($channelType)) {
            $query->where('channel_type', $channelType);
        }

        if ($paymentStatus === 'paid') {
            $query->where(function ($q) {
                $q->where('payment_status', 'paid')
                  ->orWhereRaw('paid_amount >= total_amount AND total_amount > 0');
            });
        } elseif ($paymentStatus === 'unpaid') {
            $query->where(function ($q) {
                $q->where('payment_status', 'unpaid')
                  ->orWhereNull('payment_status')
                  ->orWhereRaw('paid_amount = 0');
            });
        } elseif ($paymentStatus === 'partial') {
            $query->where('payment_status', 'partial')
                  ->whereRaw('paid_amount > 0 AND paid_amount < total_amount');
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('order_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('order_date', '<=', $request->date_to);
        }

        $orders = $query->paginate(20)->withQueryString();

        // Hitung Tab Counts
        $countBase = DropshipOrder::where('tenant_id', $tenantId);
        if ($request->filled('date_from')) $countBase->whereDate('order_date', '>=', $request->date_from);
        if ($request->filled('date_to'))   $countBase->whereDate('order_date', '<=', $request->date_to);
        if ($request->filled('search')) {
            $s = trim($request->search);
            $countBase->where(fn($q) => $q->where('order_number', 'like', "%{$s}%")->orWhere('customer_name', 'like', "%{$s}%"));
        }

        $tabCounts = [
            'all'      => (clone $countBase)->count(),
            'dropship' => (clone $countBase)->where('channel_type', 'dropship')->count(),
            'lazada'   => (clone $countBase)->where('channel_type', 'lazada')->count(),
        ];

        // Summary KPI
        $kpiQuery = clone $query;
        $totalOrdersCount = $kpiQuery->count();
        $totalOmset       = (float) (clone $countBase)->sum('total_amount');
        $totalPaidOmset   = (float) (clone $countBase)->sum('paid_amount');
        $totalUnpaidOmset = max(0, $totalOmset - $totalPaidOmset);
        $totalQty         = (int) (clone $countBase)->sum('total_qty');

        return view('v2.marketing.dropship.index', compact(
            'orders',
            'tabCounts',
            'channelType',
            'paymentStatus',
            'totalOrdersCount',
            'totalOmset',
            'totalPaidOmset',
            'totalUnpaidOmset',
            'totalQty'
        ));
    }

    /**
     * Form Buat Pesanan Dropship Baru.
     */
    public function create(Request $request)
    {
        $this->ensureTableExists();
        $tenantId = Auth::user()->tenant_id;

        $defaultChannel = $request->input('channel_type', 'dropship');
        if (!in_array($defaultChannel, ['dropship', 'lazada'])) {
            $defaultChannel = 'dropship';
        }

        $orderNumber = DropshipOrder::generateOrderNumber($defaultChannel);

        $products = collect();

        $bankAccounts = BankAccount::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('bank_name')
            ->get();

        return view('v2.marketing.dropship.create', compact('defaultChannel', 'orderNumber', 'products', 'bankAccounts'));
    }

    /**
     * Simpan Pesanan Dropship Baru.
     */
    public function store(Request $request)
    {
        $this->ensureTableExists();
        $tenantId = Auth::user()->tenant_id;

        $request->validate([
            'channel_type'   => 'required|in:dropship,lazada',
            'order_date'     => 'required|date',
            'customer_name'  => 'required|string|max:150',
            'customer_phone' => 'nullable|string|max:50',
            'notes'          => 'nullable|string|max:1000',
            'items'          => 'required|array|min:1',
            'items.*.master_product_id' => 'required|exists:master_products,id',
            'items.*.quantity'          => 'required|integer|min:1',
            'items.*.unit_price'        => 'required|numeric|min:0',
            'paid_amount'        => 'nullable|numeric|min:0',
            'payment_method'     => 'nullable|string|max:50',
            'payment_destination'=> 'nullable|string|max:100',
            'reference_number'   => 'nullable|string|max:100',
        ], [
            'customer_name.required' => 'Nama Pelanggan wajib diisi manual.',
            'items.required'         => 'Minimal satu produk pesanan harus diisikan.',
            'items.*.master_product_id.required' => 'Pilih produk pesanan.',
        ]);

        try {
            $createdOrder = null;
            DB::transaction(function () use ($request, $tenantId, &$createdOrder) {
                $orderNumber = DropshipOrder::generateOrderNumber($request->channel_type);
                $totalAmount = 0;
                $totalQty    = 0;
                $itemsData   = [];

                foreach ($request->items as $row) {
                    $product = MasterProduct::where('tenant_id', $tenantId)->find($row['master_product_id']);
                    if (!$product) continue;

                    $qty       = (int) $row['quantity'];
                    $price     = (float) $row['unit_price'];
                    $subtotal  = $qty * $price;
                    $totalAmount += $subtotal;
                    $totalQty    += $qty;

                    $itemsData[] = [
                        'master_product_id' => $product->id,
                        'product_name'      => $product->name,
                        'sku'               => $product->sku,
                        'quantity'          => $qty,
                        'unit_price'        => $price,
                        'subtotal'          => $subtotal,
                    ];
                }

                if (empty($itemsData)) {
                    throw new \Exception('Tidak ada produk yang valid untuk disimpan.');
                }

                $order = DropshipOrder::create([
                    'tenant_id'      => $tenantId,
                    'user_id'        => Auth::id(),
                    'order_number'   => $orderNumber,
                    'channel_type'   => $request->channel_type,
                    'order_date'     => $request->order_date,
                    'customer_name'  => trim($request->customer_name),
                    'customer_phone' => trim($request->customer_phone ?? ''),
                    'notes'          => $request->notes,
                    'total_amount'   => $totalAmount,
                    'paid_amount'    => 0,
                    'payment_status' => 'unpaid',
                    'total_qty'      => $totalQty,
                    'status'         => 'completed',
                ]);

                foreach ($itemsData as $it) {
                    $order->items()->create($it);

                    // Potong stok master product
                    $prod = MasterProduct::find($it['master_product_id']);
                    if ($prod) {
                        $prod->recordStockMovement(
                            $it['quantity'],
                            'out',
                            'Pesanan ' . ucfirst($order->channel_type) . ': ' . $order->order_number,
                            Auth::id()
                        );
                    }
                }

                // Catat pembayaran awal jika ada
                $initPaid = (float) $request->input('paid_amount', 0);
                if ($initPaid > 0) {
                    $paidAmount = min($initPaid, $totalAmount);
                    DropshipOrderPayment::create([
                        'tenant_id'           => $tenantId,
                        'dropship_order_id'   => $order->id,
                        'payment_number'      => DropshipOrderPayment::generatePaymentNumber($tenantId),
                        'payment_date'        => $request->order_date,
                        'amount'              => $paidAmount,
                        'payment_method'      => $request->input('payment_method', 'tunai'),
                        'payment_destination' => $request->input('payment_destination'),
                        'reference_number'    => $request->input('reference_number'),
                        'notes'               => 'Pembayaran awal saat pembuatan pesanan',
                        'created_by'          => Auth::id(),
                    ]);

                    $order->recalculatePaymentStatus();
                }

                $createdOrder = $order;
            });

            return redirect()->route('v2.marketing.dropship.show', $createdOrder->id)
                ->with('success', 'Pesanan ' . ucfirst($request->channel_type) . ' untuk pelanggan "' . $request->customer_name . '" berhasil disimpan!');
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Detail Pesanan Dropship.
     */
    public function show($id)
    {
        $this->ensureTableExists();
        $tenantId = Auth::user()->tenant_id;

        $order = DropshipOrder::with(['items.masterProduct', 'user', 'payments.user'])
            ->where('tenant_id', $tenantId)
            ->findOrFail($id);

        $bankAccounts = BankAccount::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('bank_name')
            ->get();

        return view('v2.marketing.dropship.show', compact('order', 'bankAccounts'));
    }

    /**
     * Form Edit Pesanan Dropship.
     */
    public function edit($id)
    {
        $this->ensureTableExists();
        $tenantId = Auth::user()->tenant_id;

        $order = DropshipOrder::with(['items.masterProduct'])
            ->where('tenant_id', $tenantId)
            ->findOrFail($id);

        $products = collect();

        return view('v2.marketing.dropship.edit', compact('order', 'products'));
    }

    /**
     * Update Pesanan Dropship.
     */
    public function update(Request $request, $id)
    {
        $this->ensureTableExists();
        $tenantId = Auth::user()->tenant_id;

        $order = DropshipOrder::with('items')
            ->where('tenant_id', $tenantId)
            ->findOrFail($id);

        $request->validate([
            'channel_type'   => 'required|in:dropship,lazada',
            'order_date'     => 'required|date',
            'customer_name'  => 'required|string|max:150',
            'customer_phone' => 'nullable|string|max:50',
            'notes'          => 'nullable|string|max:1000',
            'items'          => 'required|array|min:1',
            'items.*.master_product_id' => 'required|exists:master_products,id',
            'items.*.quantity'          => 'required|integer|min:1',
            'items.*.unit_price'        => 'required|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($request, $order, $tenantId) {
                // 1. Kembalikan stok lama
                foreach ($order->items as $oldItem) {
                    if ($oldItem->master_product_id) {
                        $prod = MasterProduct::find($oldItem->master_product_id);
                        if ($prod) {
                            $prod->recordStockMovement(
                                $oldItem->quantity,
                                'in',
                                'Koreksi Edit Pesanan: ' . $order->order_number,
                                Auth::id()
                            );
                        }
                    }
                }

                $order->items()->delete();

                // 2. Alokasikan item baru
                $totalAmount = 0;
                $totalQty    = 0;
                $itemsData   = [];

                foreach ($request->items as $row) {
                    $product = MasterProduct::where('tenant_id', $tenantId)->find($row['master_product_id']);
                    if (!$product) continue;

                    $qty       = (int) $row['quantity'];
                    $price     = (float) $row['unit_price'];
                    $subtotal  = $qty * $price;
                    $totalAmount += $subtotal;
                    $totalQty    += $qty;

                    $itemsData[] = [
                        'master_product_id' => $product->id,
                        'product_name'      => $product->name,
                        'sku'               => $product->sku,
                        'quantity'          => $qty,
                        'unit_price'        => $price,
                        'subtotal'          => $subtotal,
                    ];
                }

                $order->update([
                    'channel_type'   => $request->channel_type,
                    'order_date'     => $request->order_date,
                    'customer_name'  => trim($request->customer_name),
                    'customer_phone' => trim($request->customer_phone ?? ''),
                    'notes'          => $request->notes,
                    'total_amount'   => $totalAmount,
                    'total_qty'      => $totalQty,
                ]);

                foreach ($itemsData as $it) {
                    $order->items()->create($it);

                    // Potong stok produk baru
                    $prod = MasterProduct::find($it['master_product_id']);
                    if ($prod) {
                        $prod->recordStockMovement(
                            $it['quantity'],
                            'out',
                            'Update Pesanan ' . ucfirst($order->channel_type) . ': ' . $order->order_number,
                            Auth::id()
                        );
                    }
                }

                $order->recalculatePaymentStatus();
            });

            return redirect()->route('v2.marketing.dropship.index', ['channel_type' => $order->channel_type])
                ->with('success', 'Pesanan ' . $order->order_number . ' berhasil diperbarui!');
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Hapus Pesanan Dropship.
     */
    public function destroy($id)
    {
        $this->ensureTableExists();
        $tenantId = Auth::user()->tenant_id;

        $order = DropshipOrder::with('items')
            ->where('tenant_id', $tenantId)
            ->findOrFail($id);

        DB::transaction(function () use ($order) {
            // Kembalikan stok produk
            foreach ($order->items as $item) {
                if ($item->master_product_id) {
                    $prod = MasterProduct::find($item->master_product_id);
                    if ($prod) {
                        $prod->recordStockMovement(
                            $item->quantity,
                            'in',
                            'Batal/Hapus Pesanan ' . ucfirst($order->channel_type) . ': ' . $order->order_number,
                            Auth::id()
                        );
                    }
                }
            }

            $order->items()->delete();
            $order->payments()->delete();
            $order->delete();
        });

        return redirect()->route('v2.marketing.dropship.index')
            ->with('success', 'Pesanan ' . $order->order_number . ' berhasil dihapus dan stok produk telah dikembalikan.');
    }

    /**
     * Catat Pembayaran Baru untuk Pesanan Dropship.
     */
    public function storePayment(Request $request, $id)
    {
        $this->ensureTableExists();
        $tenantId = Auth::user()->tenant_id;

        $order = DropshipOrder::where('tenant_id', $tenantId)->findOrFail($id);

        $remaining = max(0, (float) $order->total_amount - (float) $order->paid_amount);

        $request->validate([
            'payment_date'        => 'required|date',
            'amount'              => 'required|numeric|min:1',
            'payment_method'      => 'required|string|max:50',
            'payment_destination' => 'nullable|string|max:100',
            'reference_number'    => 'nullable|string|max:100',
            'notes'               => 'nullable|string|max:500',
        ], [
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.min'      => 'Nominal pembayaran minimal Rp 1.',
        ]);

        $amount = (float) $request->amount;
        if ($remaining > 0 && $amount > ($remaining + 100)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['amount' => 'Nominal pembayaran melebihi sisa tagihan (Sisa: Rp ' . number_format($remaining, 0, ',', '.') . ').']);
        }

        try {
            DB::transaction(function () use ($request, $order, $tenantId, $amount) {
                DropshipOrderPayment::create([
                    'tenant_id'           => $tenantId,
                    'dropship_order_id'   => $order->id,
                    'payment_number'      => DropshipOrderPayment::generatePaymentNumber($tenantId),
                    'payment_date'        => $request->payment_date,
                    'amount'              => $amount,
                    'payment_method'      => $request->payment_method,
                    'payment_destination' => $request->payment_destination,
                    'reference_number'    => $request->reference_number,
                    'notes'               => $request->notes,
                    'created_by'          => Auth::id(),
                ]);

                $order->recalculatePaymentStatus();
            });

            return redirect()->route('v2.marketing.dropship.show', $order->id)
                ->with('success', 'Pembayaran sebesar Rp ' . number_format($amount, 0, ',', '.') . ' berhasil dicatat.');
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => 'Gagal mencatat pembayaran: ' . $e->getMessage()]);
        }
    }

    /**
     * Hapus Riwayat Pembayaran.
     */
    public function destroyPayment(Request $request, $id, $paymentId)
    {
        $this->ensureTableExists();
        $tenantId = Auth::user()->tenant_id;

        $order = DropshipOrder::where('tenant_id', $tenantId)->findOrFail($id);
        $payment = DropshipOrderPayment::where('tenant_id', $tenantId)
            ->where('dropship_order_id', $order->id)
            ->findOrFail($paymentId);

        try {
            DB::transaction(function () use ($payment, $order) {
                $payment->delete();
                $order->recalculatePaymentStatus();
            });

            return redirect()->route('v2.marketing.dropship.show', $order->id)
                ->with('success', 'Data pembayaran ' . $payment->payment_number . ' berhasil dihapus.');
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withErrors(['error' => 'Gagal menghapus pembayaran: ' . $e->getMessage()]);
        }
    }

    /**
     * AJAX Search Produk untuk Form Dropship (Select2 Infinite Scroll, semua produk termasuk bundle).
     */
    public function searchProducts(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;
        $search   = trim($request->input('q', ''));
        $page     = max(1, (int) $request->input('page', 1));
        $perPage  = 30;

        $query = MasterProduct::where('tenant_id', $tenantId)
            ->where(function ($q) {
                $q->where('is_active', true)
                  ->orWhereNull('is_active');
            });

        if (!empty($search)) {
            $terms = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($terms as $term) {
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', '%' . $term . '%')
                      ->orWhere('sku', 'like', '%' . $term . '%')
                      ->orWhere('sku_induk', 'like', '%' . $term . '%');
                });
            }
        }

        $channel = $request->input('channel_type', 'dropship');

        $total    = (clone $query)->count();
        $products = $query->select(['id', 'sku', 'name', 'stock', 'cost_price', 'price', 'lazada_price', 'lazada_dropship_price', 'shopee_dropship_price', 'is_bundle'])
            ->orderBy('name')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $results = $products->map(function ($p) use ($channel) {
            $basePrice   = (float) $p->price;
            $lazadaPrice = (float) ($p->lazada_dropship_price ?: ($p->lazada_price ?: $basePrice));
            $shopeePrice = (float) ($p->shopee_dropship_price ?: $basePrice);
            $activePrice = ($channel === 'lazada') ? $lazadaPrice : $shopeePrice;
            $bundleTag   = $p->is_bundle ? ' [SET]' : '';

            return [
                'id'           => $p->id,
                'text'         => '[' . $p->sku . '] ' . $p->name . $bundleTag . ' (Stok: ' . number_format($p->stock) . ' | Rp ' . number_format($activePrice, 0, ',', '.') . ')',
                'sku'          => $p->sku,
                'name'         => $p->name,
                'cost_price'   => (float) $p->cost_price,
                'price'        => $basePrice,
                'lazada_price' => $lazadaPrice,
                'shopee_price' => $shopeePrice,
                'active_price' => $activePrice,
                'stock'        => (int) $p->stock,
            ];
        });

        return response()->json([
            'results'    => $results,
            'pagination' => [
                'more' => ($page * $perPage) < $total,
            ],
        ]);
    }
}
