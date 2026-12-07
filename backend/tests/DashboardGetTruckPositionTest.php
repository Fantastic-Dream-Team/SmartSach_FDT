<?php
declare(strict_types=1);

namespace Tests;

use App\Controllers\DashboardController;
use App\Models\CamionRastreo;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[TestDox('DashboardController::getTruckPosition() — Caja Blanca y Geo-fencing de Lectura')]
final class DashboardGetTruckPositionTest extends TestCase
{
    private function createInMemoryDbWithCamion(int $rutaId, float $lat, float $lon): PDO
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

        $stmt = $pdo->prepare(
            'INSERT INTO public.camiones_rastreo (ruta_id, placa_vehiculo, latitud, longitud, ultima_actualizacion)
             VALUES (:ruta_id, :placa, :lat, :lon, :ts)'
        );
        $stmt->execute([
            'ruta_id' => $rutaId,
            'placa' => 'CAM-' . $rutaId,
            'lat' => $lat,
            'lon' => $lon,
            'ts' => '2026-12-07 10:30:00',
        ]);

        return $pdo;
    }

    #[TestDox('Retorna HTTP 401 cuando el usuario no tiene sesión activa')]
    public function testReturns401WhenUnauthenticated(): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->expects($this->never())->method('findByRutaId');

        $controller = new DashboardController(['camionModel' => $camionMock]);
        $result = $controller->resolveTruckPosition([], ['ruta_id' => '1']);

        $this->assertSame(401, $result['status']);
        $this->assertFalse($result['body']['success']);
        $this->assertSame(
            'No autorizado. Debe iniciar sesión para consultar el rastreo.',
            $result['body']['error']
        );
    }

    #[DataProvider('invalidRutaIdProvider')]
    #[TestDox('Retorna HTTP 400 cuando el parámetro GET ruta_id es inválido ($label)')]
    public function testReturns400WhenRutaIdIsInvalid(string $label, array $query): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->expects($this->never())->method('findByRutaId');

        $controller = new DashboardController(['camionModel' => $camionMock]);
        $result = $controller->resolveTruckPosition(['user_id' => 10], $query);

        $this->assertSame(400, $result['status']);
        $this->assertFalse($result['body']['success']);
        $this->assertSame('El parámetro ruta_id es inválido o no numérico.', $result['body']['error']);
    }

    public static function invalidRutaIdProvider(): array
    {
        return [
            'ruta_id ausente' => ['ruta_id ausente', []],
            'ruta_id vacío' => ['ruta_id vacío', ['ruta_id' => '']],
            'ruta_id no numérico' => ['ruta_id texto', ['ruta_id' => 'abc']],
            'ruta_id cero' => ['ruta_id cero', ['ruta_id' => '0']],
            'ruta_id decimal' => ['ruta_id decimal', ['ruta_id' => '2.75']],
        ];
    }

    #[TestDox('Retorna success=false cuando no existe camión registrado para la ruta')]
    public function testReturnsNotFoundMessageWhenNoTruckInDatabase(): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->expects($this->once())
            ->method('findByRutaId')
            ->with(99)
            ->willReturn(false);

        $controller = new DashboardController(['camionModel' => $camionMock]);
        $result = $controller->resolveTruckPosition(['user_id' => 10], ['ruta_id' => '99']);

        $this->assertSame(200, $result['status']);
        $this->assertFalse($result['body']['success']);
        $this->assertSame(
            'No hay ubicación activa de camión registrada para esta ruta.',
            $result['body']['message']
        );
    }

    #[DataProvider('outOfBoundsCoordinatesProvider')]
    #[TestDox('Descarta coordenadas almacenadas fuera de geo-fencing ($label: lat=$lat, lon=$lon)')]
    public function testDiscardsOutOfBoundsStoredCoordinates(string $label, float $lat, float $lon): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->expects($this->once())
            ->method('findByRutaId')
            ->with(1)
            ->willReturn([
                'camion_id' => 1,
                'ruta_id' => 1,
                'latitud' => $lat,
                'longitud' => $lon,
                'ultima_actualizacion' => '2026-12-07 10:00:00',
            ]);

        $controller = new DashboardController(['camionModel' => $camionMock]);
        $result = $controller->resolveTruckPosition(['user_id' => 10], ['ruta_id' => '1']);

        $this->assertSame(200, $result['status']);
        $this->assertFalse($result['body']['success']);
        $this->assertSame(
            'El camión se encuentra fuera de la zona operativa actual.',
            $result['body']['message']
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
    #[TestDox('Retorna posición válida en frontera exacta de David ($label: lat=$lat, lon=$lon)')]
    public function testReturnsPositionForValidBoundaryCoordinates(string $label, float $lat, float $lon): void
    {
        $pdo = $this->createInMemoryDbWithCamion(1, $lat, $lon);
        $camionModel = new CamionRastreo($pdo);

        $controller = new DashboardController(['camionModel' => $camionModel]);
        $result = $controller->resolveTruckPosition(['user_id' => 10], ['ruta_id' => '1']);

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['body']['success']);
        $this->assertSame($lat, $result['body']['posicion']['latitud']);
        $this->assertSame($lon, $result['body']['posicion']['longitud']);
        $this->assertSame('2026-12-07 10:30:00', $result['body']['posicion']['ultima_actualizacion']);
    }

    public static function validBoundaryCoordinatesProvider(): array
    {
        return [
            'Latitud límite inferior válido (8.3800)' => ['Lat == 8.3800', 8.3800, -82.4300],
            'Latitud límite superior válido (8.4800)' => ['Lat == 8.4800', 8.4800, -82.4300],
            'Longitud límite inferior válido (-82.4800)' => ['Lon == -82.4800', 8.4300, -82.4800],
            'Longitud límite superior válido (-82.4000)' => ['Lon == -82.4000', 8.4300, -82.4000],
            'Punto interior David (8.4449, -82.4300)' => ['Interior válido', 8.4449, -82.4300],
        ];
    }

    #[TestDox('Retorna HTTP 500 cuando falla la consulta al modelo CamionRastreo')]
    public function testReturns500OnDatabaseFailure(): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->method('findByRutaId')->willThrowException(new RuntimeException('DB timeout'));

        $controller = new DashboardController(['camionModel' => $camionMock]);
        $result = $controller->resolveTruckPosition(['user_id' => 10], ['ruta_id' => '1']);

        $this->assertSame(500, $result['status']);
        $this->assertFalse($result['body']['success']);
        $this->assertSame('Ocurrió un error interno. Intente nuevamente.', $result['body']['error']);
    }

    #[TestDox('[HALLAZGO-02] ruta_id negativo (-3) evade la validación entera y consulta BD en lugar de devolver 400')]
    public function testFindingNegativeRutaIdReachesDatabase(): void
    {
        $camionMock = $this->createMock(CamionRastreo::class);
        $camionMock->expects($this->once())
            ->method('findByRutaId')
            ->with(-3)
            ->willReturn(false);

        $controller = new DashboardController(['camionModel' => $camionMock]);
        $result = $controller->resolveTruckPosition(['user_id' => 10], ['ruta_id' => '-3']);

        // En lugar de HTTP 400, devuelve HTTP 200 con mensaje de no encontrado
        $this->assertSame(200, $result['status']);
        $this->assertFalse($result['body']['success']);
        $this->assertSame(
            'No hay ubicación activa de camión registrada para esta ruta.',
            $result['body']['message']
        );
    }
}
