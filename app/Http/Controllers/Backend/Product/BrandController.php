<?php

namespace App\Http\Controllers\Backend\Product;

use App\Http\Controllers\Controller;
use App\Models\Product\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BrandController extends Controller
{
    public function index()
    {
        $brands = Brand::all();
        return view('backend.pages.product.brand.index', compact('brands'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:brands,name',
        ]);

        $brand = Brand::create($request->all());

        return response()->json(['success' => true, 'message' => 'Brand created successfully.', 'brand' => $brand]);
    }

    public function edit(Brand $brand)
    {
        return response()->json(['success' => true, 'brand' => $brand]);
    }

    public function update(Request $request, Brand $brand)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:brands,name,' . $brand->id,
        ]);

        $brand->update($request->all());
        return response()->json(['success' => true, 'message' => 'Brand updated successfully.', 'brand' => $brand]);
    }

    public function destroy(Brand $brand)
    {
        $brand->delete();
        return response()->json(['success' => true, 'message' => 'Brand deleted successfully.']);
    }

    // BrandController.php

public function import()
{

    $brands = Brand::take(5)->get();

    return view('backend.pages.product.brand.import',compact('brands'));
}

public function downloadSample()
{
    $filename = "brand_import_sample.csv";
    $headers = [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => "attachment; filename=$filename",
    ];

    $sampleData = [
        ['name'],
        ['Samsung'],
        ['Apple'],
        ['Sony'],
        ['Nike'],
        ['Adidas'],
        ['Microsoft'],
        ['Dell'],
        ['HP'],
        ['Lenovo'],
        ['', ''],
        ['# Instructions:'],
        ['# name: Brand name (required, must be unique)'],
        ['# Only one column needed in CSV'],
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
        $createdBrands = [];

        foreach ($csvData as $rowIndex => $row) {
            try {
                // Skip empty rows and comment rows
                if (empty($row) || count($row) < count($header) || str_starts_with(trim($row[0]), '#')) {
                    continue;
                }

                $data = array_combine($header, $row);

                // Validate required fields
                if (empty(trim($data['name']))) {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Brand name is required";
                    continue;
                }

                $brandName = trim($data['name']);

                // Check if brand already exists
                $existingBrand = Brand::where('name', $brandName)->first();
                if ($existingBrand) {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Brand already exists - " . $brandName;
                    continue;
                }

                // Create brand
                $brand = Brand::create([
                    'name' => $brandName,
                ]);

                $createdBrands[] = $brand;
                $successCount++;

            } catch (\Exception $e) {
                $errorRows[] = "Row " . ($rowIndex + 2) . ": " . $e->getMessage();
            }
        }

        DB::commit();

        $message = "Brands imported successfully. Created: {$successCount}" .
                  (count($errorRows) > 0 ? ", Errors: " . count($errorRows) : "");

        if (!empty($errorRows)) {
            return back()->with('warning', $message)->with('errorRows', $errorRows);
        }

        return redirect()->route('admin.brand.index')->with('success', $message);

    } catch (\Exception $e) {
        DB::rollBack();

        // Cleanup: Delete any created brands if transaction fails
        foreach ($createdBrands as $brand) {
            try {
                $brand->delete();
            } catch (\Exception $deleteError) {
                // Ignore delete errors during rollback
            }
        }

        return back()->withErrors(['error' => 'Import failed: ' . $e->getMessage()]);
    }
}
}
