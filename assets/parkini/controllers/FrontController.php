<?php
/** Frontoffice : l'employé consulte son planning */
class FrontController extends Controller
{
    public function index(): void
    {
        $this->render('front/home', ['title' => 'Parkini TN – Espace employé'], 'front');
    }

    public function planning(): void
    {
        $id = (int)($_GET['employe'] ?? 0);
        $employe = $id ? Employe::find($id) : null;
        $this->render('front/planning', [
            'title' => 'Mon planning',
            'employes' => Employe::all(),
            'employe' => $employe,
            'plannings' => $employe ? Planning::upcomingByEmploye($id) : [],
        ], 'front');
    }
}
