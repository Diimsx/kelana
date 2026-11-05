<?php

namespace App\Filters;

use App\Models\SanctionModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class SanctionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! auth()->loggedIn()) {
            return;
        }

        $userId = auth()->id();
        $sanctionModel = new SanctionModel();
        $activeSanction = $sanctionModel->getActiveSanction($userId);

        if ($activeSanction) {
            $uri = $request->getUri()->getPath();
            $allowed = ['sanctioned', 'logout', 'appeals'];

            $isAllowed = false;
            foreach ($allowed as $path) {
                if (str_starts_with(trim($uri, '/'), $path)) {
                    $isAllowed = true;
                    break;
                }
            }

            if (! $isAllowed) {
                return redirect()->to('/sanctioned');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
