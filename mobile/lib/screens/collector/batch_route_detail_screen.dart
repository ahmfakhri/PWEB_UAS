// Halaman detail rute batch untuk Pengepul:
// menampilkan peta rute OpenStreetMap bernomor, tombol Mulai Rute / Selesaikan Batch,
// navigasi eksternal & telepon pelanggan, serta bottom sheet input berat aktual tiap titik.
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/formatters.dart';
import '../../core/theme.dart';
import '../../models/batch_model.dart';
import '../../models/booking_model.dart';
import '../../providers/collector_provider.dart';
import '../../widgets/osm_map_widget.dart';
import '../../widgets/status_badge.dart';

class BatchRouteDetailScreen extends StatefulWidget {
  final int batchId;

  const BatchRouteDetailScreen({super.key, required this.batchId});

  @override
  State<BatchRouteDetailScreen> createState() => _BatchRouteDetailScreenState();
}

class _BatchRouteDetailScreenState extends State<BatchRouteDetailScreen> {
  BatchModel? _batch;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _loadDetail());
  }

  Future<void> _loadDetail() async {
    final detail = await context.read<CollectorProvider>().fetchBatchDetail(widget.batchId);
    if (mounted) {
      setState(() => _batch = detail);
    }
  }

  Future<void> _startRoute() async {
    final cp = context.read<CollectorProvider>();
    final ok = await cp.startRoute(widget.batchId);
    if (!mounted) return;
    if (ok) {
      setState(() => _batch = cp.selectedBatch);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Rute penjemputan dimulai! Selamat bertugas.'),
          backgroundColor: AppColors.primaryGreen,
        ),
      );
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(cp.error ?? 'Gagal memulai rute.'),
          backgroundColor: AppColors.dangerFg,
        ),
      );
    }
  }

  Future<void> _completeBatch() async {
    final cp = context.read<CollectorProvider>();
    final ok = await cp.completeBatch(widget.batchId);
    if (!mounted) return;
    if (ok) {
      setState(() => _batch = cp.selectedBatch);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Seluruh rute batch berhasil diselesaikan!'),
          backgroundColor: AppColors.successFg,
        ),
      );
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(cp.error ?? 'Gagal menyelesaikan batch.'),
          backgroundColor: AppColors.dangerFg,
        ),
      );
    }
  }

  void _openCompletePickupSheet(BookingModel stop) {
    final weightCtrl = TextEditingController(
      text: (stop.actualWeight ?? stop.estimatedWeight).toStringAsFixed(1),
    );
    final priceCtrl = TextEditingController(
      text: (stop.finalPrice ?? ((stop.actualWeight ?? stop.estimatedWeight) * stop.pricePerKg).round()).toString(),
    );
    final notesCtrl = TextEditingController(text: stop.notes);
    bool autoPrice = true;

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx, setSheetState) {
            final bottomInset = MediaQuery.of(ctx).viewInsets.bottom;
            final currentWeight = double.tryParse(weightCtrl.text.replaceAll(',', '.')) ?? 0.0;
            final computedPrice = (currentWeight * stop.pricePerKg).round();

            return Padding(
              padding: EdgeInsets.fromLTRB(20, 16, 20, 22 + bottomInset),
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Center(
                      child: Container(
                        width: 40,
                        height: 4,
                        decoration: BoxDecoration(
                          color: Colors.grey.shade300,
                          borderRadius: BorderRadius.circular(2),
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Text(
                      'Titik #${stop.stopNumber ?? 1} • ${stop.bookingCode}',
                      style: const TextStyle(color: AppColors.primaryGreen, fontWeight: FontWeight.w800, fontSize: 12.5),
                    ),
                    Text(
                      stop.customerName ?? 'Masyarakat',
                      style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800),
                    ),
                    Text(
                      '${stop.categoryName ?? '-'} • Tarif ${AppFormatters.formatRupiah(stop.pricePerKg)}/kg • Est. ${AppFormatters.formatWeight(stop.estimatedWeight)}',
                      style: const TextStyle(fontSize: 12.5, color: AppColors.textMuted),
                    ),
                    const SizedBox(height: 16),
                    TextField(
                      controller: weightCtrl,
                      keyboardType: const TextInputType.numberWithOptions(decimal: true),
                      decoration: const InputDecoration(
                        labelText: 'Berat Aktual Hasil Timbang (kg)',
                        prefixIcon: Icon(Icons.scale_rounded),
                      ),
                      onChanged: (val) {
                        final w = double.tryParse(val.replaceAll(',', '.')) ?? 0.0;
                        if (autoPrice) {
                          priceCtrl.text = (w * stop.pricePerKg).round().toString();
                        }
                        setSheetState(() {});
                      },
                    ),
                    const SizedBox(height: 10),
                    SwitchListTile.adaptive(
                      contentPadding: EdgeInsets.zero,
                      title: const Text(
                        'Hitung harga akhir otomatis',
                        style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600),
                      ),
                      subtitle: Text(
                        'Otomatis: ${AppFormatters.formatRupiah(computedPrice)}',
                        style: const TextStyle(fontSize: 12, color: AppColors.textMuted),
                      ),
                      value: autoPrice,
                      onChanged: (v) {
                        setSheetState(() {
                          autoPrice = v;
                          if (autoPrice) {
                            priceCtrl.text = computedPrice.toString();
                          }
                        });
                      },
                    ),
                    const SizedBox(height: 6),
                    TextField(
                      controller: priceCtrl,
                      readOnly: autoPrice,
                      keyboardType: TextInputType.number,
                      decoration: InputDecoration(
                        labelText: 'Harga Akhir Dibayar (Rp)',
                        prefixIcon: const Icon(Icons.payments_outlined),
                        filled: true,
                        fillColor: autoPrice ? AppColors.pageBg : Colors.white,
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: notesCtrl,
                      maxLines: 2,
                      decoration: const InputDecoration(
                        labelText: 'Catatan Penimbangan (Opsional)',
                        prefixIcon: Icon(Icons.note_alt_outlined),
                      ),
                    ),
                    const SizedBox(height: 18),
                    ElevatedButton.icon(
                      onPressed: () async {
                        final w = double.tryParse(weightCtrl.text.replaceAll(',', '.')) ?? 0.0;
                        if (w <= 0) {
                          ScaffoldMessenger.of(ctx).showSnackBar(
                            const SnackBar(content: Text('Berat aktual harus lebih dari 0 kg.')),
                          );
                          return;
                        }
                        final fp = int.tryParse(priceCtrl.text.replaceAll(RegExp(r'[^0-9]'), '')) ?? computedPrice;
                        final cp = context.read<CollectorProvider>();
                        final res = await cp.completeStopPickup(
                          batchId: widget.batchId,
                          bookingId: stop.id,
                          actualWeight: w,
                          finalPrice: fp,
                          notes: notesCtrl.text,
                        );
                        if (!ctx.mounted) return;
                        Navigator.of(ctx).pop();
                        if (!mounted) return;
                        if (res != null) {
                          setState(() => _batch = cp.selectedBatch);
                          final allDone = res['all_stops_completed'] == true;
                          if (allDone && _batch != null && !_batch!.isCompleted) {
                            final closeNow = await showDialog<bool>(
                              context: context,
                              builder: (dCtx) => AlertDialog(
                                title: const Text('Semua Titik Selesai! 🎉'),
                                content: const Text(
                                  'Seluruh titik penjemputan dalam batch ini sudah ditimbang dan selesai. Selesaikan rute batch sekarang?',
                                ),
                                actions: [
                                  TextButton(onPressed: () => Navigator.of(dCtx).pop(false), child: const Text('Nanti')),
                                  ElevatedButton(
                                    onPressed: () => Navigator.of(dCtx).pop(true),
                                    child: const Text('Selesaikan Batch'),
                                  ),
                                ],
                              ),
                            );
                            if (closeNow == true && mounted) {
                              await _completeBatch();
                            }
                          } else {
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(
                                content: Text('Penjemputan titik berhasil diselesaikan!'),
                                backgroundColor: AppColors.successFg,
                              ),
                            );
                          }
                        } else {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                              content: Text(cp.error ?? 'Gagal menyimpan hasil jemputan.'),
                              backgroundColor: AppColors.dangerFg,
                            ),
                          );
                        }
                      },
                      icon: const Icon(Icons.check_circle_outline_rounded),
                      label: const Text('Simpan Berat & Selesaikan Jemputan'),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final cp = context.watch<CollectorProvider>();
    final batch = _batch ?? (cp.selectedBatch?.id == widget.batchId ? cp.selectedBatch : null);

    return Scaffold(
      appBar: AppBar(
        title: Text(batch?.batchCode ?? 'Detail Rute Batch'),
        actions: [
          IconButton(
            tooltip: 'Muat ulang',
            onPressed: _loadDetail,
            icon: const Icon(Icons.refresh_rounded),
          ),
        ],
      ),
      body: batch == null
          ? Center(
              child: cp.loadingBatchDetail
                  ? const CircularProgressIndicator()
                  : Text(cp.error ?? 'Data batch tidak ditemukan.'),
            )
          : RefreshIndicator(
              onRefresh: _loadDetail,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  // Map card
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(12),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          OsmBatchRouteMap(
                            stops: batch.stops,
                            onStopTap: (stop) {
                              if (!batch.isCompleted && stop.isAssigned) {
                                _openCompletePickupSheet(stop);
                              }
                            },
                          ),
                          const SizedBox(height: 10),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              const Text(
                                'Urutan rute Nearest-Neighbor (OpenStreetMap)',
                                style: TextStyle(fontSize: 11.5, color: AppColors.textMuted),
                              ),
                              Text(
                                '~${AppFormatters.formatDistance(batch.totalRouteKm)}',
                                style: const TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w800,
                                  color: AppColors.primaryGreen,
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),

                  // Summary card
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Expanded(
                                child: Text(
                                  batch.name,
                                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                                ),
                              ),
                              const SizedBox(width: 8),
                              StatusBadge(status: batch.status, label: batch.statusLabel),
                            ],
                          ),
                          const SizedBox(height: 8),
                          Text(
                            'Tanggal Jemput: ${AppFormatters.formatDateTime(batch.pickupDate)}',
                            style: const TextStyle(fontSize: 12.5, color: AppColors.textMuted),
                          ),
                          const SizedBox(height: 12),
                          ClipRRect(
                            borderRadius: BorderRadius.circular(6),
                            child: LinearProgressIndicator(
                              value: batch.progress,
                              minHeight: 8,
                              backgroundColor: AppColors.border,
                              valueColor: AlwaysStoppedAnimation<Color>(
                                batch.isCompleted ? AppColors.successFg : AppColors.primaryGreen,
                              ),
                            ),
                          ),
                          const SizedBox(height: 10),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                '${batch.completedStops} / ${batch.totalStops} titik selesai',
                                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5),
                              ),
                              Text(
                                '${AppFormatters.formatWeight(batch.totalActualWeight > 0 ? batch.totalActualWeight : batch.totalEstimatedWeight)} • ${AppFormatters.formatRupiah(batch.totalFinalPrice)}',
                                style: const TextStyle(
                                  fontWeight: FontWeight.w800,
                                  color: AppColors.primaryGreen,
                                  fontSize: 12.5,
                                ),
                              ),
                            ],
                          ),
                          if (batch.isOpen) ...[
                            const SizedBox(height: 14),
                            SizedBox(
                              width: double.infinity,
                              child: ElevatedButton.icon(
                                onPressed: cp.submitting ? null : _startRoute,
                                icon: const Icon(Icons.play_arrow_rounded),
                                label: const Text('Mulai Rute Penjemputan'),
                              ),
                            ),
                          ] else if (batch.isOnProgress && batch.remainingStops == 0) ...[
                            const SizedBox(height: 14),
                            SizedBox(
                              width: double.infinity,
                              child: ElevatedButton.icon(
                                style: ElevatedButton.styleFrom(backgroundColor: AppColors.successFg),
                                onPressed: cp.submitting ? null : _completeBatch,
                                icon: const Icon(Icons.verified_rounded),
                                label: const Text('Selesaikan Rute Batch'),
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),

                  const Text(
                    'Daftar Titik Kunjungan',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 10),
                  ...batch.stops.map(
                    (stop) => Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: _StopCard(
                        stop: stop,
                        batchCompleted: batch.isCompleted,
                        onWeighTap: () => _openCompletePickupSheet(stop),
                      ),
                    ),
                  ),
                ],
              ),
            ),
    );
  }
}

class _StopCard extends StatelessWidget {
  final BookingModel stop;
  final bool batchCompleted;
  final VoidCallback onWeighTap;

  const _StopCard({
    required this.stop,
    required this.batchCompleted,
    required this.onWeighTap,
  });

  @override
  Widget build(BuildContext context) {
    final numLabel = stop.stopNumber ?? 1;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(15),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 30,
                  height: 30,
                  decoration: BoxDecoration(
                    color: stop.isCompleted ? AppColors.successFg : AppColors.primaryGreen,
                    shape: BoxShape.circle,
                  ),
                  alignment: Alignment.center,
                  child: stop.isCompleted
                      ? const Icon(Icons.check, color: Colors.white, size: 17)
                      : Text(
                          '$numLabel',
                          style: const TextStyle(
                            color: AppColors.limeAccent,
                            fontWeight: FontWeight.w800,
                            fontSize: 13,
                          ),
                        ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              stop.bookingCode,
                              style: const TextStyle(
                                color: AppColors.primaryGreen,
                                fontWeight: FontWeight.w800,
                                fontSize: 12.5,
                              ),
                            ),
                          ),
                          StatusBadge(status: stop.status, label: stop.statusLabel),
                        ],
                      ),
                      const SizedBox(height: 3),
                      Text(
                        stop.customerName ?? '-',
                        style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                      ),
                      Text(
                        '${stop.categoryName ?? '-'} (${AppFormatters.formatRupiah(stop.pricePerKg)}/kg)',
                        style: const TextStyle(fontSize: 12.5, color: AppColors.textMuted),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Text(
              stop.address,
              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w500),
            ),
            if (stop.notes.isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(
                'Catatan: ${stop.notes}',
                style: const TextStyle(fontSize: 12, fontStyle: FontStyle.italic, color: AppColors.textMuted),
              ),
            ],
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(
                color: AppColors.pageBg,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: AppColors.border),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    stop.isCompleted
                        ? 'Aktual: ${AppFormatters.formatWeight(stop.actualWeight)}'
                        : 'Estimasi: ${AppFormatters.formatWeight(stop.estimatedWeight)}',
                    style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
                  ),
                  Text(
                    stop.isCompleted
                        ? AppFormatters.formatRupiah(stop.finalPrice)
                        : 'Est. ${AppFormatters.formatRupiah(stop.estimatedPrice)}',
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                      color: AppColors.primaryGreen,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                if (stop.customerPhone != null && stop.customerPhone != '-')
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () => launchUrl(Uri.parse('tel:${stop.customerPhone}')),
                      icon: const Icon(Icons.call_rounded, size: 16),
                      label: const Text('Telepon', style: TextStyle(fontSize: 12.5)),
                    ),
                  ),
                if (stop.customerPhone != null && stop.customerPhone != '-') const SizedBox(width: 8),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () {
                      final url = Uri.parse(
                        'https://www.openstreetmap.org/?mlat=${stop.latitude}&mlon=${stop.longitude}#map=18/${stop.latitude}/${stop.longitude}',
                      );
                      launchUrl(url, mode: LaunchMode.externalApplication);
                    },
                    icon: const Icon(Icons.navigation_outlined, size: 16),
                    label: const Text('Peta', style: TextStyle(fontSize: 12.5)),
                  ),
                ),
              ],
            ),
            if (!batchCompleted) ...[
              const SizedBox(height: 8),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: stop.isCompleted ? const Color(0xFF475569) : AppColors.primaryGreen,
                  ),
                  onPressed: onWeighTap,
                  icon: Icon(stop.isCompleted ? Icons.edit_outlined : Icons.scale_rounded, size: 18),
                  label: Text(
                    stop.isCompleted
                        ? 'Koreksi Berat Aktual'
                        : 'Input Berat Aktual & Selesaikan',
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
