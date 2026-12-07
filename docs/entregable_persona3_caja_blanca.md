# Entregable Persona 3 — Sección d.1: Pruebas Unitarias y de Caja Blanca (`smartSACH`)

---

## 1. Contexto y Metodología

Con el objetivo de validar la integridad lógica, el control de fronteras geográficas y la exactitud del cálculo tarifario en el backend PHP del sistema **smartSACH**, se diseñó y ejecutó una suite automatizada de pruebas unitarias bajo el enfoque de **Caja Blanca (White-Box Testing)** utilizando **PHPUnit 11.5.58** sobre **PHP 8.2.12**.

### Marco Técnico y Conceptos Aplicados

- **PHPUnit:** Framework estándar de pruebas unitarias para PHP que permite ejecutar casos repetibles en aislamiento total, emplear *mocks* de dependencias (modelos y objetos `PDO`/`PDOStatement`) y bases de datos SQLite en memoria (`sqlite::memory:` con `ATTACH DATABASE ':memory:' AS public`) para ejecutar consultas SQL reales sin acoplarse a la instancia de producción en Supabase.
- **Pruebas de Caja Blanca (Estructurales):** Técnica de verificación que examina directamente el código fuente interno de cada módulo para diseñar casos de prueba que recorran sus sentencias, decisiones condicionales, excepciones y rutas de ejecución.
- **Cobertura de Ramas (*Branch Coverage*):** Criterio de suficiencia que exige que cada decisión lógica (`if/else`, validaciones de rango, `try/catch`, bucles `foreach`) sea evaluada tanto en su resultado verdadero (*True*) como en su resultado falso (*False*), alcanzando en esta suite el **100% de cobertura de ramas** sobre las funciones aisladas, complementado con **Análisis de Valores Límite (BVA)** para las 4 fronteras del geo-fencing de David, Chiriquí.
- **Complejidad Ciclomática de McCabe ($V(G)$):** Métrica cuantitativa que mide la cantidad de caminos linealmente independientes a través de un grafo de flujo de control (CFG). Se calcula mediante la fórmula topológica:
  $$V(G) = E - N + 2P$$
  donde $E$ es el número de aristas, $N$ el número de nodos y $P$ el número de componentes conexos ($P = 1$ para una función individual). Como verificación cruzada, para grafos con decisiones binarias se cumple la identidad $V(G) = D + 1$, donde $D$ es el número de nodos predicado (rombos de decisión). El valor de $V(G)$ establece el límite mínimo de casos de prueba necesarios para recorrer todos los caminos básicos independientes.

### Estrategia de Aislamiento Seguro

Los controladores originales presentaban acoplamiento directo a variables superglobales (`$_SESSION`, `$_GET`, `$_POST`), lectura de `php://input`, cabeceras HTTP (`header()`, `http_response_code()`), terminación abrupta (`exit`) e instanciación directa de modelos conectados a PostgreSQL/Supabase. Para habilitar pruebas unitarias determinísticas **sin alterar el comportamiento en producción**, se realizó un refactoring mínimo y seguro:

1. Se habilitó inyección opcional de `PDO` (`?PDO $db = null`) en los constructores de `CamionRastreo`, `Suscripcion` y `Pago` manteniendo `Database::getConnection()` como valor por defecto.
2. Se habilitó inyección opcional de dependencias (`?array $deps = null`) en los constructores de `ConductorController`, `DashboardController` y `PaymentController`.
3. Se extrajo el núcleo lógico a métodos públicos testeables (`processUpdateLocation()`, `resolveTruckPosition()`, `buildAccountSummary()` y `processPaymentRequest()`) invocados directamente por los *endpoints* originales sin modificar ninguna regla de negocio ni enmascarar defectos existentes.

---

## 2. Análisis Estructural de las 3 Funciones Críticas

### 2.1. `ConductorController::updateLocation()`

**Ubicación:** `backend/src/controllers/ConductorController.php` (método aislado `processUpdateLocation(string $rawInput): array`).

#### Lógica interna paso a paso
1. **Decodificación JSON (`N1`–`N3`):** Lee el cuerpo crudo de la petición y aplica `json_decode($rawInput, true)`. Si el resultado es evaluado como falso (`!$input`: cadena vacía, JSON malformado, `null`, `{}` o `[]`), responde **HTTP 400** con `"No se recibieron datos JSON válidos."`.
2. **Validación de `ruta_id` (`N4`–`N5`):** Verifica si `$input['ruta_id']` existe y supera `filter_var($rutaId, FILTER_VALIDATE_INT)`. Si falla (`null`, ausente, texto, `0`, decimal), responde **HTTP 400** con `"El campo ruta_id es inválido o no provisto."`. Si aprueba, convierte a entero `(int)$rutaId`.
3. **Resolución de coordenadas y Geo-fencing (`N6`–`N9`):**
   - Si `latitud` o `longitud` son `null` o no numéricos (`!is_numeric`), asigna automáticamente las coordenadas por defecto del centro operativo en David, Chiriquí (`lat = 8.444901056161243`, `lon = -82.42998653395294`) y omite el chequeo de fronteras.
   - En caso contrario, convierte ambos valores a `floatval` y evalúa las **4 fronteras de geo-fencing**:
     $$\text{lat} < 8.3800 \;\lor\; \text{lat} > 8.4800 \;\lor\; \text{lon} < -82.4800 \;\lor\; \text{lon} > -82.4000$$
     Si se viola cualquiera de los límites, responde **HTTP 400** con `"Coordenadas fuera de rango. El servicio solo opera en David, Chiriquí."`.
4. **Persistencia `UPDATE` vs `INSERT` (`N10`–`N15`):**
   - Consulta `$this->camionModel->findByRutaId($rutaId)`. Si ocurre una excepción en BD, cae en `catch (Throwable)` (**HTTP 500**).
   - **Rama `UPDATE` (camión existente):** Invoca `camionModel->updateUbicacion($camion['camion_id'], $latitud, $longitud)`. Si devuelve `false`, lanza `Exception` capturada como **HTTP 500**.
   - **Rama `INSERT` (camión inexistente):** Obtiene la conexión PDO, genera la placa `'CAM-' . $rutaId` y ejecuta `INSERT INTO public.camiones_rastreo (...)`. Si `execute()` devuelve `false`, lanza `Exception` capturada como **HTTP 500**.
   - Si la operación de escritura tiene éxito, retorna **HTTP 200** con `success: true` y la posición registrada.

#### Grafo de Flujo de Control (Mermaid)

```mermaid
flowchart TD
    N1["N1: Inicio - Decodificar JSON"] --> N2{"N2: !$input ?"}
    N2 -- "Sí" --> N3["N3: HTTP 400 - JSON inválido"]
    N2 -- "No" --> N4{"N4: ruta_id null o !FILTER_VALIDATE_INT ?"}
    N3 --> N16(["N16: Fin"])
    N4 -- "Sí" --> N5["N5: HTTP 400 - ruta_id inválido"]
    N4 -- "No" --> N6{"N6: lat/lon null o !is_numeric ?"}
    N5 --> N16
    N6 -- "Sí" --> N7["N7: Asignar coords por defecto de David"]
    N6 -- "No" --> N8{"N8: lat < 8.3800 o lat > 8.4800 o lon < -82.4800 o lon > -82.4000 ?"}
    N7 --> N10{"N10: ¿Error/Excepción en findByRutaId()?"}
    N8 -- "Sí" --> N9["N9: HTTP 400 - Fuera de geo-fencing"]
    N8 -- "No" --> N10
    N9 --> N16
    N10 -- "Sí" --> N15["N15: Catch Throwable - error_log y HTTP 500"]
    N10 -- "No" --> N11{"N11: ¿Existe camión para ruta_id?"}
    N11 -- "Sí" --> N12{"N12: UPDATE - ¿updateUbicacion() falló?"}
    N11 -- "No" --> N13{"N13: INSERT - ¿stmt->execute() falló?"}
    N12 -- "Sí" --> N15
    N12 -- "No" --> N14["N14: HTTP 200 - Ubicación actualizada"]
    N13 -- "Sí" --> N15
    N13 -- "No" --> N14
    N14 --> N16
    N15 --> N16
```

#### Cálculo Matemático de la Complejidad Ciclomática

- **Número de nodos ($N$):** `16` (`N1` a `N16`)
- **Número de aristas ($E$):** `23` (`N1->N2`, `N2->N3`, `N2->N4`, `N3->N16`, `N4->N5`, `N4->N6`, `N5->N16`, `N6->N7`, `N6->N8`, `N7->N10`, `N8->N9`, `N8->N10`, `N9->N16`, `N10->N15`, `N10->N11`, `N11->N12`, `N11->N13`, `N12->N15`, `N12->N14`, `N13->N15`, `N13->N14`, `N14->N16`, `N15->N16`)
- **Número de componentes conexos ($P$):** `1`
- **Fórmula de McCabe:**
  $$V(G) = E - N + 2P = 23 - 16 + 2(1) = 9$$
- **Verificación por nodos predicado ($D + 1$):**
  Los nodos predicado binarios son `N2, N4, N6, N8, N10, N11, N12, N13` ($D = 8$).
  $$V(G) = D + 1 = 8 + 1 = 9$$

> **Nota sobre condiciones compuestas:** Los predicados `N4`, `N6` y `N8` contienen operadores lógicos cortocircuito (`||`). En la suite de pruebas se ejercitaron además todas las subcondiciones atómicas y los 8 valores límite exactos del geo-fencing (`8.3799`, `8.3800`, `8.4800`, `8.4801`, `-82.4801`, `-82.4800`, `-82.4000`, `-82.3999`).

#### Lista de Caminos Básicos Independientes ($V(G) = 9$)

1. **Camino 1 (`UL-C1`):** `N1 -> N2 -> N3 -> N16` — Cuerpo JSON vacío o malformado (HTTP 400).
2. **Camino 2 (`UL-C2`):** `N1 -> N2 -> N4 -> N5 -> N16` — `ruta_id` ausente, nulo o no entero (HTTP 400).
3. **Camino 3 (`UL-C3`):** `N1 -> N2 -> N4 -> N6 -> N7 -> N10 -> N11 -> N12 -> N14 -> N16` — Coordenadas ausentes o no numéricas, asignación de coordenadas por defecto y `UPDATE` exitoso (HTTP 200).
4. **Camino 4 (`UL-C4`):** `N1 -> N2 -> N4 -> N6 -> N8 -> N9 -> N16` — Coordenadas numéricas fuera de alguna de las 4 fronteras de geo-fencing (HTTP 400).
5. **Camino 5 (`UL-C5`):** `N1 -> N2 -> N4 -> N6 -> N8 -> N10 -> N15 -> N16` — Excepción inesperada en BD al invocar `findByRutaId()` (HTTP 500).
6. **Camino 6 (`UL-C6`):** `N1 -> N2 -> N4 -> N6 -> N8 -> N10 -> N11 -> N12 -> N14 -> N16` — Coordenadas válidas dentro del geo-fencing y `UPDATE` exitoso sobre camión existente (HTTP 200).
7. **Camino 7 (`UL-C7`):** `N1 -> N2 -> N4 -> N6 -> N8 -> N10 -> N11 -> N12 -> N15 -> N16` — Camión existente cuyo `updateUbicacion()` retorna `false`, disparando `Exception` (HTTP 500).
8. **Camino 8 (`UL-C8`):** `N1 -> N2 -> N4 -> N6 -> N8 -> N10 -> N11 -> N13 -> N14 -> N16` — Ruta sin camión registrado: `INSERT` exitoso con placa `CAM-{ruta_id}` (HTTP 200).
9. **Camino 9 (`UL-C9`):** `N1 -> N2 -> N4 -> N6 -> N8 -> N10 -> N11 -> N13 -> N15 -> N16` — Ruta sin camión registrado cuyo `INSERT` (`execute()`) retorna `false`, disparando `Exception` (HTTP 500).

---

### 2.2. `DashboardController::getTruckPosition()`

**Ubicación:** `backend/src/controllers/DashboardController.php` (método aislado `resolveTruckPosition(array $session, array $query): array`).

#### Lógica interna paso a paso
1. **Validación de sesión (`N1`–`N3`):** Comprueba `isset($session['user_id'])`. Si no existe sesión autenticada, responde **HTTP 401** con `"No autorizado. Debe iniciar sesión para consultar el rastreo."`.
2. **Validación entera de `ruta_id` (`N4`–`N5`):** Lee `$query['ruta_id']` y comprueba `$rutaId === null || !filter_var($rutaId, FILTER_VALIDATE_INT)`. Si falla, retorna **HTTP 400** con `"El parámetro ruta_id es inválido o no numérico."`.
3. **Consulta a BD (`N6`–`N7`, `N11`–`N12`):** Invoca `$camionModel->findByRutaId((int)$rutaId)`.
   - Si ocurre un fallo de BD (`Throwable`), responde **HTTP 500** con error interno genérico.
   - Si no existe registro (`!$posicion`), responde **HTTP 200** con `success: false` y `"No hay ubicación activa de camión registrada para esta ruta."`.
4. **Geo-fencing de lectura (`N8`–`N10`):** Convierte `latitud` y `longitud` a `floatval` y evalúa el mismo rectángulo operativo de David:
   $$\text{lat} < 8.3800 \;\lor\; \text{lat} > 8.4800 \;\lor\; \text{lon} < -82.4800 \;\lor\; \text{lon} > -82.4000$$
   - Si está fuera de rango, descarta la coordenada devolviendo **HTTP 200** con `success: false` y `"El camión se encuentra fuera de la zona operativa actual."`.
   - Si está dentro del rango (incluyendo las fronteras exactas), retorna **HTTP 200** con `success: true` y el objeto `posicion` (`latitud`, `longitud`, `ultima_actualizacion`).

#### Grafo de Flujo de Control (Mermaid)

```mermaid
flowchart TD
    N1["N1: Inicio - Recibir sesión y GET"] --> N2{"N2: !isset(session['user_id']) ?"}
    N2 -- "Sí" --> N3["N3: HTTP 401 - No autorizado"]
    N2 -- "No" --> N4{"N4: ruta_id null o !FILTER_VALIDATE_INT ?"}
    N3 --> N13(["N13: Fin"])
    N4 -- "Sí" --> N5["N5: HTTP 400 - ruta_id inválido"]
    N4 -- "No" --> N6{"N6: ¿Excepción BD en findByRutaId()?"}
    N5 --> N13
    N6 -- "Sí" --> N12["N12: Catch Throwable - error_log y HTTP 500"]
    N6 -- "No" --> N7{"N7: ¿Existe $posicion en BD?"}
    N7 -- "Sí" --> N8{"N8: lat < 8.3800 o lat > 8.4800 o lon < -82.4800 o lon > -82.4000 ?"}
    N7 -- "No" --> N11["N11: HTTP 200 - success: false sin ubicación"]
    N8 -- "Sí" --> N9["N9: HTTP 200 - success: false fuera de zona"]
    N8 -- "No" --> N10["N10: HTTP 200 - success: true con posición"]
    N9 --> N13
    N10 --> N13
    N11 --> N13
    N12 --> N13
```

#### Cálculo Matemático de la Complejidad Ciclomática

- **Número de nodos ($N$):** `13` (`N1` a `N13`)
- **Número de aristas ($E$):** `17` (`N1->N2`, `N2->N3`, `N2->N4`, `N3->N13`, `N4->N5`, `N4->N6`, `N5->N13`, `N6->N12`, `N6->N7`, `N7->N8`, `N7->N11`, `N8->N9`, `N8->N10`, `N9->N13`, `N10->N13`, `N11->N13`, `N12->N13`)
- **Número de componentes conexos ($P$):** `1`
- **Fórmula de McCabe:**
  $$V(G) = E - N + 2P = 17 - 13 + 2(1) = 6$$
- **Verificación por nodos predicado ($D + 1$):**
  Los nodos predicado binarios son `N2, N4, N6, N7, N8` ($D = 5$).
  $$V(G) = D + 1 = 5 + 1 = 6$$

#### Lista de Caminos Básicos Independientes ($V(G) = 6$)

1. **Camino 1 (`TP-C1`):** `N1 -> N2 -> N3 -> N13` — Petición sin sesión activa (HTTP 401).
2. **Camino 2 (`TP-C2`):** `N1 -> N2 -> N4 -> N5 -> N13` — Parámetro `ruta_id` ausente, cero, decimal o no numérico (HTTP 400).
3. **Camino 3 (`TP-C3`):** `N1 -> N2 -> N4 -> N6 -> N12 -> N13` — Excepción técnica en BD al consultar `CamionRastreo::findByRutaId()` (HTTP 500).
4. **Camino 4 (`TP-C4`):** `N1 -> N2 -> N4 -> N6 -> N7 -> N11 -> N13` — No existe camión registrado para el `ruta_id` consultado (HTTP 200, `success: false`).
5. **Camino 5 (`TP-C5`):** `N1 -> N2 -> N4 -> N6 -> N7 -> N8 -> N9 -> N13` — Coordenada almacenada en BD viola alguna de las 4 fronteras del geo-fencing (HTTP 200, `success: false`).
6. **Camino 6 (`TP-C6`):** `N1 -> N2 -> N4 -> N6 -> N7 -> N8 -> N10 -> N13` — Coordenada válida dentro o sobre las fronteras exactas de David (HTTP 200, `success: true`).

---

### 2.3. `PaymentController::pay()` e `index()` (con Cálculo Dinámico de Tarifa en `Suscripcion`)

**Ubicación:** `backend/src/controllers/PaymentController.php` (`processPaymentRequest()` y `buildAccountSummary()`) junto con la expresión SQL de tarifa dinámica en `backend/src/models/Suscripcion.php` (`findByIdAndUsuarioId()` y `findByUsuarioId()`).

#### Lógica interna paso a paso

Un hallazgo arquitectónico clave del análisis de caja blanca es que la regla de tarifa dinámica fue delegada del controlador PHP hacia la consulta SQL del modelo `Suscripcion`:

```sql
CASE
    WHEN LOWER(COALESCE(u.nombre_referencia, '')) LIKE '%david%'
      OR LOWER(COALESCE(u.descripcion_direccion, '')) LIKE '%david%'
    THEN 10.00
    ELSE 15.00
END AS monto_calculado
```

El flujo en **`PaymentController::pay()` (`processPaymentRequest`)** opera así:
1. **Validación de `suscripcion_id` (`N1`–`N2`):** Valida el ID con `FILTER_VALIDATE_INT`. Si `!$suscripcionId`, lanza `DomainException("ID de suscripción inválido.")`.
2. **Consulta anti-IDOR y cálculo de tarifa (`N3`–`N9`):** Invoca `suscripcionModel->findByIdAndUsuarioId($suscripcionId, $userId)`. Si la consulta falla técnicamente, captura `Throwable`. Si no devuelve registro (inexistente o pertenece a otro usuario), lanza `DomainException("Suscripción no encontrada o no autorizada.")`. Si `monto_calculado` viene presente desde SQL, aplica **\$10.00** si `nombre_referencia` o `descripcion_direccion` contienen `"david"` (insensible a mayúsculas) y **\$15.00** en cualquier otro caso; si el campo falta, el controlador aplica un *fallback* PHP de **\$15.00**.
3. **Validación de monto (`N10`):** Verifica `!is_numeric($monto) || $monto <= 0`. Si falla, lanza `DomainException("El monto calculado no es un valor numérico válido.")`.
4. **Validación de método de pago (`N11`):** Normaliza con `strtolower(trim(...))` y exige pertenencia estricta a `['tarjeta', 'yappy', 'ach', 'paypal']`. Si no coincide, lanza `DomainException("Debe seleccionar un método de pago válido.")`.
5. **Ejecución del pago (`N12`–`N15`):** Construye `'pago_' . $metodoRaw` e invoca `pagoModel->procesarPago()`. Retorna éxito o captura `Throwable` devolviendo error genérico.

Complementariamente, **`PaymentController::index()` (`buildAccountSummary`)** consulta reportes no leídos, historial de pagos y suscripciones activas (`Suscripcion::findByUsuarioId()`, que aplica la misma regla SQL de \$10.00 vs \$15.00), recorre cada suscripción aplicando el mismo *fallback* de \$15.00 si faltara `monto_calculado`, y acumula en `totalDeuda` únicamente las suscripciones con `estado_pago === 'moroso'`.

#### Grafo de Flujo de Control — `PaymentController::pay()` y Tarifa Dinámica (Mermaid)

```mermaid
flowchart TD
    N1["N1: Inicio - Recibir userId, suscripcion_id y metodo_pago"] --> N2{"N2: !$suscripcionId ?"}
    N2 -- "Sí" --> N14["N14: Catch DomainException - Error de negocio"]
    N2 -- "No" --> N3{"N3: ¿Error BD en findByIdAndUsuarioId()?"}
    N3 -- "Sí" --> N15["N15: Catch Throwable - error_log y error interno"]
    N3 -- "No" --> N4{"N4: !$subData ? (Anti-IDOR)"}
    N4 -- "Sí" --> N14
    N4 -- "No" --> N5{"N5: ¿isset(subData['monto_calculado'])?"}
    N5 -- "Sí" --> N6{"N6: SQL - ¿ref o dirección LIKE '%david%'?"}
    N5 -- "No" --> N9["N9: Fallback PHP - monto = 15.00"]
    N6 -- "Sí" --> N7["N7: Tarifa dinámica = 10.00 (David)"]
    N6 -- "No" --> N8["N8: Tarifa dinámica = 15.00 (Otra zona)"]
    N7 --> N10{"N10: !is_numeric($monto) o $monto <= 0 ?"}
    N8 --> N10
    N9 --> N10
    N10 -- "Sí" --> N14
    N10 -- "No" --> N11{"N11: ¿metodo_pago vacío o no permitido?"}
    N11 -- "Sí" --> N14
    N11 -- "No" --> N12{"N12: ¿procesarPago() lanza Throwable?"}
    N12 -- "Sí" --> N15
    N12 -- "No" --> N13["N13: Retornar success: true - Pago exitoso"]
    N13 --> N16(["N16: Fin"])
    N14 --> N16
    N15 --> N16
```

#### Cálculo Matemático de la Complejidad Ciclomática — `pay()`

- **Número de nodos ($N$):** `16` (`N1` a `N16`)
- **Número de aristas ($E$):** `23` (`N1->N2`, `N2->N14`, `N2->N3`, `N3->N15`, `N3->N4`, `N4->N14`, `N4->N5`, `N5->N6`, `N5->N9`, `N6->N7`, `N6->N8`, `N7->N10`, `N8->N10`, `N9->N10`, `N10->N14`, `N10->N11`, `N11->N14`, `N11->N12`, `N12->N15`, `N12->N13`, `N13->N16`, `N14->N16`, `N15->N16`)
- **Número de componentes conexos ($P$):** `1`
- **Fórmula de McCabe:**
  $$V(G) = E - N + 2P = 23 - 16 + 2(1) = 9$$
- **Verificación por nodos predicado ($D + 1$):**
  Los nodos predicado binarios son `N2, N3, N4, N5, N6, N10, N11, N12` ($D = 8$).
  $$V(G) = D + 1 = 8 + 1 = 9$$

#### Lista de Caminos Básicos Independientes — `pay()` ($V(G) = 9$)

1. **Camino 1 (`PY-C1`):** `N1 -> N2 -> N14 -> N16` — `suscripcion_id` nulo, cero, texto o decimal (`DomainException`).
2. **Camino 2 (`PY-C2`):** `N1 -> N2 -> N3 -> N15 -> N16` — Error técnico en BD al consultar la suscripción (`Throwable`).
3. **Camino 3 (`PY-C3`):** `N1 -> N2 -> N3 -> N4 -> N14 -> N16` — Suscripción inexistente o perteneciente a otro usuario / bloqueo anti-IDOR (`DomainException`).
4. **Camino 4 (`PY-C4`):** `N1 -> N2 -> N3 -> N4 -> N5 -> N6 -> N7 -> N10 -> N11 -> N12 -> N13 -> N16` — Dirección en David (tarifa **\$10.00**), método permitido y pago exitoso.
5. **Camino 5 (`PY-C5`):** `N1 -> N2 -> N3 -> N4 -> N5 -> N6 -> N8 -> N10 -> N11 -> N12 -> N13 -> N16` — Dirección fuera de David (tarifa **\$15.00**), método permitido y pago exitoso.
6. **Camino 6 (`PY-C6`):** `N1 -> N2 -> N3 -> N4 -> N5 -> N9 -> N10 -> N11 -> N12 -> N13 -> N16` — `monto_calculado` ausente en el arreglo de suscripción, aplica *fallback* **\$15.00** y pago exitoso.
7. **Camino 7 (`PY-C7`):** `N1 -> N2 -> N3 -> N4 -> N5 -> N6 -> N7 -> N10 -> N14 -> N16` — Monto no positivo (`<= 0`) rechazado por validación (`DomainException`).
8. **Camino 8 (`PY-C8`):** `N1 -> N2 -> N3 -> N4 -> N5 -> N6 -> N7 -> N10 -> N11 -> N14 -> N16` — Método de pago vacío o fuera de la lista blanca (`DomainException`).
9. **Camino 9 (`PY-C9`):** `N1 -> N2 -> N3 -> N4 -> N5 -> N6 -> N7 -> N10 -> N11 -> N12 -> N15 -> N16` — Falla técnica en `Pago::procesarPago()` (`Throwable`).

#### Análisis Complementario — `PaymentController::index()` (`buildAccountSummary`)

```mermaid
flowchart TD
    I1["I1: Inicio - Inicializar estado de cuenta"] --> I2{"I2: ¿Error BD en consultas?"}
    I2 -- "Sí" --> I9["I9: Catch Throwable - error_log y mensaje genérico"]
    I2 -- "No" --> I3{"I3: ¿Siguiente suscripción en foreach?"}
    I3 -- "Sí" --> I4{"I4: ¿isset(sub['monto_calculado'])?"}
    I3 -- "No" --> I10(["I10: Fin - Retornar resumen"])
    I4 -- "Sí" --> I5["I5: Usar tarifa SQL (10.00 David / 15.00 otra)"]
    I4 -- "No" --> I6["I6: Aplicar fallback 15.00"]
    I5 --> I7{"I7: ¿estado_pago === 'moroso'?"}
    I6 --> I7
    I7 -- "Sí" --> I8["I8: tieneDeuda = true; totalDeuda += monto"]
    I7 -- "No" --> I3
    I8 --> I3
    I9 --> I10
```

- **Complejidad Ciclomática (`index`):** $N = 10$, $E = 13$, $P = 1 \implies V(G) = 13 - 10 + 2(1) = 5$ (verificación: 4 predicados `I2, I3, I4, I7` $\implies 4 + 1 = 5$).
- **5 Caminos Básicos Independientes (`IX-C1` a `IX-C5`):**
  1. `IX-C1`: `I1 -> I2 -> I9 -> I10` — Excepción en consultas de BD.
  2. `IX-C2`: `I1 -> I2 -> I3 -> I10` — Usuario sin suscripciones activas (0 iteraciones).
  3. `IX-C3`: `I1 -> I2 -> I3 -> I4 -> I5 -> I7 -> I3 -> I10` — Suscripción con tarifa SQL en estado `al_dia`.
  4. `IX-C4`: `I1 -> I2 -> I3 -> I4 -> I6 -> I7 -> I3 -> I10` — Suscripción sin `monto_calculado` (*fallback* \$15.00) en estado `al_dia`.
  5. `IX-C5`: `I1 -> I2 -> I3 -> I4 -> I5 -> I7 -> I8 -> I3 -> I10` — Suscripción con tarifa SQL en estado `moroso` (acumula `totalDeuda`).

---

## 3. Cuadro Consolidado de Casos Unitarios y Caminos Básicos

La siguiente tabla consolida los casos representativos ejecutados mediante PHPUnit (`php backend/phpunit.phar -c backend/phpunit.xml --testdox`, total de **76 pruebas y 417 aserciones**), mapeando cada camino básico independiente, los valores límite obligatorios del geo-fencing de David, las particiones válidas e inválidas de entrada y los defectos reales detectados en el código de producción.

| ID Caso | Función | Camino Básico | Datos de Entrada | Salida Esperada | Salida Obtenida | Estado |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `CU-01` | `ConductorController::updateLocation` | `UL-C1` | Cuerpo JSON malformado `"{ruta_id: 1"` / vacío `""` / `"{}"` | HTTP 400, `success: false`, `"No se recibieron datos JSON válidos."` | HTTP 400, `success: false`, `"No se recibieron datos JSON válidos."` | Aprobado |
| `CU-02` | `ConductorController::updateLocation` | `UL-C2` | `{"ruta_id": "abc"}` / `{"ruta_id": 0}` / `{"ruta_id": 1.5}` / ausente | HTTP 400, `success: false`, `"El campo ruta_id es inválido o no provisto."` | HTTP 400, `success: false`, `"El campo ruta_id es inválido o no provisto."` | Aprobado |
| `CU-03` | `ConductorController::updateLocation` | `UL-C3` | `{"ruta_id": 2}` (sin coordenadas) y `{"ruta_id": 2, "latitud": "norte", "longitud": "oeste"}` | HTTP 200, `success: true`, asigna defecto `(8.444901056161243, -82.42998653395294)` y ejecuta `UPDATE` | HTTP 200, `success: true`, `(8.444901056161243, -82.42998653395294)` *(ver Hallazgo 6)* | Aprobado (con hallazgo) |
| `CU-04` | `ConductorController::updateLocation` | `UL-C4` | Límite inf. latitud inválido: `ruta_id=1, lat=8.3799, lon=-82.4300` | HTTP 400, `success: false`, `"Coordenadas fuera de rango..."` | HTTP 400, `success: false`, `"Coordenadas fuera de rango..."` | Aprobado |
| `CU-05` | `ConductorController::updateLocation` | `UL-C4` | Límite sup. latitud inválido: `ruta_id=1, lat=8.4801, lon=-82.4300` | HTTP 400, `success: false`, `"Coordenadas fuera de rango..."` | HTTP 400, `success: false`, `"Coordenadas fuera de rango..."` | Aprobado |
| `CU-06` | `ConductorController::updateLocation` | `UL-C4` | Límite inf. longitud inválido: `ruta_id=1, lat=8.4300, lon=-82.4801` | HTTP 400, `success: false`, `"Coordenadas fuera de rango..."` | HTTP 400, `success: false`, `"Coordenadas fuera de rango..."` | Aprobado |
| `CU-07` | `ConductorController::updateLocation` | `UL-C4` | Límite sup. longitud inválido: `ruta_id=1, lat=8.4300, lon=-82.3999` | HTTP 400, `success: false`, `"Coordenadas fuera de rango..."` | HTTP 400, `success: false`, `"Coordenadas fuera de rango..."` | Aprobado |
| `CU-08` | `ConductorController::updateLocation` | `UL-C6` | Fronteras válidas exactas: `lat=8.3800`, `lat=8.4800`, `lon=-82.4800`, `lon=-82.4000` (camión existente) | HTTP 200, `success: true`, ejecuta `UPDATE` y retorna posición exacta | HTTP 200, `success: true`, posición exacta actualizada en las 4 fronteras | Aprobado |
| `CU-09` | `ConductorController::updateLocation` | `UL-C8` | `ruta_id=7, lat=8.4350, lon=-82.4350` (sin camión previo en BD SQLite) | HTTP 200, `success: true`, ejecuta `INSERT` con placa `CAM-7` | HTTP 200, `success: true`, registro insertado con `placa_vehiculo='CAM-7'` | Aprobado |
| `CU-10` | `ConductorController::updateLocation` | `UL-C7` | `ruta_id=3, lat=8.4300, lon=-82.4300`, mock `updateUbicacion()` retorna `false` | HTTP 500, `success: false`, `"Ocurrió un error interno. Intente nuevamente."` | HTTP 500, `success: false`, `"Ocurrió un error interno. Intente nuevamente."` | Aprobado |
| `CU-11` | `ConductorController::updateLocation` | `UL-C9` | `ruta_id=4, lat=8.4300, lon=-82.4300`, sin camión, mock `PDOStatement::execute()` retorna `false` | HTTP 500, `success: false`, `"Ocurrió un error interno. Intente nuevamente."` | HTTP 500, `success: false`, `"Ocurrió un error interno. Intente nuevamente."` | Aprobado |
| `CU-12` | `ConductorController::updateLocation` | `UL-C5` | `ruta_id=1`, mock `findByRutaId()` lanza `RuntimeException` | HTTP 500, `success: false`, `"Ocurrió un error interno. Intente nuevamente."` | HTTP 500, `success: false`, `"Ocurrió un error interno. Intente nuevamente."` | Aprobado |
| `CU-13` | `ConductorController::updateLocation` | `UL-C8` *(Defecto)* | `ruta_id=-5, lat=8.4300, lon=-82.4300` | Debería rechazar con HTTP 400 (ID de ruta negativo inválido) | HTTP 200, `success: true`, inserta placa `CAM--5` (**HALLAZGO-01**) | Fallo funcional detectado |
| `CU-14` | `DashboardController::getTruckPosition` | `TP-C1` | `session=[]`, `query=['ruta_id' => '1']` | HTTP 401, `success: false`, `"No autorizado..."` | HTTP 401, `success: false`, `"No autorizado..."` | Aprobado |
| `CU-15` | `DashboardController::getTruckPosition` | `TP-C2` | `session=['user_id'=>10]`, `ruta_id` ausente / `""` / `"abc"` / `"0"` / `"2.75"` | HTTP 400, `success: false`, `"El parámetro ruta_id es inválido o no numérico."` | HTTP 400, `success: false`, `"El parámetro ruta_id es inválido o no numérico."` | Aprobado |
| `CU-16` | `DashboardController::getTruckPosition` | `TP-C4` | `session=['user_id'=>10]`, `ruta_id='99'` (no existe registro en BD) | HTTP 200, `success: false`, `"No hay ubicación activa de camión registrada para esta ruta."` | HTTP 200, `success: false`, `"No hay ubicación activa de camión registrada para esta ruta."` | Aprobado |
| `CU-17` | `DashboardController::getTruckPosition` | `TP-C5` | 4 fronteras inválidas en BD: `lat=8.3799`, `lat=8.4801`, `lon=-82.4801`, `lon=-82.3999` | HTTP 200, `success: false`, `"El camión se encuentra fuera de la zona operativa actual."` | HTTP 200, `success: false`, descartadas las 4 fronteras inválidas | Aprobado |
| `CU-18` | `DashboardController::getTruckPosition` | `TP-C6` | 4 fronteras válidas exactas en BD SQLite: `lat=8.3800`, `lat=8.4800`, `lon=-82.4800`, `lon=-82.4000` | HTTP 200, `success: true`, retorna `posicion` con lat, lon y timestamp | HTTP 200, `success: true`, posición retornada en las 4 fronteras | Aprobado |
| `CU-19` | `DashboardController::getTruckPosition` | `TP-C3` | `session=['user_id'=>10]`, `ruta_id='1'`, mock `findByRutaId()` lanza `RuntimeException` | HTTP 500, `success: false`, `"Ocurrió un error interno. Intente nuevamente."` | HTTP 500, `success: false`, `"Ocurrió un error interno. Intente nuevamente."` | Aprobado |
| `CU-20` | `DashboardController::getTruckPosition` | `TP-C4` *(Defecto)* | `session=['user_id'=>10]`, `ruta_id='-3'` | Debería rechazar con HTTP 400 (ID de ruta negativo) | HTTP 200, consulta BD con `-3` y responde sin ubicación (**HALLAZGO-02**) | Fallo funcional detectado |
| `CU-21` | `PaymentController::index` / `pay` | `PY-C4` / `IX-C5` | Dirección `"Barrio Bolívar, david, Chiriquí"` y `"URB. SAN MATEO, DAVID"`, `metodo_pago='yappy'` | Tarifa calculada = **\$10.00**, `procesarPago(..., 10.0, 'pago_yappy')` | `monto = 10.00`, `totalDeuda = 10.00`, `success: true` | Aprobado |
| `CU-22` | `PaymentController::index` / `pay` | `PY-C5` / `IX-C5` | Dirección `"Alto Boquete, Chiriquí"`, `"La Concepción, Bugaba"` y `NULL`, `metodo_pago='yappy'` | Tarifa calculada = **\$15.00**, `procesarPago(..., 15.0, 'pago_yappy')` | `monto = 15.00`, `totalDeuda = 15.00`, `success: true` | Aprobado |
| `CU-23` | `PaymentController::index` / `pay` | `PY-C4` *(Defecto)* | `nombre_referencia="Casa de David"`, `descripcion_direccion="Boquete Centro, Chiriquí"` | Debería cobrar **\$15.00** (ubicación real en Boquete, no en David) | Cobra **\$10.00** porque `LIKE '%david%'` evalúa `nombre_referencia` (**HALLAZGO-03**) | Fallo funcional detectado |
| `CU-24` | `PaymentController::index` | `IX-C5` / `IX-C3` | Usuario con 2 morosas (David \$10 + Boquete \$15), 1 `al_dia` (David \$10) y 1 `inactiva` | `tieneDeuda=true`, `count(morosas)=2`, `totalDeuda=25.00`, inactiva filtrada | `tieneDeuda=true`, `count(morosas)=2`, `totalDeuda=25.00` | Aprobado |
| `CU-25` | `PaymentController::index` | `IX-C4` / `IX-C1` | Suscripción sin `monto_calculado` (`al_dia`) y prueba separada con excepción en BD | Fallback **\$15.00** con `totalDeuda=0.00`; en error retorna mensaje genérico | `monto=15.00`, `totalDeuda=0.00`; en error captura `Throwable` | Aprobado |
| `CU-26` | `PaymentController::pay` | `PY-C1` | `suscripcion_id` en `{null, 0, "", "abc", "1.9"}` | `success: false`, `"ID de suscripción inválido."` | `success: false`, `"ID de suscripción inválido."` | Aprobado |
| `CU-27` | `PaymentController::pay` | `PY-C3` | Usuario `200` intenta pagar suscripción perteneciente al usuario `100` (anti-IDOR) | `success: false`, `"Suscripción no encontrada o no autorizada."` | `success: false`, `"Suscripción no encontrada o no autorizada."` | Aprobado |
| `CU-28` | `PaymentController::pay` | `PY-C7` | `monto_calculado` en `{0, -10.00, "gratis"}` | `success: false`, `"El monto calculado no es un valor numérico válido."` | `success: false`, `"El monto calculado no es un valor numérico válido."` | Aprobado |
| `CU-29` | `PaymentController::pay` | `PY-C6` | Suscripción sin clave `monto_calculado`, `metodo_pago=' ACH '` | Aplica *fallback* **\$15.00** y normaliza a `pago_ach` | `success: true`, `monto=15.00`, `metodo='pago_ach'` | Aprobado |
| `CU-30` | `PaymentController::pay` | `PY-C8` | `metodo_pago` ausente / `"   "` / `"efectivo"` / `"bitcoin"` | `success: false`, `"Debe seleccionar un método de pago válido."` | `success: false`, `"Debe seleccionar un método de pago válido."` | Aprobado |
| `CU-31` | `PaymentController::pay` | `PY-C4` | Métodos permitidos: `"tarjeta"`, `"  YAPPY  "`, `"ach"`, `"PayPal"` | Normaliza a `pago_tarjeta`, `pago_yappy`, `pago_ach`, `pago_paypal` | `success: true` en los 4 métodos normalizados | Aprobado |
| `CU-32` | `PaymentController::pay` | `PY-C9` | Mock `Pago::procesarPago()` lanza `RuntimeException('Deadlock detected')` | `success: false`, `"Ocurrió un error interno. Intente nuevamente."` | `success: false`, `"Ocurrió un error interno. Intente nuevamente."` | Aprobado |
| `CU-33` | `PaymentController::pay` | `PY-C4` *(Defecto)* | Suscripción con `estado_suscripcion='inactiva'` y `estado_pago='al_dia'` | Debería rechazar el pago por suscripción dada de baja o ya cancelada | `success: true`, ejecuta `procesarPago()` por \$10.00 (**HALLAZGO-04**) | Fallo funcional detectado |
| `CU-34` | `PaymentController::pay` | `PY-C3` *(Defecto)* | `suscripcion_id=-7`, `metodo_pago='tarjeta'` | Debería rechazar antes de BD con `"ID de suscripción inválido."` | Evade `FILTER_VALIDATE_INT` y consulta BD retornando `"Suscripción no encontrada..."` (**HALLAZGO-05**) | Fallo funcional detectado |

### Análisis de Resultados y Hallazgos de Calidad

La ejecución automatizada completó **76 casos de prueba y 417 aserciones en 0.023 segundos** sin errores ni advertencias de PHPUnit, logrando cobertura total de las ramas y validación exacta de las 8 fronteras críticas del geo-fencing de David (`8.3799`, `8.3800`, `8.4800`, `8.4801`, `-82.4801`, `-82.4800`, `-82.4000`, `-82.3999`), así como del cálculo tarifario dinámico SQL (**\$10.00** vs **\$15.00**). El análisis de caja blanca expuso además **6 hallazgos reales** que deben priorizarse en el backlog de corrección:

1. **HALLAZGO-01 y HALLAZGO-02 (Validación incompleta de enteros positivos en `ruta_id` — Severidad Media):** Tanto `ConductorController::updateLocation()` (línea 320) como `DashboardController::getTruckPosition()` (línea 142) utilizan `!filter_var($rutaId, FILTER_VALIDATE_INT)` sin especificar `['options' => ['min_range' => 1]]`. En PHP, `filter_var(-5, FILTER_VALIDATE_INT)` retorna `-5` (valor *truthy*), por lo que enteros negativos evaden el HTTP 400; en `updateLocation()` esto provoca incluso el intento de inserción de una placa malformada `'CAM--5'` (en producción fallaría con HTTP 500 por clave foránea `fk` en lugar de HTTP 400).
2. **HALLAZGO-03 (Falso positivo tarifario por nombre de referencia — Severidad Media):** La expresión SQL en `Suscripcion::findByUsuarioId()` y `findByIdAndUsuarioId()` evalúa `LOWER(COALESCE(u.nombre_referencia, '')) LIKE '%david%' OR LOWER(COALESCE(u.descripcion_direccion, '')) LIKE '%david%'`. Si un cliente residente en Boquete o Bugaba registra su ubicación como `"Casa de David"`, obtiene indebidamente la tarifa preferencial de **\$10.00** en lugar de **\$15.00**. Se recomienda evaluar una columna estructurada de distrito/corregimiento o restringir la coincidencia a la ubicación geográfica validada.
3. **HALLAZGO-04 (Cobro permitido sobre suscripciones inactivas o al día — Severidad Alta):** A diferencia de `Suscripcion::findByUsuarioId()`, el método `Suscripcion::findByIdAndUsuarioId()` utilizado en `PaymentController::pay()` no filtra por `estado_suscripcion = 'activa'`, y el controlador tampoco valida que `estado_pago === 'moroso'`. Un envío POST legítimo (o repetido) permite procesar cobros sobre suscripciones dadas de baja o que ya se encuentran al día.
4. **HALLAZGO-05 (`suscripcion_id` negativo en `PaymentController::pay()` — Severidad Baja):** Por el mismo uso de `FILTER_VALIDATE_INT` sin `min_range => 1`, un `suscripcion_id` negativo como `-7` supera la validación de entrada y ejecuta una consulta innecesaria a PostgreSQL antes de fallar por no encontrado.
5. **HALLAZGO-06 (Fallback silencioso ante coordenadas no numéricas y código muerto — Severidad Baja):** En `ConductorController::updateLocation()`, recibir cadenas malformadas (`"latitud": "norte"`) no devuelve HTTP 400 sino que sobrescribe silenciosamente la ubicación con las coordenadas fijas del centro de David; adicionalmente, en `PaymentController::pay()`, la condición `!is_numeric($monto)` es código parcialmente inalcanzable porque `$monto` fue previamente casteado a `(float)`. Finalmente, en `PaymentController::pay()`, una petición `GET` finaliza en blanco en lugar de responder HTTP 405 o redirigir a `payments`.
