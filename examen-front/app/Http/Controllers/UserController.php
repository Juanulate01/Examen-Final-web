<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        $token = session('access_token');

        if (! $token) {
            return redirect()
                ->route('login')
                ->with('error', 'La sesion ha expirado. Inicia sesion nuevamente.');
        }

        $filter = request()->query('filter');

        try {
            $client = new Client([
                'base_uri' => config('services.academy_api.url'),
                'timeout' => 10,
            ]);

            if ($filter === 'inactive') {
                $response = $client->get('/api/users/inactive', [
                    'headers' => [
                        'Accept' => 'application/json',
                        'Authorization' => 'Bearer ' . $token,
                    ],
                ]);
            } else {
                $response = $client->get('/api/users', [
                    'headers' => [
                        'Accept' => 'application/json',
                        'Authorization' => 'Bearer ' . $token,
                    ],
                ]);
            }

            $body = json_decode($response->getBody()->getContents(), true);
            $users = $body['data']['data'] ?? [];

            return view('layouts.users.index', compact('users', 'filter'));
        } catch (RequestException $e) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'No fue posible cargar el listado de usuarios.');
        }
    }

    public function create()
    {
        $token = session('access_token');

        if (! $token) {
            return redirect()
                ->route('login')
                ->with('error', 'La sesion ha expirado. Inicia sesion nuevamente.');
        }

        return view('layouts.users.register');
    }

    public function store(StoreUserRequest $request)
    {
        $token = session('access_token');

        if (! $token) {
            return redirect()
                ->route('login')
                ->with('error', 'La sesion ha expirado. Inicia sesion nuevamente.');
        }

        $validated = $request->validated();

        try {
            $client = new Client([
                'base_uri' => config('services.academy_api.url'),
                'timeout' => 10,
            ]);

            $client->post('/api/users', [
                'headers' => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer ' . $token,
                ],
                'json' => $validated,
            ]);

            return redirect()
                ->route('users.index')
                ->with('success', 'Usuario registrado correctamente.');
        } catch (RequestException $e) {
            $response = $e->getResponse();

            if ($response) {
                $body = json_decode($response->getBody()->getContents(), true);
                $apiMessage = $body['message'] ?? 'Ocurrio un error al registrar el usuario.';
                $apiErrors = $body['errors'] ?? [];

                return back()
                    ->withErrors($apiErrors ?: ['api' => $apiMessage])
                    ->withInput();
            }

            return back()
                ->withErrors(['api' => 'No fue posible conectar con el backend.'])
                ->withInput();
        }
    }

    public function edit($id)
    {
        $token = session('access_token');

        if (! $token) {
            return redirect()->route('login');
        }

        try {
            $client = new Client([
                'base_uri' => config('services.academy_api.url'),
            ]);

            $userResponse = $client->get("/api/users/{$id}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json',
                ],
            ]);

            $user = json_decode($userResponse->getBody()->getContents(), true);

            return view('layouts.users.edit', compact('user'));
        } catch (RequestException $e) {
            return redirect()->route('users.index')->with('error', 'Error cargando usuario.');
        }
    }

    public function update(UpdateUserRequest $request, $id)
    {
        $token = session('access_token');

        if (! $token) {
            return redirect()->route('login');
        }

        $validated = $request->validated();

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        try {
            $client = new Client([
                'base_uri' => config('services.academy_api.url'),
            ]);

            $client->put("/api/users/{$id}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json',
                ],
                'json' => $validated,
            ]);

            return redirect()
                ->route('users.index')
                ->with('success', 'Usuario actualizado correctamente.');
        } catch (RequestException $e) {
            return back()->with('error', 'Error al actualizar.');
        }
    }

    public function destroy($id)
    {
        $token = session('access_token');

        if (! $token) {
            return redirect()
                ->route('login')
                ->with('error', 'La sesion ha expirado. Inicia sesion nuevamente.');
        }

        try {
            $client = new Client([
                'base_uri' => config('services.academy_api.url'),
                'timeout' => 10,
            ]);

            $client->delete("/api/users/{$id}", [
                'headers' => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer ' . $token,
                ],
            ]);

            return redirect()
                ->route('users.index')
                ->with('success', 'Usuario inactivado correctamente.');
        } catch (RequestException $e) {
            $response = $e->getResponse();

            if ($response) {
                $body = json_decode($response->getBody()->getContents(), true);
                $apiMessage = $body['message'] ?? 'No se pudo inactivar el usuario.';

                return redirect()
                    ->route('users.index')
                    ->with('error', $apiMessage);
            }

            return redirect()
                ->route('users.index')
                ->with('error', 'No fue posible conectar con el backend.');
        }
    }

    public function restore($id)
    {
        $token = session('access_token');

        if (! $token) {
            return redirect()
                ->route('login')
                ->with('error', 'La sesion ha expirado. Inicia sesion nuevamente.');
        }

        try {
            $client = new Client([
                'base_uri' => config('services.academy_api.url'),
                'timeout' => 10,
            ]);

            $client->patch("/api/users/{$id}/restore", [
                'headers' => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer ' . $token,
                ],
            ]);

            return redirect()
                ->route('users.index', ['filter' => 'inactive'])
                ->with('success', 'Usuario restaurado correctamente.');
        } catch (RequestException $e) {
            $response = $e->getResponse();

            if ($response) {
                $body = json_decode($response->getBody()->getContents(), true);
                $apiMessage = $body['message'] ?? 'No se pudo restaurar el usuario.';

                return redirect()
                    ->route('users.index', ['filter' => 'inactive'])
                    ->with('error', $apiMessage);
            }

            return redirect()
                ->route('users.index', ['filter' => 'inactive'])
                ->with('error', 'No fue posible conectar con el backend.');
        }
    }
}
