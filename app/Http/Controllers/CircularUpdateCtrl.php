<?php

namespace App\Http\Controllers;

use App\Models\Circular;
use App\Models\CircularUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CircularUpdateCtrl extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index($circular)
    {
        $circular = Circular::findOrFail($circular);
        $updates = $circular->updates()->paginate(25);
        return view('layouts.circular-updates.index', compact('circular', 'updates'));
    }

    public function create($circular)
    {
        $circular = Circular::findOrFail($circular);
        return view('layouts.circular-updates.create', compact('circular'));
    }

    public function store(Request $request, $circular)
    {
        $circular = Circular::findOrFail($circular);
        $data = $this->validated($request);
        $data['circular_id'] = $circular->id;
        $data['created_by'] = Auth::id();
        CircularUpdate::create($data);

        return redirect()->route('circular.updates.index', $circular->id)
            ->with('success', 'Circular update added successfully.');
    }

    public function edit($circular, $update)
    {
        $circular = Circular::findOrFail($circular);
        $update = CircularUpdate::where('circular_id', $circular->id)->findOrFail($update);
        return view('layouts.circular-updates.edit', compact('circular', 'update'));
    }

    public function update(Request $request, $circular, $update)
    {
        $circular = Circular::findOrFail($circular);
        $update = CircularUpdate::where('circular_id', $circular->id)->findOrFail($update);
        $update->update($this->validated($request));

        return redirect()->route('circular.updates.index', $circular->id)
            ->with('success', 'Circular update updated successfully.');
    }

    public function destroy($circular, $update)
    {
        $circular = Circular::findOrFail($circular);
        $update = CircularUpdate::where('circular_id', $circular->id)->findOrFail($update);
        $update->delete();

        return redirect()->route('circular.updates.index', $circular->id)
            ->with('success', 'Circular update deleted successfully.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'update_type' => ['required', 'in:exam_date,admit_card,exam_result,viva_date,final_result,correction,other'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'event_date' => ['nullable', 'date'],
            'published_at' => ['nullable', 'date'],
            'source_url' => ['nullable', 'url', 'max:2048'],
            'pdf_url' => ['nullable', 'url', 'max:2048'],
            'status' => ['required', 'in:Draft,Published'],
        ]);
    }
}
