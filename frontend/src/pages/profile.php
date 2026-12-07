<?php
use App\Helpers\Csrf;

/** @var array $user */
/** @var array|null $ubicaciones */
/** @var array|null $rutasDisponibles */
/** @var int|null $totalReportes */

$loadLeaflet = true;
require_once __DIR__ . '/../components/header.php';

// Determinar ruta base para enlaces
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (substr($base, -1) !== '/') {
    $base .= '/';
}

$totalReportes = (int)($totalReportes ?? 0);
$ubicaciones = $ubicaciones ?? [];
$rutasDisponibles = $rutasDisponibles ?? [];

$nombreUsuario = trim((string)($user['nombre'] ?? 'Usuario'));
$apellidoUsuario = trim((string)($user['apellido'] ?? ''));
$inicial1 = mb_strtoupper(mb_substr($nombreUsuario, 0, 1, 'UTF-8'), 'UTF-8');
$inicial2 = $apellidoUsuario !== '' ? mb_strtoupper(mb_substr($apellidoUsuario, 0, 1, 'UTF-8'), 'UTF-8') : '';
$inicialesUsuario = ($inicial1 . $inicial2) ?: 'U';
$rolEtiqueta = ucfirst(strtolower((string)($_SESSION['user_rol'] ?? ($user['rol'] ?? 'Cliente'))));

$supabaseUrl = getenv('SUPABASE_URL') ?: '';
$supabaseAnonKey = getenv('SUPABASE_ANON_KEY') ?: '';
?>

<script>
    window.SUPABASE_URL = <?= json_encode($supabaseUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    window.SUPABASE_ANON_KEY = <?= json_encode($supabaseAnonKey, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script type="module">
    import {
        supabase
    } from '<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>assets/js/supabaseClient.js';
    window.supabase = supabase;
</script>

<div class="max-w-[1200px] mx-auto px-6 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-primary">Mi Perfil</h1>
        <p class="text-on-surface-variant text-sm mt-1">Gestione sus datos personales, ubicaciones de servicio y seguridad de su cuenta.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <!-- Panel Izquierdo: Información del Usuario en modo Lectura/Edición -->
        <div class="lg:col-span-1">
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm text-center">
                <!-- Avatar con iniciales en paleta verde smartSACH -->
                <div class="w-28 h-28 rounded-full bg-gradient-to-br from-primary to-secondary text-white font-extrabold text-3xl tracking-wide flex items-center justify-center border-4 border-primary/15 mx-auto shadow-md mb-4 select-none" aria-label="Avatar de usuario">
                    <?= htmlspecialchars($inicialesUsuario, ENT_QUOTES, 'UTF-8') ?>
                </div>

                <h3 class="text-xl font-bold text-on-surface" id="view-fullname">
                    <?= htmlspecialchars(trim($nombreUsuario . ' ' . $apellidoUsuario), ENT_QUOTES, 'UTF-8') ?>
                </h3>

                <!-- Insignia discreta de rol (sin duplicar correo) -->
                <div class="mt-2 mb-6">
                    <span class="inline-flex items-center gap-1 bg-primary/10 text-primary text-[11px] font-bold uppercase tracking-wider px-3 py-1 rounded-full">
                        <span class="material-symbols-outlined text-[14px]">verified_user</span>
                        <?= htmlspecialchars($rolEtiqueta, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <!-- Contadores Dinámicos -->
                <div class="bg-surface-container/30 p-4 rounded-xl border border-surface-container/60 mb-6">
                    <span class="block text-2xl font-black text-primary"><?= $totalReportes ?></span>
                    <span class="text-[10px] text-on-surface-variant uppercase font-semibold">Reportes Generados</span>
                </div>

                <!-- MODO LECTURA -->
                <div id="profile-read-mode" class="text-left space-y-4">
                    <div class="border-b border-surface-container/60 pb-2">
                        <span class="text-xs font-semibold text-primary uppercase block">Correo electrónico</span>
                        <span class="text-sm text-on-surface font-medium break-all"><?= htmlspecialchars((string)($user['correo_electronico'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="border-b border-surface-container/60 pb-2">
                        <span class="text-xs font-semibold text-primary uppercase block">Teléfono</span>
                        <span class="text-sm text-on-surface font-medium"><?= htmlspecialchars((string)(($user['telefono'] ?? '') ?: 'No registrado'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="border-b border-surface-container/60 pb-2">
                        <span class="text-xs font-semibold text-primary uppercase block">Cédula</span>
                        <span class="text-sm text-on-surface font-medium"><?= htmlspecialchars((string)(($user['cedula'] ?? '') ?: 'No registrada'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="border-b border-surface-container/60 pb-2">
                        <span class="text-xs font-semibold text-primary uppercase block">Dirección Base</span>
                        <span class="text-sm text-on-surface font-medium"><?= htmlspecialchars((string)(($user['direccion'] ?? '') ?: 'No registrada'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <button type="button" onclick="enableEditMode()" class="w-full bg-[#1e4638] hover:bg-primary text-white py-2.5 rounded-full font-bold shadow-md transition-all active:scale-95 text-sm mt-4 flex items-center justify-center gap-1">
                        <span class="material-symbols-outlined text-sm">edit</span>
                        Modificar datos
                    </button>
                </div>

                <!-- MODO EDICIÓN (Oculto por defecto) -->
                <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile?action=update" method="POST" id="profile-edit-form" onsubmit="return validateProfileEdit(event)" class="hidden text-left space-y-4">
                    <?= Csrf::input() ?>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Nombre:</label>
                        <input name="nombre" id="edit-nombre" value="<?= htmlspecialchars((string)($user['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" type="text" required class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-sm text-on-surface focus:ring-2 focus:ring-primary outline-none" />
                        <p id="err-edit-nombre" class="hidden text-red-500 text-[10px] mt-1 px-4"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Apellido:</label>
                        <input name="apellido" id="edit-apellido" value="<?= htmlspecialchars((string)($user['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" type="text" required class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-sm text-on-surface focus:ring-2 focus:ring-primary outline-none" />
                        <p id="err-edit-apellido" class="hidden text-red-500 text-[10px] mt-1 px-4"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Correo Electrónico:</label>
                        <input id="edit-email" type="email" value="<?= htmlspecialchars((string)($user['correo_electronico'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-sm text-on-surface focus:ring-2 focus:ring-primary outline-none" />
                        <p id="err-edit-email" class="hidden text-red-500 text-[10px] mt-1 px-4"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Nueva Contraseña (Opcional):</label>
                        <input id="edit-password" type="password" placeholder="Dejar en blanco para no cambiar" class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-sm text-on-surface focus:ring-2 focus:ring-primary outline-none" />
                        <p id="err-edit-password" class="hidden text-red-500 text-[10px] mt-1 px-4"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Teléfono:</label>
                        <input name="telefono" id="edit-telefono" maxlength="9" value="<?= htmlspecialchars((string)($user['telefono'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" type="text" class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-sm text-on-surface focus:ring-2 focus:ring-primary outline-none" placeholder="XXXX-XXXX" />
                        <p id="err-edit-telefono" class="hidden text-red-500 text-[10px] mt-1 px-4"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Cédula (Solo lectura):</label>
                        <input value="<?= htmlspecialchars((string)($user['cedula'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" type="text" disabled class="w-full bg-surface-container/30 border-none rounded-full py-2.5 px-4 text-sm text-on-surface-variant cursor-not-allowed outline-none" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Dirección Base:</label>
                        <input name="direccion" id="edit-direccion" value="<?= htmlspecialchars((string)($user['direccion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" type="text" class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-sm text-on-surface focus:ring-2 focus:ring-primary outline-none" />
                        <p id="err-edit-direccion" class="hidden text-red-500 text-[10px] mt-1 px-4"></p>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button type="button" onclick="disableEditMode()" class="w-1/2 bg-surface-container text-on-surface py-2.5 rounded-full font-bold transition-all text-xs text-center">
                            Cancelar
                        </button>
                        <button type="submit" class="w-1/2 bg-secondary hover:bg-[#00ab5d] text-white py-2.5 rounded-full font-bold shadow-md transition-all active:scale-95 text-xs">
                            Confirmar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Panel Derecho: Ubicaciones, Formulario Colapsable y Seguridad de la Cuenta -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Direcciones Actuales -->
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <div class="flex justify-between items-center mb-4 flex-wrap gap-3">
                    <h3 class="text-xl font-bold text-primary flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">holiday_village</span>
                        Mis Rutas (Ubicaciones)
                    </h3>

                    <button type="button" onclick="toggleRouteForm()" class="bg-secondary hover:bg-[#00ab5d] text-white px-4 py-2 rounded-full text-xs font-bold shadow-sm transition-all flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-sm" id="toggle-icon">add_location_alt</span>
                        <span>Gestionar rutas</span>
                    </button>
                </div>

                <?php if (empty($ubicaciones)): ?>
                    <div class="text-center py-8 text-on-surface-variant">
                        <span class="material-symbols-outlined text-4xl text-primary/30 block mb-2">home_pin</span>
                        <p class="text-sm font-medium">No tiene ubicaciones de recolección asociadas a su cuenta.</p>
                        <p class="text-xs text-on-surface-variant/80 mt-1">Use el botón "Gestionar rutas" para registrar su primera dirección.</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php foreach ($ubicaciones as $u): ?>
                            <?php
                            $esMorosoUbic = (($u['estado_pago'] ?? 'al_dia') === 'moroso');
                            $costoUbic = number_format((float)($u['monto_calculado'] ?? 15.00), 2);
                            $subIdUbic = (int)($u['suscripcion_id'] ?? 0);
                            $ubicId = (int)($u['ubicacion_id'] ?? 0);
                            ?>
                            <div class="bg-surface-container/20 p-4 rounded-xl border border-surface-container flex flex-col justify-between gap-3 hover:shadow-sm transition-shadow">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="font-bold text-on-surface text-sm">
                                            <?= htmlspecialchars((string)$u['nombre_referencia'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                        <div class="text-[11px] text-on-surface-variant mt-1">
                                            <?= htmlspecialchars((string)($u['descripcion_direccion'] ?: 'Sin referencias adicionales'), ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    </div>
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase flex-shrink-0 <?= $esMorosoUbic ? 'bg-red-100 text-red-700' : 'bg-green-100 text-[#006e2a]' ?>">
                                        <?= $esMorosoUbic ? 'Moroso' : 'Al día' ?>
                                    </span>
                                </div>

                                <div class="flex items-center justify-between text-xs pt-2 border-t border-surface-container/70">
                                    <div>
                                        <span class="text-on-surface-variant text-[11px]">Tarifa mensual:</span>
                                        <strong class="text-primary font-extrabold ml-1">$<?= htmlspecialchars($costoUbic, ENT_QUOTES, 'UTF-8') ?></strong>
                                    </div>
                                    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>dashboard?ruta_id=<?= $ubicId ?>" class="inline-flex items-center gap-1 text-primary hover:text-secondary font-semibold text-xs hover:underline">
                                        <span class="material-symbols-outlined text-[15px]">map</span>
                                        Ver en mapa
                                    </a>
                                </div>

                                <?php if ($subIdUbic > 0): ?>
                                    <div class="flex items-center justify-between gap-2 pt-1">
                                        <?php if ($esMorosoUbic): ?>
                                            <span class="text-[10px] text-red-600/90 font-medium">Salda tu deuda para dar de baja</span>
                                            <button type="button" disabled class="text-slate-400 bg-slate-100 border border-slate-200 px-3 py-1 rounded-full text-xs font-semibold cursor-not-allowed inline-flex items-center gap-1 flex-shrink-0" title="Cancela tu saldo pendiente para dar de baja">
                                                <span class="material-symbols-outlined text-[14px]">block</span>
                                                Dar de baja
                                            </button>
                                        <?php else: ?>
                                            <span></span>
                                            <button type="button" onclick="cancelarSuscripcion(<?= $subIdUbic ?>)" class="text-red-500 hover:text-white hover:bg-red-500 border border-red-500 px-3 py-1 rounded-full text-xs font-bold transition-colors inline-flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px]">delete</span>
                                                Dar de baja
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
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
                                    alert('Ruta/Suscripción dada de baja con éxito.');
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
            </div>

            <!-- Formulario colapsable para Añadir Dirección -->
            <div id="add-route-section" class="hidden bg-white p-6 rounded-xl border border-surface-container-high shadow-md transition-all">
                <h3 class="text-lg font-bold text-primary mb-1 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">add_location_alt</span>
                    Marcar Nueva Ubicación
                </h3>
                <p class="text-on-surface-variant text-[11px] mb-4">Haga clic en el mapa de Chiriquí para colocar un marcador y registrar las coordenadas de recolección.</p>

                <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>profile?action=add_route" method="POST" class="space-y-4">
                    <?= Csrf::input() ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-primary mb-1 uppercase">Nombre de Referencia:</label>
                            <input name="nombre" placeholder="Ej. Casa, Trabajo" type="text" required class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-primary mb-1 uppercase">Descripción o color de fachada:</label>
                            <input name="descripcion" placeholder="Ej. Casa verde de dos pisos" type="text" class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none" />
                        </div>
                    </div>

                    <!-- SELECTOR DE RUTA -->
                    <div>
                        <label class="block text-xs font-semibold text-primary mb-1 uppercase">Ruta de Recolección:</label>
                        <select name="ruta_id" id="ruta_id" class="w-full bg-surface-container/60 border-none rounded-full py-2.5 px-4 text-sm text-on-surface focus:ring-2 focus:ring-primary outline-none" required>
                            <option value="">Selecciona una ruta...</option>
                            <?php foreach ($rutasDisponibles as $ruta): ?>
                                <option value="<?= (int)$ruta['ruta_id'] ?>">
                                    <?= htmlspecialchars((string)$ruta['nombre_ruta'], ENT_QUOTES, 'UTF-8') ?> 
                                    (<?= htmlspecialchars((string)($ruta['zona_sector'] ?: 'Sin sector'), ENT_QUOTES, 'UTF-8') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-on-surface/40 text-[10px] mt-1 px-4">Elige la ruta donde se encuentra tu ubicación.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-primary mb-1 uppercase">Latitud:</label>
                            <input id="form-lat" name="latitud" type="text" readonly required placeholder="Seleccione en el mapa" class="w-full bg-surface-container/40 border-none rounded-full py-2.5 px-4 text-sm text-on-surface cursor-not-allowed outline-none font-mono" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-primary mb-1 uppercase">Longitud:</label>
                            <input id="form-lon" name="longitud" type="text" readonly required placeholder="Seleccione en el mapa" class="w-full bg-surface-container/40 border-none rounded-full py-2.5 px-4 text-sm text-on-surface cursor-not-allowed outline-none font-mono" />
                        </div>
                    </div>

                    <!-- Mapa de Selección -->
                    <div class="relative w-full h-[300px] rounded-lg overflow-hidden border border-surface-container-high shadow-inner">
                        <div id="selection-map" class="w-full h-full"></div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="bg-secondary hover:bg-[#00ab5d] text-white px-8 py-3 rounded-full font-bold shadow-md transition-all active:scale-95 flex items-center gap-2">
                            <span class="material-symbols-outlined">save</span>
                            Guardar Ubicación
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tarjeta de Seguridad de la Cuenta (Equilibra el espacio inferior derecho) -->
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-11 h-11 rounded-full bg-primary/10 text-primary flex items-center justify-center flex-shrink-0">
                            <span class="material-symbols-outlined text-2xl">shield_lock</span>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-primary">Seguridad de la Cuenta</h3>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed max-w-md">
                                Tu acceso está protegido mediante autenticación JWT con Supabase Auth. Si deseas cambiar o restablecer tu contraseña, te enviaremos un enlace seguro a tu correo registrado.
                            </p>
                        </div>
                    </div>

                    <button type="button" id="btn-reset-password" onclick="requestPasswordReset()" class="bg-[#1e4638] hover:bg-primary text-white px-5 py-2.5 rounded-full text-xs font-bold shadow-sm transition-all active:scale-95 inline-flex items-center justify-center gap-1.5 flex-shrink-0">
                        <span class="material-symbols-outlined text-[16px]">lock_reset</span>
                        Restablecer contraseña
                    </button>
                </div>

                <div id="security-feedback" class="hidden mt-4 p-3 rounded-lg text-xs font-medium"></div>
            </div>
        </div>
    </div>
</div>

<script>
    var selectionMapInitialized = false;
    var map = null;
    var marker = null;
    var userAccountEmail = <?= json_encode((string)($user['correo_electronico'] ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    function enableEditMode() {
        document.getElementById('profile-read-mode').classList.add('hidden');
        document.getElementById('profile-edit-form').classList.remove('hidden');
    }

    function disableEditMode() {
        document.getElementById('profile-edit-form').classList.add('hidden');
        document.getElementById('profile-read-mode').classList.remove('hidden');
        clearProfileErrors();
    }

    function clearProfileErrors() {
        document.querySelectorAll('[id^="err-edit-"]').forEach(el => {
            el.textContent = '';
            el.classList.add('hidden');
        });
    }

    const telInput = document.getElementById('edit-telefono');
    if (telInput) {
        telInput.addEventListener('input', function() {
            let digits = this.value.replace(/\D/g, '');
            if (digits.length > 4) {
                this.value = digits.slice(0, 4) + '-' + digits.slice(4, 8);
            } else {
                this.value = digits;
            }
        });
    }

    async function requestPasswordReset() {
        const feedback = document.getElementById('security-feedback');
        const btn = document.getElementById('btn-reset-password');
        feedback.classList.add('hidden');

        if (!userAccountEmail) {
            feedback.textContent = 'No se encontró un correo electrónico asociado a tu cuenta.';
            feedback.className = 'mt-4 p-3 rounded-lg text-xs font-medium bg-red-50 text-red-700 border border-red-200';
            return;
        }
        if (!window.supabase) {
            feedback.textContent = 'El servicio de autenticación aún se está cargando. Intenta nuevamente en unos segundos.';
            feedback.className = 'mt-4 p-3 rounded-lg text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200';
            return;
        }

        btn.disabled = true;
        btn.classList.add('opacity-60', 'cursor-not-allowed');
        try {
            const { error } = await window.supabase.auth.resetPasswordForEmail(userAccountEmail);
            if (error) {
                feedback.textContent = 'No se pudo enviar el enlace de restablecimiento: ' + error.message;
                feedback.className = 'mt-4 p-3 rounded-lg text-xs font-medium bg-red-50 text-red-700 border border-red-200';
            } else {
                feedback.textContent = 'Hemos enviado un correo con instrucciones para restablecer tu contraseña a ' + userAccountEmail + '.';
                feedback.className = 'mt-4 p-3 rounded-lg text-xs font-medium bg-green-50 text-green-800 border border-green-200';
            }
        } catch (err) {
            console.error(err);
            feedback.textContent = 'Ocurrió un error al contactar con el servicio de autenticación.';
            feedback.className = 'mt-4 p-3 rounded-lg text-xs font-medium bg-red-50 text-red-700 border border-red-200';
        } finally {
            btn.disabled = false;
            btn.classList.remove('opacity-60', 'cursor-not-allowed');
        }
    }

    async function validateProfileEdit(e) {
        e.preventDefault();
        clearProfileErrors();
        let hasError = false;

        const nombre = document.getElementById('edit-nombre').value.trim();
        const apellido = document.getElementById('edit-apellido').value.trim();
        const email = document.getElementById('edit-email').value.trim();
        const password = document.getElementById('edit-password').value;
        const telefono = document.getElementById('edit-telefono').value.trim();

        if (!nombre) {
            document.getElementById('err-edit-nombre').textContent = 'El nombre es obligatorio.';
            document.getElementById('err-edit-nombre').classList.remove('hidden');
            hasError = true;
        }
        if (!apellido) {
            document.getElementById('err-edit-apellido').textContent = 'El apellido es obligatorio.';
            document.getElementById('err-edit-apellido').classList.remove('hidden');
            hasError = true;
        }
        if (!email) {
            document.getElementById('err-edit-email').textContent = 'El correo electrónico es obligatorio.';
            document.getElementById('err-edit-email').classList.remove('hidden');
            hasError = true;
        }

        const telRegex = /^\d{4}-\d{4}$/;
        if (telefono && !telRegex.test(telefono)) {
            document.getElementById('err-edit-telefono').textContent = 'Celular inválido. Debe ser XXXX-XXXX.';
            document.getElementById('err-edit-telefono').classList.remove('hidden');
            hasError = true;
        }

        if (hasError) {
            return false;
        }

        if (confirm('¿Está seguro de que desea guardar los cambios en su perfil?')) {
            try {
                const updatePayload = {
                    email: email
                };
                if (password) {
                    updatePayload.password = password;
                }

                if (window.supabase) {
                    const { error } = await window.supabase.auth.updateUser(updatePayload);
                    if (error) {
                        alert("Error al actualizar credenciales: " + error.message);
                        return false;
                    }
                }

                document.getElementById('profile-edit-form').submit();
            } catch (error) {
                alert("Ocurrió un error inesperado al conectar con Supabase.");
                console.error(error);
            }
        }
        return false;
    }

    function toggleRouteForm() {
        var section = document.getElementById('add-route-section');
        var icon = document.getElementById('toggle-icon');

        if (section.classList.contains('hidden')) {
            section.classList.remove('hidden');
            icon.innerText = "close";

            if (!selectionMapInitialized) {
                setTimeout(function() {
                    var defaultLat = 8.42867;
                    var defaultLon = -82.42875;

                    map = L.map('selection-map').setView([defaultLat, defaultLon], 13);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap contributors'
                    }).addTo(map);

                    map.on('click', function(e) {
                        var lat = e.latlng.lat;
                        var lon = e.latlng.lng;

                        document.getElementById('form-lat').value = lat.toFixed(8);
                        document.getElementById('form-lon').value = lon.toFixed(8);

                        if (marker === null) {
                            marker = L.marker([lat, lon]).addTo(map);
                        } else {
                            marker.setLatLng([lat, lon]);
                        }
                    });

                    selectionMapInitialized = true;
                }, 100);
            }
        } else {
            section.classList.add('hidden');
            icon.innerText = "add_location_alt";
        }
    }
</script>

<?php
require_once __DIR__ . '/../components/footer.php';
?>
