<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    /**
     * Display a listing of subscriptions (із фільтрами за статусом/користувачем).
     */
    public function index(Request $request): View
    {
        $subscriptions = Subscription::query()
            ->with([
                'user:id,name,email,phone_number',
                'service:id,code,name,price',
            ])
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('user_id'), fn ($q, $id) => $q->where('user_id', $id))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('subscriptions.index', compact('subscriptions'));
    }

    /**
     * Show the form for creating a new subscription (використання послуги).
     */
    public function create(): View
    {
        return view('subscriptions.create', $this->formData());
    }

    /**
     * Store a newly created subscription.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        Subscription::create($validated);

        return redirect()->route('subscriptions.index')
            ->with('success', 'Підписку на послугу створено.');
    }

    /**
     * Display the specified subscription.
     */
    public function show(Subscription $subscription): View
    {
        $subscription->load([
            'user:id,name,email,phone_number',
            'service:id,code,name,price,description',
        ]);

        return view('subscriptions.show', ['subscription' => $subscription]);
    }

    /**
     * Show the form for editing the subscription.
     */
    public function edit(Subscription $subscription): View
    {
        return view('subscriptions.edit', $this->formData($subscription));
    }

    /**
     * Update the specified subscription.
     */
    public function update(Request $request, Subscription $subscription): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $subscription->update($validated);

        return redirect()->route('subscriptions.index')
            ->with('success', 'Підписку оновлено.');
    }

    /**
     * Remove the specified subscription.
     */
    public function destroy(Subscription $subscription): RedirectResponse
    {
        $subscription->delete();

        return redirect()->route('subscriptions.index')
            ->with('success', 'Підписку успішно видалено.');
    }

    /**
     * @return array{users: Collection, services: Collection, subscription: ?Subscription}
     */
    private function formData(?Subscription $subscription = null): array
    {
        return [
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'services' => Service::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'price']),
            'subscription' => $subscription,
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'started_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:started_at'],
            'status' => ['required', 'string', 'in:active,paused,cancelled'],
        ];
    }
}
