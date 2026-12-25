<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\AiClassificationService;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function classify(Request $request, AiClassificationService $aiService)
    {
        $validated = $request->validate([
            'title' => 'required|string|min:3|max:150',
            'description' => 'required|string|min:10|max:2000',
        ]);

        $categories = Category::pluck('name')->toArray();
        if (empty($categories)) {
            $categories = [
                'Water Supply & Drainage',
                'Roads & Infrastructure',
                'Electricity & Streetlights',
                'Sanitation & Waste Management',
                'Public Safety & Traffic',
                'Healthcare & Public Hygiene',
                'General Public Utility',
            ];
        }

        $result = $aiService->classify(
            $validated['title'],
            $validated['description'],
            $categories
        );

        return response()->json([
            'ok' => true,
            'suggestion' => $result,
        ]);
    }
}
