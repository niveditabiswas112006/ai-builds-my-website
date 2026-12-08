<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\BusinessResearchPipelineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResearchController extends Controller
{
    public function show(Business $business): View
    {
        $this->authorize('view', $business);

        $business->load([
            'sources',
            'uploadedFiles',
            'extractedDetails',
            'clarificationRequests',
        ]);

        return view('businesses.research', compact('business'));
    }

    public function run(Request $request, Business $business, BusinessResearchPipelineService $pipeline): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $business);

        $stages = $pipeline->run($business);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => $business->fresh()->status,
                'stages' => $stages,
                'redirect' => route('businesses.research', $business),
            ]);
        }

        return redirect()
            ->route('businesses.research', $business)
            ->with('status', 'Research and document extraction completed.');
    }
}
