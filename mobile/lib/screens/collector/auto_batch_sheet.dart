// Bottom sheet konfigurasi Auto-Batching untuk Pengepul.
// Mengirim maksimal titik, radius area (km), dan nama rute opsional ke endpoint /batches.php?action=auto_batch.
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/theme.dart';
import '../../providers/collector_provider.dart';
import 'batch_route_detail_screen.dart';

Future<void> showAutoBatchSheet(BuildContext context) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
    ),
    builder: (ctx) => const _AutoBatchSheet(),
  );
}

class _AutoBatchSheet extends StatefulWidget {
  const _AutoBatchSheet();

  @override
  State<_AutoBatchSheet> createState() => _AutoBatchSheetState();
}

class _AutoBatchSheetState extends State<_AutoBatchSheet> {
  final _nameController = TextEditingController();
  int _maxStops = 5;
  double _radiusKm = 3.0;

  static const List<int> _stopOptions = [3, 5, 8, 10];
  static const List<Map<String, dynamic>> _radiusOptions = [
    {'label': '2 km', 'value': 2.0},
    {'label': '3 km', 'value': 3.0},
    {'label': '5 km', 'value': 5.0},
    {'label': '10 km', 'value': 10.0},
    {'label': 'Semua Area', 'value': 0.0},
  ];

  @override
  void dispose() {
    _nameController.dispose();
    super.dispose();
  }

  Future<void> _processAutoBatch() async {
    final cp = context.read<CollectorProvider>();
    final batch = await cp.autoBatch(
      maxStops: _maxStops,
      radiusKm: _radiusKm,
      name: _nameController.text,
    );

    if (!mounted) return;
    if (batch != null) {
      final nav = Navigator.of(context);
      nav.pop();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Batch ${batch.batchCode} berhasil dibuat (${batch.totalStops} titik)!'),
          backgroundColor: AppColors.primaryGreen,
        ),
      );
      nav.push(
        MaterialPageRoute(
          builder: (_) => BatchRouteDetailScreen(batchId: batch.id),
        ),
      );
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(cp.error ?? 'Gagal membuat batch otomatis.'),
          backgroundColor: AppColors.dangerFg,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final cp = context.watch<CollectorProvider>();
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;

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
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFFEEF6E9),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(Icons.auto_awesome_rounded, color: AppColors.primaryGreen),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Buat Batch Otomatis',
                        style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                      ),
                      Text(
                        '${cp.pendingPoolCount} pesanan Menunggu siap dikelompokkan sistem',
                        style: const TextStyle(fontSize: 12.5, color: AppColors.textMuted),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppColors.pageBg,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppColors.border),
              ),
              child: const Text(
                'Sistem akan memilih pesanan pending terdekat menggunakan jarak Haversine dan mengurutkan rute kunjungan secara Nearest-Neighbor.',
                style: TextStyle(fontSize: 12.5, color: AppColors.textMuted, height: 1.4),
              ),
            ),
            const SizedBox(height: 16),
            const Text(
              'Maksimal Titik per Batch',
              style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              children: _stopOptions.map((count) {
                final selected = _maxStops == count;
                return ChoiceChip(
                  label: Text('$count titik'),
                  selected: selected,
                  selectedColor: const Color(0xFFE7F3DF),
                  labelStyle: TextStyle(
                    fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                    color: selected ? AppColors.primaryGreen : AppColors.textMuted,
                  ),
                  onSelected: (_) => setState(() => _maxStops = count),
                );
              }).toList(),
            ),
            const SizedBox(height: 14),
            const Text(
              'Radius Area Pengelompokan',
              style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: _radiusOptions.map((opt) {
                final val = opt['value'] as double;
                final selected = _radiusKm == val;
                return ChoiceChip(
                  label: Text(opt['label'] as String),
                  selected: selected,
                  selectedColor: const Color(0xFFE7F3DF),
                  labelStyle: TextStyle(
                    fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                    color: selected ? AppColors.primaryGreen : AppColors.textMuted,
                  ),
                  onSelected: (_) => setState(() => _radiusKm = val),
                );
              }).toList(),
            ),
            const SizedBox(height: 14),
            TextField(
              controller: _nameController,
              decoration: const InputDecoration(
                labelText: 'Nama Rute Batch (Opsional)',
                hintText: 'Kosongkan untuk penamaan otomatis',
                prefixIcon: Icon(Icons.edit_road_rounded),
              ),
            ),
            const SizedBox(height: 18),
            ElevatedButton.icon(
              onPressed: cp.submitting ? null : _processAutoBatch,
              icon: cp.submitting
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                    )
                  : const Icon(Icons.bolt_rounded),
              label: const Text('Proses Batch Sekarang'),
            ),
          ],
        ),
      ),
    );
  }
}
