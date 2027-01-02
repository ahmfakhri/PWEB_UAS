// Halaman riwayat pesanan Masyarakat dengan filter status, modal detail + peta lokasi,
// kontak pengepul yang bertugas, serta tombol batalkan untuk pesanan berstatus 'pending'.
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/formatters.dart';
import '../../core/theme.dart';
import '../../models/booking_model.dart';
import '../../providers/customer_provider.dart';
import '../../widgets/osm_map_widget.dart';
import '../../widgets/status_badge.dart';
import 'create_booking_screen.dart';

class CustomerBookingsScreen extends StatelessWidget {
  const CustomerBookingsScreen({super.key});

  static const List<Map<String, String>> _filters = [
    {'label': 'Semua', 'value': ''},
    {'label': 'Menunggu', 'value': 'pending'},
    {'label': 'Ditugaskan', 'value': 'assigned'},
    {'label': 'Selesai', 'value': 'completed'},
    {'label': 'Dibatalkan', 'value': 'cancelled'},
  ];

  @override
  Widget build(BuildContext context) {
    final cp = context.watch<CustomerProvider>();

    return Scaffold(
      appBar: AppBar(
        title: const Text('Riwayat Pesanan'),
        actions: [
          IconButton(
            tooltip: 'Perbarui',
            onPressed: cp.fetchBookings,
            icon: const Icon(Icons.refresh_rounded),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        backgroundColor: AppColors.primaryGreen,
        foregroundColor: Colors.white,
        onPressed: () {
          Navigator.of(context).push(
            MaterialPageRoute(builder: (_) => const CreateBookingScreen()),
          );
        },
        icon: const Icon(Icons.add_rounded),
        label: const Text('Pesan Jemput'),
      ),
      body: Column(
        children: [
          // Status filter chips
          Container(
            color: Colors.white,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: _filters.map((f) {
                  final selected = cp.selectedStatus == f['value'];
                  return Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: ChoiceChip(
                      label: Text(f['label']!),
                      selected: selected,
                      selectedColor: const Color(0xFFE7F3DF),
                      labelStyle: TextStyle(
                        fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                        color: selected ? AppColors.primaryGreen : AppColors.textMuted,
                      ),
                      onSelected: (_) => cp.fetchBookings(status: f['value']),
                    ),
                  );
                }).toList(),
              ),
            ),
          ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: cp.fetchBookings,
              child: cp.loadingBookings && cp.bookings.isEmpty
                  ? const Center(child: CircularProgressIndicator())
                  : cp.bookings.isEmpty
                      ? ListView(
                          padding: const EdgeInsets.all(32),
                          children: const [
                            SizedBox(height: 60),
                            Icon(Icons.inbox_outlined, size: 52, color: AppColors.textMuted),
                            SizedBox(height: 12),
                            Text(
                              'Belum ada pesanan di kategori ini',
                              textAlign: TextAlign.center,
                              style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                            ),
                            SizedBox(height: 4),
                            Text(
                              'Tarik layar ke bawah untuk menyegarkan data.',
                              textAlign: TextAlign.center,
                              style: TextStyle(color: AppColors.textMuted, fontSize: 12.5),
                            ),
                          ],
                        )
                      : ListView.separated(
                          padding: const EdgeInsets.fromLTRB(16, 14, 16, 90),
                          itemCount: cp.bookings.length,
                          separatorBuilder: (_, _) => const SizedBox(height: 10),
                          itemBuilder: (context, idx) {
                            final b = cp.bookings[idx];
                            return Card(
                              child: InkWell(
                                borderRadius: BorderRadius.circular(16),
                                onTap: () => showCustomerBookingDetail(context, b),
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
                                              fontSize: 13,
                                            ),
                                          ),
                                          StatusBadge(status: b.status, label: b.statusLabel),
                                        ],
                                      ),
                                      const SizedBox(height: 8),
                                      Text(
                                        b.categoryName ?? '-',
                                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        b.address,
                                        maxLines: 2,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(fontSize: 12.5, color: AppColors.textMuted),
                                      ),
                                      const SizedBox(height: 10),
                                      Row(
                                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                        children: [
                                          Text(
                                            b.actualWeight != null
                                                ? 'Aktual: ${AppFormatters.formatWeight(b.actualWeight)}'
                                                : 'Estimasi: ${AppFormatters.formatWeight(b.estimatedWeight)}',
                                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600),
                                          ),
                                          Text(
                                            AppFormatters.formatRupiah(b.finalPrice ?? b.estimatedPrice),
                                            style: const TextStyle(
                                              fontSize: 14,
                                              fontWeight: FontWeight.w800,
                                              color: AppColors.primaryGreen,
                                            ),
                                          ),
                                        ],
                                      ),
                                      if (b.collectorName != null && b.collectorName!.isNotEmpty) ...[
                                        const Divider(height: 16, color: AppColors.border),
                                        Row(
                                          children: [
                                            const Icon(Icons.local_shipping_outlined, size: 15, color: AppColors.infoFg),
                                            const SizedBox(width: 6),
                                            Expanded(
                                              child: Text(
                                                '${b.collectorName} • ${b.batchCode ?? ''}',
                                                style: const TextStyle(
                                                  fontSize: 12,
                                                  color: AppColors.infoFg,
                                                  fontWeight: FontWeight.w600,
                                                ),
                                              ),
                                            ),
                                          ],
                                        ),
                                      ],
                                    ],
                                  ),
                                ),
                              ),
                            );
                          },
                        ),
            ),
          ),
        ],
      ),
    );
  }
}

void showCustomerBookingDetail(BuildContext context, BookingModel booking) {
  showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
    ),
    builder: (ctx) {
      return DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.78,
        minChildSize: 0.45,
        maxChildSize: 0.94,
        builder: (_, scrollController) {
          return ListView(
            controller: scrollController,
            padding: const EdgeInsets.all(20),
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
              const SizedBox(height: 14),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Detail Pesanan',
                          style: TextStyle(fontSize: 11.5, color: AppColors.textMuted, fontWeight: FontWeight.w700),
                        ),
                        Text(
                          booking.bookingCode,
                          style: const TextStyle(
                            fontSize: 19,
                            fontWeight: FontWeight.w800,
                            color: AppColors.primaryGreen,
                          ),
                        ),
                      ],
                    ),
                  ),
                  StatusBadge(status: booking.status, label: booking.statusLabel),
                ],
              ),
              const SizedBox(height: 16),
              _DetailBox(label: 'Kategori Sampah', value: booking.categoryName ?? '-'),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(
                    child: _DetailBox(
                      label: 'Berat Estimasi',
                      value: AppFormatters.formatWeight(booking.estimatedWeight),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _DetailBox(
                      label: 'Berat Aktual',
                      value: booking.actualWeight != null
                          ? AppFormatters.formatWeight(booking.actualWeight)
                          : 'Belum ditimbang',
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(
                    child: _DetailBox(
                      label: 'Estimasi Harga',
                      value: AppFormatters.formatRupiah(booking.estimatedPrice),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: _DetailBox(
                      label: 'Harga Akhir',
                      value: booking.finalPrice != null
                          ? AppFormatters.formatRupiah(booking.finalPrice)
                          : '—',
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              _DetailBox(label: 'Alamat Penjemputan', value: booking.address),
              if (booking.notes.isNotEmpty) ...[
                const SizedBox(height: 8),
                _DetailBox(label: 'Catatan', value: booking.notes),
              ],
              const SizedBox(height: 8),
              _DetailBox(label: 'Waktu Pemesanan', value: AppFormatters.formatDateTime(booking.createdAt)),
              if (booking.batchCode != null) ...[
                const SizedBox(height: 12),
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: AppColors.infoBg,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: const Color(0xFFBFDBFE)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Informasi Batch & Pengepul',
                        style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: AppColors.infoFg),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        '${booking.batchCode} • ${booking.batchStatusLabel ?? ''}',
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                      if (booking.collectorName != null)
                        Text('Pengepul: ${booking.collectorName}'),
                      if (booking.collectorPhone != null && booking.collectorPhone != '-') ...[
                        const SizedBox(height: 8),
                        OutlinedButton.icon(
                          onPressed: () => launchUrl(Uri.parse('tel:${booking.collectorPhone}')),
                          icon: const Icon(Icons.call_rounded, size: 17),
                          label: Text('Hubungi ${booking.collectorPhone}'),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
              const SizedBox(height: 14),
              OsmSinglePointPreview(latitude: booking.latitude, longitude: booking.longitude),
              const SizedBox(height: 16),
              if (booking.isPending)
                OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(
                    foregroundColor: AppColors.dangerFg,
                    side: const BorderSide(color: Color(0xFFFECACA)),
                    backgroundColor: AppColors.dangerBg,
                  ),
                  onPressed: () async {
                    final confirm = await showDialog<bool>(
                      context: ctx,
                      builder: (dCtx) => AlertDialog(
                        title: const Text('Batalkan Pesanan?'),
                        content: Text('Yakin ingin membatalkan pesanan ${booking.bookingCode}?'),
                        actions: [
                          TextButton(onPressed: () => Navigator.of(dCtx).pop(false), child: const Text('Tidak')),
                          ElevatedButton(
                            style: ElevatedButton.styleFrom(backgroundColor: AppColors.dangerFg),
                            onPressed: () => Navigator.of(dCtx).pop(true),
                            child: const Text('Ya, Batalkan'),
                          ),
                        ],
                      ),
                    );
                    if (confirm != true || !ctx.mounted) return;
                    final cp = ctx.read<CustomerProvider>();
                    final ok = await cp.cancelBooking(booking.id);
                    if (!ctx.mounted) return;
                    Navigator.of(ctx).pop();
                    if (!context.mounted) return;
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(ok ? 'Pesanan berhasil dibatalkan.' : (cp.error ?? 'Gagal membatalkan.')),
                        backgroundColor: ok ? AppColors.primaryGreen : AppColors.dangerFg,
                      ),
                    );
                  },
                  icon: const Icon(Icons.cancel_outlined),
                  label: const Text('Batalkan Pesanan'),
                ),
            ],
          );
        },
      );
    },
  );
}

class _DetailBox extends StatelessWidget {
  final String label;
  final String value;

  const _DetailBox({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppColors.pageBg,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(fontSize: 11, color: AppColors.textMuted)),
          const SizedBox(height: 3),
          Text(value, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
        ],
      ),
    );
  }
}
