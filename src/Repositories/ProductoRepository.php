<?php
// =====================================================
// Patrón Repository: Abstracción del acceso a datos
// Archivo: src/Repositories/ProductoRepository.php
//
// La lógica de negocio NO conoce SQL directamente.
// Permite cambiar MySQL por otro motor sin tocar
// CheckoutService ni ningún otro servicio.
// =====================================================

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/Producto.php';

class ProductoRepository {

    /**
     * Obtiene todos los productos activos con filtros opcionales.
     *
     * @param string|null $busqueda   Texto para buscar en nombre/descripción
     * @param int|null    $categoriaId Filtrar por categoría
     * @return Producto[]
     */
    public function findAll(?string $busqueda = null, ?int $categoriaId = null): array {
        $sql    = 'SELECT * FROM productos WHERE activo = 1';
        $params = [];

        // Búsqueda por texto con LIKE (sanitizado vía prepared statement)
        if ($busqueda !== null && $busqueda !== '') {
            $sql   .= ' AND (nombre LIKE ? OR descripcion LIKE ?)';
            $term   = '%' . addcslashes($busqueda, '%_') . '%';
            $params = array_merge($params, [$term, $term]);
        }

        if ($categoriaId !== null) {
            $sql     .= ' AND categoria_id = ?';
            $params[] = $categoriaId;
        }

        $sql .= ' ORDER BY nombre ASC';

        $stmt = getDB()->prepare($sql);
        $stmt->execute($params);

        return array_map([$this, 'hydrate'], $stmt->fetchAll());
    }

    /**
     * Busca un producto por ID.
     *
     * @param int $id
     * @return Producto|null null si no existe o está inactivo
     */
    public function findById(int $id): ?Producto {
        $stmt = getDB()->prepare(
            'SELECT * FROM productos WHERE id = ? AND activo = 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    /**
     * Reduce el stock del producto en la cantidad indicada.
     * La query con "AND stock >= ?" garantiza que nunca quede
     * stock negativo (condición de carrera protegida).
     *
     * @param int $id       ID del producto
     * @param int $cantidad Unidades a descontar
     * @return bool false si no había suficiente stock
     */
    public function decrementStock(int $id, int $cantidad): bool {
        $stmt = getDB()->prepare(
            'UPDATE productos SET stock = stock - ?
             WHERE id = ? AND stock >= ?'
        );
        $stmt->execute([$cantidad, $id, $cantidad]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Convierte una fila de BD en un objeto Producto (hidratación).
     *
     * @param array $row Fila de la tabla productos
     * @return Producto
     */
    private function hydrate(array $row): Producto {
        return new Producto(
            id:          (int)$row['id'],
            nombre:      $row['nombre'],
            descripcion: $row['descripcion'] ?? '',
            precio:      (float)$row['precio'],
            stock:       (int)$row['stock'],
            imagenUrl:   $row['imagen_url'] ?? '',
            categoriaId: (int)($row['categoria_id'] ?? 0),
            activo:      (bool)$row['activo'],
        );
    }
}
