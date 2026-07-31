<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Services\ValidationDataCheckService;

class CheckValidationData
{
    public function __construct(
        protected ValidationDataCheckService $validationCheckService
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();
        
        // Skip check for maintenance page itself
        if ($request->routeIs('maintenance')) {
            return $next($request);
        }

        // Delegate data check to ValidationDataCheckService
        $validationStatus = $this->validationCheckService->checkValidationData();
        
        // If both validation data tables are empty
        if ($validationStatus['is_pembelian_empty'] && $validationStatus['is_penjualan_empty']) {
            // For non-super_admin users, redirect to maintenance page
            if ($user->role !== 'super_admin') {
                return redirect()->route('maintenance');
            }
        }

        return $next($request);
    }
}
