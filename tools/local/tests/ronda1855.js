// 0.18.55: "Faltan por marcar" y meta diaria: un estado propio (de pasarela) solo cuenta si su nombre dice que el pago
// se aprobó; los fallidos/cancelados/rechazados propios nunca. Etiquetas guardadas para la API rápida.
const { execSync } = require('child_process');
let fails = 0;
const ok = (c, m) => { console.log((c ? 'OK   ' : 'FAIL ') + m); if (!c) fails++; };
const sql = (q) => execSync(`mariadb -uroot --socket=/tmp/claude-0/bk-local/mysql.sock bk -N -e "${q}"`).toString().trim();
const php = (code) => execSync(`php -r '$_SERVER["HTTP_HOST"]="localhost:8899"; require "/tmp/claude-0/bk-local/site/wp-load.php"; ${code}'`).toString().trim();
const cases = { 'wc-tx-aprobada': true, 'wc-tx-rechazada': false, 'wc-tx-fallida': false, 'wc-tx-cancelada': false, 'wc-tx-no-aprobada': false, 'wc-bold-7': true, 'wc-bold-8': false, 'wc-bold-9': false };
const orig = sql("SELECT id, status, date_created_gmt FROM wp_wc_orders WHERE type='shop_order' ORDER BY id DESC LIMIT 8").split('\n').map((l) => l.split('\t'));
const ids = orig.map((r) => Number(r[0]));
const keep = php('echo wp_json_encode(get_option("bk_g_status_labels"));');
php('$l=(array)get_option("bk_g_status_labels",array()); $l["wc-bold-7"]="Transacción Aprobada"; $l["wc-bold-8"]="Transacción Fallida"; update_option("bk_g_status_labels",$l,false);');
const st = Object.keys(cases);
ids.forEach((id, i) => sql(`UPDATE wp_wc_orders SET status='${st[i]}', date_created_gmt=UTC_TIMESTAMP() WHERE id=${id}`));
try {
  const paid = php('echo implode(",", bk_g_paid_statuses());').split(',');
  for (const [s, want] of Object.entries(cases)) ok(paid.includes(s) === want, `${s} ${want ? 'cuenta' : 'no cuenta'}`);
  const base = php('echo implode(",", bk_g_todo_base_ids());').split(',').map(Number);
  const inBase = ids.filter((id, i) => base.includes(id)).map((id) => st[ids.indexOf(id)]);
  ok(JSON.stringify(inBase.sort()) === JSON.stringify(['wc-bold-7', 'wc-tx-aprobada']), `"Faltan por marcar" solo incluye los aprobados (${inBase.join(', ')})`);
  const nf = php('echo count(array_filter(bk_g_todo_base_ids(), function($i){ $o=wc_get_order($i); return in_array($o->get_status(), array("cancelled","failed","refunded","pending"), true); }));');
  ok(nf === '0', 'sin cancelados, fallidos, reembolsados ni pendientes de WooCommerce');
  // La carga completa guarda las etiquetas registradas (wp_loaded) sin borrar las guardadas.
  execSync('curl -s -o /dev/null http://localhost:8899/');
  const lbl = JSON.parse(php('echo wp_json_encode(get_option("bk_g_status_labels"));'));
  ok(lbl['wc-processing'] && lbl['wc-bold-7'] === 'Transacción Aprobada', 'etiquetas guardadas tras una carga completa (y se conservan las de otros plugins)');
} finally {
  orig.forEach(([id, status, date]) => sql(`UPDATE wp_wc_orders SET status='${status}', date_created_gmt='${date}' WHERE id=${id}`));
  php(`update_option("bk_g_status_labels", json_decode(${JSON.stringify(keep)}, true) ?: array(), false);`);
}
console.log(fails ? `\n${fails} FALLOS` : '\nTodo OK'); process.exit(fails ? 1 : 0);
