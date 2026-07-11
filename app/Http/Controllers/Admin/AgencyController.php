<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAgencyRequest;
use App\Models\AgencyProfile;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AgencyController extends Controller
{
    /**
     * Show the agency profile edit form (single row).
     */
    public function edit(): Response
    {
        $agency = $this->agency();

        return Inertia::render('admin/Agency', [
            'agency' => $agency->only([
                'id',
                'agency_name',
                'agency_code',
                'address',
                'head_of_agency',
                'head_position',
                'chief_accountant',
            ]),
        ]);
    }

    /**
     * Update the agency profile.
     */
    public function update(UpdateAgencyRequest $request): RedirectResponse
    {
        $this->agency()->update($request->validated());

        return redirect()
            ->route('admin.agency')
            ->with('success', 'Agency profile updated.');
    }

    private function agency(): AgencyProfile
    {
        // Singleton row: match on no attributes so the first row wins
        // regardless of its id (pinning id=1 would create a duplicate
        // whenever the sequence has drifted, e.g. after a restore).
        return AgencyProfile::query()->firstOrCreate(
            [],
            ['agency_name' => 'Unnamed Agency'],
        );
    }
}
