<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $query = Client::query();

        // Server-side search logic
        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $clients = $query->latest()->paginate(15)->withQueryString();

        return view('admin.clients', compact('clients'));
    }

    /**
     * Show dedicated create client form.
     */
    public function create()
    {
        return view('admin.clients.create');
    }

    /**
     * Store a newly created client in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->validateClient($request);

        $client = Client::create($validated);

        if ($request->wantsJson() || $request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Client created successfully!',
                'client' => $client,
            ]);
        }

        return redirect()->route('admin.clients')->with('success', 'Client created successfully!');
    }

    public function show(Request $request, Client $client)
    {
        $client->load('pallets');

        if ($request->wantsJson() || $request->ajax() || $request->expectsJson()) {
            return response()->json([
                'client' => $client,
                'pallets' => $client->pallets,
            ]);
        }

        return view('admin.clients.show', compact('client'));
    }

    /**
     * Show dedicated edit client form.
     */
    public function edit(Client $client)
    {
        return view('admin.clients.edit', compact('client'));
    }

    public function update(Request $request, Client $client)
    {
        $validated = $this->validateClient($request, $client);

        $client->update($validated);

        if ($request->wantsJson() || $request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Client updated successfully!',
                'client' => $client,
            ]);
        }

        return redirect()->route('admin.clients')->with('success', 'Client updated successfully!');
    }

    public function destroy(Client $client)
    {
        try {
            $client->delete();

            return redirect()->route('admin.clients')->with('success', 'Client moved to trash successfully.');
        } catch (\Throwable $e) {
            return redirect()->route('admin.clients')->with('error', 'Failed to delete client: ' . $e->getMessage());
        }
    }

    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:clients,id',
        ]);

        $deletedCount = Client::whereIn('id', $validated['ids'])->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "{$deletedCount} client(s) moved to trash successfully.",
            ]);
        }

        return redirect()->route('admin.clients')->with('success', "{$deletedCount} client(s) moved to trash successfully.");
    }

    /**
     * Validate client fields and enforce unique email/phone (especially when same name exists).
     */
    private function validateClient(Request $request, ?Client $client = null): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'email' => ($email = trim((string) $request->input('email', ''))) !== '' ? $email : null,
            'phone' => ($phone = trim((string) $request->input('phone', ''))) !== '' ? $phone : null,
            'company' => ($company = trim((string) $request->input('company', ''))) !== '' ? $company : null,
            'address' => ($address = trim((string) $request->input('address', ''))) !== '' ? $address : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('clients', 'email')->ignore($client?->id)->whereNull('deleted_at'),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('clients', 'phone')->ignore($client?->id)->whereNull('deleted_at'),
            ],
            'company' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Client full name is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already registered to another client.',
            'phone.unique' => 'This phone number is already registered to another client.',
        ]);

        // If another active client with the same name already exists, require both unique email and unique phone
        $sameNameExists = Client::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($validated['name'])])
            ->when($client, fn ($q) => $q->where('id', '!=', $client->id))
            ->exists();

        if ($sameNameExists) {
            $errors = [];
            if (empty($validated['email'])) {
                $errors['email'] = 'A client with this name already exists. A unique email address is required.';
            }
            if (empty($validated['phone'])) {
                $errors['phone'] = 'A client with this name already exists. A unique phone number is required.';
            }
            if (!empty($errors)) {
                throw ValidationException::withMessages($errors);
            }
        }

        return $validated;
    }
}
