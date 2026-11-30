<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Tariff;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    /**
     * Display a listing of services (активні додаткові послуги оператора).
     */
    public function index(Request $request): View
    {
        $services = Service::query()
            ->with('tariffs:id,name,monthly_fee')
            ->when(! $request->boolean('include_inactive'), fn ($q) => $q->where('is_active', true))
            ->orderBy('price')
            ->get();

        return view('services.index', compact('services'));
    }

    /**
     * Show the form for creating a new service.
     */
    public function create(): View
    {
        return view('services.create', $this->formData());
    }

    /**
     * Store a newly created service.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $validated['is_active'] = $request->boolean('is_active');

        $service = Service::create(collect($validated)->except('tariffs')->all());
        $service->tariffs()->sync($validated['tariffs'] ?? []);

        return redirect()->route('services.index')
            ->with('success', 'Послугу «'.$service->name.'» створено.');
    }

    /**
     * Display the specified service.
     */
    public function show(Service $service): View
    {
        $service->load('tariffs:id,name,monthly_fee');

        return view('services.show', ['service' => $service]);
    }

    /**
     * Show the form for editing the service.
     */
    public function edit(Service $service): View
    {
        $service->load('tariffs:id');

        return view('services.edit', $this->formData($service));
    }

    /**
     * Update the specified service.
     */
    public function update(Request $request, Service $service): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $validated['is_active'] = $request->boolean('is_active');

        $service->update(collect($validated)->except('tariffs')->all());
        $service->tariffs()->sync($validated['tariffs'] ?? []);

        return redirect()->route('services.index')
            ->with('success', 'Послугу «'.$service->name.'» оновлено.');
    }

    /**
     * Remove the specified service.
     */
    public function destroy(Service $service): RedirectResponse
    {
        $service->delete();

        return redirect()->route('services.index')
            ->with('success', 'Послугу успішно видалено.');
    }

    /**
     * @return array{tariffs: Collection}
     */
    private function formData(?Service $service = null): array
    {
        return [
            'tariffs' => Tariff::where('is_archived', false)->orderBy('monthly_fee')->get(),
            'service' => $service,
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rules(): array
    {
        return [
            'code' => ['required', 'string', 'min:2', 'max:50'],
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'tariffs' => ['nullable', 'array'],
            'tariffs.*' => ['integer', 'exists:tariffs,id'],
        ];
    }
}
