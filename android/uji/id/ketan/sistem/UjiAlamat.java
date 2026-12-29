package id.ketan.sistem;

public class UjiAlamat {
    static int n;

    static void sama(Object harap, Object hasil) {
        n++;
        if (harap == null ? hasil != null : !harap.equals(hasil)) throw new AssertionError("Harusnya " + harap + ", hasilnya " + hasil);
    }

    public static void main(String[] a) {
        sama("https://ketan.desa.id", Alamat.rapikan(" ketan.desa.id/ "));
        sama("https://ketan.desa.id", Alamat.rapikan("http://KETAN.desa.id"));
        sama("https://desa.id/ketan", Alamat.rapikan("https://desa.id/ketan/"));
        sama("http://192.168.1.10:8080", Alamat.rapikan("192.168.1.10:8080"));
        sama("http://192.168.1.10", Alamat.rapikan("http://192.168.1.10"));
        sama("https://8.8.8.8:8080", Alamat.rapikan("http://8.8.8.8:8080"));
        for (String s : new String[] {"", "   ", "ketan", "ftp://desa.id", "javascript://desa.id", "https://a@desa.id", "ada spasi.id", null}) sama(null, Alamat.rapikan(s));
        sama(true, Alamat.milik("https://ketan.desa.id", "https://ketan.desa.id/petani?q=a"));
        sama(false, Alamat.milik("https://ketan.desa.id", "https://ketan.desa.id.jahat.com/"));
        sama(false, Alamat.milik("https://ketan.desa.id", "http://ketan.desa.id/"));
        sama(false, Alamat.milik("https://ketan.desa.id", "https://ketan.desa.id@jahat.com/"));
        sama(false, Alamat.milik("https://ketan.desa.id", "tel:0812"));
        System.out.println(n + " uji alamat lolos");
    }
}
