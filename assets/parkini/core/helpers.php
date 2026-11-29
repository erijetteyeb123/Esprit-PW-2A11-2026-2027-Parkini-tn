<?php
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function base_url(): string
{
    $d = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return $d;
}

function url(string $c, string $a = 'index', array $params = []): string
{
    return base_url() . '/index.php?' . http_build_query(array_merge(['c' => $c, 'a' => $a], $params));
}

function asset(string $path): string { return base_url() . '/assets/' . ltrim($path, '/'); }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }

function old(array $data, string $key, $default = '') { return $data[$key] ?? $default; }

function label_statut_employe(string $s): array
{
    return ['actif' => ['Actif', 'badge-ok'], 'conge' => ['En congé', 'badge-warn'], 'inactif' => ['Inactif', 'badge-ko']][$s] ?? [$s, 'badge-user'];
}
function label_statut_planning(string $s): array
{
    return ['prevu' => ['Prévu', 'badge-user'], 'realise' => ['Réalisé', 'badge-ok'], 'annule' => ['Annulé', 'badge-ko']][$s] ?? [$s, 'badge-user'];
}
function badge(array $l): string { return '<span class="badge ' . $l[1] . '">' . e($l[0]) . '</span>'; }
function fmt_date(string $d): string { return date('d/m/Y', strtotime($d)); }
function fmt_time(string $t): string { return substr($t, 0, 5); }
