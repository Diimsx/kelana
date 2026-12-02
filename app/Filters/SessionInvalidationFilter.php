<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class SessionInvalidationFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! auth()->loggedIn()) {
            return;
        }

        $userId = auth()->id();
        if ($userId === null) {
            return;
        }

        $db  = Database::connect(config('Auth')->DBGroup);
        $row = $db->table(config('Auth')->tables['users'])
            ->select('password_changed_at')
            ->where('id', $userId)
            ->get()
            ->getRowArray();

        $changedAt = $row['password_changed_at'] ?? null;
        if (empty($changedAt)) {
            return;
        }

        $loginTs   = (int) (session()->get('auth_login_ts') ?? 0);
        $changedTs = strtotime((string) $changedAt);

        // Terminate sessions created before the latest password reset
        if ($changedTs !== false && $loginTs < $changedTs) {
            auth()->logout();
            session()->destroy();

            return redirect()->to(site_url('/login'))
                ->with('error', lang('Auth.sessionInvalidatedByPasswordReset'));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
