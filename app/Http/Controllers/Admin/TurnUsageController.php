<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\TurnUsageService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Video-call relay (TURN) usage: the month's total against the free allowance, and per doctor.
 */
class TurnUsageController extends Controller
{
    public function __construct(private readonly TurnUsageService $usage) {}

    public function index(Request $request): View
    {
        $month = (string) $request->query('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) || $month > now()->format('Y-m')) {
            $month = now()->format('Y-m');
        }

        // The last twelve months to choose from.
        $months = collect(range(0, 11))->map(fn (int $i) => now()->startOfMonth()->subMonths($i)->format('Y-m'))->all();

        return view('admin.turn_usage.index', $this->usage->month($month) + ['months' => $months]);
    }
}
