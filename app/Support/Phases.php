<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Checklist até o embarque: fases fixas contadas a partir da data de ida. */
final class Phases
{
    public const LIST = [
        [180, '6 meses antes', ['Passaporte válido por pelo menos 6 meses após a volta', 'Pesquisar se o país exige visto ou autorização eletrônica', 'Definir orçamento e meta do cofrinho', 'Criar alerta de preço das passagens']],
        [120, '4 meses antes', ['Comprar passagens', 'Reservar hospedagem com cancelamento grátis', 'Fechar os cards Imperdível e Muito bom']],
        [90, '3 meses antes', ['Comprar ingressos com horário marcado', 'Reservar trens/voos internos', 'Distribuir os cards no roteiro dia a dia']],
        [60, '2 meses antes', ['Contratar seguro viagem', 'Conferir vacinas exigidas', 'Reservar restaurantes concorridos']],
        [30, '1 mês antes', ['Cartão internacional ou conta global', 'Chip/eSIM para internet', 'Comprar um pouco de moeda local em espécie']],
        [14, '2 semanas antes', ['Separar a mala pelo clima', 'Adaptador de tomada', 'Baixar mapas offline']],
        [7, '1 semana antes', ['Pasta de documentos impressa e no celular', 'Avisar o banco sobre a viagem', 'Conferir a previsão do tempo']],
        [1, 'Véspera', ['Check-in online', 'Bagagem de mão com documentos e remédios', 'Sair cedo para o aeroporto']],
    ];

    /**
     * Fases ajustadas aos dias que a pessoa tem até a ida.
     * Com 180 dias ou mais, usa os prazos padrão (6 meses, 4 meses...).
     * Com menos, encolhe tudo na mesma proporção, a partir do dia em que a viagem foi criada.
     * Cada tarefa tem a chave "fase-índice", a mesma usada em trips.done.
     * Situação: done | current | late | future (timing = só pela data).
     */
    public static function forTrip(?CarbonImmutable $start, array $done, ?CarbonImmutable $planned = null, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $offsets = self::offsets($start, $planned ?? $today);
        $out = [];

        foreach (self::LIST as $p => [, $default, $tasks]) {
            $days = $offsets[$p];
            $from = $start?->subDays($days);
            $to = $start?->subDays($offsets[$p + 1] ?? 0);   // até o início da próxima fase (ou a ida)
            // prazo padrão: nomes fixos; prazo encolhido: meses e dias exatos até a ida
            $title = $days <= 1 ? 'Véspera' : ($days === self::LIST[$p][0] || ! $start ? $default : self::span($from, $start).' antes');
            $length = $start ? self::span($from, $to) : null;   // quanto tempo a fase dura
            $items = [];
            foreach ($tasks as $i => $text) {
                $items[] = ['key' => "$p-$i", 'text' => $text, 'done' => ! empty($done["$p-$i"])];
            }
            $doneCount = count(array_filter($items, fn ($t) => $t['done']));

            $timing = match (true) {
                ! $start => 'future',
                $today->lt($from) => 'future',
                $today->lt($to) => 'current',
                default => 'late',
            };
            $status = $doneCount === count($items) ? 'done' : $timing;

            $out[] = compact('title', 'length', 'days', 'from', 'to', 'items', 'status', 'timing', 'doneCount');
        }

        return $out;
    }

    /** Dias antes da ida em que cada fase começa, encolhidos para caber no prazo e sempre em ordem. */
    public static function offsets(?CarbonImmutable $start, CarbonImmutable $planned): array
    {
        $base = array_column(self::LIST, 0);
        $window = $start ? max(1, (int) $planned->diffInDays($start, false)) : $base[0];
        $k = min(1, $window / $base[0]);
        $out = [];
        $next = 0;
        for ($i = count($base) - 1; $i >= 0; $i--) {       // de trás para frente: cada fase pelo menos 1 dia antes da seguinte
            $next = $out[$i] = max((int) round($base[$i] * $k), $next + 1);
        }
        ksort($out);

        return $out;
    }

    /** "3 meses e 13 dias", "1 mês", "26 dias" — pelo calendário, não por 30 dias. */
    public static function span(CarbonImmutable $a, CarbonImmutable $b): string
    {
        $d = $a->diff($b);
        $m = $d->y * 12 + $d->m;
        $parts = array_filter([
            $m ? $m.' '.($m > 1 ? 'meses' : 'mês') : null,
            $d->d ? $d->d.' '.($d->d > 1 ? 'dias' : 'dia') : null,
        ]);

        return implode(' e ', $parts) ?: '1 dia';
    }
}
