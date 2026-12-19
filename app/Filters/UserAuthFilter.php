<?php

namespace App\Filters;

use App\Services\UserAuthService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class UserAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $authService = new UserAuthService();
        $user = $authService->tryAutoLogin($request);

        if (! $user || ! session('auth_user_id') || session('auth_user_authenticated') !== true) {
            return redirect()->to(site_url('login'));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Preserve any cookies staged in service('response') (such as rotated remember-me cookie)
        $globalResponse = service('response');
        foreach ($globalResponse->getCookies() as $cookie) {
            if (! $response->hasCookie($cookie->getName())) {
                $response = $response->setCookie($cookie);
            }
        }

        return $response;
    }
}
