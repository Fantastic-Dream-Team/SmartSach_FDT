<?php
$loadLeaflet = true;
require_once __DIR__ . '/../components/header.php';

// Determinar ruta base para enlaces
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
if (substr($base, -1) !== '/') {
    $base .= '/';
}

$rutas = $rutas ?? [];
$paradas = $paradas ?? [];
$camiones = $camiones ?? [];

// Agrupar rutas activas y contabilizar sus paradas
$rutasActivas = [];
foreach ($rutas as $rt) {
    if (($rt['estado_ruta'] ?? '') === 'activa') {
        $rId = (int)$rt['ruta_id'];
        $rutasActivas[$rId] = [
            'nombre' => $rt['nombre_ruta'] ?? 'Ruta #' . $rId,
            'sector' => $rt['zona_sector'] ?? '',
            'paradas_count' => 0
        ];
    }
}

$totalCasas = count($paradas);
$casasEnRutasActivas = 0;

foreach ($paradas as $p) {
    if (($p['estado_ruta'] ?? '') === 'activa') {
        $casasEnRutasActivas++;
        $rId = (int)$p['ruta_id'];
        if (!isset($rutasActivas[$rId])) {
            $rutasActivas[$rId] = [
                'nombre' => $p['nombre_ruta'] ?? ('Ruta #' . $rId),
                'sector' => $p['zona_sector'] ?? '',
                'paradas_count' => 0
            ];
        }
        $rutasActivas[$rId]['paradas_count']++;
    }
}
?>

<div class="max-w-[1200px] mx-auto px-6 py-8">
    <div class="mb-8 flex justify-between items-center flex-wrap gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-primary">Consola del Gestor - Monitoreo Global</h1>
            <p class="text-on-surface-variant text-sm mt-1">Supervisión en tiempo real de rutas de recolección activas, camiones, paradas y estado de cuentas de clientes.</p>
        </div>
        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile" class="bg-secondary text-white hover:bg-secondary/90 px-5 py-2.5 rounded-full font-bold text-xs shadow-md transition-all flex items-center gap-1">
            <span class="material-symbols-outlined text-base">settings</span>
            Configurar Rutas y Personal
        </a>
    </div>

    <!-- Contenedor del Mapa Principal de Monitoreo -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
        
        <!-- Sidebar: Rutas Activas -->
        <div class="lg:col-span-1 space-y-4">
            <div class="bg-white p-5 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-sm font-bold text-primary mb-3 uppercase tracking-wider flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-green-600 font-bold animate-pulse text-lg">circle</span>
                    Rutas en Vivo (<?= (int)count($rutasActivas) ?>)
                </h3>
                
                <?php if (empty($rutasActivas)): ?>
                    <p class="text-xs text-on-surface-variant italic py-2">No hay rutas activas en tránsito en este momento.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($rutasActivas as $ra): ?>
                            <div class="bg-green-50/40 p-3 rounded-lg border border-green-200">
                                <div class="font-bold text-xs text-primary flex justify-between items-center gap-2">
                                    <span><?= htmlspecialchars((string)$ra['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-[9px] bg-green-600 text-white font-black px-2 py-0.5 rounded-full uppercase animate-pulse flex-shrink-0">Activa</span>
                                </div>
                                <?php if (!empty($ra['sector'])): ?>
                                    <p class="text-[10px] text-on-surface-variant/80 mt-0.5">Sector: <?= htmlspecialchars((string)$ra['sector'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                                <p class="text-[10px] text-on-surface-variant mt-1"><?= (int)$ra['paradas_count'] ?> paradas suscritas en el trayecto.</p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Leyenda de Colores -->
            <div class="bg-white p-5 rounded-xl border border-surface-container-high shadow-sm space-y-2.5">
                <h3 class="text-xs font-bold text-primary uppercase tracking-wider">Simbología del Mapa</h3>
                <div class="space-y-1.5 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="w-3.5 h-3.5 rounded-full bg-[#00c46a] inline-block shadow-sm"></span>
                        <span class="font-semibold text-on-surface">Paz y Salvo (Al Día)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3.5 h-3.5 rounded-full bg-[#ba1a1a] inline-block shadow-sm"></span>
                        <span class="font-semibold text-on-surface">Moroso (Deuda Pendiente)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3.5 h-3.5 rounded-full bg-[#2d5a46] inline-block shadow-sm"></span>
                        <span class="font-semibold text-on-surface">Camión Recolector</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mapa -->
        <div class="lg:col-span-3">
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-lg font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">map</span>
                    Mapa de Recorrido Multipunto de Chiriquí
                </h3>
                
                <div class="relative w-full h-[500px] rounded-lg overflow-hidden border border-surface-container-high shadow-inner">
                    <div id="gestor-map" class="w-full h-full"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Resumen de Actividad -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-8">
        <div class="bg-white p-6 rounded-lg border border-surface-container-high shadow-sm">
            <span class="text-xs font-semibold text-on-surface-variant/70 uppercase">Suscripciones Activas</span>
            <h3 class="text-3xl font-black text-primary mt-1"><?= (int)$totalCasas ?></h3>
        </div>
        <div class="bg-white p-6 rounded-lg border border-surface-container-high shadow-sm">
            <span class="text-xs font-semibold text-on-surface-variant/70 uppercase">Paradas en Rutas Activas</span>
            <h3 class="text-3xl font-black text-secondary mt-1"><?= (int)$casasEnRutasActivas ?></h3>
        </div>
        <div class="bg-white p-6 rounded-lg border border-surface-container-high shadow-sm">
            <span class="text-xs font-semibold text-on-surface-variant/70 uppercase">Paradas en Rutas Inactivas</span>
            <h3 class="text-3xl font-black text-[#163a6c] mt-1"><?= (int)($totalCasas - $casasEnRutasActivas) ?></h3>
        </div>
    </div>
</div>

<!-- Inicialización de Mapa de Monitoreo General -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        var map = L.map('gestor-map').setView([8.42867, -82.42875], 12);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        var greenIcon = L.divIcon({
            html: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#00c46a" width="26" height="26"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>',
            className: '',
            iconSize: [26, 26],
            iconAnchor: [13, 26]
        });

        var redIcon = L.divIcon({
            html: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#ba1a1a" width="26" height="26"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>',
            className: '',
            iconSize: [26, 26],
            iconAnchor: [13, 26]
        });

        var truckIcon = L.divIcon({
            html: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#2d5a46" width="34" height="34"><path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm12 0c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>',
            className: '',
            iconSize: [34, 34],
            iconAnchor: [17, 17]
        });

        var paradas = <?= json_encode($paradas, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        var camiones = <?= json_encode($camiones, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        var activeRoutesCoords = {};

        paradas.forEach(function(h) {
            var lat = parseFloat(h.latitud);
            var lon = parseFloat(h.longitud);
            if (isNaN(lat) || isNaN(lon)) return;

            var isMoroso = (h.estado_financiero === 'moroso');
            var icon = isMoroso ? redIcon : greenIcon;

            var popupContent = "<b>" + escapeHtml(h.nombre_referencia || 'Ubicación') + "</b><br>" +
                               "Cliente: " + escapeHtml(h.cliente_nombre || 'N/A') + "<br>" +
                               "Ruta: " + escapeHtml(h.nombre_ruta || 'Sin Ruta') + "<br>" +
                               "Dirección: " + escapeHtml(h.descripcion_direccion || 'Sin descripción') + "<br>" +
                               "Estado: <span class='font-bold " + (isMoroso ? "text-red-600" : "text-green-600") + "'>" +
                               (isMoroso ? "Moroso" : "Paz y Salvo") + "</span>";

            L.marker([lat, lon], {icon: icon}).addTo(map).bindPopup(popupContent);

            if (h.estado_ruta === 'activa' && h.ruta_id) {
                if (!activeRoutesCoords[h.ruta_id]) {
                    activeRoutesCoords[h.ruta_id] = [];
                }
                activeRoutesCoords[h.ruta_id].push([lat, lon]);
            }
        });

        camiones.forEach(function(c) {
            var tLat = parseFloat(c.latitud);
            var tLon = parseFloat(c.longitud);
            if (isNaN(tLat) || isNaN(tLon)) return;

            var truckPopup = "<b>Camión " + escapeHtml(c.placa_vehiculo || '') + "</b><br>" +
                             "Ruta: " + escapeHtml(c.nombre_ruta || '') + "<br>" +
                             "Estado ruta: " + escapeHtml(c.estado_ruta || '');
            L.marker([tLat, tLon], {icon: truckIcon}).addTo(map).bindPopup(truckPopup);
        });

        Object.keys(activeRoutesCoords).forEach(function(rutaId) {
            var coords = activeRoutesCoords[rutaId];
            if (coords.length > 1) {
                L.polyline(coords, {
                    color: '#2d5a46',
                    weight: 5,
                    opacity: 0.8,
                    dashArray: '8, 8'
                }).addTo(map);
            }
        });
    });
</script>

<?php
require_once __DIR__ . '/../components/footer.php';
?>
