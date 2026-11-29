<?php
class EmployeController extends Controller
{
    public function index(): void
    {
        $q = trim($_GET['q'] ?? '');
        $this->render('admin/employes/index', [
            'title' => 'Employés', 'employes' => Employe::all($q), 'q' => $q,
        ]);
    }

    public function show(): void
    {
        $e = Employe::find((int)($_GET['id'] ?? 0)) ?? $this->notFound();
        $this->render('admin/employes/show', [
            'title' => $e['prenom'] . ' ' . $e['nom'], 'e' => $e,
            'plannings' => Planning::all((int)$e['id_employe']),
        ]);
    }

    public function create(): void
    {
        $data = ['statut' => 'actif', 'date_embauche' => date('Y-m-d')];
        $errors = [];
        if ($this->isPost()) {
            $this->checkCsrf();
            $data = Employe::clean($_POST);
            $errors = Employe::validate($data);
            if (!$errors) {
                Employe::create($data);
                $this->flash('success', 'Employé ajouté avec succès.');
                $this->redirect('employe');
            }
        }
        $this->render('admin/employes/form', ['title' => 'Nouvel employé', 'data' => $data, 'errors' => $errors, 'id' => 0]);
    }

    public function edit(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $data = Employe::find($id) ?? $this->notFound();
        $errors = [];
        if ($this->isPost()) {
            $this->checkCsrf();
            $data = Employe::clean($_POST);
            $errors = Employe::validate($data, $id);
            if (!$errors) {
                Employe::update($id, $data);
                $this->flash('success', 'Employé modifié avec succès.');
                $this->redirect('employe');
            }
        }
        $this->render('admin/employes/form', ['title' => 'Modifier l\'employé', 'data' => $data, 'errors' => $errors, 'id' => $id]);
    }

    public function delete(): void
    {
        if (!$this->isPost()) $this->redirect('employe');
        $this->checkCsrf();
        Employe::delete((int)($_POST['id'] ?? 0));
        $this->flash('success', 'Employé supprimé (ses plannings aussi).');
        $this->redirect('employe');
    }
}
