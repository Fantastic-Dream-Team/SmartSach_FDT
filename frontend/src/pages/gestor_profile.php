<?php
use App\Helpers\Csrf;

$loadLeaflet = true;
require_once __DIR__ . '/../components/header.php';

// Determinar ruta base para enlaces
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
if (substr($base, -1) !== '/') {
    $base .= '/';
}

$conductores = $conductores ?? [];
$rutas = $rutas ?? [];
$paradas = $paradas ?? [];
?>

<div class="max-w-[1200px] mx-auto px-6 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-primary">Consola de Administración</h1>
        <p class="text-on-surface-variant text-sm mt-1">Gestión integral de Rutas de Recolección, plantilla de Conductores y ubicaciones suscritas de Clientes.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Columna Izquierda: Rutas de Recolección & Gestión de Conductores -->
        <div class="lg:col-span-1 space-y-6">
            
            <!-- Crear Ruta de Recolección -->
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-lg font-bold text-primary mb-3 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[#00c46a]">route</span>
                    Crear Ruta
                </h3>
                <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile?action=create_ruta" method="POST" class="space-y-4">
                    <?= Csrf::input() ?>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Nombre de la Ruta:</label>
                        <input name="nombre_ruta" maxlength="150" placeholder="Ej. Ruta David Sur" type="text" required class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none"/>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Sector / Zona:</label>
                        <input name="zona_sector" maxlength="150" placeholder="Ej. San Cristóbal y barriadas del sur" type="text" class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none"/>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Horario Estimado:</label>
                        <input name="horario_estimado" maxlength="100" placeholder="Ej. Lun, Mié y Vie - 7:00 AM" type="text" class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none"/>
                    </div>
                    <button type="submit" class="w-full bg-secondary hover:bg-[#00ab5d] text-white py-2.5 rounded-full font-bold shadow-md transition-all active:scale-95 text-xs">
                        Crear Ruta
                    </button>
                </form>
            </div>

            <!-- Asignar Rol Conductor -->
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-lg font-bold text-primary mb-2 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[#00c46a]">person_add</span>
                    Habilitar Conductor
                </h3>
                <p class="text-[11px] text-on-surface-variant mb-3">Ingrese el correo de un usuario previamente registrado en Supabase para otorgarle permisos operativos de conductor.</p>
                <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile?action=assign_conductor" method="POST" class="space-y-4">
                    <?= Csrf::input() ?>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Correo del Usuario:</label>
                        <input name="email" placeholder="conductor@smartsach.com" type="email" required class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none"/>
                    </div>
                    <button type="submit" class="w-full bg-secondary hover:bg-[#00ab5d] text-white py-2.5 rounded-full font-bold shadow-md transition-all active:scale-95 text-xs">
                        Asignar Rol Conductor
                    </button>
                </form>
            </div>

            <!-- Listado y Edición de Conductores -->
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-lg font-bold text-primary mb-3 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary font-bold">group</span>
                    Plantilla de Conductores (<?= (int)count($conductores) ?>)
                </h3>
                
                <?php if (empty($conductores)): ?>
                    <p class="text-xs text-on-surface-variant italic">No hay conductores asignados actualmente.</p>
                <?php else: ?>
                    <div class="space-y-4 max-h-[420px] overflow-y-auto pr-1">
                        <?php foreach ($conductores as $c): ?>
                            <?php $driverId = (int)($c['usuario_id'] ?? 0); ?>
                            <div class="bg-surface-container/20 p-3 rounded-lg border border-surface-container space-y-2 text-xs">
                                <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile?action=update_conductor" method="POST" class="space-y-2">
                                    <?= Csrf::input() ?>
                                    <input type="hidden" name="driver_id" value="<?= $driverId ?>"/>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="text-[9px] uppercase font-bold text-primary block">Nombre:</label>
                                            <input name="nombre" value="<?= htmlspecialchars((string)($c['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" type="text" required class="w-full bg-white border border-surface-container-high rounded px-2 py-1 text-xs text-on-surface outline-none"/>
                                        </div>
                                        <div>
                                            <label class="text-[9px] uppercase font-bold text-primary block">Apellido:</label>
                                            <input name="apellido" value="<?= htmlspecialchars((string)($c['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" type="text" required class="w-full bg-white border border-surface-container-high rounded px-2 py-1 text-xs text-on-surface outline-none"/>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="text-[9px] uppercase font-bold text-primary block">Correo (Solo lectura):</label>
                                        <input value="<?= htmlspecialchars((string)($c['correo_electronico'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" type="email" disabled class="w-full bg-slate-100 border border-surface-container-high rounded px-2 py-1 text-xs text-on-surface-variant cursor-not-allowed outline-none"/>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="text-[9px] uppercase font-bold text-primary block">Teléfono:</label>
                                            <input name="telefono" value="<?= htmlspecialchars((string)($c['telefono'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" type="text" class="w-full bg-white border border-surface-container-high rounded px-2 py-1 text-xs text-on-surface outline-none"/>
                                        </div>
                                        <div>
                                            <label class="text-[9px] uppercase font-bold text-primary block">Estado:</label>
                                            <?php $estVerif = (string)($c['estado_verificacion'] ?? 'activo'); ?>
                                            <select name="estado_verificacion" class="w-full bg-white border border-surface-container-high rounded px-2 py-1 text-xs text-on-surface outline-none">
                                                <option value="activo" <?= ($estVerif === 'activo') ? 'selected' : '' ?>>Activo</option>
                                                <option value="suspendido" <?= ($estVerif === 'suspendido') ? 'selected' : '' ?>>Suspendido</option>
                                                <option value="pendiente" <?= ($estVerif === 'pendiente') ? 'selected' : '' ?>>Pendiente</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="flex justify-end pt-1">
                                        <button type="submit" class="bg-primary text-white px-3 py-1 rounded text-[10px] font-bold hover:opacity-90">
                                            Guardar Cambios
                                        </button>
                                    </div>
                                </form>
                                <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile?action=revoke_conductor" method="POST" onsubmit="return confirm('¿Seguro que desea retirar el rol de conductor a este usuario?');" class="flex justify-end border-t border-surface-container/60 pt-2">
                                    <?= Csrf::input() ?>
                                    <input type="hidden" name="driver_id" value="<?= $driverId ?>"/>
                                    <button type="submit" class="bg-red-50 text-red-600 px-3 py-1 rounded text-[10px] font-bold hover:bg-red-100">
                                        Dar de Baja Rol
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Columna Central y Derecha: Rutas Operacionales y Direcciones de Clientes -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Listado y Toggles de Control de Rutas -->
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-xl font-bold text-primary mb-3 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">local_shipping</span>
                    Control de Rutas Operativas
                </h3>
                <p class="text-on-surface-variant text-xs mb-4">Monitoree o cambie el estado operativo general de cada ruta de recolección.</p>

                <?php if (empty($rutas)): ?>
                    <p class="text-xs text-on-surface-variant italic">No hay rutas creadas en el sistema.</p>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php foreach ($rutas as $rt): ?>
                            <?php
                            $rId = (int)($rt['ruta_id'] ?? 0);
                            $estadoRuta = (string)($rt['estado_ruta'] ?? 'inactiva');
                            $enTransito = ($estadoRuta === 'activa');
                            ?>
                            <div class="p-4 rounded-xl border flex flex-col justify-between gap-3 <?= $enTransito ? 'bg-amber-50/20 border-amber-300' : 'bg-surface-container/15 border-surface-container' ?>">
                                <div>
                                    <div class="flex justify-between items-start gap-2">
                                        <h4 class="font-extrabold text-sm text-primary"><?= htmlspecialchars((string)($rt['nombre_ruta'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h4>
                                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full uppercase <?= $enTransito ? 'bg-green-600 text-white animate-pulse' : ($estadoRuta === 'mantenimiento' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') ?>">
                                            <?= htmlspecialchars($estadoRuta, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-on-surface-variant/80 mt-1">
                                        Sector: <?= htmlspecialchars((string)($rt['zona_sector'] ?: 'No especificado'), ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p class="text-[10px] text-primary/80 mt-1 font-semibold">
                                        Horario: <?= htmlspecialchars((string)($rt['horario_estimado'] ?: 'No definido'), ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                </div>

                                <div class="flex items-center flex-wrap gap-1.5 border-t border-surface-container/60 pt-2 text-[10px]">
                                    <span class="text-on-surface-variant font-bold uppercase mr-1">Estado:</span>

                                    <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile?action=toggle_ruta" method="POST" class="inline">
                                        <?= Csrf::input() ?>
                                        <input type="hidden" name="ruta_id" value="<?= $rId ?>"/>
                                        <input type="hidden" name="estado_ruta" value="inactiva"/>
                                        <button type="submit" <?= ($estadoRuta === 'inactiva') ? 'disabled' : '' ?> class="bg-red-50 text-red-700 hover:bg-red-100 px-2.5 py-1 rounded font-bold disabled:opacity-40 disabled:cursor-not-allowed">
                                            Inactiva
                                        </button>
                                    </form>

                                    <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile?action=toggle_ruta" method="POST" class="inline">
                                        <?= Csrf::input() ?>
                                        <input type="hidden" name="ruta_id" value="<?= $rId ?>"/>
                                        <input type="hidden" name="estado_ruta" value="activa"/>
                                        <button type="submit" <?= ($estadoRuta === 'activa') ? 'disabled' : '' ?> class="bg-green-50 text-green-700 hover:bg-green-100 px-2.5 py-1 rounded font-bold disabled:opacity-40 disabled:cursor-not-allowed">
                                            Activar
                                        </button>
                                    </form>

                                    <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile?action=toggle_ruta" method="POST" class="inline">
                                        <?= Csrf::input() ?>
                                        <input type="hidden" name="ruta_id" value="<?= $rId ?>"/>
                                        <input type="hidden" name="estado_ruta" value="mantenimiento"/>
                                        <button type="submit" <?= ($estadoRuta === 'mantenimiento') ? 'disabled' : '' ?> class="bg-amber-50 text-amber-700 hover:bg-amber-100 px-2.5 py-1 rounded font-bold disabled:opacity-40 disabled:cursor-not-allowed">
                                            Mantenimiento
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Registrar Vivienda de Cliente en Ruta -->
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-xl font-bold text-primary mb-2 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">add_location_alt</span>
                    Registrar Ubicación de Cliente en Ruta
                </h3>
                <p class="text-on-surface-variant text-xs mb-4">Ingrese el correo de un cliente registrado, asigne su ruta de recolección y marque las coordenadas exactas en el mapa.</p>

                <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile?action=create_ubicacion" method="POST" class="space-y-4">
                    <?= Csrf::input() ?>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-primary mb-1 uppercase">Correo del Cliente:</label>
                            <input name="cliente_email" placeholder="cliente@smartsach.com" type="email" required class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-primary mb-1 uppercase">Nombre de Referencia:</label>
                            <input name="nombre" placeholder="Ej. Casa Principal David" type="text" required class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-primary mb-1 uppercase">Ruta Asociada:</label>
                            <select name="ruta_id" required class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none">
                                <option value="">-- Seleccionar Ruta --</option>
                                <?php foreach ($rutas as $rt): ?>
                                    <option value="<?= (int)$rt['ruta_id'] ?>"><?= htmlspecialchars((string)$rt['nombre_ruta'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Referencias visuales / Dirección:</label>
                        <input name="descripcion" placeholder="Ej. Frente al Parque Cervantes, rejas negras" type="text" class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none"/>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-primary mb-1 uppercase">Latitud (Mapa):</label>
                            <input id="route-lat" name="latitud" type="text" readonly required placeholder="Haz clic en el mapa" class="w-full bg-surface-container/40 border-none rounded-full py-2.5 px-4 text-xs text-on-surface cursor-not-allowed outline-none font-mono"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-primary mb-1 uppercase">Longitud (Mapa):</label>
                            <input id="route-lon" name="longitud" type="text" readonly required placeholder="Haz clic en el mapa" class="w-full bg-surface-container/40 border-none rounded-full py-2.5 px-4 text-xs text-on-surface cursor-not-allowed outline-none font-mono"/>
                        </div>
                    </div>

                    <!-- Mapa de Asignación -->
                    <div class="relative w-full h-[250px] rounded-lg overflow-hidden border border-surface-container-high shadow-inner">
                        <div id="gestor-selector-map" class="w-full h-full"></div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="bg-secondary hover:bg-[#00ab5d] text-white px-8 py-3 rounded-full font-bold shadow-md transition-all active:scale-95 text-xs flex items-center gap-2">
                            <span class="material-symbols-outlined">map</span>
                            Registrar Ubicación y Suscripción
                        </button>
                    </div>
                </form>
            </div>

            <!-- Listado y Modificación de Ubicaciones Suscritas -->
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <h3 class="text-xl font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">edit_road</span>
                    Ubicaciones Suscritas de Clientes (<?= (int)count($paradas) ?>)
                </h3>

                <?php if (empty($paradas)): ?>
                    <p class="text-xs text-on-surface-variant italic">No hay ubicaciones activas registradas.</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($paradas as $p): ?>
                            <?php
                            $bloqueada = (($p['estado_ruta'] ?? '') === 'activa');
                            $uId = (int)($p['ubicacion_id'] ?? 0);
                            $sId = (int)($p['suscripcion_id'] ?? 0);
                            $rAsignada = (int)($p['ruta_id'] ?? 0);
                            ?>
                            <div class="p-4 rounded-xl border flex flex-col gap-3 <?= $bloqueada ? 'bg-amber-50/20 border-amber-300' : 'bg-surface-container/10 border-surface-container' ?>">
                                <div class="flex justify-between items-center flex-wrap gap-2">
                                    <div>
                                        <h4 class="font-bold text-sm text-on-surface"><?= htmlspecialchars((string)($p['nombre_referencia'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h4>
                                        <span class="text-[10px] text-on-surface-variant/80">
                                            Cliente: <?= htmlspecialchars((string)($p['cliente_nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                            (<?= htmlspecialchars((string)($p['correo_electronico'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)
                                        </span>
                                    </div>
                                    
                                    <div class="flex items-center gap-2">
                                        <?php if ($bloqueada): ?>
                                            <span class="text-[10px] bg-amber-600 text-white font-bold px-2 py-0.5 rounded-full animate-pulse flex items-center gap-0.5">
                                                <span class="material-symbols-outlined text-xs">lock</span>
                                                BLOQUEADA (RUTA ACTIVA)
                                            </span>
                                        <?php endif; ?>
                                        <span class="text-[10px] bg-primary/10 text-primary font-bold px-2.5 py-0.5 rounded-full uppercase">
                                            Ruta: <?= htmlspecialchars((string)($p['nombre_ruta'] ?: 'Sin Asignar'), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>
                                </div>

                                <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile?action=edit_ubicacion" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                                    <?= Csrf::input() ?>
                                    <input type="hidden" name="ubicacion_id" value="<?= $uId ?>"/>
                                    <input type="hidden" name="suscripcion_id" value="<?= $sId ?>"/>
                                    
                                    <div class="md:col-span-1">
                                        <label class="block text-[9px] font-semibold text-primary uppercase mb-0.5">Referencia:</label>
                                        <input name="nombre" value="<?= htmlspecialchars((string)($p['nombre_referencia'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" type="text" required <?= $bloqueada ? 'disabled' : '' ?> class="w-full bg-white border border-surface-container-high rounded-full py-1.5 px-3 text-xs text-on-surface outline-none disabled:bg-slate-100 disabled:cursor-not-allowed"/>
                                    </div>
                                    <div class="md:col-span-1">
                                        <label class="block text-[9px] font-semibold text-primary uppercase mb-0.5">Descripción:</label>
                                        <input name="descripcion" value="<?= htmlspecialchars((string)($p['descripcion_direccion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" type="text" <?= $bloqueada ? 'disabled' : '' ?> class="w-full bg-white border border-surface-container-high rounded-full py-1.5 px-3 text-xs text-on-surface outline-none disabled:bg-slate-100 disabled:cursor-not-allowed"/>
                                    </div>
                                    <div class="md:col-span-1">
                                        <label class="block text-[9px] font-semibold text-primary uppercase mb-0.5">Ruta:</label>
                                        <select name="ruta_id" required <?= $bloqueada ? 'disabled' : '' ?> class="w-full bg-white border border-surface-container-high rounded-full py-1.5 px-3 text-xs text-on-surface outline-none disabled:bg-slate-100 disabled:cursor-not-allowed">
                                            <?php foreach ($rutas as $rt): ?>
                                                <option value="<?= (int)$rt['ruta_id'] ?>" <?= ($rAsignada === (int)$rt['ruta_id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars((string)$rt['nombre_ruta'], ENT_QUOTES, 'UTF-8') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="md:col-span-1">
                                        <button type="submit" <?= $bloqueada ? 'disabled' : '' ?> class="w-full bg-[#1e4638] hover:bg-primary text-white py-2 rounded-full font-bold shadow-sm text-xs disabled:bg-slate-300 disabled:text-slate-500 disabled:cursor-not-allowed">
                                            Actualizar
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        var map = L.map('gestor-selector-map').setView([8.42867, -82.42875], 12);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        var routeMarker = null;

        map.on('click', function(e) {
            var lat = e.latlng.lat;
            var lon = e.latlng.lng;

            document.getElementById('route-lat').value = lat.toFixed(8);
            document.getElementById('route-lon').value = lon.toFixed(8);

            if (routeMarker === null) {
                routeMarker = L.marker([lat, lon]).addTo(map);
            } else {
                routeMarker.setLatLng([lat, lon]);
            }
        });
    });
</script>

<?php
require_once __DIR__ . '/../components/footer.php';
?>
