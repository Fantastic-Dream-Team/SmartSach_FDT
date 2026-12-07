<?php
declare(strict_types=1);

namespace Tests;

use App\Controllers\ConductorController;
use App\Models\CamionRastreo;
use PDO;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[TestDox('ConductorController::updateLocation() — Caja Blanca y Fronteras Geo-fencing')]
final class ConductorUpdateLocationTest extends TestCase
{
    private function createInMemoryDbWithCamionesTable(): PDO
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec("ATTACH DATABASE ':memory:' AS public");
        $pdo->exec(
            'CREATE TABLE public.camiones_rastreo (
                camion_id INTEGER PRIMARY KEY AUTOINCREMENT,
                ruta_id INTEGER NOT NULL,
                placa_vehiculo TEXT NOT NULL UNIQUE,
                latitud REAL NOT NULL,
                longitud REAL NOT NULL,
                ultima_actualizacion TEXT DEFAULT CURRENT_TIMESTAMP
            )'
        );

        return $pdo;
    }

    #[DataProvider('invalidJsonProvider')]
    #[TestDox('Rechaza con HTTP 400 cuando el cuerpo JSON es inválido o vacío ($label)')]
    public function testRejectsInvalidOrEmptyJson(string $label, string $rawInput): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->expects($this->never())->method('findByRutaId');

        $controller = new ConductorController(['camionModel' => $camionMock]);
        $result = $controller->processUpdateLocation($rawInput);

        $this->assertSame(400, $result['status']);
        $this->assertFalse($result['body']['success']);
        $this->assertSame('No se recibieron datos JSON válidos.', $result['body']['error']);
    }

    public static function invalidJsonProvider(): array
    {
        return [
            'cadena vacía' => ['cadena vacía', ''],
            'JSON malformado' => ['JSON malformado', '{ruta_id: 1'],
            'JSON null' => ['JSON null', 'null'],
            'objeto vacío' => ['objeto vacío', '{}'],
            'arreglo vacío' => ['arreglo vacío', '[]'],
        ];
    }

    #[DataProvider('invalidRutaIdProvider')]
    #[TestDox('Rechaza con HTTP 400 cuando ruta_id es inválido o ausente ($label)')]
    public function testRejectsInvalidRutaId(string $label, array $payload): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->expects($this->never())->method('findByRutaId');

        $controller = new ConductorController(['camionModel' => $camionMock]);
        $result = $controller->processUpdateLocation(json_encode($payload));

        $this->assertSame(400, $result['status']);
        $this->assertFalse($result['body']['success']);
        $this->assertSame('El campo ruta_id es inválido o no provisto.', $result['body']['error']);
    }

    public static function invalidRutaIdProvider(): array
    {
        return [
            'ruta_id ausente' => ['ruta_id ausente', ['latitud' => 8.43, 'longitud' => -82.43]],
            'ruta_id null' => ['ruta_id null', ['ruta_id' => null, 'latitud' => 8.43, 'longitud' => -82.43]],
            'ruta_id texto' => ['ruta_id texto', ['ruta_id' => 'abc', 'latitud' => 8.43, 'longitud' => -82.43]],
            'ruta_id cero' => ['ruta_id cero', ['ruta_id' => 0, 'latitud' => 8.43, 'longitud' => -82.43]],
            'ruta_id decimal' => ['ruta_id decimal', ['ruta_id' => 1.5, 'latitud' => 8.43, 'longitud' => -82.43]],
        ];
    }

    #[DataProvider('defaultCoordsProvider')]
    #[TestDox('Usa coordenadas por defecto de David cuando faltan o no son numéricas ($label)')]
    public function testUsesDefaultCoordinatesWhenMissingOrNonNumeric(string $label, array $payload): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->expects($this->once())
            ->method('findByRutaId')
            ->with(2)
            ->willReturn(['camion_id' => 10, 'ruta_id' => 2]);
        $camionMock->expects($this->once())
            ->method('updateUbicacion')
            ->with(10, 8.444901056161243, -82.42998653395294)
            ->willReturn(true);

        $controller = new ConductorController(['camionModel' => $camionMock]);
        $result = $controller->processUpdateLocation(json_encode($payload));

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['body']['success']);
        $this->assertSame(8.444901056161243, $result['body']['posicion']['latitud']);
        $this->assertSame(-82.42998653395294, $result['body']['posicion']['longitud']);
    }

    public static function defaultCoordsProvider(): array
    {
        return [
            'sin coordenadas (inicialización)' => ['sin coordenadas', ['ruta_id' => 2]],
            'latitud ausente' => ['latitud ausente', ['ruta_id' => 2, 'longitud' => -82.43]],
            'longitud ausente' => ['longitud ausente', ['ruta_id' => 2, 'latitud' => 8.43]],
            'coordenadas no numéricas (hallazgo: fallback silencioso)' => [
                'no numéricas',
                ['ruta_id' => 2, 'latitud' => 'norte', 'longitud' => 'oeste'],
            ],
        ];
    }

    #[DataProvider('outOfBoundsCoordinatesProvider')]
    #[TestDox('Rechaza con HTTP 400 coordenadas fuera de geo-fencing ($label: lat=$lat, lon=$lon)')]
    public function testRejectsOutOfBoundsGeofencing(string $label, float $lat, float $lon): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->expects($this->never())->method('findByRutaId');

        $controller = new ConductorController(['camionModel' => $camionMock]);
        $payload = json_encode(['ruta_id' => 1, 'latitud' => $lat, 'longitud' => $lon]);
        $result = $controller->processUpdateLocation($payload);

        $this->assertSame(400, $result['status']);
        $this->assertFalse($result['body']['success']);
        $this->assertSame(
            'Coordenadas fuera de rango. El servicio solo opera en David, Chiriquí.',
            $result['body']['error']
        );
    }

    public static function outOfBoundsCoordinatesProvider(): array
    {
        return [
            'Latitud límite inferior inválido (8.3799)' => ['Lat < 8.3800', 8.3799, -82.4300],
            'Latitud límite superior inválido (8.4801)' => ['Lat > 8.4800', 8.4801, -82.4300],
            'Longitud límite inferior inválido (-82.4801)' => ['Lon < -82.4800', 8.4300, -82.4801],
            'Longitud límite superior inválido (-82.3999)' => ['Lon > -82.4000', 8.4300, -82.3999],
        ];
    }

    #[DataProvider('validBoundaryCoordinatesProvider')]
    #[TestDox('Acepta y actualiza coordenadas válidas en frontera exacta ($label: lat=$lat, lon=$lon)')]
    public function testAcceptsValidBoundaryCoordinatesAndUpdatesExistingTruck(string $label, float $lat, float $lon): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->expects($this->once())
            ->method('findByRutaId')
            ->with(1)
            ->willReturn(['camion_id' => 5, 'ruta_id' => 1]);
        $camionMock->expects($this->once())
            ->method('updateUbicacion')
            ->with(5, $lat, $lon)
            ->willReturn(true);

        $controller = new ConductorController(['camionModel' => $camionMock]);
        $payload = json_encode(['ruta_id' => 1, 'latitud' => $lat, 'longitud' => $lon]);
        $result = $controller->processUpdateLocation($payload);

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['body']['success']);
        $this->assertSame('Ubicación actualizada con éxito.', $result['body']['message']);
        $this->assertSame($lat, $result['body']['posicion']['latitud']);
        $this->assertSame($lon, $result['body']['posicion']['longitud']);
    }

    public static function validBoundaryCoordinatesProvider(): array
    {
        return [
            'Latitud límite inferior válido (8.3800)' => ['Lat == 8.3800', 8.3800, -82.4300],
            'Latitud límite superior válido (8.4800)' => ['Lat == 8.4800', 8.4800, -82.4300],
            'Longitud límite inferior válido (-82.4800)' => ['Lon == -82.4800', 8.4300, -82.4800],
            'Longitud límite superior válido (-82.4000)' => ['Lon == -82.4000', 8.4300, -82.4000],
            'Interior de David (8.4333, -82.4333)' => ['Interior válido', 8.4333, -82.4333],
        ];
    }

    #[TestDox('Inserta nuevo camión (INSERT) con placa CAM-{ruta_id} cuando la ruta no tiene registro previo')]
    public function testInsertsNewTruckWhenRutaHasNoExistingRecord(): void
    {
        $pdo = $this->createInMemoryDbWithCamionesTable();
        $camionModel = new CamionRastreo($pdo);

        $controller = new ConductorController([
            'camionModel' => $camionModel,
            'db' => $pdo,
        ]);

        $payload = json_encode([
            'ruta_id' => 7,
            'latitud' => 8.4350,
            'longitud' => -82.4350,
        ]);

        $result = $controller->processUpdateLocation($payload);

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['body']['success']);
        $this->assertSame(8.4350, $result['body']['posicion']['latitud']);
        $this->assertSame(-82.4350, $result['body']['posicion']['longitud']);

        // Verificar persistencia real en BD
        $row = $camionModel->findByRutaId(7);
        $this->assertIsArray($row);
        $this->assertSame('CAM-7', $row['placa_vehiculo']);
        $this->assertEquals(8.4350, (float)$row['latitud']);
        $this->assertEquals(-82.4350, (float)$row['longitud']);
    }

    #[TestDox('Retorna HTTP 500 cuando updateUbicacion() devuelve false en rama UPDATE')]
    public function testReturns500WhenUpdateFails(): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->method('findByRutaId')->willReturn(['camion_id' => 9, 'ruta_id' => 3]);
        $camionMock->method('updateUbicacion')->willReturn(false);

        $controller = new ConductorController(['camionModel' => $camionMock]);
        $result = $controller->processUpdateLocation(json_encode([
            'ruta_id' => 3,
            'latitud' => 8.4300,
            'longitud' => -82.4300,
        ]));

        $this->assertSame(500, $result['status']);
        $this->assertFalse($result['body']['success']);
        $this->assertSame('Ocurrió un error interno. Intente nuevamente.', $result['body']['error']);
    }

    #[TestDox('Retorna HTTP 500 cuando execute() devuelve false en rama INSERT')]
    public function testReturns500WhenInsertFails(): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->method('findByRutaId')->willReturn(false);

        $stmtMock = $this->createMock(PDOStatement::class);
        $stmtMock->expects($this->once())->method('execute')->willReturn(false);

        $pdoMock = $this->createMock(PDO::class);
        $pdoMock->expects($this->once())->method('prepare')->willReturn($stmtMock);

        $controller = new ConductorController([
            'camionModel' => $camionMock,
            'db' => $pdoMock,
        ]);

        $result = $controller->processUpdateLocation(json_encode([
            'ruta_id' => 4,
            'latitud' => 8.4300,
            'longitud' => -82.4300,
        ]));

        $this->assertSame(500, $result['status']);
        $this->assertFalse($result['body']['success']);
        $this->assertSame('Ocurrió un error interno. Intente nuevamente.', $result['body']['error']);
    }

    #[TestDox('Retorna HTTP 500 cuando el modelo lanza una excepción inesperada')]
    public function testReturns500OnUnexpectedDatabaseException(): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->method('findByRutaId')->willThrowException(new RuntimeException('Connection lost'));

        $controller = new ConductorController(['camionModel' => $camionMock]);
        $result = $controller->processUpdateLocation(json_encode([
            'ruta_id' => 1,
            'latitud' => 8.4300,
            'longitud' => -82.4300,
        ]));

        $this->assertSame(500, $result['status']);
        $this->assertFalse($result['body']['success']);
        $this->assertSame('Ocurrió un error interno. Intente nuevamente.', $result['body']['error']);
    }

    #[TestDox('[HALLAZGO-01] ruta_id negativo (-5) evade FILTER_VALIDATE_INT sin min_range e inserta placa CAM--5')]
    public function testFindingNegativeRutaIdBypassesValidation(): void
    {
        $pdo = $this->createInMemoryDbWithCamionesTable();
        $camionModel = new CamionRastreo($pdo);

        $controller = new ConductorController([
            'camionModel' => $camionModel,
            'db' => $pdo,
        ]);

        // Comportamiento real actual: filter_var(-5, FILTER_VALIDATE_INT) retorna -5 (truthy), no rechaza con 400
        $result = $controller->processUpdateLocation(json_encode([
            'ruta_id' => -5,
            'latitud' => 8.4300,
            'longitud' => -82.4300,
        ]));

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['body']['success']);

        $row = $camionModel->findByRutaId(-5);
        $this->assertSame('CAM--5', $row['placa_vehiculo']);
    }
}
