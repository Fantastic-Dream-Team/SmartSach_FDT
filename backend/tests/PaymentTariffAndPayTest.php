<?php
declare(strict_types=1);

namespace Tests;

use App\Controllers\PaymentController;
use App\Models\Pago;
use App\Models\ReporteIncidencia;
use App\Models\Suscripcion;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[TestDox('PaymentController::index() / pay() y Tarifa Dinámica SQL — Caja Blanca')]
final class PaymentTariffAndPayTest extends TestCase
{
    private function createInMemoryBillingDb(): PDO
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec("ATTACH DATABASE ':memory:' AS public");

        $pdo->exec(
            'CREATE TABLE public.ubicaciones_servicio (
                ubicacion_id INTEGER PRIMARY KEY AUTOINCREMENT,
                usuario_id INTEGER NOT NULL,
                nombre_referencia TEXT,
                descripcion_direccion TEXT
            )'
        );

        $pdo->exec(
            'CREATE TABLE public.rutas (
                ruta_id INTEGER PRIMARY KEY AUTOINCREMENT,
                nombre_ruta TEXT NOT NULL
            )'
        );

        $pdo->exec(
            "CREATE TABLE public.suscripciones (
                suscripcion_id INTEGER PRIMARY KEY AUTOINCREMENT,
                usuario_id INTEGER NOT NULL,
                ubicacion_id INTEGER NOT NULL,
                ruta_id INTEGER NOT NULL,
                estado_pago TEXT DEFAULT 'moroso',
                estado_suscripcion TEXT DEFAULT 'activa'
            )"
        );

        $pdo->exec("INSERT INTO public.rutas (ruta_id, nombre_ruta) VALUES (1, 'Ruta Chiriquí Centro')");

        return $pdo;
    }

    private function seedSubscription(
        PDO $pdo,
        int $usuarioId,
        ?string $nombreRef,
        ?string $direccion,
        string $estadoPago = 'moroso',
        string $estadoSuscripcion = 'activa'
    ): int {
        $uStmt = $pdo->prepare(
            'INSERT INTO public.ubicaciones_servicio (usuario_id, nombre_referencia, descripcion_direccion)
             VALUES (:uid, :ref, :dir)'
        );
        $uStmt->execute(['uid' => $usuarioId, 'ref' => $nombreRef, 'dir' => $direccion]);
        $ubicacionId = (int)$pdo->lastInsertId();

        $sStmt = $pdo->prepare(
            'INSERT INTO public.suscripciones (usuario_id, ubicacion_id, ruta_id, estado_pago, estado_suscripcion)
             VALUES (:uid, :ubid, 1, :ep, :es)'
        );
        $sStmt->execute([
            'uid' => $usuarioId,
            'ubid' => $ubicacionId,
            'ep' => $estadoPago,
            'es' => $estadoSuscripcion,
        ]);

        return (int)$pdo->lastInsertId();
    }

    #[DataProvider('dynamicTariffProvider')]
    #[TestDox('Calcula tarifa dinámica exacta ($expectedTariff USD) en index() y pay() ($label)')]
    public function testDynamicTariffCalculationInIndexAndPay(
        string $label,
        ?string $nombreRef,
        ?string $direccion,
        float $expectedTariff
    ): void {
        $pdo = $this->createInMemoryBillingDb();
        $subId = $this->seedSubscription($pdo, 10, $nombreRef, $direccion, 'moroso');

        $suscripcionModel = new Suscripcion($pdo);
        $reporteMock = $this->createMock(ReporteIncidencia::class);
        $reporteMock->method('getUnreadRepliesCount')->willReturn(0);

        $pagoMock = $this->createMock(Pago::class);
        $pagoMock->method('findByUsuarioId')->willReturn([]);
        $pagoMock->expects($this->once())
            ->method('procesarPago')
            ->with($subId, $expectedTariff, 'pago_yappy')
            ->willReturn(true);

        $controller = new PaymentController([
            'pagoModel' => $pagoMock,
            'suscripcionModel' => $suscripcionModel,
            'reporteModel' => $reporteMock,
        ]);

        // 1) Validar index() -> buildAccountSummary()
        $summary = $controller->buildAccountSummary(10);
        $this->assertNull($summary['error']);
        $this->assertTrue($summary['tieneDeuda']);
        $this->assertCount(1, $summary['todasLasSuscripciones']);
        $this->assertSame($expectedTariff, $summary['todasLasSuscripciones'][0]['monto_calculado']);
        $this->assertSame($expectedTariff, $summary['totalDeuda']);

        // 2) Validar pay() -> processPaymentRequest()
        $payResult = $controller->processPaymentRequest(10, $subId, ['metodo_pago' => 'yappy']);
        $this->assertTrue($payResult['success']);
        $this->assertSame($expectedTariff, $payResult['monto']);
        $this->assertSame('pago_yappy', $payResult['metodo']);
    }

    public static function dynamicTariffProvider(): array
    {
        return [
            'Dirección contiene "david" minúsculas -> $10.00' => [
                'dirección contiene david',
                'Casa Principal',
                'Barrio Bolívar, david, Chiriquí',
                10.00,
            ],
            'Dirección contiene "DAVID" mayúsculas -> $10.00' => [
                'dirección contiene DAVID',
                'Apartamento 4',
                'URBANIZACIÓN SAN MATEO, DAVID',
                10.00,
            ],
            'Dirección fuera de David (Boquete) -> $15.00' => [
                'Boquete -> $15.00',
                'Finca Norte',
                'Alto Boquete, Chiriquí',
                15.00,
            ],
            'Dirección fuera de David (Bugaba) -> $15.00' => [
                'Bugaba -> $15.00',
                'Local Comercial',
                'La Concepción, Bugaba',
                15.00,
            ],
            'Referencia y dirección NULL -> $15.00' => [
                'dirección NULL -> $15.00',
                null,
                null,
                15.00,
            ],
            '[HALLAZGO-03] Referencia "Casa de David" en Boquete recibe $10.00 por LIKE %david%' => [
                'falso positivo nombre_referencia',
                'Casa de David',
                'Boquete Centro, Chiriquí',
                10.00,
            ],
        ];
    }

    #[TestDox('Acumula totalDeuda en index() sumando solo suscripciones morosas ($10 David + $15 Boquete = $25)')]
    public function testIndexAccumulatesDebtAcrossMixedTariffsAndStates(): void
    {
        $pdo = $this->createInMemoryBillingDb();
        $this->seedSubscription($pdo, 20, 'Casa David', 'David Centro', 'moroso');     // $10 moroso
        $this->seedSubscription($pdo, 20, 'Casa Campo', 'Boquete', 'moroso');          // $15 moroso
        $this->seedSubscription($pdo, 20, 'Oficina', 'David Sur', 'al_dia');           // $10 al día (no suma deuda)
        $this->seedSubscription($pdo, 20, 'Baja', 'Boquete', 'moroso', 'inactiva');    // inactiva (filtrada por SQL)

        $reporteMock = $this->createMock(ReporteIncidencia::class);
        $reporteMock->method('getUnreadRepliesCount')->willReturn(2);
        $pagoMock = $this->createMock(Pago::class);
        $pagoMock->method('findByUsuarioId')->willReturn([['pago_id' => 1, 'monto' => 10.00]]);

        $controller = new PaymentController([
            'pagoModel' => $pagoMock,
            'suscripcionModel' => new Suscripcion($pdo),
            'reporteModel' => $reporteMock,
        ]);

        $summary = $controller->buildAccountSummary(20);

        $this->assertNull($summary['error']);
        $this->assertTrue($summary['tieneDeuda']);
        $this->assertCount(3, $summary['todasLasSuscripciones']);
        $this->assertCount(2, $summary['suscripcionesMorosas']);
        $this->assertSame(25.00, $summary['totalDeuda']);
        $this->assertSame(2, $summary['notifRepliesCount']);
    }

    #[TestDox('Aplica fallback de $15.00 en index() y no marca deuda cuando todas están al día')]
    public function testIndexFallbackTariffWhenMontoCalculadoMissingAndNoDebt(): void
    {
        $suscripcionMock = $this->createMock(Suscripcion::class);
        $suscripcionMock->method('findByUsuarioId')->willReturn([
            ['suscripcion_id' => 1, 'estado_pago' => 'al_dia'],
        ]);
        $pagoMock = $this->createMock(Pago::class);
        $pagoMock->method('findByUsuarioId')->willReturn([]);
        $reporteMock = $this->createMock(ReporteIncidencia::class);
        $reporteMock->method('getUnreadRepliesCount')->willReturn(0);

        $controller = new PaymentController([
            'pagoModel' => $pagoMock,
            'suscripcionModel' => $suscripcionMock,
            'reporteModel' => $reporteMock,
        ]);

        $summary = $controller->buildAccountSummary(30);

        $this->assertFalse($summary['tieneDeuda']);
        $this->assertSame(0.0, $summary['totalDeuda']);
        $this->assertSame(15.00, $summary['todasLasSuscripciones'][0]['monto_calculado']);
    }

    #[TestDox('Captura Throwable en index() y devuelve mensaje de error genérico')]
    public function testIndexHandlesUnexpectedException(): void
    {
        $reporteMock = $this->createMock(ReporteIncidencia::class);
        $reporteMock->method('getUnreadRepliesCount')->willThrowException(new RuntimeException('DB down'));

        $controller = new PaymentController([
            'pagoModel' => $this->createMock(Pago::class),
            'suscripcionModel' => $this->createMock(Suscripcion::class),
            'reporteModel' => $reporteMock,
        ]);

        $summary = $controller->buildAccountSummary(30);

        $this->assertSame('Ocurrió un error interno. Intente nuevamente.', $summary['error']);
        $this->assertFalse($summary['tieneDeuda']);
        $this->assertSame([], $summary['todasLasSuscripciones']);
    }

    #[DataProvider('invalidSuscripcionIdProvider')]
    #[TestDox('Rechaza pago en pay() cuando suscripcion_id es inválido ($label)')]
    public function testPayRejectsInvalidSubscriptionId(string $label, mixed $rawSubId): void
    {
        $suscripcionMock = $this->createMock(Suscripcion::class);
        $suscripcionMock->expects($this->never())->method('findByIdAndUsuarioId');

        $controller = new PaymentController([
            'pagoModel' => $this->createMock(Pago::class),
            'suscripcionModel' => $suscripcionMock,
            'reporteModel' => $this->createMock(ReporteIncidencia::class),
        ]);

        $result = $controller->processPaymentRequest(10, $rawSubId, ['metodo_pago' => 'tarjeta']);

        $this->assertFalse($result['success']);
        $this->assertSame('ID de suscripción inválido.', $result['error']);
    }

    public static function invalidSuscripcionIdProvider(): array
    {
        return [
            'null' => ['null', null],
            'cero' => ['cero', 0],
            'cadena vacía' => ['vacío', ''],
            'texto no numérico' => ['texto', 'abc'],
            'decimal' => ['decimal', '1.9'],
        ];
    }

    #[TestDox('Rechaza pago en pay() por anti-IDOR si la suscripción no pertenece al usuario')]
    public function testPayRejectsUnauthorizedOrMissingSubscription(): void
    {
        $pdo = $this->createInMemoryBillingDb();
        $subIdUsuarioA = $this->seedSubscription($pdo, 100, 'Casa', 'David', 'moroso');

        $pagoMock = $this->createMock(Pago::class);
        $pagoMock->expects($this->never())->method('procesarPago');

        $controller = new PaymentController([
            'pagoModel' => $pagoMock,
            'suscripcionModel' => new Suscripcion($pdo),
            'reporteModel' => $this->createMock(ReporteIncidencia::class),
        ]);

        // Usuario 200 intenta pagar la suscripción del usuario 100
        $result = $controller->processPaymentRequest(200, $subIdUsuarioA, ['metodo_pago' => 'tarjeta']);

        $this->assertFalse($result['success']);
        $this->assertSame('Suscripción no encontrada o no autorizada.', $result['error']);
    }

    #[DataProvider('invalidAmountProvider')]
    #[TestDox('Rechaza pago en pay() cuando monto_calculado <= 0 ($label)')]
    public function testPayRejectsNonPositiveAmount(string $label, mixed $monto): void
    {
        $suscripcionMock = $this->createMock(Suscripcion::class);
        $suscripcionMock->method('findByIdAndUsuarioId')->willReturn([
            'suscripcion_id' => 5,
            'monto_calculado' => $monto,
        ]);

        $pagoMock = $this->createMock(Pago::class);
        $pagoMock->expects($this->never())->method('procesarPago');

        $controller = new PaymentController([
            'pagoModel' => $pagoMock,
            'suscripcionModel' => $suscripcionMock,
            'reporteModel' => $this->createMock(ReporteIncidencia::class),
        ]);

        $result = $controller->processPaymentRequest(10, 5, ['metodo_pago' => 'tarjeta']);

        $this->assertFalse($result['success']);
        $this->assertSame('El monto calculado no es un valor numérico válido.', $result['error']);
    }

    public static function invalidAmountProvider(): array
    {
        return [
            'monto cero' => ['monto = 0', 0],
            'monto negativo' => ['monto = -10.00', -10.00],
            'texto casteado a 0.0 (código muerto en !is_numeric)' => ['texto -> (float) 0.0', 'gratis'],
        ];
    }

    #[TestDox('Aplica tarifa fallback de $15.00 en pay() cuando monto_calculado no está definido')]
    public function testPayUsesFallbackTariffWhenMontoCalculadoMissing(): void
    {
        $suscripcionMock = $this->createMock(Suscripcion::class);
        $suscripcionMock->method('findByIdAndUsuarioId')->willReturn([
            'suscripcion_id' => 8,
        ]);

        $pagoMock = $this->createMock(Pago::class);
        $pagoMock->expects($this->once())
            ->method('procesarPago')
            ->with(8, 15.00, 'pago_ach')
            ->willReturn(true);

        $controller = new PaymentController([
            'pagoModel' => $pagoMock,
            'suscripcionModel' => $suscripcionMock,
            'reporteModel' => $this->createMock(ReporteIncidencia::class),
        ]);

        $result = $controller->processPaymentRequest(10, 8, ['metodo_pago' => ' ACH ']);

        $this->assertTrue($result['success']);
        $this->assertSame(15.00, $result['monto']);
        $this->assertSame('pago_ach', $result['metodo']);
    }

    #[DataProvider('invalidPaymentMethodProvider')]
    #[TestDox('Rechaza pago en pay() cuando metodo_pago no está permitido ($label)')]
    public function testPayRejectsInvalidPaymentMethod(string $label, array $postData): void
    {
        $suscripcionMock = $this->createMock(Suscripcion::class);
        $suscripcionMock->method('findByIdAndUsuarioId')->willReturn([
            'suscripcion_id' => 5,
            'monto_calculado' => 10.00,
        ]);

        $pagoMock = $this->createMock(Pago::class);
        $pagoMock->expects($this->never())->method('procesarPago');

        $controller = new PaymentController([
            'pagoModel' => $pagoMock,
            'suscripcionModel' => $suscripcionMock,
            'reporteModel' => $this->createMock(ReporteIncidencia::class),
        ]);

        $result = $controller->processPaymentRequest(10, 5, $postData);

        $this->assertFalse($result['success']);
        $this->assertSame('Debe seleccionar un método de pago válido.', $result['error']);
    }

    public static function invalidPaymentMethodProvider(): array
    {
        return [
            'método ausente' => ['ausente', []],
            'método vacío' => ['vacío', ['metodo_pago' => '   ']],
            'método no permitido (efectivo)' => ['efectivo', ['metodo_pago' => 'efectivo']],
            'método no permitido (cripto)' => ['cripto', ['metodo_pago' => 'bitcoin']],
        ];
    }

    #[DataProvider('validPaymentMethodsProvider')]
    #[TestDox('Procesa pago exitoso normalizando método permitido ($rawMethod -> $expectedMetodo)')]
    public function testPaySucceedsForAllAllowedMethods(string $rawMethod, string $expectedMetodo): void
    {
        $suscripcionMock = $this->createMock(Suscripcion::class);
        $suscripcionMock->method('findByIdAndUsuarioId')->willReturn([
            'suscripcion_id' => 12,
            'monto_calculado' => 10.00,
        ]);

        $pagoMock = $this->createMock(Pago::class);
        $pagoMock->expects($this->once())
            ->method('procesarPago')
            ->with(12, 10.00, $expectedMetodo)
            ->willReturn(true);

        $controller = new PaymentController([
            'pagoModel' => $pagoMock,
            'suscripcionModel' => $suscripcionMock,
            'reporteModel' => $this->createMock(ReporteIncidencia::class),
        ]);

        $result = $controller->processPaymentRequest(10, 12, ['metodo_pago' => $rawMethod]);

        $this->assertTrue($result['success']);
        $this->assertSame('¡Pago realizado con éxito! Tu cuenta está ahora al día.', $result['message']);
        $this->assertSame($expectedMetodo, $result['metodo']);
    }

    public static function validPaymentMethodsProvider(): array
    {
        return [
            'tarjeta' => ['tarjeta', 'pago_tarjeta'],
            'yappy en mayúsculas con espacios' => ['  YAPPY  ', 'pago_yappy'],
            'ach' => ['ach', 'pago_ach'],
            'paypal mixto' => ['PayPal', 'pago_paypal'],
        ];
    }

    #[TestDox('Captura Throwable en pay() cuando procesarPago() falla en base de datos')]
    public function testPayHandlesUnexpectedDatabaseException(): void
    {
        $suscripcionMock = $this->createMock(Suscripcion::class);
        $suscripcionMock->method('findByIdAndUsuarioId')->willReturn([
            'suscripcion_id' => 12,
            'monto_calculado' => 10.00,
        ]);

        $pagoMock = $this->createMock(Pago::class);
        $pagoMock->method('procesarPago')->willThrowException(new RuntimeException('Deadlock detected'));

        $controller = new PaymentController([
            'pagoModel' => $pagoMock,
            'suscripcionModel' => $suscripcionMock,
            'reporteModel' => $this->createMock(ReporteIncidencia::class),
        ]);

        $result = $controller->processPaymentRequest(10, 12, ['metodo_pago' => 'tarjeta']);

        $this->assertFalse($result['success']);
        $this->assertSame('Ocurrió un error interno. Intente nuevamente.', $result['error']);
    }

    #[TestDox('[HALLAZGO-04] pay() permite pagar una suscripción inactiva o ya al_dia al no validar estado')]
    public function testFindingPayAllowsPayingInactiveSubscription(): void
    {
        $pdo = $this->createInMemoryBillingDb();
        $inactiveSubId = $this->seedSubscription($pdo, 50, 'Casa David', 'David', 'al_dia', 'inactiva');

        $pagoMock = $this->createMock(Pago::class);
        $pagoMock->expects($this->once())
            ->method('procesarPago')
            ->with($inactiveSubId, 10.00, 'pago_tarjeta')
            ->willReturn(true);

        $controller = new PaymentController([
            'pagoModel' => $pagoMock,
            'suscripcionModel' => new Suscripcion($pdo),
            'reporteModel' => $this->createMock(ReporteIncidencia::class),
        ]);

        // findByIdAndUsuarioId() no filtra por estado_suscripcion='activa' ni estado_pago='moroso'
        $result = $controller->processPaymentRequest(50, $inactiveSubId, ['metodo_pago' => 'tarjeta']);

        $this->assertTrue($result['success']);
        $this->assertSame(10.00, $result['monto']);
    }

    #[TestDox('[HALLAZGO-05] suscripcion_id negativo (-7) en pay() evade validación entera y consulta BD')]
    public function testFindingNegativeSuscripcionIdReachesDatabaseInPay(): void
    {
        $suscripcionMock = $this->createMock(Suscripcion::class);
        $suscripcionMock->expects($this->once())
            ->method('findByIdAndUsuarioId')
            ->with(-7, 10)
            ->willReturn(false);

        $controller = new PaymentController([
            'pagoModel' => $this->createMock(Pago::class),
            'suscripcionModel' => $suscripcionMock,
            'reporteModel' => $this->createMock(ReporteIncidencia::class),
        ]);

        // En lugar de "ID de suscripción inválido.", llega a BD y responde "Suscripción no encontrada o no autorizada."
        $result = $controller->processPaymentRequest(10, -7, ['metodo_pago' => 'tarjeta']);

        $this->assertFalse($result['success']);
        $this->assertSame('Suscripción no encontrada o no autorizada.', $result['error']);
    }
}
