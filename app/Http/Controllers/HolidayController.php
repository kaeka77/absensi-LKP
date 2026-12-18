<?php

namespace App\Http\Controllers;

use App\Support\Wib;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function __invoke(Request $request): View
    {
        $calendar = config('holidays');
        $selected = $request->query('tahun');
        abort_unless($selected === null || (is_string($selected) && isset($calendar[$selected])), 404);

        $year = $selected === null ? Wib::today()->year : (int) $selected;

        return view('holidays', [
            'year' => $year,
            'years' => array_keys($calendar),
            'holidays' => $calendar[$year] ?? null,
        ]);
    }
}
