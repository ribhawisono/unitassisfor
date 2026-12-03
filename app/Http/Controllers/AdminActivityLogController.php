<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use Illuminate\Http\Request;

class AdminActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'module' => 'nullable|string|max:255',
            'action' => 'nullable|string|max:50',
        ]);
        $query = AdminActivityLog::query();
        if (filled($filters['q'] ?? null)) {
            $pattern = '%'.$filters['q'].'%';
            $query->where(fn ($q) => $q->where('actor_name', 'like', $pattern)->orWhere('subject_label', 'like', $pattern));
        }
        foreach (['module', 'action'] as $field) {
            if (filled($filters[$field] ?? null)) {
                $query->where($field, $filters[$field]);
            }
        }

        return response()->view('admin.activity-logs.index', [
            'logs' => $query->latest()->orderByDesc('id')->paginate(25)->withQueryString(),
            'modules' => AdminActivityLog::distinct()->orderBy('module')->pluck('module'),
            'actions' => AdminActivityLog::ACTIONS,
        ])->header('Cache-Control', 'private, no-store');
    }
}
