<?php
if (!defined('WPINC')) {
    die;
}
?>
<section class="sp-card">
    <div class="sp-card-head">
        <h2 class="sp-card-title"><?php echo esc_html__('Cardano Orders', 'sargapay'); ?></h2>
        <p class="sp-card-desc"><?php echo esc_html__('Recent WooCommerce orders placed with SargaPay (up to 200 most recent).', 'sargapay'); ?></p>
    </div>

    <div class="sp-table-toolbar">
        <input
            type="search"
            class="sp-input"
            style="max-width: 300px;"
            x-model="orderSearch"
            placeholder="<?php echo esc_attr__('Search by order ID or address…', 'sargapay'); ?>"
        />
        <select class="sp-select" style="max-width: 190px;" x-model="orderStatusFilter">
            <option value="all"><?php echo esc_html__('All Statuses', 'sargapay'); ?></option>
            <option value="completed"><?php echo esc_html__('Completed', 'sargapay'); ?></option>
            <option value="on-hold"><?php echo esc_html__('On Hold', 'sargapay'); ?></option>
            <option value="cancelled"><?php echo esc_html__('Cancelled', 'sargapay'); ?></option>
            <option value="failed"><?php echo esc_html__('Failed', 'sargapay'); ?></option>
        </select>
    </div>

    <div class="sp-table-wrap">
        <table class="sp-table">
            <thead>
                <tr>
                    <th><?php echo esc_html__('Order', 'sargapay'); ?></th>
                    <th><?php echo esc_html__('Date', 'sargapay'); ?></th>
                    <th><?php echo esc_html__('Status', 'sargapay'); ?></th>
                    <th><?php echo esc_html__('Total (ADA)', 'sargapay'); ?></th>
                    <th><?php echo esc_html__('Rate', 'sargapay'); ?></th>
                    <th><?php echo esc_html__('Payment Address', 'sargapay'); ?></th>
                </tr>
            </thead>
            <tbody>
                <template x-if="filteredOrders.length === 0">
                    <tr>
                        <td colspan="6" class="sp-table-empty">
                            <?php echo esc_html__('No matching Cardano orders found.', 'sargapay'); ?>
                        </td>
                    </tr>
                </template>
                <template x-for="order in filteredOrders" :key="order.id">
                    <tr>
                        <td>
                            <a :href="`${siteUrl}/wp-admin/post.php?post=${order.id}&action=edit`" style="font-weight:600;color:var(--sp-accent);text-decoration:none;" x-text="'#' + order.id"></a>
                        </td>
                        <td x-text="order.date"></td>
                        <td>
                            <span class="sp-pill" :class="statusPillClass(order.status)" x-text="order.status"></span>
                        </td>
                        <td style="font-weight:600;" x-text="order.total + ' ₳'"></td>
                        <td x-text="order.price + ' ' + order.currency"></td>
                        <td>
                            <code style="font-size:12px;" :title="order.addr" x-text="truncateAddr(order.addr)"></code>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</section>
