<?php
/**
 * OLT Database Migration Script
 * Creates olt_devices and olt_onus tables
 * Run once: php migrate_olt.php or visit in browser
 */

require_once __DIR__ . '/includes/db.php';

$results = [];

try {
    $pdo = getDB();
    
    // Create olt_devices table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS olt_devices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            brand VARCHAR(50) NOT NULL,
            host VARCHAR(100) NOT NULL,
            snmp_community VARCHAR(100) DEFAULT 'public',
            snmp_port INT DEFAULT 161,
            telnet_username VARCHAR(100) DEFAULT '',
            telnet_password VARCHAR(100) DEFAULT '',
            telnet_port INT DEFAULT 23,
            ssh_port INT DEFAULT 22,
            connection_type ENUM('telnet','ssh') DEFAULT 'telnet',
            pon_type ENUM('gpon','epon','gepon') DEFAULT 'gpon',
            total_pon INT DEFAULT 8,
            description TEXT,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $results[] = "✅ Table 'olt_devices' created/verified";

    // Alter table if it already exists but doesn't have pon_type
    try {
        $pdo->exec("ALTER TABLE olt_devices ADD COLUMN pon_type ENUM('gpon','epon','gepon') DEFAULT 'gpon' AFTER connection_type");
        $results[] = "✅ Added 'pon_type' column to 'olt_devices'";
    } catch (PDOException $e) {
        // Ignore if column already exists
    }

    // Create olt_onus table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS olt_onus (
            id INT AUTO_INCREMENT PRIMARY KEY,
            olt_device_id INT NOT NULL,
            pon_port VARCHAR(20) NOT NULL,
            onu_id INT DEFAULT NULL,
            serial_number VARCHAR(50) DEFAULT NULL,
            name VARCHAR(100) DEFAULT '',
            onu_type VARCHAR(50) DEFAULT '',
            customer_id INT DEFAULT NULL,
            vlan INT DEFAULT NULL,
            status VARCHAR(20) DEFAULT 'unknown',
            rx_power DECIMAL(8,2) DEFAULT NULL,
            tx_power DECIMAL(8,2) DEFAULT NULL,
            distance DECIMAL(8,2) DEFAULT NULL,
            last_seen DATETIME DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (olt_device_id) REFERENCES olt_devices(id) ON DELETE CASCADE,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $results[] = "✅ Table 'olt_onus' created/verified";

    // Add index for faster lookups
    try {
        $pdo->exec("CREATE INDEX idx_olt_onus_sn ON olt_onus(serial_number)");
        $results[] = "✅ Index on serial_number created";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false) {
            $results[] = "ℹ️ Index on serial_number already exists";
        }
    }

    try {
        $pdo->exec("CREATE INDEX idx_olt_onus_pon ON olt_onus(olt_device_id, pon_port)");
        $results[] = "✅ Index on olt_device_id+pon_port created";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false) {
            $results[] = "ℹ️ Index on olt_device_id+pon_port already exists";
        }
    }

} catch (PDOException $e) {
    $results[] = "❌ Error: " . $e->getMessage();
}

// Output results
if (php_sapi_name() === 'cli') {
    echo "\n=== OLT Migration ===\n";
    foreach ($results as $r) {
        echo $r . "\n";
    }
    echo "\nDone!\n";
} else {
    echo "<!DOCTYPE html><html><head><title>OLT Migration</title></head><body style='font-family:monospace;padding:20px;background:#1a1a2e;color:#eee;'>";
    echo "<h2>OLT Migration Results</h2>";
    foreach ($results as $r) {
        echo "<p>$r</p>";
    }
    echo "<p><a href='admin/olt-devices.php' style='color:#00f5ff;'>→ Go to OLT Devices</a></p>";
    echo "</body></html>";
}
