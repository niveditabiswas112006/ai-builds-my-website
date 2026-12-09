<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\VerificationRecord;
use App\Services\FactVerificationService;
use App\Services\GeminiClientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClarificationController extends Controller
{
    public function show(Business $business, GeminiClientService $gemini): View
    {
        $this->authorize('view', $business);

        $business->load([
            'sources',
            'uploadedFiles',
            'extractedDetails',
            'verificationRecords',
            'clarificationRequests',
            'latestWebsite',
        ]);

        $openClarifications = $business->clarificationRequests->where('status', 'open');
        $resolvedClarifications = $business->clarificationRequests->where('status', '!=', 'open');

        $missingItems = $openClarifications->where('issue_type', 'missing');
        $conflictingItems = $openClarifications->whereIn('issue_type', ['conflicting', 'ambiguous_business']);
        $needsConfirmationItems = $openClarifications->whereIn('issue_type', ['needs_confirmation', 'restricted_source']);
        $verifiedRecords = $business->verificationRecords->whereIn('verification_status', ['verified', 'user_provided']);

        $geminiConfigured = $gemini->isConfigured();

        return view('businesses.clarify', compact(
            'business',
            'missingItems',
            'conflictingItems',
            'needsConfirmationItems',
            'verifiedRecords',
            'resolvedClarifications',
            'geminiConfigured'
        ));
    }

    public function resolve(Request $request, Business $business, FactVerificationService $factVerification): RedirectResponse
    {
        $this->authorize('update', $business);

        $resolutions = $request->input('resolutions', []);
        $manualResolutions = $request->input('manual_resolutions', []);
        $actions = $request->input('actions', []);

        foreach ($business->clarificationRequests()->where('status', 'open')->get() as $clarification) {
            $action = $actions[$clarification->id] ?? 'confirm';

            if ($action === 'skip') {
                $clarification->update([
                    'status' => 'skipped',
                    'resolved_by_user_id' => $request->user()->id,
                    'resolved_at' => now(),
                ]);

                continue;
            }

            $manualValue = trim((string) ($manualResolutions[$clarification->id] ?? ''));
            $value = $manualValue !== '' ? $manualValue : trim((string) ($resolutions[$clarification->id] ?? ''));
            if ($value === '') {
                continue;
            }

            // Handle ambiguous business selection if JSON payload provided
            $structured = null;
            if ($clarification->issue_type === 'ambiguous_business' && str_starts_with($value, '{')) {
                $decoded = json_decode($value, true);
                if (is_array($decoded)) {
                    $structured = $decoded;
                    $value = trim(($decoded['title'] ?? $business->name).' — '.($decoded['address'] ?? $business->city));

                    if (! empty($decoded['address'])) {
                        $this->upsertVerifiedField($business, 'address', 'Business Address', $decoded['address'], 'Owner Confirmed Listing', $decoded['website'] ?? null, $request->user()->id);
                    }
                    if (! empty($decoded['phone'])) {
                        $this->upsertVerifiedField($business, 'phone', 'Phone Number', $decoded['phone'], 'Owner Confirmed Listing', $decoded['website'] ?? null, $request->user()->id);
                    }
                }
            }

            $clarification->update([
                'status' => 'resolved',
                'resolution_value' => $value,
                'resolution_structured' => $structured,
                'resolved_by_user_id' => $request->user()->id,
                'resolved_at' => now(),
            ]);

            if (in_array($clarification->field_key, ['address', 'phone', 'opening_hours', 'description', 'email'], true)) {
                $labelMap = [
                    'address' => 'Business Address',
                    'phone' => 'Phone Number',
                    'opening_hours' => 'Opening Hours',
                    'description' => 'Business Description',
                    'email' => 'Email Address',
                ];
                $this->upsertVerifiedField(
                    $business,
                    $clarification->field_key,
                    $labelMap[$clarification->field_key],
                    $value,
                    'Owner Confirmed',
                    null,
                    $request->user()->id
                );

                if ($clarification->field_key === 'address') {
                    $business->update(['full_address' => $value]);
                } elseif ($clarification->field_key === 'description') {
                    $business->update(['description' => $value]);
                }
            }
        }

        // Also allow owner to add/update verified contact fields directly
        foreach (['phone' => 'Phone Number', 'email' => 'Email Address', 'address' => 'Business Address', 'opening_hours' => 'Opening Hours', 'description' => 'Business Description'] as $fieldKey => $label) {
            $directValue = trim((string) $request->input("direct.{$fieldKey}", ''));
            if ($directValue !== '') {
                $this->upsertVerifiedField($business, $fieldKey, $label, $directValue, 'Owner Confirmed', null, $request->user()->id);
                if ($fieldKey === 'address') {
                    $business->update(['full_address' => $directValue]);
                } elseif ($fieldKey === 'description') {
                    $business->update(['description' => $directValue]);
                }
            }
        }

        $factVerification->buildConfirmedSnapshot($business);

        $remainingOpenConflicts = $business->clarificationRequests()
            ->where('status', 'open')
            ->whereIn('issue_type', ['conflicting', 'ambiguous_business'])
            ->count();

        $business->update([
            'status' => $remainingOpenConflicts === 0 ? 'ready_to_generate' : 'needs_clarification',
        ]);

        return redirect()
            ->route('businesses.clarify', $business)
            ->with('status', 'Confirmed details saved to database.');
    }

    protected function upsertVerifiedField(
        Business $business,
        string $fieldKey,
        string $fieldLabel,
        string $value,
        string $sourceName,
        ?string $sourceReference,
        int $userId
    ): void {
        VerificationRecord::updateOrCreate(
            ['business_id' => $business->id, 'field_key' => $fieldKey],
            [
                'field_label' => $fieldLabel,
                'confirmed_value' => $value,
                'verification_status' => 'verified',
                'chosen_source_name' => $sourceName,
                'chosen_source_reference' => $sourceReference,
                'verified_by_user_id' => $userId,
                'verified_at' => now(),
            ]
        );
    }
}
