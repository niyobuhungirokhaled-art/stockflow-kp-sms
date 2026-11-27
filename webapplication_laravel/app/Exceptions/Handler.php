<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use App\Support\DashboardDestination;
use Illuminate\Auth\AuthenticationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'otp',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->renderable(function (HttpExceptionInterface $exception, $request) {
            if (!in_array($exception->getStatusCode(), [403, 419], true)
                || $request->is('api/*') || $request->expectsJson() || $request->ajax()) {
                return null;
            }

            $user = $request->user();
            $destination = DashboardDestination::url($user);
            $message = $exception->getStatusCode() === 419
                ? __('navigation_recovery.'.($user ? 'page_expired' : 'session_expired'))
                : __('navigation_recovery.'.($user ? 'access_denied' : 'sign_in'));

            // If the dashboard itself is forbidden, provide a usable page instead
            // of redirecting the browser back into the same exception indefinitely.
            if ($user && $exception->getStatusCode() === 403
                && rtrim($request->getPathInfo(), '/') === rtrim(parse_url($destination, PHP_URL_PATH) ?: '/', '/')) {
                return response()->view('errors.navigation-recovery', ['message' => __('navigation_recovery.dashboard_unavailable')], $exception->getStatusCode());
            }

            if ($request->hasSession()) {
                if ($exception->getStatusCode() === 419) {
                    $request->session()->regenerateToken();
                    $request->session()->forget('url.intended');
                }
                return redirect()->to($destination)->with('navigation_notice', $message);
            }
            return redirect()->to($destination);
        });

        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Marekebisho yameshindwa: Ukubwa wa mzigo wa data (picha) umezidi kikomo kilichowekwa kwenye server. Tafadhali punguza picha au ukubwa wazo.',
                ], 413);
            }

            return redirect()->back()
                ->withInput($request->except(['images', 'images_files', 'image']))
                ->with('error', 'Marekebisho yameshindwa: Picha ulizojaribu kupakia ni kubwa mno kupita kiasi kinachoruhusiwa na server (Post Too Large)! Tafadhali punguza ukubwa au idadi ya picha kisha jaribu tena.');
        });
    }

    protected function unauthenticated($request, AuthenticationException $exception)
    {
        if ($request->is('api/*') || $request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => $exception->getMessage()], 401);
        }
        $response = parent::unauthenticated($request, $exception);
        return $request->hasSession()
            ? $response->with('navigation_notice', __('navigation_recovery.session_expired'))
            : $response;
    }
}
