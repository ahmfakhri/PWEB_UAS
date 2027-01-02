/// Model data pesanan penjemputan sampah (tabel bookings) beserta data relasi
/// pelanggan, kategori sampah, batch, pengepul, dan urutan titik rute (Nearest-Neighbor).
class BookingModel {
  final int id;
  final String bookingCode;
  final int? userId;
  final int? categoryId;
  final int? batchId;
  final double estimatedWeight;
  final double? actualWeight;
  final int pricePerKg;
  final int estimatedPrice;
  final int? finalPrice;
  final String address;
  final double latitude;
  final double longitude;
  final String notes;
  final String status;
  final String statusLabel;
  final String createdAt;

  // Data tambahan hasil JOIN tabel lain dari REST API
  final String? customerName;
  final String? customerPhone;
  final String? categoryName;
  final String? categoryUnit;
  final String? batchCode;
  final String? batchName;
  final String? batchStatus;
  final String? batchStatusLabel;
  final String? pickupDate;
  final String? collectorName;
  final String? collectorPhone;
  final int? stopNumber;
  final double? distanceFromPrevKm;

  const BookingModel({
    required this.id,
    required this.bookingCode,
    this.userId,
    this.categoryId,
    this.batchId,
    required this.estimatedWeight,
    this.actualWeight,
    required this.pricePerKg,
    required this.estimatedPrice,
    this.finalPrice,
    required this.address,
    required this.latitude,
    required this.longitude,
    required this.notes,
    required this.status,
    required this.statusLabel,
    required this.createdAt,
    this.customerName,
    this.customerPhone,
    this.categoryName,
    this.categoryUnit,
    this.batchCode,
    this.batchName,
    this.batchStatus,
    this.batchStatusLabel,
    this.pickupDate,
    this.collectorName,
    this.collectorPhone,
    this.stopNumber,
    this.distanceFromPrevKm,
  });

  bool get isPending => status == 'pending';
  bool get isAssigned => status == 'assigned';
  bool get isCompleted => status == 'completed';
  bool get isCancelled => status == 'cancelled';

  factory BookingModel.fromJson(Map<String, dynamic> json) {
    final status = (json['status'] ?? 'pending').toString();
    return BookingModel(
      id: _toInt(json['id']) ?? 0,
      bookingCode: (json['booking_code'] ?? '').toString(),
      userId: _toInt(json['user_id']),
      categoryId: _toInt(json['category_id']),
      batchId: _toInt(json['batch_id']),
      estimatedWeight: _toDouble(json['estimated_weight']) ?? 0.0,
      actualWeight: _toDouble(json['actual_weight']),
      pricePerKg: _toInt(json['price_per_kg']) ?? 0,
      estimatedPrice: _toInt(json['estimated_price']) ?? 0,
      finalPrice: _toInt(json['final_price']),
      address: (json['address'] ?? '').toString(),
      latitude: _toDouble(json['latitude']) ?? 0.0,
      longitude: _toDouble(json['longitude']) ?? 0.0,
      notes: (json['notes'] ?? '').toString(),
      status: status,
      statusLabel: (json['status_label'] ?? _defaultLabel(status)).toString(),
      createdAt: (json['created_at'] ?? '').toString(),
      customerName: json['customer_name']?.toString(),
      customerPhone: json['customer_phone']?.toString(),
      categoryName: json['category_name']?.toString(),
      categoryUnit: json['category_unit']?.toString(),
      batchCode: json['batch_code']?.toString(),
      batchName: json['batch_name']?.toString(),
      batchStatus: json['batch_status']?.toString(),
      batchStatusLabel: json['batch_status_label']?.toString(),
      pickupDate: json['pickup_date']?.toString(),
      collectorName: json['collector_name']?.toString(),
      collectorPhone: json['collector_phone']?.toString(),
      stopNumber: _toInt(json['stop_number']),
      distanceFromPrevKm: _toDouble(json['distance_from_prev_km']),
    );
  }

  static String _defaultLabel(String status) {
    switch (status) {
      case 'pending':
        return 'Menunggu';
      case 'assigned':
        return 'Ditugaskan';
      case 'completed':
        return 'Selesai';
      case 'cancelled':
        return 'Dibatalkan';
      default:
        return status;
    }
  }

  static int? _toInt(dynamic value) {
    if (value == null) return null;
    if (value is int) return value;
    if (value is num) return value.toInt();
    return int.tryParse(value.toString());
  }

  static double? _toDouble(dynamic value) {
    if (value == null) return null;
    if (value is double) return value;
    if (value is num) return value.toDouble();
    return double.tryParse(value.toString());
  }
}
