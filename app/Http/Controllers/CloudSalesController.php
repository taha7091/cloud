<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\SaleItem;
use App\Models\Product;
use App\Models\Customer;
use App\Models\PosDevice;
use App\Models\Payment;
use App\Models\User;
use App\Models\Company;
use App\Models\Branch;
use App\Models\Group;
use App\Models\CloudSale;
use App\Models\CloudSaleItem;
use App\Models\CustomerPayment;
use App\Models\CloudConfiguration;

class CloudSalesController extends Controller
{
    /**
     * Display the cloud sales interface
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $company = $user->company;
        $receiptConfig = CloudConfiguration::firstOrCreate(
            ['company_id' => $user->company_id],
            ['company_name' => $company?->name]
        );

        // Get products for the company
        $products = Product::whereHas('group.division.category.brand', function($query) use ($user) {
            $query->where('company_id', $user->company_id);
        })
        ->with(['category', 'group'])
        ->active()
        ->orderBy('sort_order')
        ->get();

        // Get product groups for filtering
        $groups = Group::whereHas('division.category.brand', function($query) use ($user) {
            $query->where('company_id', $user->company_id);
        })
                      ->where('is_active', true)
                      ->orderBy('sort_order')
                      ->get();

        // Get customers for the company
        $customers = Customer::where('company_id', $user->company_id)
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->get();

        // Get current branch (prefer user's branch, fallback to first company branch)
        $branch = $this->getCurrentBranch($user);

        return view('admin.sales.cloud', compact('products', 'groups', 'customers', 'branch', 'company', 'receiptConfig'));
    }

    /**
     * Update cloud receipt header settings.
     */
    public function updateReceiptSettings(Request $request)
    {
        $user = Auth::user();
        $company = $user->company;

        $validated = $request->validate([
            'company_name' => 'nullable|string|max:255',
            'street_address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'header_line_1' => 'nullable|string|max:255',
            'header_line_2' => 'nullable|string|max:255',
            'header_line_3' => 'nullable|string|max:255',
        ]);

        CloudConfiguration::updateOrCreate(
            ['company_id' => $user->company_id],
            array_merge(['company_name' => $company?->name], $validated)
        );

        return redirect()->route('admin.cloud-sales.index')
            ->with('success', 'Cloud receipt header settings updated successfully.');
    }

    /**
     * Search customers for selection
     */
    public function searchCustomers(Request $request)
    {
        $user = Auth::user();
        $search = $request->get('q', '');

        $customers = Customer::where('company_id', $user->company_id)
                            ->where('is_active', true)
                            ->where(function($query) use ($search) {
                                $query->where('name', 'like', "%{$search}%")
                                      ->orWhere('email', 'like', "%{$search}%")
                                      ->orWhere('phone', 'like', "%{$search}%")
                                      ->orWhere('code', 'like', "%{$search}%");
                            })
                            ->limit(10)
                            ->get(['id', 'code', 'name', 'email', 'phone', 'balance']);

        return response()->json([
            'success' => true,
            'data' => $customers
        ]);
    }

    /**
     * Get customer details
     */
    public function getCustomer($customerId)
    {
        $user = Auth::user();

        $customer = Customer::where('company_id', $user->company_id)
                           ->where('id', $customerId)
                           ->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $customer
        ]);
    }

    /**
     * Process cloud sale
     */
    public function processSale(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,card,bank,wallet,credit',
            'discount_type' => 'nullable|in:percentage,fixed',
            'discount_value' => 'nullable|numeric|min:0',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'notes' => 'nullable|string'
        ]);

        $user = Auth::user();
        $company = $user->company;

        // Validate customer if provided
        $customer = null;
        $isCreditSale = $validated['payment_method'] === 'credit';

        if ($validated['customer_id']) {
            $customer = Customer::where('company_id', $user->company_id)
                               ->where('id', $validated['customer_id'])
                               ->first();

            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer not found'
                ], 404);
            }
        }

        // Require customer for credit sales
        if ($isCreditSale && !$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer selection is required for credit sales'
            ], 400);
        }

        DB::beginTransaction();

        try {
            // Get or create POS device for cloud sales
            $brandId = null;
            if (!empty($validated['items']) && count($validated['items']) > 0) {
                $firstProductId = $validated['items'][0]['product_id'];
                $firstProduct = Product::find($firstProductId);
                if ($firstProduct) {
                    $brandId = $firstProduct->group->division->category->brand->id ?? null;
                }
            }

            $branch = $this->getCurrentBranch($user, $brandId);

            if (!$branch) {
                throw new \Exception("No branch assigned or found for user.");
            }

            $posDevice = $this->getOrCreateCloudPosDevice($user, $branch);

            if (!$posDevice) {
                throw new \Exception("Could not find or create Cloud POS device.");
            }

            // Generate sale number
            $saleNumber = 'CLOUD-' . date('Ymd') . '-' . str_pad(CloudSale::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);

            // Calculate totals
            $subtotal = 0;
            $totalDiscount = 0;
            $taxAmount = 0;

            // Calculate item totals first
            foreach ($validated['items'] as $item) {
                $itemSubtotal = ($item['unit_price'] * $item['quantity']) - ($item['discount_amount'] ?? 0);
                $subtotal += $itemSubtotal;
                $totalDiscount += ($item['discount_amount'] ?? 0);
            }

            // Apply overall discount if specified
            if ($validated['discount_value'] ?? 0 > 0) {
                if (($validated['discount_type'] ?? 'fixed') === 'percentage') {
                    $overallDiscount = $subtotal * ($validated['discount_value'] / 100);
                } else {
                    $overallDiscount = $validated['discount_value'];
                }
                $totalDiscount += $overallDiscount;
            }

            // Calculate tax
            $taxRate = $validated['tax_rate'] ?? ($company->tax_rate ?? 0);
            $taxAmount = ($subtotal - $totalDiscount) * ($taxRate / 100);

            // Final total
            $totalAmount = $subtotal - $totalDiscount + $taxAmount;

            // Check credit limit for credit sales
            if ($isCreditSale && !$this->canSellOnCredit($customer, $totalAmount)) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'message' => 'Customer does not have sufficient credit limit for this sale'
                ], 400);
            }

            // Create sale
            $sale = CloudSale::create([
                'sale_number' => $saleNumber,
                'pos_device_id' => $posDevice->id,
                'branch_id' => $branch->id,
                'user_id' => $user->id,
                'customer_id' => $customer ? $customer->id : null,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $totalDiscount,
                'total_amount' => $totalAmount,
                'payment_method' => $validated['payment_method'],
                'is_credit_sale' => $isCreditSale,
                'sale_date' => now(),
                'payment_status' => $isCreditSale ? 'pending' : 'completed',
                'notes' => $validated['notes'] ?? null,
            ]);

            // Create sale items
            foreach ($validated['items'] as $item) {
                $product = Product::find($item['product_id']);
                $itemTotal = ($item['unit_price'] * $item['quantity']) - ($item['discount_amount'] ?? 0);

                CloudSaleItem::create([
                    'cloud_sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $itemTotal,
                    'discount_amount' => $item['discount_amount'] ?? 0
                ]);
            }

            // Process payment
            if (!$isCreditSale) {
                // Immediate payment for cash/card - create a simple payment record
                // Note: Cloud sales don't use the regular payments table, just mark as completed
                $sale->payment_status = 'completed';
                $sale->save();
            } else {
                // Credit sale - update customer balance
                $customer->balance -= $totalAmount;
                $customer->save();

                $sale->payment_status = 'completed';
                $sale->save();
            }

            // Note: Cloud sales don't deduct inventory as they are separate from regular POS sales

            DB::commit();

            return response()->json([
                'success' => true,
                'data' => [
                    'sale_id' => $sale->id,
                    'sale_number' => $sale->sale_number,
                    'total_amount' => $sale->total_amount,
                    'payment_method' => $sale->payment_method,
                    'is_credit_sale' => $sale->is_credit_sale
                ],
                'message' => 'Sale processed successfully!'
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Failed to process sale: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get current branch for user with optional brand filtering
     */
    private function getCurrentBranch($user, $brandId = null)
    {
        // If user has assigned branch, check if it matches company and brand (if given)
        if ($user->branch_id) {
            $branch = Branch::find($user->branch_id);
            if ($branch && $branch->company_id === $user->company_id) {
                if ($brandId === null || $branch->brand_id == $brandId) {
                    return $branch;
                }
            }
        }

        // Query branches filtered by company and optionally by brand
        $query = Branch::where('company_id', $user->company_id);
        if ($brandId !== null) {
            $query->where('brand_id', $brandId);
        }

        $branch = $query->first();

        // Check if branch found
        if (!$branch) {
            throw new \Exception("No branch found for the user's company" . ($brandId ? " and brand $brandId" : "") . ".");
        }

        return $branch;
    }

    /**
     * Get or create cloud POS device
     */
    private function getOrCreateCloudPosDevice($user, $branch)
    {
        if (!$branch) {
            throw new \Exception("No branch assigned or found for user.");
        }

        $posDevice = PosDevice::where('branch_id', $branch->id)
                             ->where('device_name', 'Cloud POS')
                             ->first();

        if (!$posDevice) {
            $posDevice = PosDevice::create([
                'branch_id' => $branch->id,
                'device_name' => 'Cloud POS',
                'device_serial' => 'CLOUD-' . $branch->id . '-' . time(),
                'status' => 'active'
            ]);
        }

        return $posDevice;
    }

    /**
     * Check if sale can be made on credit
     */
    private function canSellOnCredit($customer, $amount)
    {
        if (!$customer) return false;

        // Allow credit if balance won't go below -1000
        return ($customer->balance - $amount) >= -1000;
    }

    /**
     * Preview cloud sale before processing
     */
    public function previewSale(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,card,bank,wallet,credit',
            'discount_type' => 'nullable|in:percentage,fixed',
            'discount_value' => 'nullable|numeric|min:0',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'notes' => 'nullable|string'
        ]);

        $user = Auth::user();
        $company = $user->company;

        // Get customer details if provided
        $customer = null;
        if ($validated['customer_id']) {
            $customer = Customer::where('company_id', $user->company_id)
                               ->where('id', $validated['customer_id'])
                               ->first();
        }

        // Get branch
        $branch = $this->getCurrentBranch($user);

        // Calculate totals
        $subtotal = 0;
        $totalDiscount = 0;
        $taxAmount = 0;

        $saleItems = [];
        foreach ($validated['items'] as $item) {
            $product = Product::find($item['product_id']);
            $itemSubtotal = ($item['unit_price'] * $item['quantity']) - ($item['discount_amount'] ?? 0);
            $subtotal += $itemSubtotal;
            $totalDiscount += ($item['discount_amount'] ?? 0);

            $saleItems[] = [
                'product' => $product,
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'discount_amount' => $item['discount_amount'] ?? 0,
                'total_amount' => $itemSubtotal
            ];
        }

        // Apply overall discount if specified
        if ($validated['discount_value'] ?? 0 > 0) {
            if (($validated['discount_type'] ?? 'fixed') === 'percentage') {
                $overallDiscount = $subtotal * ($validated['discount_value'] / 100);
            } else {
                $overallDiscount = $validated['discount_value'];
            }
            $totalDiscount += $overallDiscount;
        }

        // Calculate tax
        $taxRate = $validated['tax_rate'] ?? ($company->tax_rate ?? 0);
        $taxAmount = ($subtotal - $totalDiscount) * ($taxRate / 100);

        // Final total
        $totalAmount = $subtotal - $totalDiscount + $taxAmount;

        // Generate preview sale number
        $saleNumber = 'CLOUD-' . date('Ymd') . '-PREVIEW';

        $previewData = [
            'sale_number' => $saleNumber,
            'customer' => $customer,
            'branch' => $branch,
            'company' => $company,
            'user' => $user,
            'items' => $saleItems,
            'subtotal' => $subtotal,
            'discount_amount' => $totalDiscount,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'payment_method' => $validated['payment_method'],
            'is_credit_sale' => $validated['payment_method'] === 'credit',
            'tax_rate' => $taxRate,
            'notes' => $validated['notes'] ?? null,
            'sale_date' => now()
        ];

        return response()->json([
            'success' => true,
            'data' => $previewData
        ]);
    }

    /**
     * Get customer sales history
     */
    public function getCustomerSalesHistory($customerId)
    {
        $user = Auth::user();

        // Verify customer belongs to user's company
        $customer = Customer::where('company_id', $user->company_id)
                           ->where('id', $customerId)
                           ->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found'
            ], 404);
        }

        // Get cloud sales for this customer
        $cloudSales = CloudSale::where('customer_id', $customerId)
                              ->whereHas('branch', function($q) use ($user) {
                                  $q->where('company_id', $user->company_id);
                              })
                              ->with(['user', 'branch'])
                              ->orderBy('sale_date', 'desc')
                              ->get()
                              ->map(function($sale) {
                                  return [
                                      'id' => $sale->id,
                                      'sale_number' => $sale->sale_number,
                                      'sale_date' => $sale->sale_date,
                                      'total_amount' => $sale->total_amount,
                                      'payment_method' => $sale->payment_method,
                                      'payment_status' => $sale->payment_status,
                                      'type' => 'cloud'
                                  ];
                              });

        // Get customer payments
        $payments = CustomerPayment::where('customer_id', $customerId)
                                  ->with('user')
                                  ->orderBy('payment_date', 'desc')
                                  ->get()
                                  ->map(function($payment) {
                                      return [
                                          'id' => $payment->id,
                                          'sale_number' => 'PAY-' . str_pad($payment->id, 6, '0', STR_PAD_LEFT),
                                          'sale_date' => $payment->payment_date,
                                          'total_amount' => -$payment->amount, // Negative for payments
                                          'payment_method' => $payment->method,
                                          'payment_status' => 'payment',
                                          'type' => 'payment'
                                      ];
                                  });

        // Combine and sort by date
        $combined = collect([...$cloudSales, ...$payments])->sortByDesc('sale_date')->values();

        return response()->json([
            'success' => true,
            'data' => $combined
        ]);
    }

    /**
     * Process customer payment
     */
    public function processCustomerPayment(Request $request, $customerId)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:cash,card,bank,wallet',
            'notes' => 'nullable|string',
            'payment_date' => 'required|date'
        ]);

        $user = Auth::user();

        // Verify customer belongs to user's company
        $customer = Customer::where('company_id', $user->company_id)
                           ->where('id', $customerId)
                           ->first();

        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found'
            ], 404);
        }

        DB::beginTransaction();

        try {
            // Create payment record
            $payment = CustomerPayment::create([
                'customer_id' => $customer->id,
                'user_id' => $user->id,
                'amount' => $validated['amount'],
                'method' => $validated['method'],
                'notes' => $validated['notes'] ?? null,
                'payment_date' => $validated['payment_date']
            ]);

            // Update customer balance
            $customer->balance += $validated['amount'];
            $customer->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'data' => $payment,
                'message' => 'Payment processed successfully!'
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Failed to process payment: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get sale receipt
     */
    public function receipt($saleId)
    {
        $user = Auth::user();

        $sale = CloudSale::where('id', $saleId)
                   ->whereHas('branch', function($q) use ($user) {
                       $q->where('company_id', $user->company_id);
                   })
                   ->with(['cloudSaleItems.product', 'customer', 'user', 'branch.company'])
                   ->first();

        if (!$sale) {
            abort(404);
        }

        $receiptConfig = CloudConfiguration::where('company_id', $user->company_id)->first();

        return view('admin.sales.receipt', compact('sale', 'receiptConfig'));
    }
}
