<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Models\SlaConfig;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SlaConfigController extends Controller
{
    public function index()
    {
        $configs = SlaConfig::all()->map(fn ($s) => [
            'id' => $s->id,
            'priority' => $s->priority->value,
            'priority_label' => $s->priority->label(),
            'priority_color' => $s->priority->color(),
            'response_time_hours' => $s->response_time_hours,
            'resolution_time_hours' => $s->resolution_time_hours,
        ]);

        $existingPriorities = SlaConfig::pluck('priority')->map(fn ($p) => $p->value)->toArray();
        $availablePriorities = collect(TicketPriority::cases())
            ->filter(fn ($p) => !in_array($p->value, $existingPriorities))
            ->map(fn ($p) => ['value' => $p->value, 'label' => $p->label()])
            ->values();

        return Inertia::render('Admin/SlaConfig', [
            'configs' => $configs,
            'availablePriorities' => $availablePriorities,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'priority' => ['required', Rule::enum(TicketPriority::class), Rule::unique('sla_configs', 'priority')],
            'response_time_hours' => ['required', 'integer', 'min:1'],
            'resolution_time_hours' => ['required', 'integer', 'min:1'],
        ]);

        SlaConfig::create($request->only('priority', 'response_time_hours', 'resolution_time_hours'));

        return back()->with('success', 'Configuration SLA ajoutée.');
    }

    public function update(Request $request, SlaConfig $slaConfig)
    {
        $request->validate([
            'response_time_hours' => ['required', 'integer', 'min:1'],
            'resolution_time_hours' => ['required', 'integer', 'min:1'],
        ]);

        $slaConfig->update($request->only('response_time_hours', 'resolution_time_hours'));

        return back()->with('success', 'Configuration SLA mise à jour.');
    }

    public function destroy(SlaConfig $slaConfig)
    {
        $slaConfig->delete();

        return back()->with('success', 'Configuration SLA supprimée.');
    }
}
