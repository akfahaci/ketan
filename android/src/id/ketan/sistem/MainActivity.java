package id.ketan.sistem;

import android.Manifest;
import android.app.Activity;
import android.app.DownloadManager;
import android.content.ActivityNotFoundException;
import android.content.ClipData;
import android.content.ContentValues;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.graphics.Bitmap;
import android.graphics.Color;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.Environment;
import android.provider.MediaStore;
import android.text.InputType;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.webkit.CookieManager;
import android.webkit.DownloadListener;
import android.webkit.GeolocationPermissions;
import android.webkit.URLUtil;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.EditText;
import android.widget.FrameLayout;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.ScrollView;
import android.widget.TextView;
import android.widget.Toast;

/** Membuka sistem KETAN di server, dengan layar sendiri untuk alamat server dan keadaan tanpa sinyal. */
public class MainActivity extends Activity {
    private static final int MINTA_LOKASI = 1;
    private static final int PILIH_FOTO = 2;
    private SharedPreferences simpanan;
    private FrameLayout akar;
    private WebView web;
    private ProgressBar kemajuan;
    private View layar;
    private String dasar;
    private boolean galat;
    private String asalLokasi;
    private GeolocationPermissions.Callback jawabLokasi;
    private ValueCallback<Uri[]> jawabFoto;
    private Uri fotoKamera;

    @Override
    protected void onCreate(Bundle b) {
        super.onCreate(b);
        simpanan = getSharedPreferences("ketan", MODE_PRIVATE);
        akar = new FrameLayout(this);
        setContentView(akar);
        siapkanWeb();
        kemajuan = new ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal);
        akar.addView(kemajuan, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(4), Gravity.TOP));
        kemajuan.setVisibility(View.GONE);

        dasar = simpanan.getString("alamat", Alamat.rapikan(getString(R.string.alamat_awal)));
        if (dasar == null) layarAlamat(null);
        else if (b == null || web.restoreState(b) == null) web.loadUrl(dasar + "/");
    }

    private void siapkanWeb() {
        web = new WebView(this);
        akar.addView(web);
        WebSettings s = web.getSettings();
        s.setJavaScriptEnabled(true);
        s.setDomStorageEnabled(true);
        s.setAllowFileAccess(false);
        s.setAllowContentAccess(false);
        s.setUserAgentString(s.getUserAgentString() + " KETAN-Android/1.1");

        web.setWebViewClient(new WebViewClient() {
            @Override
            @SuppressWarnings("deprecation")
            public boolean shouldOverrideUrlLoading(WebView v, String url) {
                if (Alamat.milik(dasar, url)) return false;
                // Telepon, peta, dan situs lain dibuka di aplikasinya masing-masing.
                if (url.startsWith("https://") || url.startsWith("tel:")) buka(new Intent(url.startsWith("tel:") ? Intent.ACTION_DIAL : Intent.ACTION_VIEW, Uri.parse(url)));
                return true;
            }

            @Override
            public void onPageStarted(WebView v, String url, Bitmap ikon) {
                galat = false;
            }

            @Override
            public void onPageFinished(WebView v, String url) {
                if (!galat && layar != null && dasar != null) tutupLayar();
            }

            @Override
            public void onReceivedError(WebView v, WebResourceRequest r, WebResourceError e) {
                if (!r.isForMainFrame()) return;
                galat = true;
                layarGalat();
            }
        });
        web.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onProgressChanged(WebView v, int persen) {
                kemajuan.setProgress(persen);
                kemajuan.setVisibility(persen < 100 ? View.VISIBLE : View.GONE);
            }

            @Override
            public boolean onShowFileChooser(WebView v, ValueCallback<Uri[]> jawab, FileChooserParams p) {
                if (jawabFoto != null) jawabFoto.onReceiveValue(null);
                jawabFoto = jawab;
                pilihFoto();
                return true;
            }

            @Override
            public void onGeolocationPermissionsShowPrompt(String asal, GeolocationPermissions.Callback jawab) {
                if (!Alamat.milik(dasar, asal)) {
                    jawab.invoke(asal, false, false);
                } else if (checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED) {
                    jawab.invoke(asal, true, false);
                } else {
                    asalLokasi = asal;
                    jawabLokasi = jawab;
                    requestPermissions(new String[] {Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION}, MINTA_LOKASI);
                }
            }
        });
        web.setDownloadListener(new DownloadListener() {
            @Override
            public void onDownloadStart(String url, String agen, String sifat, String jenis, long besar) {
                if (Alamat.milik(dasar, url)) unduh(url, agen, sifat, jenis);
            }
        });
    }

    @Override
    public void onRequestPermissionsResult(int kode, String[] izin, int[] hasil) {
        if (kode != MINTA_LOKASI || jawabLokasi == null) return;
        boolean boleh = false;
        for (int h : hasil) boleh |= h == PackageManager.PERMISSION_GRANTED;
        jawabLokasi.invoke(asalLokasi, boleh, false);
        jawabLokasi = null;
    }

    private void pilihFoto() {
        Intent galeri = new Intent(Intent.ACTION_GET_CONTENT).setType("image/*").addCategory(Intent.CATEGORY_OPENABLE).putExtra(Intent.EXTRA_ALLOW_MULTIPLE, true);
        Intent pilih = Intent.createChooser(galeri, "Pilih foto");
        fotoKamera = null;
        // Sejak Android 10 kamera bisa menyimpan ke galeri tanpa izin tambahan. Di bawahnya hanya ada pilihan galeri.
        if (Build.VERSION.SDK_INT >= 29) {
            try {
                ContentValues c = new ContentValues();
                c.put(MediaStore.Images.Media.DISPLAY_NAME, "ketan-" + System.currentTimeMillis() + ".jpg");
                c.put(MediaStore.Images.Media.MIME_TYPE, "image/jpeg");
                fotoKamera = getContentResolver().insert(MediaStore.Images.Media.EXTERNAL_CONTENT_URI, c);
            } catch (RuntimeException e) {
                fotoKamera = null;
            }
            if (fotoKamera != null) {
                Intent kamera = new Intent(MediaStore.ACTION_IMAGE_CAPTURE).putExtra(MediaStore.EXTRA_OUTPUT, fotoKamera).addFlags(Intent.FLAG_GRANT_WRITE_URI_PERMISSION | Intent.FLAG_GRANT_READ_URI_PERMISSION);
                kamera.setClipData(ClipData.newRawUri("", fotoKamera));
                pilih.putExtra(Intent.EXTRA_INITIAL_INTENTS, new Intent[] {kamera});
            }
        }
        try {
            startActivityForResult(pilih, PILIH_FOTO);
        } catch (ActivityNotFoundException e) {
            selesaiFoto(null);
        }
    }

    @Override
    protected void onActivityResult(int kode, int hasil, Intent data) {
        super.onActivityResult(kode, hasil, data);
        if (kode != PILIH_FOTO) return;
        Uri[] foto = null;
        if (hasil == RESULT_OK) {
            if (data != null && data.getClipData() != null && data.getClipData().getItemCount() > 0) {
                foto = new Uri[data.getClipData().getItemCount()];
                for (int i = 0; i < foto.length; i++) foto[i] = data.getClipData().getItemAt(i).getUri();
            } else if (data != null && data.getData() != null) {
                foto = new Uri[] {data.getData()};
            } else if (fotoKamera != null) {
                foto = new Uri[] {fotoKamera};
            }
        }
        selesaiFoto(foto);
    }

    private void selesaiFoto(Uri[] foto) {
        // Tempat foto kamera yang tidak jadi dipakai dibersihkan dari galeri.
        if (fotoKamera != null && (foto == null || !fotoKamera.equals(foto[0]))) getContentResolver().delete(fotoKamera, null, null);
        fotoKamera = null;
        if (jawabFoto != null) jawabFoto.onReceiveValue(foto);
        jawabFoto = null;
    }

    private void unduh(String url, String agen, String sifat, String jenis) {
        String nama = URLUtil.guessFileName(url, sifat, jenis);
        DownloadManager.Request r = new DownloadManager.Request(Uri.parse(url));
        String kuki = CookieManager.getInstance().getCookie(url);
        if (kuki != null) r.addRequestHeader("Cookie", kuki);
        r.addRequestHeader("User-Agent", agen);
        r.setTitle(nama);
        r.setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED);
        // Sebelum Android 10, folder Download bersama butuh izin tambahan, jadi dipakai folder aplikasi.
        if (Build.VERSION.SDK_INT >= 29) r.setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, nama);
        else r.setDestinationInExternalFilesDir(this, Environment.DIRECTORY_DOWNLOADS, nama);
        ((DownloadManager) getSystemService(DOWNLOAD_SERVICE)).enqueue(r);
        Toast.makeText(this, "Mengunduh " + nama + ". Lihat hasilnya di notifikasi.", Toast.LENGTH_LONG).show();
    }

    private void buka(Intent i) {
        try {
            startActivity(i);
        } catch (ActivityNotFoundException e) {
            Toast.makeText(this, "Tidak ada aplikasi untuk membukanya.", Toast.LENGTH_SHORT).show();
        }
    }

    /** Layar pertama: menanyakan alamat server. */
    private void layarAlamat(String isi) {
        final EditText alamat = new EditText(this);
        alamat.setSingleLine();
        alamat.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_URI);
        alamat.setHint("contoh: ketan.desa.id");
        alamat.setContentDescription("Alamat server KETAN");
        if (isi != null) alamat.setText(isi);
        final TextView salah = teks("", 14, 0xffb3261e);
        LinearLayout k = kolom("Sambungkan ke KETAN", "Isi alamat situs KETAN yang diberikan admin Anda.");
        k.addView(alamat, lebar());
        k.addView(salah, lebar());
        k.addView(tombol("Sambungkan", new View.OnClickListener() {
            @Override
            public void onClick(View v) {
                String a = Alamat.rapikan(alamat.getText().toString());
                if (a == null) {
                    salah.setText("Alamat belum benar. Contoh: ketan.desa.id");
                    return;
                }
                dasar = a;
                simpanan.edit().putString("alamat", a).apply();
                salah.setText("Menyambungkan...");
                web.clearHistory();
                web.loadUrl(a + "/");
            }
        }), lebar());
        tampilkan(k);
    }

    private void layarGalat() {
        LinearLayout k = kolom("Belum tersambung", "Periksa sinyal atau paket data, lalu coba lagi.\n\nAlamat server: " + dasar);
        k.addView(tombol("Coba lagi", new View.OnClickListener() {
            @Override
            public void onClick(View v) {
                // Memuat ulang alamat terakhir, bukan mengirim ulang isian formulir.
                String url = web.getUrl();
                web.loadUrl(url != null && Alamat.milik(dasar, url) ? url : dasar + "/");
            }
        }), lebar());
        k.addView(tombol("Ubah alamat server", new View.OnClickListener() {
            @Override
            public void onClick(View v) {
                layarAlamat(dasar);
            }
        }), lebar());
        tampilkan(k);
    }

    private void tampilkan(View isi) {
        if (layar != null) akar.removeView(layar);
        ScrollView g = new ScrollView(this);
        g.setFillViewport(true);
        g.setBackgroundColor(Color.WHITE);
        g.addView(isi);
        layar = g;
        web.setVisibility(View.INVISIBLE);
        akar.addView(g, 1);
    }

    private void tutupLayar() {
        akar.removeView(layar);
        layar = null;
        web.setVisibility(View.VISIBLE);
    }

    private LinearLayout kolom(String judul, String isi) {
        LinearLayout k = new LinearLayout(this);
        k.setOrientation(LinearLayout.VERTICAL);
        k.setGravity(Gravity.CENTER_VERTICAL);
        k.setPadding(dp(24), dp(24), dp(24), dp(24));
        k.addView(teks(judul, 24, getColor(R.color.ketan)), lebar());
        k.addView(teks(isi, 16, 0xff4a3d4e), lebar());
        return k;
    }

    private TextView teks(String s, int ukuran, int warna) {
        TextView t = new TextView(this);
        t.setText(s);
        t.setTextSize(ukuran);
        t.setTextColor(warna);
        return t;
    }

    private Button tombol(String s, View.OnClickListener klik) {
        Button b = new Button(this);
        b.setText(s);
        b.setAllCaps(false);
        b.setMinHeight(dp(52));
        b.setOnClickListener(klik);
        return b;
    }

    private LinearLayout.LayoutParams lebar() {
        LinearLayout.LayoutParams p = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        p.bottomMargin = dp(12);
        return p;
    }

    private int dp(int n) {
        return Math.round(n * getResources().getDisplayMetrics().density);
    }

    @Override
    protected void onSaveInstanceState(Bundle b) {
        super.onSaveInstanceState(b);
        web.saveState(b);
    }

    @Override
    protected void onStop() {
        super.onStop();
        CookieManager.getInstance().flush();
    }

    @Override
    @SuppressWarnings("deprecation")
    public void onBackPressed() {
        if (layar == null && web.canGoBack()) web.goBack();
        else super.onBackPressed();
    }
}
