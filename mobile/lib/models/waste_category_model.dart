/// Model kategori sampah dan tarif beli per kg dari tabel waste_categories.
class WasteCategory {
  final int id;
  final String name;
  final int pricePerKg;
  final String unit;
  final String description;

  const WasteCategory({
    required this.id,
    required this.name,
    required this.pricePerKg,
    required this.unit,
    required this.description,
  });

  factory WasteCategory.fromJson(Map<String, dynamic> json) {
    return WasteCategory(
      id: _toInt(json['id']),
      name: (json['name'] ?? '').toString(),
      pricePerKg: _toInt(json['price_per_kg']),
      unit: (json['unit'] ?? 'kg').toString(),
      description: (json['description'] ?? '').toString(),
    );
  }

  static int _toInt(dynamic value) {
    if (value is int) return value;
    if (value is num) return value.toInt();
    return int.tryParse(value?.toString() ?? '') ?? 0;
  }
}
