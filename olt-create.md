# Panduan Integrasi dan Pembuatan Fitur OLT Baru (PHP Version)

Dokumen ini menjelaskan struktur kode, alur kerja, dan cara menambahkan/mengembangkan fitur agar sistem billing mendukung berbagai merk (vendor) OLT yang terintegrasi di project PHP ini. Kami menargetkan dukungan penuh untuk berbagai merk seperti **ZTE, Huawei, Hioso, V-Sol, C-Data, HSGQ, dan BDCOM**.

Sistem integrasi OLT terbagi menjadi dua bagian utama:

1. **Monitoring & Status (via SNMP)**: Logika untuk mengambil data status ONU secara *real-time* via SNMP (menggunakan fungsi bawaan PHP `snmp2_get`/`snmp2_walk` atau library pihak ketiga).
2. **Provisioning / Otorisasi & Konfigurasi (via SSH/Telnet)**: Logika untuk melakukan push konfigurasi dan otorisasi ONU baru secara interaktif (menggunakan library SSH untuk PHP, seperti **phpseclib**).

---

## Bagian 1: Monitoring & Status via SNMP (`OltService.php`)

Fitur monitoring membaca data status ONU secara _real-time_ langsung dari OLT menggunakan protokol SNMP.

### 1. Struktur `BRAND_PROFILES`

Setiap vendor OLT memiliki pemetaan OID (Object Identifier) masing-masing. Buatlah kelas servis PHP untuk menyimpan profil tiap OLT, contohnya di dalam `OltService.php`.

Jika Anda ingin menambahkan merk baru atau memperbarui OID yang sudah ada, edit bagian konfigurasinya:

```php
<?php

class OltService {
    // Array konfigurasi profil setiap brand OLT
    const BRAND_PROFILES = [
        'hioso' => [
            [
                'name' => 'Hioso OLT',
                'status_table' => '1.3.6.1.4.1.3320.101.10.1.1.26', // Contoh OID status
                'name_table' => '1.3.6.1.4.1.3320.101.10.1.1.79', // Contoh OID nama ONU
                'sn_table' => '1.3.6.1.4.1.3320.101.10.1.1.3', // Contoh OID Mac/SN
                'tx_power_table' => '1.3.6.1.4.1.3320.101.10.5.1.6', 
                'rx_power_table' => '1.3.6.1.4.1.3320.101.10.5.1.5',
                'probe_oid' => '1.3.6.1.2.1.1.5.0', // Sysname, cek koneksi OLT
            ]
        ],
        'zte' => [
            [
                'name' => 'ZTE C320/C300',
                // Masukkan OID khusus untuk ZTE (contoh format .1.3.6.1.4.1.3902.x)
            ]
        ],
        'huawei' => [
            [
                'name' => 'Huawei MA5608T/MA5800',
                // Masukkan OID khusus untuk Huawei (contoh format .1.3.6.1.4.1.2011.x)
            ]
        ],
        // Tambahkan profil merk lainnya (vsol, cdata, hsgq, bdcom) di sini...
    ];
}
```

### 2. Nilai Status Online (`ONLINE_VALUES`)

Setiap merek OLT mengembalikan nilai status _integer_ yang berbeda untuk status **Online**. Konfigurasikan nilainya dalam class/array PHP Anda:

```php
    const ONLINE_VALUES = [
        'hioso' => [1, 3, 4],
        'zte' => [3, 4, 'working', 'online'],
        'huawei' => [1, 5, 'active', 'online'], // Biasanya 5 artinya operation
        // Tambahkan merk baru di sini
    ];
```

### 3. Konversi Optical Power (Rx/Tx)

Nilai power optik yang dibaca dari SNMP sering kali berupa *integer* yang perlu dikalikan dengan faktor skala (misalnya `0.01` atau `0.1`) agar menjadi nilai dBm yang valid. Modifikasi bagian pembacaan nilai Rx/Tx di dalam fungsi parser PHP Anda untuk menyesuaikan rumus desimal sesuai mereknya.

---

## Bagian 2: Provisioning & Otorisasi via SSH (`OnuProvisionService.php`)

Proses otorisasi ONU baru dilakukan secara interaktif dengan mengirim perintah CLI (Command Line Interface) melalui SSH. Kita merekomendasikan library **phpseclib** (`composer require phpseclib/phpseclib`) untuk melakukan koneksi SSH interaktif.

### 1. Alur Koneksi & Eksekusi Perintah

Gunakan fungsi koneksi SSH interaktif di PHP yang:
- Menginisiasi shell (`$ssh->read()`).
- Menunggu *prompt* dari OLT (misal: `#`, `>`, atau nama OLT `OLT(config)#`).
- Mengirim perintah dengan `$ssh->write("perintah\n")`.

### 2. Langkah Menambahkan Vendor Baru (Contoh: Hioso/ZTE) ke Provisioning

Buat kelas atau metode yang menangani logic per vendor.

#### Langkah A: Buat Method Deteksi Unconfigured ONU

Buat fungsi PHP untuk mengambil ONU yang belum terdaftar (Unauth/Unconfigured).

```php
    public function hiosoGetUnconfiguredONUs($oltConfig, $pon) {
        try {
            $ssh = $this->connectSSH($oltConfig);
            // Eksekusi terminal CLI sesuai dengan merk Hioso
            $ssh->write("enable\n");
            $ssh->read('/#|>/');
            $ssh->write("show mac unconfig\n"); // contoh command untuk Hioso
            $output = $this->readUntilPrompt($ssh);
            
            $ssh->disconnect();
            
            return $this->parseHiosoUnconfiguredONUs($output, $pon);
        } catch (Exception $e) {
            throw $e;
        }
    }
```

#### Langkah B: Buat Method Parse Output CLI

Buat parser untuk mengekstrak Serial Number (SN) / MAC Address, tipe ONU, dan Port dari log teks keluaran CLI menggunakan regex `preg_match` di PHP:

```php
    private function parseHiosoUnconfiguredONUs($output, $pon) {
        $onus = [];
        $lines = explode("\n", $output);
        
        foreach ($lines as $line) {
            // Gunakan Regex untuk mencocokkan format teks CLI Hioso
            if (preg_match('/(EPON[0-9\/]+)\s+([0-9a-fA-F\.\-]+)/', $line, $match)) {
                $onus[] = [
                    'pon' => $pon,
                    'port_info' => $match[1],
                    'mac' => $match[2],
                    'vendor' => 'Hioso'
                ];
            }
        }
        return $onus;
    }
```

#### Langkah C: Buat Method Provisioning

Buat urutan perintah SSH untuk mendaftarkan ONU baru ke port PON tertentu dengan parameter VLAN, Profile Line, dan Name.

```php
    public function zteProvisionONU($oltConfig, $params) {
        try {
            $ssh = $this->connectSSH($oltConfig);
            
            // Konfigurasi CLI khusus ZTE
            $cmds = [
                "enable",
                "configure terminal",
                "interface gpon-olt_{$params['pon']}",
                "onu {$params['onuId']} type {$params['onuType']} sn {$params['sn']}",
                "exit",
                "interface gpon-onu_{$params['pon']}:{$params['onuId']}",
                "name {$params['name']}",
                "tcont 1 name internet profile UP-1G",
                "gemport 1 name internet tcont 1",
                "exit",
                // Tambahkan config VLAN ...
                "write"
            ];

            foreach ($cmds as $cmd) {
                $ssh->write($cmd . "\n");
                $this->readUntilPrompt($ssh);
            }
            
            $ssh->disconnect();
            return ['success' => true, 'message' => 'ONU ZTE provisioned successfully'];
        } catch (Exception $e) {
            throw $e;
        }
    }
```

#### Langkah D: Implementasi Controller (Main Switcher)

Pada controller PHP Anda (misal yang menangani POST request tambah ONU), pastikan menggunakan *Switch-Case* atau *Factory Pattern* berdasarkan nama vendor OLT.

```php
    $vendor = strtolower($_POST['vendor']);
    switch ($vendor) {
        case 'hioso':
            $result = $provisionService->hiosoProvisionONU($oltConfig, $params);
            break;
        case 'zte':
            $result = $provisionService->zteProvisionONU($oltConfig, $params);
            break;
        case 'huawei':
            $result = $provisionService->huaweiProvisionONU($oltConfig, $params);
            break;
        // Dan seterusnya untuk vsol, cdata, dll
        default:
            throw new Exception("Vendor OLT tidak didukung");
    }
```

---

## Bagian 3: Integrasi dengan Antarmuka Frontend (PHP / HTML)

Agar pilihan OLT baru muncul di halaman admin, daftarkan vendor pada halaman views PHP. 

Misalnya pada file `admin/hioso.php` atau file form OLT utama (`admin/olt-form.php`):

```html
<div class="form-group">
    <label for="oltVendor">Merk OLT</label>
    <select name="vendor" id="oltVendor" class="form-control" onchange="toggleVendorFields()">
        <option value="zte">ZTE</option>
        <option value="huawei">Huawei</option>
        <option value="hioso">Hioso</option>
        <option value="vsol">V-Sol</option>
        <option value="cdata">C-Data</option>
        <option value="hsgq">HSGQ</option>
        <option value="bdcom">BDCOM</option>
    </select>
</div>

<!-- Opsi khusus per vendor bisa di-toggle lewat JS (toggleVendorFields) -->
<div id="zteFields" style="display: none;">
    <!-- Field tambahan khusus ZTE seperti Rak/Frame/Slot -->
</div>
```

---

## Tips Pengujian & Debugging (Lingkungan PHP)

1. **SNMP Walk:** Gunakan script PHP tes kecil dengan `snmp2_walk()` untuk memastikan OID per brand mengembalikan data dengan tipe yang tepat (STRING, INTEGER, Hex-STRING) sebelum diintegrasikan ke *logic* utama.
2. **Log Command SSH interaktif:** Buat mekanisme logging (misal `file_put_contents('logs/ssh-olt.log', $output, FILE_APPEND);`) untuk memantau dialog (input command dan output CLI OLT) agar mudah melakukan *troubleshooting* Regex.
3. **Regex Evaluator:** Karena tiap merk CLI teksnya beda, selalu test regex PHP `preg_match_all()` secara terpisah pada teks sample CLI sebelum menerapkannya di aplikasi.
