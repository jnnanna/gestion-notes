<?php

namespace App\Http\Controllers;

use App\Enums\TypeAction;
use App\Models\Departement;
use App\Models\HistoriqueValidation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfilController extends Controller
{
    public function index(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        
        // Statistiques de l'utilisateur
        $stats = [
            'feuilles_creees' => $user->feuillesNotesCreees()->count(),
            'validations' => HistoriqueValidation::where('validateur_id', $user->id)->count(),
            'derniere_connexion' => $user->last_login_at?->diffForHumans() ?? 'Jamais',
        ];

        // Liste des départements pour le formulaire
        $departements = Departement::orderBy('nom')->get();

        return view('profil.index', compact('stats', 'departements'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . Auth::id(),
            'telephone' => 'nullable|string|max:20',
        ]);

        $user = User::find(Auth::id());
        if ($user) {
            $user->update($validated);
        }

        return back()->with('success', 'Profil mis à jour avec succès.');
    }

    /**
     * Met à jour l'avatar de l'utilisateur.
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = User::find(Auth::id());
        if (!$user) {
            return back()->with('error', 'Utilisateur non trouvé.');
        }

        // Supprimer l'ancien avatar s'il existe
        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        // Stocker le nouvel avatar
        $file = $request->file('avatar');
        $filename = 'avatars/' . Str::uuid() . '.' . $file->getClientOriginalExtension();
        
        $file->storeAs('public', $filename);

        $user->update(['avatar' => $filename]);

        return back()->with('success', 'Photo de profil mise à jour avec succès.');
    }

    /**
     * Supprime l'avatar de l'utilisateur.
     */
    public function deleteAvatar(): RedirectResponse
    {
        $user = User::find(Auth::id());
        if (!$user) {
            return back()->with('error', 'Utilisateur non trouvé.');
        }

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->update(['avatar' => null]);

        return back()->with('success', 'Photo de profil supprimée.');
    }

    public function securite(): View
    {
        $user = Auth::user();
        
        // Récupérer les sessions actives
        $sessions = $this->getActiveSessions();

        return view('profil.securite', compact('sessions'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = User::find(Auth::id());
        if ($user) {
            $user->update([
                'password' => Hash::make($validated['password']),
            ]);
        }

        return back()->with('success', 'Mot de passe modifié avec succès.');
    }

    public function activer2FA(): RedirectResponse
    {
        $user = User::find(Auth::id());
        if ($user) {
            $user->update(['two_factor_enabled' => true]);
        }
        
        return back()->with('success', 'Authentification à deux facteurs activée.');
    }

    public function desactiver2FA(): RedirectResponse
    {
        $user = User::find(Auth::id());
        if ($user) {
            $user->update(['two_factor_enabled' => false]);
        }
        
        return back()->with('success', 'Authentification à deux facteurs désactivée.');
    }

    /**
     * Affiche l'historique des activités de l'utilisateur.
     */
    public function activites(): View
    {
        $activites = HistoriqueValidation::where('validateur_id', Auth::id())
            ->with(['feuilleNote.module'])
            ->latest()
            ->paginate(20);

        return view('profil.activites', compact('activites'));
    }

    /**
     * Déconnecte toutes les autres sessions de l'utilisateur.
     */
    public function deconnecterSessions(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => 'required|current_password',
        ]);

        // Supprimer toutes les sessions sauf la courante
        if (config('session.driver') === 'database') {
            DB::table('sessions')
                ->where('user_id', Auth::id())
                ->where('id', '!=', session()->getId())
                ->delete();
        }

        // Régénérer le token de session
        Auth::logoutOtherDevices($request->password);
        
        return back()->with('success', 'Toutes les autres sessions ont été déconnectées.');
    }

    /**
     * Récupère les sessions actives de l'utilisateur.
     */
    private function getActiveSessions(): array
    {
        if (config('session.driver') !== 'database') {
            return [];
        }

        return DB::table('sessions')
            ->where('user_id', Auth::id())
            ->orderBy('last_activity', 'desc')
            ->get()
            ->map(function ($session) {
                $agent = $session->user_agent ?? '';
                $isCurrent = $session->id === session()->getId();
                
                // Détecter le navigateur/OS basique
                $browser = 'Inconnu';
                if (str_contains($agent, 'Chrome')) $browser = 'Chrome';
                elseif (str_contains($agent, 'Firefox')) $browser = 'Firefox';
                elseif (str_contains($agent, 'Safari')) $browser = 'Safari';
                elseif (str_contains($agent, 'Edge')) $browser = 'Edge';

                $os = 'Inconnu';
                if (str_contains($agent, 'Windows')) $os = 'Windows';
                elseif (str_contains($agent, 'Mac')) $os = 'macOS';
                elseif (str_contains($agent, 'Linux')) $os = 'Linux';
                elseif (str_contains($agent, 'Android')) $os = 'Android';
                elseif (str_contains($agent, 'iPhone')) $os = 'iOS';

                return [
                    'id' => $session->id,
                    'ip' => $session->ip_address ?? 'Inconnue',
                    'browser' => $browser,
                    'os' => $os,
                    'derniere_activite' => \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans(),
                    'is_current' => $isCurrent,
                ];
            })
            ->toArray();
    }
}