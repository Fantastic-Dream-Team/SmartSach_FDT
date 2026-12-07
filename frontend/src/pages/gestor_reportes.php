<?php
use App\Helpers\Csrf;

require_once __DIR__ . '/../components/header.php';

// Determinar ruta base para enlaces
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
if (substr($base, -1) !== '/') {
    $base .= '/';
}

$reportes = $reportes ?? [];
$avatarUrl = 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';

$tiposEtiqueta = [
    'no_paso_camion'     => 'El camión no pasó',
    'desperdicio_en_via' => 'Desperdicios dejados en vía',
    'mala_atencion'      => 'Mala atención',
    'otro'               => 'Otro'
];
?>

<div class="max-w-[1200px] mx-auto px-6 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-primary font-headline-lg">Administración de Reportes</h1>
        <p class="text-on-surface-variant text-sm mt-1">Gestione el estado de las incidencias reportadas y envíe notificaciones de seguimiento a los clientes.</p>
    </div>

    <!-- Contenedor Principal de Reportes -->
    <div class="bg-white p-6 rounded-xl border border-surface-container-high shadow-sm">
        <h3 class="text-xl font-bold text-primary mb-6 flex items-center gap-2">
            <span class="material-symbols-outlined text-primary">report</span>
            Bandeja de Entrada de Incidencias (<?= (int)count($reportes) ?>)
        </h3>

        <?php if (empty($reportes)): ?>
            <p class="text-on-surface-variant text-sm py-4">No hay reportes de incidencias registrados en el sistema.</p>
        <?php else: ?>
            <div class="space-y-6">
                <?php foreach ($reportes as $rep): ?>
                    <?php
                    $repId = (int)($rep['reporte_id'] ?? 0);
                    $estadoRep = strtolower((string)($rep['estado_reporte'] ?? 'abierto'));
                    $esAbierto = ($estadoRep === 'abierto');
                    $clienteNombre = trim(($rep['nombre'] ?? '') . ' ' . ($rep['apellido'] ?? '')) ?: 'Cliente';
                    $tipoKey = (string)($rep['tipo_incidencia'] ?? 'otro');
                    $tipoTexto = $tiposEtiqueta[$tipoKey] ?? ucwords(str_replace('_', ' ', $tipoKey));

                    if ($estadoRep === 'resuelto') {
                        $badgeClasses = 'bg-green-100 text-[#00c46a]';
                        $badgeLabel = 'Resuelto';
                    } elseif ($estadoRep === 'en_proceso') {
                        $badgeClasses = 'bg-amber-100 text-amber-700';
                        $badgeLabel = 'En Proceso';
                    } elseif ($estadoRep === 'cerrado') {
                        $badgeClasses = 'bg-slate-200 text-slate-700';
                        $badgeLabel = 'Cerrado';
                    } else {
                        $badgeClasses = 'bg-red-100 text-red-600';
                        $badgeLabel = 'Abierto';
                    }
                    ?>
                    <!-- Tarjeta de Reporte para el Gestor -->
                    <div class="p-5 rounded-xl border flex flex-col gap-4 <?= $esAbierto ? 'bg-amber-50/50 border-amber-200' : 'bg-surface-container/20 border-surface-container' ?>">
                        <div class="flex justify-between items-start gap-4 flex-wrap">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full overflow-hidden border border-primary/10 flex-shrink-0">
                                    <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Avatar" class="w-full h-full object-cover"/>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <strong class="text-sm text-on-surface">
                                            #REP-<?= htmlspecialchars(str_pad((string)$repId, 4, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($clienteNombre, ENT_QUOTES, 'UTF-8') ?>
                                        </strong>
                                        <?php if ($esAbierto): ?>
                                            <span class="bg-amber-600 text-white text-[9px] font-bold px-2 py-0.5 rounded-full uppercase">Pendiente de Atención</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="text-[10px] text-on-surface-variant/80 block">
                                        Correo: <?= htmlspecialchars((string)($rep['correo_electronico'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?>
                                        <?php if (!empty($rep['telefono'])): ?>
                                            • Tel: <?= htmlspecialchars((string)$rep['telefono'], ENT_QUOTES, 'UTF-8') ?>
                                        <?php endif; ?>
                                        • Fecha: <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string)($rep['fecha_reporte'] ?? 'now'))), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-primary/10 text-primary">
                                    <?= htmlspecialchars($tipoTexto, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $badgeClasses ?>">
                                    <?= htmlspecialchars($badgeLabel, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                        </div>

                        <!-- Detalle del problema -->
                        <div class="space-y-1">
                            <div class="text-xs text-primary font-semibold">
                                Ubicación Afectada: <?= htmlspecialchars((string)($rep['nombre_referencia'] ?? 'Sin referencia'), ENT_QUOTES, 'UTF-8') ?>
                                <?php if (!empty($rep['nombre_ruta'])): ?>
                                    (Ruta: <?= htmlspecialchars((string)$rep['nombre_ruta'], ENT_QUOTES, 'UTF-8') ?>)
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($rep['descripcion_direccion'])): ?>
                                <div class="text-[11px] text-on-surface-variant/80">
                                    Referencia física: <?= htmlspecialchars((string)$rep['descripcion_direccion'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                            <p class="text-sm text-on-surface leading-relaxed pt-1 whitespace-pre-wrap"><?= htmlspecialchars((string)($rep['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>

                        <!-- Acciones del Gestor -->
                        <div class="border-t border-surface-container pt-3 flex flex-wrap justify-between items-center gap-3 text-xs">
                            <button type="button" onclick="toggleNotifyBox(<?= $repId ?>)" class="text-primary hover:text-secondary font-bold flex items-center gap-1 focus:outline-none">
                                <span class="material-symbols-outlined text-[18px]">notifications_active</span>
                                Enviar mensaje al cliente
                            </button>

                            <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>help?action=update_status" method="POST" class="flex items-center gap-2 flex-wrap">
                                <?= Csrf::input() ?>
                                <input type="hidden" name="reporte_id" value="<?= $repId ?>"/>
                                <label class="text-[11px] font-semibold text-on-surface-variant">Estado:</label>
                                <select name="estado" class="bg-white border border-surface-container-high rounded-full py-1 px-3 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none">
                                    <option value="abierto" <?= ($estadoRep === 'abierto') ? 'selected' : '' ?>>Abierto</option>
                                    <option value="en_proceso" <?= ($estadoRep === 'en_proceso') ? 'selected' : '' ?>>En Proceso</option>
                                    <option value="resuelto" <?= ($estadoRep === 'resuelto') ? 'selected' : '' ?>>Resuelto</option>
                                    <option value="cerrado" <?= ($estadoRep === 'cerrado') ? 'selected' : '' ?>>Cerrado</option>
                                </select>
                                <button type="submit" class="bg-primary hover:bg-[#224f3c] text-white px-4 py-1.5 rounded-full font-bold shadow-sm transition-all flex items-center gap-1 text-[11px]">
                                    <span class="material-symbols-outlined text-xs">save</span>
                                    Actualizar Estado
                                </button>
                            </form>
                        </div>

                        <!-- Cajón de Notificación Directa al Cliente -->
                        <div id="notify-box-<?= $repId ?>" class="hidden mt-1 bg-white/80 rounded-lg p-4 border border-surface-container/60">
                            <form action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>help?action=notify_client" method="POST" class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center">
                                <?= Csrf::input() ?>
                                <input type="hidden" name="reporte_id" value="<?= $repId ?>"/>
                                <input name="mensaje" maxlength="1000" placeholder="Escriba una respuesta o indicación para notificar al cliente..." required class="flex-grow bg-surface-container/60 border-none rounded-full py-2 px-4 text-xs text-on-surface focus:ring-2 focus:ring-primary outline-none"/>
                                <button type="submit" class="bg-secondary hover:bg-[#00ab5d] text-white px-4 py-2 rounded-full text-xs font-bold flex items-center justify-center gap-1 shadow-sm">
                                    <span class="material-symbols-outlined text-[16px]">send</span>
                                    Enviar Notificación
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function toggleNotifyBox(reporteId) {
        var container = document.getElementById('notify-box-' + reporteId);
        if (container) {
            container.classList.toggle('hidden');
        }
    }
</script>

<?php
require_once __DIR__ . '/../components/footer.php';
?>
