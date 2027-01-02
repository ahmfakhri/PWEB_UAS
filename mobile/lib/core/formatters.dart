// Kumpulan helper pemformatan tampilan: mata uang Rupiah, berat (kg),
// jarak (m/km), tanggal waktu berbahasa Indonesia, dan inisial avatar pengguna.
import 'package:intl/intl.dart';

class AppFormatters {
  static final NumberFormat _rupiahFmt = NumberFormat.currency(
    locale: 'id_ID',
    symbol: 'Rp ',
    decimalDigits: 0,
  );

  /// Memformat angka menjadi format Rupiah tanpa desimal, contoh: Rp 12.600.
  static String formatRupiah(num? amount) {
    final value = amount ?? 0;
    return _rupiahFmt.format(value.round());
  }

  /// Memformat berat dalam kg (bilangan bulat tanpa .0, desimal 1 angka di belakang koma).
  static String formatWeight(num? kg) {
    final value = (kg ?? 0).toDouble();
    if (value == value.roundToDouble()) {
      return '${value.toInt()} kg';
    }
    return '${value.toStringAsFixed(1)} kg';
  }

  /// Memformat jarak: meter jika kurang dari 1 km, atau kilometer dengan 2 desimal.
  static String formatDistance(num? km) {
    final value = (km ?? 0).toDouble();
    if (value < 1.0) {
      return '${(value * 1000).round()} m';
    }
    return '${value.toStringAsFixed(2)} km';
  }

  /// Mengubah string tanggal/waktu MySQL (YYYY-MM-DD HH:MM:SS) menjadi format lokal ringkas.
  static String formatDateTime(String? raw) {
    if (raw == null || raw.trim().isEmpty) return '-';
    final normalized = raw.trim().replaceFirst(' ', 'T');
    final parsed = DateTime.tryParse(normalized);
    if (parsed == null) return raw;

    const months = [
      'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
      'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    final day = parsed.day.toString().padLeft(2, '0');
    final month = months[parsed.month - 1];
    final year = parsed.year;
    if (raw.length <= 10) {
      return '$day $month $year';
    }
    final hour = parsed.hour.toString().padLeft(2, '0');
    final min = parsed.minute.toString().padLeft(2, '0');
    return '$day $month $year, $hour:$min';
  }

  /// Mengambil 1–2 huruf inisial nama untuk ditampilkan di avatar profil.
  static String initials(String? name) {
    final trimmed = (name ?? '').trim();
    if (trimmed.isEmpty) return 'M';
    final parts = trimmed.split(RegExp(r'\s+'));
    if (parts.length == 1) {
      return parts[0].substring(0, 1).toUpperCase();
    }
    return (parts[0].substring(0, 1) + parts[1].substring(0, 1)).toUpperCase();
  }
}
