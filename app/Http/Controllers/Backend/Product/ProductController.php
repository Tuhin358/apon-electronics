<?php

namespace App\Http\Controllers\Backend\Product;

use App\Http\Controllers\Controller;
use App\Imports\ProductsImport;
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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ProductController extends Controller
{
  // In your ProductController (or similar)




public function index(Request $request)
{
    $perPage = 15;
    $isLowStockTab = $request->get('tab') === 'low_stock';
    $isDeletedTab = $request->get('tab') === 'deleted_products';

    // 1. Base Query with Eager Loading (Avoid n+1 problem)
    $query = Product::with(['category', 'brand', 'grade', 'size', 'color', 'baseUom', 'branchProducts.branch']);

    // 2. Advanced Filtering
    if ($request->filled('name')) {
        $query->where('name', 'like', '%' . $request->name . '%');
    }
    // --- Category Filter (Crucial for Brand Dynamic Filtering) ---
    $selectedCategoryId = $request->input('category_id');
    if ($request->filled('category_id')) {
        $query->where('category_id', $selectedCategoryId);
    }
    // -----------------------------------------------------------

    // ... (rest of the direct filters)
    if ($request->filled('brand_id')) {
        $query->where('brand_id', $request->brand_id);
    }
    if ($request->filled('grade_id')) {
        $query->where('grade_id', $request->grade_id);
    }
    if ($request->filled('size_id')) {
        $query->where('size_id', $request->size_id);
    }
    if ($request->filled('color_id')) {
        $query->where('color_id', $request->color_id);
    }
    if ($request->filled('base_uom_id')) {
        $query->where('base_uom_id', $request->base_uom_id);
    }

    // 3. is_active & Branch Filter
    if ($isDeletedTab) {
        $query->where('is_active', false);
    } else {
        $query->where('is_active', true);
    }

    if ($request->filled('branch_id')) {
        $query->whereHas('branchProducts', function ($q) use ($request) {
            $q->where('branch_id', $request->branch_id);
        });
    }

    // 4. Optimized Low Stock Logic (Crucial Optimization)
    if ($isLowStockTab) {
        $query->where(function ($q) {
            // NOTE: Assuming your `branch_products` table has a 'stock' column instead of 'current_qty'
            // I've changed 'current_qty' to 'stock' based on your low stock count logic.
            $q->whereRaw('(SELECT SUM(bp.stock) FROM branch_products bp WHERE bp.product_id = products.id) <= products.alert_qty');
        })
        ->whereRaw('(SELECT SUM(bp.stock) FROM branch_products bp WHERE bp.product_id = products.id) > 0');
    }

    // 5. Execution and Pagination
    $products = $query->paginate($perPage)->withQueryString();
    $productCount = $products->total();

    // 6. Optimized Tab Counts (Base Count Query remains the same)
    $baseCountQuery = Product::query();
    // ... (All existing filters applied to baseCountQuery remain here for accurate tab counts)
    if ($request->filled('name')) { $baseCountQuery->where('name', 'like', '%' . $request->name . '%'); }
    if ($request->filled('category_id')) { $baseCountQuery->where('category_id', $request->category_id); }
    if ($request->filled('brand_id')) { $baseCountQuery->where('brand_id', $request->brand_id); }
    if ($request->filled('grade_id')) { $baseCountQuery->where('grade_id', $request->grade_id); }
    if ($request->filled('size_id')) { $baseCountQuery->where('size_id', $request->size_id); }
    if ($request->filled('color_id')) { $baseCountQuery->where('color_id', $request->color_id); }
    if ($request->filled('base_uom_id')) { $baseCountQuery->where('base_uom_id', $request->base_uom_id); }
    if ($request->filled('branch_id')) {
        $baseCountQuery->whereHas('branchProducts', function ($q) use ($request) {
            $q->where('branch_id', $request->branch_id);
        });
    }

    $allProductCount = (clone $baseCountQuery)->where('is_active', true)->count();
    $deletedProductCount = (clone $baseCountQuery)->where('is_active', false)->count();

    $lowStockCountQuery = (clone $baseCountQuery)->where('is_active', true);
    $lowStockCount = $lowStockCountQuery->where(function ($q) {
            $q->whereRaw('(SELECT SUM(bp.stock) FROM branch_products bp WHERE bp.product_id = products.id) <= products.alert_qty');
        })
        ->whereRaw('(SELECT SUM(bp.stock) FROM branch_products bp WHERE bp.product_id = products.id) > 0')
        ->count();


    // --- 7. Dynamic Filter Dropdowns (The New Logic) 💡 ---

    // Fetch lists for Category, Grade, Size, Color, Uom, Branch (These remain static or based on general data)
    $categories = Category::all(['id', 'name']);
    $grades = Grade::all(['id', 'name']);
    $sizes = Size::all(['id', 'name']);
    $colors = Color::all(['id', 'name']);
    $uoms = Uom::all(['id', 'name']);
    $branches = Branch::all(['id', 'name']);

    // **Dynamic Brand Fetching:**
    if ($selectedCategoryId) {
        // If a category is selected, fetch only the brands associated with products in that category.
        $brands = Brand::whereHas('products', function ($q) use ($selectedCategoryId) {
            $q->where('category_id', $selectedCategoryId);
            // Optionally: Check if the product is active
            // $q->where('is_active', true);
        })->get(['id', 'name']);
    } else {
        // Otherwise, fetch all brands.
        $brands = Brand::all(['id', 'name']);
    }


    return view('backend.pages.product.product.index', compact(
        'products', 'categories', 'brands', 'grades', 'sizes',
        'colors', 'uoms', 'branches', 'productCount', 'lowStockCount', 'allProductCount', 'deletedProductCount'
    ));
}
    public function create()
    {
        $categories = Category::all();
        $brands = Brand::all();
        $grades = Grade::all();
        $sizes = Size::all();
        $colors = Color::all();
        $uoms = Uom::all();
        $branches = Branch::all();



        return view('backend.pages.product.product.create', compact('categories', 'brands', 'grades', 'sizes', 'colors', 'uoms', 'branches'));
    }

    public function store(Request $request)
    {
        // Transform checkbox inputs to boolean
        $request->merge([
            'is_active' => $request->has('is_active') ? 1 : 0,
            'support_negative_sale' => $request->has('support_negative_sale') ? 1 : 0,
            'support_compound_unit' => $request->has('support_compound_unit') ? 1 : 0,
        ]);

        $request->validate([
            'product_code' => 'nullable|string|max:255|unique:products,product_code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'grade_id' => 'nullable|exists:grades,id',
            'size_id' => 'nullable|exists:sizes,id',
            'color_id' => 'nullable|exists:colors,id',
            'base_uom_id' => 'required|exists:uoms,id',
            'unit_cost' => 'required|numeric|min:0',
            'unit_price' => 'required|numeric|min:0',
            'alert_qty' => 'nullable|numeric|min:0',
            'type' => 'required|in:Inventory,Service,Non-Inventory',
            'is_active' => 'boolean',
            'support_negative_sale' => 'boolean',
            'support_compound_unit' => 'boolean',
            'branches.*.branch_id' => 'required|exists:branches,id',
            'branches.*.stock' => 'required|numeric|min:0',
            'conversions.*.from_uom_id' => 'required_if:support_compound_unit,1|exists:uoms,id',
            'conversions.*.to_uom_id' => 'required_if:support_compound_unit,1|exists:uoms,id|different:conversions.*.from_uom_id',
            'conversions.*.conversion_factor' => 'required_if:support_compound_unit,1|numeric|min:0',
            'conversions.*.where_factor' => 'required_if:support_compound_unit,1|numeric|min:0',
            'conversions.*.base_conversion_factor' => 'required_if:support_compound_unit,1|numeric|min:0',
        ]);

        // Handle image upload
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        // Start a database transaction
        DB::beginTransaction();
        try {
            // Create the product
            $product = Product::create([
                'product_code' =>  $request->product_code ?: 'P' . strtoupper(substr(md5(rand()), 0, 5)),
                'name' => $request->name,
                'slug' => Str::slug($request->name.'-'.$request->brand_id),
                'description' => $request->description,
                'image' => $imagePath,
                'category_id' => $request->category_id,
                'brand_id' => $request->brand_id,
                'grade_id' => $request->grade_id,
                'size_id' => $request->size_id,
                'alert_qty' => $request->alert_qty ?? 0,
                'color_id' => $request->color_id,
                'base_uom_id' => $request->base_uom_id,
                'intermediate_uom_id' => $request->support_compound_unit && $request->conversions ? $request->conversions[0]['to_uom_id'] : null,
                'unit_cost' => $request->unit_cost,
                'unit_price' => $request->unit_price,
                'type' => $request->type,
                'is_active' => $request->is_active,
                'support_negative_sale' => $request->support_negative_sale,
            ]);

            // Create branch products and accounting transactions
            if ($request->branches) {
                foreach ($request->branches as $branch) {
                    // Create BranchProduct entry
                    $branchProduct = BranchProduct::create([
                        'branch_id' => $branch['branch_id'],
                        'product_id' => $product->id,
                        'stock' => $branch['stock'],
                    ]);




                    // Calculate stock value
                    $stockValue = $branch['stock'] * $product->unit_cost;

                    // Skip accounting if stock value is zero
                    if ($stockValue <= 0) {
                        continue;
                    }

                    // Fetch accounts for the specific branch (or global if branch_id is nullable)
                    $inventoryAccount = Account::where('account_code', '9001')
                        ->firstOrFail();

                    $contraAccount = Account::where('account_code', '3001')
                        ->firstOrFail();

                    // Create Transaction
                    $transaction = Transaction::create([
                        'reference_no' => 'PROD-' . $product->id . '-' . $branch['branch_id'] . '-' . time(),
                        'transactable_id' => $product->id,
                        'transactable_type' => Product::class,
                        'reference_type' => BranchProduct::class,
                        'reference_id' => $branchProduct->id,
                        'transaction_date' => now(),
                        'transaction_type' => 'opening_stock',
                        'gross_amount' => $stockValue,
                        'net_amount' => $stockValue,
                        'narration' => "Opening stock for product {$product->name} in branch {$branch['branch_id']}",
                        'status' => 'completed',
                        'branch_id' => $branch['branch_id'],
                    ]);


                       StockLog::create([
                        'branch_id' => $branch['branch_id'],
                        'product_id' => $product->id,
                        'stock_in' => $branch['stock'],
                        'stock_out' => 0,
                        'transaction_date' =>today(),
                        'transaction_type' => 'OpeningStock',
                        'stocktable' => 'branchproducts',
                        'reference_id' => $branchProduct->id,
                        'transaction_id' => $transaction->id,
                        'narration' => "Stock added",
                    ]);

                    // Create Journal Entries
                    // Debit Inventory Account (9001)
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $inventoryAccount->id,
                        'debit' => $stockValue,
                        'credit' => 0,
                        'entry_date' => now(),
                        'entry_narration' => "Debit Inventory for opening stock of {$product->name}",
                        'branch_id' => $branch['branch_id'],
                        'reference_type' => BranchProduct::class,
                        'reference_id' => $branchProduct->id,
                    ]);

                    // Credit Owner Equity/Share Capital (3001)
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $contraAccount->id,
                        'debit' => 0,
                        'credit' => $stockValue,
                        'entry_date' => now(),
                        'entry_narration' => "Credit Owner Equity for opening stock of {$product->name}",
                        'branch_id' => $branch['branch_id'],
                        'reference_type' => BranchProduct::class,
                        'reference_id' => $branchProduct->id,
                    ]);
                }
            }

            // Handle unit conversions
            if ($request->support_compound_unit && $request->conversions) {
                foreach ($request->conversions as $conversion) {
                    ProductUomConversion::create([
                        'product_id' => $product->id,
                        'from_uom_id' => $conversion['from_uom_id'],
                        'to_uom_id' => $conversion['to_uom_id'],
                        'conversion_factor' => $conversion['conversion_factor'],
                        'where_factor' => $conversion['where_factor'],
                        'base_conversion_factor' => $conversion['base_conversion_factor'],
                    ]);
                }
            }

            DB::commit();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Product created successfully.',
                    'product' => $product
                ]);
            }
            return redirect()->route('admin.product.index')->with('success', 'Product created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to create product: ' . $e->getMessage()]);
        }
    }
    
    
    
    public function quickStore(Request $request)
{
    // 1. Extract only needed data
    $input = $request->only([
        'name',
        'category_id',
        'brand_id',
        'base_uom_id',
        'unit_cost',
        'unit_price',
        'alert_qty',
        'is_active',
        'support_negative_sale',
        'support_compound_unit',
    ]);

    // Set defaults
    $input['is_active'] = $request->has('is_active') ? 1 : 1;
    $input['type'] = 'Inventory';
    $input['unit_price'] = $input['unit_price'] ?? $input['unit_cost'];

    // 2. Add branch stock (only for selected branch)
    $branchId = $request->input('branch_id'); // sent from modal
    if (!$branchId) {
        return response()->json(['success' => false, 'message' => 'Branch is required'], 422);
    }

    $input['branches'] = [
        [
            'branch_id' => $branchId,
            'stock' => 0, // opening stock = 0 for quick add
        ]
    ];

    // 3. Create a new request that mimics the full store form
    $fakeRequest = new Request($input);
    $fakeRequest->setMethod('POST');

    // Optional: set files if you ever allow image in quick add
    // $fakeRequest->files->set('image', $uploadedFile);

    try {
        // 4. Call the store method directly
        $response = $this->store($fakeRequest);

        // 5. If store returns redirect, extract success + product
        if ($response->getStatusCode() === 302 && session('success')) {
            $product = Product::latest()->first(); // or find by name/slug

            return response()->json([
                'success' => true,
                'product' => [
                    'id'                     => $product->id,
                    'name'                   => $product->name,
                    'category'               => $product->category?->name ?? '',
                    'unit_cost'              => $product->unit_cost,
                    'base_uom'               => $product->baseUom?->name ?? '',
                    'conversion_factor'      => 1,
                    'where_factor'           => 1,
                    'base_conversion_factor' => 1,
                    'intermediate_uom'       => '',
                    'from_uom'               => '',
                ],
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Failed to create product'], 500);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors'  => $e->errors()
        ], 422);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}


    public function edit(Product $product)
    {
        $categories = Category::all();
        $brands = Brand::all();
        $grades = Grade::all();
        $sizes = Size::all();
        $colors = Color::all();
        $uoms = Uom::all();
        $branches = Branch::all();
        $product->load('uomConversions', 'branchProducts');


        return view('backend.pages.product.product.edit', compact('product', 'categories', 'brands', 'grades', 'sizes', 'colors', 'uoms', 'branches'));
    }

   public function update(Request $request, Product $product)
    {
        // Transform checkbox inputs to boolean
        $request->merge([
            'is_active' => $request->has('is_active') ? 1 : 0,
            'support_negative_sale' => $request->has('support_negative_sale') ? 1 : 0,
            'support_compound_unit' => $request->has('support_compound_unit') ? 1 : 0,
        ]);

        $request->validate([
            'product_code' => 'required|string|max:255|unique:products,product_code,' . $product->id,
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:products,slug,' . $product->id,
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'grade_id' => 'nullable|exists:grades,id',
            'size_id' => 'nullable|exists:sizes,id',
            'alert_qty' => 'nullable|numeric|min:0',
            'color_id' => 'nullable|exists:colors,id',
            'base_uom_id' => 'required|exists:uoms,id',
            'unit_cost' => 'required|numeric|min:0',
            'unit_price' => 'required|numeric|min:0',
            'type' => 'required|in:Inventory,Service,Non-Inventory',
            'is_active' => 'boolean',
            'support_negative_sale' => 'boolean',
            'support_compound_unit' => 'boolean',
            'branches.*.branch_id' => 'required|exists:branches,id',
            'branches.*.stock' => 'required|numeric|min:0',
            'conversions.*.from_uom_id' => 'required_if:support_compound_unit,1|exists:uoms,id',
            'conversions.*.to_uom_id' => 'required_if:support_compound_unit,1|exists:uoms,id|different:conversions.*.from_uom_id',
            'conversions.*.conversion_factor' => 'required_if:support_compound_unit,1|numeric|min:0',
            'conversions.*.where_factor' => 'required_if:support_compound_unit,1|numeric|min:0',
            'conversions.*.base_conversion_factor' => 'required_if:support_compound_unit,1|numeric|min:0',
        ]);

        // Start a database transaction
        DB::beginTransaction();
        try {
            // Handle image upload
            $imagePath = $product->image;
            if ($request->hasFile('image')) {
                // Delete old image if it exists
                if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath);
                }
                $imagePath = $request->file('image')->store('products', 'public');
            }

            // Update the product
            $product->update([
                'product_code' => $request->product_code,
                'name' => $request->name,
                'slug' => $request->slug,
                'description' => $request->description,
                'image' => $imagePath,
                'category_id' => $request->category_id,
                'brand_id' => $request->brand_id,
                'grade_id' => $request->grade_id,
                'size_id' => $request->size_id,
                'alert_qty' => $request->alert_qty,
                'color_id' => $request->color_id,
                'base_uom_id' => $request->base_uom_id,
                'intermediate_uom_id' => $request->support_compound_unit && $request->conversions ? $request->conversions[0]['to_uom_id'] : null,
                'unit_cost' => $request->unit_cost,
                'unit_price' => $request->unit_price,
                'type' => $request->type,
                'is_active' => $request->is_active,
                'support_negative_sale' => $request->support_negative_sale,
            ]);


            // Handle unit conversions
            if ($request->support_compound_unit) {
                $product->uomConversions()->delete();
                if ($request->conversions) {
                    foreach ($request->conversions as $conversion) {
                        ProductUomConversion::create([
                            'product_id' => $product->id,
                            'from_uom_id' => $conversion['from_uom_id'],
                            'to_uom_id' => $conversion['to_uom_id'],
                            'conversion_factor' => $conversion['conversion_factor'],
                            'where_factor' => $conversion['where_factor'],
                            'base_conversion_factor' => $conversion['base_conversion_factor'],
                        ]);
                    }
                }
            } else {
                $product->uomConversions()->delete();
            }

            DB::commit();

             $page = $request->input('page', 1);

            return redirect()->route('admin.product.index', ['page' => $page])
                     ->with('success', 'Product updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to update product: ' . $e->getMessage()]);
        }
    }

    public function destroy(Product $product)
    {
        try {


            $product->is_active = false;
            $product->save();


            return redirect()->route('admin.product.index')->with('success', 'Product deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->route('admin.product.index')->with('error', 'Cannot delete product as it is referenced elsewhere.');
        }
    }


        public function restore(Product $product)
    {
        try {


            $product->is_active = true;
            $product->save();


            return redirect()->back()->with('success', 'Product deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Cannot delete product as it is referenced elsewhere.');
        }
    }





      public function comparePage()
    {
        return view('backend.pages.product.compare');
    }

    /**
     * Search for products (without their suppliers) for the comparison feature.
     * This method will be used by AJAX for the initial product search.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */

    public function searchProductsForComparison(Request $request)
    {
        $query = $request->input('query');
        $products = [];

        if ($query) {
            $products = Product::where('name', 'like', '%' . $query . '%')
                // নতুন যোগ করা হয়েছে: সম্পর্কগুলো eager load করুন এবং প্রয়োজনীয় কলামগুলো সিলেক্ট করুন
                ->with(['brand', 'category'])
                ->select('id', 'name', 'unit_price', 'image', 'brand_id', 'category_id')
                ->limit(10) // সর্বোচ্চ ১০টি ফলাফল
                ->get();
        }

        // প্রোডাক্ট ডেটা ফরমেট করুন যাতে frontend-এ সহজেই ব্যবহার করা যায়
        $formattedProducts = $products->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->product_code,
                'general_price' => $product->unit_price,
                'image' => $product->image ? asset('storage/' . $product->image) : asset('path/to/default/image.jpg'), // আপনার ডিফল্ট ইমেজের পথ দিন
                'brand_name' => $product->brand ? $product->brand->name : 'N/A',
                'category_name' => $product->category ? $product->category->name : 'N/A',
            ];
        });

        return response()->json($formattedProducts);
    }
    /**
     * Get suppliers for a specific product ID.
     * This method will be called via AJAX when a product is selected.
     *
     * @param  \App\Models\Product  $product
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProductSuppliers(Product $product)
    {
        // Load suppliers for the given product
        $suppliers = $product->suppliers()->with(['banks'])->get();

        $formattedSuppliers = $suppliers->map(function ($supplier) {
            return [
                'id' => $supplier->id,
                'name' => $supplier->name,
                'phone' => $supplier->phone,
                'email' => $supplier->email,
                'address' => $supplier->address,
                'company_name' => $supplier->company_name,
                'website' => $supplier->website,
                'note' => $supplier->note,
                'due_amount' => 0,

                // সমস্যা: routing_number ফিল্ড নেই
                'banks' => $supplier->banks->map(function ($bank) {
                    return [
                        'id' => $bank->id,
                        'bank_name' => $bank->bank_name,
                        'account_number' => $bank->account_number,
                        'branch' => $bank->branch,
                        // এখানে routing_number যোগ করতে হবে যদি ডাটাবেসে থাকে
                        'routing_number' => $bank->routing_number ?? '', // এই লাইন যোগ করুন
                    ];
                }),

                'transactions' =>  []
            ];
        });

        return response()->json($formattedSuppliers);
    }


    public function bulkUploadForm()
    {
        return view('backend.pages.product.product.bulk-upload');
    }

    /**
     * Handle CSV bulk upload of products
     */
    public function bulkUpload(Request $request)
    {
        set_time_limit(1200);
        $request->validate([
            'file' => 'required|mimes:csv,txt|max:10048',
        ]);

        try {
            Excel::import(new ProductsImport, $request->file('file'));
            return redirect()->route('admin.product.index')->with('success', 'Products imported successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to import products: ' . $e->getMessage()]);
        }
    }

    /**
     * Download the CSV template for bulk upload
     */
    public function downloadTemplate()
    {
        $file = public_path('templates/product_upload_template.csv');
        return response()->download($file, 'product_upload_template.csv');
    }
}
