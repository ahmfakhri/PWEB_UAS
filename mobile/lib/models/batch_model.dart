import 'booking_model.dart';

/// Model batch rute penjemputan milik pengepul (tabel batches)
/// beserta daftar titik kunjungan terurut (stops) dan ringkasan progres pengerjaan.
class BatchModel {
  final int id;
  final String batchCode;
  final String name;
  final int? collectorId;
  final String? collectorName;
  final String? collectorPhone;
  final String pickupDate;
  final String status;
  final String statusLabel;
  final String createdAt;
  final int totalStops;
  final int completedStops;
  final int remainingStops;
  final double totalRouteKm;
  final double totalEstimatedWeight;
  final double totalActualWeight;
  final int totalFinalPrice;
  final List<BookingModel> stops;

  const BatchModel({
    required this.id,
    required this.batchCode,
    required this.name,
    this.collectorId,
    this.collectorName,
    this.collectorPhone,
    required this.pickupDate,
    required this.status,
    required this.statusLabel,
    required this.createdAt,
    required this.totalStops,
    required this.completedStops,
    required this.remainingStops,
    required this.totalRouteKm,
    required this.totalEstimatedWeight,
    required this.totalActualWeight,
    required this.totalFinalPrice,
    required this.stops,
  });

  bool get isOpen => status == 'open';
  bool get isOnProgress => status == 'on_progress';
  bool get isCompleted => status == 'completed';

  double get progress => totalStops <= 0 ? 0.0 : completedStops / totalStops;

  factory BatchModel.fromJson(Map<String, dynamic> json) {
    final status = (json['status'] ?? 'open').toString();
    final rawStops = json['stops'];
    final parsedStops = <BookingModel>[];
    if (rawStops is List) {
      for (final item in rawStops) {
        if (item is Map<String, dynamic>) {
          parsedStops.add(BookingModel.fromJson(item));
        }
      }
    }

    return BatchModel(
      id: _toInt(json['id']) ?? 0,
      batchCode: (json['batch_code'] ?? '').toString(),
      name: (json['name'] ?? '').toString(),
      collectorId: _toInt(json['collector_id']),
      collectorName: json['collector_name']?.toString(),
      collectorPhone: json['collector_phone']?.toString(),
      pickupDate: (json['pickup_date'] ?? '').toString(),
      status: status,
      statusLabel: (json['status_label'] ?? _defaultLabel(status)).toString(),
      createdAt: (json['created_at'] ?? '').toString(),
      totalStops: _toInt(json['total_stops']) ?? parsedStops.length,
      completedStops: _toInt(json['completed_stops']) ?? 0,
      remainingStops: _toInt(json['remaining_stops']) ?? 0,
      totalRouteKm: _toDouble(json['total_route_km']) ?? 0.0,
      totalEstimatedWeight: _toDouble(json['total_estimated_weight']) ?? 0.0,
      totalActualWeight: _toDouble(json['total_actual_weight']) ?? 0.0,
      totalFinalPrice: _toInt(json['total_final_price']) ?? 0,
      stops: parsedStops,
    );
  }

  static String _defaultLabel(String status) {
    switch (status) {
      case 'open':
        return 'Terbuka';
      case 'on_progress':
        return 'Berjalan';
      case 'completed':
        return 'Selesai';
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
