<?php

namespace App\Http\Controllers;

use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Services\ProductWebhookService;
use App\Support\AccountPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** The customer's company details, shared by every product (e.g. shown on PMS invoices). */
class OrganisationController extends Controller
{
    public function edit(Request $request): View
    {
        return view('organisation.edit', ['organisation' => $request->user()->ownedOrganisation() ?? new Organisation]);
    }

    public function update(Request $request, ProductWebhookService $webhooks): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'ssm_old_number' => ['nullable', 'string', 'max:50'],
            'ssm_new_number' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $organisation = DB::transaction(function () use ($user, $data, $request) {
            $organisation = $user->ownedOrganisation() ?? new Organisation;
            $organisation->fill(collect($data)->except('logo')->all());

            if ($request->hasFile('logo')) {
                $old = $organisation->logo_path;
                $organisation->logo_path = $request->file('logo')->store('organisation-logos', 'public');
                if ($old) {
                    Storage::disk('public')->delete($old);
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
}
