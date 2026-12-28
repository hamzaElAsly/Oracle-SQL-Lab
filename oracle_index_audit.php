<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db = Illuminate\Support\Facades\DB::connection('oracle');
$queries = [
    'indexes' => "SELECT i.index_name, i.index_type, i.uniqueness, i.status, c.column_name, c.column_position FROM user_indexes i LEFT JOIN user_ind_columns c ON c.index_name = i.index_name AND c.table_name = i.table_name WHERE i.table_name = 'COMMANDES' ORDER BY i.index_name, c.column_position",
    'stats' => "SELECT table_name, num_rows, blocks, last_analyzed FROM user_tab_statistics WHERE table_name = 'COMMANDES'",
    'columns' => "SELECT column_name, num_distinct, num_nulls, density, histogram, num_buckets, last_analyzed FROM user_tab_col_statistics WHERE table_name = 'COMMANDES' AND column_name IN ('ID_CLIENT','ID_PRODUIT','DATE_COMMANDE','STATUT')",
    'status' => 'SELECT statut, COUNT(*) n FROM commandes GROUP BY statut ORDER BY n DESC',
];
foreach ($queries as $name => $sql) echo $name.': '.json_encode($db->select($sql), JSON_UNESCAPED_UNICODE).PHP_EOL;
