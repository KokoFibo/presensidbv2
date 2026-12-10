<?php

namespace App\Http\Middleware;

use App\Models\DeveloperEmployeeContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveDeveloperEmployeeContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $developer = $request->user();

        if ($developer?->isDeveloper()) {
            $request->attributes->set('developer_user', $developer);
            $tokenId = $developer->currentAccessToken()?->getKey();
            $context = $tokenId === null
                ? null
                : DeveloperEmployeeContext::query()
                    ->with('employee')
                    ->where('token_id', $tokenId)
                    ->where('developer_user_id', $developer->id)
                    ->first();

            if ($context !== null) {
                $employee = $context->employee;

                if (
                    $employee !== null
                    && $employee->is_active
                    && ! $employee->isDeveloper()
                    && filled($employee->db_code)
                    && filled($employee->nip)
                ) {
                    $request->attributes->set('developer_employee_context', $context);
                    $request->setUserResolver(fn () => $employee);
                } else {
                    $context->delete();
                }
            }
        }

        return $next($request);
    }
}
