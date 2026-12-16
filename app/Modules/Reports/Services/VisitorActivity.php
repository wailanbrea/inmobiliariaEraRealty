<?php

namespace App\Modules\Reports\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class VisitorActivity
{
    public const ZONE = 'America/Santo_Domingo';

    // Conteo lineal: un bit por posición aleatoria, combinable entre días
    // sin guardar la identidad de cada visitante ni vincularla a una página.
    private const BITS = 262144;

    private function read(string $name): array
    {
        $disk = Storage::disk('activity');

        return $disk->exists($name)
            ? json_decode($disk->get($name), true, 512, JSON_THROW_ON_ERROR)
            : [];
    }

    private function write(string $name, array $data): void
    {
        File::replace(Storage::disk('activity')->path($name), json_encode($data, JSON_THROW_ON_ERROR), 0600);
    }

    public function online(): int
    {
        $cutoff = now()->timestamp - 300;

        return count(array_filter($this->read('presence.json'), fn ($time) => $time > $cutoff));
    }

    public function record(string $id, string $page, bool $view, string $source, string $device, string $country): void
    {
        $disk = Storage::disk('activity');
        File::ensureDirectoryExists($disk->path(''), 0700);
        $lock = fopen($disk->path('writer.lock'), 'c');
        try {
            if (! flock($lock, LOCK_EX)) {
                throw new RuntimeException('No se pudo bloquear el contador.');
            }
            $now = now(self::ZONE);
            $time = $now->timestamp;
            $active = array_filter($this->read('presence.json'), fn ($last) => $last > $time - 1800);
            $last = $active[$id] ?? null;
            $date = $now->toDateString();
            $newDay = ! $last || $last < $now->copy()->startOfDay()->timestamp;

            if ($view || $newDay) {
                $day = $this->read($date.'.json');
                $bits = isset($day['bits']) ? base64_decode($day['bits']) : $this->blank();
                $slot = hexdec(substr($id, 0, 7)) % self::BITS;
                $byte = intdiv($slot, 8);
                $bits[$byte] = chr(ord($bits[$byte]) | (1 << ($slot % 8)));
                $day['bits'] = base64_encode($bits);
                if ($view) {
                    $day['pages'][$page] = ($day['pages'][$page] ?? 0) + 1;
                }
                if (! $last) {
                    foreach (['sources' => $source, 'devices' => $device, 'countries' => $country, 'hours' => $now->format('H')] as $group => $key) {
                        $day[$group][$key] = ($day[$group][$key] ?? 0) + 1;
                    }
                }
                $this->write($date.'.json', $day);
            }
            $active[$id] = $time;
            $this->write('presence.json', $active);
        } finally {
            fclose($lock);
        }
    }

    private function blank(): string
    {
        return str_repeat("\0", self::BITS / 8);
    }

    private function estimate(string $bits): int
    {
        $occupied = 0;
        foreach (count_chars($bits, 1) as $byte => $count) {
            $occupied += $count * substr_count(decbin($byte), '1');
        }

        return (int) round(-self::BITS * log1p(-min($occupied, self::BITS - 1) / self::BITS));
    }

    public function summary(Carbon $from, Carbon $to): array
    {
        $today = now(self::ZONE)->startOfDay();
        $previous = $from->copy()->subDays((int) $from->diffInDays($to) + 1);
        $month = $today->copy()->startOfMonth();
        $groups = ['sources' => [], 'devices' => [], 'countries' => [], 'hours' => [], 'pages' => []];
        $periodBits = $previousBits = $monthBits = $this->blank();
        $daily = [];
        $todayCount = 0;
        $files = preg_grep('/^\d{4}-\d{2}-\d{2}\.json$/', Storage::disk('activity')->files());
        $first = $files ? substr(min($files), 0, 10) : null;
        for ($d = $from->copy(); $d <= $to; $d->addDay()) {
            $daily[$d->toDateString()] = $first && $d->toDateString() >= $first ? 0 : null;
        }
        foreach ($files as $file) {
            $date = substr($file, 0, 10);
            $inMonth = $date >= $month->toDateString() && $date <= $today->toDateString();
            $inPrevious = $date >= $previous->toDateString() && $date < $from->toDateString();
            if (! $inMonth && ! $inPrevious && ! isset($daily[$date])) {
                continue;
            }
            $day = $this->read($file);
            $bits = base64_decode($day['bits']);
            if ($inMonth) {
                $monthBits |= $bits;
                if ($date === $today->toDateString()) {
                    $todayCount = $this->estimate($bits);
                }
            }
            if ($inPrevious) {
                $previousBits |= $bits;
            }
            if (! isset($daily[$date])) {
                continue;
            }
            $periodBits |= $bits;
            $daily[$date] = $this->estimate($bits);
            foreach (array_keys($groups) as $group) {
                foreach ($day[$group] ?? [] as $key => $count) {
                    $groups[$group][$key] = ($groups[$group][$key] ?? 0) + $count;
                }
            }
        }
        foreach (array_keys($groups) as $key) {
            arsort($groups[$key]);
        }

        return [
            'online' => $this->online(), 'today' => $todayCount, 'month' => $this->estimate($monthBits),
            'visitors' => $this->estimate($periodBits), 'visits' => array_sum($groups['sources']),
            'views' => array_sum($groups['pages']), 'daily' => $daily, 'groups' => $groups,
            'previous' => $first && $first < $previous->toDateString() ? $this->estimate($previousBits) : null,
            'first' => $first,
        ];
    }
}
