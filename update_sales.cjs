const fs = require('fs');
const path = 'app/Http/Controllers/Admin/SalesController.php';
let text = fs.readFileSync(path, 'utf8');

text = text.replace(/use App\\Models\\BranchProductStock;\r?\n/, "use App\\Models\\BranchProductStock;\nuse App\\Models\\Customer;\n");

const createSearch = "        $products = $productsQuery->orderBy('name')->get();\n        \n        return view('admin.sales.create', compact('branches', 'posDevices', 'products'));\n";
const createReplacement = "        $products = $productsQuery->orderBy('name')->get();\n        $customerQuery = Customer::where('company_id', $user->company_id)->where('is_active', true);\n        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');\n        if ($selectedBrandId) {\n            $customerQuery->where('brand_id', $selectedBrandId);\n        }\n        $customers = $customerQuery->orderBy('name')->get();\n        \n        return view('admin.sales.create', compact('branches', 'posDevices', 'products', 'customers'));\n";
if (!text.includes(createSearch)) throw new Error('Create block not found');
text = text.replace(createSearch, createReplacement);

const validationRegex = new RegExp("            'items\\.\\*\\.discount_amount' => 'nullable\\|numeric\\|min:0',\\r?\\n            'payment_method' => 'required\\|in:cash,card,bank,wallet,credit',\\r?\\n            'amount_received' => 'nullable\\|numeric\\|min:0'\\r?\\n        \\\);\\r?\\n");
const validationReplacement = "            'items.*.discount_amount' => 'nullable|numeric|min:0',\n            'payment_method' => 'required|in:cash,card,bank,wallet,credit',\n            'customer_id' => 'required_if:payment_method,credit|exists:customers,id',\n            'amount_received' => 'nullable|numeric|min:0'\n        );\n";
if (!validationRegex.test(text)) throw new Error('Validation block not found');
text = text.replace(validationRegex, validationReplacement);

const branchRegex = new RegExp("        if \(!\\$user->isMasterAdmin\(\) && \\\$branch->company_id !== \\\$user->company_id\) {\\r?\\n            abort\(403, 'Access denied.'\);\\r?\\n        }\\r?\\n\\r?\\n");
const branchReplacement = "        if (!$user->isMasterAdmin() && $branch->company_id !== $user->company_id) {\n            abort(403, 'Access denied.');\n        }\n\n        $isCredit = $validated['payment_method'] === 'credit';\n        $customer = null;\n        if ($isCredit) {\n            $customer = Customer::where('id', $validated['customer_id'])\n                ->where('company_id', $branch->company_id)\n                ->when($branch->brand_id, fn($query) => $query->where('brand_id', $branch->brand_id))\n                ->firstOrFail();\n        }\n\n";
if (!branchRegex.test(text)) throw new Error('Branch block not found');
text = text.replace(branchRegex, branchReplacement);

const saleRegex = new RegExp("            'total_amount' => \\\$totalAmount,\\r?\\n            'payment_status' => 'completed',\\r?\\n            'sale_date' => now\(\),\\r?\\n            'notes' => \\\$validated\\['notes'\\]\\r?\\n        \\\);\\r?\\n");
const saleReplacement = "            'total_amount' => $totalAmount,\n            'payment_method' => $validated['payment_method'],\n            'is_credit_sale' => $isCredit,\n            'customer_id' => $customer?->id,\n            'payment_status' => 'completed',\n            'sale_date' => now(),\n            'notes' => $validated['notes']\n        );\n";
if (!saleRegex.test(text)) throw new Error('Sale create block not found');
text = text.replace(saleRegex, saleReplacement);

const paymentRegex = new RegExp("            \\\$paymentMethod = \\\$validated\\['payment_method'\\] === 'credit' \? 'card' : \\\$validated\\['payment_method'\\];\\r?\\n\\r?\\n            \\\$sale->payments\(\)->create\(\[\\r?\\n                'method' => \\\$paymentMethod,\\r?\\n                'amount' => \\\$totalAmount,\\r?\\n                'status' => 'completed',\\r?\\n                'transaction_date' => now\(\)\\r?\\n            \]\);\\r?\\n\\r?\\n            \\\/// Deduct inventory using recipes \(on completed sale\)\\r?\\n");
const paymentReplacement = "            $paymentMethod = $validated['payment_method'];\n\n            $sale->payments()->create([\n                'method' => $paymentMethod,\n                'amount' => $totalAmount,\n                'status' => 'completed',\n                'transaction_date' => now()\n            ]);\n\n            if ($isCredit && $customer) {\n                $sale->processCreditPayment($customer);\n            }\n\n            // Deduct inventory using recipes (on completed sale)\n";
if (!paymentRegex.test(text)) throw new Error('Payment block not found');
text = text.replace(paymentRegex, paymentReplacement);

fs.writeFileSync(path, text, 'utf8');
console.log('updated');
