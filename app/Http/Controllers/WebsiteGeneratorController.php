<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\WebsiteGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WebsiteGeneratorController extends Controller
{
    public function generate(Request $request, Business $business, WebsiteGeneratorService $generator): RedirectResponse
    {
        $this->authorize('update', $business);

        $openConflicts = $business->clarificationRequests()
            ->where('status', 'open')
            ->whereIn('issue_type', ['conflicting', 'ambiguous_business'])
            ->count();

        if ($openConflicts > 0) {
            return redirect()
                ->route('businesses.clarify', $business)
                ->withErrors(['clarify' => 'Please resolve all conflicting or ambiguous business records before generating the website.']);
        }

        $result = $generator->generateWebsite($business, $request->user());

        if (! ($result['ok'] ?? false)) {
            return redirect()
                ->route('businesses.clarify', $business)
                ->withErrors(['generation' => $result['message'] ?? 'Website generation failed.']);
        }

        return redirect()
            ->route('websites.edit', $result['website'])
            ->with('status', 'Website generated from your verified business details.');
    }
}
