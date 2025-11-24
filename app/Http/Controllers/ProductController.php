<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::all();

        $response = $products->map(function($product) {
            return [
                'id' => $product->id,
                'productName' => $product->productName,
                'category' => $product->category,
                'stock' => $product->stock,
                'sku' => $product->sku,
                'price' => '$' . number_format($product->price, 2),
                'qty' => $product->qty,
                'status' => $product->status,
                'image' => $product->image,
                'productBrand' => $product->productBrand,
            ];
        });

        return response()->json(['products' => $response], 200);
    }
}
