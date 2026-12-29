package id.ketan.sistem;

import java.net.URI;
import java.net.URISyntaxException;

/** Merapikan alamat server yang diketik pengguna, dan memeriksa apakah sebuah tautan milik server itu. */
final class Alamat {
    private Alamat() {}

    /** Mengembalikan alamat dasar tanpa garis miring di akhir, atau null bila tidak bisa dipakai. */
    static String rapikan(String s) {
        s = s == null ? "" : s.trim();
        if (s.isEmpty()) return null;
        if (!s.contains("://")) s = "https://" + s;
        try {
            URI u = new URI(s);
            String host = u.getHost(), skema = u.getScheme().toLowerCase();
            if (host == null || u.getUserInfo() != null || !(skema.equals("http") || skema.equals("https"))) return null;
            host = host.toLowerCase();
            boolean lokal = lokal(host);
            if (!lokal && !host.contains(".")) return null;
            // Server di internet selalu lewat HTTPS supaya kata sandi dan data petani tidak terbaca di jalan.
            boolean http = lokal && (skema.equals("http") || u.getPort() != -1);
            String jalur = u.getPath() == null ? "" : u.getPath().replaceAll("/+$", "");
            return (http ? "http" : "https") + "://" + host + (u.getPort() == -1 ? "" : ":" + u.getPort()) + jalur;
        } catch (URISyntaxException e) {
            return null;
        }
    }

    static boolean lokal(String host) {
        return host.equals("localhost") || host.matches("127\\.\\d+\\.\\d+\\.\\d+|10\\.\\d+\\.\\d+\\.\\d+|192\\.168\\.\\d+\\.\\d+|172\\.(1[6-9]|2\\d|3[01])\\.\\d+\\.\\d+");
    }

    /** Benar bila url berada di server KETAN yang sama: skema, host, dan port harus cocok. */
    static boolean milik(String dasar, String url) {
        try {
            URI a = new URI(dasar), b = new URI(url);
            return b.getHost() != null && a.getHost().equalsIgnoreCase(b.getHost()) && a.getScheme().equalsIgnoreCase(b.getScheme()) && a.getPort() == b.getPort();
        } catch (URISyntaxException e) {
            return false;
        }
    }
}
