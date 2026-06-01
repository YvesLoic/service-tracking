<?php

namespace App\Http\Controllers;

use App\Enums\ProductCategory;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        if ($request->input('low_stock')) {
            $query->whereNotNull('stock_quantity')
                  ->whereNotNull('stock_alert_threshold')
                  ->whereColumn('stock_quantity', '<=', 'stock_alert_threshold');
        }

        $products = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Append computed attributes
        $products->getCollection()->transform(function ($product) {
            $product->margin = $product->margin;
            $product->margin_percent = $product->margin_percent;
            $product->low_stock = $product->isLowStock();
            return $product;
        });

        return Inertia::render('Products/Index', [
            'products' => $products,
            'filters' => $request->only(['search', 'category', 'low_stock']),
            'categories' => collect(ProductCategory::cases())->map(fn ($c) => [
                'value' => $c->value,
                'label' => $c->label(),
            ]),
        ]);
    }

    public function create()
    {
        return Inertia::render('Products/Create', [
            'categories' => collect(ProductCategory::cases())->map(fn ($c) => [
                'value' => $c->value,
                'label' => $c->label(),
            ]),
        ]);
    }

    public function store(ProductRequest $request)
    {
        Product::create($request->validated());

        return redirect()->route('products.index')
            ->with('success', 'Produit créé avec succès.');
    }

    public function show(Product $product)
    {
        $product->margin = $product->margin;
        $product->margin_percent = $product->margin_percent;
        $product->low_stock = $product->isLowStock();

        return Inertia::render('Products/Show', [
            'product' => $product,
        ]);
    }

    public function edit(Product $product)
    {
        return Inertia::render('Products/Edit', [
            'product' => $product,
            'categories' => collect(ProductCategory::cases())->map(fn ($c) => [
                'value' => $c->value,
                'label' => $c->label(),
            ]),
        ]);
    }

    public function update(ProductRequest $request, Product $product)
    {
        $product->update($request->validated());

        return redirect()->route('products.show', $product)
            ->with('success', 'Produit mis à jour avec succès.');
    }

    public function destroy(Product $product)
    {
        if ($product->invoiceItems()->exists() || $product->purchaseOrderItems()->exists()) {
            return back()->with('error', 'Impossible de supprimer ce produit car il est utilisé dans des bons de commande ou factures.');
        }

        $product->delete();

        return redirect()->route('products.index')
            ->with('success', 'Produit supprimé avec succès.');
    }
}
