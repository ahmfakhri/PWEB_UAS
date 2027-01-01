import 'package:intl/intl.dart';

class AppFormatters {
  static final NumberFormat _rupiahFmt = NumberFormat.currency(
    locale: 'id_ID',
    symbol: 'Rp ',
    decimalDigits: 0,
  );

  static String formatRupiah(num? amount) {
    final value = amount ?? 0;
    return _rupiahFmt.format(value.round());
  }

  static String formatWeight(num? kg) {
    final value = (kg ?? 0).toDouble();
    if (value == value.roundToDouble()) {
      return '${value.toInt()} kg';
    }
    return '${value.toStringAsFixed(1)} kg';
  }

  static String formatDistance(num? km) {
    final value = (km ?? 0).toDouble();
    if (value < 1.0) {
      return '${(value * 1000).round()} m';
    }
    return '${value.toStringAsFixed(2)} km';
  }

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
