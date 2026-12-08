<?php

namespace App\Exports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ProductsExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return Product::with('category', 'shop')->get()->map(function($product){
            return [
                'name' => $product->name,
                'barcode' => $product->barcode ?? 'N/A',
                'price' => $product->price,
                'cost_price' => $product->cost_price,
                'stock_quantity' => $product->stock_quantity,
                'stock_limit' => $product->stock_limit,
                'category' => $product->category->name ?? 'N/A',
                'shop' => $product->shop->name ?? 'N/A',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'name',
            'barcode',
            'price',
            'cost_price',
            'stock_quantity',
            'stock_limit',
            'category',
            'shop'
        ];
    }
}
