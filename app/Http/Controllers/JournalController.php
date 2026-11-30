<?php

namespace App\Http\Controllers;

use App\Models\JournalActivite;
use App\Models\User;
use App\Support\LibellesJournal;
use Illuminate\Http\Request;
use Inertia\Inertia;

class JournalController extends Controller
{
    public function index(Request $request)
    {
        $filtres = $request->only('q', 'user_id', 'entite', 'action', 'date_debut', 'date_fin');

        $journal = JournalActivite::with('user:id,name')
            ->when($filtres['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('detail', 'like', "%{$v}%")->orWhere('ip', 'like', "%{$v}%")))
            ->when($filtres['user_id'] ?? null, fn ($q, $v) => $q->where('user_id', $v))
            ->when($filtres['entite'] ?? null, fn ($q, $v) => $q->where('entite', $v))
            ->when($filtres['action'] ?? null, fn ($q, $v) => $q->where('action', $v))
            ->when($filtres['date_debut'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filtres['date_fin'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (JournalActivite $j) => [
                'id' => $j->id,
                'date' => $j->created_at->format('d/m/Y H:i:s'),
                'utilisateur' => $j->user?->name,
                'action' => $j->action,
                'action_label' => LibellesJournal::action($j->action),
                'badge' => LibellesJournal::badge($j->action),
                'entite_label' => $j->entite ? LibellesJournal::entite($j->entite) : null,
                'entite_id' => $j->entite_id,
                'detail' => $j->detail,
                'ip' => $j->ip,
            ]);

        return Inertia::render('Journal/Index', [
            'journal' => $journal,
            'filtres' => $filtres,
            'utilisateurs' => User::orderBy('name')->get(['id', 'name']),
            'actions' => JournalActivite::select('action')->distinct()->orderBy('action')->pluck('action')
                ->map(fn ($a) => ['value' => $a, 'label' => LibellesJournal::action($a)])->values(),
            'entites' => JournalActivite::whereNotNull('entite')->select('entite')->distinct()->orderBy('entite')->pluck('entite')
                ->map(fn ($e) => ['value' => $e, 'label' => LibellesJournal::entite($e)])->values(),
            'resume' => [
                'aujourdhui' => JournalActivite::whereDate('created_at', today())->count(),
                'connexions' => JournalActivite::where('action', 'connexion')->whereDate('created_at', today())->count(),
                'echecs' => JournalActivite::where('action', 'connexion_echouee')->where('created_at', '>=', now()->subDay())->count(),
            ],
        ]);
    }
}