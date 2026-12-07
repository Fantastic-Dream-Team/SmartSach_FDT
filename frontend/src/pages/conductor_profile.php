<?php
require_once __DIR__ . '/../components/header.php';

// Determinar ruta base para enlaces
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (substr($base, -1) !== '/') {
    $base .= '/';
}

$user = $user ?? [];
$rutaAsignada = $rutaAsignada ?? null;

$nombreConductor = trim((string)($user['nombre'] ?? ''));
$apellidoConductor = trim((string)($user['apellido'] ?? ''));
$nombreCompleto = trim($nombreConductor . ' ' . $apellidoConductor) ?: 'Personal Operativo';
$correoConductor = (string)($user['correo_electronico'] ?? '');

$ini1 = mb_strtoupper(mb_substr($nombreConductor ?: 'C', 0, 1, 'UTF-8'), 'UTF-8');
$ini2 = $apellidoConductor !== '' ? mb_strtoupper(mb_substr($apellidoConductor, 0, 1, 'UTF-8'), 'UTF-8') : '';
$inicialesConductor = ($ini1 . $ini2) ?: 'C';

$estadoRuta = strtolower((string)($rutaAsignada['estado_ruta'] ?? 'inactiva'));
if ($estadoRuta === 'activa') {
    $estadoBadgeClass = 'bg-emerald-100 text-[#006e2a] border border-emerald-200';
    $estadoTexto = 'Activa (En Tránsito)';
} elseif ($estadoRuta === 'mantenimiento') {
    $estadoBadgeClass = 'bg-amber-100 text-amber-800 border border-amber-200';
    $estadoTexto = 'En Mantenimiento';
} else {
    $estadoBadgeClass = 'bg-slate-100 text-slate-700 border border-slate-200';
    $estadoTexto = 'Inactiva';
}

$supabaseUrl = getenv('SUPABASE_URL') ?: '';
$supabaseAnonKey = getenv('SUPABASE_ANON_KEY') ?: '';
?>

<script>
    window.SUPABASE_URL = <?= json_encode($supabaseUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    window.SUPABASE_ANON_KEY = <?= json_encode($supabaseAnonKey, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script type="module">
    import { supabase } from '<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>assets/js/supabaseClient.js';
    window.supabase = supabase;
</script>

<div class="max-w-[1200px] mx-auto px-6 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-primary">Mi Perfil de Trabajo</h1>
        <p class="text-on-surface-variant text-sm mt-1">Consulte sus credenciales operativas, asignación de ruta y seguridad de acceso.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <!-- Columna Izquierda: Datos Personales en Solo Lectura -->
        <div class="lg:col-span-1">
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm text-center">
                <!-- Avatar con iniciales en paleta verde SmartSACH -->
                <div class="w-28 h-28 rounded-full bg-gradient-to-br from-primary to-secondary text-white font-extrabold text-3xl tracking-wide flex items-center justify-center border-4 border-primary/15 mx-auto shadow-md mb-4 select-none">
                    <?= htmlspecialchars($inicialesConductor, ENT_QUOTES, 'UTF-8') ?>
                </div>

                <h3 class="text-xl font-bold text-on-surface">
                    <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>
                </h3>

                <!-- Insignia institucional verde/esmeralda suave (sin correo duplicado) -->
                <div class="mt-2 mb-6">
                    <span class="inline-flex items-center gap-1 bg-emerald-100 text-[#006e2a] border border-emerald-200 text-[11px] font-bold uppercase tracking-wider px-3 py-1 rounded-full">
                        <span class="material-symbols-outlined text-[14px]">local_shipping</span>
                        Personal Operativo
                    </span>
                </div>

                <!-- Campos personales en solo lectura -->
                <div class="text-left space-y-4">
                    <div class="border-b border-surface-container/60 pb-2">
                        <span class="text-xs font-semibold text-primary uppercase block">Nombre Completo</span>
                        <span class="text-sm text-on-surface font-medium"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="border-b border-surface-container/60 pb-2">
                        <span class="text-xs font-semibold text-primary uppercase block">Cédula</span>
                        <span class="text-sm text-on-surface font-medium font-mono"><?= htmlspecialchars((string)(($user['cedula'] ?? '') ?: 'N/A'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="border-b border-surface-container/60 pb-2">
                        <span class="text-xs font-semibold text-primary uppercase block">Teléfono</span>
                        <span class="text-sm text-on-surface font-medium font-mono"><?= htmlspecialchars((string)(($user['telefono'] ?? '') ?: 'N/A'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="pb-1">
                        <span class="text-xs font-semibold text-primary uppercase block">Correo Electrónico</span>
                        <span class="text-sm text-on-surface font-medium break-all"><?= htmlspecialchars($correoConductor ?: 'N/A', ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Columna Derecha: Asignación Operativa + Seguridad de la Cuenta -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Tarjeta de Asignación Operativa -->
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                    <h3 class="text-xl font-bold text-primary flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">route</span>
                        Asignación Operativa
                    </h3>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold <?= $estadoBadgeClass ?>">
                        <span class="w-2 h-2 rounded-full <?= $estadoRuta === 'activa' ? 'bg-[#00c46a] animate-pulse' : ($estadoRuta === 'mantenimiento' ? 'bg-amber-500' : 'bg-slate-400') ?>"></span>
                        <?= htmlspecialchars($estadoTexto, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <?php if ($rutaAsignada): ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-surface-container/30 p-4 rounded-xl border border-surface-container/70">
                            <span class="text-[11px] font-semibold text-primary uppercase tracking-wider flex items-center gap-1">
                                <span class="material-symbols-outlined text-[15px]">directions</span>
                                Ruta Asignada
                            </span>
                            <p class="text-base font-bold text-on-surface mt-1">
                                <?= htmlspecialchars((string)($rutaAsignada['nombre_ruta'] ?? 'Sin ruta'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>

                        <div class="bg-surface-container/30 p-4 rounded-xl border border-surface-container/70">
                            <span class="text-[11px] font-semibold text-primary uppercase tracking-wider flex items-center gap-1">
                                <span class="material-symbols-outlined text-[15px]">location_city</span>
                                Sector / Zona
                            </span>
                            <p class="text-base font-bold text-on-surface mt-1">
                                <?= htmlspecialchars((string)(($rutaAsignada['zona_sector'] ?? '') ?: 'No especificado'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>

                        <div class="bg-surface-container/30 p-4 rounded-xl border border-surface-container/70">
                            <span class="text-[11px] font-semibold text-primary uppercase tracking-wider flex items-center gap-1">
                                <span class="material-symbols-outlined text-[15px]">schedule</span>
                                Horario de Turno
                            </span>
                            <p class="text-sm font-bold text-on-surface mt-1">
                                <?= htmlspecialchars((string)(($rutaAsignada['horario_estimado'] ?? '') ?: 'No especificado'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>

                        <div class="bg-surface-container/30 p-4 rounded-xl border border-surface-container/70">
                            <span class="text-[11px] font-semibold text-primary uppercase tracking-wider flex items-center gap-1">
                                <span class="material-symbols-outlined text-[15px]">fact_check</span>
                                Estado de la Ruta
                            </span>
                            <p class="text-sm font-bold text-on-surface mt-1">
                                <?= htmlspecialchars($estadoTexto, ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 pt-4 border-t border-surface-container flex items-center justify-between flex-wrap gap-3">
                        <span class="text-xs text-on-surface-variant">Para modificar su asignación, contacte al gestor operativo.</span>
                        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>conductor/dashboard?ruta_id=<?= (int)$rutaAsignada['ruta_id'] ?>" class="inline-flex items-center gap-1 text-secondary hover:underline font-bold text-xs">
                            Ir a Mi Ruta
                            <span class="material-symbols-outlined text-sm">arrow_forward</span>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8 text-on-surface-variant">
                        <span class="material-symbols-outlined text-4xl text-primary/30 block mb-2">route</span>
                        <p class="text-sm font-semibold text-on-surface">Sin ruta operativa asignada</p>
                        <p class="text-xs mt-1">Contacte al administrador del sistema para recibir una ruta de recolección.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Tarjeta de Seguridad de la Cuenta -->
            <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-11 h-11 rounded-full bg-primary/10 text-primary flex items-center justify-center flex-shrink-0">
                            <span class="material-symbols-outlined text-2xl">shield_lock</span>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-primary">Seguridad de la Cuenta</h3>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed max-w-md">
                                Si necesita actualizar o restablecer su contraseña operativa, enviaremos un enlace seguro a su correo institucional mediante Supabase Auth.
                            </p>
                        </div>
                    </div>

                    <button type="button" id="btn-conductor-reset-pwd" onclick="requestConductorPasswordReset()" class="bg-[#1e4638] hover:bg-primary text-white px-5 py-2.5 rounded-full text-xs font-bold shadow-sm transition-all active:scale-95 inline-flex items-center justify-center gap-1.5 flex-shrink-0">
                        <span class="material-symbols-outlined text-[16px]">lock_reset</span>
                        Restablecer contraseña
                    </button>
                </div>

                <div id="conductor-security-feedback" class="hidden mt-4 p-3 rounded-lg text-xs font-medium"></div>
            </div>
        </div>
    </div>
</div>

<script>
    var conductorEmail = <?= json_encode($correoConductor, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    async function requestConductorPasswordReset() {
        const feedback = document.getElementById('conductor-security-feedback');
        const btn = document.getElementById('btn-conductor-reset-pwd');
        feedback.classList.add('hidden');

        if (!conductorEmail) {
            feedback.textContent = 'No se encontró un correo electrónico registrado para esta cuenta.';
            feedback.className = 'mt-4 p-3 rounded-lg text-xs font-medium bg-red-50 text-red-700 border border-red-200';
            return;
        }
        if (!window.supabase) {
            feedback.textContent = 'El servicio de autenticación aún se está cargando. Intente nuevamente en unos segundos.';
            feedback.className = 'mt-4 p-3 rounded-lg text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200';
            return;
        }

        btn.disabled = true;
        btn.classList.add('opacity-60', 'cursor-not-allowed');
        try {
            const { error } = await window.supabase.auth.resetPasswordForEmail(conductorEmail);
            if (error) {
                feedback.textContent = 'No se pudo enviar el enlace de restablecimiento: ' + error.message;
                feedback.className = 'mt-4 p-3 rounded-lg text-xs font-medium bg-red-50 text-red-700 border border-red-200';
            } else {
                feedback.textContent = 'Hemos enviado un correo con instrucciones para restablecer su contraseña a ' + conductorEmail + '.';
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
</script>

<?php
require_once __DIR__ . '/../components/footer.php';
?>
