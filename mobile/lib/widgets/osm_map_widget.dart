// Komponen peta OpenStreetMap berbasis flutter_map (tanpa perlu API key Google Maps):
// 1. OsmLocationPicker      : pilih titik koordinat jemputan dengan ketuk peta / preset area
// 2. OsmBatchRouteMap       : visualisasi rute batch dengan marker bernomor & garis polyline
// 3. OsmSinglePointPreview  : pratinjau lokasi 1 pesanan pada modal detail
import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';

import '../core/theme.dart';
import '../models/booking_model.dart';

class AreaPreset {
  final String label;
  final LatLng point;
  const AreaPreset(this.label, this.point);
}

const List<AreaPreset> kCilacapPresets = [
  AreaPreset('Griya Sidanegara', LatLng(-7.7178, 109.0152)),
  AreaPreset('Tritih Lor', LatLng(-7.6975, 109.0262)),
  AreaPreset('Jl. Gatot Subroto', LatLng(-7.7186, 109.0135)),
];

/// Peta interaktif bagi masyarakat untuk menentukan koordinat lokasi penjemputan sampah.
class OsmLocationPicker extends StatefulWidget {
  final LatLng initialPoint;
  final ValueChanged<LatLng> onChanged;
  final double height;

  const OsmLocationPicker({
    super.key,
    required this.initialPoint,
    required this.onChanged,
    this.height = 240,
  });

  @override
  State<OsmLocationPicker> createState() => _OsmLocationPickerState();
}

class _OsmLocationPickerState extends State<OsmLocationPicker> {
  final MapController _mapController = MapController();
  late LatLng _selected;

  @override
  void initState() {
    super.initState();
    _selected = widget.initialPoint;
  }

  void _moveTo(LatLng point) {
    setState(() => _selected = point);
    _mapController.move(point, 16.5);
    widget.onChanged(point);
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Wrap(
          spacing: 6,
          runSpacing: 6,
          children: kCilacapPresets.map((preset) {
            return ActionChip(
              avatar: const Icon(Icons.location_on_outlined, size: 15, color: AppColors.primaryGreen),
              label: Text(preset.label, style: const TextStyle(fontSize: 11.5)),
              backgroundColor: const Color(0xFFEEF6E9),
              side: const BorderSide(color: AppColors.border),
              onPressed: () => _moveTo(preset.point),
            );
          }).toList(),
        ),
        const SizedBox(height: 8),
        ClipRRect(
          borderRadius: BorderRadius.circular(14),
          child: SizedBox(
            height: widget.height,
            width: double.infinity,
            child: Stack(
              children: [
                FlutterMap(
                  mapController: _mapController,
                  options: MapOptions(
                    initialCenter: _selected,
                    initialZoom: 16.0,
                    onTap: (_, point) {
                      setState(() => _selected = point);
                      widget.onChanged(point);
                    },
                  ),
                  children: [
                    TileLayer(
                      urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                      userAgentPackageName: 'com.mulungin.mobile',
                    ),
                    MarkerLayer(
                      markers: [
                        Marker(
                          point: _selected,
                          width: 44,
                          height: 44,
                          alignment: Alignment.topCenter,
                          child: const Icon(
                            Icons.location_pin,
                            size: 44,
                            color: AppColors.primaryGreen,
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
                Positioned(
                  bottom: 8,
                  left: 8,
                  right: 8,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.92),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      'Ketuk peta untuk ubah titik • ${_selected.latitude.toStringAsFixed(5)}, ${_selected.longitude.toStringAsFixed(5)}',
                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.textMain),
                      textAlign: TextAlign.center,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}

/// Peta rute pengepul yang menampilkan urutan titik kunjungan bernomor beserta garis penghubung.
class OsmBatchRouteMap extends StatefulWidget {
  final List<BookingModel> stops;
  final ValueChanged<BookingModel>? onStopTap;
  final double height;

  const OsmBatchRouteMap({
    super.key,
    required this.stops,
    this.onStopTap,
    this.height = 250,
  });

  @override
  State<OsmBatchRouteMap> createState() => _OsmBatchRouteMapState();
}

class _OsmBatchRouteMapState extends State<OsmBatchRouteMap> {
  final MapController _mapController = MapController();

  @override
  void didUpdateWidget(covariant OsmBatchRouteMap oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.stops.length != widget.stops.length) {
      WidgetsBinding.instance.addPostFrameCallback((_) => _fitAll());
    }
  }

  void _fitAll() {
    if (widget.stops.isEmpty) return;
    final pts = widget.stops.map((s) => LatLng(s.latitude, s.longitude)).toList();
    if (pts.length == 1) {
      _mapController.move(pts.first, 16.5);
      return;
    }
    try {
      final bounds = LatLngBounds.fromPoints(pts);
      _mapController.fitCamera(
        CameraFit.bounds(
          bounds: bounds,
          padding: const EdgeInsets.all(42),
        ),
      );
    } catch (_) {
      _mapController.move(pts.first, 15.5);
    }
  }

  @override
  Widget build(BuildContext context) {
    final pts = widget.stops.map((s) => LatLng(s.latitude, s.longitude)).toList();
    final center = pts.isNotEmpty ? pts.first : const LatLng(-7.7178, 109.0152);

    return ClipRRect(
      borderRadius: BorderRadius.circular(14),
      child: SizedBox(
        height: widget.height,
        width: double.infinity,
        child: FlutterMap(
          mapController: _mapController,
          options: MapOptions(
            initialCenter: center,
            initialZoom: pts.length <= 1 ? 16.0 : 15.0,
            onMapReady: _fitAll,
          ),
          children: [
            TileLayer(
              urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
              userAgentPackageName: 'com.mulungin.mobile',
            ),
            if (pts.length > 1)
              PolylineLayer(
                polylines: [
                  Polyline(
                    points: pts,
                    color: AppColors.primaryGreen.withValues(alpha: 0.85),
                    strokeWidth: 4,
                  ),
                ],
              ),
            MarkerLayer(
              markers: [
                for (int i = 0; i < widget.stops.length; i++)
                  Marker(
                    point: LatLng(widget.stops[i].latitude, widget.stops[i].longitude),
                    width: 34,
                    height: 34,
                    child: GestureDetector(
                      onTap: widget.onStopTap != null
                          ? () => widget.onStopTap!(widget.stops[i])
                          : null,
                      child: Container(
                        decoration: BoxDecoration(
                          color: widget.stops[i].isCompleted
                              ? AppColors.successFg
                              : AppColors.primaryGreen,
                          shape: BoxShape.circle,
                          border: Border.all(color: Colors.white, width: 2.5),
                          boxShadow: const [
                            BoxShadow(
                              color: Colors.black26,
                              blurRadius: 6,
                              offset: Offset(0, 2),
                            ),
                          ],
                        ),
                        alignment: Alignment.center,
                        child: widget.stops[i].isCompleted
                            ? const Icon(Icons.check, color: Colors.white, size: 17)
                            : Text(
                                '${widget.stops[i].stopNumber ?? (i + 1)}',
                                style: const TextStyle(
                                  color: AppColors.limeAccent,
                                  fontWeight: FontWeight.w800,
                                  fontSize: 13,
                                ),
                              ),
                      ),
                    ),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

/// Pratinjau peta sederhana untuk menampilkan satu titik koordinat pesanan.
class OsmSinglePointPreview extends StatelessWidget {
  final double latitude;
  final double longitude;
  final double height;

  const OsmSinglePointPreview({
    super.key,
    required this.latitude,
    required this.longitude,
    this.height = 170,
  });

  @override
  Widget build(BuildContext context) {
    final point = LatLng(latitude, longitude);
    return ClipRRect(
      borderRadius: BorderRadius.circular(12),
      child: SizedBox(
        height: height,
        width: double.infinity,
        child: FlutterMap(
          options: MapOptions(
            initialCenter: point,
            initialZoom: 16.0,
            interactionOptions: const InteractionOptions(
              flags: InteractiveFlag.pinchZoom | InteractiveFlag.drag,
            ),
          ),
          children: [
            TileLayer(
              urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
              userAgentPackageName: 'com.mulungin.mobile',
            ),
            MarkerLayer(
              markers: [
                Marker(
                  point: point,
                  width: 38,
                  height: 38,
                  alignment: Alignment.topCenter,
                  child: const Icon(
                    Icons.location_pin,
                    color: AppColors.primaryGreen,
                    size: 38,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
