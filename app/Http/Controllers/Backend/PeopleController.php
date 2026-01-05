<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\People;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class PeopleController extends Controller
{
    //


     public function index()
    {
        // soft-deleted রেকর্ড বাদে সক্রিয় রেকর্ডগুলো লোড করা
        $people = People::all();

        // ভিউতে ডেটা পাস করুন
        return view('backend.pages.people.index', compact('people'));
    }

    /**
     * নতুন মানুষের তথ্য ডেটাবেসে সংরক্ষণ করে। (CREATE)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'father_name' => 'nullable|string|max:100',
            // ফোন এবং NID নম্বর ইউনিক হতে হবে
            'phone' => 'required|string|max:20|unique:people,phone',
            'nid_number' => 'nullable|string|max:30|unique:people,nid_number',
            'address' => 'nullable|string',
        ]);

        try {
            $person = People::create($validated);
            return response()->json(['message' => 'Person added successfully!', 'person' => $person], 201);
        } catch (\Exception $e) {
            Log::error("People creation failed: " . $e->getMessage());
            return response()->json(['error' => 'Could not add person.'], 500);
        }
    }

    /**
     * বিদ্যমান মানুষের তথ্য আপডেট করে। (UPDATE)
     */
    public function update(Request $request, $id)
    {
        $person = People::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'father_name' => 'nullable|string|max:100',
            // ইউনিক চেক, বর্তমান রেকর্ড বাদ দিয়ে
            'phone' => ['required', 'string', 'max:20', Rule::unique('people')->ignore($person->id)],
            'nid_number' => ['nullable', 'string', 'max:30', Rule::unique('people')->ignore($person->id)],
            'address' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        try {
            $person->update($validated);
            return response()->json(['message' => 'Person updated successfully!', 'person' => $person]);
        } catch (\Exception $e) {
            Log::error("People update failed: " . $e->getMessage());
            return response()->json(['error' => 'Could not update person.'], 500);
        }
    }

    /**
     * মানুষের তথ্য সফট-ডিলিট করে। (DELETE)
     * এই মেথডটি softDeletes() ব্যবহার করবে।
     */
    public function destroy($id)
    {
        $person = People::findOrFail($id);

        // NOTE: Loan Model তৈরি হলে এখানে Security Check যোগ হবে।
        // if ($person->loans()->exists()) { ... }

        try {
            // softDelete কার্যকর হবে
            $person->delete();
            return response()->json(['message' => 'Person soft-deleted successfully!']);
        } catch (\Exception $e) {
            Log::error("People soft-deletion failed: " . $e->getMessage());
            return response()->json(['error' => 'Could not soft-delete person.'], 500);
        }
    }
}
