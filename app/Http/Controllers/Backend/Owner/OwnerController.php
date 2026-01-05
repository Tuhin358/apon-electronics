<?php

namespace App\Http\Controllers\Backend\Owner;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Models\accounts\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OwnerController extends Controller
{
    /**
     * মালিকদের তালিকা প্রদর্শন এবং ম্যানেজমেন্ট ভিউ। (READ)
     */
    public function index()
    {
        // সমস্ত মালিকদের ডেটা লোড করুন
        $owners = Owner::all();

        // ক্যাশ এবং ব্যাংক অ্যাকাউন্টগুলো লোড করুন (Modal-এ ব্যবহারের জন্য)
        // usage_type: Cash, Bank, Mobile Banking ধরে নেওয়া হলো
        $cashBankAccounts = Account::whereNotNull('usage_type')->get();

        // NOTE: View-এর মধ্যে Owner Transaction-এর Modal-ও থাকবে, তাই data পাঠানো হলো
        return view('backend.pages.owner.index', compact('owners', 'cashBankAccounts'));
    }

    /**
     * নতুন মালিকের তথ্য ডেটাবেসে সংরক্ষণ করে। (CREATE)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'nullable|email|unique:owners,email|max:100',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'share_percentage' => 'required|numeric|min:0|max:100',
        ]);

        try {
            $owner = Owner::create($validated);

            return response()->json(['message' => 'Owner created successfully!', 'owner' => $owner], 201);
        } catch (\Exception $e) {
            Log::error("Owner creation failed: " . $e->getMessage());
            return response()->json(['error' => 'Could not create owner.'], 500);
        }
    }

    /**
     * বিদ্যমান মালিকের তথ্য আপডেট করে। (UPDATE)
     */
    public function update(Request $request, $id)
    {
        $owner = Owner::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'nullable|email|unique:owners,email,' . $owner->id . '|max:100', // Unique check, ignoring current owner
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'share_percentage' => 'required|numeric|min:0|max:100',
            'is_active' => 'boolean',
        ]);

        try {
            $owner->update($validated);

            return response()->json(['message' => 'Owner updated successfully!', 'owner' => $owner]);
        } catch (\Exception $e) {
            Log::error("Owner update failed: " . $e->getMessage());
            return response()->json(['error' => 'Could not update owner.'], 500);
        }
    }

    /**
     * মালিকের তথ্য মুছে ফেলে। (DELETE)
     * NOTE: ডিলিট করার আগে এর সাথে যুক্ত কোনো Capital Transaction আছে কিনা তা চেক করা উচিত।
     */
    public function destroy($id)
    {
        $owner = Owner::findOrFail($id);

        // Security Check: মালিকের কোনো লেনদেন বা ট্রানজেকশন আছে কিনা দেখুন
        if ($owner->transactions()->exists()) {
            return response()->json([
                'error' => 'Cannot delete owner. Please delete all related capital transactions first.'
            ], 409); // 409 Conflict
        }

        try {
            $owner->delete();

            return response()->json(['message' => 'Owner deleted successfully!']);
        } catch (\Exception $e) {
            Log::error("Owner deletion failed: " . $e->getMessage());
            return response()->json(['error' => 'Could not delete owner.'], 500);
        }
    }
}
