<?php

namespace App\Http\Controllers;

use App\Services\Visualization\VisualizationService;
use Illuminate\View\View;

class VisualizationController extends Controller
{
    public function index(VisualizationService $viz): View
    {
        $distribution = $viz->distribution();
        $total = array_sum($distribution);

        return view('visualization.index', [
            'total' => $total,
            'payload' => $total === 0 ? null : [
                'distribution' => $distribution,
                'byRating' => $viz->byRating(),
                ...$viz->terms(),
            ],
        ]);
    }
}
