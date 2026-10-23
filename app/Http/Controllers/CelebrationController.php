<?php

namespace App\Http\Controllers;

use App\Models\Recognition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CelebrationController extends Controller
{
    public function store(Request $request, Recognition $recognition): JsonResponse
    {
        Gate::authorize('celebrate', $recognition);

        $recognition->celebrants()->syncWithoutDetaching([$request->user()?->id]);

        return $this->state($recognition, true);
    }

    public function destroy(Request $request, Recognition $recognition): JsonResponse
    {
        Gate::authorize('celebrate', $recognition);

        $recognition->celebrants()->detach($request->user()?->id);

        return $this->state($recognition, false);
    }

    private function state(Recognition $recognition, bool $celebrated): JsonResponse
    {
        return response()->json([
            'celebrated' => $celebrated,
            'celebrations_count' => $recognition->celebrants()->count(),
        ]);
    }
}
