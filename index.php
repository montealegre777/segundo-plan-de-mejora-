<?php

// INCLUIR CONEXIÓN A LA BASE DE DATOS
require_once 'conexion/config.php';
$db  = new Database();
$pdo = $db->conectar();

$mensaje = "";
$tipo_mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $codigo_persona = trim($_POST['codigo']);
    $destino_id     = trim($_POST['destino']);

    // --------------------------------------------------------
    // VALIDACIÓN: verificar que los campos no estén vacíos
    // --------------------------------------------------------
    if (empty($codigo_persona) || empty($destino_id)) {
        $mensaje = "⚠️ Todos los campos son obligatorios. Por favor complete el formulario.";
        $tipo_mensaje = "danger";
    } else {

        try {
            // ----------------------------------------------------
            // VERIFICAR que la persona existe en la tabla personas
            // ----------------------------------------------------
            // Sentencia preparada: el placeholder :codigo evita inyección SQL
            $sql_persona = "SELECT * FROM personas WHERE codigo = :codigo";

            // Preparar la consulta (el servidor MySQL la compila sin ejecutar aún)
            $stmt_persona = $pdo->prepare($sql_persona);

            // Ejecutar la consulta pasando el valor del parámetro de forma segura
            $stmt_persona->execute([':codigo' => $codigo_persona]);

            // Obtener el resultado (fetch() devuelve false si no hay registros)
            $persona = $stmt_persona->fetch();

            // Verificar si se encontró la persona
            if (!$persona) {
                $mensaje = "❌ El código '$codigo_persona' no está registrado en el sistema.";
                $tipo_mensaje = "danger";
            } else {
                // Obtener los datos de la persona encontrada
                $nombre_persona = $persona['nombre'];
                $saldo_actual   = $persona['saldo'];

                // ------------------------------------------------
                // VERIFICAR que el destino existe y obtener precio
                // ------------------------------------------------
                // Sentencia preparada con placeholder :id
                $sql_destino = "SELECT * FROM destinos WHERE id = :id";
                $stmt_destino = $pdo->prepare($sql_destino);
                $stmt_destino->execute([':id' => $destino_id]);
                $destino = $stmt_destino->fetch();

                if (!$destino) {
                    $mensaje = "❌ El destino seleccionado no es válido.";
                    $tipo_mensaje = "danger";
                } else {
                    $ciudad_destino = $destino['ciudad'];
                    $precio_tiquete = $destino['precio'];

                    // ------------------------------------------------
                    // VERIFICAR que la persona tiene saldo suficiente
                    // ------------------------------------------------
                    if ($saldo_actual < $precio_tiquete) {
                        $mensaje = "❌ Saldo insuficiente. Saldo actual: $" . number_format($saldo_actual, 0, ',', '.') . 
                                   " | Precio tiquete: $" . number_format($precio_tiquete, 0, ',', '.');
                        $tipo_mensaje = "danger";
                    } else {

                        // ------------------------------------------------
                        // CALCULAR FECHA Y HORA ACTUAL
                        // ------------------------------------------------
                        // date() obtiene la fecha y hora actual del servidor
                        $fecha_hora = date('Y-m-d H:i:s');

                        // ------------------------------------------------
                        // CALCULAR NUEVO SALDO (saldo - precio tiquete)
                        // ------------------------------------------------
                        $nuevo_saldo = $saldo_actual - $precio_tiquete;

                        // ------------------------------------------------
                        // INSERTAR LA VENTA EN LA TABLA ventas
                        // Usamos una transacción para garantizar integridad
                        // ------------------------------------------------
                        // Iniciar transacción: asegura que ambas operaciones
                        // (INSERT y UPDATE) se realicen o ninguna
                        $pdo->beginTransaction();

                        // Sentencia preparada para insertar la venta
                        $sql_venta = "INSERT INTO ventas (codigo, destino_id, fecha_hora, valor_pagado)
                                      VALUES (:codigo, :destino, :fecha, :valor)";
                        $stmt_venta = $pdo->prepare($sql_venta);
                        $stmt_venta->execute([
                            ':codigo'  => $codigo_persona,
                            ':destino' => $destino_id,
                            ':fecha'   => $fecha_hora,
                            ':valor'   => $precio_tiquete
                        ]);

                        // ------------------------------------------------
                        // ACTUALIZAR EL SALDO DE LA PERSONA
                        // ------------------------------------------------
                        $sql_update = "UPDATE personas SET saldo = :saldo WHERE codigo = :codigo";
                        $stmt_update = $pdo->prepare($sql_update);
                        $stmt_update->execute([
                            ':saldo'  => $nuevo_saldo,
                            ':codigo' => $codigo_persona
                        ]);

                        // Confirmar la transacción (hacer permanentes los cambios)
                        $pdo->commit();

                        // Mostrar mensaje de éxito con los detalles
                        $mensaje = " ¡Tiquete vendido exitosamente!<br>" .
                                   "<strong>Pasajero:</strong> $nombre_persona<br>" .
                                   "<strong>Destino:</strong> $ciudad_destino<br>" .
                                   "<strong>Valor:</strong> $" . number_format($precio_tiquete, 0, ',', '.') . "<br>" .
                                   "<strong>Fecha/Hora:</strong> $fecha_hora<br>" .
                                   "<strong>Saldo restante:</strong> $" . number_format($nuevo_saldo, 0, ',', '.');
                        $tipo_mensaje = "success";
                    }
                }
            }
        } catch (PDOException $e) {
            // Si ocurre algún error en las consultas, revertir la transacción
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $mensaje = "❌ Error al procesar la venta: " . $e->getMessage();
            $tipo_mensaje = "danger";
        }
    }
}

// ============================================================
// 3. CONSULTAR LAS ÚLTIMAS 20 VENTAS DEL DÍA
// ============================================================
// Obtener la fecha actual en formato Y-m-d para filtrar ventas de hoy
$fecha_hoy = date('Y-m-d');

// Consulta SQL con placeholders para evitar inyección
// Se unen las tablas ventas, personas y destinos para mostrar datos legibles
$sql_ventas = "SELECT ventas.fecha_hora, ventas.valor_pagado, personas.nombre, destinos.ciudad
               FROM ventas
               INNER JOIN personas ON ventas.codigo = personas.codigo
               INNER JOIN destinos ON ventas.destino_id = destinos.id
               WHERE DATE(ventas.fecha_hora) = :fecha
               ORDER BY ventas.fecha_hora DESC
               LIMIT 20";

// Preparar y ejecutar la consulta
$stmt_ventas = $pdo->prepare($sql_ventas);
$stmt_ventas->execute([':fecha' => $fecha_hoy]);

// Obtener todas las ventas en un array
$ventas = $stmt_ventas->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Venta de Tiquetes - Aerolínea Colombia</title>

    <!-- Bootstrap 5 CSS desde CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style/style.css">
    <link href="style/bootstrap-5-1/css/bootstrap.min.css" rel="stylesheet">



</head>

<body>

    <div class="overlay">
        <div class="container-fluid">

            <!-- ENCABEZADO DE LA PÁGINA -->
            <div class="text-center mb-4">
                <h1 class="titulo-principal">AeroColombia Express</h1>
                <p class="text-white fs-5">Sistema de Venta de Tiquetes en Taquilla</p>
            </div>

            <div class="row">

                <!-- COLUMNA IZQUIERDA: FORMULARIO DE COMPRA (8 columnas) -->
                <div class="col-lg-8 mb-4">
                    <div class="card card-custom">
                        <div class="card-header-custom">
                            🎫 REGISTRAR NUEVA VENTA DE TIQUETE
                        </div>
                        <div class="card-body p-4">

                            <!-- Mostrar mensaje de éxito o error si existe -->
                            <?php if ($mensaje != ""): ?>
                            <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show"
                                role="alert">
                                <?php echo $mensaje; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php endif; ?>

                            <!-- Formulario de compra de tiquete -->
                            <form method="POST" action="index.php">

                                <!-- Campo: Código de la persona -->
                                <div class="mb-3">
                                    <label for="codigo" class="form-label fw-bold">
                                        Código de la Persona (10 dígitos alfanuméricos):
                                    </label>
                                    <input type="text" class="form-control form-control-lg" id="codigo" name="codigo"
                                        maxlength="10" placeholder="Ejemplo: ABC1234567"
                                        value="<?php echo isset($_POST['codigo']) ? htmlspecialchars($_POST['codigo']) : ''; ?>"
                                        required>
                                    <div class="form-text">Ingrese el código único de 10 caracteres del pasajero.</div>
                                </div>

                                <!-- Campo: Destino (lista desplegable desde la BD) -->
                                <div class="mb-3">
                                    <label for="destino" class="form-label fw-bold">
                                        🌎 Ciudad Destino:
                                    </label>
                                    <select class="form-select form-select-lg" id="destino" name="destino" required>
                                        <option value="">-- Seleccione un destino --</option>
                                        <?php
                                    // Consulta para obtener todos los destinos disponibles
                                    $sql_lista = "SELECT id, ciudad, precio FROM destinos ORDER BY ciudad ASC";
                                    $stmt_lista = $pdo->query($sql_lista);  // query() para consultas sin parámetros
                                    
                                    // Recorrer cada destino y crear una opción en el select
                                    while ($fila = $stmt_lista->fetch()) {
                                        $precio_fmt = number_format($fila['precio'], 0, ',', '.');
                                        $seleccionado = (isset($_POST['destino']) && $_POST['destino'] == $fila['id']) ? 'selected' : '';
                                        // htmlspecialchars() evita inyección XSS al mostrar datos en HTML
                                        echo "<option value='" . htmlspecialchars($fila['id']) . "' $seleccionado>" . 
                                             htmlspecialchars($fila['ciudad']) . " - $" . $precio_fmt . "</option>";
                                    }
                                    ?>
                                    </select>
                                    <div class="form-text">Seleccione la ciudad destino de Colombia.</div>
                                </div>

                                <!-- Botón para enviar el formulario -->
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        💳 COMPRAR TIQUETE
                                    </button>
                                </div>

                            </form>
                        </div>
                    </div>
                </div>

                <!-- COLUMNA DERECHA: TABLA DE ÚLTIMAS 20 VENTAS DEL DÍA (4 columnas) -->
                <div class="col-lg-4 mb-4">
                    <div class="card card-custom">
                        <div class="card-header-custom">
                            📊 Últimas 20 Ventas del Día
                            <br><small><?php echo date('d/m/Y'); ?></small>
                        </div>
                        <div class="card-body p-2">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover tabla-ventas mb-0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Pasajero</th>
                                            <th>Destino</th>
                                            <th>Valor</th>
                                            <th>Hora</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                    // Verificar si hay ventas registradas hoy
                                    if (count($ventas) == 0) {
                                        echo "<tr><td colspan='5' class='text-center text-muted'>No hay ventas registradas hoy</td></tr>";
                                    } else {
                                        $contador = 1;
                                        // Recorrer cada venta y mostrarla en la tabla
                                        foreach ($ventas as $venta) {
                                            // Extraer solo la hora de la fecha completa
                                            $hora = substr($venta['fecha_hora'], 11, 5);
                                            $valor_fmt = number_format($venta['valor_pagado'], 0, ',', '.');
                                            
                                            echo "<tr>";
                                            echo "<td>" . $contador . "</td>";
                                            // htmlspecialchars() previene inyección XSS al mostrar datos del usuario
                                            echo "<td><small>" . htmlspecialchars($venta['nombre']) . "</small></td>";
                                            echo "<td><small>" . htmlspecialchars($venta['ciudad']) . "</small></td>";
                                            echo "<td><strong>$" . $valor_fmt . "</strong></td>";
                                            echo "<td><small>" . $hora . "</small></td>";
                                            echo "</tr>";
                                            
                                            $contador++;
                                        }
                                    }
                                    ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Tarjeta informativa con códigos de ejemplo -->
                    <div class="card card-custom mt-3">
                        <div class="card-header-custom" style="background: linear-gradient(135deg, #198754, #146c43);">
                            📋 Códigos de Prueba
                        </div>
                        <div class="card-body">
                            <p class="mb-2"><strong>Usuarios registrados:</strong></p>
                            <ul class="list-unstyled small">
                                <li>• ABC1234567 - Juan Pérez</li>
                                <li>• DEF2345678 - María García</li>
                                <li>• GHI3456789 - Carlos Martínez</li>
                                <li>• JKL4567890 - Ana Sánchez</li>
                                <li>• MNO5678901 - Luis Hernández</li>
                                <li>• PQR6789012 - Laura Ramírez</li>
                                <li>• STU7890123 - Pedro Gómez</li>
                                <li>• VWX8901234 - Sofía Morales</li>
                                <li>• YZA9012345 - Diego Torres</li>
                                <li>• BCD0123456 - Valentina Cruz </li>
                            </ul>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Pie de página -->
            <div class="text-center text-white mt-3">
                <p class="small">AeroColombia Express &copy; <?php echo date('Y'); ?> - Angel Andres Montealegre Santana
                </p>
            </div>

        </div>
    </div>

    <!-- Bootstrap 5 JS desde CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>

<?php
// ============================================================
// 4. CERRAR LA CONEXIÓN A LA BASE DE DATOS
// ============================================================
// En PDO, cerrar la conexión se hace asignando null al objeto
$pdo = null;
?>