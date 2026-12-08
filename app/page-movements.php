<?php
/**
 * Movement history with filters.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

$from = input( 'from' );
$to   = input( 'to' );
$kind = input( 'kind' );
$pid  = input_int( 'product' );

$sql  = 'SELECT m.*, p.name, p.sku FROM movements m JOIN products p ON p.id = m.product_id WHERE 1 = 1';
$args = array();
if ( '' !== $from ) {
	$sql   .= ' AND date( m.created_at ) >= date( ? )';
	$args[] = $from;
}
if ( '' !== $to ) {
	$sql   .= ' AND date( m.created_at ) <= date( ? )';
	$args[] = $to;
}
if ( in_array( $kind, array( 'in', 'out' ), true ) ) {
	$sql   .= ' AND m.kind = ?';
	$args[] = $kind;
}
if ( $pid > 0 ) {
	$sql   .= ' AND m.product_id = ?';
	$args[] = $pid;
}
$stmt = $pdo->prepare( $sql . ' ORDER BY m.created_at DESC, m.id DESC LIMIT 200' );
$stmt->execute( $args );
$rows     = $stmt->fetchAll();
$products = $pdo->query( 'SELECT id, name FROM products ORDER BY name ASC' )->fetchAll();

view_head( 'Stock moves', $user, 'movements' );
?>
<div class="page-head">
	<div><h1>Movement log</h1><p class="muted">Latest 200 movements, filtered by date, type or product.</p></div>
	<div class="actions">
		<a class="btn ghost" href="index.php?r=export&amp;what=movements">Export CSV</a>
		<a class="btn" href="index.php?r=movement">New movement</a>
	</div>
</div>
<form class="filters" method="get" action="index.php">
	<input type="hidden" name="r" value="movements">
	<label class="inline">From <input type="date" name="from" value="<?php echo e( $from ); ?>"></label>
	<label class="inline">To <input type="date" name="to" value="<?php echo e( $to ); ?>"></label>
	<select name="kind">
		<option value="">All types</option>
		<option value="in" <?php echo 'in' === $kind ? 'selected' : ''; ?>>In</option>
		<option value="out" <?php echo 'out' === $kind ? 'selected' : ''; ?>>Out</option>
	</select>
	<select name="product">
		<option value="">All products</option>
		<?php foreach ( $products as $p ) : ?>
		<option value="<?php echo (int) $p['id']; ?>" <?php echo $pid === (int) $p['id'] ? 'selected' : ''; ?>><?php echo e( $p['name'] ); ?></option>
		<?php endforeach; ?>
	</select>
	<button type="submit">Filter</button>
	<a class="reset" href="index.php?r=movements">Clear</a>
</form>
<table>
	<thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Qty</th><th>Reason</th><th>Note</th></tr></thead>
	<tbody>
	<?php if ( ! $rows ) : ?><tr><td colspan="6" class="muted">No movements match.</td></tr><?php endif; ?>
	<?php foreach ( $rows as $m ) : ?>
		<tr>
			<td class="mono"><?php echo e( substr( $m['created_at'], 0, 16 ) ); ?></td>
			<td><?php echo e( $m['name'] ); ?> <span class="mono muted"><?php echo e( $m['sku'] ); ?></span></td>
			<td><span class="tag <?php echo 'in' === $m['kind'] ? 'in' : 'out'; ?>"><?php echo 'in' === $m['kind'] ? 'In' : 'Out'; ?></span></td>
			<td class="num"><?php echo (int) $m['qty']; ?></td>
			<td><?php echo e( $m['reason'] ); ?></td>
			<td class="muted"><?php echo e( $m['note'] ); ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<?php
view_foot();
