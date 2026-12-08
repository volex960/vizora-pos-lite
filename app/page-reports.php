<?php
/**
 * Reports: sales by day, top products, payment methods, profit, stock value.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

$days = max( 1, min( 90, input_int( 'days', 14 ) ) );
$since = gmdate( 'Y-m-d', strtotime( '-' . ( $days - 1 ) . ' days' ) );

$q = $pdo->prepare( 'SELECT date( created_at ) AS d, COUNT(*) AS orders, SUM( total ) AS revenue FROM sales WHERE date( created_at ) >= ? GROUP BY d ORDER BY d DESC' );
$q->execute( array( $since ) );
$byDay = $q->fetchAll();

$q = $pdo->prepare( 'SELECT i.name, i.sku, SUM( i.qty ) AS units, SUM( i.qty * i.price ) AS revenue, SUM( i.qty * ( i.price - i.cost ) ) AS profit FROM sale_items i JOIN sales s ON s.id = i.sale_id WHERE date( s.created_at ) >= ? GROUP BY i.product_id ORDER BY revenue DESC LIMIT 10' );
$q->execute( array( $since ) );
$top = $q->fetchAll();

$q = $pdo->prepare( 'SELECT method, COUNT(*) AS orders, SUM( total ) AS revenue FROM sales WHERE date( created_at ) >= ? GROUP BY method' );
$q->execute( array( $since ) );
$byMethod = $q->fetchAll();

$q = $pdo->prepare( 'SELECT COALESCE( SUM( i.qty * ( i.price - i.cost ) ), 0 ) FROM sale_items i JOIN sales s ON s.id = i.sale_id WHERE date( s.created_at ) >= ?' );
$q->execute( array( $since ) );
$profit = (float) $q->fetchColumn();

$revenue = 0.0;
$orders  = 0;
foreach ( $byDay as $d ) {
	$revenue += (float) $d['revenue'];
	$orders  += (int) $d['orders'];
}
$stock = $pdo->query( 'SELECT COALESCE(SUM(qty * cost),0) AS cost_value, COALESCE(SUM(qty * price),0) AS sale_value FROM products' )->fetch();
$low   = $pdo->query( 'SELECT * FROM products WHERE qty <= reorder ORDER BY ( reorder - qty ) DESC' )->fetchAll();

view_head( 'Reports', $user, 'reports' );
?>
<div class="page-head">
	<div><h1>Reports</h1><p class="muted">Sales, profit and stock for the last <?php echo (int) $days; ?> days.</p></div>
	<form class="filters tight" method="get" action="index.php">
		<input type="hidden" name="r" value="reports">
		<select name="days" data-auto="1">
			<?php foreach ( array( 7, 14, 30, 90 ) as $n ) : ?>
			<option value="<?php echo $n; ?>" <?php echo $n === $days ? 'selected' : ''; ?>>Last <?php echo $n; ?> days</option>
			<?php endforeach; ?>
		</select>
		<noscript><button type="submit">Show</button></noscript>
	</form>
</div>
<div class="cards">
	<div class="card"><span>Revenue (with tax)</span><b><?php echo e( money( $revenue ) ); ?></b></div>
	<div class="card"><span>Orders</span><b><?php echo $orders; ?></b></div>
	<div class="card"><span>Gross profit (before tax)</span><b><?php echo e( money( $profit ) ); ?></b></div>
	<div class="card"><span>Stock value at cost</span><b><?php echo e( money( (float) $stock['cost_value'] ) ); ?></b></div>
</div>

<section class="block">
	<h2>Sales by day</h2>
	<table>
		<thead><tr><th>Date</th><th>Orders</th><th>Revenue</th></tr></thead>
		<tbody>
		<?php foreach ( $byDay as $d ) : ?>
			<tr><td class="mono"><?php echo e( $d['d'] ); ?></td><td class="num"><?php echo (int) $d['orders']; ?></td><td class="num"><?php echo e( money( (float) $d['revenue'] ) ); ?></td></tr>
		<?php endforeach; ?>
		<?php if ( ! $byDay ) : ?><tr><td colspan="3" class="muted">No sales in this period.</td></tr><?php endif; ?>
		</tbody>
	</table>
</section>

<section class="block">
	<h2>Best sellers</h2>
	<table>
		<thead><tr><th>Product</th><th>Units</th><th>Revenue</th><th>Profit</th></tr></thead>
		<tbody>
		<?php foreach ( $top as $t ) : ?>
			<tr><td><?php echo e( $t['name'] ); ?> <span class="mono muted"><?php echo e( $t['sku'] ); ?></span></td><td class="num"><?php echo (int) $t['units']; ?></td><td class="num"><?php echo e( money( (float) $t['revenue'] ) ); ?></td><td class="num"><?php echo e( money( (float) $t['profit'] ) ); ?></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</section>

<section class="block">
	<h2>Payment methods</h2>
	<table>
		<thead><tr><th>Method</th><th>Orders</th><th>Revenue</th></tr></thead>
		<tbody>
		<?php foreach ( $byMethod as $m ) : ?>
			<tr><td><?php echo 'card' === $m['method'] ? 'Card' : 'Cash'; ?></td><td class="num"><?php echo (int) $m['orders']; ?></td><td class="num"><?php echo e( money( (float) $m['revenue'] ) ); ?></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</section>

<section class="block">
	<h2>Needs reordering</h2>
	<?php if ( ! $low ) : ?><p class="muted">Nothing is below its reorder level.</p><?php else : ?>
	<table>
		<thead><tr><th>SKU</th><th>Product</th><th>In stock</th><th>Reorder level</th><th>Suggested order</th></tr></thead>
		<tbody>
		<?php foreach ( $low as $p ) : ?>
			<tr><td class="mono"><?php echo e( $p['sku'] ); ?></td><td><?php echo e( $p['name'] ); ?></td><td class="num warn"><?php echo (int) $p['qty']; ?></td><td class="num"><?php echo (int) $p['reorder']; ?></td><td class="num"><?php echo max( 0, (int) $p['reorder'] * 2 - (int) $p['qty'] ); ?></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</section>
<?php
view_foot();
