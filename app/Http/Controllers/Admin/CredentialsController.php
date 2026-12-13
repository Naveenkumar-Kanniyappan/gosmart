<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\EnvironmentCredentialsManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class CredentialsController extends Controller
{
    public function index(EnvironmentCredentialsManager $credentials)
    {
        return view('admin.credentials.index', [
            'groups' => $credentials->groups(),
        ]);
    }

    public function store(Request $request, EnvironmentCredentialsManager $credentials): RedirectResponse|JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'key' => ['required', 'string', 'max:64', 'regex:/\A[A-Z][A-Z0-9_]{0,63}\z/'],
            'value' => ['required', 'string', 'max:4096', 'not_regex:/[\r\n]/'],
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'The environment setting could not be added.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            return back()->withErrors($validator);
        }

        try {
            $credentials->create($validator->validated()['key'], $validator->validated()['value']);
        } catch (RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withErrors(['credentials' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'redirect' => route('admin.credentials.index'),
            ]);
        }

        return redirect()->route('admin.credentials.index')->with('status', 'Environment setting added.');
    }

    public function update(Request $request, string $key, EnvironmentCredentialsManager $credentials): RedirectResponse|JsonResponse
    {
        abort_unless($credentials->has($key), 404);

        $rules = [
            'value' => [
                $credentials->isSensitive($key) ? 'nullable' : 'required',
                'string',
                'max:4096',
                'not_regex:/[\r\n]/',
            ],
        ];
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'The environment setting could not be updated.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            return back()->withErrors($validator);
        }

        try {
            $changed = $credentials->update($key, $validator->validated()['value'] ?? null);
        } catch (RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withErrors(['credentials' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'redirect' => route('admin.credentials.index'),
                'changed' => $changed,
            ]);
        }

        return redirect()->route('admin.credentials.index')->with(
            'status',
            $changed ? 'Environment setting updated.' : 'No value changed. Leave the secret field blank to keep it.'
        );
    }

    public function destroy(Request $request, string $key, EnvironmentCredentialsManager $credentials): RedirectResponse|JsonResponse
    {
        abort_unless($credentials->has($key), 404);

        try {
            $credentials->delete($key);
        } catch (RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withErrors(['credentials' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'redirect' => route('admin.credentials.index'),
            ]);
        }

        return redirect()->route('admin.credentials.index')->with('status', 'Environment setting removed.');
    }
}
