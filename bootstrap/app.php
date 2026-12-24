<?php

use App\Http\Middleware\EnsureActiveAccount;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [EnsureActiveAccount::class]);
        $middleware->redirectUsersTo(fn (Request $request) => route(
            $request->user()->is_scheme_admin ? 'admin.scheme-documents.index' : 'dashboard'
        ));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            if ($request->isMethod('POST') && $request->is('admin/scheme-documents') && ! $request->expectsJson()) {
                return response()->view('admin.scheme-upload-too-large', [], 413);
            }
        });

        $exceptions->render(function (HttpException $exception, Request $request) {
            if (! $exception->getPrevious() instanceof TokenMismatchException
                || ! $request->isMethod('POST')
                || ! $request->routeIs('logout')) {
                return null;
            }

            if ($request->user() === null) {
                return redirect()->route('login');
            }

            return redirect()->route($request->user()->is_scheme_admin ? 'admin.scheme-documents.index' : 'dashboard')
                ->with('status', 'The sign-out form expired. Select Sign out again.');
        });
    })->create();
