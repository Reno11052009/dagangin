<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kategori;

class CategoryApiController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'message' => 'List kategori',
            'data' => Kategori::orderBy('nama_kategori')->get(),
        ]);
    }
}
