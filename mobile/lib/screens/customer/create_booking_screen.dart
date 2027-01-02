// Form pembuatan pesanan penjemputan sampah baru untuk Masyarakat.
// Menghitung estimasi pendapatan secara langsung dan menggunakan peta OpenStreetMap untuk memilih titik jemput.
import 'package:flutter/material.dart';
import 'package:latlong2/latlong.dart';
import 'package:provider/provider.dart';

import '../../core/formatters.dart';
import '../../core/theme.dart';
import '../../models/waste_category_model.dart';
import '../../providers/auth_provider.dart';
import '../../providers/customer_provider.dart';
import '../../widgets/osm_map_widget.dart';

class CreateBookingScreen extends StatefulWidget {
  final int? initialCategoryId;

  const CreateBookingScreen({super.key, this.initialCategoryId});

  @override
  State<CreateBookingScreen> createState() => _CreateBookingScreenState();
}

class _CreateBookingScreenState extends State<CreateBookingScreen> {
  final _formKey = GlobalKey<FormState>();
  final _weightController = TextEditingController(text: '3.0');
  final _addressController = TextEditingController();
  final _notesController = TextEditingController();

  int? _categoryId;
  LatLng _pickupPoint = const LatLng(-7.7178, 109.0152);

  @override
  void initState() {
    super.initState();
    final user = context.read<AuthProvider>().user;
    if (user != null && user.address.isNotEmpty) {
      _addressController.text = user.address;
    }
    _categoryId = widget.initialCategoryId;

    WidgetsBinding.instance.addPostFrameCallback((_) async {
      final cp = context.read<CustomerProvider>();
      if (cp.categories.isEmpty) {
        await cp.fetchCategories();
      }
      if (mounted && _categoryId == null && cp.categories.isNotEmpty) {
        setState(() => _categoryId = cp.categories.first.id);
      }
    });
  }

  @override
  void dispose() {
    _weightController.dispose();
    _addressController.dispose();
    _notesController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    if (_categoryId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Pilih kategori sampah terlebih dahulu.')),
      );
      return;
    }

    final weight = double.tryParse(_weightController.text.replaceAll(',', '.')) ?? 0.0;
    final cp = context.read<CustomerProvider>();
    final booking = await cp.createBooking(
      categoryId: _categoryId!,
      estimatedWeight: weight,
      address: _addressController.text,
      latitude: _pickupPoint.latitude,
      longitude: _pickupPoint.longitude,
      notes: _notesController.text,
    );

    if (!mounted) return;
    if (booking != null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Pesanan ${booking.bookingCode} berhasil dibuat!'),
          backgroundColor: AppColors.primaryGreen,
        ),
      );
      Navigator.of(context).pop(booking);
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(cp.error ?? 'Gagal membuat pesanan.'),
          backgroundColor: AppColors.dangerFg,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final cp = context.watch<CustomerProvider>();
    WasteCategory? activeCat;
    if (cp.categories.isNotEmpty && _categoryId != null) {
      activeCat = cp.categories.firstWhere(
        (c) => c.id == _categoryId,
        orElse: () => cp.categories.first,
      );
    }

    final estWeight = double.tryParse(_weightController.text.replaceAll(',', '.')) ?? 0.0;
    final estRp = activeCat != null ? (estWeight * activeCat.pricePerKg).round() : 0;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Pesan Jemput Sampah'),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Detail Sampah',
                          style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                        ),
                        const SizedBox(height: 12),
                        DropdownButtonFormField<int>(
                          initialValue: activeCat?.id,
                          isExpanded: true,
                          decoration: const InputDecoration(
                            labelText: 'Kategori Sampah',
                            prefixIcon: Icon(Icons.recycling_rounded),
                          ),
                          items: cp.categories
                              .map((c) => DropdownMenuItem(
                                    value: c.id,
                                    child: Text('${c.name} (${AppFormatters.formatRupiah(c.pricePerKg)}/${c.unit})'),
                                  ))
                              .toList(),
                          onChanged: (val) => setState(() => _categoryId = val),
                          validator: (v) => v == null ? 'Kategori wajib dipilih' : null,
                        ),
                        const SizedBox(height: 12),
                        TextFormField(
                          controller: _weightController,
                          keyboardType: const TextInputType.numberWithOptions(decimal: true),
                          decoration: const InputDecoration(
                            labelText: 'Estimasi Berat (kg)',
                            hintText: 'Contoh: 3.5',
                            prefixIcon: Icon(Icons.scale_outlined),
                          ),
                          onChanged: (_) => setState(() {}),
                          validator: (v) {
                            final num = double.tryParse((v ?? '').replaceAll(',', '.'));
                            if (num == null || num <= 0) {
                              return 'Berat estimasi harus lebih dari 0 kg';
                            }
                            return null;
                          },
                        ),
                        const SizedBox(height: 12),
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEEF6E9),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: const Color(0xFFCDE0C5)),
                          ),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              const Text(
                                'Estimasi Pendapatan:',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.primaryGreen,
                                ),
                              ),
                              Text(
                                AppFormatters.formatRupiah(estRp),
                                style: const TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w800,
                                  color: AppColors.primaryGreen,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Lokasi Penjemputan',
                          style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                        ),
                        const SizedBox(height: 12),
                        TextFormField(
                          controller: _addressController,
                          maxLines: 2,
                          decoration: const InputDecoration(
                            labelText: 'Alamat Lengkap / Patokan',
                            hintText: 'Jl. Flamboyan Blok A No. 4...',
                            prefixIcon: Icon(Icons.home_outlined),
                          ),
                          validator: (v) =>
                              (v == null || v.trim().isEmpty) ? 'Alamat wajib diisi' : null,
                        ),
                        const SizedBox(height: 12),
                        const Text(
                          'Pilih Titik di Peta OpenStreetMap:',
                          style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: AppColors.textMuted),
                        ),
                        const SizedBox(height: 6),
                        OsmLocationPicker(
                          initialPoint: _pickupPoint,
                          onChanged: (pt) => setState(() => _pickupPoint = pt),
                        ),
                        const SizedBox(height: 12),
                        TextFormField(
                          controller: _notesController,
                          maxLines: 2,
                          decoration: const InputDecoration(
                            labelText: 'Catatan untuk Pengepul (Opsional)',
                            hintText: 'Mis. 2 karung botol di teras depan',
                            prefixIcon: Icon(Icons.note_alt_outlined),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 18),
                ElevatedButton.icon(
                  onPressed: cp.submitting ? null : _submit,
                  icon: cp.submitting
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                        )
                      : const Icon(Icons.send_rounded),
                  label: const Text('Kirim Pesanan Penjemputan'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
