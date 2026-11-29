<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Chantier;
use App\Models\Role;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserController extends Controller
{
    public function __construct(private UserService $service) {}

    public function index(Request $request)
    {
        $chantiersActifs = Chantier::where('etat', 'actif')
            ->whereNotNull('responsable_id')
            ->selectRaw('responsable_id, COUNT(*) as total')
            ->groupBy('responsable_id')
            ->pluck('total', 'responsable_id');

        return Inertia::render('Utilisateurs/Index', [
            'utilisateurs' => User::with('role:id,code,nom')->orderBy('name')->get()
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'role_id' => $u->role_id,
                    'role' => $u->role?->nom ?? 'Sans rôle',
                    'role_code' => $u->role?->code,
                    'actif' => (bool) $u->actif,
                    'doit_changer_mot_de_passe' => (bool) $u->doit_changer_mot_de_passe,
                    'chantiers_actifs' => (int) ($chantiersActifs[$u->id] ?? 0),
                ]),
            'roles' => Role::orderBy('id')->get(['id', 'code', 'nom']),
            'moiId' => $request->user()->id,
        ]);
    }

    public function store(UserRequest $request)
    {
        [$user, $motDePasse] = $this->service->creer($request->validated());

        return back()
            ->with('success', "Compte créé pour {$user->name}.")
            ->with('mot_de_passe', ['email' => $user->email, 'valeur' => $motDePasse]);
    }

    public function update(UserRequest $request, User $user)
    {
        $this->service->modifier($user, $request->validated(), $request->user());

        return back()->with('success', 'Utilisateur modifié.');
    }

    public function basculer(Request $request, User $user)
    {
        $this->service->basculer($user, $request->user());

        return back()->with('success', $user->fresh()->actif ? 'Compte réactivé.' : 'Compte désactivé.');
    }

    public function reinitialiser(Request $request, User $user)
    {
        $motDePasse = $this->service->reinitialiser($user, $request->user());

        return back()
            ->with('success', "Mot de passe réinitialisé pour {$user->name}.")
            ->with('mot_de_passe', ['email' => $user->email, 'valeur' => $motDePasse]);
    }
}