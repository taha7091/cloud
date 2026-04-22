<?php
$path = 'app/Http/Controllers/Admin/SalesController.php';
$text = file_get_contents($path);

$search = "use App\\Models\\BranchProductStock;\n";
$replace = "use App\\Models\\BranchProductStock;\nuse App\\Models\\Customer;\n";
if (strpos($text, $search) === false) {
    echo "Import anchor not found\n";
    exit(1);
}
$text = str_replace($search, $replace, $text);

$search = "        $products = $productsQuery->orderBy('name')->get();\n\n        return view('admin.sales.create', compact('branches', 'posDevices', 'products'));\n";
$replace = "        $products = $productsQuery->orderBy('name')->get();\n        $customerQuery = Customer::where('company_id', $user->company_id)->where('is_active', true);\n        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');\n        if ($selectedBrandId) {\n            $customerQuery->where('brand_id', $selectedBrandId);\n        }\n        $customers = $customerQuery->orderBy('name')->get();\n\n        return view('admin.sales.create', compact('branches', 'posDevices', 'products', 'customers'));\n";
if (strpos($text, $search) === false) {
    echo "Create view block not found\n";
    exit(1);
}
$text = str_replace($search, $replace, $text);

$search = "            'items.*.discount_amount' => 'nullable|numeric|min:0',\n            'payment_method' => 'required|in:cash,card,bank,wallet,credit',\n            'amount_received' => 'nullable|numeric|min:0'\n        ]);\n";
$replace = "            'items.*.discount_amount' => 'nullable|numeric|min:0',\n            'payment_method' => 'required|in:cash,card,bank,wallet,credit',\n            'customer_id' => 'required_if:payment_method,credit|exists:customers,id',\n            'amount_received' => 'nullable|numeric|min:0'\n        ]);\n";
if (strpos($text, $search) === false) {
    echo "Validation block not found\n";
    exit(1);
}
$text = str_replace($search, $replace, $text);

$search = "        if (!$user->isMasterAdmin() && $branch->company_id !== $user->company_id) {\n            abort(403, 'Access denied.');\n        }\n\n";
$replace = "        if (!$user->isMasterAdmin() && $branch->company_id !== $user->company_id) {\n            abort(403, 'Access denied.');\n        }\n\n        $isCredit = $validated['payment_method'] === 'credit';\n        $customer = null;\n        if ($isCredit) {\n            $customer = Customer::where('id', $validated['customer_id'])\n                ->where('company_id', $branch->company_id)\n                ->when($branch->brand_id, fn($query) => $query->where('brand_id', $branch->brand_id))\n                ->firstOrFail();\n        }\n\n";
if (strpos($text, $search) === false) {
    echo "Branch check block not found\n";
    exit(1);
}
$text = str_replace($search, $replace, $text);

$search = "            'total_amount' => $totalAmount,\n            'payment_status' => 'completed',\n            'sale_date' => now(),\n            'notes' => $validated['notes']\n        ]);\n";
$replace = "            'total_amount' => $totalAmount,\n            'payment_method' => $validated['payment_method'],\n            'is_credit_sale' => $isCredit,\n            'customer_id' => $customer?->id,\n            'payment_status' => 'completed',\n            'sale_date' => now(),\n            'notes' => $validated['notes']\n        ]);\n";
if (strpos($text, $search) === false) {
    echo "Sale create block not found\n";
    exit(1);
}
$text = str_replace($search, $replace, $text);

$search = "            $paymentMethod = $validated['payment_method'] === 'credit' ? 'card' : $validated['payment_method'];\n\n            $sale->payments()->create([\n                'method' => $paymentMethod,\n                'amount' => $totalAmount,\n                'status' => 'completed',\n                'transaction_date' => now()\n            ]);\n\n            // Deduct inventory using recipes (on completed sale)\n";
$replace = "            $paymentMethod = $validated['payment_method'];\n\n            $sale->payments()->create([\n                'method' => $paymentMethod,\n                'amount' => $totalAmount,\n                'status' => 'completed',\n                'transaction_date' => now()\n            ]);\n\n            if ($isCredit && $customer) {\n                $sale->processCreditPayment($customer);\n            }\n\n            // Deduct inventory using recipes (on completed sale)\n";
if (strpos($text, $search) === false) {
    echo "Payment block not found\n";
    exit(1);
}
$text = str_replace($search, $replace, $text);

file_put_contents($path, $text);
print "updated\n";
