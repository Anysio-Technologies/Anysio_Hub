<?php

namespace App\Http\Controllers;

use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Services\ProductWebhookService;
use App\Services\SsmReader;
use App\Support\AccountPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The customer's company details, shared by every product (e.g. shown on PMS invoices). */
class OrganisationController extends Controller
{
    private const SSM_CERT_RULES = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'];

    public function update(Request $request, ProductWebhookService $webhooks): RedirectResponse
    {
        $data = $request->validateWithBag('company', [
            'name' => ['required', 'string', 'max:255'],
            'ssm_old_number' => ['nullable', 'string', 'max:50'],
            'ssm_new_number' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'ssm_cert' => self::SSM_CERT_RULES,
        ]);

        $user = $request->user();
        $organisation = DB::transaction(function () use ($user, $data, $request) {
            $organisation = $user->ownedOrganisation() ?? new Organisation;
            $organisation->fill(collect($data)->except(['logo', 'ssm_cert'])->all());

            if ($request->hasFile('logo')) {
                $old = $organisation->logo_path;
                $organisation->logo_path = $request->file('logo')->store('organisation-logos', 'public');
                if ($old) {
                    Storage::disk('public')->delete($old);
                }
            }

            if ($request->hasFile('ssm_cert')) {
                // Private: only the company's owner can open it again (ssmCert below).
                $old = $organisation->ssm_cert_path;
                $organisation->ssm_cert_path = $request->file('ssm_cert')->store('ssm-certs', 'local');
                if ($old) {
                    Storage::disk('local')->delete($old);
                }
            }

            $wasNew = ! $organisation->exists;
            $organisation->save();
            if ($wasNew) {
                $organisation->users()->attach($user->id, ['role' => OrganisationMember::ROLE_OWNER]);
                // Subscriptions without a company now bill to this one.
                $user->subscriptions()->whereNull('organisation_id')->update(['organisation_id' => $organisation->id]);
            }

            return $organisation;
        });

        // Membership is not part of the model save, so send the full picture once more.
        $webhooks->dispatch('organisation.updated', AccountPayload::organisation($organisation->fresh()));

        return back()->with('success', 'Company details saved.');
    }

    /**
     * Reads an SSM document before the form is saved and returns what to fill in. Nothing is stored here:
     * the customer checks the values, and Save uploads the document again with the form.
     */
    public function readSsm(Request $request, SsmReader $reader): JsonResponse
    {
        $request->validate(['ssm_cert' => ['required', ...array_slice(self::SSM_CERT_RULES, 1)]]);

        if (! $reader->enabled()) {
            return response()->json(['message' => 'Reading is not set up. Type the details yourself.'], 503);
        }
        $file = $request->file('ssm_cert');
        $reading = $reader->read($file->get(), $file->getClientOriginalExtension() ?: $file->extension());

        if ($reading === null) {
            return response()->json(['message' => 'The document could not be read. Type the details yourself.'], 422);
        }
        if (! $reading['is_ssm_document']) {
            return response()->json(['message' => 'This does not look like an SSM document.'], 422);
        }

        return response()->json(collect($reading)->only(['name', 'ssm_new_number', 'ssm_old_number', 'address', 'unsure']));
    }

    /** The SSM document the company uploaded, for its owner. */
    public function ssmCert(Request $request): StreamedResponse
    {
        $path = $request->user()->ownedOrganisation()?->ssm_cert_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
