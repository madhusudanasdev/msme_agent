<?php

namespace App\Http\Controllers;

use App\Models\BusinessProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BusinessProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile', [
            'profile' => $request->user()->businessProfile,
            'options' => [
                'state' => ['State or union territory', BusinessProfile::STATES],
                'sector' => ['Sector', BusinessProfile::SECTORS],
                'udyam_status' => ['Udyam registration status', BusinessProfile::UDYAM_STATUSES],
            ],
        ]);
    }

    public function updatePersonal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $request->user()->update($data);

        return redirect()->route('profile.edit')->with('status', 'Personal profile saved.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'state' => ['required', 'string', Rule::in(BusinessProfile::STATES)],
            'sector' => ['required', 'string', Rule::in(BusinessProfile::SECTORS)],
            'udyam_status' => ['required', 'string', Rule::in(BusinessProfile::UDYAM_STATUSES)],
        ]);

        $user = $request->user();
        $profile = $user->businessProfile()->updateOrCreate([], $data);
        $user->setRelation('businessProfile', $profile);

        return redirect()->route('months.index')->with('status', 'Business profile saved.');
    }
}
