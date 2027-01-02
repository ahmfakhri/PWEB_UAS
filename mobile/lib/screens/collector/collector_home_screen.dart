// Halaman beranda Pengepul: menampilkan antrean pesanan pending sistem, tombol Buat Batch Otomatis,
// metrik operasional, dan daftar batch aktif milik pengepul.
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/formatters.dart';
import '../../core/theme.dart';
import '../../providers/auth_provider.dart';
import '../../providers/collector_provider.dart';
import '../../widgets/status_badge.dart';
import 'auto_batch_sheet.dart';
import 'batch_route_detail_screen.dart';

class CollectorHomeScreen extends StatelessWidget {
  final ValueChanged<int> onNavigateTab;

  const CollectorHomeScreen({super.key, required this.onNavigateTab});

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final cp = context.watch<CollectorProvider>();
    // Tampilkan dua kata pertama jika nama diawali sapaan 'Pak' atau 'Bu' (mis. 'Halo, Pak Budi!')
    final nameParts = (auth.user?.name ?? 'Pengepul').trim().split(RegExp(r'\s+'));
    final firstWord = nameParts.isNotEmpty ? nameParts[0] : 'Pengepul';
    final shortName =
        (firstWord.toLowerCase() == 'pak' || firstWord.toLowerCase() == 'bu') && nameParts.length > 1
            ? '$firstWord ${nameParts[1]}'
            : firstWord;

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Mulungin',
              style: TextStyle(fontSize: 11.5, color: AppColors.textMuted, fontWeight: FontWeight.w600),
            ),
            Text('Halo, $shortName!'),
          ],
        ),
        actions: [
          IconButton(
            tooltip: 'Perbarui data',
            onPressed: () {
              cp.fetchDashboard();
              cp.fetchPendingPool();
            },
            icon: const Icon(Icons.refresh_rounded),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () => Future.wait([
          cp.fetchDashboard(),
          cp.fetchBatches(),
          cp.fetchPendingPool(),
        ]),
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            if (cp.error != null) ...[
              Container(
                margin: const EdgeInsets.only(bottom: 12),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppColors.dangerBg,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  cp.error!,
                  style: const TextStyle(color: AppColors.dangerFg, fontSize: 12.5, fontWeight: FontWeight.w600),
                ),
              ),
            ],
            // Hero Auto-Batch Card
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [AppColors.forestDark, Color(0xFF155E44)],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(22),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: const Icon(Icons.auto_awesome_rounded, color: AppColors.limeAccent, size: 22),
                      ),
                      const SizedBox(width: 10),
                      const Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Sistem Batch Otomatis',
                              style: TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800),
                            ),
                            Text(
                              'Kelompokkan pesanan menunggu terdekat',
                              style: TextStyle(color: Colors.white70, fontSize: 12),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      Expanded(
                        child: Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'Antrean Pending',
                                style: TextStyle(color: Colors.white70, fontSize: 11),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                '${cp.pendingPoolCount} pesanan',
                                style: const TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.w800),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'Estimasi Berat',
                                style: TextStyle(color: Colors.white70, fontSize: 11),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                AppFormatters.formatWeight(cp.pendingPoolWeightKg),
                                style: const TextStyle(color: AppColors.limeAccent, fontSize: 17, fontWeight: FontWeight.w800),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton.icon(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.limeAccent,
                        foregroundColor: AppColors.forestDark,
                      ),
                      onPressed: () => showAutoBatchSheet(context),
                      icon: const Icon(Icons.bolt_rounded),
                      label: const Text('Buat Batch Otomatis'),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),

            // Operational stats grid
            Row(
              children: [
                Expanded(
                  child: _CollectorStatCard(
                    title: 'Batch Aktif',
                    value: '${cp.activeBatchesCount}',
                    icon: Icons.route_rounded,
                    color: AppColors.infoFg,
                    bg: AppColors.infoBg,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: _CollectorStatCard(
                    title: 'Titik Selesai',
                    value: '${cp.completedPickupsCount}',
                    icon: Icons.task_alt_rounded,
                    color: AppColors.successFg,
                    bg: AppColors.successBg,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: _CollectorStatCard(
                    title: 'Total Terjemput',
                    value: AppFormatters.formatWeight(cp.totalCollectedWeightKg),
                    icon: Icons.scale_rounded,
                    color: AppColors.primaryGreen,
                    bg: const Color(0xFFEEF6E9),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: _CollectorStatCard(
                    title: 'Total Pembayaran',
                    value: AppFormatters.formatRupiah(cp.totalPayoutRp),
                    icon: Icons.payments_outlined,
                    color: AppColors.warningFg,
                    bg: AppColors.warningBg,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 22),

            // Active batches list
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'Batch Aktif Saya',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                ),
                TextButton(
                  onPressed: () => onNavigateTab(1),
                  child: const Text('Semua Batch →'),
                ),
              ],
            ),
            const SizedBox(height: 8),
            if (cp.loadingDashboard && cp.activeBatches.isEmpty)
              const Padding(
                padding: EdgeInsets.all(24),
                child: Center(child: CircularProgressIndicator()),
              )
            else if (cp.activeBatches.isEmpty)
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(24),
                  child: Column(
                    children: [
                      const Icon(Icons.route_outlined, size: 42, color: AppColors.textMuted),
                      const SizedBox(height: 8),
                      const Text(
                        'Belum ada batch aktif',
                        style: TextStyle(fontWeight: FontWeight.w700),
                      ),
                      const SizedBox(height: 4),
                      const Text(
                        'Tekan "Buat Batch Otomatis" untuk mengelompokkan pesanan menunggu.',
                        textAlign: TextAlign.center,
                        style: TextStyle(fontSize: 12.5, color: AppColors.textMuted),
                      ),
                    ],
                  ),
                ),
              )
            else
              ...cp.activeBatches.map(
                (bt) => Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: Card(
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
                              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14.5),
                            ),
                            const SizedBox(height: 10),
                            ClipRRect(
                              borderRadius: BorderRadius.circular(6),
                              child: LinearProgressIndicator(
                                value: bt.progress,
                                minHeight: 7,
                                backgroundColor: AppColors.border,
                                valueColor: const AlwaysStoppedAnimation<Color>(AppColors.primaryGreen),
                              ),
                            ),
                            const SizedBox(height: 6),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  '${bt.completedStops} / ${bt.totalStops} titik selesai',
                                  style: const TextStyle(fontSize: 12, color: AppColors.textMuted, fontWeight: FontWeight.w600),
                                ),
                                Text(
                                  AppFormatters.formatWeight(bt.totalEstimatedWeight),
                                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _CollectorStatCard extends StatelessWidget {
  final String title;
  final String value;
  final IconData icon;
  final Color color;
  final Color bg;

  const _CollectorStatCard({
    required this.title,
    required this.value,
    required this.icon,
    required this.color,
    required this.bg,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.border),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(10)),
            child: Icon(icon, color: color, size: 19),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  value,
                  style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14.5),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                Text(title, style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
