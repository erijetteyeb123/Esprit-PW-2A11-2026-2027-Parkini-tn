<?php
class PlanningController extends Controller
{
    public function index(): void
    {
        $idE = (int)($_GET['employe'] ?? 0);
        $date = trim($_GET['date'] ?? '');
        $this->render('admin/plannings/index', [
            'title' => 'Plannings', 'plannings' => Planning::all($idE, $date),
            'employes' => Employe::all(), 'idE' => $idE, 'date' => $date,
        ]);
    }

    public function create(): void
    {
        $data = ['id_employe' => (int)($_GET['employe'] ?? 0), 'date' => date('Y-m-d'),
                 'heure_debut' => '08:00', 'heure_fin' => '16:00', 'statut' => 'prevu'];
        $errors = [];
        if ($this->isPost()) {
            $this->checkCsrf();
            $data = Planning::clean($_POST);
            $errors = Planning::validate($data);
            if (!$errors) {
                Planning::create($data);
                $this->flash('success', 'Planning ajouté avec succès.');
                $this->redirect('planning');
            }
        }
        $this->render('admin/plannings/form', ['title' => 'Nouveau planning', 'data' => $data, 'errors' => $errors, 'id' => 0, 'employes' => Employe::all()]);
    }

    public function edit(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $data = Planning::find($id) ?? $this->notFound();
        $errors = [];
        if ($this->isPost()) {
            $this->checkCsrf();
            $data = Planning::clean($_POST);
            $errors = Planning::validate($data, $id);
            if (!$errors) {
                Planning::update($id, $data);
                $this->flash('success', 'Planning modifié avec succès.');
                $this->redirect('planning');
            }
        }
        $data['heure_debut'] = substr($data['heure_debut'], 0, 5);
        $data['heure_fin'] = substr($data['heure_fin'], 0, 5);
        $this->render('admin/plannings/form', ['title' => 'Modifier le planning', 'data' => $data, 'errors' => $errors, 'id' => $id, 'employes' => Employe::all()]);
    }

    public function delete(): void
    {
        if (!$this->isPost()) $this->redirect('planning');
        $this->checkCsrf();
        Planning::delete((int)($_POST['id'] ?? 0));
        $this->flash('success', 'Planning supprimé.');
        $this->redirect('planning');
    }
}
