<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ad;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;

class AdminAdController extends Controller
{
    public function index()
    {
        $ads = Ad::with('product')->orderByDesc('created_at')->get();
        return response()->json($ads);
    }

   public function store(Request $request)
    {
        $baseRules = [
            'type' => 'required|in:product,banner',
            'title' => 'nullable|string|max:255',
            'tagline' => 'nullable|string|max:255',       // new
            'product_id' => 'nullable|exists:products,id',
            'image' => 'nullable|string',
            'target_url' => 'nullable|url',
            'bid' => 'nullable|numeric|min:0',
            'price' => 'nullable|numeric|min:0',
            'offer_price' => 'nullable|numeric|min:0',    // new
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'is_active' => 'nullable|boolean',
            'priority' => 'nullable|integer|min:0',
        ];


        $validator = Validator::make($request->all(), $baseRules);

        // Product ads must have product_id
        $validator->sometimes('product_id', 'required|exists:products,id', function ($input) {
            return isset($input->type) && $input->type === 'product';
        });

        // Banner ads must have either image or target_url
        $validator->sometimes(['image', 'target_url'], 'required_without:product_id', function ($input) {
            return isset($input->type) && $input->type === 'banner';
        });

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
                'input' => $request->all()
            ], 422);
        }

        $data = $validator->validated();

        // Parse dates
        $data['starts_at'] = !empty($data['starts_at']) ? Carbon::parse($data['starts_at'])->toDateTimeString() : null;
        $data['ends_at'] = !empty($data['ends_at']) ? Carbon::parse($data['ends_at'])->toDateTimeString() : null;

        // Ensure boolean
        $data['is_active'] = isset($data['is_active']) ? (bool)$data['is_active'] : false;

        $ad = Ad::create($data);
        $ad->load('product');

        return response()->json($ad, 201);
    }


    public function show($id)
    {
        $ad = Ad::with('product')->findOrFail($id);
        return response()->json($ad);
    }

    public function update(Request $request, $id)
    {
        $ad = Ad::findOrFail($id);

        // Use "sometimes" so partial updates are allowed
        $baseRules = [
            'type' => 'required|in:product,banner',
            'title' => 'nullable|string|max:255',
            'tagline' => 'nullable|string|max:255',       // new
            'product_id' => 'nullable|exists:products,id',
            'image' => 'nullable|string',
            'target_url' => 'nullable|url',
            'bid' => 'nullable|numeric|min:0',
            'price' => 'nullable|numeric|min:0',
            'offer_price' => 'nullable|numeric|min:0',    // new
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'is_active' => 'nullable|boolean',
            'priority' => 'nullable|integer|min:0',
        ];


        $validator = Validator::make($request->all(), $baseRules);

        // If type is being set/updated to product, require product_id
        $validator->sometimes('product_id', 'required|exists:products,id', function ($input) {
            return isset($input->type) && $input->type === 'product';
        });

        // Banner must have image or target_url if type is banner
        $validator->sometimes(['image', 'target_url'], 'required_without:product_id', function ($input) {
            return isset($input->type) && $input->type === 'banner';
        });

        $data = $validator->validate();

        // normalize/parse dates
        if (array_key_exists('starts_at', $data) && $data['starts_at']) {
            $data['starts_at'] = Carbon::parse($data['starts_at'])->toDateTimeString();
        }
        if (array_key_exists('ends_at', $data) && $data['ends_at']) {
            $data['ends_at'] = Carbon::parse($data['ends_at'])->toDateTimeString();
        }
        if (array_key_exists('is_active', $data)) {
            $data['is_active'] = (bool) $data['is_active'];
        }

        $ad->update($data);
        $ad->load('product');

        return response()->json($ad);
    }

    public function destroy($id)
    {
        $ad = Ad::findOrFail($id);
        $ad->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function activate($id)
    {
        $ad = Ad::findOrFail($id);
        $ad->is_active = true;
        $ad->save();
        return response()->json(['message' => 'Activated']);
    }

    public function deactivate($id)
    {
        $ad = Ad::findOrFail($id);
        $ad->is_active = false;
        $ad->save();
        return response()->json(['message' => 'Deactivated']);
    }
}
