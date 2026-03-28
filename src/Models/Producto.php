<?php
// =====================================================
// Modelo: Producto
// Archivo: src/Models/Producto.php
//
// Clase de dominio pura: solo datos y lógica del producto.
// Principio SRP: NO accede a BD directamente.
// El Repository se encarga de hidratar este objeto.
// =====================================================

class Producto {

    /**
     * @param int    $id        Identificador único
     * @param string $nombre    Nombre del producto
     * @param string $descripcion Descripción larga
     * @param float  $precio    Precio en MXN
     * @param int    $stock     Unidades disponibles
     * @param string $imagenUrl URL de la imagen
     * @param int    $categoriaId ID de categoría
     * @param bool   $activo    Si el producto está disponible
     */
    public function __construct(
        public readonly int    $id,
        public readonly string $nombre,
        public readonly string $descripcion,
        public readonly float  $precio,
        public readonly int    $stock,
        public readonly string $imagenUrl,
        public readonly int    $categoriaId = 0,
        public readonly bool   $activo = true
    ) {}

    /**
     * Verifica si hay suficiente stock para la cantidad solicitada.
     *
     * @param int $cantidad Unidades que se quieren comprar
     * @return bool
     */
    public function tieneStock(int $cantidad = 1): bool {
        return $this->activo && $this->stock >= $cantidad;
    }

    /**
     * Precio formateado para mostrar al usuario.
     *
     * @param string $moneda Símbolo de moneda
     * @return string Ej: "$1,299.00 MXN"
     */
    public function precioFormateado(string $moneda = 'MXN'): string {
        return '$' . number_format($this->precio, 2) . ' ' . $moneda;
    }

    /**
     * Serializa el producto a array para respuestas JSON.
     *
     * @return array
     */
    public function toArray(): array {
        return [
            'id'          => $this->id,
            'nombre'      => $this->nombre,
            'descripcion' => $this->descripcion,
            'precio'      => $this->precio,
            'stock'       => $this->stock,
            'imagen_url'  => $this->imagenUrl,
            'categoria_id'=> $this->categoriaId,
            'activo'      => $this->activo,
            'tiene_stock' => $this->tieneStock(),
            'precio_fmt'  => $this->precioFormateado(),
        ];
    }
}
