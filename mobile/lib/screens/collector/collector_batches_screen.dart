// Halaman daftar batch & antrean pesanan Pengepul dalam 3 tab: Aktif, Selesai, dan Pending.
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/formatters.dart';
import '../../core/theme.dart';
import '../../models/batch_model.dart';
import '../../providers/collector_provider.dart';
import '../../widgets/status_badge.dart';
import 'auto_batch_sheet.dart';
import 'batch_route_detail_screen.dart';

class CollectorBatchesScreen extends StatelessWidget {
  const CollectorBatchesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final cp = context.watch<CollectorProvider>();

    return DefaultTabController(
      length: 3,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Batch & Antrean Rute'),
          actions: [
            IconButton(
              tooltip: 'Perbarui',
              onPressed: () {
                cp.fetchBatches();
                cp.fetchPendingPool();
              },
              icon: const Icon(Icons.refresh_rounded),
            ),
          ],
          bottom: TabBar(
            labelColor: AppColors.primaryGreen,
            unselectedLabelColor: AppColors.textMuted,
            indicatorColor: AppColors.primaryGreen,
            labelStyle: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5),
            tabs: [
              Tab(text: 'Aktif (${cp.activeBatches.length})'),
              Tab(text: 'Selesai (${cp.completedBatches.length})'),
              Tab(text: 'Pending (${cp.pendingPoolCount})'),
            ],
          ),
        ),
        floatingActionButton: FloatingActionButton.extended(
          backgroundColor: AppColors.primaryGreen,
          foregroundColor: Colors.white,
          onPressed: () => showAutoBatchSheet(context),
          icon: const Icon(Icons.bolt_rounded),
          label: const Text('Auto Batch'),
        ),
        body: TabBarView(
          children: [
            _BatchListTab(
              batches: cp.activeBatches,
              loading: cp.loadingBatches,
              emptyText: 'Belum ada batch aktif. Tekan "Auto Batch" untuk membuat rute baru.',
              onRefresh: cp.fetchBatches,
            ),
            _BatchListTab(
              batches: cp.completedBatches,
              loading: cp.loadingBatches,
              emptyText: 'Belum ada riwayat batch yang selesai.',
              onRefresh: cp.fetchBatches,
            ),
            _PendingPoolTab(onRefresh: cp.fetchPendingPool),
          ],
        ),
      ),
    );
  }
}

class _BatchListTab extends StatelessWidget {
  final List<BatchModel> batches;
  final bool loading;
  final String emptyText;
  final Future<void> Function() onRefresh;

  const _BatchListTab({
    required this.batches,
    required this.loading,
    required this.emptyText,
    required this.onRefresh,
  });

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: onRefresh,
      child: loading && batches.isEmpty
          ? const Center(child: CircularProgressIndicator())
          : batches.isEmpty
              ? ListView(
                  padding: const EdgeInsets.all(32),
                  children: [
                    const SizedBox(height: 60),
                    const Icon(Icons.route_outlined, size: 48, color: AppColors.textMuted),
                    const SizedBox(height: 12),
                    Text(
                      emptyText,
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: AppColors.textMuted, fontSize: 13.5),
                    ),
                  ],
                )
              : ListView.separated(
                  padding: const EdgeInsets.fromLTRB(16, 14, 16, 90),
                  itemCount: batches.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                  itemBuilder: (context, idx) {
                    final bt = batches[idx];
                    return Card(
                      child: InkWell(
                        borderRadius: BorderRadius.circular(16),
                        onTap: () {
                          Navigator.of(context).push(
                            MaterialPageRoute(
                              builder: (_) => BatchRouteDetailScreen(batchId: bt.id),
                            ),
                          );
                        },
                        child: Padding(
                          padding: const EdgeInsets.all(15),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Text(
                                    bt.batchCode,
                                    style: const TextStyle(
                                      color: AppColors.primaryGreen,
                                      fontWeight: FontWeight.w800,
                                      fontSize: 12.5,
                                    ),
                                  ),
                                  StatusBadge(status: bt.status, label: bt.statusLabel),
                                ],
                              ),
                              const SizedBox(height: 6),
                              Text(
                                bt.name,
                                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                'Tanggal: ${AppFormatters.formatDateTime(bt.pickupDate)} • ${bt.totalStops} titik',
                                style: const TextStyle(fontSize: 12, color: AppColors.textMuted),
                              ),
                              const SizedBox(height: 10),
                              ClipRRect(
                                borderRadius: BorderRadius.circular(6),
                                child: LinearProgressIndicator(
                                  value: bt.progress,
                                  minHeight: 7,
                                  backgroundColor: AppColors.border,
                                  valueColor: AlwaysStoppedAnimation<Color>(
                                    bt.isCompleted ? AppColors.successFg : AppColors.primaryGreen,
                                  ),
                                ),
                              ),
                              const SizedBox(height: 6),
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Text(
                                    '${bt.completedStops} / ${bt.totalStops} selesai',
                                    style: const TextStyle(fontSize: 12, color: AppColors.textMuted, fontWeight: FontWeight.w600),
                                  ),
                                  Text(
                                    bt.isCompleted
                                        ? '${AppFormatters.formatWeight(bt.totalActualWeight)} • ${AppFormatters.formatRupiah(bt.totalFinalPrice)}'
                                        : 'Est. ${AppFormatters.formatWeight(bt.totalEstimatedWeight)}',
                                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ),
                    );
                  },
                ),
    );
  }
}

class _PendingPoolTab extends StatelessWidget {
  final Future<void> Function() onRefresh;

  const _PendingPoolTab({required this.onRefresh});

  @override
  Widget build(BuildContext context) {
    final cp = context.watch<CollectorProvider>();

    return RefreshIndicator(
      onRefresh: onRefresh,
      child: cp.loadingPendingPool && cp.pendingPool.isEmpty
          ? const Center(child: CircularProgressIndicator())
          : cp.pendingPool.isEmpty
              ? ListView(
                  padding: const EdgeInsets.all(32),
                  children: const [
                    SizedBox(height: 60),
                    Icon(Icons.check_circle_outline_rounded, size: 48, color: AppColors.successFg),
                    SizedBox(height: 12),
                    Text(
                      'Tidak ada pesanan pending saat ini.',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontWeight: FontWeight.w700),
                    ),
                    SizedBox(height: 4),
                    Text(
                      'Semua pesanan masyarakat sudah masuk ke dalam batch.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: AppColors.textMuted, fontSize: 12.5),
                    ),
                  ],
                )
              : ListView.separated(
                  padding: const EdgeInsets.fromLTRB(16, 14, 16, 90),
                  itemCount: cp.pendingPool.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                  itemBuilder: (context, idx) {
                    final b = cp.pendingPool[idx];
                    return Card(
                      child: Padding(
                        padding: const EdgeInsets.all(14),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  b.bookingCode,
                                  style: const TextStyle(
                                    color: AppColors.primaryGreen,
                                    fontWeight: FontWeight.w800,
                                    fontSize: 12.5,
                                  ),
                                ),
                                StatusBadge(status: b.status, label: b.statusLabel),
                              ],
                            ),
                            const SizedBox(height: 6),
                            Text(
                              b.customerName ?? 'Masyarakat',
                              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14.5),
                            ),
                            Text(
                              '${b.categoryName ?? '-'} • Est. ${AppFormatters.formatWeight(b.estimatedWeight)}',
                              style: const TextStyle(fontSize: 12.5, color: AppColors.primaryGreen, fontWeight: FontWeight.w600),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              b.address,
                              style: const TextStyle(fontSize: 12.5, color: AppColors.textMuted),
                            ),
                            if (b.notes.isNotEmpty) ...[
                              const SizedBox(height: 4),
                              Text(
                                'Catatan: ${b.notes}',
                                style: const TextStyle(fontSize: 12, fontStyle: FontStyle.italic, color: AppColors.textMuted),
                              ),
                            ],
                          ],
                        ),
                      ),
                    );
                  },
                ),
    );
  }
}
