<?php

namespace App\Http\Controllers;

use App\Http\Requests\MapParamsRequest;
use App\Services\MapGen\MapGenerator;
use App\Services\MapStats\MapStatsRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class MapController extends Controller
{
    public function index(): \Illuminate\Contracts\View\View
    {
        return view('maps.index');
    }

    public function search(MapParamsRequest $request): RedirectResponse
    {
        // HTML-форма не умеет подставлять сид в путь, поэтому перенаправляем на /maps/{seed}.
        // Перенаправление обращением к карте не считается: статистика пишется только в show().
        return redirect()->route('maps.show', $request->validatedMap());
    }

    public function show(MapParamsRequest $request, MapStatsRecorder $stats): Response
    {
        $map = $request->validatedMap();

        $grid = (new MapGenerator($map['seed']))->grid(
            $map['x'],
            $map['y'],
            $map['width'],
            $map['height'],
        );

        // Страница отрисовывается полностью до записи статистики:
        // обращение считается только при успешной выдаче карты.
        $html = view('maps.show', ['map' => $map, 'grid' => $grid])->render();

        $stats->record($map['seed'], $map['x'], $map['y'], $map['width'], $map['height']);

        return response($html);
    }
}