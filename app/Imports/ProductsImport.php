<?php

namespace App\Imports;

use App\Models\accounts\Account;
use App\Models\accounts\JournalEntry;
use App\Models\accounts\Transaction;
use App\Models\Product\Category;
use App\Models\Product\Brand;
use App\Models\Product\Grade;
use App\Models\Product\Size;
use App\Models\Product\Color;
use App\Models\Product\Uom;
use App\Models\branch\Branch;
use App\Models\Product\Product;
use App\Models\Product\BranchProduct;
use App\Models\Product\ProductUomConversion;
use App\Models\Stock\StockLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class ProductsImport implements ToModel, WithHeadingRow, WithValidation
{
    public function model(array $row)
    {
        DB::beginTransaction();
        try {
            // Find or create related models
            $category = $row['category_name'] ? Category::firstOrCreate(['name' => $row['category_name']]) : null;
            $brand = $row['brand_name'] ? Brand::firstOrCreate(['name' => $row['brand_name']]) : null;
            $grade = $row['grade_name'] ? Grade::firstOrCreate(['name' => $row['grade_name']]) : null;
            $size = $row['size_name'] ? Size::firstOrCreate(['name' => $row['size_name']]) : null;
            $color = $row['color_name'] ? Color::firstOrCreate(['name' => $row['color_name']]) : null;
            $baseUom = Uom::where('name', $row['base_uom_name'])->firstOrFail();



         $product_code = $row['product_code'] ?? null;

        if (empty($product_code) || $product_code == 0) {
            $product_code = 'P' . strtoupper(substr(md5(rand()), 0, 10));
        } elseif (is_numeric($product_code)) {
            $product_code = 'P' . $product_code;
        }

        // Check if name is numeric

        $name = $row['name'];
     

            // Create product
            $product = Product::create([
                'product_code' => $product_code,
                'name' => $name,
                'slug' => Str::slug($name.$product_code),
                'description' => $row['description'] ?? null,
                'image' => null,
                'category_id' => $category ? $category->id : null,
                'brand_id' => $brand ? $brand->id : null,
                'grade_id' => $grade ? $grade->id : null,
                'size_id' => $size ? $size->id : null,
                'color_id' => $color ? $color->id : null,
                'base_uom_id' => $baseUom->id,
                'unit_cost' => $row['unit_cost'],
                'unit_price' => $row['unit_price'],
                'alert_qty' => $row['alert_qty'] ?? 0,
                'type' => $row['type'] ?? 'Inventory',
                'is_active' => filter_var($row['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'support_negative_sale' => filter_var($row['support_negative_sale'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'support_compound_unit' => filter_var($row['support_compound_unit'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ]);

            // Handle branch products (Branch 1:100,Branch 2:50)
            if (!empty($row['branches'])) {
                $branchStocks = array_map('trim', explode(',', $row['branches']));
                foreach ($branchStocks as $branchStock) {
                    [$branchName, $stock] = array_map('trim', explode(':', $branchStock));
                    $branch = Branch::where('name', $branchName)->firstOrFail();

                    $branchProduct = BranchProduct::create([
                        'branch_id' => $branch->id,
                        'product_id' => $product->id,
                        'stock' => $stock,
                    ]);

                    $stockValue = $stock * $product->unit_cost;
                    if ($stockValue > 0) {
                        $inventoryAccount = Account::where('account_code', '9001')->firstOrFail();
                        $contraAccount = Account::where('account_code', '3001')->firstOrFail();

                        $transaction = Transaction::create([
                            'reference_no' => 'PROD-' . $product->id . '-' . $branch->id . '-' . time(),
                            'transactable_id' => $product->id,
                            'transactable_type' => Product::class,
                            'reference_type' => BranchProduct::class,
                            'reference_id' => $branchProduct->id,
                            'transaction_date' => now(),
                            'transaction_type' => 'opening_stock',
                            'gross_amount' => $stockValue,
                            'net_amount' => $stockValue,
                            'narration' => "Opening stock for product {$product->name}",
                            'status' => 'completed',
                            'branch_id' => $branch->id,
                        ]);

                        StockLog::create([
                            'branch_id' => $branch->id,
                            'product_id' => $product->id,
                            'stock_in' => $stock,
                            'stock_out' => 0,
                            'transaction_date' => today(),
                            'transaction_type' => 'OpeningStock',
                            'stocktable' => 'branchproducts',
                            'reference_id' => $branchProduct->id,
                            'transaction_id' => $transaction->id,
                            'narration' => "Stock added",
                        ]);

                        JournalEntry::create([
                            'transaction_id' => $transaction->id,
                            'account_id' => $inventoryAccount->id,
                            'debit' => $stockValue,
                            'credit' => 0,
                            'entry_date' => now(),
                            'entry_narration' => "Debit Inventory for opening stock",
                            'branch_id' => $branch->id,
                            'reference_type' => BranchProduct::class,
                            'reference_id' => $branchProduct->id,
                        ]);

                        JournalEntry::create([
                            'transaction_id' => $transaction->id,
                            'account_id' => $contraAccount->id,
                            'debit' => 0,
                            'credit' => $stockValue,
                            'entry_date' => now(),
                            'entry_narration' => "Credit Owner Equity for opening stock",
                            'branch_id' => $branch->id,
                            'reference_type' => BranchProduct::class,
                            'reference_id' => $branchProduct->id,
                        ]);
                    }
                }
            }

            // NEW EASY CONVERSION FORMAT: 1crtn=10pcs;1pcs=4sft
            if ($row['support_compound_unit'] && !empty($row['conversions'])) {
                $conversionStrings = array_map('trim', explode(';', $row['conversions']));

                foreach ($conversionStrings as $index => $conversionString) {
                    preg_match('/(\d+)\s*([a-zA-Z]+)\s*=\s*(\d+)\s*([a-zA-Z]+)/', $conversionString, $matches);

                    if (count($matches) == 5) {
                        $fromQty = (float) $matches[1];
                        $fromUomName = trim($matches[2]);
                        $toQty = (float) $matches[3];
                        $toUomName = trim($matches[4]);

                        $fromUom = Uom::where('name', $fromUomName)->firstOrFail();
                        $toUom = Uom::where('name', $toUomName)->firstOrFail();

                        $conversionFactor = $toQty / $fromQty;
                        $whereFactor = $fromQty;
                        $baseConversionFactor = $toQty;

                        ProductUomConversion::create([
                            'product_id' => $product->id,
                            'from_uom_id' => $fromUom->id,
                            'to_uom_id' => $toUom->id,
                            'conversion_factor' => $conversionFactor,
                            'where_factor' => $whereFactor,
                            'base_conversion_factor' => $baseConversionFactor,
                        ]);

                        if ($index === 0) {
                            $product->update(['intermediate_uom_id' => $toUom->id]);
                        }
                    }
                }
            }

            DB::commit();
            return $product;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception('Error importing product: ' . $e->getMessage());
        }
    }

    public function rules(): array
    {
        return [
            '*.product_code' => 'nullable|max:255|unique:products,product_code',
            '*.name' => 'required|max:255',
            '*.description' => 'nullable|',
            '*.category_name' => 'nullable|max:255',
            '*.brand_name' => 'nullable|max:255',
            '*.grade_name' => 'nullable|max:255',
            '*.size_name' => 'nullable|max:255',
            '*.color_name' => 'nullable|max:255',
            '*.base_uom_name' => 'required|exists:uoms,name',
            '*.unit_cost' => 'required|numeric|min:0',
            '*.unit_price' => 'required|numeric|min:0',
            '*.alert_qty' => 'nullable|numeric|min:0',
            '*.type' => 'required|in:Inventory,Service,Non-Inventory',
            '*.is_active' => 'nullable|boolean',
            '*.support_negative_sale' => 'nullable|boolean',
            '*.support_compound_unit' => 'nullable|boolean',
            '*.branches' => 'nullable',
            '*.conversions' => 'nullable|string',
        ];
    }
}
