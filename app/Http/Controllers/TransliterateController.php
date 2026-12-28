<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TransliterateController extends Controller
{
    /**
     * Proxy Google Input Tools Marathi phonetic transliteration to avoid browser CORS issues.
     * Example: GET /marathi-transliterate?text=paani -> {"suggestions":["पाणी","पानी",...]}
     */
    public function transliterate(Request $request): JsonResponse
    {
        $text = trim((string) $request->query('text', ''));

        if ($text === '' || strlen($text) > 60 || !preg_match('/^[a-zA-Z0-9\'\-]+$/', $text)) {
            return response()->json(['suggestions' => []]);
        }

        try {
            $response = Http::timeout(4)->get('https://inputtools.google.com/request', [
                'text' => $text,
                'itc'  => 'mr-t-i0-und',
                'num'  => 5,
                'cp'   => 0,
                'cs'   => 1,
                'ie'   => 'utf-8',
                'oe'   => 'utf-8',
                'app'  => 'civiccare',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (
                    is_array($data)
                    && ($data[0] ?? '') === 'SUCCESS'
                    && isset($data[1][0][1])
                    && is_array($data[1][0][1])
                ) {
                    return response()->json([
                        'suggestions' => array_values($data[1][0][1]),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Fall back silently to client-side offline phonetic engine
        }

        return response()->json(['suggestions' => []]);
    }
}
