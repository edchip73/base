<?php
require_once __DIR__ . '/config.php';

/**
 * Lista recursivamente a árvore e já conta os PDFs de cada pasta.
 * Cada nó 'dir' recebe a chave 'pdfCount' = total de PDFs (recursivo).
 */
function listTree(string $dir, string $relative = ''): array
{
    $items = [];
    $entries = @scandir($dir) ?: [];

    usort($entries, function ($a, $b) use ($dir) {
        if ($a === '.' || $a === '..') return 0;
        $aDir = is_dir($dir . DIRECTORY_SEPARATOR . $a);
        $bDir = is_dir($dir . DIRECTORY_SEPARATOR . $b);
        if ($aDir !== $bDir) return $aDir ? -1 : 1;
        return strcasecmp($a, $b);
    });

    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..' || $entry[0] === '.') continue;

        $fullPath = $dir . DIRECTORY_SEPARATOR . $entry;
        $relPath  = $relative === '' ? $entry : $relative . '/' . $entry;

        if (is_dir($fullPath)) {
            $children = listTree($fullPath, $relPath);
            // Soma PDFs diretos + PDFs das subpastas
            $pdfCount = 0;
            foreach ($children as $c) {
                if ($c['type'] === 'file') $pdfCount++;
                else $pdfCount += $c['pdfCount'];
            }
            $items[] = [
                'name'     => $entry,
                'path'     => $relPath,
                'type'     => 'dir',
                'children' => $children,
                'pdfCount' => $pdfCount,
            ];
        } else {
            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if (in_array($ext, ALLOWED_EXT, true)) {
                $items[] = [
                    'name' => $entry,
                    'path' => $relPath,
                    'type' => 'file',
                ];
            }
        }
    }
    return $items;
}

/**
 * Renderiza a árvore. Agora cada pasta exibe (N) com o total de PDFs.
 */
function renderTree(array $tree): string
{
    $html = '<ul class="tree">';
    foreach ($tree as $node) {
        if ($node['type'] === 'dir') {
            $hasChildren = !empty($node['children']);
            $count = $node['pdfCount'] ?? 0;

            $html .= '<li class="tree-item dir" data-type="dir" '
                   . 'data-name="' . htmlspecialchars($node['name']) . '" '
                   . 'data-path="' . htmlspecialchars($node['path']) . '">';

            $html .= '<details' . ($hasChildren ? '' : ' class="empty"') . '>';
            $html .= '<summary class="folder">'
                   . '<span class="icon"><i data-lucide="folder"></i></span>'
                   . '<span class="label">' . htmlspecialchars($node['name']) . '</span>'
                   . ' <span class="count" title="Total de PDFs nesta pasta (incluindo subpastas)">('
                   . $count . ')</span>'
                   . '</summary>';

            if ($hasChildren) {
                $html .= renderTree($node['children']);
            } else {
                $html .= '<ul class="tree"><li class="empty-msg">Pasta vazia</li></ul>';
            }
            $html .= '</details></li>';
        } else {
            $url = APP_URL . '/pdf.php?file=' . rawurlencode($node['path']);
            $html .= '<li class="tree-item file" data-type="file" '
                   . 'data-name="' . htmlspecialchars($node['name']) . '" '
                   . 'data-path="' . htmlspecialchars($node['path']) . '">';
            $html .= '<a href="' . htmlspecialchars($url) . '" target="_blank" rel="noopener" class="file-link">'
                   . '<span class="icon"><i data-lucide="file-text"></i></span>'
                   . '<span class="label">' . htmlspecialchars($node['name']) . '</span>'
                   . '</a></li>';
        }
    }
    $html .= '</ul>';
    return $html;
}

/**
 * Calcula totais globais a partir da árvore.
 */
function computeTotals(array $tree): array
{
    $totalPdf = 0;
    $totalDir = 0;

    $walk = function (array $nodes) use (&$walk, &$totalPdf, &$totalDir) {
        foreach ($nodes as $n) {
            if ($n['type'] === 'dir') {
                $totalDir++;
                $walk($n['children']);
            } else {
                $totalPdf++;
            }
        }
    };
    $walk($tree);

    // Quebra por pasta de primeiro nível
    $breakdown = [];
    foreach ($tree as $n) {
        if ($n['type'] === 'dir') {
            $breakdown[] = ['name' => $n['name'], 'count' => $n['pdfCount'] ?? 0];
        }
    }

    return [
        'totalPdf'  => $totalPdf,
        'totalDir'  => $totalDir,
        'breakdown' => $breakdown,
    ];
}

if (!is_dir(BASE_DIR)) {
    http_response_code(500);
    die('Pasta base_conhecimento não encontrada.');
}

$tree    = listTree(BASE_DIR);
$treeHtml = renderTree($tree);
$totals  = computeTotals($tree);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Base de Conhecimento - TI</title>
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
    <link type="image/png" sizes="96x96" rel="icon" href="<?= htmlspecialchars(APP_URL . '/luknet.png', ENT_QUOTES, 'UTF-8') ?>">
    <style>
        :root {
            --ink: #172033;
            --muted: #68748a;
            --line: #dde3ec;
            --navy: #17324d;
            --teal: #0d9488;
            --gold: #d4a72c;
            --paper: #ffffff;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Aptos", "Segoe UI", sans-serif;
            color: var(--ink);
            background:
                linear-gradient(rgba(23, 50, 77, .035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(23, 50, 77, .035) 1px, transparent 1px),
                #f4f7f9;
            background-size: 28px 28px;
        }

        .tree { list-style: none; margin: 0; padding-left: 1.15rem; border-left: 1px solid #dce4eb; }
        .tree-item { margin: .12rem 0; }
        .tree-item.dir > details > summary { cursor: pointer; user-select: none; }
        .tree-item.dir > details > summary::-webkit-details-marker { display: none; }
        .tree-item.dir > details > summary::before {
            content: "";
            width: 7px;
            height: 7px;
            margin-right: .55rem;
            border-right: 2px solid #8291a4;
            border-bottom: 2px solid #8291a4;
            transform: rotate(-45deg);
            transition: transform .16s ease;
        }
        .tree-item.dir > details[open] > summary::before { transform: rotate(45deg) translateY(-2px); }
        .folder, .file-link {
            display: inline-flex;
            min-height: 34px;
            align-items: center;
            gap: .48rem;
            max-width: 100%;
            padding: .42rem .55rem;
            border-radius: 6px;
            text-decoration: none;
            color: var(--ink);
            transition: background .15s ease, color .15s ease, transform .15s ease;
        }
        .folder { width: calc(100% - 8px); font-weight: 650; }
        .folder:hover, .file-link:hover { background: #edf5f4; color: #08766c; }
        .file-link:hover { transform: translateX(2px); }
        .icon { width: 20px; font-size: 1rem; line-height: 1; text-align: center; }
        .label { min-width: 0; flex: 1 1 auto; overflow-wrap: anywhere; }
        .empty-msg { color: #98a3b3; font-style: italic; font-size: .875rem; }

        .count {
            min-width: 28px;
            flex: 0 0 auto;
            margin-left: .15rem;
            padding: .12rem .38rem;
            border: 1px solid #d9e3e7;
            border-radius: 999px;
            background: #f7fafb;
            color: #6b7a8d;
            font-size: .72rem;
            font-weight: 700;
            text-align: center;
        }

        mark.hit { background: #fff0ad; color: #503800; padding: 0 .12em; border-radius: 3px; }
        .tree-item.is-hidden { display: none; }

        .totals-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; }
        .totals-card {
            min-height: 92px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 1rem 1.1rem;
            border: 1px solid var(--line);
            border-left: 3px solid var(--teal);
            border-radius: 6px;
            background: #fbfcfd;
        }
        .totals-card:nth-child(2) { border-left-color: var(--gold); }
        .totals-card:nth-child(3) { border-left-color: #557ca1; }
        .totals-card .num { font-size: 1.65rem; line-height: 1; font-weight: 800; color: var(--navy); }
        .totals-card .lbl { margin-top: .42rem; color: var(--muted); font-size: .72rem; font-weight: 750; text-transform: uppercase; }

        #search:focus { border-color: #0d9488; box-shadow: 0 0 0 3px rgba(13, 148, 136, .12); }
        #clearSearch:hover, button:hover { background: #edf2f5 !important; }

        @media (max-width: 640px) {
            .totals-grid { grid-template-columns: 1fr; }
            .totals-card { min-height: 76px; }
            .tree { padding-left: .65rem; }
            main { padding: 18px 12px 32px !important; }
            header > div { padding: 18px 16px !important; }
            section { padding-left: 14px !important; padding-right: 14px !important; }
            .search-row { width: 100%; }
            .search-row input { width: auto; min-width: 0; flex: 1 1 0; }
            #search + button { width: 86px; flex: 0 0 86px; }
            .tree-header { align-items: flex-start !important; flex-direction: column; }
            .tree-actions { width: 100%; }
            .tree-actions button { flex: 1; }
            .folder { width: calc(100% - 6px); }
            .icon { width: 18px; }
        }

        @media (prefers-reduced-motion: no-preference) {
            .tree-item { animation: reveal .22s ease both; }
            @keyframes reveal {
                from { opacity: 0; transform: translateY(3px); }
                to { opacity: 1; transform: translateY(0); }
            }
        }
    </style>
</head>
<body>

    <header style="background:#17324d;border-bottom:4px solid #d4a72c;color:white">
        <div style="max-width:1180px;margin:auto;padding:22px 24px;display:flex;align-items:center;gap:14px">
            <div style="width:44px;height:44px;display:grid;place-items:center;border:1px solid rgba(255,255,255,.22);border-radius:8px;background:rgba(255,255,255,.08)">
                <i data-lucide="book-open" style="width:23px;height:23px"></i>
            </div>
            <div>
                <h1 style="margin:0;font-size:21px;line-height:1.2;font-weight:750">Base de Conhecimento</h1>
                <p style="margin:5px 0 0;color:#cbd8e5;font-size:13px">Tecnologia da Informação</p>
            </div>
        </div>
    </header>

    <main style="max-width:1180px;margin:auto;padding:28px 24px 40px">

        <section style="background:white;border:1px solid #dde3ec;border-radius:8px;padding:18px 20px 16px;box-shadow:0 8px 28px rgba(31,48,65,.07)">
            <label for="search" style="display:flex;align-items:center;gap:8px;margin-bottom:9px;color:#46566a;font-size:13px;font-weight:750">
                <i data-lucide="search" style="width:16px;height:16px;color:#0d9488"></i>
                Pesquisar na base
            </label>
            <div class="search-row" style="display:flex;gap:8px">
                <input id="search" type="search"
                       placeholder="Ex.: Bitlocker, VPN, NBS, Renault, backup..."
                       autocomplete="off"
                       style="min-width:0;flex:1;height:42px;padding:0 13px;border:1px solid #ccd6e0;border-radius:6px;background:#fbfcfd;color:#172033;font-size:14px;outline:none">
                <button id="clearSearch"
                        style="height:42px;padding:0 14px;border:1px solid #ccd6e0;border-radius:6px;background:#f5f7f9;color:#46566a;font-size:13px;font-weight:700;cursor:pointer">
                    Limpar
                </button>
            </div>
            <p id="searchInfo" style="min-height:18px;margin:8px 0 0;color:#68748a;font-size:12px"></p>
        </section>

        <section style="margin-top:14px;background:white;border:1px solid #dde3ec;border-radius:8px;padding:20px;box-shadow:0 8px 28px rgba(31,48,65,.07)">
            <div class="tree-header" style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid #edf0f4">
                <h2 style="margin:0;color:#46566a;font-size:12px;font-weight:800;text-transform:uppercase">Estrutura de pastas</h2>
                <div class="tree-actions" style="display:flex;gap:6px">
                    <button onclick="document.querySelectorAll('details').forEach(d => d.open = true)"
                            style="height:32px;padding:0 10px;border:1px solid #ccd6e0;border-radius:5px;background:#f8fafb;color:#46566a;font-size:12px;font-weight:700;cursor:pointer">
                        Expandir tudo
                    </button>
                    <button onclick="document.querySelectorAll('details').forEach(d => d.open = false)"
                            style="height:32px;padding:0 10px;border:1px solid #ccd6e0;border-radius:5px;background:#f8fafb;color:#46566a;font-size:12px;font-weight:700;cursor:pointer">
                        Recolher tudo
                    </button>
                </div>
            </div>
            <nav id="treeRoot" style="font-size:14px">
                <?= $treeHtml ?>
            </nav>
        </section>

        <section style="margin-top:14px;background:white;border:1px solid #dde3ec;border-radius:8px;padding:18px 20px;box-shadow:0 8px 28px rgba(31,48,65,.07)">
            <h2 style="margin:0 0 12px;color:#46566a;font-size:12px;font-weight:800;text-transform:uppercase">
                Resumo do acervo
            </h2>

            <div class="totals-grid">
                <div class="totals-card">
                    <div class="num"><?= $totals['totalPdf'] ?></div>
                    <div class="lbl">PDFs no total</div>
                </div>
                <div class="totals-card">
                    <div class="num"><?= $totals['totalDir'] ?></div>
                    <div class="lbl">Pastas</div>
                </div>
                <div class="totals-card">
                    <div class="num"><?= count($totals['breakdown']) ?></div>
                    <div class="lbl">Áreas principais</div>
                </div>
            </div>
        </section>

    </main>

    <footer style="max-width:1180px;margin:0 auto;padding:0 24px 28px;text-align:center;color:#8793a5;font-size:12px">
        Selecione um PDF para abrir em outra guia.
    </footer>

    <script>
    if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 1.8 } });

    (function () {
        const input   = document.getElementById('search');
        const info    = document.getElementById('searchInfo');
        const root    = document.getElementById('treeRoot');
        const clearBt = document.getElementById('clearSearch');

        const originalLabels = new Map();
        root.querySelectorAll('.label').forEach(el => originalLabels.set(el, el.textContent));

        function normalize(s) {
            return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        }

        function highlight(labelEl, term) {
            const original = originalLabels.get(labelEl) || labelEl.textContent;
            if (!term) { labelEl.textContent = original; return; }
            const normOriginal = normalize(original);
            const normTerm     = normalize(term);
            const idx = normOriginal.indexOf(normTerm);
            if (idx === -1) { labelEl.textContent = original; return; }

            const before = original.slice(0, idx);
            const match  = original.slice(idx, idx + term.length);
            const after  = original.slice(idx + term.length);

            labelEl.innerHTML = '';
            labelEl.appendChild(document.createTextNode(before));
            const mark = document.createElement('mark');
            mark.className = 'hit';
            mark.textContent = match;
            labelEl.appendChild(mark);
            labelEl.appendChild(document.createTextNode(after));
        }

        function filter(node, term) {
            const name = normalize(node.dataset.name || '');
            const path = normalize(node.dataset.path || '');
            const matches = name.includes(term) || path.includes(term);

            if (node.dataset.type === 'file') {
                node.classList.toggle('is-hidden', !matches);
                const label = node.querySelector('.label');
                if (label) highlight(label, term);
                return matches;
            }

            const details  = node.querySelector(':scope > details');
            const childLis = node.querySelectorAll(':scope > details > ul > li.tree-item');

            let childHasMatch = false;
            childLis.forEach(li => { if (filter(li, term)) childHasMatch = true; });

            const visible = matches || childHasMatch;
            node.classList.toggle('is-hidden', !visible);

            const label = node.querySelector(':scope > details > summary .label');
            if (label) highlight(label, term);

            if (details) {
                if (visible && term) details.open = true;
                else if (!term) details.open = false;
            }
            return visible;
        }

        function applySearch() {
            const raw  = input.value.trim();
            const term = normalize(raw);
            const topLis = root.querySelectorAll(':scope > ul > li.tree-item');

            if (!term) {
                root.querySelectorAll('.tree-item').forEach(li => li.classList.remove('is-hidden'));
                originalLabels.forEach((txt, el) => { el.textContent = txt; });
                info.textContent = '';
                return;
            }

            topLis.forEach(li => filter(li, term));

            let fileHits = 0, dirHits = 0;
            root.querySelectorAll('li.tree-item.file:not(.is-hidden)').forEach(() => fileHits++);
            root.querySelectorAll('li.tree-item.dir:not(.is-hidden)').forEach(() => dirHits++);

            info.textContent = fileHits === 0
                ? `Nenhum documento encontrado para "${raw}".`
                : `${fileHits} documento(s) em ${dirHits} pasta(s) correspondem a "${raw}".`;
        }

        let t = null;
        input.addEventListener('input', () => {
            clearTimeout(t);
            t = setTimeout(applySearch, 120);
        });

        clearBt.addEventListener('click', () => {
            input.value = ''; applySearch(); input.focus();
        });

        input.addEventListener('keydown', e => {
            if (e.key === 'Escape') { input.value = ''; applySearch(); }
        });
    })();
    </script>
</body>
</html>
