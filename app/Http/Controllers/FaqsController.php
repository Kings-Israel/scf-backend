<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Faqs;

class FaqsController extends Controller
{
    public function getFaqs(Request $request){
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'asc');
        
        $rates = Faqs::orderBy($sortBy, $orderBy)
            ->paginate($itemsPerPage, ['*'], 'page', $page);

        return response()->json($rates);
    }
    public function storeFaqs(Request $request){
        $request->validate(
            [
                'name' => 'required',
                'body' =>'required',
                'product_type' =>'required'
            ]
        );

        try {
            $faqs = Faqs::create([
                'name' => $request->name,
                'faq' => $request->body,
                'product_type' => $request->product_type,
                'status' => $request->status ?? 'active',
            ]);
            return response()->json(['message' => 'FAQ added successfully'], 201);
        } catch (\Throwable $th) {
            // return $th;
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }
}
