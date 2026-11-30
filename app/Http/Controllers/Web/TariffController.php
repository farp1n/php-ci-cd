<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Tariff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TariffController extends Controller
{
    /**
     * Display a listing of tariffs (активні, із сумісними послугами).
     */
    public function index(Request $request): View
    {
        $tariffs = Tariff::query()
            ->with('services:id,code,name,price')
            ->withCount('contentItems')
            ->when(! $request->boolean('include_archived'), fn ($q) => $q->where('is_archived', false))
            ->orderBy('monthly_fee')
            ->get();

        return view('tariffs.index', compact('tariffs'));
    }

    /**
     * Show the form for creating a new tariff.
     */
    public function create(): View
    {
        return view('tariffs.create');
    }

    /**
     * Store a newly created tariff.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $validated['is_archived'] = $request->boolean('is_archived');

        Tariff::create($validated);

        return redirect()->route('tariffs.index')
            ->with('success', 'Тариф «'.$validated['name'].'» створено.');
    }

    /**
     * Display the specified tariff.
     */
    public function show(Tariff $tariff): View
    {
        $tariff->load([
            'services:id,code,name,price',
            'contentItems:id,type,title,status',
        ]);

        return view('tariffs.show', ['tariff' => $tariff]);
    }

    /**
     * Show the form for editing the tariff.
     */
    public function edit(Tariff $tariff): View
    {
        return view('tariffs.edit', ['tariff' => $tariff]);
    }

    /**
     * Update the specified tariff.
     */
    public function update(Request $request, Tariff $tariff): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $validated['is_archived'] = $request->boolean('is_archived');

        $tariff->update($validated);

        return redirect()->route('tariffs.index')
            ->with('success', 'Тариф «'.$tariff->name.'» оновлено.');
    }

    /**
     * Remove the specified tariff.
     */
    public function destroy(Tariff $tariff): RedirectResponse
    {
        $tariff->delete();

        return redirect()->route('tariffs.index')
            ->with('success', 'Тариф успішно видалено.');
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'monthly_fee' => ['required', 'numeric', 'min:0'],
            'data_limit_gb' => ['nullable', 'numeric', 'min:0'],
            'minutes' => ['nullable', 'integer', 'min:0'],
            'sms' => ['nullable', 'integer', 'min:0'],
            'is_archived' => ['nullable', 'boolean'],
        ];
    }
}
