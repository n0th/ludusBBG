# WooCommerce Pendiente de Recoger

Plugin ligero para WooCommerce que cambia automáticamente el estado de los pedidos con **Recogida local** a **Pendiente de recoger** en cuanto se completan. El estado se marca como pagado para mantener los flujos de trabajo y estadísticas de pedidos.

## Instalación
1. Copia la carpeta `woocommerce-pickup-pending` dentro del directorio `wp-content/plugins/` de tu sitio.
2. Activa el plugin desde el panel de administración de WordPress.

## Funcionamiento
- Registra el estado personalizado **Pendiente de recoger** y lo agrega junto al estado **Procesando** en los listados de pedidos.
- Considera el estado como pagado (`wc_get_is_paid_statuses`), por lo que los informes y acciones que dependen de pagos seguirán funcionando.
- Cuando un pedido pagado utiliza el método de envío **Recogida local** (`local_pickup`), al completar el pago se coloca en **Pendiente de recoger**.
- Si un pedido con recogida local no requiere pago (total 0), se mueve igualmente a **Pendiente de recoger** justo después de finalizar la compra.
- Compatible con HPOS (WooCommerce Custom Order Tables) declarándose automáticamente durante la carga del plugin.

## Personalización
Si utilizas un método de recogida local con un ID diferente, actualiza la función `wc_pickup_pending_is_local_pickup` en `woocommerce-pickup-pending.php` para incluirlo.
