<?php

namespace App\Http\Controllers;

use App\Models\Departement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class UtilisateurController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with(['roles', 'departement']);

        // Filtres
        if ($request->filled('role')) {
            $query->role($request->role);
        }

        if ($request->filled('departement_id')) {
            $query->where('departement_id', $request->departement_id);
        }

        if ($request->filled('actif')) {
            $query->where('actif', $request->actif === '1');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $utilisateurs = $query->latest()->paginate(20);

        $roles = Role::all();
        $departements = Departement::orderBy('nom')->get();

        // Statistiques
        $enseignantsCount = 0;
        $adminsCount = 0;
        try {
            $enseignantsCount = User::role('enseignant')->count();
        } catch (\Spatie\Permission\Exceptions\RoleDoesNotExist $e) {
            // Role doesn't exist yet
        }
        try {
            $adminsCount = User::role(['admin', 'super-admin'])->count();
        } catch (\Spatie\Permission\Exceptions\RoleDoesNotExist $e) {
            // Role doesn't exist yet
        }
        
        $stats = [
            'total' => User::count(),
            'actifs' => User::where('actif', true)->count(),
            'inactifs' => User::where('actif', false)->count(),
            'nouveaux_ce_mois' => User::whereMonth('created_at', now()->month)->count(),
            'enseignants' => $enseignantsCount,
            'admins' => $adminsCount,
        ];

        return view('utilisateurs.index', compact('utilisateurs', 'roles', 'departements', 'stats'));
    }

    public function create(): View
    {
        $roles = Role::all();
        $departements = Departement::orderBy('nom')->get();
        
        return view('utilisateurs.create', compact('roles', 'departements'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'telephone' => 'nullable|string|max:20',
            'departement_id' => 'nullable|exists:departements,id',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,name',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['actif'] = $request->boolean('actif', true);

        DB::beginTransaction();
        
        try {
            $user = User::create($validated);

            if (!empty($request->roles)) {
                $user->syncRoles($request->roles);
            }

            DB::commit();

            return redirect()->route('utilisateurs.index')
                ->with('success', 'Utilisateur créé avec succès.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Erreur lors de la création: ' . $e->getMessage());
        }
    }

    public function show(User $utilisateur): View
    {
        $utilisateur->load(['roles', 'departement', 'feuillesNotesCreees.module']);

        // Statistiques de l'utilisateur
        $stats = [
            'feuilles_creees' => $utilisateur->feuillesNotesCreees()->count(),
            'validations' => $utilisateur->historiqueValidations()->count(),
            'derniere_connexion' => $utilisateur->last_login_at?->diffForHumans() ?? 'Jamais',
        ];

        return view('utilisateurs.show', compact('utilisateur', 'stats'));
    }

    public function edit(User $utilisateur): View
    {
        $roles = Role::all();
        $departements = Departement::orderBy('nom')->get();
        
        return view('utilisateurs.edit', compact('utilisateur', 'roles', 'departements'));
    }

    public function update(Request $request, User $utilisateur): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $utilisateur->id,
            'telephone' => 'nullable|string|max:20',
            'departement_id' => 'nullable|exists:departements,id',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,name',
        ]);

        if ($request->filled('password')) {
            $request->validate([
                'password' => 'min:8|confirmed',
            ]);
            $validated['password'] = Hash::make($request->password);
        }

        $validated['actif'] = $request->boolean('actif', true);

        DB::beginTransaction();

        try {
            $utilisateur->update($validated);

            if ($request->has('roles')) {
                $utilisateur->syncRoles($request->roles ?? []);
            }

            DB::commit();

            return redirect()->route('utilisateurs.index')
                ->with('success', 'Utilisateur mis à jour avec succès.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
        }
    }

    public function destroy(User $utilisateur): RedirectResponse
    {
        // Empêcher la suppression de son propre compte
        if ($utilisateur->id === Auth::id()) {
            return back()->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        // Empêcher la suppression du super-admin principal
        if ($utilisateur->hasRole('super-admin') && User::role('super-admin')->count() <= 1) {
            return back()->with('error', 'Impossible de supprimer le dernier super-administrateur.');
        }

        $utilisateur->delete();

        return redirect()->route('utilisateurs.index')
            ->with('success', 'Utilisateur supprimé avec succès.');
    }

    public function roles(User $utilisateur): View
    {
        $roles = Role::all();
        return view('utilisateurs.roles', compact('utilisateur', 'roles'));
    }

    public function assignRoles(Request $request, User $utilisateur): RedirectResponse
    {
        $utilisateur->syncRoles($request->roles ?? []);

        return redirect()->route('utilisateurs.index')
            ->with('success', 'Rôles assignés avec succès.');
    }

    /**
     * Active un utilisateur.
     */
    public function activer(User $utilisateur): RedirectResponse
    {
        $utilisateur->update(['actif' => true]);

        return back()->with('success', 'Utilisateur activé avec succès.');
    }

    /**
     * Désactive un utilisateur.
     */
    public function desactiver(User $utilisateur): RedirectResponse
    {
        // Empêcher de se désactiver soi-même
        if ($utilisateur->id === Auth::id()) {
            return back()->with('error', 'Vous ne pouvez pas désactiver votre propre compte.');
        }

        $utilisateur->update(['actif' => false]);

        return back()->with('success', 'Utilisateur désactivé avec succès.');
    }

    /**
     * Réinitialise le mot de passe d'un utilisateur.
     */
    public function resetPassword(User $utilisateur): RedirectResponse
    {
        $newPassword = \Illuminate\Support\Str::random(12);
        
        $utilisateur->update([
            'password' => Hash::make($newPassword),
        ]);

        // TODO: Envoyer le nouveau mot de passe par email
        // $utilisateur->notify(new \App\Notifications\PasswordResetNotification($newPassword));

        return back()->with('success', "Mot de passe réinitialisé. Nouveau mot de passe: {$newPassword}");
    }

    /**
     * Import d'utilisateurs en masse.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'fichier' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('fichier');
        $handle = fopen($file->getPathname(), 'r');

        // Lire l'en-tête
        $header = fgetcsv($handle, 0, ';');
        
        $importes = 0;
        $erreurs = 0;

        DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle, 0, ';')) !== false) {
                if (count($row) < 2) continue;

                $data = array_combine($header, $row);

                // Vérifier si l'email existe déjà
                if (User::where('email', $data['email'] ?? '')->exists()) {
                    $erreurs++;
                    continue;
                }

                try {
                    $user = User::create([
                        'name' => $data['name'] ?? $data['nom'] ?? 'Sans nom',
                        'email' => $data['email'],
                        'password' => Hash::make($data['password'] ?? 'password123'),
                        'telephone' => $data['telephone'] ?? null,
                        'actif' => true,
                    ]);

                    if (!empty($data['role'])) {
                        $user->assignRole($data['role']);
                    }

                    $importes++;
                } catch (\Exception $e) {
                    $erreurs++;
                }
            }

            fclose($handle);
            DB::commit();

            return back()->with('success', "{$importes} utilisateur(s) importé(s), {$erreurs} erreur(s).");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erreur lors de l\'import: ' . $e->getMessage());
        }
    }

    /**
     * Export des utilisateurs.
     */
    public function export(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $users = User::with('roles')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="utilisateurs_' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($users) {
            $handle = fopen('php://output', 'w');
            
            // BOM UTF-8
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            
            // En-têtes
            fputcsv($handle, ['Nom', 'Email', 'Téléphone', 'Rôles', 'Actif', 'Date création'], ';');
            
            foreach ($users as $user) {
                fputcsv($handle, [
                    $user->name,
                    $user->email,
                    $user->telephone ?? '',
                    $user->roles->pluck('name')->implode(', '),
                    $user->actif ? 'Oui' : 'Non',
                    $user->created_at->format('d/m/Y'),
                ], ';');
            }
            
            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Recherche d'utilisateurs (API pour autocomplete).
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q', '');

        $users = User::where('actif', true)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('email', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get(['id', 'name', 'email']);

        return response()->json($users);
    }
}