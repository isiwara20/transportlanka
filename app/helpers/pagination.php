<?php
declare(strict_types=1);

function pagination_allowed_sizes(): array
{
    return [6, 9, 12, 18, 24];
}

/**
 * @return array{page:int,per_page:int}
 */
function pagination_from_request(int $defaultPerPage = 9): array
{
    $allowed = pagination_allowed_sizes();
    $perPage = (int)($_GET['per_page'] ?? $defaultPerPage);
    if (!in_array($perPage, $allowed, true)) {
        $perPage = in_array($defaultPerPage, $allowed, true) ? $defaultPerPage : 9;
    }
    $page = max(1, (int)($_GET['page'] ?? 1));
    return ['page' => $page, 'per_page' => $perPage];
}

/**
 * @return array{total:int,page:int,per_page:int,total_pages:int,offset:int,from:int,to:int}
 */
function pagination_meta(int $total, int $page, int $perPage): array
{
    $perPage = max(1, $perPage);
    $total = max(0, $total);
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, $page), $totalPages);
    $offset = ($page - 1) * $perPage;
    $from = $total === 0 ? 0 : $offset + 1;
    $to = min($total, $offset + $perPage);

    return [
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'from' => $from,
        'to' => $to,
    ];
}

/**
 * Paginate an in-memory result set (portal tables).
 *
 * @param list<array<string,mixed>> $rows
 * @return array{rows:list<array<string,mixed>>,pager:array<string,int>}
 */
function paginate_collection(array $rows, int $defaultPerPage = 9): array
{
    $req = pagination_from_request($defaultPerPage);
    $pager = pagination_meta(count($rows), $req['page'], $req['per_page']);
    $slice = array_slice($rows, $pager['offset'], $pager['per_page']);
    return ['rows' => array_values($slice), 'pager' => $pager];
}

/**
 * Build query string preserving current GET params with overrides.
 */
function pagination_query(array $overrides = [], array $remove = []): string
{
    $query = $_GET;
    foreach ($remove as $key) {
        unset($query[$key]);
    }
    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }
    return http_build_query($query);
}

function pagination_url(array $overrides = [], array $remove = []): string
{
    $requestPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
    $basePath = rtrim((string)(parse_url(BASE_URL, PHP_URL_PATH) ?: ''), '/');
    if ($basePath !== '' && str_starts_with($requestPath, $basePath)) {
        $requestPath = substr($requestPath, strlen($basePath)) ?: '/';
    }
    $rel = ltrim($requestPath, '/');
    if ($rel === '') {
        $rel = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
    }
    $qs = pagination_query($overrides, $remove);
    return url($rel . ($qs !== '' ? '?' . $qs : ''));
}
