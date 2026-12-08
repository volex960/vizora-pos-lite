<?php
/**
 * CSV export for products, sales or movements.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

$what = input( 'what', 'products' );
$what = in_array( $what, array( 'products', 'sales', 'movements' ), true ) ? $what : 'products';

header( 'Content-Type: text/csv; charset=utf-8' );
header( 'Content-Disposition: attachment; filename="vizora-pos-' . $what . '-' . gmdate( 'Y-m-d' ) . '.csv"' );

$out = fopen( 'php://output', 'w' );
fwrite( $out, "\xEF\xBB\xBF" );

if ( 'sales' === $what ) {
	fputcsv( $out, array( 'Receipt', 'Date', 'Subtotal', 'Discount', 'Tax', 'Total', 'Payment' ) );
	foreach ( $pdo->query( 'SELECT * FROM sales ORDER BY created_at DESC' )->fetchAll() as $r ) {
		fputcsv( $out, array( $r['receipt_no'], $r['created_at'], $r['subtotal'], $r['discount'], $r['tax'], $r['total'], $r['method'] ) );
	}
} elseif ( 'movements' === $what ) {
	fputcsv( $out, array( 'Date', 'SKU', 'Product', 'Type', 'Qty', 'Reason', 'Note' ) );
	foreach ( $pdo->query( 'SELECT m.created_at, p.sku, p.name, m.kind, m.qty, m.reason, m.note FROM movements m JOIN products p ON p.id = m.product_id ORDER BY m.created_at DESC' )->fetchAll() as $r ) {
		fputcsv( $out, array( $r['created_at'], $r['sku'], $r['name'], $r['kind'], $r['qty'], $r['reason'], $r['note'] ) );
	}
} else {
	fputcsv( $out, array( 'SKU', 'Product', 'Category', 'Unit', 'Cost', 'Price', 'In stock', 'Reorder level' ) );
	foreach ( $pdo->query( 'SELECT * FROM products ORDER BY name ASC' )->fetchAll() as $r ) {
		fputcsv( $out, array( $r['sku'], $r['name'], $r['category'], $r['unit'], $r['cost'], $r['price'], $r['qty'], $r['reorder'] ) );
	}
}
fclose( $out );
exit;
