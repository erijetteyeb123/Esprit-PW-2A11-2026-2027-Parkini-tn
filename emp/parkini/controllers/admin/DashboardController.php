<?php
class DashboardController extends Controller
{
    public function index(): void
    {
        $this->render('admin/dashboard', [
            'title'     => 'Tableau de bord – Employés & Plannings',
            'nbEmployes' => Employe::count(),
            'nbPlannings' => Planning::count(),
            'nbAujourdhui' => Planning::count('date = CURDATE() AND statut <> "annule"'),
            'prochains' => array_slice(array_reverse(Planning::all(0, date('Y-m-d'))), 0, 8),
        ]);
    }
}
