<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'data' => Product::all()
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required',
            'category' => 'nullable',
            'actual_stock' => 'numeric',
            'min_stock' => 'numeric',
            'location' => 'nullable',
        ]);

        $product = Product::create($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Produk berhasil ditambahkan',
            'data' => $product
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'name' => 'required',
            'category' => 'nullable',
            'actual_stock' => 'numeric',
            'min_stock' => 'numeric',
            'location' => 'nullable',
        ]);

        $product->update($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Produk diperbarui'
        ]);
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return response()->json([
            'status' => 'success',
            'message' => 'Produk dihapus'
        ]);
    }
}
