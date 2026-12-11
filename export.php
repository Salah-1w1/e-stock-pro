<?php
declare(strict_types=1);

require_once __DIR__ . '/config/init.php';
exigerConnexion();

// IMPORTANT : ma-kaynch ay output HTML 9bel les headers dyal CSV
try {
    $manager = new StockManager();
    $manager->exporterStockCSV('inventaire_' . date('Y-m-d') . '.csv');
} catch (PDOException $e) {
    error_log('Erreur export CSV : ' . $e->getMessage());
    http_response_code(500);
    exit('Erreur lors de la génération du fichier CSV.');
}

exit;
