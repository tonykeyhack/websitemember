// ============================================================
// Integrasi Lisensi RLBX + HWID untuk Aplikasi C# (.NET)
// ============================================================
// Cara pakai:
// 1. Tambahkan referensi: System.Management (untuk baca hardware),
//    dan System.Net.Http (untuk panggil API).
// 2. Panggil LicenseChecker.Verify(hdsnInput) saat aplikasi start.
// 3. Kalau hasilnya false, JANGAN jalankan fitur utama aplikasi.
//
// PENTING: Ganti ApiUrl dan ApiKey di bawah sesuai punya Anda.
// ApiKey HARUS SAMA PERSIS dengan LICENSE_API_KEY di config.php Anda.
// ============================================================

using System;
using System.Management;
using System.Security.Cryptography;
using System.Text;
using System.Net.Http;
using System.Collections.Generic;
using System.Threading.Tasks;

public static class LicenseChecker
{
    // Ganti sesuai domain hosting Anda
    private const string ApiUrl = "https://duniaroblox.web.id/verify_license.php";

    // Harus sama persis dengan LICENSE_API_KEY di config.php
    private const string ApiKey = "12345678tonyramadhani";

    /// <summary>
    /// Membaca UUID sistem (Win32_ComputerSystemProduct.UUID) dan
    /// menghasilkan HWID (hash MD5, 32 karakter hex lowercase).
    /// Ini PERSIS metode yang sama dengan script "Get-HWID.bat" yang
    /// diberikan ke customer, supaya HWID yang diisi admin di panel
    /// selalu sama dengan HWID yang dihitung aplikasi ini saat runtime.
    /// Kode ini TIDAK BERUBAH selama hardware/motherboard tidak diganti.
    /// </summary>
    public static string GetHardwareId()
    {
        string uuid = GetWmiProperty("Win32_ComputerSystemProduct", "UUID");

        using (var md5 = MD5.Create())
        {
            byte[] hash = md5.ComputeHash(Encoding.UTF8.GetBytes(uuid));
            var sb = new StringBuilder();
            foreach (byte b in hash) sb.Append(b.ToString("x2"));
            return sb.ToString().ToLowerInvariant();
        }
    }

    private static string GetWmiProperty(string wmiClass, string property)
    {
        try
        {
            using (var searcher = new ManagementObjectSearcher($"SELECT {property} FROM {wmiClass}"))
            {
                foreach (ManagementObject obj in searcher.Get())
                {
                    var val = obj[property]?.ToString();
                    if (!string.IsNullOrWhiteSpace(val)) return val.Trim();
                }
            }
        }
        catch { /* Kalau gagal baca (jarang terjadi), lanjut pakai fallback kosong */ }
        return "UNKNOWN";
    }

    /// <summary>
    /// Hasil verifikasi lisensi dari server.
    /// </summary>
    public class LicenseResult
    {
        public bool IsValid;
        public string Status;   // valid, invalid, expired, nonaktif, hwid_mismatch, error
        public string Message;
        public string Nama;
        public string Expired;
        public int SisaHari;
    }

    /// <summary>
    /// Panggil ini setiap kali aplikasi start (dan idealnya berkala, misal tiap 1 jam,
    /// supaya kalau member di-nonaktifkan admin, aplikasi langsung berhenti juga).
    /// </summary>
    public static async Task<LicenseResult> Verify(string hdsnInput)
    {
        string hwid = GetHardwareId();

        using (var http = new HttpClient())
        {
            var form = new Dictionary<string, string>
            {
                { "api_key", ApiKey },
                { "hdsn", hdsnInput.Trim() },
                { "hwid", hwid }
            };

            try
            {
                var response = await http.PostAsync(ApiUrl, new FormUrlEncodedContent(form));
                string json = await response.Content.ReadAsStringAsync();

                // Parsing manual sederhana tanpa dependency tambahan.
                // Untuk produksi, disarankan pakai Newtonsoft.Json / System.Text.Json.
                var result = new LicenseResult
                {
                    Status = ExtractJsonValue(json, "status"),
                    Message = ExtractJsonValue(json, "message"),
                    Nama = ExtractJsonValue(json, "nama"),
                    Expired = ExtractJsonValue(json, "expired"),
                };
                int.TryParse(ExtractJsonValue(json, "sisa_hari"), out result.SisaHari);
                result.IsValid = result.Status == "valid";
                return result;
            }
            catch (Exception ex)
            {
                return new LicenseResult
                {
                    IsValid = false,
                    Status = "error",
                    Message = "Tidak bisa terhubung ke server lisensi: " + ex.Message
                };
            }
        }
    }

    private static string ExtractJsonValue(string json, string key)
    {
        // Parser sederhana untuk JSON flat seperti response verify_license.php
        var idx = json.IndexOf($"\"{key}\"");
        if (idx < 0) return "";
        idx = json.IndexOf(':', idx) + 1;
        while (idx < json.Length && (json[idx] == ' ')) idx++;
        if (idx >= json.Length) return "";

        if (json[idx] == '"')
        {
            int end = json.IndexOf('"', idx + 1);
            return json.Substring(idx + 1, end - idx - 1).Replace("\\/", "/");
        }
        else
        {
            int end = idx;
            while (end < json.Length && json[end] != ',' && json[end] != '}') end++;
            return json.Substring(idx, end - idx).Trim();
        }
    }
}

// ============================================================
// CONTOH 1: Aplikasi Console
// ============================================================
/*
static async Task Main()
{
    Console.Write("Masukkan Kode Member (RLBX): ");
    string hdsn = Console.ReadLine();

    var result = await LicenseChecker.Verify(hdsn);

    if (!result.IsValid)
    {
        Console.WriteLine("Lisensi tidak valid: " + result.Message);
        Environment.Exit(1); // hentikan aplikasi
    }

    Console.WriteLine($"Selamat datang, {result.Nama}! Sisa masa aktif: {result.SisaHari} hari.");
    // lanjut jalankan aplikasi seperti biasa...
}
*/

// ============================================================
// CONTOH 2: Aplikasi WinForms — cek saat start + cek ulang tiap 1 jam
// ============================================================
/*
public partial class Form1 : Form
{
    private string _kodeMember; // hasil input customer, simpan setelah pertama kali valid
    private System.Windows.Forms.Timer _recheckTimer;

    private async void Form1_Load(object sender, EventArgs e)
    {
        // Kalau kode member sudah pernah disimpan (misal di file config lokal / registry),
        // baca dari situ. Kalau belum, tampilkan dialog input dulu.
        _kodeMember = LoadSavedKodeMember(); // implementasi Anda sendiri

        if (string.IsNullOrWhiteSpace(_kodeMember))
        {
            _kodeMember = Microsoft.VisualBasic.Interaction.InputBox(
                "Masukkan Kode Member (RLBX):", "Aktivasi Lisensi", "");
        }

        var result = await LicenseChecker.Verify(_kodeMember);

        if (!result.IsValid)
        {
            MessageBox.Show("Lisensi tidak valid: " + result.Message, "Aktivasi Gagal",
                MessageBoxButtons.OK, MessageBoxIcon.Error);
            Application.Exit();
            return;
        }

        SaveKodeMember(_kodeMember); // simpan supaya tidak perlu input ulang tiap buka app
        Text = $"Aplikasi Saya — {result.Nama} (sisa {result.SisaHari} hari)";

        // Cek ulang tiap 1 jam supaya kalau admin nonaktifkan/reset HWID member ini,
        // aplikasi otomatis berhenti tanpa perlu di-restart dulu.
        _recheckTimer = new System.Windows.Forms.Timer { Interval = 60 * 60 * 1000 };
        _recheckTimer.Tick += async (s, ev) =>
        {
            var recheck = await LicenseChecker.Verify(_kodeMember);
            if (!recheck.IsValid)
            {
                MessageBox.Show("Sesi lisensi berakhir: " + recheck.Message, "Lisensi Tidak Valid",
                    MessageBoxButtons.OK, MessageBoxIcon.Warning);
                Application.Exit();
            }
        };
        _recheckTimer.Start();
    }
}
*/
