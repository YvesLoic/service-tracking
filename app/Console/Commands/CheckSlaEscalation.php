<?php

namespace App\Console\Commands;

use App\Models\SavTicket;
use App\Models\SlaConfig;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckSlaEscalation extends Command
{
    protected $signature = 'sla:check-escalation';
    protected $description = 'Vérifie les tickets SAV et signale les dépassements SLA';

    public function handle(): int
    {
        $slaConfigs = SlaConfig::all()->keyBy(fn ($s) => $s->priority->value);

        $openTickets = SavTicket::with('assignee:id,name', 'client:id,raison_sociale')
            ->whereNotIn('status', ['resolu', 'non_reparable', 'cloture'])
            ->get();

        $escalations = [];

        foreach ($openTickets as $ticket) {
            $sla = $slaConfigs[$ticket->priority->value] ?? null;
            if (!$sla) continue;

            $hoursSinceOpen = $ticket->opened_at->diffInHours(now());

            // Level 1: Response time exceeded (not yet assigned)
            if (!$ticket->assigned_at && $hoursSinceOpen > $sla->response_time_hours) {
                $escalations[] = [
                    'ticket' => $ticket->ticket_number,
                    'level' => 'technicien',
                    'type' => 'response',
                    'message' => "Ticket {$ticket->ticket_number} — Première réponse en retard ({$hoursSinceOpen}h > {$sla->response_time_hours}h cible)",
                ];
            }

            // Level 2: Resolution time exceeded
            if ($hoursSinceOpen > $sla->resolution_time_hours) {
                $escalations[] = [
                    'ticket' => $ticket->ticket_number,
                    'level' => 'gestionnaire',
                    'type' => 'resolution',
                    'message' => "Ticket {$ticket->ticket_number} — Résolution en retard ({$hoursSinceOpen}h > {$sla->resolution_time_hours}h cible)",
                ];
            }

            // Level 3: 2x resolution time exceeded
            if ($hoursSinceOpen > $sla->resolution_time_hours * 2) {
                $escalations[] = [
                    'ticket' => $ticket->ticket_number,
                    'level' => 'admin',
                    'type' => 'critical',
                    'message' => "CRITIQUE — Ticket {$ticket->ticket_number} dépasse 2x le SLA ({$hoursSinceOpen}h > " . ($sla->resolution_time_hours * 2) . "h)",
                ];
            }
        }

        foreach ($escalations as $esc) {
            Log::channel('daily')->warning("[SLA Escalade][{$esc['level']}] {$esc['message']}");
        }

        $this->info(count($escalations) . " escalade(s) SLA détectée(s).");

        return self::SUCCESS;
    }
}
