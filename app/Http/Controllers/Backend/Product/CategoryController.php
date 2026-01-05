<?php

namespace App\Http\Controllers\Backend\Product;

use App\Http\Controllers\Controller;
use App\Models\Product\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    // Show categories
    public function index()
    {
        $data['categories'] = Category::with('subcategories')->orderBy('order')->get();
        return view('backend.pages.product.category.index', $data);
    }


    // Store new category
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $category = Category::create([
            'name' => $request->name,
            'is_parent' => null, // default root, parent will be assigned via drag & drop
            'order' => 0,        // default, will be updated by updateStructure
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Category created successfully.',
            'category' => $category
        ]);
    }

    // Edit category (fetch single category)
    public function edit(Category $category)
    {
        return response()->json([
            'success' => true,
            'category' => $category
        ]);
    }

    // Update category
    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $category->update([
            'name' => $request->name,
            // parent & order not updated here; handled by drag & drop
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Category updated successfully.',
            'category' => $category
        ]);
    }

    // Delete category
    public function destroy(Category $category)
    {
        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Category deleted successfully.'
        ]);
    }

    // Update nested structure (drag & drop)
    public function updateStructure(Request $request)
    {
        $structure = $request->input('structure', []);

        foreach ($structure as $index => $item) {
            $categoryId = $item['id'];
            $parentId = $item['parent_id'] ?? null;

            Category::where('id', $categoryId)->update([
                'order' => $index + 1,
                'is_parent' => $parentId,
            ]);

            if (isset($item['children']) && !empty($item['children'])) {
                foreach ($item['children'] as $childIndex => $child) {
                    Category::where('id', $child['id'])->update([
                        'order' => $childIndex + 1,
                        'is_parent' => $categoryId,
                    ]);
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Category structure updated successfully.'
        ]);
    }


    public function getCategoryList()
{
    // Fetch categories just like in the index method
    $categories = Category::with('subcategories')->orderBy('is_parent')->orderBy('order')->get();

    // Pass only the root categories to the recursive view
    return view('backend.pages.product.category.recursive_categories', [
        'categories' => $categories->whereNull('is_parent')
    ])->render();
}



// CategoryController.php

public function import()
{

    $categories = Category::take(5)->get();
    return view('backend.pages.product.category.import',compact("categories"));
}

public function downloadSample()
{
    $filename = "category_import_sample.csv";
    $headers = [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => "attachment; filename=$filename",
    ];

    $sampleData = [
        ['name', 'parent_name', 'order'],
        ['Electronics', '', '1'],
        ['Mobile Phones', 'Electronics', '1'],
        ['Laptops', 'Electronics', '2'],
        ['Samsung', 'Mobile Phones', '1'],
        ['iPhone', 'Mobile Phones', '2'],
        ['Clothing', '', '2'],
        ['Men', 'Clothing', '1'],
        ['Women', 'Clothing', '2'],
        ['', '', ''],
        ['# Instructions:'],
        ['# name: Category name (required)'],
        ['# parent_name: Parent category name (leave empty for root)'],
        ['# order: Display order (numeric)'],
    ];

    $callback = function() use ($sampleData) {
        $file = fopen('php://output', 'w');
        foreach ($sampleData as $row) {
            fputcsv($file, $row);
        }
        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}

public function importStore(Request $request)
{
    $request->validate([
        'csv_file' => 'required|file|mimes:csv,txt|max:10240'
    ]);

    DB::beginTransaction();
    try {
        $file = $request->file('csv_file');
        $csvData = array_map('str_getcsv', file($file));
        $header = array_map('strtolower', array_map('trim', array_shift($csvData)));

        $successCount = 0;
        $errorRows = [];
        $createdCategories = [];

        foreach ($csvData as $rowIndex => $row) {
            try {
                // Skip empty rows and comment rows
                if (empty($row) || count($row) < count($header) || str_starts_with(trim($row[0]), '#')) {
                    continue;
                }

                $data = array_combine($header, $row);

                // Validate required fields
                if (empty(trim($data['name']))) {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Category name is required";
                    continue;
                }

                $categoryName = trim($data['name']);
                $parentName = trim($data['parent_name'] ?? '');
                $order = isset($data['order']) && is_numeric($data['order']) ? (int)$data['order'] : 0;

                // Check if category already exists
                $existingCategory = Category::where('name', $categoryName)->first();
                if ($existingCategory) {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Category already exists - " . $categoryName;
                    continue;
                }

                // Find parent category if specified
                $parentId = null;
                if (!empty($parentName)) {
                    $parentCategory = Category::where('name', $parentName)->first();
                    if (!$parentCategory) {
                        $errorRows[] = "Row " . ($rowIndex + 2) . ": Parent category not found - " . $parentName;
                        continue;
                    }
                    $parentId = $parentCategory->id;
                }

                // Create category
                $category = Category::create([
                    'name' => $categoryName,
                    'is_parent' => $parentId,
                    'order' => $order,
                ]);

                $createdCategories[] = $category;
                $successCount++;

            } catch (\Exception $e) {
                $errorRows[] = "Row " . ($rowIndex + 2) . ": " . $e->getMessage();
            }
        }

        DB::commit();

        $message = "Categories imported successfully. Created: {$successCount}" .
                  (count($errorRows) > 0 ? ", Errors: " . count($errorRows) : "");

        if (!empty($errorRows)) {
            return back()->with('warning', $message)->with('errorRows', $errorRows);
        }

        return redirect()->route('admin.category.index')->with('success', $message);

    } catch (\Exception $e) {
        DB::rollBack();

        // Cleanup: Delete any created categories if transaction fails
        foreach ($createdCategories as $category) {
            try {
                $category->delete();
            } catch (\Exception $deleteError) {
                // Ignore delete errors during rollback
            }
        }

        return back()->withErrors(['error' => 'Import failed: ' . $e->getMessage()]);
    }
}



}
