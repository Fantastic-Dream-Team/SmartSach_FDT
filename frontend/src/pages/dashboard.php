<?php
use App\Helpers\Csrf;

/** @var array $selectedRuta */
/** @var string $estadoCuenta */

$loadLeaflet = true;
require_once __DIR__ . '/../components/header.php';

// Determinar ruta base para enlaces
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (substr($base, -1) !== '/') {
    $base .= '/';
}

// Datos reales derivados de las suscripciones activas del usuario (en ámbito desde DashboardController)
$subMap = $subMap ?? [];
$suscripciones = $suscripciones ?? [];

$calcularTarifa = static function (?string $nombreRef, ?string $descripcionDir): float {
    $ref = strtolower((string)$nombreRef);
    $desc = strtolower((string)$descripcionDir);
    $esDavid = (strpos($ref, 'david') !== false) || (strpos($desc, 'david') !== false);
    return $esDavid ? 10.00 : 15.00;
};

$saldoRealTotal = 0.00;
foreach ($suscripciones as $subItem) {
    if (($subItem['estado_pago'] ?? '') === 'moroso') {
        $saldoRealTotal += $calcularTarifa($subItem['nombre_referencia'] ?? '', $subItem['descripcion_direccion'] ?? '');
    }
}

$selectedSub = ($selectedRuta && isset($subMap[$selectedRuta['id']])) ? $subMap[$selectedRuta['id']] : null;
$selectedIsMoroso = $selectedSub
    ? (($selectedSub['estado_pago'] ?? '') === 'moroso')
    : ($estadoCuenta === 'Moroso');

$costoSeleccionado = $selectedRuta
    ? number_format($calcularTarifa($selectedRuta['nombre'] ?? '', $selectedRuta['descripcion'] ?? ''), 2)
    : '0.00';

$nombreRutaReal = ($selectedSub && !empty($selectedSub['nombre_ruta']))
    ? (string)$selectedSub['nombre_ruta']
    : ($selectedRuta ? ('Ruta #' . (int)($selectedRuta['ruta_id'] ?? 1)) : 'Sin ruta asignada');

$formatearFechaEs = static function (?string $fechaIso): string {
    $ts = $fechaIso ? strtotime($fechaIso) : false;
    if (!$ts) {
        return '';
    }
    $meses = [
        1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr',
        5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'ago',
        9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic'
    ];
    $mes = $meses[(int)date('n', $ts)] ?? date('M', $ts);
    return date('d', $ts) . ' ' . $mes . ' ' . date('Y', $ts);
};
?>

<div class="max-w-[1200px] mx-auto px-6 py-8">
    <!-- Header del Dashboard -->
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-8 gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-primary">Mi Panel de Monitoreo</h1>
            <p class="text-on-surface-variant text-sm mt-1">Siga en tiempo real la ruta de recolección hacia su hogar.</p>
        </div>

        <!-- Selector de Ubicaciones -->
        <div class="w-full lg:w-auto relative">
            <label for="route-selector" class="block text-xs font-semibold text-primary mb-1 uppercase">Mis Casas Registradas:</label>
            <select id="route-selector" onchange="if(this.value) window.location.href='<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>dashboard?ruta_id=' + encodeURIComponent(this.value)" class="w-full lg:w-auto bg-[#9bb2a8]/20 border-none rounded-full py-2.5 px-6 pr-10 text-on-surface focus:ring-2 focus:ring-primary outline-none cursor-pointer font-semibold text-sm">
                <?php if (empty($rutas)): ?>
                    <option value="">Sin direcciones registradas</option>
                <?php else: ?>
                    <?php foreach ($rutas as $r): ?>
                        <option value="<?= (int)$r['id'] ?>" <?= ($selectedRuta && intval($selectedRuta['id']) === intval($r['id'])) ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$r['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
    </div>

    <?php if (!$selectedRuta): ?>
        <!-- Alerta de que no hay direcciones registradas -->
        <div class="bg-amber-50 border border-amber-200 text-amber-800 p-6 rounded-xl text-center shadow-sm mb-8">
            <span class="material-symbols-outlined text-4xl text-amber-500 mb-2">home_pin</span>
            <h3 class="text-lg font-bold">Aún no has registrado ninguna dirección</h3>
            <p class="text-sm opacity-90 mt-1 mb-4">Para ver tu casa en el mapa de recolección, primero registra una ubicación en tu perfil.</p>
            <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile" class="bg-primary hover:bg-[#224f3c] text-white px-6 py-2.5 rounded-full font-bold shadow-md inline-block transition-all">
                Registrar mi primera casa
            </a>
        </div>
    <?php endif; ?>

    <!-- Contenedor del Mapa Principal -->
    <div class="relative w-full h-[480px] rounded-xl overflow-hidden border border-surface-container-high shadow-lg">

        <!-- Controles discretos de centrado rápido (Esquina superior derecha — libre de controles +/-) -->
        <div class="absolute top-4 right-4 z-[999] flex items-center gap-1.5 bg-white/95 backdrop-blur-md p-1.5 rounded-full border border-surface-container-high shadow-md">
            <button type="button" id="btn-center-house" <?= !$selectedRuta ? 'disabled' : '' ?> class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold text-primary hover:bg-primary/10 transition-colors disabled:opacity-40 disabled:cursor-not-allowed" title="Centrar mapa en mi casa">
                <span class="material-symbols-outlined text-[16px]">home_pin</span>
                <span>Mi Casa</span>
            </button>
            <div class="w-px h-4 bg-surface-container-high"></div>
            <button type="button" id="btn-center-truck" disabled class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold text-secondary hover:bg-secondary/10 transition-colors opacity-45 cursor-not-allowed" title="Centrar mapa en el camión recolector">
                <span class="material-symbols-outlined text-[16px]">local_shipping</span>
                <span>Camión</span>
            </button>
        </div>

        <!-- Panel de Estado en Tiempo Real (Esquina inferior izquierda — sin solapar +/- de Leaflet) -->
        <div id="truck-status-panel" class="absolute bottom-4 left-4 z-[999] bg-white/95 backdrop-blur-md px-4 py-3 rounded-xl border border-surface-container-high shadow-lg text-xs max-w-xs transition-all duration-300">
            <div class="flex items-center gap-2.5">
                <span id="status-dot" class="w-3.5 h-3.5 bg-amber-500 rounded-full inline-block animate-pulse flex-shrink-0"></span>
                <div>
                    <strong id="status-text" class="text-primary block font-bold">Iniciando monitoreo...</strong>
                    <span id="status-subtext" class="text-[11px] text-on-surface-variant block mt-0.5">Consultando ubicación del camión...</span>
                </div>
            </div>
        </div>

        <!-- Mapa Div -->
        <div id="map" class="w-full h-full"></div>
    </div>

    <!-- Paneles Inferiores -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mt-8">

        <!-- Panel Izquierdo: Detalle de la Dirección -->
        <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm flex flex-col justify-between">
            <div>
                <h3 class="text-xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">description</span>
                    Detalle de la Dirección
                </h3>
                <div class="space-y-4">
                    <?php if ($selectedRuta): ?>
                        <div>
                            <span class="text-xs font-semibold text-on-surface-variant/70 uppercase">Nombre:</span>
                            <p class="text-base font-bold text-on-surface"><?= htmlspecialchars((string)$selectedRuta['nombre'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-on-surface-variant/70 uppercase">Descripción / Puntos de Referencia:</span>
                            <p class="text-sm text-on-surface-variant"><?= htmlspecialchars((string)($selectedRuta['descripcion'] ?: 'Sin descripción provista'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <span class="text-xs font-semibold text-on-surface-variant/70 uppercase">Ruta Asignada:</span>
                                <p class="text-sm font-bold text-on-surface"><?= htmlspecialchars($nombreRutaReal, ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-on-surface-variant/70 uppercase">Tarifa mensual:</span>
                                <p class="text-sm font-bold text-primary">$<?= htmlspecialchars($costoSeleccionado, ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>

                        <div class="mt-3 text-right">
                            <?php if (!empty($selectedRuta['suscripcion_id'])): ?>
                                <?php if ($selectedIsMoroso): ?>
                                    <span class="text-slate-400 cursor-not-allowed text-xs font-semibold inline-flex items-center justify-end gap-1 select-none" aria-disabled="true">
                                        <span class="material-symbols-outlined text-[14px]">block</span>
                                        Dar de baja esta suscripción
                                    </span>
                                    <span class="block text-[11px] text-red-600 font-medium mt-1">
                                        Cancela tu saldo pendiente para dar de baja
                                    </span>
                                <?php else: ?>
                                    <button type="button" onclick="cancelarSuscripcion(<?= (int)$selectedRuta['suscripcion_id'] ?>)" class="text-red-500 hover:text-red-700 text-xs font-bold underline inline-flex items-center justify-end gap-1 ml-auto transition-colors">
                                        <span class="material-symbols-outlined text-[14px]">delete</span>
                                        Dar de baja esta suscripción
                                    </button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <?php if (!$selectedIsMoroso && !empty($selectedRuta['suscripcion_id'])): ?>
                            <script>
                            function cancelarSuscripcion(subId) {
                                if (confirm('¿Estás seguro de que deseas eliminar esta dirección de tus suscripciones activas?')) {
                                    fetch(<?= json_encode($base . 'api/cliente/cancelar_suscripcion', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-Token': <?= json_encode(Csrf::token(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
                                        },
                                        body: JSON.stringify({suscripcion_id: subId})
                                    })
                                    .then(response => response.json())
                                    .then(data => {
                                        if (data.success) {
                                            alert('Suscripción cancelada con éxito.');
                                            window.location.reload();
                                        } else {
                                            alert('Error: ' + data.error);
                                        }
                                    })
                                    .catch(err => console.error(err));
                                }
                            }
                            </script>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="py-6 text-center text-on-surface-variant">
                            <span class="material-symbols-outlined text-3xl opacity-50 mb-2 block">location_off</span>
                            No hay dirección seleccionada.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-surface-container flex items-center justify-between">
                <span class="text-xs text-on-surface-variant/70">¿Deseas registrar otra casa?</span>
                <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile" class="text-secondary hover:underline font-bold text-sm flex items-center gap-1">
                    Gestionar Rutas <span class="material-symbols-outlined text-xs">arrow_forward</span>
                </a>
            </div>
        </div>

        <!-- Panel Derecho: Estado de Cuenta -->
        <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm flex flex-col justify-between">
            <div>
                <h3 class="text-xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">account_balance_wallet</span>
                    Estado de Cuenta Financiero
                </h3>

                <?php
                $isMoroso = ($estadoCuenta === 'Moroso');
                $iconColor = $isMoroso ? 'bg-red-100 text-red-600' : 'bg-green-100 text-[#00c46a]';
                $textColor = $isMoroso ? 'text-red-600' : 'text-[#00c46a]';
                $iconName = $isMoroso ? 'error' : 'verified_user';
                $saldoMostrado = $isMoroso ? number_format($saldoRealTotal > 0 ? $saldoRealTotal : (float)$costoSeleccionado, 2) : '0.00';
                ?>
                <div class="flex items-center gap-4 my-6">
                    <div class="w-16 h-16 <?= $iconColor ?> rounded-full flex items-center justify-center flex-shrink-0">
                        <span class="material-symbols-outlined text-3xl font-bold"><?= $iconName ?></span>
                    </div>
                    <div>
                        <span class="text-xs font-semibold text-on-surface-variant/70 uppercase">Estado actual:</span>
                        <p class="text-2xl font-black <?= $textColor ?>"><?= htmlspecialchars((string)$estadoCuenta, ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>

                <div class="bg-surface-container p-4 rounded-lg">
                    <div class="flex justify-between items-center">
                        <span class="text-sm font-semibold text-on-surface-variant">Saldo pendiente total:</span>
                        <span class="text-xl font-extrabold text-primary">$<?= htmlspecialchars($saldoMostrado, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-surface-container flex items-center justify-between gap-4">
                <span class="text-xs text-on-surface-variant/70">Revisa tus facturas y realiza tus pagos en línea.</span>
                <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>payments" class="bg-secondary hover:bg-[#00ab5d] text-white px-5 py-2 rounded-full text-xs font-bold shadow-md transition-all flex-shrink-0">
                    Ir a Pagos
                </a>
            </div>
        </div>
    </div>

    <!-- SECCIÓN DE NOTICIAS REALES -->
    <section class="mt-16 border-t border-surface-container pt-12">
        <div class="text-center mb-8">
            <h2 class="text-2xl font-bold text-primary">Noticias e Informaciones Ambientales</h2>
            <p class="text-on-surface-variant text-sm mt-1">Comunicados oficiales de reciclaje, horarios y recolección en Chiriquí.</p>
        </div>

        <?php if (empty($noticias)): ?>
            <div class="max-w-lg mx-auto bg-white rounded-xl border border-surface-container-high p-8 text-center shadow-sm">
                <span class="material-symbols-outlined text-4xl text-primary/40 mb-2 block">newspaper</span>
                <h3 class="text-base font-bold text-primary">Sin comunicados recientes</h3>
                <p class="text-xs text-on-surface-variant mt-1">Por el momento no hay anuncios ambientales publicados. Aquí aparecerán las novedades oficiales del servicio.</p>
            </div>
        <?php else: ?>
            <div class="flex flex-wrap justify-center gap-8">
                <?php foreach ($noticias as $n): ?>
                    <?php
                    $autorNoticia = trim((string)($n['autor_nombre'] ?? '')) ?: 'Equipo SmartSACH';
                    $fechaFormateada = $formatearFechaEs($n['fecha_publicacion'] ?? null);
                    ?>
                    <article class="w-full md:w-[calc(50%-1rem)] lg:w-[calc(33.333%-1.35rem)] max-w-[380px] bg-white rounded-xl border border-surface-container-high overflow-hidden shadow-sm hover:shadow-md transition-all flex flex-col justify-between">
                        <div class="p-6">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[#00c46a] text-[11px] font-bold uppercase tracking-wider">Comunicado</span>
                                <?php if ($fechaFormateada !== ''): ?>
                                    <time class="text-[11px] font-medium text-on-surface-variant/80 flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[14px]">calendar_today</span>
                                        <?= htmlspecialchars($fechaFormateada, ENT_QUOTES, 'UTF-8') ?>
                                    </time>
                                <?php endif; ?>
                            </div>
                            <h3 class="text-base font-bold text-primary mt-2.5 leading-snug">
                                <?= htmlspecialchars((string)($n['titulo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </h3>
                            <p class="text-xs text-on-surface-variant mt-2.5 leading-relaxed whitespace-pre-line">
                                <?= htmlspecialchars((string)($n['contenido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                        <div class="px-6 py-3 bg-surface-container/30 border-t border-surface-container/60 flex justify-between items-center text-[11px] text-on-surface-variant/80">
                            <span>Publicado por: <strong class="font-semibold text-on-surface"><?= htmlspecialchars($autorNoticia, ENT_QUOTES, 'UTF-8') ?></strong></span>
                            <?php if (!empty($n['nombre_ruta'])): ?>
                                <span class="bg-primary/10 text-primary px-2 py-0.5 rounded-full text-[10px] font-bold">
                                    <?= htmlspecialchars((string)$n['nombre_ruta'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Inicialización del Mapa de Leaflet.js con OpenStreetMap -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var userLat = <?= $selectedRuta ? (float)$selectedRuta['latitud'] : 8.42867 ?>;
            var userLon = <?= $selectedRuta ? (float)$selectedRuta['longitud'] : -82.42875 ?>;
            var hasLocation = <?= $selectedRuta ? 'true' : 'false' ?>;
            var rutaId = <?= ($selectedRuta && isset($selectedRuta['ruta_id'])) ? (int)$selectedRuta['ruta_id'] : 0 ?>;

            var map = L.map('map').setView([userLat, userLon], 14);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            var houseIcon = L.divIcon({
                html: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#1e4638" width="34" height="34"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>',
                className: '',
                iconSize: [34, 34],
                iconAnchor: [17, 34]
            });

            var truckIcon = L.divIcon({
                html: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#009651" width="40" height="40"><path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm12 0c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>',
                className: '',
                iconSize: [40, 40],
                iconAnchor: [20, 20]
            });

            var statusDot = document.getElementById('status-dot');
            var statusText = document.getElementById('status-text');
            var statusSubtext = document.getElementById('status-subtext');
            var btnCenterHouse = document.getElementById('btn-center-house');
            var btnCenterTruck = document.getElementById('btn-center-truck');

            function escapeHtmlPopup(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function formatDistance(meters) {
                if (meters < 1000) {
                    return Math.round(meters) + " m";
                }
                return (meters / 1000).toFixed(1) + " km";
            }

            function setTruckButtonEnabled(enabled) {
                if (!btnCenterTruck) return;
                btnCenterTruck.disabled = !enabled;
                if (enabled) {
                    btnCenterTruck.classList.remove('opacity-45', 'cursor-not-allowed');
                } else {
                    btnCenterTruck.classList.add('opacity-45', 'cursor-not-allowed');
                }
            }

            if (hasLocation && rutaId > 0) {
                var houseName = <?= json_encode($selectedRuta ? (string)($selectedRuta['nombre'] ?? '') : '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
                var userMarker = L.marker([userLat, userLon], {
                    icon: houseIcon
                }).addTo(map);
                userMarker.bindPopup("<b>Mi Casa</b><br>" + escapeHtmlPopup(houseName)).openPopup();

                var truckMarker = null;

                if (btnCenterHouse) {
                    btnCenterHouse.addEventListener('click', function() {
                        map.flyTo([userLat, userLon], 16, { duration: 0.6 });
                        userMarker.openPopup();
                    });
                }

                if (btnCenterTruck) {
                    btnCenterTruck.addEventListener('click', function() {
                        if (truckMarker) {
                            map.flyTo(truckMarker.getLatLng(), 16, { duration: 0.6 });
                            truckMarker.openPopup();
                        }
                    });
                }

                function updateTruckPosition() {
                    fetch(<?= json_encode($base . 'api/get_truck_position?ruta_id=', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> + encodeURIComponent(rutaId))
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Estado HTTP ' + response.status);
                            }
                            return response.json();
                        })
                        .then(data => {
                            if (data && data.success && data.posicion) {
                                var tLat = parseFloat(data.posicion.latitud);
                                var tLon = parseFloat(data.posicion.longitud);

                                if (isNaN(tLat) || isNaN(tLon)) {
                                    console.error("Coordenadas recibidas inválidas");
                                    return;
                                }

                                if (!truckMarker) {
                                    truckMarker = L.marker([tLat, tLon], {
                                        icon: truckIcon
                                    }).addTo(map);
                                    truckMarker.bindPopup("<b>Camión SmartSACH</b><br>Rastreando en tiempo real");
                                } else {
                                    truckMarker.setLatLng([tLat, tLon]);
                                }
                                setTruckButtonEnabled(true);

                                var userLatLng = L.latLng(userLat, userLon);
                                var truckLatLng = L.latLng(tLat, tLon);
                                var distanceM = userLatLng.distanceTo(truckLatLng);

                                statusDot.className = "w-3.5 h-3.5 bg-green-500 rounded-full inline-block animate-pulse flex-shrink-0";
                                if (distanceM < 50) {
                                    statusText.innerText = "¡Recolectando en su casa!";
                                    statusSubtext.innerText = "El camión está frente a su vivienda (" + formatDistance(distanceM) + ").";
                                    truckMarker.bindPopup("<b>Camión SmartSACH</b><br>¡Aquí recolectando!").openPopup();
                                } else {
                                    statusText.innerText = "Camión en movimiento...";
                                    statusSubtext.innerText = "Distancia aproximada a su casa: " + formatDistance(distanceM) + ".";
                                }
                            } else {
                                statusDot.className = "w-3.5 h-3.5 bg-amber-500 rounded-full inline-block animate-pulse flex-shrink-0";
                                statusText.innerText = "Esperando ruta...";
                                statusSubtext.innerText = "El conductor aún no ha iniciado el recorrido.";
                                if (truckMarker) {
                                    map.removeLayer(truckMarker);
                                    truckMarker = null;
                                }
                                setTruckButtonEnabled(false);
                            }
                        })
                        .catch(error => {
                            console.error("Error obteniendo ubicación:", error);
                            statusDot.className = "w-3.5 h-3.5 bg-red-500 rounded-full inline-block flex-shrink-0";
                            statusText.innerText = "Error de conexión";
                            statusSubtext.innerText = "No se puede obtener la posición actual del camión.";
                            setTruckButtonEnabled(false);
                        });
                }

                updateTruckPosition();
                setInterval(updateTruckPosition, 5000);
            } else {
                statusDot.className = "w-3.5 h-3.5 bg-amber-500 rounded-full inline-block flex-shrink-0";
                statusText.innerText = "Monitoreando rutas...";
                statusSubtext.innerText = "Registre una dirección para rastrear su camión.";
                setTruckButtonEnabled(false);
            }
        });
    </script>
</div>

<?php
require_once __DIR__ . '/../components/footer.php';
?>
