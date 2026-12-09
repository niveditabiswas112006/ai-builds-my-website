<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\UploadedFile;
use App\Services\SafeUrlValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BusinessController extends Controller
{
    public function __construct(
        protected SafeUrlValidator $urlValidator
    ) {}

    public function index(Request $request): View
    {
        $businesses = $request->user()
            ->businesses()
            ->with(['latestWebsite', 'activePublication', 'clarificationRequests'])
            ->latest()
            ->get();

        return view('dashboard', compact('businesses'));
    }

    public function create(): View
    {
        return view('businesses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $urlInputs = [];
        foreach (['instagram_url', 'facebook_url', 'existing_website_url', 'google_business_url'] as $urlField) {
            $raw = trim((string) $request->input($urlField, ''));
            if ($raw === '' || in_array(strtolower($raw), ['none', 'na', 'n/a', 'nil', '-'], true)) {
                $urlInputs[$urlField] = null;
            } elseif (! str_contains($raw, '://') && preg_match('/^[A-Za-z0-9.-]+\.[A-Za-z]{2,}(\/.*)?$/', $raw)) {
                $urlInputs[$urlField] = 'https://'.$raw;
            } else {
                $urlInputs[$urlField] = $raw;
            }
        }
        $request->merge($urlInputs);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'city' => ['required', 'string', 'max:150'],
            'full_address' => ['nullable', 'string', 'max:500'],
            'category' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:4000'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:500'],
            'facebook_url' => ['nullable', 'url:http,https', 'max:500'],
            'existing_website_url' => ['nullable', 'url:http,https', 'max:500'],
            'google_business_url' => ['nullable', 'url:http,https', 'max:500'],
            'documents.*' => ['nullable', 'file', 'mimes:pdf,txt,csv', 'max:10240'],
            'price_lists.*' => ['nullable', 'file', 'mimes:pdf,txt,csv,jpg,jpeg,png,webp', 'max:10240'],
            'photos.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'documents.*.mimes' => 'Documents must be PDF, TXT, or CSV files.',
            'price_lists.*.mimes' => 'Price lists must be PDF, TXT, CSV, or image files.',
            'photos.*.mimes' => 'Photos must be JPG, PNG, or WEBP images.',
            'logo.mimes' => 'Logo must be a JPG, PNG, or WEBP image.',
        ]);

        foreach (['instagram_url', 'facebook_url', 'existing_website_url', 'google_business_url'] as $urlField) {
            if (! empty($validated[$urlField]) && ! $this->urlValidator->isSafePublicUrl($validated[$urlField])) {
                return back()
                    ->withErrors([$urlField => 'Please enter a valid public internet URL (private/local network URLs are blocked).'])
                    ->withInput();
            }
        }

        $business = $request->user()->businesses()->create([
            'name' => trim($validated['name']),
            'city' => trim($validated['city']),
            'full_address' => isset($validated['full_address']) ? trim($validated['full_address']) : null,
            'category' => isset($validated['category']) ? trim($validated['category']) : null,
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'instagram_url' => $validated['instagram_url'] ?? null,
            'facebook_url' => $validated['facebook_url'] ?? null,
            'existing_website_url' => $validated['existing_website_url'] ?? null,
            'google_business_url' => $validated['google_business_url'] ?? null,
            'status' => 'draft',
        ]);

        $duplicates = [];
        $this->storeUploadedBatch($request, $business, 'documents', 'pdf', $duplicates);
        $this->storeUploadedBatch($request, $business, 'price_lists', 'price_list', $duplicates);
        $this->storeUploadedBatch($request, $business, 'photos', 'photo', $duplicates);

        if ($request->hasFile('logo')) {
            $this->storeSingleUploadedFile($request->file('logo'), $request->user()->id, $business, 'logo', $duplicates);
        }

        $redirect = redirect()->route('businesses.research', $business);
        if ($duplicates !== []) {
            $redirect->with('warning', 'Skipped duplicate file(s): '.implode(', ', $duplicates));
        }

        return $redirect;
    }

    public function uploadFiles(Request $request, Business $business): RedirectResponse
    {
        $this->authorize('update', $business);

        $request->validate([
            'file_category' => ['required', 'in:pdf,price_list,catalogue,photo,logo,screenshot'],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'file', 'mimes:pdf,txt,csv,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $duplicates = [];
        $category = $request->string('file_category')->toString();
        $storedCount = 0;

        foreach ($request->file('files', []) as $uploaded) {
            if ($this->storeSingleUploadedFile($uploaded, $request->user()->id, $business, $category, $duplicates)) {
                $storedCount++;
            }
        }

        // If photos were added while a missing-photos clarification was open, resolve it automatically
        if (in_array($category, ['photo', 'logo'], true) && $storedCount > 0) {
            $business->clarificationRequests()
                ->where('field_key', 'photos')
                ->where('status', 'open')
                ->update([
                    'status' => 'resolved',
                    'resolution_value' => "{$storedCount} photo(s) uploaded by owner.",
                    'resolved_by_user_id' => $request->user()->id,
                    'resolved_at' => now(),
                ]);
        }

        $msg = "{$storedCount} file(s) uploaded securely.";
        if ($duplicates !== []) {
            $msg .= ' Skipped duplicate(s): '.implode(', ', $duplicates);
        }

        return back()->with('status', $msg);
    }

    public function destroyFile(Request $request, Business $business, UploadedFile $file): RedirectResponse
    {
        $this->authorize('update', $business);

        abort_unless($file->business_id === $business->id, 404);

        Storage::disk($file->disk)->delete($file->stored_path);
        $file->delete();

        return back()->with('status', 'File removed.');
    }

    public function showAsset(Request $request, Business $business, UploadedFile $file): BinaryFileResponse
    {
        abort_unless($file->business_id === $business->id, 404);
        abort_unless($file->isImage(), 403, 'Private documents cannot be accessed via public asset URLs.');

        $isOwner = $request->user() && $request->user()->id === $business->user_id;
        $isPublishedPublicAsset = $file->is_public_asset && $business->activePublication()->exists();

        abort_unless($isOwner || $isPublishedPublicAsset, 403);
        abort_unless(Storage::disk($file->disk)->exists($file->stored_path), 404);

        return response()->file(Storage::disk($file->disk)->path($file->stored_path), [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * @param  array<int, string>  $duplicates
     */
    protected function storeUploadedBatch(Request $request, Business $business, string $inputName, string $defaultCategory, array &$duplicates): void
    {
        foreach ($request->file($inputName, []) as $uploaded) {
            if (! $uploaded) {
                continue;
            }
            $cat = $defaultCategory;
            if ($defaultCategory === 'pdf' && str_starts_with((string) $uploaded->getMimeType(), 'image/')) {
                $cat = 'screenshot';
            }
            $this->storeSingleUploadedFile($uploaded, $request->user()->id, $business, $cat, $duplicates);
        }
    }

    /**
     * @param  array<int, string>  $duplicates
     */
    protected function storeSingleUploadedFile(\Illuminate\Http\UploadedFile $uploaded, int $userId, Business $business, string $category, array &$duplicates): ?UploadedFile
    {
        $hash = hash_file('sha256', $uploaded->getRealPath());
        $alreadyExists = $business->uploadedFiles()
            ->where('sha256_hash', $hash)
            ->exists();

        if ($alreadyExists) {
            $duplicates[] = $uploaded->getClientOriginalName();

            return null;
        }

        $safeName = Str::uuid()->toString().'.'.$uploaded->getClientOriginalExtension();
        $storedPath = $uploaded->storeAs("businesses/{$business->id}", $safeName, 'local');

        return $business->uploadedFiles()->create([
            'user_id' => $userId,
            'file_category' => $category,
            'original_name' => $uploaded->getClientOriginalName(),
            'stored_path' => $storedPath,
            'disk' => 'local',
            'mime_type' => $uploaded->getMimeType() ?: 'application/octet-stream',
            'file_size' => $uploaded->getSize() ?: 0,
            'sha256_hash' => $hash,
            'extraction_status' => 'pending',
            'is_public_asset' => false,
        ]);
    }
}
