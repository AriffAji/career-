<?php

namespace App\Http\Controllers;

use App\Models\PromotionRequirement;
use Illuminate\Http\Request;

class PromotionRequirementController extends Controller
{
    public function index()
    {
        return view('promotions.requirements', ['items' => PromotionRequirement::orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        PromotionRequirement::create($request->validate([
            'name' => ['required', 'string', 'max:200', 'unique:promotion_requirements,name'],
        ]));

        return back()->with('status', 'Persyaratan ditambahkan.');
    }

    public function toggle(PromotionRequirement $requirement)
    {
        $requirement->update(['is_active' => ! $requirement->is_active]);

        return back()->with('status', 'Persyaratan diperbarui.');
    }
}
