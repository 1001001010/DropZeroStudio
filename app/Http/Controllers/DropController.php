<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDropRequest;
use App\Http\Requests\UpdateDropRequest;
use App\Models\Drop;
use App\Models\Skin;
use Inertia\{Inertia};
use Illuminate\Support\Facades\DB;
use App\Services\ToyCredentialGenerator;
use Illuminate\Support\Facades\Hash;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class DropController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $drops = Drop::withTrashed()
            ->with('skin')
            ->orderBy('name')
            ->get();

        $today = today();

        $activeDrops = Drop::query()
            ->whereNotNull('sale_started_at')
            ->whereDate('sale_started_at', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('sale_ended_at')
                    ->orWhereDate('sale_ended_at', '>=', $today);
            });

        $stats = [
            'total' => Drop::count(),

            'active' => (clone $activeDrops)->count(),

            'totalQuantity' => Drop::sum('edition_size'),

            'potentialRevenue' => Drop::sum(
                DB::raw('edition_size * price')
            ),
        ];

        return Inertia::render(
            'admin/drops/index',
            [
                'skins' => Skin::get(),
                'drops' => $drops,
                'stats' => $stats,
            ]
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }


    public function store(
        StoreDropRequest $request,
        ToyCredentialGenerator $generator
    ) {
        $data = $request->validated();

        // Секреты существуют только в памяти во время создания.
        $generatedToys = [];

        $drop = DB::transaction(function () use ($data, $generator, &$generatedToys) {
            $drop = Drop::create($data);

            // $today = today();

            // // Определяем статус игрушек по текущему периоду.
            // if (
            //     $drop->production_started_at &&
            //     $drop->production_completed_at &&
            //     $today->betweenIncluded(
            //         $drop->production_started_at,
            //         $drop->production_completed_at,
            //     )
            // ) {
            //     $toyStatus = 'produced';
            // } elseif (
            //     $drop->sale_started_at &&
            //     $drop->sale_ended_at &&
            //     $today->betweenIncluded(
            //         $drop->sale_started_at,
            //         $drop->sale_ended_at,
            //     )
            // ) {
            //     $toyStatus = 'available';
            // } else {
            //     throw ValidationException::withMessages([
            //         'production_started_at' => 'Текущая дата не входит в период изготовления или продаж.',
            //     ]);
            // }

            $toyStatus = $drop->status === 'on_sale'
                ? 'available'
                : 'produced';

            // Генерируем игрушки.
            for ($number = 1; $number <= $drop->edition_size; $number++) {
                $code = $generator->generateCode();
                $secret = $generator->generateSecret();

                $drop->toys()->create([
                    'code' => $code,
                    'secret_hash' => Hash::make($secret),
                    'number' => $number,
                    'status' => $toyStatus,
                ]);

                $generatedToys[] = [
                    'number' => $number,
                    'code' => $code,
                    'secret' => $secret,
                ];
            }

            return $drop;
        });

        try {
            // Формируем PDF после успешного сохранения дропа и игрушек.
            $drop->load('skin');

            $imagePath = $drop->skin?->preview_image
                ? Storage::disk('public')->path($drop->skin->preview_image)
                : null;

            $pdf = Pdf::loadView('pdf.toy-cards', [
                'toys' => $generatedToys,
                'editionSize' => $drop->edition_size,
                'characterName' => $drop->skin?->name,
                'imagePath' => $imagePath,
            ])->setPaper([
                        0,
                        0,
                        255.12,
                        354.33,
                    ]);

            $path = "private/drop-cards/drop-{$drop->id}.pdf";

            if (!Storage::disk('local')->put($path, $pdf->output())) {
                throw new \RuntimeException('Не удалось сохранить PDF-карточки.');
            }

        } catch (\Throwable $exception) {
            // Удаляем дроп и игрушки, если PDF создать не удалось.
            DB::transaction(function () use ($drop) {
                $drop->toys()->forceDelete();
                $drop->forceDelete();
            });

            throw $exception;
        }

        return redirect()
            ->back()
            ->with(
                'success',
                "Дроп создан. Игрушек: {$drop->edition_size}. Карточки сохранены."
            );
    }


    /**
     * Display the specified resource.
     */
    public function show(Drop $drop)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Drop $drop)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateDropRequest $request, Drop $drop)
    {
        $drop->update($request->validated());

        return back()->with('success', 'Дроп успешно обновлён.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Drop $drop)
    {
        //
    }
}