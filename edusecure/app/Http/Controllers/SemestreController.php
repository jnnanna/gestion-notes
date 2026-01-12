<?php

namespace App\Http\Controllers;

use App\Models\Semestre;
use App\Models\AnneeAcademique;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class SemestreController extends Controller
{
    /**
     * Display a listing of semestres.
     */
    public function index(): View
    {
        $semestres = Semestre::withCount('modules')
            ->orderBy('code')
            ->get();

        return view('semestres.index', compact('semestres'));
    }

    /**
     * Show the form for creating a new semestre.
     */
    public function create(): View
    {
        $anneesAcademiques = AnneeAcademique::orderBy('date_debut', 'desc')->get();
        return view('semestres.form', compact('anneesAcademiques'));
    }

    /**
     * Store a newly created semestre in storage. 
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:10|unique:semestres,code',
            'nom' => 'required|string|max:255',
            'ordre' => 'required|integer|min:1',
            'annee_academique_id' => 'nullable|exists:annees_academiques,id',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'actif' => 'boolean',
        ]);

        $validated['actif'] = $request->has('actif');

        Semestre::create($validated);

        return redirect()
            ->route('semestres.index')
            ->with('success', 'Semestre créé avec succès.');
    }

    /**
     * Show the form for editing the specified semestre.
     */
    public function edit(Semestre $semestre): View
    {
        $anneesAcademiques = AnneeAcademique::orderBy('date_debut', 'desc')->get();
        return view('semestres.form', compact('semestre', 'anneesAcademiques'));
    }

    /**
     * Update the specified semestre in storage. 
     */
    public function update(Request $request, Semestre $semestre): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:10|unique:semestres,code,' . $semestre->id,
            'nom' => 'required|string|max: 255',
            'ordre' => 'required|integer|min: 1',
        ]);

        $semestre->update($validated);

        return redirect()
            ->route('semestres.index')
            ->with('success', 'Semestre mis à jour avec succès.');
    }

    /**
     * Remove the specified semestre from storage. 
     */
    public function destroy(Semestre $semestre): RedirectResponse
    {
        if ($semestre->modules()->exists()) {
            return redirect()
                ->route('semestres.index')
                ->with('error', 'Impossible de supprimer ce semestre car il contient des modules.');
        }

        $semestre->delete();

        return redirect()
            ->route('semestres.index')
            ->with('success', 'Semestre supprimé avec succès.');
    }

    /**
     * Display the specified semestre.
     */
    public function show(Semestre $semestre): View
    {
        $semestre->load(['modules' => function($query) {
            $query->withCount('notes');
        }]);

        return view('semestres.show', compact('semestre'));
    }

    /**
     * Activate a semestre (set as current)
     */
    public function activer(Semestre $semestre): RedirectResponse
    {
        // Note: L'activation dépend de la logique métier
        // Ici on pourrait marquer le semestre comme "en cours" 
        
        return redirect()
            ->route('semestres.index')
            ->with('success', 'Semestre "' . $semestre->nom . '" activé.');
    }
}