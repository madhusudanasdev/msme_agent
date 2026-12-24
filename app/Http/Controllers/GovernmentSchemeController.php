<?php

namespace App\Http\Controllers;

use App\Services\GovernmentSubsidySearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GovernmentSchemeController extends Controller
{
    public function show(Request $request): View
    {
        return view('schemes', [
            'hasProfile' => $request->user()->businessProfile !== null,
            'searched' => false,
            'result' => null,
        ]);
    }

    public function search(Request $request, GovernmentSubsidySearch $search): View
    {
        $profile = $request->user()->businessProfile;

        return view('schemes', [
            'hasProfile' => $profile !== null,
            'searched' => $profile !== null,
            'result' => $profile === null ? null : $search->search($profile),
        ]);
    }
}
