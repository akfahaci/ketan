#!/usr/bin/env bash
# Membangun ketan-sistem.apk tanpa Android Studio. Di Ubuntu 24.04:
#   apt install openjdk-21-jdk-headless aapt apksigner zipalign dalvik-exchange android-sdk-platform-23
# KETAN_ALAMAT=https://ketan.desa.id bash build.sh   menanam alamat server, jadi pengguna tidak perlu mengetiknya.
set -euo pipefail
cd "$(dirname "$0")"
JAR=${ANDROID_JAR:-/usr/lib/android-sdk/platforms/android-23/android.jar}
KUNCI=${KETAN_KEYSTORE:-ketan.keystore}; SANDI=${KETAN_SANDI:-ketan-uji}
if [ ! -f "$KUNCI" ]; then
  # Kunci tidak disimpan di repositori. Pembaruan APK harus memakai kunci yang sama dengan APK yang sudah terpasang.
  echo "Kunci $KUNCI tidak ada. Pakai kunci lama Anda, atau buat yang baru:"
  echo "  keytool -genkeypair -keystore ketan.keystore -alias ketan -keyalg RSA -keysize 3072 -validity 10000"
  exit 1
fi
rm -rf build && mkdir -p build/kelas build/gen build/uji
cp -r res build/res
if [ -n "${KETAN_ALAMAT:-}" ]; then
  [[ "$KETAN_ALAMAT" =~ ^https?://[A-Za-z0-9./:-]+$ ]] || { echo "KETAN_ALAMAT tidak benar"; exit 1; }
  sed -i "s#<string name=\"alamat_awal\"></string>#<string name=\"alamat_awal\">$KETAN_ALAMAT</string>#" build/res/values/nilai.xml
fi
javac -nowarn -d build/uji src/id/ketan/sistem/Alamat.java uji/id/ketan/sistem/UjiAlamat.java && java -cp build/uji id.ketan.sistem.UjiAlamat
aapt package -f -m -J build/gen -M AndroidManifest.xml -S build/res -I "$JAR" --min-sdk-version 23 --target-sdk-version 34 -F build/mentah.apk
javac -nowarn -source 8 -target 8 -bootclasspath "$JAR" -d build/kelas $(find src build/gen -name '*.java')
dalvik-exchange --dex --min-sdk-version=23 --output=build/classes.dex build/kelas
(cd build && aapt add mentah.apk classes.dex >/dev/null)
zipalign -f 4 build/mentah.apk build/rata.apk
apksigner sign --ks "$KUNCI" --ks-pass "pass:$SANDI" --out ketan-sistem.apk build/rata.apk
apksigner verify --verbose ketan-sistem.apk | head -4
rm -f ketan-sistem.apk.idsig
