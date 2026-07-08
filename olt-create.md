# Panduan Integrasi dan Pembuatan Fitur OLT Baru

Dokumen ini menjelaskan struktur kode, alur kerja, dan cara menambahkan/mengembangkan fitur agar sistem billing mendukung berbagai merk (vendor) OLT yang terintegrasi di project ini.

Sistem integrasi OLT terbagi menjadi dua bagian utama:

1. **Monitoring & Status (via SNMP)** di kelas/file [oltService.js](file:///d:/BACKUP WEBSITE/my project/Billing-FTTH/services/oltService.js).
2. **Provisioning / Otorisasi & Konfigurasi (via SSH/Telnet)** di kelas [ONUProvisionService](file:///d:/BACKUP WEBSITE/my project/Billing-FTTH/services/onuProvisionService.js) dalam file [onuProvisionService.js](file:///d:/BACKUP WEBSITE/my project/Billing-FTTH/services/onuProvisionService.js).

---

## Bagian 1: Monitoring & Status via SNMP (`oltService.js`)

Fitur monitoring membaca data status ONU secara _real-time_ langsung dari OLT menggunakan protokol SNMP (`net-snmp`).

### 1. Struktur `BRAND_PROFILES`

Setiap vendor OLT memiliki pemetaan OID (Object Identifier) masing-masing yang disimpan dalam variabel [BRAND_PROFILES](file:///d:/BACKUP WEBSITE/my project/Billing-FTTH/services/oltService.js#L35).

Jika Anda ingin menambahkan merk baru atau memperbarui OID yang sudah ada, edit bagian ini di [oltService.js](file:///d:/BACKUP WEBSITE/my project/Billing-FTTH/services/oltService.js):

```javascript
const BRAND_PROFILES = {
  nama_merek_kecil: [
    {
      name: "PROFIL_NAMA_OLT",
      status_table: "OID_UNTUK_STATUS_ONU",
      name_table: "OID_UNTUK_NAMA_ONU",
      sn_table: "OID_UNTUK_SERIAL_NUMBER",
      tx_power_table: "OID_UNTUK_TX_POWER_ONU",
      rx_power_table: "OID_UNTUK_RX_POWER_ONU",
      probe_oid: "OID_UTAMA_UNTUK_CEK_KONEKSI",
      distance_table: "OID_UNTUK_JARAK_ONU", // Opsional
      distance_tenths_meter: true / false, // true jika nilai OID dalam unit 0.1 meter
    },
  ],
  // ... profil yang sudah ada (zte, huawei, vsol, cdata, hioso, hsgq, bdcom)
};
```

### 2. Nilai Status Online (`ONLINE_VALUES`)

Setiap merek OLT mengembalikan nilai status _integer_ yang berbeda untuk status **Online**. Konfigurasikan nilainya pada `ONLINE_VALUES` di [oltService.js](file:///d:/BACKUP WEBSITE/my project/Billing-FTTH/services/oltService.js#L179):

```javascript
const ONLINE_VALUES = {
  hioso: [1, 3, 4],
  zte: [1, 3, "working", "online"],
  huawei: [5, 1, "active", "online"], // 5: operation
  // Tambahkan merk baru di sini
};
```

### 3. Konversi Optical Power (Rx/Tx)

Nilai power optik yang dibaca dari SNMP sering kali berupa integer yang perlu dikalikan dengan faktor skala (misalnya `0.01` atau `0.1`) agar menjadi nilai dBm yang valid. Modifikasi bagian pembacaan nilai rx/tx di dalam fungsi pengolah data di [oltService.js](file:///d:/BACKUP WEBSITE/my project/Billing-FTTH/services/oltService.js) untuk menyesuaikan rumus pembagian desimal.

---

## Bagian 2: Provisioning & Otorisasi via SSH (`onuProvisionService.js`)

Proses otorisasi ONU baru dilakukan secara interaktif dengan mengirim perintah CLI (Command Line Interface) melalui SSH.

### 1. Alur Koneksi & Eksekusi Perintah

Metode `executeCommands` pada [ONUProvisionService](file:///d:/BACKUP WEBSITE/my project/Billing-FTTH/services/onuProvisionService.js#L31) bertugas membuat interactive shell session:

- Menunggu prompt OLT (`#`, `>`, atau prompt khusus).
- Mengirimkan command secara sekuensial setelah prompt terdeteksi.

### 2. Langkah Menambahkan Vendor Baru ke Provisioning

Untuk menambahkan dukungan provisioning merek baru (misalnya `merekbaru`), ikuti langkah berikut:

#### Langkah A: Buat Method Deteksi Unconfigured ONU

Buat fungsi untuk mengambil ONU yang belum terdaftar (Unauth/Unconfigured).

```javascript
async merekbaruGetUnconfiguredONUs(oltConfig, pon) {
  let conn;
  try {
    conn = await this.connectSSH(oltConfig);
    const commands = [
      'enable',
      `show gpon onu uncfg gpon-olt_${pon}` // Sesuaikan command CLI merk tersebut
    ];
    const output = await this.executeCommands(conn, commands);
    conn.end();
    return this.parseMerekbaruUnconfiguredONUs(output, pon);
  } catch (error) {
    if (conn) conn.end();
    throw error;
  }
}
```

#### Langkah B: Buat Method Parse Output CLI

Buat parser untuk mengekstrak Serial Number (SN), tipe ONU, dan Port dari log teks keluaran CLI OLT tersebut:

```javascript
parseMerekbaruUnconfiguredONUs(output, pon) {
  const onus = [];
  const lines = output.split('\n');
  for (const line of lines) {
    // Gunakan Regex untuk mencocokkan format teks CLI OLT
    const match = line.match(/...regex.../);
    if (match) {
      onus.push({
        pon,
        onuId: match[1],
        sn: match[2],
        model: match[3] || 'Unknown',
        vendor: 'MerekBaru'
      });
    }
  }
  return onus;
}
```

#### Langkah C: Buat Method Provisioning

Buat urutan perintah SSH untuk mendaftarkan ONU baru ke port PON tertentu dengan parameter VLAN, PPPoE/Bridge, Wi-Fi SSID, dsb.

```javascript
async merekbaruProvisionONU(oltConfig, params) {
  let conn;
  try {
    conn = await this.connectSSH(oltConfig);
    const { pon, onuId, sn, name, vlan } = params;

    const cmds = [
      'enable',
      'configure terminal',
      `interface gpon-olt_${pon}`,
      `onu ${onuId} type ${params.onuType} sn ${sn}`,
      `onu ${onuId} name ${name}`,
      `exit`,
      // Tambahkan konfigurasi VLAN, WAN IP, PPPoE/Bridge sesuai CLI OLT
      'write'
    ];

    await this.executeCommands(conn, cmds);
    conn.end();
    return { success: true, message: 'ONU provisioned successfully' };
  } catch (error) {
    if (conn) conn.end();
    throw error;
  }
}
```

#### Langkah D: Daftarkan ke Controller / Main Switcher

Di dalam file [onuProvisionService.js](file:///d:/BACKUP WEBSITE/my project/Billing-FTTH/services/onuProvisionService.js), pastikan Anda mendaftarkan method baru tersebut ke pemanggil utama:

- Di fungsi pengetesan detail / pencarian ONU unconfigured.
- Di fungsi aksi registrasi ONU.

---

## Bagian 3: Integrasi dengan Antarmuka Frontend (EJS Views)

Agar pilihan OLT baru muncul di halaman admin/teknisi, Anda harus mendaftarkannya pada file tampilan EJS:

### 1. Form Manajemen / Tambah OLT

Buka file [views/admin/olts.ejs](file:///d:/BACKUP WEBSITE/my project/Billing-FTTH/views/admin/olts.ejs). Di bagian pilihan dropdown merek OLT (`<select name="brand">`), tambahkan opsi baru:

```html
<select name="brand" class="fs">
  <option value="zte">ZTE</option>
  <option value="huawei">Huawei</option>
  <!-- Tambahkan di sini -->
  <option value="merekbaru">Merek Baru</option>
</select>
```

### 2. Form Registrasi & Otorisasi ONU

Buka file [views/admin/onu_provision.ejs](file:///d:/BACKUP WEBSITE/my project/Billing-FTTH/views/admin/onu_provision.ejs).

- Daftarkan vendor pada dropdown `<select class="fs" name="vendor" id="oltVendor">`.
- Sesuaikan JavaScript frontend (`toggleVendorFields()`) jika vendor baru membutuhkan field input khusus (seperti Frame, Slot, atau parameter profil WAN tertentu yang berbeda dengan ZTE/Huawei).

---

## Tips Pengujian & Debugging

1. **SNMP Walk:** Gunakan tool pihak ketiga seperti `snmpwalk` untuk memastikan OID yang didaftarkan pada `BRAND_PROFILES` mengembalikan tipe data yang tepat (OctetString, Integer, dll.) sebelum dimasukkan ke dalam kode NodeJS.
2. **Log Command SSH:** Periksa logs di file `logs/combined.log` atau `logs/error.log` untuk melihat output teks dari interactive shell OLT guna melacak kesalahan sintaks perintah CLI.
3. **Regex Validator:** Gunakan tools online regex (seperti regex101) saat membuat parser keluaran teks CLI dari `show` command agar parsing data SN dan ONU ID akurat.
