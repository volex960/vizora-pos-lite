<?php
/**
 * Configuration. Edit these lines before going live.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

const VIZORA_APP_NAME   = 'VIZORA POS';
const VIZORA_STORE_NAME = 'Demo Store';
const VIZORA_CURRENCY   = '$';
const VIZORA_TAX_RATE   = 0.08; // 8 percent. Set 0 for no tax.
const VIZORA_DB_PATH    = __DIR__ . '/data/pos.sqlite';
const VIZORA_SEED_DEMO  = false; // true = load sample products and a demo login for trying it out. Keep false for a real shop.
