<?php
abstract class Controller
{
    protected function render(string $view, array $data = [], string $layout = 'admin'): void
    {
        extract($data);
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        ob_start();
        require __DIR__ . '/../views/' . $view . '.php';
        $content = ob_get_clean();
        require __DIR__ . '/../views/layout/' . $layout . '.php';
    }

    protected function redirect(string $c, string $a = 'index', array $params = []): void
    {
        header('Location: ' . url($c, $a, $params));
        exit;
    }

    protected function flash(string $type, string $msg): void
    {
        $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
    }

    protected function isPost(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }

    protected function checkCsrf(): void
    {
        $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
        if (!$ok) { http_response_code(419); exit('Session expirée, rechargez la page.'); }
    }

    protected function notFound(): void
    {
        http_response_code(404);
        $this->render('admin/404', [], 'admin');
        exit;
    }
}
