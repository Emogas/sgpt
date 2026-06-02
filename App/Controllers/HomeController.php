<?php

namespace App\Controllers;

use App\Core\Controller;

class HomeController extends Controller
{
    public function index()
    {
        $this->render('inicio');
    }

    public function login()
    {
        if (isset($_SESSION['user'])) {
            $user = $_SESSION['user'];
            $role = $user['role'] ?? 'estudante';
            $this->redirect($role);
        }

        $this->render('index');
    }

    public function cadastro()
    {
        $this->render('cadastro');
    }

    public function loading()
    {
        $this->render('loading');
    }

    public function confirmarSaida()
    {
        $this->render('confirmar_saida');
    }
}
