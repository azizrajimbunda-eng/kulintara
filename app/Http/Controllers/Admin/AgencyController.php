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
     * Show the agency profile edit form (single row, id=1).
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
        return AgencyProfile::query()->firstOrCreate(
            ['id' => 1],
            ['agency_name' => 'Unnamed Agency'],
        );
    }
}
