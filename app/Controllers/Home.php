<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        if (auth()->loggedIn()) {
            return redirect()->to('/dashboard');
        }

        return view('home/index');
    }

    public function terms()
    {
        return view('home/legal', [
            'title'   => 'Syarat & Ketentuan - KELANA',
            'docType' => 'terms',
        ]);
    }

    public function privacy()
    {
        return view('home/legal', [
            'title'   => 'Kebijakan Privasi - KELANA',
            'docType' => 'privacy',
        ]);
    }
}
