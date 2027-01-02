// Halaman katalog harga sampah dilengkapi fitur pencarian dan kalkulator estimasi nilai jual.
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/formatters.dart';
import '../../core/theme.dart';
import '../../models/waste_category_model.dart';
import '../../providers/customer_provider.dart';
import 'create_booking_screen.dart';

class CatalogScreen extends StatefulWidget {
  const CatalogScreen({super.key});

  @override
  State<CatalogScreen> createState() => _CatalogScreenState();
}

class _CatalogScreenState extends State<CatalogScreen> {
  final _searchController = TextEditingController();
  final _calcWeightController = TextEditingController(text: '3.0');
  int? _calcCategoryId;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final cp = context.read<CustomerProvider>();
      if (cp.categories.isEmpty) {
        cp.fetchCategories();
      }
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    _calcWeightController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final cp = context.watch<CustomerProvider>();
    final query = _searchController.text.trim().toLowerCase();
    final filtered = cp.categories.where((c) {
      if (query.isEmpty) return true;
      return c.name.toLowerCase().contains(query) ||
          c.description.toLowerCase().contains(query);
    }).toList();

    WasteCategory? selectedCat;
    if (cp.categories.isNotEmpty) {
      selectedCat = cp.categories.firstWhere(
        (c) => c.id == _calcCategoryId,
        orElse: () => cp.categories.first,
      );
    }
    final calcWeight = double.tryParse(_calcWeightController.text.replaceAll(',', '.')) ?? 0.0;
    final calcResult = selectedCat != null ? (calcWeight * selectedCat.pricePerKg).round() : 0;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Katalog Harga Sampah'),
        actions: [
          IconButton(
            tooltip: 'Perbarui katalog',
            onPressed: cp.fetchCategories,
            icon: const Icon(Icons.refresh_rounded),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: cp.fetchCategories,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            // Kalkulator Estimasi
            if (selectedCat != null)
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: const Color(0xFFEEF6E9),
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(color: const Color(0xFFCDE0C5)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Row(
                      children: [
                        Icon(Icons.calculate_outlined, color: AppColors.primaryGreen),
                        SizedBox(width: 8),
                        Text(
                          'Kalkulator Estimasi Nilai Sampah',
                          style: TextStyle(
                            fontSize: 14.5,
                            fontWeight: FontWeight.w800,
                            color: AppColors.primaryGreen,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<int>(
                      initialValue: selectedCat.id,
                      isExpanded: true,
                      decoration: const InputDecoration(labelText: 'Pilih Jenis Sampah'),
                      items: cp.categories
                          .map((c) => DropdownMenuItem(
                                value: c.id,
                                child: Text('${c.name} (${AppFormatters.formatRupiah(c.pricePerKg)}/${c.unit})'),
                              ))
                          .toList(),
                      onChanged: (val) => setState(() => _calcCategoryId = val),
                    ),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _calcWeightController,
                            keyboardType: const TextInputType.numberWithOptions(decimal: true),
                            decoration: InputDecoration(
                              labelText: 'Perkiraan Berat (${selectedCat.unit})',
                            ),
                            onChanged: (_) => setState(() {}),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                          decoration: BoxDecoration(
                            color: AppColors.primaryGreen,
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              const Text(
                                'Estimasi',
                                style: TextStyle(color: Colors.white70, fontSize: 10.5),
                              ),
                              Text(
                                AppFormatters.formatRupiah(calcResult),
                                style: const TextStyle(
                                  color: AppColors.limeAccent,
                                  fontWeight: FontWeight.w800,
                                  fontSize: 15,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            const SizedBox(height: 16),
            TextField(
              controller: _searchController,
              decoration: const InputDecoration(
                hintText: 'Cari kategori atau deskripsi sampah...',
                prefixIcon: Icon(Icons.search_rounded),
              ),
              onChanged: (_) => setState(() {}),
            ),
            const SizedBox(height: 14),
            if (cp.loadingCategories && cp.categories.isEmpty)
              const Padding(
                padding: EdgeInsets.all(24),
                child: Center(child: CircularProgressIndicator()),
              )
            else if (filtered.isEmpty)
              const Padding(
                padding: EdgeInsets.all(24),
                child: Center(
                  child: Text('Kategori sampah tidak ditemukan.', style: TextStyle(color: AppColors.textMuted)),
                ),
              )
            else
              ...filtered.map(
                (cat) => Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: Card(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Container(
                                width: 42,
                                height: 42,
                                decoration: BoxDecoration(
                                  color: const Color(0xFFEEF6E9),
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: const Icon(Icons.recycling_rounded, color: AppColors.primaryGreen),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      cat.name,
                                      style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      '${AppFormatters.formatRupiah(cat.pricePerKg)} / ${cat.unit}',
                                      style: const TextStyle(
                                        color: AppColors.primaryGreen,
                                        fontWeight: FontWeight.w700,
                                        fontSize: 13.5,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                          if (cat.description.isNotEmpty) ...[
                            const SizedBox(height: 10),
                            Text(
                              cat.description,
                              style: const TextStyle(fontSize: 12.5, color: AppColors.textMuted),
                            ),
                          ],
                          const SizedBox(height: 12),
                          SizedBox(
                            width: double.infinity,
                            child: OutlinedButton.icon(
                              onPressed: () {
                                Navigator.of(context).push(
                                  MaterialPageRoute(
                                    builder: (_) => CreateBookingScreen(initialCategoryId: cat.id),
                                  ),
                                );
                              },
                              icon: const Icon(Icons.local_shipping_outlined, size: 18),
                              label: const Text('Jemput Sampah Ini'),
                            ),
                          ),
                        ],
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
