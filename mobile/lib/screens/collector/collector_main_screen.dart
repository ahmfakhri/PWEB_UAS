// Kerangka navigasi utama role Pengepul dengan 3 tab: Beranda, Batch & Rute, dan Profil.
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../providers/collector_provider.dart';
import '../shared/profile_screen.dart';
import 'collector_batches_screen.dart';
import 'collector_home_screen.dart';

class CollectorMainScreen extends StatefulWidget {
  const CollectorMainScreen({super.key});

  @override
  State<CollectorMainScreen> createState() => _CollectorMainScreenState();
}

class _CollectorMainScreenState extends State<CollectorMainScreen> {
  int _index = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final cp = context.read<CollectorProvider>();
      cp.fetchDashboard();
      cp.fetchBatches();
      cp.fetchPendingPool();
    });
  }

  void _switchTab(int tab) {
    setState(() => _index = tab);
  }

  @override
  Widget build(BuildContext context) {
    final pages = [
      CollectorHomeScreen(onNavigateTab: _switchTab),
      const CollectorBatchesScreen(),
      const ProfileScreen(),
    ];

    return Scaffold(
      body: IndexedStack(index: _index, children: pages),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: _switchTab,
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.dashboard_outlined),
            selectedIcon: Icon(Icons.dashboard_rounded),
            label: 'Beranda',
          ),
          NavigationDestination(
            icon: Icon(Icons.route_outlined),
            selectedIcon: Icon(Icons.route_rounded),
            label: 'Batch & Rute',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline_rounded),
            selectedIcon: Icon(Icons.person_rounded),
            label: 'Profil',
          ),
        ],
      ),
    );
  }
}
