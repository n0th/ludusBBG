<?php
/**
 * Plugin Name: WooCommerce Pendiente de Recoger
 * Description: Cambia el estado de los pedidos con recogida local a "Pendiente de recoger" en lugar de "Procesando" y lo mantiene como pagado.
 * Author: LudusBBG
 * Version: 1.0.0
 * License: MIT
 * Text Domain: wc-pickup-pending
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Comprueba si el pedido utiliza recogida local.
 */
function wc_pickup_pending_is_local_pickup(WC_Order $order): bool
{
    foreach ($order->get_shipping_methods() as $shipping_item) {
        $method_id = $shipping_item->get_method_id();
        if ($method_id === 'local_pickup' || strpos($method_id, 'local_pickup:') === 0) {
            return true;
        }
    }

    return false;
}

/**
 * Declara compatibilidad con HPOS (WooCommerce Custom Order Tables).
 */
function wc_pickup_pending_declare_hpos_compatibility(): void
{
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
}
add_action('before_woocommerce_init', 'wc_pickup_pending_declare_hpos_compatibility');

/**
 * Registra el nuevo estado "Pendiente de recoger".
 */
function wc_pickup_pending_register_status(): void
{
    register_post_status(
        'wc-pickup-pending',
        [
            'label' => _x('Pendiente de recoger', 'Order status', 'wc-pickup-pending'),
            'public' => true,
            'exclude_from_search' => false,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            /* translators: %s: Número de pedidos */
            'label_count' => _n_noop('Pendiente de recoger <span class="count">(%s)</span>', 'Pendiente de recoger <span class="count">(%s)</span>', 'wc-pickup-pending'),
        ]
    );
}
add_action('init', 'wc_pickup_pending_register_status');

/**
 * Añade el estado a la lista de estados disponibles en WooCommerce.
 */
function wc_pickup_pending_add_order_status(array $order_statuses): array
{
    $new_statuses = [];
    foreach ($order_statuses as $status => $label) {
        $new_statuses[$status] = $label;

        // Insertamos el nuevo estado justo después de "processing" para mantener el orden lógico.
        if ('wc-processing' === $status) {
            $new_statuses['wc-pickup-pending'] = _x('Pendiente de recoger', 'Order status', 'wc-pickup-pending');
        }
    }

    return $new_statuses;
}
add_filter('wc_order_statuses', 'wc_pickup_pending_add_order_status');

/**
 * Marca el estado como pagado para que se comporte igual que "procesando".
 */
function wc_pickup_pending_mark_paid_statuses(array $paid_statuses): array
{
    $paid_statuses[] = 'pickup-pending';

    return $paid_statuses;
}
add_filter('wc_order_is_paid_statuses', 'wc_pickup_pending_mark_paid_statuses');

/**
 * Cambia el estado al completar el pago cuando se trata de recogida local.
 */
function wc_pickup_pending_payment_status(string $status, int $order_id, WC_Order $order): string
{
    if (wc_pickup_pending_is_local_pickup($order)) {
        return 'pickup-pending';
    }

    return $status;
}
add_filter('woocommerce_payment_complete_order_status', 'wc_pickup_pending_payment_status', 10, 3);

/**
 * Cambia pedidos sin pago (total 0) a "pendiente de recoger" si son recogida local.
 */
function wc_pickup_pending_order_processed(int $order_id): void
{
    $order = wc_get_order($order_id);
    if (!$order instanceof WC_Order) {
        return;
    }

    if ($order->get_total() <= 0 && wc_pickup_pending_is_local_pickup($order)) {
        $order->update_status('pickup-pending');
    }
}
add_action('woocommerce_checkout_order_processed', 'wc_pickup_pending_order_processed', 20);
