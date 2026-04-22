<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Division;
use App\Models\Group;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\InventoryUnit;
use App\Models\InvCategory;
use App\Models\InvDivision;
use App\Models\InvGroup;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ImportController extends Controller
{
    private array $entities = [
        'customers' => [
            'label' => 'Customers',
            'template_file' => 'customers-template.csv',
            'download_name' => 'customers-import-template.csv',
            'column_map' => [
                'brandid' => 'brand_id',
                'companyid' => 'company_id',
                'branchid' => 'branch_id',
                'customergroupid' => 'customer_group_id',
                'groupname' => 'group_name',
                'name' => 'name',
                'code' => 'code',
                'email' => 'email',
                'phone' => 'phone',
                'address' => 'address',
                'city' => 'city',
                'country' => 'country',
                'balance' => 'balance',
                'notes' => 'notes',
                'isactive' => 'is_active',
                'isactive10' => 'is_active',
                'status' => 'is_active',
            ],
        ],
        'products' => [
            'label' => 'Products',
            'template_file' => 'products-template.csv',
            'download_name' => 'products-import-template.csv',
            'column_map' => [
                'brandid' => 'brand_id',
                'groupid' => 'group_id',
                'categoryid' => 'category_id',
                'name' => 'name',
                'description' => 'description',
                'sku' => 'sku',
                'barcode' => 'barcode',
                'price' => 'price',
                'price1' => 'price_1',
                'price2' => 'price_2',
                'price3' => 'price_3',
                'price4' => 'price_4',
                'costprice' => 'cost_price',
                'stockquantity' => 'stock_quantity',
                'stock' => 'stock_quantity',
                'minstocklevel' => 'min_stock_level',
                'sortorder' => 'sort_order',
                'color' => 'color',
                'imageurl' => 'image_url',
                'isactive' => 'is_active',
                'isactive10' => 'is_active',
                'status' => 'is_active',
            ],
        ],
        'inventory-items' => [
            'label' => 'Inventory Items',
            'template_file' => 'inventory-items-template.csv',
            'download_name' => 'inventory-items-import-template.csv',
            'column_map' => [
                'companyid' => 'company_id',
                'branchid' => 'branch_id',
                'brandid' => 'brand_id',
                'groupid' => 'group_id',
                'categoryid' => 'inv_category_id',
                'invcategoryid' => 'inv_category_id',
                'divisionid' => 'inv_division_id',
                'invdivisionid' => 'inv_division_id',
                'supplierid' => 'supplier_id',
                'locationid' => 'location_id',
                'buyingunitid' => 'buying_unit_id',
                'stockunitid' => 'stock_unit_id',
                'usageunitid' => 'usage_unit_id',
                'buyingtostockfactor' => 'buy_to_stock_factor',
                'buytostockfactor' => 'buy_to_stock_factor',
                'stocktousagefactor' => 'stock_to_usage_factor',
                'name' => 'name',
                'code' => 'code',
                'barcode' => 'barcode',
                'costprice' => 'cost_price',
                'currentstock' => 'current_stock',
                'minimumstock' => 'minimum_stock',
                'notes' => 'notes',
                'isactive' => 'is_active',
                'isactive10' => 'is_active',
            ],
        ],
    ];

    public function downloadTemplate(string $entityKey)
    {
        $entity = $this->entities[$entityKey] ?? null;
        if (!$entity) {
            abort(404);
        }

        $file = public_path('templates/' . $entity['template_file']);
        if (!is_file($file)) {
            abort(404, 'Template not available');
        }

        return response()->download($file, $entity['download_name'], [
            'Content-Type' => 'text/csv',
            'Cache-Control' => 'no-cache',
        ]);
    }

    public function import(Request $request, string $entityKey)
    {
        $entity = $this->entities[$entityKey] ?? null;
        if (!$entity) {
            abort(404);
        }

        $request->validate([
            'file' => 'required|file|mimes:csv,txt',
        ]);

        $user = Auth::user();
        $companyId = $user->company_id;
        $brandId = $user->selected_brand_id ?: session('selected_brand_id');
        $branchId = $user->branch_id;

        $file = $request->file('file');
        if (!$file || !$file->isValid()) {
            return redirect()->back()->with('error', 'Uploaded file could not be read.');
        }

        $handle = fopen($file->getRealPath(), 'rb');
        if (!$handle) {
            return redirect()->back()->with('error', 'Unable to read the uploaded file.');
        }

        $rowNumber = 0;
        $headerMap = [];
        $feedback = [];
        $successCount = 0;
        $hasFatalHeader = false;
        $headerDescription = null;

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                $feedback[] = ['type' => 'error', 'message' => 'The uploaded file is empty.'];
                $hasFatalHeader = true;
                $delimiter = ',';
            } else {
                $delimiter = $this->detectDelimiter($firstLine);
                $rowNumber = 1;
                $headerRow = str_getcsv($firstLine, $delimiter);
                $headerRow = $this->sanitizeHeaderRow($headerRow);
                $headerMap = $this->buildHeaderMap($entity, $headerRow);
                if (empty($headerMap)) {
                    $headerDescription = $this->describeHeaderRow($headerRow);
                    $expectedHeaderDescription = $this->describeExpectedHeaders($entity);
                    $normalized = array_map(fn($value) => $this->normalizeHeader($value), $headerRow);
                    Log::debug('Import header mismatch', [
                        'entity' => $entityKey,
                        'headers' => $headerRow,
                        'normalized' => $normalized,
                        'expected' => array_keys($entity['column_map']),
                    ]);
                    $feedback[] = [
                        'type' => 'error',
                        'message' => 'CSV header does not match the expected template. Received: ' . ($headerDescription ?: 'empty header') . '; Expected: ' . $expectedHeaderDescription,
                    ];
                    $hasFatalHeader = true;
                }
            }

            if (!$hasFatalHeader) {
                while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                    $rowNumber++;

                    if ($this->isRowEmpty($row)) {
                        continue;
                    }

                    $mappedRow = $this->mapRow($headerMap, $row);
                    if (empty(array_filter($mappedRow, fn($value) => $value !== null && $value !== ''))) {
                        continue;
                    }

                    $result = $this->processRow($entityKey, $mappedRow, [
                        'company_id' => $companyId,
                        'brand_id' => $brandId,
                        'branch_id' => $branchId,
                    ]);

                    if ($result['status'] === 'error') {
                        $feedback[] = ['type' => 'error', 'message' => "Row {$rowNumber}: {$result['message']}"];
                        continue;
                    }

                    foreach ($result['messages'] ?? [] as $message) {
                        $feedback[] = ['type' => 'warning', 'message' => "Row {$rowNumber}: {$message}"];
                    }

                    $successCount++;
                }
            }
        } finally {
            fclose($handle);
        }

        if ($successCount > 0) {
            session()->flash('success', "{$successCount} {$entity['label']} record" . ($successCount > 1 ? 's' : '') . ' imported.');
        }

        if ($hasFatalHeader) {
            $message = 'Import cancelled because the uploaded CSV header could not be recognized.';
            if ($headerDescription) {
                $message .= ' Received header: ' . $headerDescription;
            }
            if ($expectedHeaderDescription) {
                $message .= ' Expected header: ' . $expectedHeaderDescription;
            }
            session()->flash('error', $message);
        } elseif ($successCount === 0) {
            session()->flash('error', "No {$entity['label']} rows were imported. Please correct the file and try again.");
        }

        if (!empty($feedback)) {
            session()->flash('import_feedback', $feedback);
        }

        return redirect()->back();
    }

    private function buildHeaderMap(array $entity, array $headers): array
    {
        $map = [];
        foreach ($headers as $index => $value) {
            $normalized = $this->normalizeHeader($value);
            if ($normalized === '') {
                continue;
            }
            if (isset($entity['column_map'][$normalized])) {
                $map[$index] = $entity['column_map'][$normalized];
                continue;
            }
            foreach ($entity['column_map'] as $candidate => $field) {
                if ($candidate === $normalized) {
                    $map[$index] = $field;
                    break;
                }
                if (str_starts_with($normalized, $candidate) || str_ends_with($normalized, $candidate)) {
                    $map[$index] = $field;
                    break;
                }
            }
        }
        return $map;
    }

    private function normalizeHeader(?string $value): string
    {
        $value = $value ? trim((string) $value) : '';
        if ($value === '') {
            return '';
        }
        $value = str_replace("\u{FEFF}", '', $value);
        $value = preg_replace('/\s*\([^)]*\)/u', '', $value);
        $value = preg_replace('/\p{Z}+/u', ' ', $value);
        $value = mb_strtolower($value, 'UTF-8');
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if ($ascii !== false) {
            $value = $ascii;
        }
        return preg_replace('/[^a-z0-9]/', '', $value);
    }

    private function sanitizeHeaderRow(array $row): array
    {
        $clean = [];
        foreach ($row as $value) {
            $cell = $value !== null ? trim((string) $value) : '';
            $cell = preg_replace('/^\x{FEFF}+|\\x{FEFF}+$/u', '', $cell);
            $clean[] = $cell;
        }
        return $clean;
    }

    private function describeHeaderRow(array $row): string
    {
        return implode(', ', array_values(array_filter(array_map(fn($value) => trim((string) $value), $row))));
    }

    private function describeExpectedHeaders(array $entity): string
    {
        $headers = $this->loadTemplateHeaderRow($entity);
        if (!empty($headers)) {
            return $this->describeHeaderRow($headers);
        }
        return implode(', ', array_keys($entity['column_map']));
    }

    private function loadTemplateHeaderRow(array $entity): array
    {
        $file = public_path('templates/' . ($entity['template_file'] ?? ''));
        if (!is_file($file)) {
            return [];
        }

        $handle = fopen($file, 'rb');
        if (!$handle) {
            return [];
        }

        try {
            $line = fgets($handle);
            if ($line === false) {
                return [];
            }

            $delimiter = $this->detectDelimiter($line);
            return $this->sanitizeHeaderRow(str_getcsv($line, $delimiter));
        } finally {
            fclose($handle);
        }
    }
    private function detectDelimiter(string $line): string
    {
        $candidates = [
            ',' => substr_count($line, ','),
            ';' => substr_count($line, ';'),
            "\t" => substr_count($line, "\t"),
            '|' => substr_count($line, '|'),
        ];

        arsort($candidates);
        foreach ($candidates as $delimiter => $count) {
            if ($count > 0) {
                return $delimiter;
            }
        }

        return ',';
    }

    private function mapRow(array $headerMap, array $cells): array
    {
        $mapped = [];
        foreach ($headerMap as $index => $key) {
            $value = $cells[$index] ?? null;
            $mapped[$key] = $value !== null ? trim((string) $value) : '';
        }
        return $mapped;
    }

    private function isRowEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (($cell !== null) && trim((string) $cell) !== '') {
                return false;
            }
        }
        return true;
    }

    private function processRow(string $entityKey, array $row, array $context): array
    {
        return match ($entityKey) {
            'customers' => $this->processCustomerRow($row, $context),
            'products' => $this->processProductRow($row, $context),
            'inventory-items' => $this->processInventoryRow($row, $context),
            default => ['status' => 'error', 'message' => 'Unsupported entity'],
        };
    }

    private function processCustomerRow(array $row, array $context): array
    {
        $warnings = [];
        $name = $row['name'] ?? '';
        if (trim($name) === '') {
            return ['status' => 'error', 'message' => 'Customer name is required.'];
        }

        $companyId = $this->parseInteger($row['company_id']) ?? $context['company_id'];
        $brandId = $this->parseInteger($row['brand_id']) ?? $context['brand_id'];
        $branchId = $this->parseInteger($row['branch_id']) ?? $context['branch_id'];
        $customerGroupId = $this->parseInteger($row['customer_group_id']);

        if (!$companyId) {
            return ['status' => 'error', 'message' => 'Company ID is required for customers.'];
        }
        if (!$brandId) {
            return ['status' => 'error', 'message' => 'Brand ID is required for customers.'];
        }

        $customerData = [
            'company_id' => $companyId,
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'name' => $name,
            'code' => $row['code'] ?: null,
            'email' => $row['email'] ?: null,
            'phone' => $row['phone'] ?: null,
            'address' => $row['address'] ?: null,
            'city' => $row['city'] ?: null,
            'country' => $row['country'] ?: null,
            'balance' => $this->parseDecimal($row['balance']),
            'notes' => $row['notes'] ?: null,
            'is_active' => $this->normalizeBoolean($row['is_active'], true),
        ];

        if ($customerGroupId) {
            $customerData['customer_group_id'] = $customerGroupId;
        } elseif (!empty($row['group_name'])) {
            $group = $this->findCustomerGroup($row['group_name']);
            if ($group) {
                $customerData['customer_group_id'] = $group->id;
            } else {
                $warnings[] = "Customer group '{$row['group_name']}' not found.";
            }
        }

        $query = Customer::where('company_id', $companyId)->where('brand_id', $brandId);
        if (!empty($customerData['code'])) {
            $query->where('code', $customerData['code']);
        } else {
            $query->where('name', $customerData['name']);
        }

        $existing = $query->first();
        if ($existing) {
            $existing->update($customerData);
        } else {
            Customer::create($customerData);
        }

        return ['status' => 'success', 'messages' => $warnings];
    }

    private function processProductRow(array $row, array $context): array
    {
        $warnings = [];
        $name = $row['name'] ?? '';
        if (trim($name) === '') {
            return ['status' => 'error', 'message' => 'Product name is required.'];
        }

        $brandId = $this->parseInteger($row['brand_id']) ?? $context['brand_id'];
        if (!$brandId) {
            return ['status' => 'error', 'message' => 'Brand ID is required for products.'];
        }

        $categoryId = $this->parseInteger($row['category_id']);
        $category = null;
        if ($categoryId) {
            $category = Category::find($categoryId);
            if (!$category) {
                $warnings[] = "Category ID '{$row['category_id']}' not found.";
            }
        }

        $division = null;
        if (!empty($row['division'])) {
            $division = $this->findProductDivision($row['division']);
            if (!$division) {
                $warnings[] = "Division '{$row['division']}' not found.";
            }
        }

        $group = null;
        if (!empty($row['group_id'])) {
            $group = $this->findProductGroupById($row['group_id'], $context);
            if (!$group) {
                $warnings[] = "Product group ID '{$row['group_id']}' not found.";
            }
        }

        $productData = [
            'brand_id' => $brandId,
            'name' => $name,
            'description' => $row['description'] ?: null,
            'sku' => $row['sku'] ?: null,
            'barcode' => $row['barcode'] ?: null,
            'category_id' => $category ? $category->id : null,
            'group_id' => $group ? $group->id : null,
            'price' => $this->parseDecimal($row['price']),
            'price_1' => $this->parseDecimal($row['price_1']),
            'price_2' => $this->parseDecimal($row['price_2']),
            'price_3' => $this->parseDecimal($row['price_3']),
            'price_4' => $this->parseDecimal($row['price_4']),
            'cost_price' => $this->parseDecimal($row['cost_price']),
'stock_quantity' => $this->parseInteger($row['stock_quantity']),
            'min_stock_level' => $this->parseInteger($row['min_stock_level']),
            'sort_order' => $this->parseInteger($row['sort_order']),
            'color' => $row['color'] ?: null,
            'image_url' => $row['image_url'] ?: null,
            'is_active' => $this->normalizeBoolean($row['is_active'], true),
        ];

        $query = Product::where('brand_id', $brandId);
        if (!empty($productData['sku'])) {
            $query->where('sku', $productData['sku']);
        } else {
            $query->where('name', $productData['name']);
        }

        $existing = $query->first();
        if ($existing) {
            $existing->update($productData);
        } else {
            Product::create($productData);
        }

        return ['status' => 'success', 'messages' => $warnings];
    }

    private function processInventoryRow(array $row, array $context): array
    {
        $warnings = [];
        $name = $row['name'] ?? '';
        if (trim($name) === '') {
            return ['status' => 'error', 'message' => 'Inventory item name is required.'];
        }

        $companyId = $this->parseInteger($row['company_id']) ?? $context['company_id'];
        $brandId = $this->parseInteger($row['brand_id']) ?? $context['brand_id'];
        $branchId = $this->parseInteger($row['branch_id']) ?? $context['branch_id'];

        if (!$companyId || !$brandId) {
            return ['status' => 'error', 'message' => 'Company and brand IDs are required for inventory items.'];
        }

        $category = null;
        if ($id = $this->parseInteger($row['inv_category_id'])) {
            $category = InvCategory::find($id);
            if (!$category) {
                $warnings[] = "Inventory category ID '{$row['inv_category_id']}' not found.";
            }
        }

        $division = null;
        if ($id = $this->parseInteger($row['inv_division_id'])) {
            $division = InvDivision::find($id);
            if (!$division) {
                $warnings[] = "Inventory division ID '{$row['inv_division_id']}' not found.";
            }
        }

        $group = null;
        if (!empty($row['group_id'])) {
            $group = $this->findInventoryGroupById($row['group_id'], $context);
            if (!$group) {
                $warnings[] = "Inventory group ID '{$row['group_id']}' not found.";
            }
        }

        $supplier = null;
        if (!empty($row['supplier_id'])) {
            $supplier = $this->findSupplierById($row['supplier_id'], $context);
            if (!$supplier) {
                $warnings[] = "Supplier ID '{$row['supplier_id']}' not found.";
            }
        }

        $location = null;
        if (!empty($row['location_id'])) {
            $location = $this->findInventoryLocationById($row['location_id'], $context);
            if (!$location) {
                $warnings[] = "Location ID '{$row['location_id']}' not found.";
            }
        }

        $buyingUnit = $this->resolveInventoryUnit($row['buying_unit_id'] ?? null, $row['buying_unit'] ?? null, $context, 'Buying unit', $warnings);
        $stockUnit = $this->resolveInventoryUnit($row['stock_unit_id'] ?? null, $row['stock_unit'] ?? null, $context, 'Stock unit', $warnings);
        $usageUnit = $this->resolveInventoryUnit($row['usage_unit_id'] ?? null, $row['usage_unit'] ?? null, $context, 'Usage unit', $warnings);

        $inventoryData = [
            'company_id' => $companyId,
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'name' => $name,
            'code' => $row['code'] ?: null,
            'barcode' => $row['barcode'] ?: null,
            'inv_category_id' => $category->id ?? null,
            'inv_division_id' => $division->id ?? null,
            'inv_group_id' => $group->id ?? null,
            'supplier_id' => $supplier->id ?? null,
            'location_id' => $location->id ?? null,
            'buying_unit_id' => $buyingUnit->id ?? null,
            'stock_unit_id' => $stockUnit->id ?? null,
            'usage_unit_id' => $usageUnit->id ?? null,
            'buy_to_stock_factor' => $this->parseDecimal($row['buy_to_stock_factor']),
            'stock_to_usage_factor' => $this->parseDecimal($row['stock_to_usage_factor']),
            'cost_price' => $this->parseDecimal($row['cost_price']),
            'current_stock' => $this->parseDecimal($row['current_stock']),
            'minimum_stock' => $this->parseDecimal($row['minimum_stock']),
            'notes' => $row['notes'] ?: null,
            'is_active' => $this->normalizeBoolean($row['is_active'], true),
        ];

        $query = InventoryItem::where('company_id', $companyId)->where('brand_id', $brandId);
        if (!empty($inventoryData['code'])) {
            $query->where('code', $inventoryData['code']);
        } else {
            $query->where('name', $inventoryData['name']);
        }

        $existing = $query->first();
        if ($existing) {
            $existing->update($inventoryData);
        } else {
            InventoryItem::create($inventoryData);
        }

        return ['status' => 'success', 'messages' => $warnings];
    }

    private function resolveInventoryUnit($id, $name, array $context, string $label, array &$warnings)
    {
        if ($id) {
            $unit = $this->findInventoryUnitById($id, $context);
            if (!$unit) {
                $warnings[] = "{$label} ID '{$id}' not found.";
            }
            return $unit;
        }

        if ($name) {
            $unit = $this->findInventoryUnit($name, $context);
            if (!$unit) {
                $warnings[] = "{$label} '{$name}' not found.";
            }
            return $unit;
        }

        return null;
    }

    private function normalizeBoolean($value, bool $default = true): bool
    {
        if ($value === null || $value === '') {
            return $default;
        }

        $clean = strtolower(trim((string) $value));
        if (in_array($clean, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }

        if (in_array($clean, ['1', 'true', 'yes', 'on'], true)) {
            return true;
        }

        return $default;
    }

    private function parseDecimal($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $clean = str_replace([',', ' '], '', trim((string) $value));
        return is_numeric($clean) ? (float) $clean : null;
    }

    private function parseInteger($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $clean = str_replace([',', ' '], '', trim((string) $value));
        return is_numeric($clean) ? (int) $clean : null;
    }

    private function findCustomerGroup(string $value): ?CustomerGroup
    {
        return CustomerGroup::forCurrentUserBrand()
            ->whereRaw('LOWER(name) = ?', [strtolower($value)])
            ->first();
    }

private function findProductGroupById($value, array $context): ?Group
    {
        if (!$value) {
            return null;
        }

        return Group::where('id', $value)
            ->forCurrentUserBrand()
            ->first();
    }

    private function findProductGroup(string $value): ?Group
    {
        return Group::forCurrentUserBrand()
            ->whereRaw('LOWER(name) = ?', [strtolower($value)])
            ->first();
    }

    private function findProductDivision(string $value): ?Division
    {
        return Division::forCurrentUserBrand()
            ->whereRaw('LOWER(name) = ?', [strtolower($value)])
            ->first();
    }

    private function findSupplierById($value, array $context): ?Supplier
    {
        if (!$value) {
            return null;
        }

        return Supplier::where('id', $value)
            ->where('brand_id', $context['brand_id'])
            ->where('company_id', $context['company_id'])
            ->first();
    }

    private function findSupplier(string $value, array $context): ?Supplier
    {
        return Supplier::whereRaw('LOWER(name) = ?', [strtolower($value)])
            ->where('brand_id', $context['brand_id'])
            ->where('company_id', $context['company_id'])
            ->first();
    }

    private function findInventoryGroupById($value, array $context): ?InvGroup
    {
        if (!$value) {
            return null;
        }

        return InvGroup::where('id', $value)
            ->where('brand_id', $context['brand_id'])
            ->first();
    }

    private function findInventoryGroup(string $value): ?InvGroup
    {
        return InvGroup::forCurrentUserBrand()
            ->whereRaw('LOWER(name) = ?', [strtolower($value)])
            ->first();
    }

    private function findInventoryLocationById($value, array $context): ?InventoryLocation
    {
        if (!$value) {
            return null;
        }

        $query = InventoryLocation::where('id', $value)
            ->where('brand_id', $context['brand_id'])
            ->where('company_id', $context['company_id']);

        if (!empty($context['branch_id'])) {
            $query->where('branch_id', $context['branch_id']);
        }

        return $query->first();
    }

    private function findInventoryLocation(string $value, array $context): ?InventoryLocation
    {
        $query = InventoryLocation::whereRaw('LOWER(name) = ?', [strtolower($value)])
            ->where('brand_id', $context['brand_id'])
            ->where('company_id', $context['company_id']);

        if (!empty($context['branch_id'])) {
            $query->where('branch_id', $context['branch_id']);
        }

        return $query->first();
    }

    private function findInventoryUnitById($value, array $context): ?InventoryUnit
    {
        if (!$value) {
            return null;
        }

        return InventoryUnit::where('id', $value)
            ->where('brand_id', $context['brand_id'])
            ->first();
    }

    private function findInventoryUnit(string $value, array $context): ?InventoryUnit
    {
        return InventoryUnit::whereRaw('LOWER(name) = ?', [strtolower($value)])
            ->where('brand_id', $context['brand_id'])
            ->first();
    }
}





















