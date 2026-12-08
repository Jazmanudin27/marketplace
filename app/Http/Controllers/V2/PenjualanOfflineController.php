<?php

namespace App\Http\Controllers\V2;

use App\Http\Controllers\Controller;
use App\Models\MasterProduct;
use App\Models\OfflineSale;
use App\Models\OfflineSaleItem;
use App\Models\OfflineSalePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PenjualanOfflineController extends Controller
{
    /**
     * Display V2 Penjualan Offline (POS / Kasir Store) index.
     */
    public function index(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;

        // Auto-heal orphaned PO sales where SPK deleted
        $orphanedSales = OfflineSale::where('tenant_id', $tenantId)
            ->where('is_po', true)
            ->whereIn('status', [OfflineSale::STATUS_SPK_PROCESSING, OfflineSale::STATUS_PENDING_APPROVAL])
            ->whereDoesntHave('spks')
            ->get();

        foreach ($orphanedSales as $orphanedSale) {
            $reverted = ((float) $orphanedSale->paid_amount > 0)
                ? OfflineSale::STATUS_PENDING_SPK
                : OfflineSale::STATUS_WAITING_DP;
            $orphanedSale->update(['status' => $reverted]);
        }

        $query = OfflineSale::with(['user', 'items', 'spks', 'store', 'packer'])
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('sale_number', 'like', "%{$search}%")
                  ->orWhere('buyer_name', 'like', "%{$search}%")
                  ->orWhere('buyer_phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'completed') {
                $query->where('status', OfflineSale::STATUS_COMPLETED);
            } elseif ($request->status === 'pending_spk') {
                $query->whereIn('status', [OfflineSale::STATUS_PENDING_SPK, 'pending_spk', 'belum_spk']);
            } elseif ($request->status === 'spk_diproses') {
                $query->where(function($q) {
                    $q->where('status', OfflineSale::STATUS_SPK_PROCESSING)
                      ->orWhere(function($sub) {
                          $sub->where('status', OfflineSale::STATUS_PENDING_APPROVAL)
                              ->where('is_po', true);
                      });
                });
            } elseif ($request->status === 'waiting_dp') {
                $query->whereIn('status', [OfflineSale::STATUS_WAITING_DP, 'waiting_dp', 'menunggu_dp']);
            } elseif ($request->status === 'cancelled') {
                $query->whereIn('status', [OfflineSale::STATUS_CANCELLED, 'cancelled', 'batal']);
            } elseif ($request->status === 'perlu_follow_up') {
                $query->where('status', OfflineSale::STATUS_WAITING_DP)
                      ->where('paid_amount', '<=', 0)
                      ->whereNotNull('follow_up_date')
                      ->whereDate('follow_up_date', '<', now()->toDateString());
            } elseif ($request->status === 'pending_approval') {
                $query->where('status', OfflineSale::STATUS_PENDING_APPROVAL)
                      ->where('is_po', false);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('packing_status')) {
            if ($request->packing_status === 'verified') {
                $query->whereIn('packing_status', ['verified', 'packed']);
            } elseif ($request->packing_status === 'packing') {
                $query->where('packing_status', 'packing');
            } elseif ($request->packing_status === 'pending') {
                $query->where(function($q) {
                    $q->where('packing_status', 'pending')
                      ->orWhereNull('packing_status');
                });
            }
        }

        if ($request->filled('payment_method')) {
            if ($request->payment_method === 'piutang' || $request->payment_method === 'kredit') {
                $query->where('payment_method', 'piutang');
            } elseif ($request->payment_method === 'tunai') {
                $query->where('payment_method', '!=', 'piutang');
            } else {
                $query->where('payment_method', $request->payment_method);
            }
        }

        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'lunas') {
                $query->where('status', '!=', OfflineSale::STATUS_CANCELLED)
                      ->whereRaw('paid_amount >= grand_total');
            } elseif ($request->payment_status === 'belum_lunas') {
                $query->where('status', '!=', OfflineSale::STATUS_CANCELLED)
                      ->whereRaw('paid_amount < grand_total');
            }
        }

        if ($request->filled('is_po')) {
            if ($request->is_po === '1' || $request->is_po === 'po') {
                $query->where('is_po', true);
            } elseif ($request->is_po === '0' || $request->is_po === 'walk_in') {
                $query->where('is_po', false);
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('sold_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('sold_at', '<=', $request->date_to);
        }

        $sales = $query->paginate(20)->withQueryString();

        // Calculate Tab Counts (Status Tabs)
        $tabCountBase = OfflineSale::where('tenant_id', $tenantId);
        if ($request->filled('date_from')) $tabCountBase->whereDate('sold_at', '>=', $request->date_from);
        if ($request->filled('date_to'))   $tabCountBase->whereDate('sold_at', '<=', $request->date_to);
        if ($request->filled('search')) {
            $s = trim($request->search);
            $tabCountBase->where(function ($q) use ($s) {
                $q->where('sale_number', 'like', "%{$s}%")
                  ->orWhere('buyer_name', 'like', "%{$s}%")
                  ->orWhere('buyer_phone', 'like', "%{$s}%");
            });
        }
        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'lunas') {
                $tabCountBase->where('status', '!=', OfflineSale::STATUS_CANCELLED)->whereRaw('paid_amount >= grand_total');
            } elseif ($request->payment_status === 'belum_lunas') {
                $tabCountBase->where('status', '!=', OfflineSale::STATUS_CANCELLED)->whereRaw('paid_amount < grand_total');
            }
        }

        $tabCounts = [
            '__all__'      => (clone $tabCountBase)->count(),
            'completed'    => (clone $tabCountBase)->where('status', OfflineSale::STATUS_COMPLETED)->count(),
            'pending_spk'  => (clone $tabCountBase)->whereIn('status', [OfflineSale::STATUS_PENDING_SPK, 'pending_spk', 'belum_spk'])->count(),
            'spk_diproses' => (clone $tabCountBase)->where(function($q) {
                                $q->where('status', OfflineSale::STATUS_SPK_PROCESSING)
                                  ->orWhere(function($sub) {
                                      $sub->where('status', OfflineSale::STATUS_PENDING_APPROVAL)->where('is_po', true);
                                  });
                            })->count(),
            'waiting_dp'   => (clone $tabCountBase)->whereIn('status', [OfflineSale::STATUS_WAITING_DP, 'waiting_dp', 'menunggu_dp'])->count(),
            'cancelled'    => (clone $tabCountBase)->whereIn('status', [OfflineSale::STATUS_CANCELLED, 'cancelled', 'batal'])->count(),
        ];

        // Calculate Sub-tab Counts (Payment Status)
        $payCountBase = OfflineSale::where('tenant_id', $tenantId);
        if ($request->filled('date_from')) $payCountBase->whereDate('sold_at', '>=', $request->date_from);
        if ($request->filled('date_to'))   $payCountBase->whereDate('sold_at', '<=', $request->date_to);
        if ($request->filled('status')) {
            if ($request->status === 'completed') {
                $payCountBase->where('status', OfflineSale::STATUS_COMPLETED);
            } elseif ($request->status === 'pending_spk') {
                $payCountBase->whereIn('status', [OfflineSale::STATUS_PENDING_SPK, 'pending_spk', 'belum_spk']);
            } elseif ($request->status === 'spk_diproses') {
                $payCountBase->where(function($q) {
                    $q->where('status', OfflineSale::STATUS_SPK_PROCESSING)
                      ->orWhere(function($sub) {
                          $sub->where('status', OfflineSale::STATUS_PENDING_APPROVAL)->where('is_po', true);
                      });
                });
            } elseif ($request->status === 'waiting_dp') {
                $payCountBase->whereIn('status', [OfflineSale::STATUS_WAITING_DP, 'waiting_dp', 'menunggu_dp']);
            } elseif ($request->status === 'cancelled') {
                $payCountBase->whereIn('status', [OfflineSale::STATUS_CANCELLED, 'cancelled', 'batal']);
            }
        }

        $paymentCounts = [
            '__all__'     => (clone $payCountBase)->count(),
            'lunas'       => (clone $payCountBase)->where('status', '!=', OfflineSale::STATUS_CANCELLED)->whereRaw('paid_amount >= grand_total')->count(),
            'belum_lunas' => (clone $payCountBase)->where('status', '!=', OfflineSale::STATUS_CANCELLED)->whereRaw('paid_amount < grand_total')->count(),
        ];

        // Calculate Packing Counts
        $packCountBase = OfflineSale::where('tenant_id', $tenantId);
        if ($request->filled('date_from')) $packCountBase->whereDate('sold_at', '>=', $request->date_from);
        if ($request->filled('date_to'))   $packCountBase->whereDate('sold_at', '<=', $request->date_to);
        if ($request->filled('status')) {
            $packCountBase->where('status', $request->status);
        }
        $packingCounts = [
            '__all__'   => (clone $packCountBase)->count(),
            'pending'   => (clone $packCountBase)->where(fn($q) => $q->where('packing_status', 'pending')->orWhereNull('packing_status'))->count(),
            'packing'   => (clone $packCountBase)->where('packing_status', 'packing')->count(),
            'verified'  => (clone $packCountBase)->whereIn('packing_status', ['verified', 'packed'])->count(),
        ];

        // Calculate KPI Statistics
        $kpiQuery = OfflineSale::where('tenant_id', $tenantId)
            ->where('status', '!=', OfflineSale::STATUS_CANCELLED);

        if ($request->filled('date_from')) {
            $kpiQuery->whereDate('sold_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $kpiQuery->whereDate('sold_at', '<=', $request->date_to);
        }

        $totalSalesCount = (clone $kpiQuery)->count();
        $totalSalesOmset = (float) (clone $kpiQuery)->sum('grand_total');
        $totalSalesPaid  = (float) (clone $kpiQuery)->sum('paid_amount');
        $totalPiutang    = max(0, $totalSalesOmset - $totalSalesPaid);

        return view('v2.penjualan_offline.index', compact(
            'sales',
            'tabCounts',
            'paymentCounts',
            'packingCounts',
            'totalSalesCount',
            'totalSalesOmset',
            'totalSalesPaid',
            'totalPiutang'
        ));
    }

    /**
     * Cari produk Master untuk Penjualan Offline (POS) via AJAX Select2.
     */
    public function searchProducts(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;
        $search = trim($request->input('q', ''));

        $query = MasterProduct::where('tenant_id', $tenantId)
            ->where('is_active', true);

        if (!empty($search)) {
            $hasBarcode = \Illuminate\Support\Facades\Schema::hasColumn('master_products', 'barcode');
            $query->where(function ($q) use ($search, $hasBarcode) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('sku', 'like', '%' . $search . '%')
                  ->orWhere('sku_induk', 'like', '%' . $search . '%');
                if ($hasBarcode) {
                    $q->orWhere('barcode', 'like', '%' . $search . '%');
                }
            });
        }

        $products = $query->orderBy('name')
            ->limit(100)
            ->get();

        $results = $products->map(function ($p) {
            $price = (float) ($p->selling_price ?? $p->price ?? 0);
            $sku = $p->sku ?: '-';
            $stock = (int) ($p->stock ?? 0);
            $formattedPrice = number_format($price, 0, ',', '.');
            $displayText = "{$p->name} [SKU: {$sku}] - Stok: {$stock} pcs - Rp {$formattedPrice}";

            return [
                'id'            => $p->id,
                'text'          => $displayText,
                'name'          => $p->name,
                'sku'           => $sku,
                'stock'         => $stock,
                'price'         => $price,
                'selling_price' => $price,
                'unit'          => $p->unit ?? 'pcs',
            ];
        });

        return response()->json([
            'success'  => true,
            'results'  => $results,
            'products' => $results,
        ]);
    }

    /**
     * Show form to create new offline POS sale (V2).
     */
    public function create()
    {
        $tenantId = Auth::user()->tenant_id;
        $products = MasterProduct::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(100)
            ->get();

        $customers = \App\Models\Customer::where('tenant_id', $tenantId)
            ->offline()
            ->orderBy('name')
            ->get();

        $bankAccounts = \App\Models\BankAccount::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('bank_name')
            ->get();

        $stores = \App\Models\Store::where('tenant_id', $tenantId)
            ->with('channel')
            ->orderBy('store_name')
            ->get()
            ->groupBy('store_name')
            ->map(function ($group) {
                // Prioritaskan record yang memiliki logo_path
                return $group->sortByDesc(fn($s) => !empty($s->logo_path) ? 1 : 0)->first();
            })
            ->values();

        return view('v2.penjualan_offline.create', compact('products', 'customers', 'bankAccounts', 'stores'));
    }

    /**
     * Store new offline POS sale.
     */
    public function store(Request $request)
    {
        // Bersihkan pemisah ribuan (titik/koma) agar validasi numeric di backend sukses
        $input = $request->all();
        if (isset($input['discount_amount'])) {
            $input['discount_amount'] = (float) preg_replace('/[^0-9]/', '', (string) $input['discount_amount']);
        }
        if (isset($input['paid_amount'])) {
            $input['paid_amount'] = (float) preg_replace('/[^0-9]/', '', (string) $input['paid_amount']);
        }
        if (isset($input['items']) && is_array($input['items'])) {
            foreach ($input['items'] as $k => $item) {
                if (isset($item['unit_price'])) {
                    $input['items'][$k]['unit_price'] = (float) preg_replace('/[^0-9]/', '', (string) $item['unit_price']);
                }
                if (isset($item['quantity'])) {
                    $input['items'][$k]['quantity'] = (int) preg_replace('/[^0-9]/', '', (string) $item['quantity']);
                }
            }
        }
        $request->merge($input);

        try {
            $controller = new \App\Http\Controllers\OfflineSaleController();
            $response = $controller->store($request);

            // Jika OfflineSaleController mengembalikan redirect error / validasi, teruskan langsung (jangan tampilkan notif sukses palsu)
            if ($response instanceof \Illuminate\Http\RedirectResponse) {
                $session = $response->getSession();
                if ($session && ($session->has('errors') || $session->has('error'))) {
                    return $response;
                }
            }

            return redirect()->route('v2.penjualan_offline.index')
                ->with('success', 'Transaksi Penjualan Offline (POS) berhasil disimpan!');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage() ?: 'Gagal menyimpan transaksi penjualan offline.');
        }
    }

    /**
     * Show detail of offline sale.
     */
    public function show($id)
    {
        $tenantId = Auth::user()->tenant_id;
        $sale = OfflineSale::with(['user', 'items.masterProduct', 'payments', 'spks', 'store', 'packer'])
            ->where('tenant_id', $tenantId)
            ->findOrFail($id);

        // Auto-heal data lama: jika nota sudah memiliki pembayaran tercatat (paid_amount > 0)
        // tetapi belum memiliki record detail di offline_sale_payments
        if ((float) $sale->paid_amount > 0 && $sale->payments->isEmpty()) {
            $paymentNumber = OfflineSalePayment::generatePaymentNumber($tenantId);
            $actualPayment = min((float) $sale->paid_amount, (float) $sale->grand_total);
            if ($actualPayment <= 0) {
                $actualPayment = (float) $sale->paid_amount;
            }

            $sale->payments()->create([
                'tenant_id'           => $tenantId,
                'payment_number'      => $paymentNumber,
                'payment_date'        => $sale->sold_at ? Carbon::parse($sale->sold_at)->toDateString() : ($sale->created_at ? Carbon::parse($sale->created_at)->toDateString() : now()->toDateString()),
                'amount'              => $actualPayment,
                'payment_method'      => $sale->payment_method ?: 'tunai',
                'payment_destination' => $sale->payment_destination ?: 'kas_besar',
                'notes'               => 'Pembayaran Kasir Saat Transaksi Dibuat',
                'created_by'          => $sale->user_id ?: Auth::id(),
                'income_id'           => null,
            ]);

            $sale->load('payments');
        }

        $bankAccounts = \App\Models\BankAccount::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('bank_name')
            ->get();

        return view('v2.penjualan_offline.show', compact('sale', 'bankAccounts'));
    }

    /**
     * Show form to edit offline POS sale (V2).
     */
    public function edit($id)
    {
        $tenantId = Auth::user()->tenant_id;
        $offlineSale = OfflineSale::with(['items.masterProduct', 'customer', 'spks'])
            ->where('tenant_id', $tenantId)
            ->findOrFail($id);

        if ($offlineSale->status === OfflineSale::STATUS_CANCELLED) {
            return redirect()->route('v2.penjualan_offline.show', $offlineSale->id)
                ->with('error', 'Transaksi yang telah dibatalkan tidak dapat diedit.');
        }

        $existingProductIds = $offlineSale->items->pluck('master_product_id')->filter()->unique();
        $existingProducts = MasterProduct::where('tenant_id', $tenantId)
            ->whereIn('id', $existingProductIds)
            ->get();

        $otherProducts = MasterProduct::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereNotIn('id', $existingProductIds)
            ->orderBy('name')
            ->limit(100)
            ->get();

        $products = $existingProducts->merge($otherProducts);

        $customers = \App\Models\Customer::where('tenant_id', $tenantId)
            ->offline()
            ->orderBy('name')
            ->get();

        $bankAccounts = \App\Models\BankAccount::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('bank_name')
            ->get();

        $stores = \App\Models\Store::where('tenant_id', $tenantId)
            ->with('channel')
            ->orderBy('store_name')
            ->get()
            ->groupBy('store_name')
            ->map(function ($group) {
                // Prioritaskan record yang memiliki logo_path
                return $group->sortByDesc(fn($s) => !empty($s->logo_path) ? 1 : 0)->first();
            })
            ->values();

        $initialCartItems = $offlineSale->items->map(function ($i) {
            return [
                'id'    => $i->master_product_id,
                'name'  => $i->product_name ?? ($i->masterProduct->name ?? 'Produk POS'),
                'sku'   => $i->sku ?? ($i->masterProduct->sku ?? ''),
                'qty'   => (int) $i->quantity,
                'price' => (float) $i->unit_price,
            ];
        })->values();

        return view('v2.penjualan_offline.edit', compact('offlineSale', 'products', 'customers', 'bankAccounts', 'stores', 'initialCartItems'));
    }

    /**
     * Update existing offline POS sale (V2).
     */
    public function update(Request $request, $id)
    {
        $input = $request->all();
        if (isset($input['discount_amount'])) {
            $input['discount_amount'] = (float) preg_replace('/[^0-9]/', '', (string) $input['discount_amount']);
        }
        if (isset($input['paid_amount'])) {
            $input['paid_amount'] = (float) preg_replace('/[^0-9]/', '', (string) $input['paid_amount']);
        }
        if (isset($input['items']) && is_array($input['items'])) {
            foreach ($input['items'] as $k => $item) {
                if (isset($item['unit_price'])) {
                    $input['items'][$k]['unit_price'] = (float) preg_replace('/[^0-9]/', '', (string) $item['unit_price']);
                }
                if (isset($item['quantity'])) {
                    $input['items'][$k]['quantity'] = (int) preg_replace('/[^0-9]/', '', (string) $item['quantity']);
                }
            }
        }
        $request->merge($input);

        $tenantId = Auth::user()->tenant_id;
        $offlineSale = OfflineSale::where('tenant_id', $tenantId)->findOrFail($id);

        try {
            $controller = new \App\Http\Controllers\OfflineSaleController();
            $response = $controller->update($request, $offlineSale);

            if ($response instanceof \Illuminate\Http\RedirectResponse) {
                $session = $response->getSession();
                if ($session && ($session->has('errors') || $session->has('error'))) {
                    return $response;
                }
            }

            return redirect()->route('v2.penjualan_offline.show', $offlineSale->id)
                ->with('success', "Transaksi #{$offlineSale->sale_number} berhasil diperbarui.");
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage() ?: 'Gagal memperbarui transaksi penjualan offline.');
        }
    }

    /**
     * Cancel an offline sale (V2) with reason and stock restitution.
     */
    public function cancel(Request $request, $id)
    {
        $tenantId = Auth::user()->tenant_id;
        $offlineSale = OfflineSale::where('tenant_id', $tenantId)->findOrFail($id);

        $controller = new \App\Http\Controllers\OfflineSaleController();
        return $controller->cancel($request, $offlineSale);
    }

    /**
     * Simpan verifikasi scan kemas barang untuk penjualan offline (V2).
     */
    public function updateScanKemas(Request $request, $id)
    {
        $tenantId = Auth::user()->tenant_id;
        $offlineSale = OfflineSale::where('tenant_id', $tenantId)->findOrFail($id);

        $controller = new \App\Http\Controllers\OfflineSaleController();
        return $controller->updateScanKemas($request, $offlineSale);
    }
}
