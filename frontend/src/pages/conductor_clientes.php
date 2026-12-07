<?php
/** @var array|null $rutasDisponibles */
/** @var array|null $clientes */
/** @var array|null $selectedRuta */
/** @var int|null $rutaId */
/** @var int|null $totalClientes */
/** @var int|null $clientesAlDia */
/** @var int|null $clientesMorosos */

require_once __DIR__ . '/../components/header.php';

$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (substr($base, -1) !== '/') {
    $base .= '/';
}

$rutasDisponibles = $rutasDisponibles ?? [];
$clientes = $clientes ?? [];
$selectedRuta = $selectedRuta ?? null;
$rutaId = $rutaId ? (int)$rutaId : 0;
$totalClientes = (int)($totalClientes ?? count($clientes));
$clientesAlDia = (int)($clientesAlDia ?? 0);
$clientesMorosos = (int)($clientesMorosos ?? 0);
?>

<div class="max-w-[1200px] mx-auto px-6 py-8">
    <!-- Cabecera y Selector de Ruta -->
    <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-primary">Lista de Clientes y Paradas</h1>
            <p class="text-on-surface-variant text-sm mt-1">
                <?php if ($selectedRuta): ?>
                    <?= htmlspecialchars((string)$selectedRuta['nombre_ruta'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if (!empty($selectedRuta['zona_sector'])): ?>
                        • Sector: <?= htmlspecialchars((string)$selectedRuta['zona_sector'], ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                <?php else: ?>
                    Consulte y marque las paradas atendidas durante su turno de recolección.
                <?php endif; ?>
            </p>
        </div>

        <div class="flex items-center gap-2 w-full md:w-auto">
            <label for="clientesRutaSelector" class="text-sm font-semibold text-on-surface-variant whitespace-nowrap">Ruta:</label>
            <select id="clientesRutaSelector" class="w-full md:w-64 bg-white border border-surface-container-high rounded-xl px-4 py-2.5 text-sm font-semibold text-on-surface focus:ring-2 focus:ring-primary focus:border-primary outline-none cursor-pointer shadow-xs">
                <option value="">Selecciona una ruta...</option>
                <?php foreach ($rutasDisponibles as $ruta): ?>
                    <option value="<?= (int)$ruta['ruta_id'] ?>" <?= ($rutaId === (int)$ruta['ruta_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string)$ruta['nombre_ruta'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <?php if (empty($rutasDisponibles)): ?>
        <div class="bg-white border border-surface-container-high p-10 rounded-xl text-center shadow-sm">
            <span class="material-symbols-outlined text-5xl text-primary/35 mb-2 block">route</span>
            <h3 class="text-lg font-bold text-primary">No hay rutas disponibles</h3>
            <p class="text-sm text-on-surface-variant mt-1">Contacta al gestor operativo para registrar rutas de recolección en el sistema.</p>
        </div>
    <?php elseif (!$selectedRuta): ?>
        <div class="bg-amber-50 border border-amber-200 text-amber-800 p-8 rounded-xl text-center shadow-sm">
            <span class="material-symbols-outlined text-4xl text-amber-500 mb-2 block">warning</span>
            <h3 class="text-lg font-bold">Selecciona una ruta</h3>
            <p class="text-sm opacity-90 mt-1">Elige una ruta en el selector superior para ver las paradas asignadas.</p>
        </div>
    <?php else: ?>
        <!-- Tarjetas / Contadores Compactos -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-4 rounded-xl border border-surface-container-high shadow-sm">
                <span class="text-[11px] font-semibold text-on-surface-variant uppercase tracking-wider block">Total Paradas</span>
                <span class="text-2xl font-black text-primary mt-1 block"><?= $totalClientes ?></span>
            </div>

            <div class="bg-white p-4 rounded-xl border border-surface-container-high shadow-sm">
                <span class="text-[11px] font-semibold text-on-surface-variant uppercase tracking-wider block">Al Día</span>
                <span class="text-2xl font-black text-[#006e2a] mt-1 block"><?= $clientesAlDia ?></span>
            </div>

            <div class="bg-white p-4 rounded-xl border border-surface-container-high shadow-sm">
                <span class="text-[11px] font-semibold text-on-surface-variant uppercase tracking-wider block">Morosos</span>
                <span class="text-2xl font-black text-red-600 mt-1 block"><?= $clientesMorosos ?></span>
            </div>

            <div class="bg-white p-4 rounded-xl border border-surface-container-high shadow-sm col-span-2 lg:col-span-1 flex flex-col justify-between">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold text-on-surface-variant uppercase tracking-wider">Progreso del Turno</span>
                    <button type="button" id="btn-reset-checklist" class="text-[10px] font-bold text-on-surface-variant hover:text-red-600 underline transition-colors" title="Reiniciar marcas de hoy para esta ruta">
                        Reiniciar
                    </button>
                </div>
                <div class="mt-1.5">
                    <div class="flex items-baseline justify-between text-xs font-bold text-primary mb-1">
                        <span id="progress-count">0 / <?= $totalClientes ?></span>
                        <span id="progress-percent">0%</span>
                    </div>
                    <div class="w-full h-2 bg-surface-container rounded-full overflow-hidden">
                        <div id="progress-bar" class="h-full bg-[#00c46a] rounded-full transition-all duration-300" style="width: 0%;"></div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (empty($clientes)): ?>
            <!-- Estado vacío: ruta sin clientes asignados -->
            <div class="bg-white rounded-xl border border-surface-container-high p-12 text-center shadow-sm">
                <span class="material-symbols-outlined text-5xl text-primary/30 block mb-3">home_pin</span>
                <h3 class="text-lg font-bold text-primary">Sin clientes asignados en esta ruta</h3>
                <p class="text-sm text-on-surface-variant mt-1 max-w-md mx-auto">
                    Actualmente no existen suscripciones activas vinculadas a <?= htmlspecialchars((string)$selectedRuta['nombre_ruta'], ENT_QUOTES, 'UTF-8') ?>.
                </p>
            </div>
        <?php else: ?>
            <!-- Barra de Filtros y Búsqueda en Tiempo Real -->
            <div class="bg-white p-4 rounded-xl border border-surface-container-high shadow-sm mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filtrar paradas por estado de pago">
                    <button type="button" data-filter="todos" class="filter-btn px-4 py-2 rounded-full text-xs font-bold transition-all bg-primary text-white shadow-xs">
                        Todos (<?= $totalClientes ?>)
                    </button>
                    <button type="button" data-filter="al_dia" class="filter-btn px-4 py-2 rounded-full text-xs font-bold transition-all bg-surface-container/70 text-on-surface-variant hover:bg-surface-container">
                        Al Día (<?= $clientesAlDia ?>)
                    </button>
                    <button type="button" data-filter="moroso" class="filter-btn px-4 py-2 rounded-full text-xs font-bold transition-all bg-surface-container/70 text-on-surface-variant hover:bg-surface-container">
                        Morosos (<?= $clientesMorosos ?>)
                    </button>
                </div>

                <div class="relative w-full md:w-80">
                    <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-on-surface-variant/70">
                        <span class="material-symbols-outlined text-[18px]">search</span>
                    </span>
                    <input id="search-paradas" type="text" placeholder="Buscar por casa, cliente o referencia..." class="w-full bg-surface-container/60 border-none rounded-full py-2.5 pl-10 pr-4 text-xs text-on-surface placeholder:text-on-surface/50 focus:ring-2 focus:ring-primary outline-none"/>
                </div>
            </div>

            <!-- Listado de Paradas -->
            <div id="paradas-list" class="space-y-4">
                <?php foreach ($clientes as $c): ?>
                    <?php
                    $ubicacionId = (int)($c['ubicacion_id'] ?? 0);
                    $nombrePropiedad = trim((string)($c['nombre_referencia'] ?? '')) ?: ('Parada #' . $ubicacionId);
                    $referenciaTexto = trim((string)($c['descripcion_direccion'] ?? '')) ?: trim((string)($c['direccion'] ?? '')) ?: 'Sin puntos de referencia registrados';
                    $clienteNombre = trim((string)($c['cliente_nombre'] ?? 'Cliente'));
                    $telefono = trim((string)($c['telefono'] ?? ''));
                    $estadoFin = (($c['estado_financiero'] ?? '') === 'moroso') ? 'moroso' : 'al_dia';
                    $esMoroso = ($estadoFin === 'moroso');
                    $lat = (float)($c['latitud'] ?? 0);
                    $lng = (float)($c['longitud'] ?? 0);

                    $mapFocusUrl = $base . 'conductor/dashboard?' . http_build_query([
                        'ruta_id'    => $rutaId,
                        'focus_lat'  => $lat,
                        'focus_lng'  => $lng,
                        'focus_name' => $nombrePropiedad
                    ]);

                    $searchBlob = mb_strtolower($nombrePropiedad . ' ' . $clienteNombre . ' ' . $referenciaTexto, 'UTF-8');
                    ?>
                    <article class="parada-card bg-white rounded-xl border border-surface-container-high shadow-sm p-5 transition-all hover:shadow-md flex flex-col lg:flex-row lg:items-center justify-between gap-4"
                             data-ubicacion-id="<?= $ubicacionId ?>"
                             data-estado="<?= htmlspecialchars($estadoFin, ENT_QUOTES, 'UTF-8') ?>"
                             data-search="<?= htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8') ?>">

                        <!-- Información de la Parada -->
                        <div class="flex items-start gap-3.5 flex-grow">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5 <?= $esMoroso ? 'bg-red-100 text-red-600' : 'bg-emerald-100 text-[#006e2a]' ?>">
                                <span class="material-symbols-outlined text-xl">home_pin</span>
                            </div>

                            <div class="space-y-1.5 flex-grow">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="parada-title font-bold text-base text-primary transition-all">
                                        <?= htmlspecialchars($nombrePropiedad, ENT_QUOTES, 'UTF-8') ?>
                                    </h3>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase <?= $esMoroso ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-[#006e2a]' ?>">
                                        <span class="w-1.5 h-1.5 rounded-full <?= $esMoroso ? 'bg-red-600' : 'bg-[#00c46a]' ?>"></span>
                                        <?= $esMoroso ? 'Moroso' : 'Al Día' ?>
                                    </span>
                                    <span class="parada-done-badge hidden inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-primary text-white">
                                        <span class="material-symbols-outlined text-[13px]">check</span>
                                        Atendida
                                    </span>
                                </div>

                                <!-- Puntos de referencia destacados -->
                                <p class="text-xs text-on-surface bg-surface-container/40 border-l-3 border-primary/40 px-3 py-1.5 rounded-r-lg leading-relaxed">
                                    <strong class="text-primary font-semibold">Referencia:</strong>
                                    <?= htmlspecialchars($referenciaTexto, ENT_QUOTES, 'UTF-8') ?>
                                </p>

                                <!-- Cliente y teléfono -->
                                <div class="flex flex-wrap items-center gap-x-5 gap-y-1 text-xs text-on-surface-variant pt-0.5">
                                    <span class="inline-flex items-center gap-1 font-medium">
                                        <span class="material-symbols-outlined text-[15px] text-primary">person</span>
                                        <?= htmlspecialchars($clienteNombre, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if ($telefono !== ''): ?>
                                        <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $telefono), ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-1 font-semibold text-primary hover:text-secondary hover:underline">
                                            <span class="material-symbols-outlined text-[15px]">call</span>
                                            <?= htmlspecialchars($telefono, ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Acciones de la Parada -->
                        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 lg:flex-shrink-0 pt-3 lg:pt-0 border-t lg:border-t-0 border-surface-container">
                            <a href="<?= htmlspecialchars($mapFocusUrl, ENT_QUOTES, 'UTF-8') ?>" class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold border border-primary/30 text-primary hover:bg-primary hover:text-white transition-all whitespace-nowrap">
                                <span class="material-symbols-outlined text-[16px]">map</span>
                                Ver en mapa
                            </a>

                            <label class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full text-xs font-bold cursor-pointer select-none border transition-all whitespace-nowrap parada-check-label bg-surface-container/50 border-surface-container-high text-on-surface hover:border-primary">
                                <input type="checkbox" class="parada-checkbox rounded text-secondary focus:ring-primary w-4 h-4 cursor-pointer" data-ubicacion-id="<?= $ubicacionId ?>"/>
                                <span class="parada-check-text">Recolectado</span>
                            </label>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Estado vacío cuando un filtro o búsqueda no arroja resultados -->
            <div id="empty-filter-state" class="hidden bg-white rounded-xl border border-surface-container-high p-10 text-center shadow-sm mt-4">
                <span class="material-symbols-outlined text-4xl text-primary/35 block mb-2">search_off</span>
                <h3 class="text-base font-bold text-primary">No se encontraron paradas</h3>
                <p class="text-xs text-on-surface-variant mt-1">Prueba ajustando los filtros de estado o el término de búsqueda.</p>
                <button type="button" id="btn-clear-filters" class="mt-4 bg-primary/10 hover:bg-primary/20 text-primary px-5 py-2 rounded-full text-xs font-bold transition-colors">
                    Limpiar filtros
                </button>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var selector = document.getElementById('clientesRutaSelector');
        if (selector) {
            selector.addEventListener('change', function() {
                if (this.value) {
                    window.location.href = <?= json_encode($base . 'conductor/clientes?ruta_id=', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> + encodeURIComponent(this.value);
                }
            });
        }

        var rutaId = <?= (int)$rutaId ?>;
        var totalParadas = <?= (int)$totalClientes ?>;
        var cards = Array.from(document.querySelectorAll('.parada-card'));
        var checkboxes = Array.from(document.querySelectorAll('.parada-checkbox'));
        var filterBtns = Array.from(document.querySelectorAll('.filter-btn'));
        var searchInput = document.getElementById('search-paradas');
        var emptyFilterState = document.getElementById('empty-filter-state');
        var btnClearFilters = document.getElementById('btn-clear-filters');
        var btnResetChecklist = document.getElementById('btn-reset-checklist');
        var progressCountEl = document.getElementById('progress-count');
        var progressPercentEl = document.getElementById('progress-percent');
        var progressBarEl = document.getElementById('progress-bar');

        if (!cards.length) return;

        // Clave localStorage por fecha local (YYYY-MM-DD) y ruta
        var now = new Date();
        var yyyy = now.getFullYear();
        var mm = String(now.getMonth() + 1).padStart(2, '0');
        var dd = String(now.getDate()).padStart(2, '0');
        var storageKey = 'smartsach_paradas_' + yyyy + '-' + mm + '-' + dd + '_' + rutaId;

        function loadCheckedSet() {
            try {
                var raw = localStorage.getItem(storageKey);
                var parsed = raw ? JSON.parse(raw) : [];
                return new Set(Array.isArray(parsed) ? parsed.map(String) : []);
            } catch (e) {
                return new Set();
            }
        }

        function saveCheckedSet(setObj) {
            try {
                localStorage.setItem(storageKey, JSON.stringify(Array.from(setObj)));
            } catch (e) {
                console.error('No se pudo guardar el progreso en localStorage:', e);
            }
        }

        var checkedSet = loadCheckedSet();

        function applyCardVisual(card, isChecked) {
            var title = card.querySelector('.parada-title');
            var doneBadge = card.querySelector('.parada-done-badge');
            var label = card.querySelector('.parada-check-label');
            var labelText = card.querySelector('.parada-check-text');

            if (isChecked) {
                card.classList.add('bg-emerald-50/40', 'border-emerald-200');
                card.classList.remove('bg-white', 'border-surface-container-high');
                if (title) title.classList.add('line-through', 'opacity-70');
                if (doneBadge) doneBadge.classList.remove('hidden');
                if (label) {
                    label.classList.remove('bg-surface-container/50', 'border-surface-container-high', 'text-on-surface');
                    label.classList.add('bg-secondary', 'border-secondary', 'text-white');
                }
                if (labelText) labelText.textContent = 'Recolectado';
            } else {
                card.classList.remove('bg-emerald-50/40', 'border-emerald-200');
                card.classList.add('bg-white', 'border-surface-container-high');
                if (title) title.classList.remove('line-through', 'opacity-70');
                if (doneBadge) doneBadge.classList.add('hidden');
                if (label) {
                    label.classList.add('bg-surface-container/50', 'border-surface-container-high', 'text-on-surface');
                    label.classList.remove('bg-secondary', 'border-secondary', 'text-white');
                }
                if (labelText) labelText.textContent = 'Recolectado';
            }
        }

        function updateProgressUI() {
            var validIds = new Set(cards.map(function(c) { return String(c.getAttribute('data-ubicacion-id')); }));
            var doneCount = 0;
            checkedSet.forEach(function(id) {
                if (validIds.has(id)) doneCount++;
            });
            var pct = totalParadas > 0 ? Math.round((doneCount / totalParadas) * 100) : 0;
            if (progressCountEl) progressCountEl.textContent = doneCount + ' / ' + totalParadas;
            if (progressPercentEl) progressPercentEl.textContent = pct + '%';
            if (progressBarEl) progressBarEl.style.width = pct + '%';
        }

        // Inicializar estado de checkboxes desde localStorage
        checkboxes.forEach(function(cb) {
            var id = String(cb.getAttribute('data-ubicacion-id'));
            var card = cb.closest('.parada-card');
            var isChecked = checkedSet.has(id);
            cb.checked = isChecked;
            if (card) applyCardVisual(card, isChecked);

            cb.addEventListener('change', function() {
                if (this.checked) {
                    checkedSet.add(id);
                } else {
                    checkedSet.delete(id);
                }
                saveCheckedSet(checkedSet);
                if (card) applyCardVisual(card, this.checked);
                updateProgressUI();
            });
        });

        updateProgressUI();

        if (btnResetChecklist) {
            btnResetChecklist.addEventListener('click', function() {
                if (checkedSet.size === 0) return;
                if (confirm('¿Deseas reiniciar las paradas marcadas como recolectadas de hoy para esta ruta?')) {
                    checkedSet.clear();
                    saveCheckedSet(checkedSet);
                    checkboxes.forEach(function(cb) {
                        cb.checked = false;
                        var card = cb.closest('.parada-card');
                        if (card) applyCardVisual(card, false);
                    });
                    updateProgressUI();
                }
            });
        }

        // Filtros y búsqueda en tiempo real
        var activeFilter = 'todos';

        function applyFilters() {
            var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
            var visibleCount = 0;

            cards.forEach(function(card) {
                var estado = card.getAttribute('data-estado') || '';
                var searchText = card.getAttribute('data-search') || '';
                var matchesStatus = (activeFilter === 'todos') || (estado === activeFilter);
                var matchesQuery = (query === '') || searchText.indexOf(query) !== -1;

                if (matchesStatus && matchesQuery) {
                    card.classList.remove('hidden');
                    visibleCount++;
                } else {
                    card.classList.add('hidden');
                }
            });

            if (emptyFilterState) {
                if (visibleCount === 0) {
                    emptyFilterState.classList.remove('hidden');
                } else {
                    emptyFilterState.classList.add('hidden');
                }
            }
        }

        filterBtns.forEach(function(btn) {
            btn.addEventListener('click', function() {
                activeFilter = this.getAttribute('data-filter') || 'todos';
                filterBtns.forEach(function(b) {
                    b.classList.remove('bg-primary', 'text-white', 'shadow-xs');
                    b.classList.add('bg-surface-container/70', 'text-on-surface-variant');
                });
                this.classList.add('bg-primary', 'text-white', 'shadow-xs');
                this.classList.remove('bg-surface-container/70', 'text-on-surface-variant');
                applyFilters();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        if (btnClearFilters) {
            btnClearFilters.addEventListener('click', function() {
                if (searchInput) searchInput.value = '';
                var todosBtn = document.querySelector('.filter-btn[data-filter="todos"]');
                if (todosBtn) todosBtn.click();
            });
        }
    });
</script>

<?php
require_once __DIR__ . '/../components/footer.php';
?>
